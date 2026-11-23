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
    /** @var array Required native read capability per source module. */
    public const VIEW_CAPABILITIES = [
        'page' => 'mod/page:view', 'book' => 'mod/book:read', 'label' => 'mod/label:view',
        'resource' => 'mod/resource:view', 'folder' => 'mod/folder:view', 'glossary' => 'mod/glossary:view',
        'forum' => 'mod/forum:viewdiscussion', 'url' => 'mod/url:view', 'h5pactivity' => 'mod/h5pactivity:view',
        // SCORM relies on module visibility and its own availability and launch rules.
        'imscp' => 'mod/imscp:view', 'scorm' => '',
        'lesson' => 'mod/lesson:view', 'wiki' => 'mod/wiki:viewpage', 'data' => 'mod/data:viewentry',
    ];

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
                'supported' => isset(self::VIEW_CAPABILITIES[$cm->modname])
                    && ($cm->modname !== 'resource' || resource_file::main_file($cm) !== null),
            ];
            if (in_array($cm->modname, package_source::TYPES, true)) {
                try {
                    $package = package_source::inventory($cm);
                    $items[$cm->id]['outline'] = $package['nodes'];
                    $items[$cm->id]['entries'] = array_map(static fn($unit) => $unit['label'], $package['units']);
                    $items[$cm->id]['reason'] = $package['reason'];
                } catch (\moodle_exception $e) {
                    $items[$cm->id]['entries'] = [];
                    $items[$cm->id]['reason'] = $e->errorcode === 'packagebudget'
                        ? 'packagebudget' : 'no' . $cm->modname . 'sources';
                }
                $items[$cm->id]['supported'] = !empty($items[$cm->id]['entries']);
            }
            if ($cm->modname === 'url') {
                $items[$cm->id]['supported'] = has_capability('mod/url:view', $cm->context) && url_source::target($cm) !== null;
            }
            if ($cm->modname === 'h5pactivity') {
                try {
                    $items[$cm->id]['entries'] = array_map(static fn($part) => $part['label'], h5p_source::units($cm));
                } catch (\moodle_exception $e) {
                    $items[$cm->id]['entries'] = [];
                }
                $items[$cm->id]['supported'] = !empty($items[$cm->id]['entries']);
            }
            if (isset(activity_source::TYPES[$cm->modname])) {
                $entries = activity_source::entries($cm, $records);
                if ($cm->modname === 'data') {
                    $items[$cm->id]['records'] = $records;
                } else if ($cm->modname === 'forum') {
                    $items[$cm->id]['discussions'] = $records;
                }
                $items[$cm->id]['entries'] = $entries;
                $items[$cm->id]['supported'] = !empty($entries);
            }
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
