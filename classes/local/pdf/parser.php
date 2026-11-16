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

/**
 * PDF parser with bounded decompression and strict error handling.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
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
