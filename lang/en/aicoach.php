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
 * Language strings.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

$string['aicoach:addinstance'] = 'Add an AI Coach activity';
$string['aicoach:attempt'] = 'Use AI Coach';
$string['aicoach:view'] = 'View an AI Coach activity';
$string['aidisabled'] = 'AI text generation is disabled in this context.';
$string['aiempty'] = 'The AI service returned an empty response.';
$string['aifailed'] = 'AI text generation is unavailable. Please try again later.';
$string['aipolicyrequired'] = 'Accept the Moodle AI policy before using the coach.';
$string['difficulty'] = 'Initial difficulty';
$string['easy'] = 'Easy';
$string['extractionplanned'] = 'Extraction planned for the next milestone';
$string['hard'] = 'Hard';
$string['history_full'] = 'Full dialogue and report in the activity';
$string['history_none'] = 'No dialogue or report in the activity';
$string['history_summary'] = 'Report only in the activity';
$string['historymode'] = 'Activity dialogue retention';
$string['historymode_help'] = 'Planned session setting. This does not disable native Moodle AI logs or provider retention. '
    . 'This scaffold has no learner sessions. Attempt counters will be retained separately.';
$string['invalidactor'] = 'The AI request must belong to the authenticated user.';
$string['invaliddifficulty'] = 'Choose a difficulty from 1 to 3.';
$string['invalidhistorymode'] = 'Choose a valid activity retention mode.';
$string['invalidmaxattempts'] = 'Enter an integer between 0 and 100.';
$string['invalidmaxquestions'] = 'Enter an integer between 1 and 50.';
$string['invalidprogression'] = 'Choose a valid progression mode.';
$string['invalidprompt'] = 'The prompt must contain between 1 and 60000 bytes.';
$string['maxattempts'] = 'Maximum attempts';
$string['maxattempts_help'] = '0 means unlimited; otherwise 1 to 100. This setting will apply when learner sessions are '
    . 'implemented.';
$string['maxquestions'] = 'Questions per session';
$string['medium'] = 'Medium';
$string['modulename'] = 'AI Coach';
$string['modulename_help'] = 'Formative coaching activity under development. This version provides configuration and a '
    . 'teacher source inventory only.';
$string['modulenameplural'] = 'AI Coaches';
$string['objectives'] = 'Learning objectives';
$string['pluginadministration'] = 'AI Coach administration';
$string['pluginname'] = 'AI Coach';
$string['privacy:metadata'] = 'This scaffold stores activity configuration only. It has no learner sessions and its interface '
    . 'makes no AI calls. A full privacy provider is required before enabling dialogue; native AI '
    . 'logs are managed by core_ai.';
$string['progression'] = 'Question progression';
$string['progression_adaptive'] = 'Adaptive';
$string['progression_constant'] = 'Constant';
$string['progression_help'] = 'Constant keeps the initial difficulty. Progressive always starts easy. Adaptive increases '
    . 'after two correct unaided answers and decreases after an incorrect answer.';
$string['progression_progressive'] = 'Easy to difficult';
$string['scaffoldnotice'] = 'Development scaffold: settings and source inventory are available. Learner dialogue, source '
    . 'selection and assessment are not yet enabled.';
$string['sourceinventory'] = 'Course source inventory';
$string['status'] = 'Status';
$string['type'] = 'Type';
$string['unsupported'] = 'Not supported in the first milestone';
