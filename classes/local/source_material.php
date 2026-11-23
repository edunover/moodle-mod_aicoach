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
 * Bounded text extraction using the current reader's Moodle permissions.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class source_material {
    /**
     * Recheck course membership, visibility, restrictions and module capability.
     *
     * @param int $courseid Course ID.
     * @param int $cmid Source course module ID.
     * @return \cm_info Accessible source module.
     */
    public static function readable_module(int $courseid, int $cmid): \cm_info {
        course_access::require_access($courseid);
        $modules = get_fast_modinfo($courseid)->get_cms();
        $cm = $modules[$cmid] ?? null;
        if (
            !$cm || !source_catalog::visible_to_reader($cm)
            || !isset(source_catalog::VIEW_CAPABILITIES[$cm->modname])
        ) {
            throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
        }
        $capability = source_catalog::VIEW_CAPABILITIES[$cm->modname];
        if ($capability !== '' && !has_capability($capability, \context_module::instance($cmid))) {
            throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
        }
        return $cm;
    }

    /**
     * Extract selected passages with the current reader’s access.
     *
     * @param int $courseid Course ID.
     * @param array $ids Selected module and file keys.
     * @param int|null $coachcmid Coach that provides a reading page for inline stealth sources.
     * @return array Passages keyed by a stable source identifier.
     */
    public static function extract(int $courseid, array $ids, ?int $coachcmid = null): array {
        global $DB;
        if (!$ids) {
            throw new \moodle_exception('selectsources', 'mod_aicoach');
        }
        sort($ids, SORT_NATURAL);
        $groups = source_selection::group_keys($ids);
        if (count($groups) > source_selection::MAX_SOURCES) {
            throw new \moodle_exception('toomanysources', 'mod_aicoach');
        }
        $passages = [];
        $folders = [];
        $h5punits = [];
        $bytes = 2;
        foreach (array_unique($groups, SORT_REGULAR) as [$id, $filekeys]) {
            $filekey = $filekeys[0];
            $cm = self::readable_module($courseid, (int) $id);
            $haschildren = in_array($cm->modname, ['folder', 'glossary', 'h5pactivity', 'imscp', 'scorm'], true)
                || isset(activity_source::TYPES[$cm->modname]);
            if ($haschildren !== ($filekey !== source_selection::WHOLE_MODULE)) {
                throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
            }
            $context = \context_module::instance($cm->id);
            $before = count($passages);
            $name = trim(html_to_text($cm->name, 0));
            if ($cm->modname === 'page' || $cm->modname === 'label') {
                $islabel = $cm->modname === 'label';
                $fields = $islabel ? 'intro AS content, introformat AS contentformat' : 'content, contentformat';
                $source = $DB->get_record($cm->modname, ['id' => $cm->instance], $fields, MUST_EXIST);
                $text = self::plain_text($source->content, $source->contentformat, $context, !$islabel);
                if ($text !== '') {
                    $url = $islabel && $coachcmid && $cm->is_stealth()
                        ? new \moodle_url('/mod/aicoach/source.php', ['id' => $coachcmid, 'source' => $id])
                        : new \moodle_url('/mod/' . $cm->modname . '/view.php', ['id' => $id]);
                    self::append($passages, $bytes, 'cm' . $id, [
                        'title' => $name, 'text' => $text, 'url' => $url->out(false),
                    ]);
                }
            } else if ($cm->modname === 'url') {
                foreach (url_source::extract($cm) as $key => $passage) {
                    $passage['externalurl'] = true;
                    self::append($passages, $bytes, $key, $passage);
                }
            } else if (in_array($cm->modname, package_source::TYPES, true)) {
                $available = package_source::inventory($cm)['units'];
                $units = array_intersect_key($available, array_flip($filekeys));
                if (count($units) !== count(array_unique($filekeys))) {
                    throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
                }
                foreach ($units as $key => $unit) {
                    foreach (package_source::passages($cm, $key, $unit) as $part => $passage) {
                        self::append($passages, $bytes, $part, $passage);
                    }
                }
            } else if ($cm->modname === 'h5pactivity') {
                $h5punits[$id] ??= h5p_source::units($cm);
                $passage = $h5punits[$id][$filekey] ?? null;
                if (!$passage) {
                    throw new \moodle_exception('sourceunavailable', 'mod_aicoach');
                }
                unset($passage['label']);
                self::append($passages, $bytes, 'cm' . $id . 'h' . substr($filekey, 0, 32), $passage);
            } else if ($cm->modname === 'data') {
                foreach (activity_source::database_passages($cm, $filekeys) as $key => $passage) {
                    self::append($passages, $bytes, 'cm' . $id . $key, $passage);
                }
            } else if (isset(activity_source::TYPES[$cm->modname])) {
                self::append($passages, $bytes, 'cm' . $id . $filekey, activity_source::passage($cm, $filekey));
            } else if ($cm->modname === 'glossary') {
                $entry = preg_match('/^e([1-9][0-9]*)$/D', $filekey, $match) ? $DB->get_record('glossary_entries', [
                    'id' => (int) $match[1], 'glossaryid' => $cm->instance, 'approved' => 1,
                ], 'id, concept, definition, definitionformat') : false;
                if (!$entry) {
                    throw new \moodle_exception('glossaryunavailable', 'mod_aicoach');
                }
                $text = self::plain_text($entry->definition, $entry->definitionformat, $context, false);
                if ($text !== '') {
                    self::append($passages, $bytes, 'cm' . $id . $filekey, [
                        'title' => $name . ' — ' . $entry->concept, 'text' => $entry->concept . "\n" . $text,
                        'url' => (new \moodle_url('/mod/glossary/showentry.php', ['eid' => $entry->id]))->out(false),
                    ]);
                }
            } else if ($cm->modname === 'resource' || $cm->modname === 'folder') {
                if ($cm->modname === 'folder') {
                    $folders[$id] ??= pdf_source::folder_files($cm);
                    $parts = pdf_source::extract($cm, $folders[$id][$filekey] ?? null);
                } else {
                    $file = resource_file::main_file($cm);
                    $parts = $file && $file->get_mimetype() !== 'application/pdf'
                        ? office_source::extract($cm, $file) : pdf_source::extract($cm);
                }
                foreach ($parts as $key => $passage) {
                    self::append($passages, $bytes, $key, $passage);
                }
            } else {
                $hiddenparent = false;
                $chapters = $DB->get_records('book_chapters', ['bookid' => $cm->instance], 'pagenum, id');
                foreach ($chapters as $chapter) {
                    if (!$chapter->subchapter) {
                        $hiddenparent = (bool) $chapter->hidden;
                    }
                    // Never include hidden chapters, even in the teacher preview.
                    if ($chapter->hidden || $hiddenparent) {
                        continue;
                    }
                    $text = self::plain_text($chapter->content, $chapter->contentformat, $context);
                    if ($text === '') {
                        continue;
                    }
                    self::append($passages, $bytes, 'cm' . $id . 'ch' . $chapter->id, [
                        'title' => $name . ' — ' . trim(html_to_text($chapter->title, 0)), 'text' => $text,
                        'url' => (new \moodle_url('/mod/book/view.php', ['id' => $id, 'chapterid' => $chapter->id]))->out(false),
                    ]);
                }
            }
            if (count($passages) === $before) {
                throw new \moodle_exception('emptysource', 'mod_aicoach');
            }
        }
        source_context::chunks($passages);
        return $passages;
    }

    /**
     * Count the JSON corpus incrementally, without repeatedly serialising all previously extracted text.
     *
     * @param array $passages Mutable corpus.
     * @param int $bytes Running JSON byte count, initially the two object delimiters.
     * @param string $id Stable source identifier.
     * @param array $passage Complete source data.
     */
    private static function append(array &$passages, int &$bytes, string $id, array $passage): void {
        $bytes += strlen(json_encode([$id => $passage], JSON_UNESCAPED_UNICODE)) - 2 + (int) !empty($passages);
        source_limits::check($bytes, count($passages) + 1);
        $passages[$id] = $passage;
    }

    /**
     * Render the stored format without dynamic filters, then remove non-text media.
     *
     * @param string $content Stored content.
     * @param int $format Moodle text format.
     * @param \context_module $context Source context.
     * @param bool $includelinks Include link targets in addition to their visible wording.
     * @return string Plain extracted text.
     */
    public static function plain_text(
        string $content,
        int $format,
        \context_module $context,
        bool $includelinks = true
    ): string {
        if (strlen($content) > 1000000) {
            throw new \moodle_exception('sourcehtmltoolarge', 'mod_aicoach', '', 1000000);
        }
        $html = format_text($content, $format, ['context' => $context, 'filter' => false, 'para' => false]);
        if (trim($html) === '') {
            return '';
        }
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        foreach (['script', 'style', 'iframe', 'audio', 'video', 'object', 'embed', 'img', 'noscript'] as $tag) {
            $nodes = $dom->getElementsByTagName($tag);
            while ($nodes->length) {
                $node = $nodes->item(0);
                $node->parentNode->removeChild($node);
            }
        }
        return trim(html_to_text($dom->saveHTML(), 0, $includelinks));
    }
}
