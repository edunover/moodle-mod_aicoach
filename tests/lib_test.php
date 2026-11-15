<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

namespace mod_aicoach;

/**
 * Moodle database integration tests.
 *
 * @covers ::aicoach_add_instance
 * @covers ::aicoach_update_instance
 * @covers ::aicoach_delete_instance
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

final class lib_test extends \advanced_testcase {
    /**
     * Create, update and delete a real activity in the test database.
     */
    public function test_lifecycle(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/aicoach/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('aicoach', ['course' => $course->id]);
        $this->assertTrue($DB->record_exists('aicoach', ['id' => $activity->id]));
        $activity->instance = $activity->id;
        $activity->difficulty = 3;
        $this->assertTrue(aicoach_update_instance($activity));
        $this->assertEquals(3, $DB->get_field('aicoach', 'difficulty', ['id' => $activity->id]));
        $this->assertTrue(aicoach_delete_instance($activity->id));
        $this->assertFalse(aicoach_delete_instance($activity->id));
    }

    /**
     * Reject invalid settings even when bypassing the form.
     */
    public function test_invalid_configuration_is_not_inserted(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/aicoach/lib.php');
        $this->resetAfterTest();
        $this->expectException(\invalid_parameter_exception::class);
        aicoach_add_instance((object) ['name' => 'Invalid activity']);
    }
}
