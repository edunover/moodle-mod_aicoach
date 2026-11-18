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
 * Extract local PDF File resources, preserving page references and file revisions.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pdf_source {
    /** @var int Maximum uploaded PDF size: 5 MiB. */
    public const MAX_FILE_BYTES = 5242880;
    /** @var int Maximum page count, including image-only pages. */
    public const MAX_PAGES = 100;

    /**
     * Inspect the main file only; never synchronise external repository aliases.
     *
     * Access must be checked by the caller before extracting its content.
     *
     * @param \cm_info $cm File resource.
     * @return \stored_file|null Local PDF main file, or null for an unsupported resource.
     */
    public static function main_file(\cm_info $cm): ?\stored_file {
        $context = \context_module::instance($cm->id);
        $files = get_file_storage()->get_area_files($context->id, 'mod_resource', 'content', 0, 'sortorder DESC, id ASC', false);
        $file = $files ? reset($files) : null;
        if (!$file || $file->is_external_file() || $file->get_mimetype() !== 'application/pdf') {
            return null;
        }
        return $file;
    }

    /**
     * List the local PDFs in the Folder content area, keyed by their portable relative paths.
     *
     * @param \cm_info $cm Folder module.
     * @return \stored_file[] PDFs indexed by a digest that survives a course restore.
     */
    public static function folder_files(\cm_info $cm): array {
        $context = \context_module::instance($cm->id);
        $files = get_file_storage()->get_area_files($context->id, 'mod_folder', 'content', 0, 'filepath, filename', false);
        $result = [];
        foreach ($files as $file) {
            if (!$file->is_external_file() && $file->get_mimetype() === 'application/pdf') {
                $result[hash('sha256', $file->get_filepath() . $file->get_filename())] = $file;
            }
        }
        return $result;
    }

    /**
     * Extract page text after rechecking the current user's access.
     *
     * @param \cm_info $cm Selected File resource or Folder.
     * @param \stored_file|null $folderfile Selected file from the Folder content area.
     * @return array Page passages keyed by course module and physical page number.
     */
    public static function extract(\cm_info $cm, ?\stored_file $folderfile = null): array {
        $cm = source_material::readable_module($cm->course, $cm->id);
        $prefix = 'cm' . $cm->id;
        $name = trim(html_to_text($cm->name, 0));
        if ($cm->modname === 'folder') {
            $file = $folderfile;
            if (
                !$file || $file->get_contextid() != $cm->context->id || $file->get_component() !== 'mod_folder'
                || $file->get_filearea() !== 'content' || $file->get_itemid() != 0 || $file->is_external_file()
                || $file->get_mimetype() !== 'application/pdf'
            ) {
                throw new \moodle_exception('folderpdfunavailable', 'mod_aicoach');
            }
            $prefix .= 'f' . $file->get_id();
            $name .= ' — ' . ltrim($file->get_filepath(), '/') . $file->get_filename();
            $url = \moodle_url::make_pluginfile_url(
                $cm->context->id,
                'mod_folder',
                'content',
                0,
                $file->get_filepath(),
                $file->get_filename()
            );
        } else {
            $file = self::main_file($cm);
            $url = new \moodle_url('/mod/resource/view.php', ['id' => $cm->id]);
        }
        if (!$file) {
            throw new diagnostic_exception('pdfunavailable', 'pdf_main_file_unavailable', ['cmid' => $cm->id]);
        }
        if ($file->get_filesize() > self::MAX_FILE_BYTES) {
            throw new diagnostic_exception('pdftoolarge', 'pdf_file_too_large', [
                'cmid' => $cm->id, 'file_bytes' => $file->get_filesize(), 'maximum_bytes' => self::MAX_FILE_BYTES,
            ]);
        }
        $texts = self::page_texts($file->get_content(), $warnings);
        $passages = [];
        foreach ($texts as $number => $text) {
            if ($folderfile) {
                $url->set_anchor('page=' . $number);
            }
            $passages[$prefix . 'p' . $number] = [
                'title' => $name . ' — ' . get_string('pdfpage', 'mod_aicoach', $number),
                'text' => $text,
                'url' => $url->out(false),
                'revision' => $file->get_contenthash(),
                'pdftextrepaired' => isset($warnings[$number]),
            ];
        }
        return $passages;
    }

    /**
     * Read complete textual pages locally; no OCR, attachments, scripts or remote fetches.
     *
     * @param string $content PDF bytes.
     * @param array|null $warnings Receives affected page numbers and counts of unreadable characters.
     * @return array Nonempty page texts, indexed from one.
     */
    public static function page_texts(string $content, ?array &$warnings = null): array {
        $warnings = [];
        if (strlen($content) > self::MAX_FILE_BYTES) {
            throw new diagnostic_exception('pdftoolarge', 'pdf_file_too_large');
        }
        $diagnostics = ['stage' => 'pdf_extraction', 'file_bytes' => strlen($content)];
        try {
            $document = (new pdf\parser())->parseContent($content);
            $pages = $document->getPages();
            if (count($pages) > self::MAX_PAGES) {
                throw new diagnostic_exception('pdftoolarge', 'pdf_page_limit', $diagnostics + ['pages' => count($pages)]);
            }
            $texts = [];
            $bytes = 0;
            foreach ($pages as $index => $page) {
                $number = $index + 1;
                $text = self::readable_text($page->getText(), $number, $warnings, $diagnostics);
                $bytes += strlen($text);
                source_limits::check($bytes, count($texts));
                if ($text !== '') {
                    $texts[$index + 1] = $text;
                }
            }
        } catch (\moodle_exception $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            $code = match ($exception->getMessage()) {
                'Secured pdf file are currently not supported.' => 'pdfencrypted',
                'aicoach_pdf_limit' => 'pdftoolarge',
                default => 'pdfunreadable',
            };
            throw new diagnostic_exception($code, $code, $diagnostics + ['exception_class' => get_class($exception)]);
        }
        if (!$texts) {
            throw new diagnostic_exception('pdfnotext', 'pdf_no_text', $diagnostics);
        }
        return $texts;
    }

    /**
     * Mark rare undecodable glyphs without guessing their encoding or altering valid accents.
     *
     * At most 32 affected characters and one percent of a page are tolerated.
     * Control bytes are replaced by spaces; invalid UTF-8 sequences become U+FFFD.
     * All repairs are reported to the teacher before any AI request.
     *
     * @param string $text Raw extracted page text.
     * @param int $page Physical page number.
     * @param array $warnings Affected pages, updated by reference.
     * @param array $diagnostics Content-free document metadata.
     * @return string Readable UTF-8 text.
     */
    private static function readable_text(string $text, int $page, array &$warnings, array $diagnostics): string {
        $marker = "\u{FFFD}";
        $existingmarkers = substr_count($text, $marker);
        $previous = mb_substitute_character();
        try {
            mb_substitute_character(0xFFFD);
            $decoded = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        } finally {
            mb_substitute_character($previous);
        }
        $invalid = substr_count($decoded, $marker) - $existingmarkers;
        $length = mb_strlen($decoded, 'UTF-8');
        $decoded = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $decoded, -1, $controls);
        $affected = $invalid + $controls;
        if ($affected > 32 || $affected * 100 > $length) {
            throw new diagnostic_exception('pdfunreadable', 'pdf_invalid_text_encoding', $diagnostics + [
                'page' => $page, 'invalid_sequences' => $invalid, 'control_characters' => $controls,
                'page_characters' => $length, 'maximum_affected_characters' => 32, 'maximum_affected_percent' => 1,
            ]);
        }
        if ($affected) {
            $warnings[$page] = $affected;
        }
        return trim($decoded);
    }
}
