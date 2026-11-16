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
$PAGE->requires->js(new moodle_url('/mod/aicoach/session.js'));
$draft = '';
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
            $draft = required_param('answer', PARAM_TEXT);
            sessions::act($id, $attemptid, required_param('revision', PARAM_INT), 'answer', $draft);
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
echo html_writer::start_div('', [
    'id' => 'aicoach-chat-root', 'data-chat-identity' => $USER->id . ':' . $id . ':' . $attemptid,
    'data-networkerror' => get_string('chatnetworkerror', 'mod_aicoach'),
    'data-thinking' => get_string('chatthinking', 'mod_aicoach'),
    'data-preparing' => get_string('chatpreparing', 'mod_aicoach'),
    'data-saving' => get_string('chatsaving', 'mod_aicoach'),
]);
echo html_writer::div('', 'aicoach-chat-announcement', ['role' => 'status', 'data-chat-announcement' => '']);
if ($error) {
    echo html_writer::div(s($error->getMessage()), 'alert alert-danger', [
        'role' => 'alert', 'tabindex' => '-1', 'data-chat-error' => '',
    ]);
    diagnostic_exception::report($error);
}
echo html_writer::start_tag('details', ['class' => 'aicoach-chat-about']);
echo html_writer::tag('summary', get_string('chatabout', 'mod_aicoach'));
echo html_writer::tag('p', get_string('socraticnotice', 'mod_aicoach', $activity->maxfollowups));
echo html_writer::end_tag('details');
if (!$policyaccepted) {
    echo $OUTPUT->heading(get_string('aiusagepolicy', 'core_ai'), 3);
    echo format_text(get_string('userpolicy', 'core_ai'), FORMAT_HTML, ['filter' => false]);
    echo $OUTPUT->single_button(new moodle_url($url, [
        'attempt' => $attemptid, 'action' => 'acceptpolicy',
    ]), get_string('acceptai', 'core_ai'), 'post');
} else if ($state) {
    $draft = $error && $error->errorcode === 'invalidlearneranswer' ? $draft : '';
    echo \mod_aicoach\local\conversation::render($state, $id, $draft);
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
echo html_writer::end_div();
echo $OUTPUT->footer();
