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
 * AI Coach configuration form.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Activity settings. Shared settings for preparation and learner sessions.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_aicoach_mod_form extends moodleform_mod {
    /**
     * Define form controls.
     */
    public function definition() {
        \mod_aicoach\local\beta_access::require_writable();
        $mform = $this->_form;
        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addElement('text', 'coachname', get_string('coachname', 'mod_aicoach'), ['size' => '40']);
        $mform->setType('coachname', PARAM_TEXT);
        $mform->addRule('coachname', get_string('maximumchars', '', 100), 'maxlength', 100, 'client');
        $mform->addHelpButton('coachname', 'coachname', 'mod_aicoach');
        $this->standard_intro_elements();
        $mform->addElement('static', 'scaffoldnotice', '', get_string('scaffoldnotice', 'mod_aicoach'));
        foreach (['maxattempts' => 3, 'maxquestions' => 10, 'maxfollowups' => 3] as $field => $default) {
            $mform->addElement('text', $field, get_string($field, 'mod_aicoach'), ['size' => 5]);
            $mform->setType($field, PARAM_INT);
            $mform->setDefault($field, $default);
            $mform->addRule($field, null, 'required', null, 'client');
        }
        $mform->addHelpButton('maxfollowups', 'maxfollowups', 'mod_aicoach');
        $mform->addHelpButton('maxattempts', 'maxattempts', 'mod_aicoach');
        $mform->addElement('select', 'difficulty', get_string('difficulty', 'mod_aicoach'), [
            1 => get_string('easy', 'mod_aicoach'),
            2 => get_string('medium', 'mod_aicoach'),
            3 => get_string('hard', 'mod_aicoach'),
        ]);
        $mform->setDefault('difficulty', 1);
        $mform->addHelpButton('difficulty', 'difficulty', 'mod_aicoach');
        $languagelevels = \mod_aicoach\local\language_style::options();
        $mform->addElement('select', 'languagelevel', get_string('languagelevel', 'mod_aicoach'), $languagelevels);
        $mform->setDefault('languagelevel', \mod_aicoach\local\configuration::default_language_level());
        $mform->addHelpButton('languagelevel', 'languagelevel', 'mod_aicoach');
        $options = [];
        foreach (\mod_aicoach\local\configuration::PROGRESSIONS as $key) {
            $options[$key] = get_string('progression_' . $key, 'mod_aicoach');
        }
        $mform->addElement('select', 'progression', get_string('progression', 'mod_aicoach'), $options);
        $mform->addHelpButton('progression', 'progression', 'mod_aicoach');
        $mform->setDefault('progression', 'constant');
        $mform->addElement('advcheckbox', 'teachingmarkers', get_string('teachingmarkers', 'mod_aicoach'));
        $mform->setDefault('teachingmarkers', 0);
        $mform->addHelpButton('teachingmarkers', 'teachingmarkers', 'mod_aicoach');
        $options = [];
        foreach (\mod_aicoach\local\configuration::HISTORYMODES as $key) {
            $options[$key] = get_string('history_' . $key, 'mod_aicoach');
        }
        $mform->addElement('select', 'historymode', get_string('historymode', 'mod_aicoach'), $options);
        $mform->setDefault('historymode', 'summary');
        $mform->addHelpButton('historymode', 'historymode', 'mod_aicoach');
        $mform->addElement('text', 'retentiondays', get_string('retentiondays', 'mod_aicoach'), ['size' => 5]);
        $mform->setType('retentiondays', PARAM_INT);
        $mform->setDefault('retentiondays', 30);
        $mform->addHelpButton('retentiondays', 'retentiondays', 'mod_aicoach');
        $mform->addHelpButton('maxquestions', 'maxquestions', 'mod_aicoach');
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Offer a participation-based rule in Moodle's standard completion section.
     *
     * @return string[] Completion form element names, including the bulk-edit suffix.
     */
    public function add_completion_rules() {
        $name = 'completionattempt' . $this->get_suffix();
        $this->_form->addElement('checkbox', $name, '', get_string('completionattempt', 'mod_aicoach'));
        $this->_form->addHelpButton($name, 'completionattempt', 'mod_aicoach');
        $this->_form->setDefault($name, 1);
        return [$name];
    }

    /**
     * Tell Moodle whether a custom condition was selected.
     *
     * @param array $data Submitted form values.
     * @return bool Whether the attempt rule is enabled.
     */
    public function completion_rule_enabled($data) {
        return !empty($data['completionattempt' . $this->get_suffix()]);
    }

    /**
     * Persist an unchecked rule as zero, while preserving locked completion settings.
     *
     * @param stdClass $data Submitted values, also used by Moodle's bulk completion editor.
     */
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        if (!empty($data->completionunlocked)) {
            $suffix = $this->get_suffix();
            if (
                ($data->{'completion' . $suffix} ?? COMPLETION_TRACKING_NONE) != COMPLETION_TRACKING_AUTOMATIC
                || empty($data->{'completionattempt' . $suffix})
            ) {
                $data->{'completionattempt' . $suffix} = 0;
            }
        }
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
