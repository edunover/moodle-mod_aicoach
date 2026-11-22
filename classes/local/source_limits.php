<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\local;

/**
 * Site-wide corpus and AI context budgets, independent of provider-specific token limits.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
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
