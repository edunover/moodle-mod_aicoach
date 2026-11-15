<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

/**
 * Activity lifecycle callbacks.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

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
            return true;
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_COMPLETION_HAS_RULES:
        case FEATURE_BACKUP_MOODLE2:
        case FEATURE_GROUPS:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_ASSESSMENT;
        default:
            return null;
    }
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
    aicoach_validate_configuration($data);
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
    $DB->delete_records('aicoach', ['id' => $id]);
    return true;
}
