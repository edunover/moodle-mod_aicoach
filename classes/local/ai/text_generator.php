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
