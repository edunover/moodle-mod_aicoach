<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

namespace mod_aicoach\local;

/**
 * Course source inventory. Extraction and learner access checks are not yet implemented.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

final class source_catalog {
    /** @var string[] Source types scheduled for the first extraction milestone. */
    public const INITIAL_TYPES = ['page', 'book'];

    /**
     * List course modules visible to the current teacher, including unsupported types.
     *
     * @param int $courseid Course to inspect.
     * @return array Entries keyed by course module ID.
     */
    public static function list_for_teacher(int $courseid): array {
        require_capability('moodle/course:manageactivities', \context_course::instance($courseid));
        $items = [];
        foreach (get_fast_modinfo($courseid)->get_cms() as $cm) {
            if ($cm->modname === 'aicoach' || $cm->deletioninprogress || !$cm->uservisible) {
                continue;
            }
            $items[$cm->id] = [
                'cmid' => (int) $cm->id,
                'name' => format_string($cm->name, true, ['context' => \context_module::instance($cm->id)]),
                'type' => $cm->modname,
                'section' => $cm->sectionnum,
                'planned' => in_array($cm->modname, self::INITIAL_TYPES, true),
            ];
        }
        return $items;
    }
}
