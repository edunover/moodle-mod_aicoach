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
 * Activity landing page linking teachers to source preparation.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$cm = get_coursemodule_from_id('aicoach', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$activity = $DB->get_record('aicoach', ['id' => $cm->instance], '*', MUST_EXIST);
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/aicoach:view', $context);
$PAGE->set_url('/mod/aicoach/view.php', ['id' => $id]);
$PAGE->set_title(format_string($activity->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($activity->name));
echo $OUTPUT->box(format_module_intro('aicoach', $activity, $cm->id), 'generalbox mod_introbox');
echo $OUTPUT->notification(get_string('scaffoldnotice', 'mod_aicoach'), 'info');
if (has_capability('moodle/course:manageactivities', context_course::instance($course->id))) {
    echo $OUTPUT->single_button(
        new moodle_url('/mod/aicoach/prepare.php', ['id' => $id]),
        get_string('preparation', 'mod_aicoach'),
        'get'
    );
}
if (!empty($activity->restorepending)) {
    echo $OUTPUT->notification(get_string('restorenotready', 'mod_aicoach'), 'info');
}
if (empty($activity->restorepending) && has_capability('mod/aicoach:attempt', $context) && !isguestuser()) {
    echo $OUTPUT->single_button(
        new moodle_url('/mod/aicoach/session.php', ['id' => $id]),
        get_string('learnercoach', 'mod_aicoach'),
        'get'
    );
}
if (has_capability('mod/aicoach:viewreports', $context)) {
    echo $OUTPUT->single_button(
        new moodle_url('/mod/aicoach/report.php', ['id' => $id]),
        get_string('results', 'mod_aicoach'),
        'get'
    );
}
echo $OUTPUT->footer();
