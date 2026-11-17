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

namespace mod_aicoach\local;

/**
 * Teacher preparation access and atomic source selection.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class source_selection {
    /** @var int Maximum selected resources. */
    public const MAX_SOURCES = 20;

    /**
     * Load the current activity and enforce teacher access.
     *
     * @param int $cmid Coach course module ID.
     * @return \stdClass Activity configuration.
     */
    public static function activity(int $cmid): \stdClass {
        global $DB;
        $cm = get_coursemodule_from_id('aicoach', $cmid, 0, false, MUST_EXIST);
        course_access::require_access((int) $cm->course);
        $cminfo = get_fast_modinfo($cm->course)->get_cm($cmid);
        if ($cminfo->deletioninprogress || !$cminfo->uservisible) {
            throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
        }
        require_capability('mod/aicoach:view', \context_module::instance($cmid));
        require_capability('moodle/course:manageactivities', \context_course::instance($cm->course));
        return $DB->get_record('aicoach', ['id' => $cm->instance], '*', MUST_EXIST);
    }

    /**
     * Get selected resource IDs, including references that have become unavailable.
     *
     * @param int $cmid Coach course module ID.
     * @return int[] Selected course module IDs.
     */
    public static function selected(int $cmid): array {
        global $DB;
        $activity = self::activity($cmid);
        return array_map('intval', $DB->get_fieldset_select(
            'aicoach_sources',
            'cmid',
            'aicoachid = ?',
            [$activity->id]
        ));
    }

    /**
     * Validate all sources before replacing the selection and objectives.
     *
     * @param int $cmid Coach course module ID.
     * @param array $ids Selected resource IDs.
     * @param string $objectives Learning objectives.
     */
    public static function save(int $cmid, array $ids, string $objectives): void {
        global $DB;
        $activity = self::activity($cmid);
        $objectives = trim(clean_param($objectives, PARAM_TEXT));
        if ($objectives === '' || strlen($objectives) > 4000) {
            throw new \moodle_exception('invalidobjectives', 'mod_aicoach');
        }
        if (count($ids) > self::MAX_SOURCES) {
            throw new \moodle_exception('toomanysources', 'mod_aicoach');
        }
        $catalog = source_catalog::list_for_teacher($activity->course);
        $valid = [];
        foreach ($ids as $id) {
            if (filter_var($id, FILTER_VALIDATE_INT) === false || empty($catalog[$id]['supported'])) {
                throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
            }
            source_material::readable_module($activity->course, (int) $id);
            $valid[(int) $id] = (int) $id;
        }
        $lock = \core\lock\lock_config::get_lock_factory('mod_aicoach')->get_lock('sources_' . $cmid, 5);
        if (!$lock) {
            throw new \moodle_exception('preparationbusy', 'mod_aicoach');
        }
        try {
            $transaction = $DB->start_delegated_transaction();
            $DB->delete_records('aicoach_sources', ['aicoachid' => $activity->id]);
            foreach ($valid as $id) {
                $DB->insert_record('aicoach_sources', (object) ['aicoachid' => $activity->id, 'cmid' => $id]);
            }
            $DB->update_record('aicoach', (object) [
                'id' => $activity->id, 'objectives' => $objectives, 'timemodified' => time(), 'restorepending' => null,
            ]);
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }
    }
}
