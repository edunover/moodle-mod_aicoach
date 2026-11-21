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
 * Read authored text only from recognised H5P libraries and their known child fields.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class h5p_source {
    /** @var int Maximum JSON size read from either package member. */
    private const MAX_JSON = 2097152;

    /**
     * Return individually selectable passages from the activity's own package.
     *
     * @param \cm_info $cm Moodle H5P activity.
     * @return array Passages indexed by a portable digest of the selected unit.
     */
    public static function units(\cm_info $cm): array {
        if (!$cm->uservisible || !has_capability('mod/h5pactivity:view', $cm->context)) {
            return [];
        }
        $files = get_file_storage()->get_area_files($cm->context->id, 'mod_h5pactivity', 'package', 0, 'id', false);
        $file = reset($files);
        if (
            !$file || ($file->is_external_file() && $file->get_repository_type() !== 'contentbank')
                || $file->get_filesize() > 100 * 1024 * 1024
        ) {
            return [];
        }
        $path = $file->copy_content_to_temp('mod_aicoach');
        if (!$path) {
            return [];
        }
        try {
            $zip = new \ZipArchive();
            if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
                return [];
            }
            try {
                $manifest = self::json_member($zip, 'h5p.json');
                $data = self::json_member($zip, 'content/content.json');
            } finally {
                $zip->close();
            }
        } finally {
            unlink($path);
        }
        $type = $manifest['mainLibrary'] ?? '';
        if (!is_string($type) || !$data) {
            return [];
        }
        $name = trim(html_to_text($cm->name, 0));
        $url = (new \moodle_url('/mod/h5pactivity/view.php', ['id' => $cm->id]))->out(false);
        $items = [];
        foreach (self::list_items($manifest['preloadedDependencies'] ?? null) as $dep) {
            if (($dep['machineName'] ?? '') !== $type || (string) ($dep['majorVersion'] ?? '') !== '1') {
                continue;
            }
            foreach (self::parts($type, $data, 0) as $part) {
                [$position, $title, $html] = $part;
                $text = source_material::plain_text($html, FORMAT_HTML, $cm->context, false);
                if ($text === '') {
                    continue;
                }
                $key = hash('sha256', implode("\0", [$type, $position, $html]));
                $title = $title ?: get_string('h5pblock', 'mod_aicoach', (int) $position + 1);
                $items[$key] = ['label' => $title, 'title' => $name . ' — ' . $title, 'text' => $text, 'url' => $url];
            }
            break;
        }
        return $items;
    }

    /**
     * Reject malformed collections before traversing author-supplied parameters.
     *
     * @param mixed $value Candidate list.
     * @return array List of elements.
     */
    private static function list_items($value): array {
        return is_array($value) && array_is_list($value) ? $value : [];
    }

    /**
     * Read one bounded JSON member in memory, without unpacking libraries or media.
     *
     * @param \ZipArchive $zip Package.
     * @param string $path Exact member name.
     * @return array Decoded object or empty array.
     */
    private static function json_member(\ZipArchive $zip, string $path): array {
        $info = $zip->statName($path);
        if (!$info || !$info['size'] || $info['size'] > self::MAX_JSON) {
            return [];
        }
        $raw = $zip->getFromName($path, self::MAX_JSON);
        $value = is_string($raw) ? json_decode($raw, true, 64) : null;
        return is_array($value) ? $value : [];
    }

    /**
     * Traverse only learner-facing fields of known major versions.
     *
     * @param string $type Library machine name.
     * @param array $data Library parameters.
     * @param int $depth Container nesting.
     * @return \Generator Tuples of position, label and authored HTML.
     */
    private static function parts(string $type, array $data, int $depth): \Generator {
        if ($depth > 8) {
            return;
        }
        switch ($type) {
            case 'H5P.AdvancedText':
                if (is_string($data['text'] ?? null)) {
                    yield [1, get_string('h5pblock', 'mod_aicoach', 1), $data['text']];
                }
                break;
            case 'H5P.CoursePresentation':
                if (!empty($data['override']['activeSurface'])) {
                    return;
                }
                foreach (self::list_items($data['presentation']['slides'] ?? null) as $i => $slide) {
                    $html = [];
                    foreach (self::list_items($slide['elements'] ?? null) as $element) {
                        if (empty($element['invisible'])) {
                            $html[] = self::child($element['action'] ?? null, $depth);
                        }
                    }
                    yield [$i, get_string('officeslide', 'mod_aicoach', (int) $i + 1), implode("\n", $html)];
                }
                break;
            case 'H5P.InteractiveBook':
                foreach (self::list_items($data['chapters'] ?? null) as $i => $item) {
                    $chapter = $item['chapter'] ?? [];
                    $title = $chapter['metadata']['title'] ?? '';
                    $label = get_string('h5ppage', 'mod_aicoach', (int) $i + 1);
                    if (is_string($title) && trim($title) !== '') {
                        $label .= ' — ' . trim(html_to_text($title, 0));
                    }
                    yield [$i, $label, self::child($chapter, $depth)];
                }
                break;
            case 'H5P.Column':
                foreach (self::list_items($data['content'] ?? null) as $i => $block) {
                    yield [$i, get_string('h5pblock', 'mod_aicoach', (int) $i + 1), self::child($block['content'] ?? null, $depth)];
                }
                break;
            case 'H5P.Accordion':
                foreach (self::list_items($data['panels'] ?? null) as $i => $panel) {
                    $title = is_string($panel['title'] ?? null) ? trim(html_to_text($panel['title'], 0)) : '';
                    yield [$i, $title, self::child($panel['content'] ?? null, $depth)];
                }
                break;
        }
    }

    /**
     * Read an explicitly embedded content element; unknown libraries have no reader.
     *
     * @param mixed $element Embedded H5P library.
     * @param int $depth Parent depth.
     * @return string Textual markup from the supported child.
     */
    private static function child($element, int $depth): string {
        if (
            !is_array($element) || !is_string($element['library'] ?? null) || !is_array($element['params'] ?? null)
                || !preg_match('/^(H5P\.[A-Za-z]+) 1\.[0-9]+$/D', $element['library'], $matches)
        ) {
            return '';
        }
        $text = [];
        foreach (self::parts($matches[1], $element['params'], $depth + 1) as [, $label, $html]) {
            if (trim($html) !== '') {
                $text[] = ($matches[1] === 'H5P.Accordion' ? '<p>' . s($label) . '</p>' : '') . $html;
            }
        }
        return implode("\n", $text);
    }
}
