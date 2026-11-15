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

#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_aicoach_upgrade')]
/**
 * Migration from the original installed scaffold.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::xmldb_aicoach_upgrade
 */
final class upgrade_test extends \advanced_testcase {
    /**
     * Create the new table without losing an existing activity's configuration.
     */
    public function test_upgrade_preserves_activity(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/aicoach/db/upgrade.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('aicoach', [
            'course' => $course->id, 'objectives' => 'Objectif à préserver', 'difficulty' => 3,
        ]);
        $table = new \xmldb_table('aicoach_sources');
        $DB->get_manager()->drop_table($table);
        set_config('version', 2026111500, 'mod_aicoach');
        $this->assertTrue(xmldb_aicoach_upgrade(2026111500));
        $this->assertTrue($DB->get_manager()->table_exists($table));
        $this->assertEquals(2026111501, get_config('mod_aicoach', 'version'));
        $saved = $DB->get_record('aicoach', ['id' => $activity->id], '*', MUST_EXIST);
        $this->assertSame('Objectif à préserver', $saved->objectives);
        $this->assertEquals(3, $saved->difficulty);
        $this->assertTrue(xmldb_aicoach_upgrade(2026111501));
    }
}
