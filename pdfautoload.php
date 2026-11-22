<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

/**
 * Load the bundled, isolated PDF parser without Composer or network access.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */
defined('MOODLE_INTERNAL') || die();

spl_autoload_register(static function (string $classname): void {
    $prefix = 'mod_aicoach\\vendor\\Smalot\\PdfParser\\';
    if (!str_starts_with($classname, $prefix)) {
        return;
    }
    $relative = substr($classname, strlen($prefix));
    if (!preg_match('/\A[A-Za-z0-9_\\\\]+\z/', $relative)) {
        return;
    }
    $path = __DIR__ . '/thirdparty/pdfparser/src/Smalot/PdfParser/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require_once($path);
    }
});
