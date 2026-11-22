<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\local\pdf;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/../../../pdfautoload.php');

/**
 * PDF parser with bounded decompression and strict error handling.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */
final class parser extends \mod_aicoach\vendor\Smalot\PdfParser\Parser {
    /**
     * Configure the vendored parser and its guarded raw reader.
     */
    public function __construct() {
        $config = new \mod_aicoach\vendor\Smalot\PdfParser\Config();
        $config->setRetainImageContent(false);
        $config->setDecodeMemoryLimit(filter::MAX_STREAM_BYTES);
        // The raw reader throws first, before the upstream silent depth fallback.
        $config->setMaxNestingDepth(256);
        $options = ['ignore_filter_decoding_errors' => false, 'ignore_missing_filter_decoders' => false];
        parent::__construct($options, $config);
        $this->rawDataParser = new raw_parser($options, $config);
    }
}
