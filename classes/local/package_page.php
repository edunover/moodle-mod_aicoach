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
 * Read static teaching text and explicitly labelled caption tracks from a packaged HTML page.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class package_page {
    /**
     * Extract visible prose and local track references without rendering the page.
     *
     * @param string $html HTML bytes.
     * @param string $path Relative path of the HTML file.
     * @param \context_module $context Module context.
     * @return array Text, track descriptors and whether the page has a media player.
     */
    public static function read(string $html, string $path, \context_module $context): array {
        $empty = ['', [], false];
        $doc = new \DOMDocument();
        if ($html === '' || !$doc->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return $empty;
        }
        $xp = new \DOMXPath($doc);
        if ($xp->query('//frameset|//meta[translate(@http-equiv,"REFSH","refsh")="refresh"]')->length) {
            return $empty;
        }
        // Interactive questions can expose answers in ordinary HTML next to their controls.
        if ($xp->query('//input[not(@type="button" or @type="submit" or @type="hidden")]|//select|//textarea')->length) {
            return $empty;
        }
        $remove = '//nav|//footer|//form|//button|//input|//script|//style|//noscript|//template|//iframe|//object|//embed'
            . '|//svg|//*[@hidden or @aria-hidden="true" or @role="navigation" or @role="button"]';
        foreach ($xp->query($remove) as $node) {
            $node->parentNode->removeChild($node);
        }
        foreach ($xp->query('//*[@style or @class or @id]') as $node) {
            if (
                preg_match('/display\s*:\s*none|visibility\s*:\s*hidden/i', $node->getAttribute('style'))
                    || preg_match(
                        '/(?:^|[\s_-])(feedback|solution|answerkey|correctanswer|sr-only|visually-hidden)(?:$|[\s_-])/i',
                        $node->getAttribute('class') . ' ' . $node->getAttribute('id')
                    )
            ) {
                $node->parentNode->removeChild($node);
            }
        }
        $media = $xp->query('//video|//audio');
        $tracks = [];
        if (!$xp->query('//base[@href]')->length) {
            foreach ($xp->query('//video//track[@src]|//audio//track[@src]') as $track) {
                $kind = strtolower($track->getAttribute('kind')) ?: 'subtitles';
                $src = package_manifest::path($track->getAttribute('src'), package_manifest::BASE . $path);
                if (in_array($kind, ['captions', 'subtitles'], true) && preg_match('/\.(vtt|srt)$/iD', $src)) {
                    $label = $track->getAttribute('label') ?: $track->getAttribute('srclang');
                    $tracks[$src] = $label ?: basename($src);
                }
            }
        }
        foreach ($media as $node) {
            $node->parentNode->removeChild($node);
        }
        $body = $xp->query('//main|//*[@role="main"]')->item(0) ?? $xp->query('//body')->item(0);
        if (!$body) {
            return $empty;
        }
        $html = $doc->saveHTML($body);
        // A title or navigation link by itself is a launch screen, not a teaching page.
        foreach ($xp->query('.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//a|.//img', $body) as $node) {
            $node->parentNode->removeChild($node);
        }
        $prose = trim($body->textContent);
        $loading = preg_match('/^(?:loading|chargement|laden|please wait|veuillez patienter)[. …!]*$/iu', $prose);
        $text = $prose === '' || $loading ? '' : source_material::plain_text($html, FORMAT_HTML, $context, false);
        return [$text, $tracks, (bool) $media->length];
    }

    /**
     * Group timed WebVTT or SRT cues into short passages and retain their time range.
     *
     * @param string $content Local subtitle file.
     * @return array Pairs of a time range and its spoken text.
     */
    public static function captions(string $content): array {
        $chunks = [];
        $start = '';
        $end = '';
        $text = '';
        $clock = '((?:\d{2,}:)?\d{2}:\d{2}[.,]\d{3})';
        $content = str_replace(["\r\n", "\r"], "\n", $content);
        foreach (preg_split('/\n[ \t]*\n/', trim($content, "\xEF\xBB\xBF \t\n")) as $block) {
            if (!preg_match('/^(?:[^\n]+\n)?' . $clock . '[ \t]+-->[ \t]+' . $clock . '[^\n]*\n(.+)$/sD', $block, $cue)) {
                continue;
            }
            $words = trim(html_entity_decode(strip_tags($cue[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($words === '') {
                continue;
            }
            if (strlen($text) + strlen($words) > 900 && $text !== '') {
                $chunks[] = [$start . ' – ' . $end, $text];
                $text = '';
            }
            if ($text === '') {
                $start = $cue[1];
            }
            $end = $cue[2];
            $text = trim($text . ' ' . $words);
        }
        if ($text !== '') {
            $chunks[] = [$start . ' – ' . $end, $text];
        }
        return $chunks;
    }
}
