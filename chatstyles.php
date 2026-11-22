<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

/**
 * Authenticated stylesheet endpoint: CSS is never inserted into an HTML style element.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */
define('NO_DEBUG_DISPLAY', true);
require_once(__DIR__ . '/../../config.php');
require_login();
header('Content-Type: text/css; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
echo \mod_aicoach\local\chat_appearance::css();
