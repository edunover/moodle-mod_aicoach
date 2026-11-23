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
 * Attempt entitlement independent of storage. Atomic persistence is a later milestone.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class attempt_policy {
    /**
     * Check whether a learner can start a new attempt.
     *
     * @param int $limit Maximum attempts; zero means unlimited.
     * @param int $used Already started attempts, including abandoned attempts.
     * @param bool $inprogress Whether an existing attempt must be resumed.
     * @return bool Whether a new attempt is permitted.
     */
    public static function can_start(int $limit, int $used, bool $inprogress): bool {
        if ($limit < 0 || $used < 0) {
            throw new \InvalidArgumentException('Attempt counts cannot be negative.');
        }
        return !$inprogress && ($limit === 0 || $used < $limit);
    }
}
