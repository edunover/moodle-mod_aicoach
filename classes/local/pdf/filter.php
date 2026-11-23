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
 * Bound decoded PDF streams and reject truncated decompression results.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class filter extends \mod_aicoach\vendor\Smalot\PdfParser\RawData\FilterHelper {
    /** @var int Maximum bytes in one decoded stream. */
    public const MAX_STREAM_BYTES = 8388608;
    /** @var int Maximum cumulative decoded bytes per document. */
    public const MAX_TOTAL_BYTES = 16777216;
    /** @var int Decoded byte count for this parser instance. */
    private int $decodedbytes = 0;

    /**
     * Apply a library filter under the document budget.
     *
     * @param string $filter PDF filter name.
     * @param string $data Encoded stream.
     * @param int $decodeMemoryLimit Requested library limit.
     * @return string Complete decoded stream.
     */
    public function decodeFilter(string $filter, string $data, int $decodeMemoryLimit = 0): string {
        $limit = min(self::MAX_STREAM_BYTES, self::MAX_TOTAL_BYTES - $this->decodedbytes);
        if ($limit <= 0) {
            throw new \LengthException('aicoach_pdf_limit');
        }
        $decoded = parent::decodeFilter($filter, $data, $limit);
        // The upstream fallback can return a prefix exactly equal to its limit.
        if (strlen($decoded) >= $limit) {
            throw new \LengthException('aicoach_pdf_limit');
        }
        $this->decodedbytes += strlen($decoded);
        return $decoded;
    }
}
