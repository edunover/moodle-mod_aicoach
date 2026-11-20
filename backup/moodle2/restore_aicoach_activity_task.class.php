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

/**
 * Native restore task with late source reconciliation.
 *
 * @package    mod_aicoach
 * @category   backup
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/mod/aicoach/backup/moodle2/restore_aicoach_stepslib.php');

/**
 * Restore configuration and wait for all course modules before reconnecting sources.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_aicoach_activity_task extends restore_activity_task {
    /**
     * Native completion and activity logs are controlled separately from per-activity userinfo.
     *
     * Keep this override local to the coach; other activities retain the course-level setting.
     *
     * @param string $name Setting name.
     * @return mixed Setting value, or false for learner completion data and activity logs.
     */
    public function get_setting_value($name) {
        return in_array($name, ['userscompletion', 'logs'], true) ? false : parent::get_setting_value($name);
    }

    /**
     * Keep learner data disabled for configuration-only backups.
     */
    protected function define_my_settings() {
        $userinfo = $this->get_setting('userinfo');
        $userinfo->set_value(false);
        $userinfo->set_status(base_setting::LOCKED_BY_CONFIG);
    }

    /**
     * Add the activity restore structure.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_aicoach_activity_structure_step('aicoach_structure', 'aicoach.xml'));
    }

    /**
     * Reconcile only after every activity in this restore has its final ID.
     */
    public function after_restore() {
        if (!$this->get_activityid()) {
            return;
        }
        $restoreid = $this->get_restoreid();
        $mapping = static function (int $oldid) use ($restoreid): int {
            $record = restore_dbops::get_backup_ids_record($restoreid, 'course_module', $oldid);
            return $record ? (int) $record->newitemid : 0;
        };
        \mod_aicoach\local\source_restore::resolve(
            (int) $this->get_activityid(),
            $mapping,
            $this->is_samesite() && (int) $this->get_old_courseid() === (int) $this->get_courseid(),
            static function (int $oldid, string $type) use ($restoreid): int {
                $record = restore_dbops::get_backup_ids_record($restoreid, $type, $oldid);
                return $record ? (int) $record->newitemid : 0;
            }
        );
    }

    /**
     * Decode links in the description only; objectives remain plain text.
     *
     * @return restore_decode_content[] Content mappings.
     */
    public static function define_decode_contents() {
        return [new restore_decode_content('aicoach', ['intro'], 'aicoach')];
    }

    /**
     * Decode native coach links to their destination IDs.
     *
     * @return restore_decode_rule[] URL mappings.
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('AICOACHVIEW', '/mod/aicoach/view.php?id=$1', 'course_module'),
            new restore_decode_rule('AICOACHINDEX', '/mod/aicoach/index.php?id=$1', 'course'),
        ];
    }

    /**
     * No legacy module logs are exported.
     *
     * @return array Empty log rules.
     */
    public static function define_restore_log_rules() {
        return [];
    }

    /**
     * No legacy course logs are exported.
     *
     * @return array Empty log rules.
     */
    public static function define_restore_log_rules_for_course() {
        return [];
    }
}
