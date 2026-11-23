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

namespace mod_aicoach\local;

/**
 * Validation shared by the form, callbacks and unit tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class configuration {
    /** @var int Clear everyday adult language for new and upgraded activities. */
    public const DEFAULT_LANGUAGE_LEVEL = 13;
    /** @var int[] New profile IDs deliberately do not reuse the six historical level IDs. */
    public const LANGUAGE_PROFILES = [11, 12, 13, 14];
    /** @var string[] Allowed progression policies. */
    public const PROGRESSIONS = ['constant', 'progressive', 'adaptive'];
    /** @var string[] Planned activity retention policies, not core AI logging settings. */
    public const HISTORYMODES = ['none', 'summary', 'full'];

    /**
     * Read the administrator's default for new activities, with a safe fallback for absent or invalid settings.
     *
     * @return int Valid profile identifier.
     */
    public static function default_language_level(): int {
        $level = get_config('mod_aicoach', 'defaultlanguagelevel');
        if (filter_var($level, FILTER_VALIDATE_INT) === false || !in_array((int) $level, self::LANGUAGE_PROFILES, true)) {
            return self::DEFAULT_LANGUAGE_LEVEL;
        }
        return (int) $level;
    }

    /**
     * Validate persisted configuration without silently changing invalid input.
     *
     * @param array $data Activity settings.
     * @return array Field names mapped to language string identifiers.
     */
    public static function errors(array $data): array {
        $errors = [];
        foreach (['maxattempts' => [0, 100], 'maxquestions' => [1, 50], 'difficulty' => [1, 3]] as $field => $range) {
            $value = $data[$field] ?? null;
            if (filter_var($value, FILTER_VALIDATE_INT) === false || $value < $range[0] || $value > $range[1]) {
                $errors[$field] = 'invalid' . $field;
            }
        }
        if (!in_array($data['progression'] ?? '', self::PROGRESSIONS, true)) {
            $errors['progression'] = 'invalidprogression';
        }
        if (!in_array($data['historymode'] ?? '', self::HISTORYMODES, true)) {
            $errors['historymode'] = 'invalidhistorymode';
        }
        $days = $data['retentiondays'] ?? 30;
        if (filter_var($days, FILTER_VALIDATE_INT) === false || $days < 1 || $days > 3650) {
            $errors['retentiondays'] = 'invalidretentiondays';
        }
        $followups = $data['maxfollowups'] ?? 3;
        if (filter_var($followups, FILTER_VALIDATE_INT) === false || $followups < 0 || $followups > 10) {
            $errors['maxfollowups'] = 'invalidmaxfollowups';
        }
        $languagelevel = array_key_exists('languagelevel', $data) ? $data['languagelevel'] : self::DEFAULT_LANGUAGE_LEVEL;
        if (
            filter_var($languagelevel, FILTER_VALIDATE_INT) === false
            || !in_array((int) $languagelevel, self::LANGUAGE_PROFILES, true)
        ) {
            $errors['languagelevel'] = 'invalidlanguagelevel';
        }
        $coachname = $data['coachname'] ?? '';
        if (!is_string($coachname) || ($coachname !== '' && \core_text::strlen($coachname) > 100)) {
            $errors['coachname'] = 'invalidcoachname';
        }
        if (isset($data['teachingmarkers']) && !in_array($data['teachingmarkers'], [0, 1, '0', '1'], true)) {
            $errors['teachingmarkers'] = 'invalidteachingmarkers';
        }
        return $errors;
    }
}
