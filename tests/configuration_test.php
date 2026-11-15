<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

namespace mod_aicoach;

use mod_aicoach\local\configuration;

/**
 * Configuration boundary tests.
 *
 * @covers \mod_aicoach\local\configuration
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

final class configuration_test extends \basic_testcase {
    /**
     * Test accepted settings and unlimited attempts.
     */
    public function test_valid_settings(): void {
        $this->assertSame([], configuration::errors([
            'maxattempts' => 0, 'maxquestions' => 10, 'difficulty' => 2,
            'progression' => 'adaptive', 'historymode' => 'summary',
        ]));
    }

    /**
     * Test missing and malformed settings.
     */
    public function test_invalid_settings(): void {
        $this->assertCount(5, configuration::errors([]));
        $errors = configuration::errors([
            'maxattempts' => -1, 'maxquestions' => 51, 'difficulty' => 4,
            'progression' => 'invented', 'historymode' => 'invisible',
        ]);
        $this->assertCount(5, $errors);
    }

    /**
     * Reject fractions instead of truncating them.
     */
    public function test_fractional_question_count_is_rejected(): void {
        $errors = configuration::errors([
            'maxattempts' => 1, 'maxquestions' => '2.5', 'difficulty' => 1,
            'progression' => 'constant', 'historymode' => 'none',
        ]);
        $this->assertSame(['maxquestions' => 'invalidmaxquestions'], $errors);
    }
}
