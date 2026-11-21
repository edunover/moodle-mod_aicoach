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
 * Read one explicitly selected, public URL. Links embedded in its body are never fetched.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class url_source {
    /** @var int Combined response body budget across all hops. */
    private const MAX_BYTES = 5 * 1024 * 1024;

    /**
     * Inspect a resource without making a network request or expanding user-specific URL parameters.
     *
     * @param \cm_info $cm URL module.
     * @return string|null Static HTTP(S) target.
     */
    public static function target(\cm_info $cm): ?string {
        global $DB;
        $item = $DB->get_record('url', ['id' => $cm->instance], 'externalurl,parameters');
        if (!$item || !in_array((string) $item->parameters, ['', 'a:0:{}'], true)) {
            return null;
        }
        return self::valid_url($item->externalurl) ? $item->externalurl : null;
    }

    /**
     * Accept ordinary web URLs. Reject credentials and ambiguous host or path syntax before each hop.
     *
     * @param string $url Candidate URL.
     * @return bool Whether it may be passed to the Moodle HTTP client.
     */
    private static function valid_url(string $url): bool {
        if (strlen($url) > 4096 || !filter_var($url, FILTER_VALIDATE_URL) || str_contains($url, '\\')) {
            return false;
        }
        $parts = parse_url($url);
        if (
            !$parts || isset($parts['user']) || isset($parts['pass'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
        ) {
            return false;
        }
        $host = trim($parts['host'] ?? '', '[]');
        return filter_var($host, FILTER_VALIDATE_IP) !== false
            || preg_match('/^[a-z0-9.-]+\.[a-z][a-z0-9-]*$/iD', $host) === 1;
    }

    /**
     * Retrieve the selected resource with a single transfer budget and at most three redirects.
     *
     * @param \cm_info $cm URL module authorised for the current reader.
     * @return array Cited passages.
     */
    public static function extract(\cm_info $cm): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $url = self::target($cm);
        $bytes = 0;
        for ($hop = 0; $hop <= 3 && $url && self::valid_url($url); $hop++) {
            $body = '';
            $http = new \curl(['securityhelper' => new public_url_security()]);
            $result = $http->get($url, [], [
                'CURLOPT_FOLLOWLOCATION' => false, 'CURLOPT_TIMEOUT' => 10, 'CURLOPT_CONNECTTIMEOUT' => 4,
                'CURLOPT_SSL_VERIFYPEER' => true, 'CURLOPT_SSL_VERIFYHOST' => 2,
                'CURLOPT_WRITEFUNCTION' => static function ($handle, string $chunk) use (&$body, &$bytes): int {
                    $length = strlen($chunk);
                    $bytes += $length;
                    if ($bytes > self::MAX_BYTES) {
                        return 0;
                    }
                    $body .= $chunk;
                    return $length;
                },
            ]);
            $info = $http->get_info();
            if ($bytes > self::MAX_BYTES) {
                throw new \moodle_exception('urltoolarge', 'mod_aicoach');
            }
            if ($http->get_errno()) {
                break;
            }
            $status = (int) ($info['http_code'] ?? 0);
            if (in_array($status, [301, 302, 303, 307, 308], true)) {
                $url = $info['redirect_url'] ?? '';
                continue;
            }
            if ($status === 401 || $status === 403) {
                throw new \moodle_exception('urlauthrequired', 'mod_aicoach');
            }
            if ($status !== 200) {
                break;
            }
            if ($body === '' && is_string($result)) {
                $body = $result;
            }
            if ($body !== '' && strlen($body) <= self::MAX_BYTES) {
                return self::document($cm, $url, $info['content_type'] ?? '', $body);
            }
            break;
        }
        throw new \moodle_exception('urlunavailable', 'mod_aicoach');
    }

    /**
     * Extract a supported response using the final public URL as its citation.
     *
     * @param \cm_info $cm URL module.
     * @param string $url Final checked URL.
     * @param string $contenttype HTTP content type.
     * @param string $body Bounded response bytes.
     * @return array Cited learner-facing passages.
     */
    public static function document(\cm_info $cm, string $url, string $contenttype, string $body): array {
        if (strlen($body) > self::MAX_BYTES) {
            throw new \moodle_exception('urltoolarge', 'mod_aicoach');
        }
        $revision = hash('sha256', $body);
        $name = trim(html_to_text($cm->name, 0));
        $mime = strtolower(trim(explode(';', $contenttype, 2)[0]));
        if (str_starts_with($body, '%PDF-')) {
            $passages = [];
            $pages = pdf_source::page_texts($body, $warnings);
            foreach ($pages as $page => $text) {
                $passages['cm' . $cm->id . 'p' . $page] = [
                    'title' => $name . ' — ' . get_string('pdfpage', 'mod_aicoach', $page), 'text' => $text,
                    'url' => strtok($url, '#') . '#page=' . $page, 'revision' => $revision,
                    'pdftextrepaired' => isset($warnings[$page]),
                ];
            }
            return $passages;
        }
        if (str_starts_with($body, "PK\x03\x04")) {
            $extension = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
            $word = $mime === resource_file::DOCX || ($mime !== resource_file::PPTX && $extension === 'docx');
            if (!$word && $mime !== resource_file::PPTX && $extension !== 'pptx') {
                throw new \moodle_exception('urlunavailable', 'mod_aicoach');
            }
            $path = make_request_directory() . '/document.zip';
            if (file_put_contents($path, $body) !== strlen($body)) {
                throw new \moodle_exception('urlunavailable', 'mod_aicoach');
            }
            try {
                return office_source::from_path($cm, $path, $word, $url, $revision);
            } finally {
                unlink($path);
            }
        }
        if (!in_array($mime, ['text/html', 'application/xhtml+xml'], true) && ($mime !== '' || !preg_match('/^\s*</', $body))) {
            throw new \moodle_exception('urlunavailable', 'mod_aicoach');
        }
        if (preg_match('/charset\s*=\s*["\']?([a-z0-9_-]+)/i', $contenttype, $match)) {
            $converted = @iconv($match[1], 'UTF-8', $body);
            if ($converted !== false) {
                $body = $converted;
            }
        }
        $dom = new \DOMDocument();
        if (!$dom->loadHTML('<?xml encoding="UTF-8"?>' . $body, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new \moodle_exception('urlunavailable', 'mod_aicoach');
        }
        $xpath = new \DOMXPath($dom);
        if ($xpath->query('//input[translate(@type,"PASSWORD","password")="password"]')->length) {
            throw new \moodle_exception('urlauthrequired', 'mod_aicoach');
        }
        $heading = trim($xpath->evaluate('string(//title[1])'));
        $remove = '//nav|//footer|//aside|//form|//script|//style|//template|//noscript|//iframe|//video|//audio|//svg'
            . '|//button|//*[@hidden or @aria-hidden="true" or @role="navigation" or @role="banner" or @role="contentinfo"]';
        foreach ($xpath->query($remove) as $node) {
            $node->parentNode->removeChild($node);
        }
        $main = $xpath->query('//main|//*[@role="main"]')->item(0);
        $nodes = $main ? [$main] : $xpath->query('//article[not(ancestor::article)]');
        if (!count($nodes)) {
            $nodes = $xpath->query('//body');
        }
        $blocks = [];
        foreach ($nodes as $node) {
            $blocks[] = $dom->saveHTML($node);
        }
        $text = source_material::plain_text(implode("\n", $blocks), FORMAT_HTML, $cm->context, false);
        if ($text === '') {
            throw new \moodle_exception('emptysource', 'mod_aicoach');
        }
        return ['cm' . $cm->id => [
            'text' => $text, 'title' => $heading ?: $name, 'url' => $url, 'revision' => hash('sha256', $text),
        ]];
    }
}
