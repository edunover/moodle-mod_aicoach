<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software, distributed under the GNU GPL v3 or later.

/**
 * AI Coach configuration form.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Activity settings. Session options are stored now for later implementation.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_aicoach_mod_form extends moodleform_mod {
    /** Define form controls. */
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $this->standard_intro_elements();
        $mform->addElement('static', 'scaffoldnotice', '', get_string('scaffoldnotice', 'mod_aicoach'));
        $mform->addElement('textarea', 'objectives', get_string('objectives', 'mod_aicoach'), ['rows' => 5, 'cols' => 60]);
        $mform->setType('objectives', PARAM_TEXT);
        foreach (['maxattempts' => 3, 'maxquestions' => 10] as $field => $default) {
            $mform->addElement('text', $field, get_string($field, 'mod_aicoach'), ['size' => 5]);
            $mform->setType($field, PARAM_INT);
            $mform->setDefault($field, $default);
            $mform->addRule($field, null, 'required', null, 'client');
        }
        $mform->addHelpButton('maxattempts', 'maxattempts', 'mod_aicoach');
        $mform->addElement('select', 'difficulty', get_string('difficulty', 'mod_aicoach'), [
            1 => get_string('easy', 'mod_aicoach'),
            2 => get_string('medium', 'mod_aicoach'),
            3 => get_string('hard', 'mod_aicoach'),
        ]);
        $mform->setDefault('difficulty', 1);
        $options = [];
        foreach (\mod_aicoach\local\configuration::PROGRESSIONS as $key) {
            $options[$key] = get_string('progression_' . $key, 'mod_aicoach');
        }
        $mform->addElement('select', 'progression', get_string('progression', 'mod_aicoach'), $options);
        $mform->addHelpButton('progression', 'progression', 'mod_aicoach');
        $mform->setDefault('progression', 'constant');
        $options = [];
        foreach (\mod_aicoach\local\configuration::HISTORYMODES as $key) {
            $options[$key] = get_string('history_' . $key, 'mod_aicoach');
        }
        $mform->addElement('select', 'historymode', get_string('historymode', 'mod_aicoach'), $options);
        $mform->setDefault('historymode', 'summary');
        $mform->addHelpButton('historymode', 'historymode', 'mod_aicoach');
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Validate the shared settings contract.
     *
     * @param array $data Submitted values.
     * @param array $files Submitted files.
     * @return array Validation errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach (\mod_aicoach\local\configuration::errors($data) as $field => $key) {
            $errors[$field] = get_string($key, 'mod_aicoach');
        }
        return $errors;
    }
}
