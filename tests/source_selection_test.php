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

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\source_selection::class)]
/**
 * Teacher preparation integration and boundary tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aicoach\local\source_selection
 */
final class source_selection_test extends \advanced_testcase {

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
     * Save objectives, deduplicate sources and replace the previous selection.
     */
    public function test_save_and_replace(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid, $page->cmid], 'Comprendre le cron');
        $this->assertSame([(int) $page->cmid], \mod_aicoach\local\source_selection::selected($activity->cmid));
        $this->assertSame('Comprendre le cron', $DB->get_field('aicoach', 'objectives', ['id' => $activity->id]));
        \mod_aicoach\local\source_selection::save($activity->cmid, [], 'Autre objectif');
        $this->assertSame([], \mod_aicoach\local\source_selection::selected($activity->cmid));
    }

    /**
     * A cross-course reference is rejected before replacing a valid selection.
     */
    public function test_foreign_source_preserves_selection(): void {
        global $DB;
        [$activity, $page] = $this->fixture();
        $this->setAdminUser();
        $other = $this->getDataGenerator()->create_course();
        $foreign = $this->getDataGenerator()->create_module('page', ['course' => $other->id]);
        \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid], 'Original');
        try {
            \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid, $foreign->cmid], 'Changed');
            $this->fail('Cross-course source accepted');
        } catch (\moodle_exception $exception) {
            $this->assertSame('sourceunavailable', $exception->errorcode);
        }
        $this->assertSame([(int) $page->cmid], \mod_aicoach\local\source_selection::selected($activity->cmid));
        $this->assertSame('Original', $DB->get_field('aicoach', 'objectives', ['id' => $activity->id]));
    }

    /**
     * A coach or unsupported activity cannot be injected into the selection.
     */
    public function test_unsupported_source(): void {
        [$activity] = $this->fixture();
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('sourceunavailable', 'mod_aicoach'));
        \mod_aicoach\local\source_selection::save($activity->cmid, [$activity->cmid], 'Objectif');
    }

    /**
     * A learner cannot save the teacher configuration.
     */
    public function test_student_cannot_save(): void {
        [$activity, $page] = $this->fixture();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $activity->course, 'student');
        $this->setUser($student);
        $this->expectException(\required_capability_exception::class);
        \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid], 'Objectif');
    }

    /**
     * Source count is bounded at the persistence boundary.
     */
    public function test_source_count_limit(): void {
        [$activity, $page] = $this->fixture();
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('toomanysources', 'mod_aicoach'));
        \mod_aicoach\local\source_selection::save($activity->cmid, array_fill(0, 21, $page->cmid), 'Objectif');
    }

    /**
     * Objectives must fit the prompt budget.
     */
    public function test_objectives_limit(): void {
        [$activity, $page] = $this->fixture();
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidobjectives', 'mod_aicoach'));
        \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid], str_repeat('a', 4001));
    }

    /**
     * Deleting an activity also removes its source references.
     */
    public function test_delete_activity_cleans_sources(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/aicoach/lib.php');
        [$activity, $page] = $this->fixture();
        \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid], 'Objectif');
        aicoach_delete_instance($activity->id);
        $this->assertFalse($DB->record_exists('aicoach_sources', ['aicoachid' => $activity->id]));
    }
}
