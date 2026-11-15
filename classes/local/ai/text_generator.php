<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

namespace mod_aicoach\local\ai;

/**
 * Provider-neutral seam for production and test doubles.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

interface text_generator {
    /**
     * Generate text in an activity context for the authenticated user.
     *
     * @param \context_module $context Activity context.
     * @param int $userid Authenticated actor.
     * @param string $prompt Bounded, grounded prompt.
     * @return string Untrusted plain text from the model.
     */
    public function generate(\context_module $context, int $userid, string $prompt): string;
}
