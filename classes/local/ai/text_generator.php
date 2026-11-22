<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\local\ai;

/**
 * Provider-neutral seam for production and test doubles.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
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
