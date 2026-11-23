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
 * Deterministic local chunk selection with lexical relevance and coverage of accepted question sources.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class source_context {
    /** @var int Stable chunk byte size; do not change without supporting historical source IDs. */
    public const CHUNK_BYTES = 4000;

    /**
     * Split complete sources without rewriting, overlapping, dropping or translating their text.
     *
     * Short sources retain their historical IDs. Long sources use stable c1 suffixes (chunk algorithm version 1).
     *
     * @param array $passages Authorised full source passages.
     * @return array Indexed excerpts retaining the original Moodle links and revision metadata.
     */
    public static function chunks(array $passages): array {
        $chunks = [];
        foreach ($passages as $id => $passage) {
            $text = $passage['text'];
            if (!mb_check_encoding($text, 'UTF-8')) {
                throw new \invalid_parameter_exception('Source text must be valid UTF-8.');
            }
            $offset = 0;
            $parts = [];
            while ($offset < strlen($text)) {
                $part = mb_strcut($text, $offset, self::CHUNK_BYTES, 'UTF-8');
                // Control characters can expand in JSON. Keep even pathological excerpts within the smallest budget.
                while (strlen(json_encode($part, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) > 6000) {
                    $part = mb_strcut($part, 0, (int) floor(strlen($part) / 2), 'UTF-8');
                }
                if ($offset + strlen($part) < strlen($text)) {
                    $boundary = strrpos($part, "\n");
                    if ($boundary === false || $boundary < strlen($part) / 2) {
                        $boundary = strrpos($part, ' ');
                    }
                    if ($boundary !== false && $boundary >= strlen($part) / 2) {
                        $part = substr($part, 0, $boundary + 1);
                    }
                }
                $parts[] = $part;
                $offset += strlen($part);
            }
            foreach ($parts as $index => $part) {
                $key = count($parts) === 1 ? $id : $id . 'c1s' . ($index + 1);
                $chunks[$key] = [
                    'text' => $part, 'parentid' => $id,
                    'title' => $passage['title'] . (count($parts) > 1
                        ? ' — ' . get_string('sourceexcerpt', 'mod_aicoach', $index + 1) : ''),
                ] + $passage;
            }
        }
        source_limits::check(0, count($chunks));
        return $chunks;
    }

    /**
     * Resolve the exact current excerpt for coaching, retaining unsplit IDs used by existing attempts.
     *
     * @param array $passages Freshly authorised full sources.
     * @param string $id Source identifier saved with an accepted question.
     * @return array|null Source excerpt, or null when it no longer exists.
     */
    public static function resolve(array $passages, string $id): ?array {
        return $passages[$id] ?? (self::chunks($passages)[$id] ?? null);
    }

    /**
     * Prefer less-used documents and excerpts, then objective keywords. Rotation changes a rejected candidate.
     *
     * @param array $passages Freshly authorised complete corpus.
     * @param string $objectives Teacher objectives, treated only as search terms here.
     * @param array $usedsources Source IDs of accepted questions in this attempt.
     * @param int $offset Automatic replacement index, zero for an ordinary question.
     * @return array Selected passages and compulsory primary source ID.
     */
    public static function select(array $passages, string $objectives, array $usedsources = [], int $offset = 0): array {
        $chunks = self::chunks($passages);
        if (!$chunks) {
            throw new \moodle_exception('emptysource', 'mod_aicoach');
        }
        $terms = self::terms($objectives);
        $documentuses = [];
        $uses = array_count_values($usedsources);
        foreach ($usedsources as $id) {
            $document = self::document($id);
            $documentuses[$document] = ($documentuses[$document] ?? 0) + 1;
        }
        $ranks = [];
        $position = 0;
        foreach ($chunks as $id => $passage) {
            $score = count(array_intersect_key($terms, self::terms($passage['text'])))
                + 2 * count(array_intersect_key($terms, self::terms($passage['title'])));
            $ranks[$id] = [
                $documentuses[self::document($id)] ?? 0, $uses[$id] ?? 0, -$score, $position++,
            ];
        }
        uasort($ranks, static fn($a, $b) => $a <=> $b);
        $ids = array_keys($ranks);
        $target = $ids[$offset % count($ids)];
        $selected = [$target => $chunks[$target]];
        $maximum = source_limits::get('questioncontextbytes');
        if (strlen(json_encode(self::payload($selected), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) > $maximum) {
            throw new \moodle_exception('sourcecontexttoolarge', 'mod_aicoach');
        }
        // Nearby excerpts of the same original passage provide context before unrelated documents.
        usort($ids, static fn($a, $b) => [
            $chunks[$a]['parentid'] !== $chunks[$target]['parentid'], abs($ranks[$a][3] - $ranks[$target][3]),
        ] <=> [
            $chunks[$b]['parentid'] !== $chunks[$target]['parentid'], abs($ranks[$b][3] - $ranks[$target][3]),
        ]);
        foreach ($ids as $id) {
            if ($id === $target) {
                continue;
            }
            $candidate = $selected + [$id => $chunks[$id]];
            if (strlen(json_encode(self::payload($candidate), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) <= $maximum) {
                $selected = $candidate;
            }
        }
        return ['passages' => $selected, 'targetid' => $target];
    }

    /**
     * Remove server-only URLs and revision metadata before sending content to the provider.
     *
     * @param array $passages Selected excerpts.
     * @return array Source IDs mapped to titles and text only.
     */
    public static function payload(array $passages): array {
        $data = [];
        foreach ($passages as $id => $passage) {
            $data[$id] = ['title' => $passage['title'], 'text' => $passage['text']];
        }
        return $data;
    }

    /**
     * Group all chapters/pages of one Moodle resource for fair document rotation.
     *
     * @param string $id Stable source or excerpt ID.
     * @return string Document group.
     */
    private static function document(string $id): string {
        return preg_match('/^cm[0-9]+(?:f[0-9]+)?/', $id, $match) ? $match[0] : $id;
    }

    /**
     * Extract case-insensitive FR/NL/EN keywords without an external index, AI call or translation.
     *
     * @param string $text Objectives, title or source content.
     * @return array Word keys for set intersections.
     */
    private static function terms(string $text): array {
        preg_match_all('/[\p{L}\p{N}]{3,}/u', \core_text::strtolower($text), $matches);
        $stop = 'les des une dans pour avec sur est sont comprendre expliquer utiliser '
            . 'the and for with that this from explain understand use '
            . 'het een van voor met zijn deze die begrijpen uitleggen gebruiken';
        return array_diff_key(array_fill_keys($matches[0], true), array_fill_keys(explode(' ', $stop), true));
    }
}
