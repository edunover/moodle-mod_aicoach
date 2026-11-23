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

#[\PHPUnit\Framework\Attributes\CoversFunction('aicoach_add_instance')]
#[\PHPUnit\Framework\Attributes\CoversFunction('aicoach_update_instance')]
#[\PHPUnit\Framework\Attributes\CoversFunction('aicoach_delete_instance')]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\configuration::class)]
/**
 * Moodle database integration tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::aicoach_add_instance
 * @covers     ::aicoach_update_instance
 * @covers     ::aicoach_delete_instance
 * @covers     \mod_aicoach\local\configuration
 */
final class lib_test extends \advanced_testcase {
    /**
     * Site defaults affect new activities without an explicit choice; invalid defaults fall back to Adult.
     */
    public function test_site_language_default_preserves_activity_choices(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/aicoach/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $this->assertSame(13, \mod_aicoach\local\configuration::default_language_level());
        foreach ([11, 12, 13, 14] as $level) {
            set_config('defaultlanguagelevel', $level, 'mod_aicoach');
            $this->assertSame($level, \mod_aicoach\local\configuration::default_language_level());
        }
        set_config('defaultlanguagelevel', 12, 'mod_aicoach');
        $first = $this->getDataGenerator()->create_module('aicoach', ['course' => $course->id]);
        $chosen = $this->getDataGenerator()->create_module('aicoach', ['course' => $course->id, 'languagelevel' => 14]);
        $this->assertEquals(12, $DB->get_field('aicoach', 'languagelevel', ['id' => $first->id]));
        $this->assertEquals(14, $DB->get_field('aicoach', 'languagelevel', ['id' => $chosen->id]));
        set_config('defaultlanguagelevel', 13, 'mod_aicoach');
        $third = $this->getDataGenerator()->create_module('aicoach', ['course' => $course->id]);
        $this->assertEquals(13, $DB->get_field('aicoach', 'languagelevel', ['id' => $third->id]));
        $first->instance = $first->id;
        unset($first->languagelevel);
        $this->assertTrue(aicoach_update_instance($first));
        $this->assertEquals(12, $DB->get_field('aicoach', 'languagelevel', ['id' => $first->id]));
        $this->assertEquals(14, $DB->get_field('aicoach', 'languagelevel', ['id' => $chosen->id]));
        foreach ([0, 1, 5, 6, 10, 15, '', '11.5', 'invalid'] as $value) {
            set_config('defaultlanguagelevel', $value, 'mod_aicoach');
            $this->assertSame(13, \mod_aicoach\local\configuration::default_language_level());
        }
    }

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
        $this->assertEquals(13, $DB->get_field('aicoach', 'languagelevel', ['id' => $activity->id]));
        $activity->instance = $activity->id;
        $activity->difficulty = 3;
        $activity->languagelevel = 14;
        $this->assertEquals(0, $DB->get_field('aicoach', 'teachingmarkers', ['id' => $activity->id]));
        $activity->teachingmarkers = 1;
        $this->assertTrue(aicoach_update_instance($activity));
        $this->assertEquals(3, $DB->get_field('aicoach', 'difficulty', ['id' => $activity->id]));
        $this->assertEquals(14, $DB->get_field('aicoach', 'languagelevel', ['id' => $activity->id]));
        $this->assertEquals(1, $DB->get_field('aicoach', 'teachingmarkers', ['id' => $activity->id]));
        $activity->teachingmarkers = 0;
        $this->assertTrue(aicoach_update_instance($activity));
        $this->assertEquals(0, $DB->get_field('aicoach', 'teachingmarkers', ['id' => $activity->id]));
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
        $this->getDataGenerator()->get_plugin_generator('mod_aicoach')->enable_beta();
        $this->expectException(\invalid_parameter_exception::class);
        aicoach_add_instance((object) ['name' => 'Invalid activity']);
    }

    /**
     * Settings can omit objectives without clearing those saved during preparation.
     */
    public function test_settings_preserve_prepared_objectives(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/aicoach/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $settings = (object) [
            'course' => $course->id, 'name' => 'Coach', 'intro' => '', 'introformat' => FORMAT_HTML,
            'maxattempts' => 3, 'maxquestions' => 10, 'difficulty' => 1,
            'progression' => 'constant', 'historymode' => 'summary',
        ];
        $this->getDataGenerator()->get_plugin_generator('mod_aicoach')->enable_beta();
        $id = aicoach_add_instance(clone $settings);
        $this->assertSame('', $DB->get_field('aicoach', 'objectives', ['id' => $id]));
        $activity = $this->getDataGenerator()->create_module('aicoach', ['course' => $course->id]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid], 'Comprendre les sources sélectionnées');
        $settings->instance = $activity->id;
        $settings->difficulty = 3;
        $this->assertTrue(aicoach_update_instance($settings));
        $this->assertSame('Comprendre les sources sélectionnées', $DB->get_field('aicoach', 'objectives', ['id' => $activity->id]));
        $this->assertEquals(3, $DB->get_field('aicoach', 'difficulty', ['id' => $activity->id]));
    }
}
