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

$string['aiaccessdenied'] = 'The AI provider denied access to this generation request. Ask the administrator to check '
    . 'the account permissions and configured model.';
$string['aiauthfailed'] = 'The AI provider rejected authentication. Ask the administrator to check the API key and '
    . 'provider account settings in Moodle.';
$string['aicoach:addinstance'] = 'Add an AI Coach activity';
$string['aicoach:attempt'] = 'Use AI Coach';
$string['aicoach:preview'] = 'Generate a teacher question preview';
$string['aicoach:receivealerts'] = 'Receive AI Coach generation alerts';
$string['aicoach:view'] = 'View an AI Coach activity';
$string['aicoach:viewreports'] = 'View and export learner results';
$string['aicreditexhausted'] = 'The AI provider reports that API credit is exhausted. Ask the administrator to top up '
    . 'the provider account, then start generation again.';
$string['aidisabled'] = 'AI text generation is disabled in this context.';
$string['aiempty'] = 'The AI service returned an empty response.';
$string['aiendpointunavailable'] = 'The AI provider could not find the requested model or service address. Ask the '
    . 'administrator to check the text generation settings in Moodle.';
$string['aifailed'] = 'AI generation failed without a cause that the Coach can identify. Ask the administrator to '
    . 'check the Moodle AI usage report and, if needed, the server logs.';
$string['ainogroundedquestion'] = 'The AI returned no question grounded in the selected sources. Review the sources '
    . 'and learning objectives before trying again.';
$string['ainoprovider'] = 'No available AI provider supports text generation. Ask the administrator to check the '
    . 'provider, its configuration and whether the Generate text action is enabled.';
$string['aipaymentrequired'] = 'The AI provider requires payment before continuing. Ask the administrator to check '
    . 'billing for the provider account, then start generation again.';
$string['aipolicyrequired'] = 'Accept the Moodle AI policy before using the coach.';
$string['aiquotaexhausted'] = 'The AI provider reports that the API quota is exhausted. Ask the administrator to '
    . 'check billing and provider account limits, then start generation again.';
$string['airatelimited'] = 'Too many AI requests were sent in a short period. Wait before starting generation again. '
    . 'If the restriction persists, contact the administrator.';
$string['airequestrejected'] = 'The AI provider rejected the generation request. Ask the administrator to check the '
    . 'AI usage report and the model settings in Moodle.';
$string['aiserviceunavailable'] = 'The AI service encountered a provider-side error. Try again later. If the problem '
    . 'persists, contact the administrator.';
$string['aiusagelimit'] = 'An AI service usage limit has been reached. Moodle does not specify whether credit or '
    . 'quota is exhausted, or requests are temporarily rate limited. Ask the administrator to '
    . 'check the AI usage report and provider account.';
$string['answerpending'] = 'Your answer is saved. Its analysis did not finish. You can retry without retyping it.';
$string['attemptlimit'] = 'You have used all permitted attempts.';
$string['attemptnumber'] = 'Attempt {$a}';
$string['attempts'] = 'Attempts';
$string['attemptsummary'] = 'Attempt summary';
$string['backtoactivity'] = 'Back to the activity';
$string['backupwithoutuserdata'] = 'Configuration and sources only (no attempts or conversations)';
$string['betacheckblocked'] = 'Moodle stopped the check before receiving an HTTP response. Check the site logs and HTTP security settings.';
$string['betacheckcurl'] = 'Moodle marker check: {$a->method} — cURL error {$a->code}.';
$string['betacheckhttp'] = 'Moodle marker check: {$a->method} — HTTP {$a->code}.';
$string['betacheckunconfirmed'] = 'Moodle could not confirm the HTTP status of the marker file.';
$string['betareadonly'] = 'AI Coach beta {$a} is read-only because its testing period has ended. Only results are available.';
$string['cachedef_betamarker'] = 'EDUNOVER beta availability';
$string['chatabout'] = 'How does the coach work?';
$string['chatanswerhelp'] = 'Up to 4,000 characters.';
$string['chatanswerlabel'] = 'Your answer (required)';
$string['chatcoach'] = 'AI Coach';
$string['chatconversation'] = 'Conversation with the coach';
$string['chatcss'] = 'Chat CSS';
$string['chatcss_desc'] = 'Selecting a palette fills this read-only field. Custom makes it editable while retaining '
    . 'the CSS of the last selection. Save to apply changes. Prefix selectors with '
    . '#aicoach-chat-root and check the contrast of your colours.';
$string['chatinvalidanalysis'] = 'The coach returned an unusable analysis. It has not been accepted.';
$string['chatinvalidanalysisquote'] = 'The coach could not verify the passage used to analyse your answer against the '
    . 'sources. This analysis has not been accepted.';
$string['chatinvalidquestion'] = 'The coach could not prepare a usable question. You can try again.';
$string['chatinvalidquestionquote'] = 'The coach could not verify the passage used to prepare the question against '
    . 'the sources. The question has not been accepted. You can try again.';
$string['chatlearner'] = 'You';
$string['chatnetworkerror'] = 'The connection was interrupted. Your text remains in the field. You can try again; if '
    . 'the answer was already saved, the conversation will refresh without another analysis.';
$string['chatnextfailed'] = 'The next question could not be opened. The question counter is unchanged. {$a}';
$string['chatnogroundedquestion'] = 'The available sources did not allow the coach to prepare a grounded question.';
$string['chatonestep'] = 'One question at a time, at your pace.';
$string['chatplaceholder'] = 'Write your answer…';
$string['chatpreparing'] = 'The coach is preparing the next question…';
$string['chatrefresh'] = 'Refresh the conversation without another AI request';
$string['chatresponseerror'] = 'The server replied, but the conversation could not be updated. Your text remains in '
    . 'the field. Copy it before refreshing the page.';
$string['chatsaving'] = 'Saving…';
$string['chatsend'] = 'Send';
$string['chatservererror'] = 'The server could not process the request. Your text remains in the field. Try again or '
    . 'copy it before refreshing the conversation.';
$string['chatsessionerror'] = 'Your Moodle session expired or access changed. Copy your answer, then refresh the page '
    . 'to sign in again.';
$string['chatshortcuts'] = 'Enter to send · Shift+Enter for a new line.';
$string['chatstyle'] = 'Chat style';
$string['chatstyle_blue'] = 'Blue';
$string['chatstyle_burgundy'] = 'Burgundy';
$string['chatstyle_custom'] = 'Custom';
$string['chatstyle_desc'] = 'Choose a colour palette for all site conversations, or Custom to edit its CSS.';
$string['chatstyle_green'] = 'Green';
$string['chatstyle_purple'] = 'Purple';
$string['chatthinking'] = 'The coach is analysing your answer…';
$string['chatvalidationadminhelp'] = 'Open the call details in Moodle’s AI usage report: compare the generated '
    . 'content with the source text sent in the prompt. Developer debugging also '
    . 'provides the rejection reason on screen or in the logs, depending on the Moodle '
    . 'configuration.';
$string['chatvalidationlearnerhelp'] = 'If the problem happens again, tell your teacher.';
$string['coachname'] = 'Coach name';
$string['coachname_help'] = 'Name displayed in the chat header and coach messages, independently of the activity '
    . 'name. Leave empty to use the default name for the interface language.';
$string['coachnotready'] = 'Your teacher must prepare sources and objectives before coaching can begin.';
$string['completionattempt'] = 'Complete at least one attempt';
$string['completionattempt_help'] = 'The attempt must reach the end of all planned questions. Correct answers are not required. Stopping early, expiry or a technical interruption does not meet this condition. An earlier completed attempt also counts. Completion is retained after dialogue history is purged.';
$string['corpusbytesexceeded'] = 'The prepared content reaches {$a->used} bytes; the limit is {$a->limit} bytes. Select fewer '
    . 'sources or ask the administrator to adjust the maximum prepared source size.';
$string['corpuspassagesexceeded'] = 'Preparation reaches {$a->used} passages; the limit is {$a->limit}. Select fewer sources or '
    . 'ask the administrator to adjust the maximum prepared passages.';
$string['corpusstats'] = 'Prepared sources: {$a->bytes} / {$a->bytelimit} bytes; {$a->passages} / {$a->passagelimit} '
    . 'passages after splitting.';
$string['defaultlanguagelevel'] = 'Default language profile';
$string['defaultlanguagelevel_desc'] = 'Profile proposed when creating an activity. Teachers can change it. Changing '
    . 'this default does not affect existing activities. The initial choice is '
    . 'Adult.';
$string['difficulty'] = 'Initial difficulty';
$string['difficulty_help'] = 'Easy: recall or explain. Medium: apply. Difficult: justify or transfer. This setting determines the starting level in constant and adaptive modes. Easy to difficult always starts at the easy level, regardless of this setting.';
$string['easy'] = 'Easy';
$string['emptysource'] = 'A selected source has no extractable text. Check for empty content, hidden chapters or '
    . 'media-only content.';
$string['expectedanswer'] = 'Expected answer elements';
$string['expiredpreview'] = 'This generation request has expired or has already been used. Reload the preparation '
    . 'page and review the text again.';
$string['explanation'] = 'Understanding the answer';
$string['extractedtext'] = 'Preview the information source';
$string['extractionnotice'] = 'Review the text below before generation. Hidden Book chapters and their subchapters '
    . 'are excluded. Only the PDF text layer is extracted: scanned pages, images, diagrams '
    . 'and media are not read. External files are not downloaded and dynamic filters are not '
    . 'executed. This preview uses your own access rights.';
$string['finishattempt'] = 'Finish this attempt now';
$string['foldernopdfs'] = 'No local PDFs available for selection in this folder.';
$string['folderpdfunavailable'] = 'A selected folder PDF is unavailable. Check the file selection in the preparation screen.';
$string['generatedquestion'] = 'Generated question';
$string['generatequestion'] = 'Generate one question from the reviewed text';
$string['generationnotice'] = 'Generation sends the saved objectives and the selected excerpts below to the AI provider '
    . 'configured in Moodle. Other passages remain available for subsequent questions.';
$string['generationunavailable'] = 'The session cannot start at the moment. No attempt has been deducted from your '
    . 'allowance.';
$string['glossarynoentries'] = 'No approved entries are available in this glossary.';
$string['glossaryunavailable'] = 'A selected glossary entry is unavailable. Check that it still exists and is approved.';
$string['h5pblock'] = 'Block {$a}';
$string['h5ppage'] = 'Page {$a}';
$string['hard'] = 'Hard';
$string['history_full'] = 'Full dialogue and report in the activity';
$string['history_none'] = 'No dialogue or report in the activity';
$string['history_summary'] = 'Report only in the activity';
$string['historymode'] = 'Activity dialogue retention';
$string['historymode_help'] = 'During an attempt, working data is temporarily stored for resumption. On completion: '
    . 'none removes dialogue and the database summary; summary retains only the summary; full '
    . 'retains all exchanges. With none, a summary remains available for 15 minutes in the '
    . 'current session. Attempt counters remain. This setting does not disable Moodle or '
    . 'provider AI logs.';
$string['incidentbody'] = 'Activity: {$a->activity}. Time: {$a->time}. Stage: {$a->stage}. Rejected generations: '
    . '{$a->count}. Last rejection reason: {$a->reason}. Outcome: {$a->outcome}. The rejected '
    . 'content was not shown to the learner. Check the sources and provider settings if these '
    . 'incidents recur. A site administrator can inspect the corresponding calls in Moodle’s AI '
    . 'usage report.';
$string['incidentdeliveryfailed'] = 'The AI incident notification could not be delivered.';
$string['incidentoutcome_exhausted'] = 'The limit of three automatic generation attempts was reached.';
$string['incidentoutcome_recovered'] = 'A valid replacement generation allowed the conversation to continue '
    . 'automatically.';
$string['incidentoutcome_stopped'] = 'Recovery was stopped by another error or an access or configuration change.';
$string['incidentstage_analysis'] = 'Answer analysis';
$string['incidentstage_question'] = 'Question preparation';
$string['incidentsubject'] = 'AI Coach: rejected generation — {$a}';
$string['invalidactor'] = 'The AI request must belong to the authenticated user.';
$string['invalidaiquestioncontext'] = 'The question does not identify what it is asking about. Generate a new question.';
$string['invalidaiquote'] = 'The AI quotation does not match the cited source, even after normalising whitespace. It '
    . 'may have been translated or paraphrased. No question was accepted. Check the response '
    . 'details in the Moodle AI usage report.';
$string['invalidaiquoteshort'] = 'The AI returned a quotation too short to verify. No question was accepted. The '
    . 'quotation must contain at least five characters.';
$string['invalidairesponse'] = 'The AI response does not match the expected question format. No question was '
    . 'accepted. Ask the administrator to check the Moodle AI usage report and developer '
    . 'diagnostics.';
$string['invalidaisource'] = 'The AI returned a reference that does not match any selected source. No question was '
    . 'accepted. The response details can be checked in the Moodle AI usage report.';
$string['invalidcoachname'] = 'The coach name must contain at most 100 characters.';
$string['invaliddifficulty'] = 'Choose a difficulty from 1 to 3.';
$string['invalidhistorymode'] = 'Choose a valid activity retention mode.';
$string['invalidlanguagelevel'] = 'Choose one of the four language profiles.';
$string['invalidlearneranswer'] = 'Enter an answer containing 1 to 4,000 characters.';
$string['invalidmaxattempts'] = 'Enter an integer between 0 and 100.';
$string['invalidmaxfollowups'] = 'Choose a whole number of follow-up questions from 0 to 10.';
$string['invalidmaxquestions'] = 'Enter an integer between 1 and 50.';
$string['invalidobjectives'] = 'Enter the learning objectives, using a shorter text if necessary (maximum 4000 '
    . 'bytes).';
$string['invalidprogression'] = 'Choose a valid progression mode.';
$string['invalidprompt'] = 'The prompt must contain between 1 and 60000 bytes.';
$string['invalidretentiondays'] = 'Enter a duration from 1 to 3,650 days.';
$string['invalidteachingmarkers'] = 'Enable or disable the teaching indicators.';
$string['languagelevel'] = 'Coach language profile';
$string['languagelevel_1'] = '1 — Ages 6–10';
$string['languagelevel_2'] = '2 — Ages 10–15';
$string['languagelevel_3'] = '3 — Ages 15–18';
$string['languagelevel_4'] = '4 — Ages 18–23';
$string['languagelevel_5'] = '5 — Adult: everyday language';
$string['languagelevel_6'] = '6 — Adult: academic language';
$string['languagelevel_help'] = 'Adapts the wording of questions, follow-ups, hints and explanations without changing '
    . 'objectives or difficulty. Very accessible draws on Easy-to-Read principles but does '
    . 'not constitute validated Easy-to-Read content. Child favours concrete wording; Adult '
    . 'everyday language; Academic disciplinary precision. The selection does not infer '
    . 'age, qualifications or disability. Changes apply to subsequent messages without '
    . 'rewriting earlier exchanges.';
$string['languageprofile_academic'] = 'Academic';
$string['languageprofile_accessible'] = 'Very accessible — inspired by Easy-to-Read';
$string['languageprofile_adult'] = 'Adult';
$string['languageprofile_child'] = 'Child';
$string['learnercoach'] = 'Open the coach';
$string['maxattempts'] = 'Maximum attempts';
$string['maxattempts_help'] = '0 means unlimited; otherwise, from 1 to 100. A started attempt counts even when '
    . 'stopped voluntarily. An error before the first question or an interruption after '
    . 'automatic generation attempts are exhausted does not consume an attempt.';
$string['maxcorpusbytes'] = 'Maximum prepared source size';
$string['maxcorpusbytes_desc'] = 'Full corpus limit in UTF-8 bytes, including text and metadata. Sources remain complete; only '
    . 'excerpts are sent for each question. Reducing this limit may block an existing selection.';
$string['maxfollowups'] = 'Maximum follow-ups per question';
$string['maxfollowups_help'] = 'From 0 to 10 follow-ups after each initial question. The default is 3. A follow-up '
    . 'deepens, rephrases or offers a hint. With 0, the coach analyses the answer then '
    . 'closes the question. A larger limit allows longer guidance and may increase AI '
    . 'requests. Changing this setting prevents ongoing attempts from continuing.'
    . ' Clarifying the context or giving an example of the situation does not use a follow-up or assess understanding. Help with the concept being assessed still counts as a follow-up.';
$string['maxquestions'] = 'Questions per session';
$string['maxquestions_help'] = 'Number of initial questions. Each may have follow-ups, up to the configured limit '
    . 'above. The tutor asks only one question at a time and waits for an answer before '
    . 'deciding what comes next.';
$string['maxsourcepassages'] = 'Maximum prepared passages';
$string['maxsourcepassages_desc'] = 'Maximum number of excerpts obtained from all selected course resources.';
$string['medium'] = 'Medium';
$string['messageprovider:generationincident'] = 'AI Coach generation incidents';
$string['missingsources'] = 'Some saved sources are no longer available. Saving a new selection removes their '
    . 'references.';
$string['modulename'] = 'AI Coach';
$string['modulename_help'] = 'Formative coaching activity. Teachers select course resources, check the extracted text and set learning '
    . 'objectives. The coach asks the learner one Socratic question at a time.';
$string['modulenameplural'] = 'AI Coaches';
$string['newattempt'] = 'New attempt';
$string['newattempthelp'] = 'This closes your current attempt and uses a new attempt. If the first question cannot be '
    . 'generated, your current attempt is kept.';
$string['nextquestion'] = 'Go to the next question';
$string['nodatasources'] = 'No text fields are available in the entries you can read.';
$string['noforumsources'] = 'No accessible public posts are available.';
$string['noh5pactivitysources'] = 'No supported teaching text is available in this H5P activity.';
$string['noimscpsources'] = 'This IMS package contains no readable local pages.';
$string['nolessonsources'] = 'No accessible content pages in this lesson.';
$string['nosavedsummary'] = 'No summary is retained for this attempt, according to the retention mode or elapsed '
    . 'time.';
$string['noscormsources'] = 'No readable local teaching unit in this SCORM package.';
$string['nourlsources'] = 'Choose a static public HTTP or HTTPS URL.';
$string['nowikisources'] = 'No accessible wiki pages.';
$string['objectives'] = 'Learning objectives';
$string['officeemptyslides'] = 'Slides without readable text were skipped: {$a}.';
$string['officenotext'] = 'This file contains no readable text. Add text to the document or to a visible slide.';
$string['officeslide'] = 'slide {$a}';
$string['officetoolarge'] = 'This Office file exceeds a reading limit (20 MiB per file, 4 MiB per XML part, 16 MiB of XML '
    . 'in total or 10,000 archive entries).';
$string['officeunreadable'] = 'This Word or PowerPoint file could not be read. Save an unencrypted copy as DOCX or PPTX and '
    . 'upload it again.';
$string['opensource'] = 'Open the source';
$string['outcome_assisted'] = 'Understanding demonstrated with coaching support.';
$string['outcome_independent'] = 'Understanding demonstrated without a follow-up.';
$string['outcome_notassessed'] = 'Understanding not assessed.';
$string['outcome_review'] = 'Concept to review.';
$string['packagebudget'] = 'This package exceeds the inspection limit for pages and text tracks.';
$string['packagecaptions'] = 'Captions — {$a}';
$string['packagenocaptions'] = 'No usable caption track for this media.';
$string['packagescormrestricted'] = 'The SCORM access conditions prevent use of this package as a source.';
$string['packagescormtype'] = 'Only local SCORM 1.2 packages are supported.';
$string['packageunitunavailable'] = 'No readable teaching text in this unit.';
$string['pdfencrypted'] = 'This PDF is protected or encrypted. Upload an unencrypted copy that you are authorised to '
    . 'use.';
$string['pdfnotext'] = 'No usable text was found in this PDF. If the document is scanned, apply optical character '
    . 'recognition (OCR), then replace the course file.';
$string['pdfpage'] = 'page {$a}';
$string['pdfpagerepaired'] = 'This page contains a few unrecognised characters, marked as �; control characters were '
    . 'replaced with spaces. Review the text before generating a question.';
$string['pdftextrepaired'] = 'A few PDF characters could not be decoded. The affected pages are flagged below. '
    . 'Unreadable characters are marked as � and control characters replaced with spaces. '
    . 'Review these pages before generation; if the loss changes the meaning, use another '
    . 'version of the document.';
$string['pdftoolarge'] = 'This PDF exceeds a reading limit: 5 MiB, 100 pages or excessive internal complexity. Split '
    . 'or simplify the document and try again. No partial text has been accepted.';
$string['pdfunavailable'] = 'Choose a local PDF, DOCX or PPTX as the main file of this resource. External file aliases are '
    . 'not supported.';
$string['pdfunreadable'] = 'The text could not be extracted from this PDF. It may be damaged or use an unsupported '
    . 'encoding. Try exporting it again as a PDF with a text layer.';
$string['pluginadministration'] = 'AI Coach administration';
$string['pluginname'] = 'AI Coach';
$string['preparation'] = 'Prepare sources and preview a question';
$string['preparationbusy'] = 'Another preparation change is being saved. Please try again.';
$string['previewcontext'] = 'Excerpts selected for this preview';
$string['previousexchanges'] = 'Previous exchanges for this question';
$string['primarysource'] = 'Primary source for the question';
$string['privacy:metadata:attempts'] = 'Attempts, counters, resumption settings and optional summaries.';
$string['privacy:metadata:attempts:state'] = 'Owner, configuration, state, timestamp, resumption control or summary '
    . 'of an attempt. Counters remain after content purging.';
$string['privacy:metadata:core_ai'] = 'Previews and conversations send the current user and context, objectives, '
    . 'selected text and learner answers to the native AI subsystem. It stores policy '
    . 'acceptance and its own logs and manages their export and deletion. The '
    . 'configured provider has independent retention settings.';
$string['privacy:metadata:core_ai:contextid'] = 'The activity context ID.';
$string['privacy:metadata:core_ai:generatedcontent'] = 'The response generated by the configured AI provider.';
$string['privacy:metadata:core_ai:prompt'] = 'The instruction, objectives, sources and, during a session, the '
    . 'learner’s answers.';
$string['privacy:metadata:core_ai:userid'] = 'The identifier of the user requesting generation.';
$string['privacy:metadata:core_message'] = 'Incident notifications are handled by Moodle messaging. They contain the '
    . 'activity, stage, rejection count and reason, without learner identity, '
    . 'answers, quotations or source text.';
$string['privacy:metadata:core_message:fullmessage'] = 'Warning for teaching staff and administrators.';
$string['privacy:metadata:core_message:userto'] = 'Authorised notification recipient.';
$string['privacy:metadata:turns'] = 'Questions and working exchanges, retained according to the chosen mode and '
    . 'duration.';
$string['privacy:metadata:turns:content'] = 'Attempt reference, question, internal expected answer, learner answer, '
    . 'coaching feedback, assessment, assistance or processing state.';
$string['progression'] = 'Question progression';
$string['progression_adaptive'] = 'Adaptive';
$string['progression_constant'] = 'Constant';
$string['progression_help'] = 'Constant: all initial questions keep the selected difficulty. Easy to difficult: difficulty increases with the position in the series, reaching difficult for the last question; a one-question series stays easy. Adaptive: two consecutive questions answered correctly without follow-ups at the same level raise difficulty by one level; an unresolved question after follow-ups lowers it by one. Success with help keeps the level. An unassessed question keeps the level and resets the success streak. Difficulty changes only between initial questions, never during their follow-ups.';
$string['progression_progressive'] = 'Easy to difficult';
$string['purgehistory'] = 'Purge expired coaching dialogue and summaries';
$string['questioncontextbytes'] = 'Source size sent per question';
$string['questioncontextbytes_desc'] = 'Limit in UTF-8 bytes for excerpts and titles sent to generate a question. Instructions use '
    . 'an additional budget. This is not the model token limit.';
$string['questionposition'] = 'Question {$a->current} of {$a->total}';
$string['questionpreview'] = 'Question preview';
$string['repeatedquestion'] = 'The AI repeated a previous question. Retry to request a new question.';
$string['reportcol_attemptno'] = 'Attempt';
$string['reportcol_dialogue'] = 'Retained dialogue';
$string['reportcol_difficulty'] = 'Initial difficulty';
$string['reportcol_explanation'] = 'Explanation';
$string['reportcol_finished'] = 'Finished';
$string['reportcol_historymode'] = 'Retention';
$string['reportcol_languagelevels'] = 'Coach language profile';
$string['reportcol_outcome'] = 'Outcome';
$string['reportcol_participant'] = 'Learner';
$string['reportcol_position'] = 'Question number';
$string['reportcol_progress'] = 'Completed / planned questions';
$string['reportcol_progression'] = 'Question progression';
$string['reportcol_question'] = 'Question';
$string['reportcol_questiondifficulty'] = 'Question difficulty';
$string['reportcol_reflection'] = 'Coach feedback';
$string['reportcol_started'] = 'Started';
$string['reportcol_status'] = 'Status';
$string['reportcol_userid'] = 'User ID';
$string['reportdetails'] = 'View results';
$string['reportempty'] = 'No accessible attempts in this activity.';
$string['reportexport'] = 'Export as CSV';
$string['reportnocontent'] = 'The content of this attempt was not retained or its retention period has elapsed. Only '
    . 'general information remains available.';
$string['reportnotice'] = 'Formative results for authorised attempts. Settings are those recorded during the attempt. '
    . 'Multiple profiles or former levels may appear if wording settings changed during the '
    . 'dialogue. Historical levels keep their original labels; unrecorded values remain unknown.';
$string['reportoverview'] = 'Back to results';
$string['reportunknown'] = 'Not recorded';
$string['restorenotready'] = 'This coach is being prepared. Your teacher must check its sources before you can use it.';
$string['restoresourcesreview'] = 'Some sources could not be linked after restoration. Check the selection below, select replacement sources if needed, then save it to reopen the coach. Missing sources are listed below.';
$string['restoreunknownsource'] = 'Unavailable source (name unknown)';
$string['results'] = 'Results';
$string['resultsviewnotice'] = 'You are viewing results in read-only mode.';
$string['resumeattempt'] = 'Resume my attempt';
$string['retentiondays'] = 'Session data retention (days)';
$string['retentiondays_help'] = 'Working data enables attempt resumption and expires after this many days without an '
    . 'exchange. After completion, the selected mode retains no dialogue, only the summary, '
    . 'or the full dialogue for this duration. Attempt counters remain to enforce limits. '
    . 'Native AI logs follow their own retention rules.';
$string['retrycoaching'] = 'Retry analysis of my answer';
$string['savedobjectives'] = 'Saved objectives:';
$string['savesources'] = 'Save and preview the information source';
$string['scaffoldnotice'] = 'Prepare sources and objectives, then open the Socratic dialogue. Progression can be constant, easy to difficult or adaptive.';
$string['selectionhelp'] = 'Select up to 20 sources. Selected fields from the same Database count together as one source. '
    . 'Each other selected item counts individually. File resources support PDF, '
    . 'DOCX and PPTX. PDFs are limited to 5 MiB and 100 pages. Scanned PDFs require OCR.';
$string['selectsources'] = 'Select at least one available course source.';
$string['sendanswer'] = 'Send my answer';
$string['sessionbusy'] = 'An operation is already running for your coach. Wait, then reload the page.';
$string['sessionchanged'] = 'Sources, access or settings have changed. Finish this attempt, then start again using '
    . 'the updated preparation.';
$string['sessioninterrupted'] = 'The session ends here for now. The summary covers only the questions addressed. This '
    . 'interruption does not reduce your allowed number of attempts.';
$string['socraticnotice'] = 'The coach helps you build your answer: one question at a time, then an analysis of your '
    . 'reasoning. It chooses to deepen, rephrase, offer a hint or move on based on your answer. '
    . 'Maximum follow-ups per initial question: {$a}.'
    . ' You can ask for clarification or an example of the context without using a follow-up.';
$string['sourcebytesoption'] = '{$a} bytes';
$string['sourcecontextnotice'] = 'Sources remain complete. For each question, the coach selects a primary excerpt and context, '
    . 'up to {$a} bytes. It prioritises less-used documents and excerpts while considering the '
    . 'objectives. A short attempt does not necessarily cover every concept.';
$string['sourcecontexttoolarge'] = 'An excerpt does not fit the permitted question context. Ask the administrator to check the '
    . 'source settings.';
$string['sourceexcerpt'] = 'Excerpt {$a}';
$string['sourcehtmltoolarge'] = 'This source exceeds the reading limit of {$a} bytes of HTML. Split its text across several course resources.';
$string['sourceinventory'] = 'Course source inventory';
$string['sourcequotation'] = 'Verified source quotation';
$string['sourcerecord'] = 'Entry {$a}';
$string['sourcestealth'] = 'Available but not shown on the course page';
$string['sourcetoolarge'] = 'The content exceeds a source preparation limit. Select fewer sources or check the plugin '
    . 'settings.';
$string['sourceunavailable'] = 'A selected source is unsupported, inaccessible or no longer belongs to this course. '
    . 'Review the selection.';
$string['stalesession'] = 'This action has already been processed or the session changed. Reload the page to resume '
    . 'the current step.';
$string['stalesources'] = 'The sources or settings have changed since your review. Review the refreshed text before '
    . 'generating a question.';
$string['startattempt'] = 'Start an attempt';
$string['status'] = 'Status';
$string['status_abandoned'] = 'stopped';
$string['status_active'] = 'in progress';
$string['status_completed'] = 'completed';
$string['status_expired'] = 'expired';
$string['status_interrupted'] = 'Interrupted';
$string['summarynotice'] = 'This formative summary covers only the questions addressed. Success with help remains '
    . 'distinct from success without follow-ups. It is not a certification.';
$string['teacherreview'] = 'Teacher preview: review the question and expected answer. A matching quotation confirms '
    . 'its source, not its educational accuracy. No learner assessment has taken place.';
$string['teachingapplied'] = 'Next question: {$a->change} ({$a->current}/3 → {$a->next}/3) · Progression: {$a->mode}';
$string['teachingchangedown'] = 'lower level';
$string['teachingchangesame'] = 'same level';
$string['teachingchangeup'] = 'higher level';
$string['teachingend'] = 'Attempt ended: no next question.';
$string['teachingmarkers'] = 'Show teaching indicators';
$string['teachingmarkers_help'] = 'Shows the difficulty and language profile used for each question, followed by the planned or '
    . 'applied level for the next question. Only teachers and administrators with permission to view '
    . 'reports can see these indicators. The setting applies on the next display and does not change '
    . 'the dialogue or its assessment.';
$string['teachingplanned'] = 'Next question planned: {$a->change} ({$a->current}/3 → {$a->next}/3) · Progression: {$a->mode}';
$string['teachingquestion'] = 'Difficulty: {$a->difficulty} · Language: {$a->language}';
$string['toomanysources'] = 'Select no more than 20 sources.';
$string['type'] = 'Type';
$string['unsupported'] = 'This content is not supported';
$string['urlauthrequired'] = 'This page restricts access or requires sign-in.';
$string['urltoolarge'] = 'The URL download exceeds 5 MiB.';
$string['urlunavailable'] = 'AI Coach could not read a public HTML, PDF, DOCX or PPTX document at this URL.';
$string['workingretention'] = 'Exchanges needed to resume are stored temporarily, for up to {$a} days without an '
    . 'exchange. After completion, the activity retention setting applies. Provider requests '
    . 'and logs follow Moodle’s AI policy.';
$string['youranswer'] = 'Your answer';
