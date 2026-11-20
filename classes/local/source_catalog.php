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
 * Course source inventory for teacher preparation.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class source_catalog {
    /** @var string[] Supported text source types. */
    public const INITIAL_TYPES = ['page', 'book', 'resource', 'folder', 'label', 'glossary'];

    /**
     * Check visibility for this reader, including the course location of inline content.
     *
     * @param \cm_info $cm Course module.
     * @return bool Whether its content can be reached.
     */
    public static function visible_to_reader(\cm_info $cm): bool {
        // Moodle keeps a stealth activity accessible by direct link, including inside a hidden section.
        return !$cm->deletioninprogress && $cm->uservisible;
    }

    /**
     * List course modules visible to the current teacher, including unsupported types.
     *
     * @param int $courseid Course to inspect.
     * @return array Entries keyed by course module ID.
     */
    public static function list_for_teacher(int $courseid): array {
        global $DB;
        require_capability('moodle/course:manageactivities', \context_course::instance($courseid));
        $items = [];
        foreach (get_fast_modinfo($courseid)->get_cms() as $cm) {
            if ($cm->modname === 'aicoach' || !self::visible_to_reader($cm)) {
                continue;
            }
            $items[$cm->id] = [
                'cmid' => (int) $cm->id,
                'cm' => $cm,
                'name' => format_string($cm->name, true, ['context' => \context_module::instance($cm->id)]),
                'type' => $cm->modname,
                'section' => $cm->sectionnum,
                'stealth' => $cm->is_stealth(),
                'supported' => in_array($cm->modname, self::INITIAL_TYPES, true)
                    && ($cm->modname !== 'resource' || resource_file::main_file($cm) !== null),
            ];
            if ($cm->modname === 'glossary') {
                $entries = [];
                if (has_capability('mod/glossary:view', $cm->context)) {
                    $concepts = $DB->get_records_menu('glossary_entries', [
                        'glossaryid' => $cm->instance, 'approved' => 1,
                    ], 'concept, id', 'id, concept');
                    foreach ($concepts as $entryid => $concept) {
                        $entries['e' . $entryid] = $concept;
                    }
                }
                $items[$cm->id]['entries'] = $entries;
                $items[$cm->id]['supported'] = !empty($entries);
            }
            if ($cm->modname === 'folder') {
                $files = [];
                if (has_capability('mod/folder:view', \context_module::instance($cm->id))) {
                    foreach (pdf_source::folder_files($cm) as $key => $file) {
                        $files[$key] = ltrim($file->get_filepath(), '/') . $file->get_filename();
                    }
                }
                $items[$cm->id]['files'] = $files;
                $items[$cm->id]['supported'] = !empty($files);
            }
        }
        uasort($items, static function (array $left, array $right): int {
            return $left['section'] <=> $right['section'];
        });
        return $items;
    }
}
