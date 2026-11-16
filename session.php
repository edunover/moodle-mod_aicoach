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
 * One-question-at-a-time learner coaching with native policy acceptance.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_aicoach\local\sessions;
use mod_aicoach\local\learner_access;
use mod_aicoach\local\diagnostic_exception;

$id = required_param('id', PARAM_INT);
$attemptid = optional_param('attempt', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$cm = get_coursemodule_from_id('aicoach', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
require_login($course, false, $cm);
$activity = learner_access::activity($id);
$context = context_module::instance($id);
$url = new moodle_url('/mod/aicoach/session.php', ['id' => $id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(format_string($activity->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_pagelayout('incourse');
$form = new \mod_aicoach\form\learner_answer($url, [
    'id' => $id, 'attempt' => $attemptid, 'revision' => optional_param('revision', 0, PARAM_INT),
]);
$error = null;
if ($action !== '' && data_submitted()) {
    require_sesskey();
    try {
        if ($action === 'acceptpolicy') {
            require_capability('moodle/ai:acceptpolicy', context_user::instance($USER->id));
            \core_ai\manager::user_policy_accepted($USER->id, $context->id);
            redirect(new moodle_url($url, ['attempt' => $attemptid]));
        } else if ($action === 'start') {
            $attemptid = sessions::start($id, required_param('startkey', PARAM_ALPHANUM));
        } else if ($action === 'answer') {
            if ($data = $form->get_data()) {
                sessions::act($id, $attemptid, (int) $data->revision, 'answer', $data->answer);
            } else {
                $action = '';
            }
        } else if (in_array($action, ['retry', 'next', 'finish'], true)) {
            sessions::act($id, $attemptid, required_param('revision', PARAM_INT), $action);
        } else {
            throw new moodle_exception('stalesession', 'mod_aicoach');
        }
        if ($action !== '') {
            redirect(new moodle_url($url, ['attempt' => $attemptid]));
        }
    } catch (moodle_exception $exception) {
        $error = $exception;
    }
}
$state = null;
if ($attemptid) {
    try {
        $state = sessions::view($id, $attemptid);
    } catch (moodle_exception $exception) {
        $error = $exception;
    }
}
$policyaccepted = \core_ai\manager::get_user_policy_status($USER->id);
$attempts = sessions::listing($id);
echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($activity->name));
echo html_writer::link(new moodle_url('/mod/aicoach/view.php', ['id' => $id]), get_string('backtoactivity', 'mod_aicoach'));
if ($error) {
    echo $OUTPUT->notification(s($error->getMessage()), 'error');
    diagnostic_exception::report($error);
}
echo $OUTPUT->notification(get_string('socraticnotice', 'mod_aicoach'), 'info');
if (!$policyaccepted) {
    echo $OUTPUT->heading(get_string('aiusagepolicy', 'core_ai'), 3);
    echo format_text(get_string('userpolicy', 'core_ai'), FORMAT_HTML, ['filter' => false]);
    echo $OUTPUT->single_button(new moodle_url($url, [
        'attempt' => $attemptid, 'action' => 'acceptpolicy',
    ]), get_string('acceptai', 'core_ai'), 'post');
} else if ($state && $state['status'] === 'active') {
    $turn = $state['turn'];
    $actionurl = new moodle_url($url, ['attempt' => $attemptid, 'revision' => $state['revision']]);
    echo $OUTPUT->heading(get_string('questionposition', 'mod_aicoach', (object) [
        'current' => $turn['position'], 'total' => $state['questioncount'],
    ]), 3);
    if ($turn['dialogue']) {
        echo html_writer::start_tag('details', ['class' => 'mb-3']);
        echo html_writer::tag('summary', get_string('previousexchanges', 'mod_aicoach'));
        foreach ($turn['dialogue'] as $exchange) {
            echo html_writer::tag('p', s($exchange['question']));
            echo html_writer::tag('blockquote', s($exchange['answer']), ['class' => 'aicoach-source-text']);
            if (!empty($exchange['reflection'])) {
                echo html_writer::tag('p', s($exchange['reflection']));
            }
        }
        echo html_writer::end_tag('details');
    }
    if ($turn['reflection'] && $turn['status'] !== 'retry') {
        echo html_writer::tag('p', s($turn['reflection']), ['class' => 'aicoach-source-text']);
    }
    if ($turn['status'] === 'awaiting') {
        echo html_writer::tag('p', s($turn['prompt']), ['class' => 'lead aicoach-source-text']);
        $form->set_data((object) ['attempt' => $attemptid, 'revision' => $state['revision']]);
        $form->display();
    } else if ($turn['status'] === 'retry') {
        echo $OUTPUT->notification(get_string('answerpending', 'mod_aicoach'), 'warning');
        echo $OUTPUT->single_button(new moodle_url($actionurl, ['action' => 'retry']), get_string('retrycoaching', 'mod_aicoach'));
    } else {
        echo $OUTPUT->notification(get_string('outcome_' . $turn['outcome'], 'mod_aicoach'), 'info');
        echo html_writer::link(new moodle_url($turn['sourceurl']), s($turn['sourcetitle']));
        echo $OUTPUT->single_button(new moodle_url($actionurl, ['action' => 'next']), get_string('nextquestion', 'mod_aicoach'));
    }
    echo $OUTPUT->single_button(new moodle_url($actionurl, ['action' => 'finish']), get_string('finishattempt', 'mod_aicoach'));
} else if ($state) {
    echo $OUTPUT->heading(get_string('attemptsummary', 'mod_aicoach'), 3);
    echo $OUTPUT->notification(get_string('summarynotice', 'mod_aicoach'), 'info');
    foreach ($state['summary'] as $item) {
        echo html_writer::start_div('card mb-3');
        echo html_writer::start_div('card-body');
        echo html_writer::tag('h4', s($item['question']), ['class' => 'h5']);
        echo html_writer::tag('p', get_string('outcome_' . $item['outcome'], 'mod_aicoach'));
        if (!empty($item['reflection'])) {
            echo html_writer::tag('p', s($item['reflection']));
        }
        echo html_writer::link(new moodle_url($item['sourceurl']), s($item['sourcetitle']));
        echo html_writer::end_div();
        echo html_writer::end_div();
    }
    if (!$state['summary']) {
        echo $OUTPUT->notification(get_string('nosavedsummary', 'mod_aicoach'), 'info');
    }
    echo $OUTPUT->single_button($url, get_string('attempts', 'mod_aicoach'), 'get');
} else if ($attemptid && isset($attempts[$attemptid]) && $attempts[$attemptid]->status === 'active') {
    // Changed or revoked sources must not strand an attempt: finishing never reveals their contents.
    echo $OUTPUT->single_button(new moodle_url($url, [
        'attempt' => $attemptid, 'revision' => $attempts[$attemptid]->revision, 'action' => 'finish',
    ]), get_string('finishattempt', 'mod_aicoach'));
} else {
    $active = array_filter($attempts, static fn($attempt) => $attempt->status === 'active');
    if ($active) {
        $current = reset($active);
        echo $OUTPUT->single_button(
            new moodle_url($url, ['attempt' => $current->id]),
            get_string('resumeattempt', 'mod_aicoach'),
            'get'
        );
    } else if (\mod_aicoach\local\attempt_policy::can_start((int) $activity->maxattempts, count($attempts), false)) {
        echo $OUTPUT->single_button(new moodle_url($url, [
            'action' => 'start', 'startkey' => bin2hex(random_bytes(32)),
        ]), get_string('startattempt', 'mod_aicoach'));
    } else {
        echo $OUTPUT->notification(get_string('attemptlimit', 'mod_aicoach'), 'info');
    }
    echo html_writer::tag('p', get_string('workingretention', 'mod_aicoach', $activity->retentiondays));
    foreach ($attempts as $attempt) {
        $label = get_string('attemptnumber', 'mod_aicoach', $attempt->attemptno) . ' — '
            . get_string('status_' . $attempt->status, 'mod_aicoach');
        echo html_writer::tag('p', html_writer::link(new moodle_url($url, ['attempt' => $attempt->id]), $label));
    }
}
echo $OUTPUT->footer();
