<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

/**
 * Cache the last observation of the EDUNOVER campaign marker for this Moodle site.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */

defined('MOODLE_INTERNAL') || die();

$definitions = [
    'betamarker' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
    ],
];
