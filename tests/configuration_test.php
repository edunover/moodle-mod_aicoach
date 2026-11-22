<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach;

use mod_aicoach\local\configuration;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_aicoach\local\configuration::class)]
/**
 * Configuration boundary tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 * @covers     \mod_aicoach\local\configuration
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

    /**
     * Follow-up settings accept the bounds and reject negative, fractional and excessive limits.
     */
    public function test_followup_limits(): void {
        $base = [
            'maxattempts' => 1, 'maxquestions' => 10, 'difficulty' => 1,
            'progression' => 'constant', 'historymode' => 'summary',
        ];
        foreach ([0, 3, 10] as $value) {
            $this->assertSame([], configuration::errors($base + ['maxfollowups' => $value]));
        }
        foreach ([-1, 11, '1.5', ''] as $value) {
            $this->assertSame(['maxfollowups' => 'invalidmaxfollowups'], configuration::errors($base + ['maxfollowups' => $value]));
        }
    }

    /**
     * All four wording profiles are valid; invalid values cannot silently fall back to a different audience.
     */
    public function test_language_levels(): void {
        $base = [
            'maxattempts' => 1, 'maxquestions' => 10, 'difficulty' => 3,
            'progression' => 'constant', 'historymode' => 'summary',
        ];
        $this->assertSame([], configuration::errors($base));
        foreach ([11, 12, 13, 14, '11', '14'] as $value) {
            $this->assertSame([], configuration::errors($base + ['languagelevel' => $value]));
        }
        foreach ([0, 1, 2, 3, 4, 5, 6, 10, 15, -1, '11.5', '', 'academic', null] as $value) {
            $this->assertSame(
                ['languagelevel' => 'invalidlanguagelevel'],
                configuration::errors($base + ['languagelevel' => $value])
            );
        }
    }
    /**
     * Coach names may be empty or up to 100 Unicode characters, but not non-text or longer values.
     */
    public function test_coach_name_limits(): void {
        $base = ['maxattempts' => 1, 'maxquestions' => 10, 'difficulty' => 1,
            'progression' => 'constant', 'historymode' => 'summary'];
        foreach (['', 'Socrate', str_repeat('é', 100)] as $name) {
            $this->assertSame([], configuration::errors($base + ['coachname' => $name]));
        }
        foreach ([str_repeat('é', 101), ['Socrate']] as $name) {
            $this->assertSame(['coachname' => 'invalidcoachname'], configuration::errors($base + ['coachname' => $name]));
        }
    }
}
