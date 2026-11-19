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
 * Reconnect restored source references without guessing across courses.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class source_restore {
    /**
     * Preserve unresolved labels, never reusable IDs from an earlier restoration.
     *
     * @param \stdClass $activity Activity with restoration metadata.
     * @return array Unresolved source labels and types.
     */
    public static function missing(\stdClass $activity): array {
        $data = json_decode($activity->restorepending ?? '', true);
        if (!is_array($data)) {
            return [];
        }
        $result = [];
        $missing = is_array($data['missing'] ?? null) ? $data['missing'] : [];
        $pending = is_array($data['pending'] ?? null) ? $data['pending'] : [];
        foreach (array_merge($missing, $pending) as $source) {
            if (!is_array($source)) {
                continue;
            }
            $result[] = [
                'name' => \core_text::substr(clean_param((string) ($source['name'] ?? ''), PARAM_TEXT), 0, 255),
                'modname' => clean_param((string) ($source['modname'] ?? ''), PARAM_ALPHANUM),
            ];
        }
        return $result;
    }

    /**
     * Export selected source identities and labels without copying their content.
     *
     * @param int $activityid Activity instance ID.
     * @return array Source rows for the native backup structure.
     */
    public static function backup_sources(int $activityid): array {
        global $DB;
        $activity = $DB->get_record('aicoach', ['id' => $activityid], '*', MUST_EXIST);
        $sources = $DB->get_records('aicoach_sources', ['aicoachid' => $activityid], 'id');
        $info = get_fast_modinfo($activity->course);
        $modules = $info->get_cms();
        $result = [];
        foreach ($sources as $source) {
            $cm = $modules[$source->cmid] ?? null;
            $valid = $cm && !$cm->deletioninprogress && in_array($cm->modname, source_catalog::INITIAL_TYPES, true);
            $result[] = [
                'id' => (int) $source->id, 'cmid' => (int) $source->cmid,
                'name' => $valid ? $cm->name : '', 'modname' => $valid ? $cm->modname : '',
                'filekey' => $source->filekey,
            ];
        }
        return $result;
    }

    /**
     * Resolve only authoritative restore mappings, or original IDs for same-course duplication.
     *
     * @param int $activityid Restored activity ID.
     * @param callable $mapping Function returning a new course module ID for an old ID, or zero.
     * @param bool $samecourse Whether source site and course are exactly the destination site and course.
     * @param callable|null $entrymapping Restored glossary entry ID for an original ID.
     */
    public static function resolve(int $activityid, callable $mapping, bool $samecourse, ?callable $entrymapping = null): void {
        global $DB;
        $activity = $DB->get_record('aicoach', ['id' => $activityid], '*', MUST_EXIST);
        if (empty($activity->restorepending)) {
            return;
        }
        $data = json_decode($activity->restorepending, true);
        if (!is_array($data) || !isset($data['pending']) || !is_array($data['pending'])) {
            // Already reconciled, or malformed metadata: retain the existing review requirement.
            return;
        }
        $missing = self::missing((object) ['restorepending' => json_encode(['missing' => $data['missing'] ?? []])]);
        rebuild_course_cache($activity->course, true);
        $modules = get_fast_modinfo($activity->course)->get_cms();
        $selected = [];
        $folders = [];
        foreach ($data['pending'] as $source) {
            if (!is_array($source)) {
                $missing[] = ['name' => '', 'modname' => ''];
                continue;
            }
            $oldid = (int) ($source['cmid'] ?? 0);
            $newid = $oldid > 0 ? (int) $mapping($oldid) : 0;
            if (!$newid && $samecourse) {
                $newid = $oldid;
            }
            $cm = $modules[$newid] ?? null;
            $valid = $cm && !$cm->deletioninprogress
                && in_array($cm->modname, source_catalog::INITIAL_TYPES, true)
                && $cm->modname === ($source['modname'] ?? '')
                && ($cm->modname !== 'resource' || resource_file::main_file($cm) !== null);
            $filekey = $source['filekey'] ?? source_selection::WHOLE_MODULE;
            if ($valid && $cm->modname === 'folder') {
                $folders[$newid] ??= pdf_source::folder_files($cm);
                $valid = is_string($filekey) && isset($folders[$newid][$filekey]);
            } else if ($valid && $cm->modname === 'glossary') {
                $entryid = 0;
                if (is_string($filekey) && preg_match('/^e([1-9][0-9]{0,18})$/D', $filekey, $match)) {
                    $entryid = $entrymapping ? (int) $entrymapping((int) $match[1]) : 0;
                    if (!$entryid && $samecourse && $newid === $oldid) {
                        $entryid = (int) $match[1];
                    }
                }
                $valid = $entryid && $DB->record_exists('glossary_entries', [
                    'id' => $entryid, 'glossaryid' => $cm->instance, 'approved' => 1,
                ]);
                $filekey = 'e' . $entryid;
            } else if ($filekey !== source_selection::WHOLE_MODULE) {
                $valid = false;
            }
            if ($valid) {
                $selected[source_selection::key($newid, $filekey)] = (object) [
                    'aicoachid' => $activityid, 'cmid' => $newid, 'filekey' => $filekey,
                ];
            } else {
                $missing[] = $source;
            }
        }
        $missing = self::missing((object) ['restorepending' => json_encode(['missing' => $missing])]);
        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records('aicoach_sources', ['aicoachid' => $activityid]);
        foreach ($selected as $row) {
            $DB->insert_record('aicoach_sources', $row);
        }
        // A pending coach may only be reopened through the authorised source-selection form.
        $review = $missing || count($selected) > source_selection::MAX_SOURCES;
        $DB->set_field('aicoach', 'restorepending', $review ? json_encode(['missing' => $missing]) : null, ['id' => $activityid]);
        $transaction->allow_commit();
    }
}
