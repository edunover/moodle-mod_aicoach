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

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\source_material::class)]
/**
 * Teacher preparation integration and boundary tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\source_material
 */
final class source_material_test extends \advanced_testcase {
    /**
     * Create a real editing teacher, activity and readable Page.
     *
     * @return array Activity, Page and teacher.
     */
    private function fixture(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_user();
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        $activity = $generator->create_module('aicoach', ['course' => $course->id]);
        $page = $generator->create_module('page', [
            'course' => $course->id, 'content' => '<p>Le cron exécute les tâches planifiées de Moodle.</p>',
            'contentformat' => FORMAT_HTML,
        ]);
        $this->setUser($teacher);
        return [$activity, $page, $teacher];
    }

    /**
     * Extract readable Page text with a stable source and a Moodle URL.
     */
    public function test_page_text(): void {
        [$activity, $page] = $this->fixture();
        $passages = \mod_aicoach\local\source_material::extract($activity->course, [$page->cmid]);
        $this->assertCount(1, $passages);
        $passage = $passages['cm' . $page->cmid];
        $this->assertStringContainsString('tâches planifiées', $passage['text']);
        $this->assertStringNotContainsString('<p>', $passage['text']);
        $this->assertSame((new \moodle_url('/mod/page/view.php', ['id' => $page->cmid]))->out(false), $passage['url']);
    }

    /**
     * Preserve chapter order while excluding hidden parents and their subchapters.
     */
    public function test_book_chapters(): void {
        [$activity] = $this->fixture();
        $generator = $this->getDataGenerator();
        $book = $generator->create_module('book', ['course' => $activity->course]);
        $books = $generator->get_plugin_generator('mod_book');
        $first = $books->create_chapter(['bookid' => $book->id, 'pagenum' => 1, 'content' => 'Première notion']);
        $books->create_chapter(['bookid' => $book->id, 'pagenum' => 2, 'hidden' => 1, 'content' => 'Secret parent']);
        $books->create_chapter(['bookid' => $book->id, 'pagenum' => 3, 'subchapter' => 1, 'content' => 'Secret enfant']);
        $last = $books->create_chapter(['bookid' => $book->id, 'pagenum' => 4, 'content' => 'Dernière notion']);
        $passages = \mod_aicoach\local\source_material::extract($activity->course, [$book->cmid]);
        $this->assertSame(['cm' . $book->cmid . 'ch' . $first->id, 'cm' . $book->cmid . 'ch' . $last->id], array_keys($passages));
        $this->assertStringNotContainsString('Secret', json_encode($passages));
    }

    /**
     * Large text remains whole; the configured byte limit counts all metadata exactly.
     */
    public function test_large_page_and_exact_corpus_boundary(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        $DB->set_field('page', 'content', str_repeat('a', 60000), ['id' => $page->id]);
        $passages = \mod_aicoach\local\source_material::extract($activity->course, [$page->cmid]);
        $this->assertSame(str_repeat('a', 60000), $passages['cm' . $page->cmid]['text']);
        $overhead = strlen(json_encode($passages, JSON_UNESCAPED_UNICODE)) - 60000;
        set_config('maxcorpusbytes', 40000, 'mod_aicoach');
        $DB->set_field('page', 'content', str_repeat('a', 40000 - $overhead), ['id' => $page->id]);
        $passages = \mod_aicoach\local\source_material::extract($activity->course, [$page->cmid]);
        $this->assertSame(40000, strlen(json_encode($passages, JSON_UNESCAPED_UNICODE)));
        $DB->set_field('page', 'content', str_repeat('a', 40001 - $overhead), ['id' => $page->id]);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('corpusbytesexceeded', 'mod_aicoach', (object) [
            'used' => 40001, 'limit' => 40000,
        ]));
        \mod_aicoach\local\source_material::extract($activity->course, [$page->cmid]);
    }

    /**
     * Hidden source content is denied when read by an enrolled learner.
     */
    public function test_hidden_module_for_learner(): void {
        [$activity] = $this->fixture();
        $hidden = $this->getDataGenerator()->create_module('page', ['course' => $activity->course, 'visible' => 0]);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $activity->course, 'student');
        $this->setUser($student);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        \mod_aicoach\local\source_material::extract($activity->course, [$hidden->cmid]);
    }

    /**
     * Re-evaluate conditional availability for the current reader.
     */
    public function test_availability_restriction(): void {
        global $CFG;
        [$activity] = $this->fixture();
        $CFG->enableavailability = true;
        $restricted = $this->getDataGenerator()->create_module('page', [
            'course' => $activity->course,
            'availability' => json_encode(['op' => '&', 'c' => [
                ['type' => 'date', 'd' => '>=', 't' => time() + 86400],
            ], 'showc' => [false]]),
        ]);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $activity->course, 'student');
        $this->setUser($student);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        \mod_aicoach\local\source_material::extract($activity->course, [$restricted->cmid]);
    }

    /**
     * Module-specific read capability is required even for a course teacher.
     */
    public function test_module_capability(): void {
        global $DB;
        [$activity, $page, $teacher] = $this->fixture();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('mod/page:view', CAP_PROHIBIT, $roleid, \context_module::instance($page->cmid)->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($teacher);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        \mod_aicoach\local\source_material::extract($activity->course, [$page->cmid]);
    }

    /**
     * Do not silently truncate content to meet a model budget.
     */
    public function test_oversized_source(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        $DB->set_field('page', 'content', str_repeat('x', 500001), ['id' => $page->id]);
        try {
            \mod_aicoach\local\source_material::extract($activity->course, [$page->cmid]);
            $this->fail('Oversized corpus accepted.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('corpusbytesexceeded', $exception->errorcode);
            $this->assertSame(500000, $exception->a->limit);
            $this->assertGreaterThan(500001, $exception->a->used);
        }
    }

    /**
     * A source containing only media is not mistaken for usable teaching text.
     */
    public function test_media_only_source(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        $DB->set_field('page', 'content', '<img src="https://example.invalid/image.png" alt="An image">', ['id' => $page->id]);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('emptysource', 'mod_aicoach'));
        \mod_aicoach\local\source_material::extract($activity->course, [$page->cmid]);
    }

    /**
     * A deleted source reference fails closed instead of using stale content.
     */
    public function test_deleted_source(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        [$activity, $page] = $this->fixture();
        \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid], 'Objectif');
        if (method_exists(\core_courseformat\local\cmactions::class, 'delete')) {
            \core_courseformat\formatactions::cm($activity->course)->delete($page->cmid);
        } else {
            course_delete_module($page->cmid);
        }
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        \mod_aicoach\local\question_preview::snapshot($activity->cmid);
    }
}
