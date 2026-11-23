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

/**
 * Load the bundled, isolated PDF parser without Composer or network access.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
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
