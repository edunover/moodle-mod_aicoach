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
 * Teacher results overview, read-only attempt details and authorised CSV download.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_aicoach\local\reports;

$id = required_param('id', PARAM_INT);
$attemptid = optional_param('attempt', 0, PARAM_INT);
$page = max(0, optional_param('page', 0, PARAM_INT));
$download = optional_param('download', false, PARAM_BOOL);
$cm = get_coursemodule_from_id('aicoach', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$activity = $DB->get_record('aicoach', ['id' => $cm->instance], '*', MUST_EXIST);
require_login($course, false, $cm);
$context = context_module::instance($id);
require_capability('mod/aicoach:viewreports', $context);
$url = new moodle_url('/mod/aicoach/report.php', ['id' => $id]);
$PAGE->set_url($url, $attemptid ? ['attempt' => $attemptid] : ['page' => $page]);
$PAGE->set_context($context);
$PAGE->set_title(get_string('results', 'mod_aicoach'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_pagelayout('incourse');
// Check the exact activity/group scope before sending download headers or rendering any personal data.
$data = $attemptid ? reports::detail($id, $attemptid) : reports::listing($id, $page);
if ($download) {
    require_sesskey();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="aicoach-' . $id . ($attemptid ? '-' . $attemptid : '') . '.csv"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    $stream = fopen('php://output', 'w');
    reports::write_csv($id, $stream, $attemptid);
    fclose($stream);
    exit;
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('results', 'mod_aicoach') . ' — ' . format_string($activity->name));
echo html_writer::link(new moodle_url('/mod/aicoach/view.php', ['id' => $id]), get_string('backtoactivity', 'mod_aicoach'));
echo html_writer::tag('p', get_string('reportnotice', 'mod_aicoach'), ['class' => 'mt-3']);
echo html_writer::link(new moodle_url($url, [
    'attempt' => $attemptid, 'download' => 1, 'sesskey' => sesskey(),
]), get_string('reportexport', 'mod_aicoach'), ['class' => 'btn btn-secondary mb-3']);
if ($attemptid) {
    $data['coachname'] = \mod_aicoach\local\coach_identity::name((int) $activity->id);
    $data['hasquestions'] = !empty($data['questions']);
    $data['overviewurl'] = $url->out(false);
    echo $OUTPUT->render_from_template('mod_aicoach/report_attempt', $data);
} else if (!$data['rows']) {
    echo $OUTPUT->notification(get_string('reportempty', 'mod_aicoach'), 'info');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped';
    $columns = ['participant', 'attemptno', 'status', 'started', 'finished', 'progress',
        'difficulty', 'languagelevels', 'progression', 'historymode'];
    $table->head = array_map(static fn($key) => get_string('reportcol_' . $key, 'mod_aicoach'), $columns);
    $table->head[] = get_string('reportdetails', 'mod_aicoach');
    foreach ($data['rows'] as $row) {
        $cells = array_map(static fn($key) => s($row[$key]), $columns);
        $cells[] = html_writer::link(new moodle_url($url, ['attempt' => $row['id']]), get_string('reportdetails', 'mod_aicoach'));
        $table->data[] = $cells;
    }
    echo html_writer::div(html_writer::table($table), 'table-responsive');
    echo $OUTPUT->paging_bar($data['total'], $page, reports::PAGE_SIZE, $url);
}
echo $OUTPUT->footer();
