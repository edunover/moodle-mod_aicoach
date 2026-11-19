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
 * Accessible source checkboxes grouped by the course's sections.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sources extends \moodleform {
    /**
     * Build source controls and the learning objectives field.
     */
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id', $this->_customdata['cmid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('header', 'objectivesheader', get_string('preparation', 'mod_aicoach'));
        $mform->setExpanded('objectivesheader');
        $mform->addElement('textarea', 'objectives', get_string('objectives', 'mod_aicoach'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('objectives', PARAM_TEXT);
        $mform->addRule('objectives', null, 'required', null, 'client');
        $mform->addElement('static', 'sourcestatus', '', get_string('selectionhelp', 'mod_aicoach'));
        $section = null;
        foreach ($this->_customdata['catalog'] as $source) {
            if ($section !== $source['section']) {
                if ($section !== null) {
                    $mform->addElement('html', '</div></details>');
                }
                $section = $source['section'];
                $mform->addElement('html', \html_writer::start_tag('details', [
                    'id' => 'aicoach-section-' . $section,
                    'class' => 'aicoach-source-section mb-3', 'open' => 'open',
                ]) . \html_writer::tag('summary', $this->_customdata['sectionnames'][$section])
                    . \html_writer::start_div('pt-2'));
            }
            $label = $source['name'] . ' (' . get_string('modulename', 'mod_' . $source['type']) . ')';
            if (!empty($source['stealth'])) {
                $label .= ' — ' . get_string('sourcestealth', 'mod_aicoach');
            }
            if ($source['supported'] && (isset($source['files']) || isset($source['entries']))) {
                $mform->addElement('html', \html_writer::start_tag('details', [
                    'id' => 'aicoach-' . $source['type'] . '-' . $source['cmid'], 'class' => 'mb-3',
                ]) . \html_writer::tag('summary', $label));
                foreach (($source['files'] ?? $source['entries']) as $key => $path) {
                    $name = 'sources[' . \mod_aicoach\local\source_selection::key($source['cmid'], $key) . ']';
                    $mform->addElement('advcheckbox', $name, '', s($path));
                    $mform->setType($name, PARAM_BOOL);
                }
                $mform->addElement('html', '</details>');
            } else if ($source['supported']) {
                $name = 'sources[' . $source['cmid'] . ']';
                $mform->addElement('advcheckbox', $name, '', $label);
                $mform->setType($name, PARAM_BOOL);
            } else {
                $reason = match ($source['type']) {
                    'folder' => 'foldernopdfs',
                    'glossary' => 'glossarynoentries',
                    'resource' => 'pdfunavailable',
                    default => 'unsupported',
                };
                $mform->addElement('static', 'unsupported_' . $source['cmid'], $label, get_string($reason, 'mod_aicoach'));
            }
        }
        if ($section !== null) {
            $mform->addElement('html', '</div></details>');
        }
        $this->add_action_buttons(true, get_string('savesources', 'mod_aicoach'));
    }

    /**
     * Check source count and the prompt's objectives budget.
     *
     * @param array $data Submitted form values.
     * @param array $files Submitted files.
     * @return array Field errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $count = count(array_filter($data['sources'] ?? []));
        if (!$count) {
            $errors['sourcestatus'] = get_string('selectsources', 'mod_aicoach');
        } else if ($count > \mod_aicoach\local\source_selection::MAX_SOURCES) {
            $errors['sourcestatus'] = get_string('toomanysources', 'mod_aicoach');
        }
        if (trim($data['objectives'] ?? '') === '' || strlen($data['objectives'] ?? '') > 4000) {
            $errors['objectives'] = get_string('invalidobjectives', 'mod_aicoach');
        }
        return $errors;
    }
}
