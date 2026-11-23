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
 * Resolve the display name without changing the activity title or AI instructions.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class coach_identity {
    /**
     * Read the teacher's optional display name, falling back to the current interface language.
     *
     * @param int $activityid Activity instance ID.
     * @return string Plain text name, escaped by the renderer.
     */
    public static function name(int $activityid): string {
        global $DB;
        $name = trim($DB->get_field('aicoach', 'coachname', ['id' => $activityid], MUST_EXIST));
        return $name !== '' ? $name : get_string('chatcoach', 'mod_aicoach');
    }
}
