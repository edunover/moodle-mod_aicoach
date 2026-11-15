<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

/**
 * List AI Coach activities in a course.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
$id = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
require_course_login($course);
$PAGE->set_url('/mod/aicoach/index.php', ['id' => $id]);
$PAGE->set_title(get_string('modulenameplural', 'mod_aicoach'));
$PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'mod_aicoach'));
foreach (get_fast_modinfo($course)->get_instances_of('aicoach') as $cm) {
    if ($cm->uservisible && has_capability('mod/aicoach:view', context_module::instance($cm->id))) {
        echo html_writer::div(html_writer::link($cm->url, format_string($cm->name)));
    }
}
echo $OUTPUT->footer();
