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

$string['aiaccessdenied'] = 'The AI provider denied access to this generation request. Ask the administrator to check the '
    . 'account permissions and configured model.';
$string['aiauthfailed'] = 'The AI provider rejected authentication. Ask the administrator to check the API key and '
    . 'provider account settings in Moodle.';
$string['aicoach:addinstance'] = 'Add an AI Coach activity';
$string['aicoach:attempt'] = 'Use AI Coach';
$string['aicoach:preview'] = 'Generate a teacher question preview';
$string['aicoach:view'] = 'View an AI Coach activity';
$string['aicreditexhausted'] = 'The AI provider reports that API credit is exhausted. Ask the administrator to top up the '
    . 'provider account, then start generation again.';
$string['aidisabled'] = 'AI text generation is disabled in this context.';
$string['aiempty'] = 'The AI service returned an empty response.';
$string['aiendpointunavailable'] = 'The AI provider could not find the requested model or service address. Ask the administrator '
    . 'to check the text generation settings in Moodle.';
$string['aifailed'] = 'AI generation failed without a cause that the Coach can identify. Ask the administrator to '
    . 'check the Moodle AI usage report and, if needed, the server logs.';
$string['ainogroundedquestion'] = 'The AI returned no question grounded in the selected sources. Review the sources and '
    . 'learning objectives before trying again.';
$string['ainoprovider'] = 'No available AI provider supports text generation. Ask the administrator to check the '
    . 'provider, its configuration and whether the Generate text action is enabled.';
$string['aipaymentrequired'] = 'The AI provider requires payment before continuing. Ask the administrator to check billing '
    . 'for the provider account, then start generation again.';
$string['aipolicyrequired'] = 'Accept the Moodle AI policy before using the coach.';
$string['aiquotaexhausted'] = 'The AI provider reports that the API quota is exhausted. Ask the administrator to check '
    . 'billing and provider account limits, then start generation again.';
$string['airatelimited'] = 'Too many AI requests were sent in a short period. Wait before starting generation again. If '
    . 'the restriction persists, contact the administrator.';
$string['airequestrejected'] = 'The AI provider rejected the generation request. Ask the administrator to check the AI usage '
    . 'report and the model settings in Moodle.';
$string['aiserviceunavailable'] = 'The AI service encountered a provider-side error. Try again later. If the problem persists, '
    . 'contact the administrator.';
$string['aiusagelimit'] = 'An AI service usage limit has been reached. Moodle does not specify whether credit or quota '
    . 'is exhausted, or requests are temporarily rate limited. Ask the administrator to check the '
    . 'AI usage report and provider account.';
$string['backtoactivity'] = 'Back to the activity';
$string['difficulty'] = 'Initial difficulty';
$string['easy'] = 'Easy';
$string['emptysource'] = 'A selected source has no extractable text. Check for empty content, hidden '
    . 'chapters or media-only content.';
$string['expectedanswer'] = 'Expected answer elements';
$string['expiredpreview'] = 'This generation request has expired or has already been used. Reload the '
    . 'preparation page and review the text again.';
$string['extractedtext'] = 'Preview the information source';
$string['extractionnotice'] = 'Review the text below before generation. Hidden Book chapters and their subchapters are '
    . 'excluded. Only the PDF text layer is extracted: scanned pages, images, diagrams and media are '
    . 'not read. External files are not downloaded and dynamic filters are not executed. This preview '
    . 'uses your own access rights.';
$string['generatedquestion'] = 'Generated question';
$string['generatequestion'] = 'Generate one question from the reviewed text';
$string['generationnotice'] = 'Generation sends the saved objectives and the text shown above to the AI '
    . 'provider configured in Moodle. Save any form changes first. Each click requests '
    . 'one generation and may use provider credit. Moodle AI logs and provider '
    . 'retention still apply. The activity does not save the generated question.';
$string['hard'] = 'Hard';
$string['history_full'] = 'Full dialogue and report in the activity';
$string['history_none'] = 'No dialogue or report in the activity';
$string['history_summary'] = 'Report only in the activity';
$string['historymode'] = 'Activity dialogue retention';
$string['historymode_help'] = 'Planned session setting. This does not disable native Moodle AI logs or provider retention. '
    . 'This scaffold has no learner sessions. Attempt counters will be retained separately.';
$string['invalidactor'] = 'The AI request must belong to the authenticated user.';
$string['invalidaiquote'] = 'The AI quotation does not match the cited source, even after normalising whitespace. It '
    . 'may have been translated or paraphrased. No question was accepted. Check the response '
    . 'details in the Moodle AI usage report.';
$string['invalidaiquoteshort'] = 'The AI returned a quotation too short to verify. No question was accepted. The quotation '
    . 'must contain at least five characters.';
$string['invalidairesponse'] = 'The AI response does not match the expected question format. No question was '
    . 'accepted. Ask the administrator to check the Moodle AI usage report and developer diagnostics.';
$string['invalidaisource'] = 'The AI returned a reference that does not match any selected source. No question was '
    . 'accepted. The response details can be checked in the Moodle AI usage report.';
$string['invaliddifficulty'] = 'Choose a difficulty from 1 to 3.';
$string['invalidhistorymode'] = 'Choose a valid activity retention mode.';
$string['invalidmaxattempts'] = 'Enter an integer between 0 and 100.';
$string['invalidmaxquestions'] = 'Enter an integer between 1 and 50.';
$string['invalidobjectives'] = 'Enter the learning objectives, using a shorter text if necessary (maximum 4000 '
    . 'bytes).';
$string['invalidprogression'] = 'Choose a valid progression mode.';
$string['invalidprompt'] = 'The prompt must contain between 1 and 60000 bytes.';
$string['maxattempts'] = 'Maximum attempts';
$string['maxattempts_help'] = '0 means unlimited; otherwise 1 to 100. This setting will apply when learner sessions are '
    . 'implemented.';
$string['maxquestions'] = 'Questions per session';
$string['medium'] = 'Medium';
$string['missingsources'] = 'Some saved sources are no longer available. Saving a new selection removes their '
    . 'references.';
$string['modulename'] = 'AI Coach';
$string['modulename_help'] = 'Formative coaching activity under development. Teachers can select Pages, Books and PDF File '
    . 'resources, inspect their text and generate a question preview. Learner sessions are not '
    . 'available yet.';
$string['modulenameplural'] = 'AI Coaches';
$string['objectives'] = 'Learning objectives';
$string['opensource'] = 'Open the source';
$string['pdfencrypted'] = 'This PDF is protected or encrypted. Upload an unencrypted copy that you are authorised to use.';
$string['pdfnotext'] = 'No usable text was found in this PDF. If the document is scanned, apply optical character '
    . 'recognition (OCR), then replace the course file.';
$string['pdfpage'] = 'page {$a}';
$string['pdfpagerepaired'] = 'This page contains a few unrecognised characters, marked as �; control characters were replaced '
    . 'with spaces. Review the text before generating a question.';
$string['pdftextrepaired'] = 'A few PDF characters could not be decoded. The affected pages are flagged below. Unreadable '
    . 'characters are marked as � and control characters replaced with spaces. Review these pages '
    . 'before generation; if the loss changes the meaning, use another version of the document.';
$string['pdftoolarge'] = 'This PDF exceeds a reading limit: 5 MiB, 100 pages or excessive internal complexity. Split or '
    . 'simplify the document and try again. No partial text has been accepted.';
$string['pdfunavailable'] = 'The main file of this resource must be a PDF stored locally in Moodle. External file links and '
    . 'aliases are not supported.';
$string['pdfunreadable'] = 'The text could not be extracted from this PDF. It may be damaged or use an unsupported encoding. '
    . 'Try exporting it again as a PDF with a text layer.';
$string['pluginadministration'] = 'AI Coach administration';
$string['pluginname'] = 'AI Coach';
$string['preparation'] = 'Prepare sources and preview a question';
$string['preparationbusy'] = 'Another preparation change is being saved. Please try again.';
$string['privacy:metadata:core_ai'] = 'Teacher previews pass the current user and context, objectives and selected '
    . 'course text to the native AI subsystem. It stores policy acceptance and '
    . 'request/response logs and handles their export and deletion. The configured '
    . 'provider may retain data. No generated question is stored by this activity.';
$string['privacy:metadata:core_ai:contextid'] = 'The activity context ID.';
$string['privacy:metadata:core_ai:generatedcontent'] = 'The response generated by the configured AI provider.';
$string['privacy:metadata:core_ai:prompt'] = 'The prompt, objectives and selected course text.';
$string['privacy:metadata:core_ai:userid'] = 'The ID of the teacher requesting generation.';
$string['progression'] = 'Question progression';
$string['progression_adaptive'] = 'Adaptive';
$string['progression_constant'] = 'Constant';
$string['progression_help'] = 'Constant keeps the initial difficulty. Progressive always starts easy. Adaptive increases '
    . 'after two correct unaided answers and decreases after an incorrect answer.';
$string['progression_progressive'] = 'Easy to difficult';
$string['questionpreview'] = 'Question preview';
$string['savedobjectives'] = 'Saved objectives:';
$string['savesources'] = 'Save and preview the information source';
$string['scaffoldnotice'] = 'Teacher preparation is available: select Pages, Books and PDF File resources, review their text '
    . 'and preview an AI question. Learner dialogue and assessment are not enabled yet.';
$string['selectionhelp'] = 'Select up to 20 Pages, Books or File resources whose main file is a locally stored PDF. Other '
    . 'content is listed for information. Each PDF is limited to 5 MiB and 100 pages. Scanned PDFs '
    . 'require prior optical character recognition (OCR).';
$string['selectsources'] = 'Select at least one Page, Book or PDF File resource.';
$string['sourceinventory'] = 'Course source inventory';
$string['sourcequotation'] = 'Verified source quotation';
$string['sourcetoolarge'] = 'The selection exceeds the preview limit of 40000 bytes or 100 passages. Select '
    . 'fewer sources or reduce their text. No content was truncated.';
$string['sourceunavailable'] = 'A selected source is unsupported, inaccessible or no longer belongs to this '
    . 'course. Review the selection.';
$string['stalesources'] = 'The sources or settings have changed since your review. Review the refreshed '
    . 'text before generating a question.';
$string['status'] = 'Status';
$string['teacherreview'] = 'Teacher preview: review the question and expected answer. A matching quotation '
    . 'confirms its source, not its educational accuracy. No learner assessment has '
    . 'taken place.';
$string['toomanysources'] = 'Select no more than 20 sources.';
$string['type'] = 'Type';
$string['unsupported'] = 'This content is not supported';
