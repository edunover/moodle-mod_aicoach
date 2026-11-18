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
     * A Page selected before Folder support keeps its original selection key on upgrade.
     */
    public function test_existing_page_selection_survives_folder_upgrade(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/aicoach/db/upgrade.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $coach = $generator->create_module('aicoach', ['course' => $course->id]);
        $page = $generator->create_module('page', ['course' => $course->id]);
        $dbman = $DB->get_manager();
        $table = new \xmldb_table('aicoach_sources');
        $oldindex = new \xmldb_index('aicoach-cmid', XMLDB_INDEX_UNIQUE, ['aicoachid', 'cmid']);
        $newindex = new \xmldb_index('aicoach-cmid-filekey', XMLDB_INDEX_UNIQUE, ['aicoachid', 'cmid', 'filekey']);
        $dbman->add_index($table, $oldindex);
        $dbman->drop_index($table, $newindex);
        $dbman->drop_field($table, new \xmldb_field('filekey'));
        $DB->insert_record('aicoach_sources', (object) ['aicoachid' => $coach->id, 'cmid' => $page->cmid]);
        set_config('version', 2026111803, 'mod_aicoach');
        $this->assertTrue(xmldb_aicoach_upgrade(2026111803));
        upgrade_finished();
        $this->assertFalse($dbman->index_exists($table, $oldindex));
        $this->assertTrue($dbman->index_exists($table, $newindex));
        $this->assertSame([(int) $page->cmid], \mod_aicoach\local\source_selection::selected($coach->cmid));
    }

    /**
     * Restoration review metadata is nullable and does not invalidate existing selections or completion rules.
     */
    public function test_restore_upgrade_preserves_existing_configuration(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/aicoach/db/upgrade.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $activity = $g->create_module('aicoach', ['course' => $course->id, 'completionattempt' => 1]);
        $page = $g->create_module('page', ['course' => $course->id]);
        \mod_aicoach\local\source_selection::save($activity->cmid, [$page->cmid], 'Objectif conservé');
        $before = $DB->get_record('aicoach', ['id' => $activity->id]);
        $table = new \xmldb_table('aicoach');
        $field = new \xmldb_field('restorepending');
        $DB->get_manager()->drop_field($table, $field);
        set_config('version', 2026111706, 'mod_aicoach');
        $this->assertTrue(xmldb_aicoach_upgrade(2026111706));
        upgrade_finished();
        $this->assertEquals($before, $DB->get_record('aicoach', ['id' => $activity->id]));
        $this->assertSame([(int) $page->cmid], \mod_aicoach\local\source_selection::selected($activity->cmid));
        $this->assertEquals(2026111804, get_config('mod_aicoach', 'version'));
    }

    /**
     * Adding participation completion leaves every existing activity's native tracking choice untouched.
     */
    public function test_completion_upgrade_does_not_enable_existing_activities(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/aicoach/db/upgrade.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enablecompletion', 1);
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $activities = [];
        foreach ([COMPLETION_TRACKING_NONE, COMPLETION_TRACKING_MANUAL, COMPLETION_TRACKING_AUTOMATIC] as $mode) {
            $activity = $this->getDataGenerator()->create_module('aicoach', [
                'course' => $course->id, 'completion' => $mode, 'completionattempt' => 0,
            ]);
            $activities[$activity->id] = $DB->get_record('course_modules', ['id' => $activity->cmid]);
        }
        $table = new \xmldb_table('aicoach');
        $field = new \xmldb_field('completionattempt');
        $DB->get_manager()->drop_field($table, $field);
        set_config('version', 2026111704, 'mod_aicoach');
        $this->assertTrue(xmldb_aicoach_upgrade(2026111704));
        upgrade_finished();
        $this->assertTrue($DB->get_manager()->field_exists($table, $field));
        $this->assertEquals(2026111804, get_config('mod_aicoach', 'version'));
        foreach ($activities as $id => $cm) {
            $this->assertEquals(0, $DB->get_field('aicoach', 'completionattempt', ['id' => $id]));
            $this->assertEquals($cm, $DB->get_record('course_modules', ['id' => $cm->id]));
        }
        $DB->set_field('aicoach', 'completionattempt', 1, ['id' => $id]);
        $this->assertTrue(xmldb_aicoach_upgrade(2026111804));
        $this->assertEquals(1, $DB->get_field('aicoach', 'completionattempt', ['id' => $id]));
    }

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
        $this->assertEquals(2026111804, get_config('mod_aicoach', 'version'));
        $saved = $DB->get_record('aicoach', ['id' => $activity->id], '*', MUST_EXIST);
        $this->assertSame('Objectif à préserver', $saved->objectives);
        $this->assertEquals(3, $saved->difficulty);
        $this->assertTrue(xmldb_aicoach_upgrade(2026111804));
    }

    /**
     * Upgrade the released teacher-only schema without losing existing sources or settings.
     */
    public function test_upgrade_from_teacher_preview(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/aicoach/db/upgrade.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('aicoach', ['course' => $course->id]);
        $dbman = $DB->get_manager();
        $dbman->drop_table(new \xmldb_table('aicoach_turns'));
        $dbman->drop_table(new \xmldb_table('aicoach_attempts'));
        $dbman->drop_field(new \xmldb_table('aicoach'), new \xmldb_field('retentiondays'));
        set_config('version', 2026111604, 'mod_aicoach');
        $this->assertTrue(xmldb_aicoach_upgrade(2026111604));
        $this->assertTrue($dbman->table_exists(new \xmldb_table('aicoach_attempts')));
        $this->assertTrue($dbman->field_exists(new \xmldb_table('aicoach_turns'), new \xmldb_field('dialogue')));
        $this->assertEquals(30, $DB->get_field('aicoach', 'retentiondays', ['id' => $activity->id]));
        $this->assertSame($activity->objectives, $DB->get_field('aicoach', 'objectives', ['id' => $activity->id]));
        $this->assertEquals(2026111804, get_config('mod_aicoach', 'version'));
    }
    /**
     * Old levels map to compatible profiles without rewriting attempt history or choosing accessibility implicitly.
     */
    public function test_four_profiles_preserve_historical_levels(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/aicoach/db/upgrade.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $user = $g->create_user();
        $activities = [];
        foreach ([1 => 12, 2 => 12, 3 => 13, 4 => 13, 5 => 13, 6 => 14] as $old => $new) {
            $activity = $g->create_module('aicoach', ['course' => $course->id]);
            $DB->set_field('aicoach', 'languagelevel', $old, ['id' => $activity->id]);
            $activities[$activity->id] = $new;
        }
        $id = $DB->insert_record('aicoach_attempts', (object) [
            'aicoachid' => $activity->id, 'userid' => $user->id, 'startkey' => str_repeat('b', 64),
            'fingerprint' => str_repeat('f', 64), 'initialdifficulty' => 3, 'progression' => 'constant',
            'languagelevels' => '[1,2,3,4,5,6,null]', 'summary' => '[{"question":"Keep this question"}]',
        ]);
        $before = $DB->get_record('aicoach_attempts', ['id' => $id]);
        $defaults = [[1, 12], [2, 12], [3, 13], [4, 13], [5, 13], [6, 14], [11, 11], ['bad', 13], [null, null]];
        foreach ($defaults as [$old, $new]) {
            if ($old === null) {
                unset_config('defaultlanguagelevel', 'mod_aicoach');
            } else {
                set_config('defaultlanguagelevel', $old, 'mod_aicoach');
            }
            set_config('version', 2026111703, 'mod_aicoach');
            $this->assertTrue(xmldb_aicoach_upgrade(2026111703));
            upgrade_finished();
            foreach ($activities as $activityid => $expected) {
                $this->assertEquals($expected, $DB->get_field('aicoach', 'languagelevel', ['id' => $activityid]));
            }
            $value = get_config('mod_aicoach', 'defaultlanguagelevel');
            $this->assertSame($new === null ? false : (string) $new, $value);
            $this->assertEquals($before, $DB->get_record('aicoach_attempts', ['id' => $id]));
            $this->assertEquals(13, $DB->get_columns('aicoach', false)['languagelevel']->default_value);
        }
        $this->assertTrue(xmldb_aicoach_upgrade(2026111804));
    }

    /**
     * Old attempts remain unknown rather than being assigned today's language setting during migration.
     */
    public function test_report_and_name_migration(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/aicoach/db/upgrade.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $activity = $g->create_module('aicoach', ['course' => $course->id, 'languagelevel' => 14]);
        $user = $g->create_user();
        $id = $DB->insert_record('aicoach_attempts', (object) [
            'aicoachid' => $activity->id, 'userid' => $user->id, 'startkey' => str_repeat('a', 64),
            'fingerprint' => str_repeat('f', 64), 'initialdifficulty' => 2, 'progression' => 'constant',
        ]);
        $manager = $DB->get_manager();
        $manager->drop_field(new \xmldb_table('aicoach'), new \xmldb_field('coachname'));
        $manager->drop_field(new \xmldb_table('aicoach_attempts'), new \xmldb_field('languagelevels'));
        set_config('version', 2026111702, 'mod_aicoach');
        $this->assertTrue(xmldb_aicoach_upgrade(2026111702));
        upgrade_finished();
        $record = $DB->get_record('aicoach_attempts', ['id' => $id]);
        $this->assertNull($record->languagelevels);
        $this->assertEquals(2, $record->initialdifficulty);
        $this->assertSame('constant', $record->progression);
        $this->assertSame('', $DB->get_field('aicoach', 'coachname', ['id' => $activity->id]));
        $this->assertEquals(14, $DB->get_field('aicoach', 'languagelevel', ['id' => $activity->id]));
    }
}
