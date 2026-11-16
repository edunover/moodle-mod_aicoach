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

use mod_aicoach\local\course_access;
use mod_aicoach\local\question_preview;
use mod_aicoach\local\source_catalog;
use mod_aicoach\local\source_selection;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\course_access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\question_preview::class)]
/**
 * Regressions for preparation services called after Moodle initializes the theme.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\course_access
 * @covers     \mod_aicoach\local\question_preview
 */
final class preparation_page_test extends \advanced_testcase {
    /**
     * Set up an authenticated teacher and an output page, as prepare.php does.
     *
     * @return array Course, activity, teacher, initialized theme, Page and Book.
     */
    private function page_fixture(): array {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $activity = $generator->create_module('aicoach', ['course' => $course->id]);
        $generator = $this->getDataGenerator();
        $page = $generator->create_module('page', [
            'course' => $course->id, 'content' => '<p>Le cron exécute les tâches planifiées.</p>',
            'contentformat' => FORMAT_HTML,
        ]);
        $book = $generator->create_module('book', ['course' => $course->id]);
        $books = $generator->get_plugin_generator('mod_book');
        $books->create_chapter(['bookid' => $book->id, 'pagenum' => 1, 'content' => 'Première notion']);
        $books->create_chapter(['bookid' => $book->id, 'pagenum' => 2, 'content' => 'Deuxième notion']);
        $teacher = $generator->create_user();
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->setUser($teacher);
        $cm = get_coursemodule_from_id('aicoach', $activity->cmid, 0, false, MUST_EXIST);
        require_login($course, false, $cm);
        $PAGE->set_url('/mod/aicoach/prepare.php', ['id' => $activity->cmid]);
        $PAGE->set_context(\context_module::instance($activity->cmid));
        // Force the same state reached by a form renderer or formatted course title.
        $theme = $PAGE->theme;
        return [$course, $activity, $teacher, $theme, $page, $book];
    }

    /**
     * Opening the form without a selection must not reset the initialized page.
     */
    public function test_empty_selection_after_theme_setup(): void {
        global $PAGE;
        [$course, $activity, , $theme] = $this->page_fixture();
        $form = new \mod_aicoach\form\sources(null, [
            'cmid' => $activity->cmid, 'catalog' => source_catalog::list_for_teacher($course->id),
            'sectionnames' => [],
        ]);
        $this->assertStringContainsString('name="sesskey"', $form->render());
        $this->assertSame([], source_selection::selected($activity->cmid));
        $this->assertSame($theme, $PAGE->theme);
        $this->assertEquals($course->id, $PAGE->course->id);
        $this->assertEquals($activity->cmid, $PAGE->context->instanceid);
    }

    /**
     * Save, extract multiple resources and call the native adapter after theme setup.
     */
    public function test_preview_after_theme_setup(): void {
        global $PAGE;
        [$course, $activity, $teacher, $theme, $page, $book] = $this->page_fixture();
        source_selection::save($activity->cmid, [$page->cmid, $book->cmid], 'Comprendre le cron');
        $snapshot = question_preview::snapshot($activity->cmid);
        $this->assertCount(3, $snapshot['passages']);
        $token = question_preview::issue_token($activity->cmid, $snapshot['fingerprint']);
        \core_ai\manager::user_policy_accepted($teacher->id, $PAGE->context->id);
        $response = new \core_ai\aiactions\responses\response_generate_text(true);
        $response->set_response_data(['generatedcontent' => json_encode([
            'question' => 'Quel est le rôle du cron ?', 'answer' => 'Exécuter les tâches planifiées.',
            'sourceid' => 'cm' . $page->cmid, 'quote' => $snapshot['passages']['cm' . $page->cmid]['text'],
        ])]);
        $manager = $this->createMock(\core_ai\manager::class);
        if (method_exists(\core_ai\manager::class, 'is_action_enabled_in_context')) {
            $manager->method('is_action_enabled_in_context')->willReturn(true);
        }
        $manager->expects($this->once())->method('process_action')->willReturn($response);
        $adapter = new \mod_aicoach\local\ai\moodle_text_generator($manager);
        $result = question_preview::generate($activity->cmid, $snapshot['fingerprint'], $token, $adapter);
        $this->assertSame('Quel est le rôle du cron ?', $result['question']);
        $this->assertSame($theme, $PAGE->theme);
        $this->assertEquals($course->id, $PAGE->course->id);
        $this->assertEquals($activity->cmid, $PAGE->context->instanceid);
    }

    /**
     * A logged-in user without course access cannot read its sources.
     */
    public function test_unenrolled_user_is_denied(): void {
        [$course] = $this->page_fixture();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        course_access::require_access($course->id);
    }

    /**
     * A suspended enrolment must not grant access after rendering starts.
     */
    public function test_suspended_enrolment_is_denied(): void {
        [$course] = $this->page_fixture();
        $generator = $this->getDataGenerator();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->setUser($student);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        course_access::require_access($course->id);
    }

    /**
     * Course visibility remains enforced for an otherwise enrolled reader.
     */
    public function test_hidden_course_is_denied(): void {
        global $DB;
        [$course] = $this->page_fixture();
        $generator = $this->getDataGenerator();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $DB->set_field('course', 'visible', 0, ['id' => $course->id]);
        $this->setUser($student);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        course_access::require_access($course->id);
    }

    /**
     * Authentication is still required when a service is called independently.
     */
    public function test_anonymous_access_is_denied(): void {
        [$course] = $this->page_fixture();
        $this->setUser(null);
        $this->expectException(\require_login_exception::class);
        course_access::require_access($course->id);
    }
}
