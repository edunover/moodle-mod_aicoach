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

namespace mod_aicoach\local\pdf;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/../../../pdfautoload.php');

// phpcs:disable moodle.NamingConventions.ValidVariableName.VariableNameLowerCase -- Upstream parameter names.
// phpcs:disable moodle.NamingConventions.ValidFunctionName.LowercaseMethod -- Upstream method overrides.

/**
 * Bound recursive PDF tokens and reject unsupported text stream filters.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class raw_parser extends \mod_aicoach\vendor\Smalot\PdfParser\RawData\RawDataParser {
    /** @var int Active recursive token reads, including comments. */
    private int $activecalls = 0;
    /** @var int Total token reads in this document. */
    private int $tokencount = 0;

    /**
     * Install the bounded stream decoder.
     *
     * @param array $options Parser options.
     * @param \mod_aicoach\vendor\Smalot\PdfParser\Config $config Library configuration.
     */
    public function __construct(array $options, \mod_aicoach\vendor\Smalot\PdfParser\Config $config) {
        parent::__construct($options, $config);
        $this->filterHelper = new filter();
    }

    /**
     * Fail explicitly on excessive nesting, including consecutive PDF comments.
     *
     * @param string $pdfData PDF data.
     * @param int $offset Byte offset.
     * @param array|null $headerDic Current dictionary.
     * @param int $depth Upstream nesting depth.
     * @return array Decoded token.
     */
    protected function getRawObject(string $pdfData, int $offset = 0, ?array $headerDic = null, int $depth = 0): array {
        if ($this->activecalls >= 128 || ++$this->tokencount > 200000) {
            throw new \LengthException('aicoach_pdf_limit');
        }
        $this->activecalls++;
        try {
            return parent::getRawObject($pdfData, $offset, $headerDic, $depth);
        } finally {
            $this->activecalls--;
        }
    }

    /**
     * Skip image decoding, but reject undecoded text rather than accepting partial sources.
     *
     * @param string $pdfData PDF data.
     * @param array $xref Cross-reference table.
     * @param array $sdic Stream dictionary.
     * @param string $stream Encoded stream.
     * @return array Decoded stream and remaining filters.
     */
    protected function decodeStream(string $pdfData, array $xref, array $sdic, string $stream): array {
        $result = parent::decodeStream($pdfData, $xref, $sdic, $stream);
        if ($result[1]) {
            throw new \UnexpectedValueException('aicoach_pdf_unsupported_filter');
        }
        return $result;
    }
}
