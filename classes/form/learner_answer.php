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

namespace mod_aicoach\form;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');

/**
 * One learner response to the single current coaching question.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class learner_answer extends \moodleform {
    /**
     * Print only the current revision and one response field.
     */
    public function definition() {
        $mform = $this->_form;
        foreach (['id', 'attempt', 'revision'] as $field) {
            $mform->addElement('hidden', $field, $this->_customdata[$field]);
            $mform->setType($field, PARAM_INT);
        }
        $mform->addElement('hidden', 'action', 'answer');
        $mform->setType('action', PARAM_ALPHA);
        $mform->addElement('textarea', 'answer', get_string('youranswer', 'mod_aicoach'), ['rows' => 5, 'maxlength' => 4000]);
        $mform->setType('answer', PARAM_TEXT);
        $mform->addRule('answer', null, 'required', null, 'client');
        $this->add_action_buttons(false, get_string('sendanswer', 'mod_aicoach'));
    }

    /**
     * Validate the same answer bound as the persistence service.
     *
     * @param array $data Submitted form values.
     * @param array $files Submitted files.
     * @return array Errors by field.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $text = trim($data['answer'] ?? '');
        if ($text === '' || \core_text::strlen($text) > 4000 || strlen($text) > 16000) {
            $errors['answer'] = get_string('invalidlearneranswer', 'mod_aicoach');
        }
        return $errors;
    }
}
