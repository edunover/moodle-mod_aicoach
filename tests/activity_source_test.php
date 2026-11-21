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

use mod_aicoach\local\activity_source;
use mod_aicoach\local\learner_access;
use mod_aicoach\local\question_preview;
use mod_aicoach\local\source_catalog;
use mod_aicoach\local\source_material;
use mod_aicoach\local\source_selection;

#[\PHPUnit\Framework\Attributes\CoversClass(activity_source::class)]
/**
 * Exercise individual selections through preparation and learner access.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\activity_source
 */
final class activity_source_test extends \advanced_testcase {
    /**
     * Mix three source types, verify selected text, group controls, revisions and loss of access.
     */
    public function test_selected_content_and_reader_access(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $student = $g->create_user();
        $g->enrol_user($student->id, $course->id, 'student');
        $group = $g->create_group(['courseid' => $course->id]);
        groups_add_member($group, $student);
        $args = ['course' => $course->id];
        $coach = $g->create_module('aicoach', $args);
        $lesson = $g->create_module('lesson', $args);
        $lg = $g->get_plugin_generator('mod_lesson');
        $page = $lg->create_content($lesson, ['title' => 'Theory', 'contents_editor' => [
            'text' => '<p>Lesson body.</p>', 'format' => FORMAT_HTML, 'itemid' => 0,
        ]]);
        $question = $lg->create_question_truefalse($lesson);
        $wiki = $g->create_module('wiki', $args + ['wikimode' => 'collaborative', 'groupmode' => SEPARATEGROUPS]);
        $wp = $g->get_plugin_generator('mod_wiki')->create_page($wiki, [
            'title' => 'Principles', 'content' => '<p>Wiki body.</p>', 'format' => 'html', 'group' => $group->id,
        ]);
        $g->get_plugin_generator('mod_wiki')->create_page($wiki, [
            'title' => 'Examples', 'format' => 'html', 'group' => $group->id,
        ]);
        $data = $g->create_module('data', $args + ['approval' => 1, 'groupmode' => SEPARATEGROUPS]);
        $dg = $g->get_plugin_generator('mod_data');
        $field = $dg->create_field((object) ['name' => 'Summary', 'type' => 'textarea'], $data)->field->id;
        $other = $dg->create_field((object) ['name' => 'Extra', 'type' => 'text'], $data)->field->id;
        $rid = $dg->create_entry($data, [$field => 'Selected facts.', $other => 'Not selected.'], $group->id);
        $DB->set_field('data_records', 'approved', 1, ['id' => $rid]);
        $cell = $DB->get_field('data_content', 'id', ['recordid' => $rid, 'fieldid' => $field], MUST_EXIST);
        $keys = [
            source_selection::key($lesson->cmid, 'l' . $page->id),
            source_selection::key($wiki->cmid, 'w' . $wp->id),
            source_selection::key($data->cmid, 'd' . $cell),
        ];
        $catalog = source_catalog::list_for_teacher($course->id);
        $this->assertArrayNotHasKey('l' . $question->id, $catalog[$lesson->cmid]['entries']);
        $this->assertCount(2, $catalog[$data->cmid]['records'][$rid]);
        $PAGE->set_context(\context_module::instance($coach->cmid));
        $PAGE->set_url('/mod/aicoach/prepare.php', ['id' => $coach->cmid]);
        $form = new \mod_aicoach\form\sources(null, [
            'cmid' => $coach->cmid, 'catalog' => $catalog, 'sectionnames' => [0 => 'General'],
        ]);
        $doc = new \DOMDocument();
        $doc->loadHTML($form->render(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new \DOMXPath($doc);
        foreach (['lesson' => [$lesson->cmid, 1], 'wiki' => [$wiki->cmid, 2]] as $type => [$cmid, $count]) {
            $groupid = 'aicoach-' . $type . '-' . $cmid;
            $grouppath = '//details[@id="' . $groupid . '"]';
            $toggle = $xpath->query($grouppath . '//input[@data-aicoach-select-all and not(@name)]')->item(0);
            $this->assertNotNull($toggle);
            $label = $xpath->query($grouppath . '//label[@for="' . $toggle->getAttribute('id') . '"]')->item(0);
            $this->assertSame(get_string('selectall'), $label->textContent);
            $scope = $xpath->query('ancestor::*[@role="group"][1]', $toggle)->item(0);
            $summary = $xpath->query($grouppath . '/summary')->item(0);
            $this->assertSame($summary->getAttribute('id'), $scope->getAttribute('aria-labelledby'));
            $this->assertSame($count, $xpath->query($grouppath . '//input[@type="checkbox" and @name]')->length);
        }
        $dbrow = '//details[@id="aicoach-data-' . $data->cmid . '"]';
        $master = $xpath->query($dbrow . '//input[@data-aicoach-select-all and not(@name)]')->item(0);
        $this->assertNotNull($master);
        $this->assertSame(1, $xpath->query('ancestor::details[1][@id="aicoach-data-' . $data->cmid . '"]', $master)->length);
        $firstrecord = $xpath->query('following::details[1]', $master)->item(0);
        $this->assertSame('aicoach-data-' . $data->cmid . '-record-' . $rid, $firstrecord->getAttribute('id'));
        $label = $xpath->query($dbrow . '//label[@for="' . $master->getAttribute('id') . '"]')->item(0);
        $this->assertSame(get_string('selectall'), $label->textContent);
        $row = '//details[@id="aicoach-data-' . $data->cmid . '-record-' . $rid . '"]';
        $this->assertSame(1, $xpath->query($row . '//input[@data-aicoach-select-all and not(@name)]')->length);
        $this->assertSame(2, $xpath->query($row . '//input[@type="checkbox" and @name]')->length);
        source_selection::save($coach->cmid, $keys, 'Read the selected sources.');
        $snapshot = question_preview::snapshot($coach->cmid);
        $passages = $snapshot['passages'];
        $this->assertCount(3, $passages);
        $this->assertSame('Lesson body.', $passages['cm' . $lesson->cmid . 'l' . $page->id]['text']);
        $this->assertSame('Wiki body.', $passages['cm' . $wiki->cmid . 'w' . $wp->id]['text']);
        $selected = $passages['cm' . $data->cmid . 'd' . $cell];
        $this->assertSame('Selected facts.', $selected['text']);
        $this->assertStringContainsString('rid=' . $rid, $selected['url']);
        wiki_save_page($wp, '<p>Wiki updated.</p>', get_admin()->id);
        $changed = question_preview::snapshot($coach->cmid);
        $this->assertNotSame($snapshot['fingerprint'], $changed['fingerprint']);
        $this->setUser($student);
        $this->assertSame($changed['passages'], learner_access::snapshot($coach->cmid)['passages']);
        $DB->set_field('data_records', 'approved', 0, ['id' => $rid]);
        $this->assert_unavailable($course->id, $keys[2]);
        $DB->set_field('data_records', 'approved', 1, ['id' => $rid]);
        groups_remove_member($group, $student);
        rebuild_course_cache($course->id, true);
        $this->assert_unavailable($course->id, $keys[1]);
        $this->assert_unavailable($course->id, $keys[2]);
        $DB->set_field('lesson', 'available', time() + DAYSECS, ['id' => $lesson->id]);
        $this->assert_unavailable($course->id, $keys[0]);
    }

    /**
     * Submit ten five-field records, then verify saved cells, citations and independent deselection.
     */
    public function test_select_all_fifty_database_fields(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $coach = $g->create_module('aicoach', ['course' => $course->id]);
        $data = $g->create_module('data', ['course' => $course->id]);
        $dg = $g->get_plugin_generator('mod_data');
        $fields = [];
        foreach (['Feature', 'Type', 'Description', 'Example', 'Tip'] as $name) {
            $fieldid = $dg->create_field((object) ['type' => 'text', 'name' => $name], $data)->field->id;
            $fields[$fieldid] = $name;
        }
        $expected = [];
        for ($i = 1; $i <= 10; $i++) {
            $values = array_map(static fn($name) => "$name $i", $fields);
            $dg->create_entry($data, $values);
            array_push($expected, ...array_values($values));
        }
        $catalog = source_catalog::list_for_teacher($course->id);
        $keys = array_map(
            static fn($key) => source_selection::key($data->cmid, $key),
            array_keys($catalog[$data->cmid]['entries'])
        );
        $this->assertCount(50, $keys);
        $this->assertCount(1, source_selection::group_keys($keys));
        $PAGE->set_context(\context_module::instance($coach->cmid));
        $PAGE->set_url('/mod/aicoach/prepare.php', ['id' => $coach->cmid]);
        \mod_aicoach\form\sources::mock_submit([
            'id' => $coach->cmid, 'objectives' => 'Read the records.', 'sources' => array_fill_keys($keys, 1),
        ]);
        $form = new \mod_aicoach\form\sources(null, [
            'cmid' => $coach->cmid, 'catalog' => $catalog, 'sectionnames' => [0 => 'General'],
        ]);
        $submitted = $form->get_data();
        $this->assertNotNull($submitted);
        source_selection::save($coach->cmid, array_keys(array_filter($submitted->sources)), $submitted->objectives);
        $this->assertEqualsCanonicalizing($keys, source_selection::selected($coach->cmid));
        $dg->create_entry($data, $fields);
        $passages = question_preview::snapshot($coach->cmid)['passages'];
        $this->assertEqualsCanonicalizing($expected, array_column($passages, 'text'));
        $removed = array_pop($keys);
        source_selection::save($coach->cmid, $keys, $submitted->objectives);
        $remaining = question_preview::snapshot($coach->cmid)['passages'];
        [, $itemkey] = source_selection::decode($removed);
        $this->assertCount(49, $remaining);
        $this->assertArrayNotHasKey('cm' . $data->cmid . $itemkey, $remaining);
    }

    /**
     * Ensure an inaccessible selection yields no material.
     *
     * @param int $courseid Course under test.
     * @param string $key Selected child.
     */
    private function assert_unavailable(int $courseid, string $key): void {
        try {
            source_material::extract($courseid, [$key]);
            $this->fail('Inaccessible content was returned.');
        } catch (\moodle_exception $e) {
            $this->assertSame('sourceunavailable', $e->errorcode);
        }
    }

    /**
     * Individual subwiki ownership is checked on every read even when the page ID is known.
     */
    public function test_individual_wiki_ownership(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $student = $g->create_user();
        $peer = $g->create_user();
        $g->enrol_user($student->id, $course->id, 'student');
        $g->enrol_user($peer->id, $course->id, 'student');
        $wiki = $g->create_module('wiki', ['course' => $course->id, 'wikimode' => 'individual']);
        $wp = $g->get_plugin_generator('mod_wiki')->create_page($wiki, ['userid' => $student->id, 'format' => 'html']);
        $key = source_selection::key($wiki->cmid, 'w' . $wp->id);
        $this->setUser($student);
        $this->assertCount(1, source_material::extract($course->id, [$key]));
        $this->setUser($peer);
        $this->assert_unavailable($course->id, $key);
    }
}
