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
 * Read the learner-facing text of local Open XML Word and PowerPoint files.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class office_source {
    /** @var int Maximum uploaded Office document size in bytes. */
    private const MAX_FILE = 20 * 1024 * 1024;
    /** @var int Maximum XML bytes per part. */
    private const MAX_PART = 4 * 1024 * 1024;
    /** @var int Maximum XML bytes read from a package. */
    private const MAX_XML = 16 * 1024 * 1024;
    /** @var int Maximum central directory entries. */
    private const MAX_FILES = 10000;

    /**
     * Read a locally stored main file, keeping citations tied to its Moodle File resource.
     *
     * @param \cm_info $cm Authorised course module.
     * @param \stored_file $file Main file selected by resource_file.
     * @return array Passages keyed by course module and slide when applicable.
     */
    public static function extract(\cm_info $cm, \stored_file $file): array {
        if ($file->get_filesize() > self::MAX_FILE) {
            throw new \moodle_exception('officetoolarge', 'mod_aicoach');
        }
        $path = $file->copy_content_to_temp('mod_aicoach');
        if (!$path) {
            throw new \moodle_exception('officeunreadable', 'mod_aicoach');
        }
        try {
            $url = (new \moodle_url('/mod/resource/view.php', ['id' => $cm->id]))->out(false);
            return self::from_path($cm, $path, $file->get_mimetype() === resource_file::DOCX, $url, $file->get_contenthash());
        } finally {
            unlink($path);
        }
    }

    /**
     * Read a bounded local copy of an Office document, retaining the original citation.
     *
     * @param \cm_info $cm Authorised source module.
     * @param string $path Temporary package owned by the caller.
     * @param bool $word Whether the package is a Word document.
     * @param string $url Citation URL.
     * @param string $revision Content fingerprint.
     * @return array Cited passages.
     */
    public static function from_path(\cm_info $cm, string $path, bool $word, string $url, string $revision): array {
        $zip = new \ZipArchive();
        if (filesize($path) > self::MAX_FILE || $zip->open($path, \ZipArchive::RDONLY) !== true) {
            throw new \moodle_exception('officeunreadable', 'mod_aicoach');
        }
        try {
            $parts = self::read($zip, $word, $skipped);
        } finally {
            $zip->close();
        }
        $name = trim(html_to_text($cm->name, 0));
        $passages = [];
        foreach ($parts as $number => $part) {
            $title = $name;
            if ($number) {
                $title .= ' — ' . get_string('officeslide', 'mod_aicoach', $number);
                if ($part['title'] !== '') {
                    $title .= ' — ' . $part['title'];
                }
            }
            $key = 'cm' . $cm->id . ($number ? 's' . $number : 'w');
            $passages[$key] = ['title' => $title, 'text' => $part['text'], 'url' => $url, 'revision' => $revision];
        }
        if ($skipped) {
            $passages[array_key_first($passages)]['emptyslides'] = implode(', ', $skipped);
        }
        return $passages;
    }

    /**
     * Read only referenced document parts, in their declared presentation order.
     *
     * @param \ZipArchive $zip Open package.
     * @param bool $word Whether to expect a Word document.
     * @param array|null $skipped Receives visible slides with no readable text.
     * @return array Extracted text blocks indexed by slide number, or zero for Word.
     */
    private static function read(\ZipArchive $zip, bool $word, ?array &$skipped): array {
        if ($zip->numFiles > self::MAX_FILES) {
            throw new \moodle_exception('officetoolarge', 'mod_aicoach');
        }
        $bytes = 0;
        $skipped = [];
        $roots = self::relationships($zip, '', 'officeDocument', $bytes);
        if (count($roots) !== 1) {
            throw new \moodle_exception('officeunreadable', 'mod_aicoach');
        }
        $main = reset($roots);
        $xml = self::part($zip, $main, $bytes);
        $parts = [];
        if ($word) {
            $xpath = self::document($xml, 'document', 'wordprocessingml', 'w');
            $text = self::paragraphs($xpath, '/w:document/w:body//w:p', 'w');
            if ($text !== '') {
                $parts[0] = ['title' => '', 'text' => $text];
            }
        } else {
            $slides = self::relationships($zip, $main, 'slide', $bytes);
            $xpath = self::document($xml, 'presentation', 'presentationml', 'p');
            $ids = $xpath->query('/p:presentation/p:sldIdLst/p:sldId');
            $textbytes = 0;
            foreach ($ids as $index => $slideid) {
                $id = $slideid->getAttributeNS(self::ns('relationships', $xml), 'id');
                if (!isset($slides[$id])) {
                    throw new \moodle_exception('officeunreadable', 'mod_aicoach');
                }
                $slide = self::part($zip, $slides[$id], $bytes);
                $content = self::document($slide, 'sld', 'presentationml', 'p');
                if (in_array($slide->documentElement->getAttribute('show'), ['0', 'false'], true)) {
                    continue;
                }
                $content->registerNamespace('a', self::ns('drawingml', $slide));
                $tree = '/p:sld/p:cSld/p:spTree';
                $text = self::paragraphs($content, $tree . '//a:p', 'a');
                if ($text === '') {
                    $skipped[] = $index + 1;
                    continue;
                }
                $titles = $tree . '//p:sp[p:nvSpPr/p:nvPr/p:ph[@type="title" or @type="ctrTitle"]]//a:p';
                $parts[$index + 1] = ['title' => self::paragraphs($content, $titles, 'a'), 'text' => $text];
                $textbytes += strlen($text);
                source_limits::check($textbytes, count($parts));
            }
        }
        if (!$parts) {
            throw new \moodle_exception('officenotext', 'mod_aicoach');
        }
        return $parts;
    }

    /**
     * Return a validated XML part with bounded decompression and external entities disabled.
     *
     * @param \ZipArchive $zip Open package.
     * @param string $path Internal part path.
     * @param int $bytes Total XML bytes read so far.
     * @return \DOMDocument Parsed part.
     */
    private static function part(\ZipArchive $zip, string $path, int &$bytes): \DOMDocument {
        $stat = $zip->statName($path);
        if (!$stat || !$stat['size']) {
            throw new \moodle_exception('officeunreadable', 'mod_aicoach');
        }
        $bytes += $stat['size'];
        if ($stat['size'] > self::MAX_PART || $bytes > self::MAX_XML) {
            throw new \moodle_exception('officetoolarge', 'mod_aicoach');
        }
        $data = $zip->getFromName($path, self::MAX_PART + 1);
        $xml = new \DOMDocument();
        if (
            $data === false || strlen($data) !== $stat['size']
            || !$xml->loadXML($data, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || $xml->doctype
        ) {
            throw new \moodle_exception('officeunreadable', 'mod_aicoach');
        }
        return $xml;
    }

    /**
     * Resolve internal package relationships of the requested type without opening arbitrary URLs.
     *
     * @param \ZipArchive $zip Open package.
     * @param string $owner Path of the part that owns the relationships, empty for the package.
     * @param string $type Relationship type suffix.
     * @param int $bytes Running XML budget.
     * @return array Local ZIP paths by relationship ID.
     */
    private static function relationships(\ZipArchive $zip, string $owner, string $type, int &$bytes): array {
        $dir = str_contains($owner, '/') ? dirname($owner) . '/' : '';
        $relpath = $dir . '_rels/' . basename($owner) . '.rels';
        $xml = self::part($zip, $relpath, $bytes);
        $result = [];
        foreach ($xml->documentElement->childNodes as $rel) {
            if (!$rel instanceof \DOMElement || $rel->localName !== 'Relationship') {
                continue;
            }
            if (
                !in_array($rel->getAttribute('Type'), [
                    'http://schemas.openxmlformats.org/officeDocument/2006/relationships/' . $type,
                    'http://purl.oclc.org/ooxml/officeDocument/relationships/' . $type,
                ], true) || $rel->getAttribute('TargetMode') === 'External'
            ) {
                continue;
            }
            $target = $rel->getAttribute('Target');
            if ($target === '' || strpbrk($target, ":\\?#") !== false) {
                throw new \moodle_exception('officeunreadable', 'mod_aicoach');
            }
            $segments = [];
            foreach (explode('/', str_starts_with($target, '/') ? $target : $dir . $target) as $segment) {
                if ($segment === '..') {
                    if (!$segments) {
                        throw new \moodle_exception('officeunreadable', 'mod_aicoach');
                    }
                    array_pop($segments);
                } else if ($segment !== '' && $segment !== '.') {
                    $segments[] = $segment;
                }
            }
            $result[$rel->getAttribute('Id')] = implode('/', $segments);
        }
        return $result;
    }

    /**
     * Select the equivalent Strict or Transitional Open XML namespace.
     *
     * @param string $family Namespace family.
     * @param \DOMDocument $xml Document establishing the namespace flavour.
     * @return string Namespace URI.
     */
    private static function ns(string $family, \DOMDocument $xml): string {
        $strict = str_starts_with($xml->documentElement->namespaceURI ?? '', 'http://purl.oclc.org/ooxml/');
        if ($family === 'relationships') {
            return $strict ? 'http://purl.oclc.org/ooxml/officeDocument/relationships'
                : 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        }
        return $strict ? 'http://purl.oclc.org/ooxml/' . $family . '/main'
            : 'http://schemas.openxmlformats.org/' . $family . '/2006/main';
    }

    /**
     * Check the expected root and register the document namespace.
     *
     * @param \DOMDocument $xml Document part.
     * @param string $root Expected root element.
     * @param string $family Namespace family.
     * @param string $prefix XPath prefix.
     * @return \DOMXPath Namespace-aware XPath context.
     */
    private static function document(\DOMDocument $xml, string $root, string $family, string $prefix): \DOMXPath {
        $ns = self::ns($family, $xml);
        if ($xml->documentElement->localName !== $root || $xml->documentElement->namespaceURI !== $ns) {
            throw new \moodle_exception('officeunreadable', 'mod_aicoach');
        }
        $xpath = new \DOMXPath($xml);
        $xpath->registerNamespace($prefix, $ns);
        $xpath->registerNamespace('mc', 'http://schemas.openxmlformats.org/markup-compatibility/2006');
        return $xpath;
    }

    /**
     * Preserve runs, tabs, line breaks and paragraph order, including text in tables.
     *
     * @param \DOMXPath $xpath Namespace-aware XPath context.
     * @param string $path XPath selecting visible content paragraphs.
     * @param string $prefix WordprocessingML or DrawingML prefix.
     * @return string Plain text.
     */
    private static function paragraphs(\DOMXPath $xpath, string $path, string $prefix): string {
        $visible = '[not(ancestor::mc:Fallback)]';
        if ($prefix === 'w') {
            $visible .= '[not(ancestor::w:del or ancestor::w:moveFrom)]';
            $runs = './/w:r[not(ancestor::w:del or ancestor::w:moveFrom or ancestor::mc:Fallback)]'
                . '[not(w:rPr/w:vanish[not(@w:val="0" or @w:val="false")])]';
            $nodes = $runs . '/*[self::w:t or self::w:tab or self::w:br or self::w:cr]';
        } else {
            $visible .= '[not(ancestor::*[p:*/p:cNvPr[@hidden="1" or @hidden="true"]])]';
            $nodes = './a:r/a:t | ./a:fld/a:t | ./a:br';
        }
        $lines = [];
        foreach ($xpath->query($path . $visible) as $paragraph) {
            $line = '';
            foreach ($xpath->query($nodes, $paragraph) as $node) {
                if ($prefix === 'w' && $xpath->evaluate('ancestor::w:p[1]', $node)->item(0) !== $paragraph) {
                    continue;
                }
                $line .= match ($node->localName) {
                    'tab' => "\t",
                    'br', 'cr' => "\n",
                    default => $node->textContent,
                };
            }
            if (trim($line) !== '') {
                $lines[] = trim($line);
            }
        }
        return implode("\n", $lines);
    }
}
