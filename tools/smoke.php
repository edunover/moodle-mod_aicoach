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
 * Offline smoke checks for pure policies; this is not the Moodle PHPUnit suite.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.MoodleInternal -- Standalone CLI-only checks without a Moodle bootstrap.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once(__DIR__ . '/../classes/local/configuration.php');
require_once(__DIR__ . '/../classes/local/attempt_policy.php');
require_once(__DIR__ . '/../classes/local/progression_policy.php');

use mod_aicoach\local\configuration;
use mod_aicoach\local\attempt_policy;
use mod_aicoach\local\progression_policy;

$checks = [
    'valid settings' => configuration::errors([
        'maxattempts' => 0, 'maxquestions' => 10, 'difficulty' => 2,
        'progression' => 'adaptive', 'historymode' => 'summary',
    ]) === [],
    'missing settings' => count(configuration::errors([])) === 5,
    'quota exhausted' => !attempt_policy::can_start(3, 3, false),
    'unlimited' => attempt_policy::can_start(0, 100, false),
    'resume active attempt' => !attempt_policy::can_start(0, 0, true),
    'constant difficulty' => progression_policy::next('constant', 2, 1, 4, 10) === 2,
    'progressive first' => progression_policy::next('progressive', 3, 3, 0, 10) === 1,
    'progressive last' => progression_policy::next('progressive', 1, 1, 9, 10) === 3,
    'single question' => progression_policy::next('progressive', 1, 1, 0, 1) === 1,
    'adaptive independent' => progression_policy::next('adaptive', 1, 1, 2, 10, [
        ['correct' => true, 'assisted' => false], ['correct' => true, 'assisted' => false],
    ]) === 2,
    'adaptive assisted' => progression_policy::next('adaptive', 1, 1, 2, 10, [
        ['correct' => true, 'assisted' => false], ['correct' => true, 'assisted' => true],
    ]) === 1,
    'adaptive lower bound' => progression_policy::next('adaptive', 1, 1, 2, 10, [
        ['correct' => false, 'assisted' => false],
    ]) === 1,
];
try {
    progression_policy::next('constant', 1, 1, 10, 10);
    $checks['finished session rejected'] = false;
} catch (InvalidArgumentException $exception) {
    $checks['finished session rejected'] = true;
}
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ': ' . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
