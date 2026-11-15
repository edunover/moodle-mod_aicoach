<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

namespace mod_aicoach\local;

/**
 * Validation shared by the form, callbacks and unit tests.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

final class configuration {
    /** @var string[] Allowed progression policies. */
    public const PROGRESSIONS = ['constant', 'progressive', 'adaptive'];
    /** @var string[] Planned activity retention policies, not core AI logging settings. */
    public const HISTORYMODES = ['none', 'summary', 'full'];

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
        return $errors;
    }
}
