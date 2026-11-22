<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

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
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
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
