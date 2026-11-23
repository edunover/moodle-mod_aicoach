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
 * Deterministic difficulty progression, independent of the AI provider.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class progression_policy {
    /**
     * Choose the next difficulty. Two unaided successes are needed to move up.
     *
     * @param string $mode constant, progressive or adaptive.
     * @param int $initial Initial difficulty, 1 to 3.
     * @param int $current Current difficulty, 1 to 3.
     * @param int $answered Number of completed questions.
     * @param int $total Planned number of questions.
     * @param array $evidence Last answers: correct and assisted booleans, chronological order.
     * @return int Next difficulty.
     */
    public static function next(
        string $mode,
        int $initial,
        int $current,
        int $answered,
        int $total,
        array $evidence = []
    ): int {
        if (
            !in_array($mode, configuration::PROGRESSIONS, true)
            || $initial < 1 || $initial > 3 || $current < 1 || $current > 3
            || $total < 1 || $answered < 0 || $answered >= $total
        ) {
            throw new \InvalidArgumentException('Invalid progression state or finished session.');
        }
        foreach ($evidence as $answer) {
            if (
                !is_array($answer) || !isset($answer['correct'], $answer['assisted'])
                || !is_bool($answer['correct']) || !is_bool($answer['assisted'])
            ) {
                throw new \InvalidArgumentException('Evidence requires correct and assisted booleans.');
            }
        }
        if ($mode === 'constant') {
            return $initial;
        }
        if ($mode === 'progressive') {
            // This mode always starts easy; total=1 cannot establish a progression.
            return $total === 1 ? 1 : 1 + (int) floor(2 * $answered / ($total - 1));
        }
        if (!$evidence) {
            return $current;
        }
        $recent = array_slice($evidence, -2);
        $last = end($recent);
        if (!$last['correct']) {
            return max(1, $current - 1);
        }
        if (count($recent) === 2 && $recent[0]['correct'] && !$recent[0]['assisted'] && !$last['assisted']) {
            return min(3, $current + 1);
        }
        return $current;
    }
}
