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
 * Activity lifecycle callbacks.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Advertise only functionality implemented in this scaffold.
 *
 * @param string $feature Moodle feature identifier.
 * @return bool|int|null Feature support.
 */
function aicoach_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_COMPLETION_HAS_RULES:
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_GROUPS:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_ASSESSMENT;
        default:
            return null;
    }
}

/**
 * Cache the activity description and its automatic completion rule for native Moodle displays.
 *
 * @param stdClass $coursemodule Course module record.
 * @return cached_cm_info|false Cached activity information, or false if the instance is missing.
 */
function aicoach_get_coursemodule_info($coursemodule) {
    global $DB;
    $activity = $DB->get_record(
        'aicoach',
        ['id' => $coursemodule->instance],
        'id, name, intro, introformat, completionattempt'
    );
    if (!$activity) {
        return false;
    }
    $info = new cached_cm_info();
    $info->name = $activity->name;
    if ($coursemodule->showdescription) {
        $info->content = format_module_intro('aicoach', $activity, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $info->customdata['customcompletionrules']['completionattempt'] = (int) $activity->completionattempt;
    }
    return $info;
}

/**
 * Describe the enabled rule for Moodle completion forms and reports.
 *
 * @param cm_info|stdClass $cm Course module with cached custom completion rules.
 * @return string[] Active rule descriptions.
 */
function mod_aicoach_get_completion_active_rule_descriptions($cm): array {
    if (
        $cm->completion != COMPLETION_TRACKING_AUTOMATIC
        || empty($cm->customdata['customcompletionrules']['completionattempt'])
    ) {
        return [];
    }
    return [get_string('completionattempt', 'mod_aicoach')];
}

/**
 * Validate settings at the persistence boundary, not only in the form.
 *
 * @param stdClass $data Activity data.
 */
function aicoach_validate_configuration(stdClass $data): void {
    $errors = \mod_aicoach\local\configuration::errors((array) $data);
    if ($errors) {
        throw new invalid_parameter_exception('Invalid AI Coach fields: ' . implode(', ', array_keys($errors)));
    }
}

/**
 * Create an activity instance.
 *
 * @param stdClass $data Activity data.
 * @param mod_aicoach_mod_form|null $mform Form instance.
 * @return int New activity ID.
 */
function aicoach_add_instance(stdClass $data, $mform = null): int {
    global $DB;
    \mod_aicoach\local\beta_access::require_writable();
    if (!property_exists($data, 'languagelevel')) {
        $data->languagelevel = \mod_aicoach\local\configuration::default_language_level();
    }
    aicoach_validate_configuration($data);
    $data->objectives = $data->objectives ?? '';
    $data->timecreated = time();
    $data->timemodified = $data->timecreated;
    return $DB->insert_record('aicoach', $data);
}

/**
 * Update an existing activity instance.
 *
 * @param stdClass $data Activity data.
 * @param mod_aicoach_mod_form|null $mform Form instance.
 * @return bool Success.
 */
function aicoach_update_instance(stdClass $data, $mform = null): bool {
    global $DB;
    \mod_aicoach\local\beta_access::require_writable();
    aicoach_validate_configuration($data);
    $data->id = $data->instance;
    $data->timemodified = time();
    return $DB->update_record('aicoach', $data);
}

/**
 * Delete an activity instance.
 *
 * @param int $id Activity ID.
 * @return bool Whether the activity existed.
 */
function aicoach_delete_instance(int $id): bool {
    global $DB;
    if (!$DB->record_exists('aicoach', ['id' => $id])) {
        return false;
    }
    $DB->delete_records_select('aicoach_turns', 'attemptid IN (SELECT id FROM {aicoach_attempts} WHERE aicoachid = ?)', [$id]);
    $DB->delete_records('aicoach_attempts', ['aicoachid' => $id]);
    $DB->delete_records('aicoach_sources', ['aicoachid' => $id]);
    $DB->delete_records('aicoach', ['id' => $id]);
    return true;
}

/**
 * Add the teacher report to the activity navigation, without showing it to learners.
 *
 * @param settings_navigation $settings Moodle settings navigation.
 * @param navigation_node $node Activity settings node.
 */
function aicoach_extend_settings_navigation(settings_navigation $settings, navigation_node $node): void {
    $cm = $settings->get_page()->cm;
    if (has_capability('mod/aicoach:viewreports', $cm->context)) {
        $node->add(get_string('results', 'mod_aicoach'), new moodle_url('/mod/aicoach/report.php', ['id' => $cm->id]));
    }
}
