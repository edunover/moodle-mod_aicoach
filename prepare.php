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
 * Teacher source preparation and one-question preview through native Moodle AI.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/course/lib.php');

use mod_aicoach\local\question_preview;
use mod_aicoach\local\diagnostic_exception;
use mod_aicoach\local\source_catalog;
use mod_aicoach\local\source_selection;

$id = required_param('id', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$cm = get_coursemodule_from_id('aicoach', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
require_login($course, false, $cm);
$activity = source_selection::activity($id);
if (\mod_aicoach\local\beta_access::write_deadline() <= time()) {
    redirect(new moodle_url('/mod/aicoach/view.php', ['id' => $id]));
}
$context = context_module::instance($id);
$url = new moodle_url('/mod/aicoach/prepare.php', ['id' => $id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('preparation', 'mod_aicoach'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_pagelayout('incourse');
$PAGE->requires->js(new moodle_url('/mod/aicoach/prepare.js'));

$error = null;
$result = null;
if ($action !== '' && data_submitted()) {
    require_sesskey();
    require_capability('mod/aicoach:preview', $context);
    if ($action === 'acceptpolicy') {
        \mod_aicoach\local\beta_access::require_writable();
        require_capability('moodle/ai:acceptpolicy', context_user::instance($USER->id));
        \core_ai\manager::user_policy_accepted($USER->id, $context->id);
        redirect($url);
    } else if ($action === 'generate') {
        try {
            $result = question_preview::generate(
                $id,
                required_param('fingerprint', PARAM_ALPHANUM),
                required_param('token', PARAM_ALPHANUM)
            );
        } catch (moodle_exception $exception) {
            $error = $exception;
        }
    }
}

$catalog = source_catalog::list_for_teacher($course->id);
$sectionnames = [];
foreach ($catalog as $source) {
    $sectionnames[$source['section']] ??= get_section_name($course, $source['section']);
}
$form = new \mod_aicoach\form\sources($url, ['cmid' => $id, 'catalog' => $catalog, 'sectionnames' => $sectionnames]);
if ($form->is_cancelled()) {
    redirect(new moodle_url('/mod/aicoach/view.php', ['id' => $id]));
}
if ($data = $form->get_data()) {
    try {
        source_selection::save($id, array_keys(array_filter($data->sources ?? [])), $data->objectives);
        redirect($url);
    } catch (moodle_exception $exception) {
        $error = $exception;
    }
}
$selected = source_selection::selected($id);
$form->set_data((object) ['objectives' => $activity->objectives, 'sources' => array_fill_keys($selected, 1)]);
$snapshot = null;
if ($selected && empty($activity->restorepending)) {
    try {
        $snapshot = question_preview::snapshot($id);
    } catch (moodle_exception $exception) {
        $error = $exception;
    }
}

$canpreview = has_capability('mod/aicoach:preview', $context);
$policyaccepted = \core_ai\manager::get_user_policy_status($USER->id);
$generateurl = null;
if ($snapshot && $canpreview && $policyaccepted) {
    $token = question_preview::issue_token($id, $snapshot['fingerprint']);
    $generateurl = new moodle_url($url, [
        'action' => 'generate', 'fingerprint' => $snapshot['fingerprint'], 'token' => $token,
    ]);
}

echo $OUTPUT->header();
echo html_writer::start_div('', [
    'id' => 'aicoach-preparation', 'data-state-key' => 'mod_aicoach:prepare:' . $USER->id . ':' . $id,
]);
echo $OUTPUT->heading(get_string('preparation', 'mod_aicoach'));
echo html_writer::link(new moodle_url('/mod/aicoach/view.php', ['id' => $id]), get_string('backtoactivity', 'mod_aicoach'));
if ($error !== null) {
    echo html_writer::start_div('', ['id' => 'aicoach-prepare-error', 'tabindex' => '-1']);
    echo $OUTPUT->notification(s($error->getMessage()), 'error');
    diagnostic_exception::report($error);
    echo html_writer::end_div();
}
$available = [];
foreach ($catalog as $source) {
    if (!$source['supported']) {
        continue;
    }
    if (isset($source['files']) || isset($source['entries'])) {
        foreach (array_keys($source['files'] ?? $source['entries']) as $key) {
            $available[] = source_selection::key($source['cmid'], $key);
        }
    } else {
        $available[] = $source['cmid'];
    }
}
if (array_diff($selected, $available)) {
    echo $OUTPUT->notification(get_string('missingsources', 'mod_aicoach'), 'warning');
}
if (!empty($activity->restorepending)) {
    echo $OUTPUT->notification(get_string('restoresourcesreview', 'mod_aicoach'), 'warning');
    $pending = \mod_aicoach\local\source_restore::missing($activity);
    $items = [];
    foreach ($pending as $source) {
        $items[] = s($source['name'] ?: get_string('restoreunknownsource', 'mod_aicoach'));
    }
    if ($items) {
        echo html_writer::alist($items);
    }
}
$form->display();
if ($snapshot) {
    echo html_writer::start_tag('details', [
        'id' => 'aicoach-information', 'class' => 'aicoach-panel mb-4', 'open' => 'open',
    ]);
    echo html_writer::tag('summary', get_string('extractedtext', 'mod_aicoach'), ['class' => 'h3']);
    echo html_writer::start_div('pt-3');
    echo $OUTPUT->notification(get_string('extractionnotice', 'mod_aicoach'), 'info');
    echo html_writer::tag('p', s(get_string('corpusstats', 'mod_aicoach', (object) [
        'bytes' => strlen(json_encode($snapshot['passages'], JSON_UNESCAPED_UNICODE)),
        'bytelimit' => \mod_aicoach\local\source_limits::get('maxcorpusbytes'),
        'passages' => count(\mod_aicoach\local\source_context::chunks($snapshot['passages'])),
        'passagelimit' => \mod_aicoach\local\source_limits::get('maxsourcepassages'),
    ])));
    echo html_writer::tag('p', s(get_string(
        'sourcecontextnotice',
        'mod_aicoach',
        \mod_aicoach\local\source_limits::get('questioncontextbytes')
    )));
    if (array_filter($snapshot['passages'], static fn(array $passage): bool => !empty($passage['pdftextrepaired']))) {
        echo $OUTPUT->notification(get_string('pdftextrepaired', 'mod_aicoach'), 'warning');
    }
    foreach ($snapshot['passages'] as $passage) {
        if (isset($passage['emptyslides'])) {
            $warning = get_string('officeemptyslides', 'mod_aicoach', $passage['emptyslides']);
            echo $OUTPUT->notification(s($passage['title'] . ' — ' . $warning), 'warning');
        }
    }
    echo html_writer::tag('p', s(get_string('savedobjectives', 'mod_aicoach')) . ' ' . s($snapshot['objectives']));
    echo html_writer::tag('p', s(get_string('difficulty', 'mod_aicoach')) . ' : '
        . s(get_string([1 => 'easy', 2 => 'medium', 3 => 'hard'][$snapshot['difficulty']], 'mod_aicoach')));
    foreach ($snapshot['passages'] as $passageid => $passage) {
        echo html_writer::start_tag('details', ['id' => 'aicoach-passage-' . $passageid, 'class' => 'mb-3']);
        echo html_writer::tag('summary', s($passage['title']));
        if (!empty($passage['pdftextrepaired'])) {
            echo $OUTPUT->notification(get_string('pdfpagerepaired', 'mod_aicoach'), 'warning');
        }
        echo html_writer::tag('pre', s($passage['text']), ['class' => 'aicoach-source-text']);
        $linklabel = empty($passage['externalurl']) ? get_string('opensource', 'mod_aicoach') : s($passage['url']);
        echo html_writer::link(new moodle_url($passage['url']), $linklabel);
        echo html_writer::end_tag('details');
    }
    echo html_writer::end_div();
    echo html_writer::end_tag('details');
}
if ($snapshot && $canpreview) {
    echo html_writer::start_tag('details', [
        'id' => 'aicoach-question', 'class' => 'aicoach-panel mb-4', 'open' => 'open',
    ]);
    echo html_writer::tag('summary', get_string('questionpreview', 'mod_aicoach'), ['class' => 'h3']);
    echo html_writer::start_div('pt-3');
    echo $OUTPUT->notification(get_string('generationnotice', 'mod_aicoach'), 'info');
    $selection = \mod_aicoach\local\source_context::select($snapshot['passages'], $snapshot['objectives']);
    echo html_writer::start_tag('details', ['class' => 'mb-3']);
    echo html_writer::tag('summary', get_string('previewcontext', 'mod_aicoach'));
    foreach ($selection['passages'] as $sourceid => $passage) {
        $label = $passage['title'];
        if ($sourceid === $selection['targetid']) {
            $label .= ' — ' . get_string('primarysource', 'mod_aicoach');
        }
        echo html_writer::tag('p', s($label));
        echo html_writer::tag('pre', s($passage['text']), ['class' => 'aicoach-source-text']);
    }
    echo html_writer::end_tag('details');
    if (!$policyaccepted) {
        echo $OUTPUT->heading(get_string('aiusagepolicy', 'core_ai'), 4);
        echo format_text(get_string('userpolicy', 'core_ai'), FORMAT_HTML, ['filter' => false]);
        echo $OUTPUT->single_button(
            new moodle_url($url, ['action' => 'acceptpolicy']),
            get_string('acceptai', 'core_ai'),
            'post'
        );
    } else {
        echo $OUTPUT->single_button($generateurl, get_string('generatequestion', 'mod_aicoach'), 'post');
    }
    if ($result) {
        echo $OUTPUT->heading(get_string('generatedquestion', 'mod_aicoach'), 4);
        echo $OUTPUT->notification(get_string('teacherreview', 'mod_aicoach'), 'warning');
        echo html_writer::tag('p', s($result['question']), ['class' => 'aicoach-source-text']);
        echo $OUTPUT->heading(get_string('expectedanswer', 'mod_aicoach'), 4);
        echo html_writer::tag('p', s($result['answer']), ['class' => 'aicoach-source-text']);
        echo $OUTPUT->heading(get_string('sourcequotation', 'mod_aicoach'), 4);
        echo html_writer::tag('blockquote', s($result['quote']), ['class' => 'aicoach-source-text']);
        echo html_writer::link(new moodle_url($result['url']), s($result['title']));
    }
    echo html_writer::end_div();
    echo html_writer::end_tag('details');
}
echo html_writer::end_div();
echo $OUTPUT->footer();
