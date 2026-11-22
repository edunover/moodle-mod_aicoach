<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\local;

/**
 * Resolve the display name without changing the activity title or AI instructions.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */
final class coach_identity {
    /**
     * Read the teacher's optional display name, falling back to the current interface language.
     *
     * @param int $activityid Activity instance ID.
     * @return string Plain text name, escaped by the renderer.
     */
    public static function name(int $activityid): string {
        global $DB;
        $name = trim($DB->get_field('aicoach', 'coachname', ['id' => $activityid], MUST_EXIST));
        return $name !== '' ? $name : get_string('chatcoach', 'mod_aicoach');
    }
}
