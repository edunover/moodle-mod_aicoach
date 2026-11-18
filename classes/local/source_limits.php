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
 * Site-wide corpus and AI context budgets, independent of provider-specific token limits.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class source_limits {
    /** @var int[] Accepted full corpus sizes, including metadata, in UTF-8 JSON bytes. */
    public const CORPUS_BYTES = [40000, 100000, 500000, 1000000, 2000000];
    /** @var int[] Accepted numbers of indexed passages. */
    public const PASSAGES = [100, 500, 1000, 2000];
    /** @var int[] Source JSON budgets per question, leaving room for instructions and dialogue. */
    public const CONTEXT_BYTES = [16000, 24000, 32000];
    /** @var int Maximum complete prompt bytes, not a model token-window claim. */
    public const PROMPT_BYTES = 60000;

    /**
     * Resolve a supported setting, falling back for absent or invalid site values.
     *
     * @param string $name Setting name.
     * @return int Effective bound.
     */
    public static function get(string $name): int {
        [$options, $default] = match ($name) {
            'maxcorpusbytes' => [self::CORPUS_BYTES, 500000],
            'maxsourcepassages' => [self::PASSAGES, 1000],
            'questioncontextbytes' => [self::CONTEXT_BYTES, 16000],
            default => throw new \invalid_parameter_exception('Unknown source limit.'),
        };
        $value = get_config('mod_aicoach', $name);
        return filter_var($value, FILTER_VALIDATE_INT) !== false && in_array((int) $value, $options, true)
            ? (int) $value : $default;
    }

    /**
     * Report observed corpus measurements without truncating selected content.
     *
     * @param int $bytes Current corpus JSON bytes, or a preliminary extracted-text lower bound.
     * @param int $passages Current raw or indexed passage count.
     */
    public static function check(int $bytes, int $passages): void {
        $measurements = [
            ['corpusbytesexceeded', $bytes, self::get('maxcorpusbytes')],
            ['corpuspassagesexceeded', $passages, self::get('maxsourcepassages')],
        ];
        foreach ($measurements as [$key, $used, $limit]) {
            if ($used > $limit) {
                throw new \moodle_exception($key, 'mod_aicoach', '', (object) ['used' => $used, 'limit' => $limit]);
            }
        }
    }
}
