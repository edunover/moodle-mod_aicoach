<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_aicoach;

use mod_aicoach\local\h5p_source;
use mod_aicoach\local\public_url_security;
use mod_aicoach\local\source_catalog;
use mod_aicoach\local\source_material;
use mod_aicoach\local\source_selection;
use mod_aicoach\local\url_source;
use mod_aicoach\tests\office_fixture;
use mod_aicoach\tests\pdf_fixture;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/fixtures/office_fixture.php');
require_once(__DIR__ . '/fixtures/pdf_fixture.php');

#[\PHPUnit\Framework\Attributes\CoversClass(url_source::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(h5p_source::class)]
/**
 * Verify the three source readers through the preparation and learner paths.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\url_source
 * @covers     \mod_aicoach\local\h5p_source
 */
final class release_sources_test extends \advanced_testcase {
    /**
     * Forum access is checked separately for every learner even after a teacher saved the post.
     */
    public function test_forum_selection_and_qanda_access(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $student = $g->create_user();
        $g->enrol_user($student->id, $course->id, 'student');
        $coach = $g->create_module('aicoach', ['course' => $course->id]);
        $forum = $g->create_module('forum', ['course' => $course->id, 'type' => 'qanda']);
        $fg = $g->get_plugin_generator('mod_forum');
        $teacherid = get_admin()->id;
        $discussion = $fg->create_discussion([
            'course' => $course->id, 'forum' => $forum->id, 'userid' => $teacherid, 'message' => '<p>Teaching note.</p>',
        ]);
        $root = $DB->get_field('forum_discussions', 'firstpost', ['id' => $discussion->id], MUST_EXIST);
        $reply = $fg->create_post(['discussion' => $discussion->id, 'parent' => $root, 'userid' => $teacherid]);
        $private = $fg->create_post(['discussion' => $discussion->id, 'parent' => $root, 'userid' => $teacherid]);
        $DB->set_field('forum_posts', 'privatereplyto', $student->id, ['id' => $private->id]);
        $entry = source_catalog::list_for_teacher($course->id)[$forum->cmid];
        $this->assertCount(2, $entry['discussions'][$discussion->id]['items']);
        $this->assertArrayNotHasKey('p' . $private->id, $entry['entries']);
        $key = source_selection::key($forum->cmid, 'p' . $root);
        source_selection::save($coach->cmid, [$key], 'Study the discussion');
        $this->assertSame([$key], source_selection::selected($coach->cmid));
        $this->setUser($student);
        $selected = source_material::extract($course->id, [$key]);
        $passage = reset($selected);
        $this->assertSame('Teaching note.', $passage['text']);
        $this->assertStringEndsWith('#p' . $root, $passage['url']);
        $this->expectException(\moodle_exception::class);
        source_material::extract($course->id, [source_selection::key($forum->cmid, 'p' . $reply->id)]);
    }

    /**
     * Losing group access, a future opening date and deletion each invalidate the originally saved post.
     */
    public function test_forum_group_time_and_deletion(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->forum_enabletimedposts = 1;
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $student = $g->create_user();
        $g->enrol_user($student->id, $course->id, 'student');
        $group = $g->create_group(['courseid' => $course->id]);
        groups_add_member($group, $student);
        $forum = $g->create_module('forum', ['course' => $course->id, 'type' => 'general', 'groupmode' => SEPARATEGROUPS]);
        $gforum = $g->get_plugin_generator('mod_forum');
        $discussion = $gforum->create_discussion([
            'course' => $course->id, 'forum' => $forum->id, 'userid' => get_admin()->id, 'groupid' => $group->id,
        ]);
        $postid = $DB->get_field('forum_discussions', 'firstpost', ['id' => $discussion->id], MUST_EXIST);
        $key = source_selection::key($forum->cmid, 'p' . $postid);
        $this->setUser($student);
        $this->assertCount(1, source_material::extract($course->id, [$key]));
        $DB->set_field('forum_discussions', 'timestart', time() + DAYSECS, ['id' => $discussion->id]);
        $this->assert_forum_unavailable($course->id, $key);
        $DB->set_field('forum_discussions', 'timestart', 0, ['id' => $discussion->id]);
        $DB->set_field('forum_posts', 'deleted', 1, ['id' => $postid]);
        $this->assert_forum_unavailable($course->id, $key);
        $DB->set_field('forum_posts', 'deleted', 0, ['id' => $postid]);
        groups_remove_member($group, $student);
        rebuild_course_cache($course->id, true);
        $this->assert_forum_unavailable($course->id, $key);
    }

    /**
     * Assert that a post key alone cannot grant access.
     *
     * @param int $courseid Source course.
     * @param string $key Formerly selected post key.
     */
    private function assert_forum_unavailable(int $courseid, string $key): void {
        try {
            source_material::extract($courseid, [$key]);
            $this->fail('The post should no longer be available');
        } catch (\moodle_exception $e) {
            $this->assertSame('sourceunavailable', $e->errorcode);
        }
    }

    /**
     * A mixed slide supplies teaching text without leaking quiz data, comments or a conditionally reached slide.
     */
    public function test_h5p_unit_selection_and_replacement(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $coach = $g->create_module('aicoach', ['course' => $course->id]);
        $h5p = $g->create_module('h5pactivity', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($h5p->cmid);
        $text = ['library' => 'H5P.AdvancedText 1.1', 'params' => ['text' => '<p>A formative assessment gives feedback.</p>']];
        $quiz = ['library' => 'H5P.MultiChoice 1.16', 'params' => ['question' => 'Secret?', 'answer' => 'Secret answer']];
        $slides = [
            ['elements' => [['action' => $text, 'solution' => 'Secret comment'], ['action' => $quiz]]],
            ['elements' => [['action' => $quiz]]],
        ];
        $content = ['presentation' => ['slides' => $slides]];
        $this->set_package($cm, 'H5P.CoursePresentation', $content);
        $entries = source_catalog::list_for_teacher($course->id)[$cm->id]['entries'];
        $this->assertCount(1, $entries);
        $key = source_selection::key($cm->id, array_key_first($entries));
        source_selection::save($coach->cmid, [$key], 'Review formative assessment.');
        $passages = source_material::extract($course->id, source_selection::selected($coach->cmid));
        $passage = reset($passages);
        $this->assertSame('A formative assessment gives feedback.', $passage['text']);
        $this->assertStringContainsString('/mod/h5pactivity/view.php', $passage['url']);
        $this->assertLessThanOrEqual(60, strlen(array_key_first($passages)));
        $this->set_package($cm, 'H5P.CoursePresentation', $content + ['override' => ['activeSurface' => true]]);
        $this->assertSame([], h5p_source::units($cm));
        $panel = ['library' => 'H5P.Accordion 1.0', 'params' => ['panels' => [['title' => 'Feedback', 'content' => $text]]]];
        $column = ['library' => 'H5P.Column 1.18', 'params' => ['content' => [['content' => $panel], ['content' => $quiz]]]];
        $this->set_package($cm, 'H5P.InteractiveBook', ['chapters' => [['chapter' => $column]]]);
        $book = h5p_source::units($cm);
        $this->assertCount(1, $book);
        $this->assertStringContainsString('Feedback', reset($book)['text']);
        $this->expectException(\moodle_exception::class);
        source_material::extract($course->id, [$key]);
    }

    /**
     * Replace the local activity package with a real ZIP containing the two specified JSON members.
     *
     * @param \cm_info $cm H5P activity.
     * @param string $type Machine name.
     * @param array $content H5P content parameters.
     */
    private function set_package(\cm_info $cm, string $type, array $content): void {
        $path = make_request_directory() . '/lesson.h5p';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE));
        $zip->addFromString('h5p.json', json_encode([
            'mainLibrary' => $type, 'preloadedDependencies' => [['machineName' => $type, 'majorVersion' => 1]],
        ]));
        $zip->addFromString('content/content.json', json_encode($content));
        $zip->close();
        $fs = get_file_storage();
        $fs->delete_area_files($cm->context->id, 'mod_h5pactivity', 'package');
        $fs->create_file_from_pathname([
            'contextid' => $cm->context->id, 'component' => 'mod_h5pactivity', 'filearea' => 'package',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'lesson.h5p',
        ], $path);
    }

    /**
     * The saved URL reads only its authored body and reuses the existing PDF, Word and PowerPoint readers.
     */
    public function test_url_selected_page_and_direct_documents(): void {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $coach = $g->create_module('aicoach', ['course' => $course->id]);
        $target = 'https://example.org/course';
        $url = $g->create_module('url', ['course' => $course->id, 'externalurl' => $target]);
        $cm = get_fast_modinfo($course)->get_cm($url->cmid);
        source_selection::save($coach->cmid, [$cm->id], 'Explain feedback');
        \curl::mock_response('<html><head><title>Guide</title></head><body><nav>Private menu</nav>'
            . '<main><p>Source text.</p><a href="https://example.org/not-fetched">Further reading</a></main></body></html>');
        $passages = source_material::extract($course->id, source_selection::selected($coach->cmid));
        $passage = reset($passages);
        $this->assertSame('Guide', $passage['title']);
        $this->assertSame($target, $passage['url']);
        $this->assertStringContainsString('Source text.', $passage['text']);
        $this->assertStringNotContainsString('Private menu', $passage['text']);
        $this->assertStringNotContainsString('not-fetched', $passage['text']);
        $updated = url_source::document($cm, $target, 'text/html', '<title>Guide</title><nav>Other menu</nav>'
            . '<main><p>Source text.</p><a href="https://example.org/another">Further reading</a></main>');
        $this->assertSame($passage['revision'], reset($updated)['revision']);
        $pdf = url_source::document($cm, $target, 'application/pdf', pdf_fixture::make(['Remote PDF']));
        $this->assertSame('Remote PDF', reset($pdf)['text']);
        foreach ([true, false] as $word) {
            $address = $target . ($word ? '.docx' : '.pptx');
            $document = url_source::document($cm, $address, 'application/octet-stream', office_fixture::make($word));
            $this->assertNotEmpty($document);
            $this->assertSame($address, reset($document)['url']);
        }
        $security = new public_url_security();
        $this->assertTrue($security->url_is_blocked('http://127.0.0.1/course'));
        $this->expectException(\moodle_exception::class);
        url_source::document($cm, $target, 'text/html', '<form><input type="password"></form>');
    }
}
