<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

/**
 * Native backup task for reusable coach configuration and source references.
 *
 * @package    mod_aicoach
 * @category   backup
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */

defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/mod/aicoach/backup/moodle2/backup_aicoach_stepslib.php');

/**
 * Back up a teaching activity without learner histories in this first milestone.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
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
