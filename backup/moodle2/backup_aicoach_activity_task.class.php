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
 * Native backup task for reusable coach configuration and source references.
 *
 * @package    mod_aicoach
 * @category   backup
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/mod/aicoach/backup/moodle2/backup_aicoach_stepslib.php');

/**
 * Back up a teaching activity without learner histories in this first milestone.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_aicoach_activity_task extends backup_activity_task {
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
     * Disable user data explicitly, including native completion data for this activity.
     */
    protected function define_my_settings() {
        $userinfo = $this->get_setting('userinfo');
        $userinfo->set_value(false);
        $userinfo->set_status(base_setting::LOCKED_BY_CONFIG);
        $userinfo->get_ui()->set_label(get_string('backupwithoutuserdata', 'mod_aicoach'));
    }

    /**
     * Add the configuration backup structure.
     */
    protected function define_my_steps() {
        $this->add_step(new backup_aicoach_activity_structure_step('aicoach_structure', 'aicoach.xml'));
    }

    /**
     * Encode native activity and index URLs for later remapping.
     *
     * @param string $content Content to encode.
     * @return string Encoded content.
     */
    public static function encode_content_links($content) {
        global $CFG;
        $base = preg_quote($CFG->wwwroot, '~');
        $content = preg_replace('~' . $base . '/mod/aicoach/view\.php\?id=(\d+)~', '$@AICOACHVIEW*$1@$', $content);
        return preg_replace('~' . $base . '/mod/aicoach/index\.php\?id=(\d+)~', '$@AICOACHINDEX*$1@$', $content);
    }
}
