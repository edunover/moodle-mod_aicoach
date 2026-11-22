<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

/**
 * Read a selected text and media area that has no visible anchor on the course page.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */

require_once(__DIR__ . '/../../config.php');

use mod_aicoach\local\source_material;

$id = required_param('id', PARAM_INT);
$source = required_param('source', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'aicoach');
require_login($course, true, $cm);
require_capability('mod/aicoach:view', $cm->context);
if (\mod_aicoach\local\beta_access::write_deadline() <= time()) {
    redirect(new moodle_url('/mod/aicoach/view.php', ['id' => $id]));
}
$selected = $DB->record_exists('aicoach_sources', [
    'aicoachid' => $cm->instance, 'cmid' => $source, 'filekey' => \mod_aicoach\local\source_selection::WHOLE_MODULE,
]);
if (!$selected || source_material::readable_module($course->id, $source)->modname !== 'label') {
    throw new moodle_exception('sourceunavailable', 'mod_aicoach');
}
$passage = source_material::extract($course->id, [$source])['cm' . $source];
$PAGE->set_url('/mod/aicoach/source.php', ['id' => $id, 'source' => $source]);
$PAGE->set_title($passage['title']);
$PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header();
echo $OUTPUT->heading(s($passage['title']));
echo html_writer::tag('pre', s($passage['text']), ['class' => 'aicoach-source-text']);
echo $OUTPUT->footer();
