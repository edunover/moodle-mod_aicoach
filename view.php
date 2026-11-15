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
 * Scaffold activity landing page. No AI call or learner data collection.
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
    echo $OUTPUT->heading(get_string('sourceinventory', 'mod_aicoach'), 3);
    $table = new html_table();
    $table->head = [get_string('name'), get_string('type', 'mod_aicoach'), get_string('status', 'mod_aicoach')];
    foreach (\mod_aicoach\local\source_catalog::list_for_teacher($course->id) as $source) {
        $table->data[] = [
            $source['name'], s($source['type']),
            get_string($source['planned'] ? 'extractionplanned' : 'unsupported', 'mod_aicoach'),
        ];
    }
    echo html_writer::table($table);
}
echo $OUTPUT->footer();
