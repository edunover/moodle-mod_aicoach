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
 * Minimal Open XML packages for Moodle File resource integration tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class office_fixture {
    /** @var string Office relationship namespace. */
    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /**
     * Create a Word document or a reordered presentation with notes and an image-only slide.
     *
     * @param bool $word Generate Word when true.
     * @param string|null $body Optional replacement document body or first displayed slide body.
     * @return string Package bytes.
     */
    public static function make(bool $word, ?string $body = null): string {
        $rels = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $rel = '<Relationships xmlns="' . $rels . '">';
        $main = $word ? 'word/document.xml' : 'ppt/presentation.xml';
        $parts = ['_rels/.rels' => $rel . '<Relationship Id="r1" Type="' . self::REL
            . '/officeDocument" Target="' . $main . '"/></Relationships>'];
        if ($word) {
            $wordns = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
            $row = '<w:tc><w:p><w:r><w:t>Température</w:t></w:r></w:p></w:tc>'
                . '<w:tc><w:p><w:r><w:t>18 °C</w:t></w:r></w:p></w:tc>';
            $parts[$main] = '<w:document xmlns:w="' . $wordns . '"><w:body>' . ($body ??
                '<w:p><w:r><w:t>Équi</w:t></w:r><w:r><w:t>libre</w:t></w:r></w:p>'
                . '<w:tbl><w:tr>' . $row . '</w:tr></w:tbl>'
                . '<w:p><w:r><w:rPr><w:vanish/></w:rPr><w:t>Brouillon</w:t></w:r></w:p>')
                . '</w:body></w:document>';
        } else {
            $ns = 'xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main" '
                . 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"';
            $parts[$main] = '<p:presentation ' . $ns . ' xmlns:r="' . self::REL . '"><p:sldIdLst>'
                . '<p:sldId r:id="r3"/><p:sldId r:id="r1"/><p:sldId r:id="r2"/></p:sldIdLst></p:presentation>';
            $links = $rel;
            foreach ([1, 2, 3] as $i) {
                $links .= '<Relationship Id="r' . $i . '" Type="' . self::REL . '/slide" Target="slides/slide' . $i . '.xml"/>';
                $slidebody = match ($i) {
                    1 => '<p:pic/>',
                    2 => '<p:sp><p:txBody><a:p><a:r><a:t>Hidden</a:t></a:r></a:p></p:txBody></p:sp>',
                    3 => $body ?? '<p:sp><p:nvSpPr><p:nvPr><p:ph type="title"/></p:nvPr></p:nvSpPr>'
                        . '<p:txBody><a:p><a:r><a:t>Évaporation</a:t></a:r></a:p></p:txBody></p:sp>',
                };
                $parts['ppt/slides/slide' . $i . '.xml'] = '<p:sld ' . $ns . ($i === 2 ? ' show="0"' : '') . '>'
                    . '<p:cSld><p:spTree>' . $slidebody . '</p:spTree></p:cSld></p:sld>';
            }
            $parts['ppt/_rels/presentation.xml.rels'] = $links . '</Relationships>';
            $parts['ppt/notesSlides/notesSlide3.xml'] = '<notes>Private notes</notes>';
        }
        $path = tempnam(sys_get_temp_dir(), 'aicoach-test');
        try {
            $zip = new \ZipArchive();
            $zip->open($path, \ZipArchive::OVERWRITE);
            foreach ($parts as $name => $xml) {
                $zip->addFromString($name, $xml);
            }
            $zip->close();
            return file_get_contents($path);
        } finally {
            unlink($path);
        }
    }
}
