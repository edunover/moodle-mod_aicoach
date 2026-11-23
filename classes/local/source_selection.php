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

    /** @var string Database key for a whole Page, Book or File resource. */
    public const WHOLE_MODULE = 'module';

    /**
     * Build a portable form key, keeping historical module selections numeric.
     *
     * @param int $cmid Course module ID.
     * @param string $filekey Relative-path digest or WHOLE_MODULE.
     * @return int|string Selection key.
     */
    public static function key(int $cmid, string $filekey): int|string {
        return $filekey === self::WHOLE_MODULE ? $cmid : 'f' . $cmid . '_' . $filekey;
    }

    /**
     * Decode a module selection or a single file inside a Folder.
     *
     * @param mixed $key Form or stored selection key.
     * @return array Course module ID and file key.
     */
    public static function decode($key): array {
        if (is_int($key) || is_string($key)) {
            if (preg_match('/^[1-9][0-9]*$/D', (string) $key)) {
                return [(int) $key, self::WHOLE_MODULE];
            }
            if (preg_match('/^f([1-9][0-9]*)_([0-9a-f]{64}|u[0-9a-f]{63}|[elwdp][1-9][0-9]{0,18})$/D', (string) $key, $match)) {
                return [(int) $match[1], $match[2]];
            }
        }
        throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
    }

    /**
     * Group cells of a Database activity into one source while preserving explicit child selections.
     *
     * @param array $keys Submitted or stored selection keys.
     * @return array Each group contains a course module ID and its selected item keys.
     */
    public static function group_keys(array $keys): array {
        $groups = [];
        foreach ($keys as $key) {
            [$cmid, $item] = self::decode($key);
            if (str_starts_with($item, 'u') || preg_match('/^d[1-9][0-9]{0,18}$/D', $item)) {
                $group = $item[0] . $cmid;
                $groups[$group] ??= [$cmid, []];
                $groups[$group][1][] = $item;
            } else {
                $groups[] = [$cmid, [$item]];
            }
        }
        return $groups;
    }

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
     * @return array Selected module and file keys.
     */
    public static function selected(int $cmid): array {
        $activity = self::activity($cmid);
        return self::keys_for_activity($activity->id);
    }

    /**
     * Read selection keys for an activity whose caller has already checked access.
     *
     * @param int $activityid Activity instance ID.
     * @return array Selected module and file keys.
     */
    public static function keys_for_activity(int $activityid): array {
        global $DB;
        $keys = [];
        foreach ($DB->get_records('aicoach_sources', ['aicoachid' => $activityid], 'id', 'id,cmid,filekey') as $row) {
            $keys[] = self::key((int) $row->cmid, $row->filekey);
        }
        return $keys;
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
        beta_access::require_writable();
        $objectives = trim(clean_param($objectives, PARAM_TEXT));
        if ($objectives === '' || strlen($objectives) > 4000) {
            throw new \moodle_exception('invalidobjectives', 'mod_aicoach');
        }
        if (count(self::group_keys($ids)) > self::MAX_SOURCES) {
            throw new \moodle_exception('toomanysources', 'mod_aicoach');
        }
        $catalog = source_catalog::list_for_teacher($activity->course);
        $valid = [];
        $modules = [];
        foreach ($ids as $key) {
            [$id, $filekey] = self::decode($key);
            if (empty($catalog[$id]['supported'])) {
                throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
            }
            $cm = $modules[$id] ??= source_material::readable_module($activity->course, $id);
            $selectable = match ($cm->modname) {
                'folder' => isset($catalog[$id]['files'][$filekey]),
                'glossary', 'lesson', 'wiki', 'data', 'forum', 'h5pactivity', 'imscp', 'scorm'
                    => isset($catalog[$id]['entries'][$filekey]),
                default => $filekey === self::WHOLE_MODULE,
            };
            if (!$selectable) {
                throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
            }
            $valid[$key] = (object) ['aicoachid' => $activity->id, 'cmid' => $id, 'filekey' => $filekey];
        }
        $lock = \core\lock\lock_config::get_lock_factory('mod_aicoach')->get_lock('sources_' . $cmid, 5);
        if (!$lock) {
            throw new \moodle_exception('preparationbusy', 'mod_aicoach');
        }
        try {
            $transaction = $DB->start_delegated_transaction();
            $DB->delete_records('aicoach_sources', ['aicoachid' => $activity->id]);
            foreach ($valid as $row) {
                $DB->insert_record('aicoach_sources', $row);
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
