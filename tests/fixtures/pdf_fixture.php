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

namespace mod_aicoach\tests;

/**
 * Small real PDF fixtures with xref tables, pages, WinAnsi text and compressed streams.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pdf_fixture {
    /**
     * Build a PDF document entirely in memory.
     *
     * @param array $texts UTF-8 page strings; null creates an image-only page.
     * @param bool $compressed Compress text streams with FlateDecode.
     * @param string $catalogextra Additional PDF tokens for structural limit tests.
     * @param bool $partialmap Use an intentionally incomplete Unicode map for glyph regression tests.
     * @return string Complete PDF bytes.
     */
    public static function make(
        array $texts,
        bool $compressed = true,
        string $catalogextra = '',
        bool $partialmap = false
    ): string {
        $kids = [];
        $imageid = 4 + 2 * count($texts);
        $objects = [
            1 => '<< /Type /Catalog ' . $catalogextra . ' /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        foreach (array_values($texts) as $index => $text) {
            $pageid = 4 + 2 * $index;
            $streamid = $pageid + 1;
            $kids[] = $pageid . ' 0 R';
            $objects[$pageid] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] '
                . '/Resources << /Font << /F1 3 0 R >> /XObject << /Im1 ' . $imageid . ' 0 R >> >> '
                . '/Contents ' . $streamid . ' 0 R >>';
            $stream = $text === null ? 'q 100 0 0 100 0 0 cm /Im1 Do Q' : 'BT /F1 12 Tf 50 700 Td <'
                . bin2hex(iconv('UTF-8', 'Windows-1252', $text)) . '> Tj ET';
            $stream = $compressed ? gzcompress($stream) : $stream;
            $objects[$streamid] = '<< /Length ' . strlen($stream)
                . ($compressed ? ' /Filter /FlateDecode' : '') . ">>\nstream\n" . $stream . "\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Count ' . count($texts) . ' /Kids [' . implode(' ', $kids) . '] >>';
        $image = gzcompress("\xFF\x00\x00");
        $objects[$imageid] = '<< /Type /XObject /Subtype /Image /Width 1 /Height 1 /ColorSpace /DeviceRGB '
            . '/BitsPerComponent 8 /Filter /FlateDecode /Length ' . strlen($image) . ">>\nstream\n" . $image . "\nendstream";
        if ($partialmap) {
            $cmap = "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n"
                . "/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n"
                . "/CMapName /Partial def\n/CMapType 2 def\n"
                . "1 begincodespacerange\n<00> <FF>\nendcodespacerange\n"
                . "1 beginbfrange\n<20> <7E> <0020>\nendbfrange\n"
                . "1 beginbfchar\n<E9> <00E9>\nendbfchar\nendcmap\n"
                . "CMapName currentdict /CMap defineresource pop\nend\nend";
            $mapid = $imageid + 1;
            $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /ToUnicode ' . $mapid . ' 0 R >>';
            $objects[$mapid] = '<< /Length ' . strlen($cmap) . ">>\nstream\n" . $cmap . "\nendstream";
        }
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $object . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . count($offsets) . "\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        return $pdf . 'trailer' . "\n<< /Size " . count($offsets) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    }
}
