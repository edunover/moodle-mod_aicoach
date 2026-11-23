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
        $sections = [];
        $delegated = [];
        foreach ($this->_customdata['catalog'] as $source) {
            $sections[$source['section']][] = $source;
            if ($source['type'] === 'subsection' && ($subsection = $source['cm']->get_delegated_section_info())) {
                $delegated[$subsection->section] = true;
            }
        }
        if ($sections) {
            $mform->addElement('html', \html_writer::start_div('aicoach-source-tree'));
            foreach ($sections as $number => $items) {
                if (!isset($delegated[$number])) {
                    $this->add_section(
                        $number,
                        $this->_customdata['sectionnames'][$number],
                        !$items[0]['cm']->get_section_info()->visible,
                        $sections
                    );
                }
            }
            $mform->addElement('html', \html_writer::end_div());
        }
        $this->add_action_buttons(true, get_string('savesources', 'mod_aicoach'));
    }

    /**
     * Render a course section, keeping delegated subsections in their parent's activity sequence.
     *
     * @param int $number Section number.
     * @param string $name Moodle-formatted section name.
     * @param bool $hidden Whether Moodle hides the section from students.
     * @param array $sections Course items grouped by section number.
     * @param int $level Heading level in the course outline.
     */
    private function add_section(int $number, string $name, bool $hidden, array $sections, int $level = 3): void {
        $mform = $this->_form;
        $heading = \html_writer::span($name, 'aicoach-source-name') . self::visibility_badge($hidden, false);
        $mform->addElement('html', \html_writer::start_tag('details', [
            'id' => 'aicoach-section-' . $number, 'class' => 'aicoach-source-section', 'open' => 'open',
        ]) . \html_writer::tag('summary', \html_writer::tag('h' . min($level, 6), $heading, [
            'class' => 'aicoach-section-title' . ($hidden ? ' aicoach-source-muted' : ''),
        ])) . \html_writer::start_div('aicoach-section-items'));
        foreach ($sections[$number] ?? [] as $source) {
            $cm = $source['cm'];
            if ($source['type'] === 'subsection' && ($subsection = $cm->get_delegated_section_info())) {
                $this->add_section(
                    $subsection->section,
                    $source['name'],
                    !$cm->visible || !$subsection->visible,
                    $sections,
                    $level + 1
                );
            } else {
                $this->add_source($source);
            }
        }
        $mform->addElement('html', '</div></details>');
    }

    /**
     * Show one course activity with its Moodle icon, current visibility and selection controls.
     *
     * @param array $source Teacher-visible catalogue entry.
     */
    private function add_source(array $source): void {
        $mform = $this->_form;
        $cm = $source['cm'];
        $type = get_string('modulename', 'mod_' . $source['type']);
        $icon = \html_writer::empty_tag('img', [
            'class' => 'aicoach-source-icon', 'src' => $cm->get_icon_url(), 'alt' => $type, 'title' => $type,
            'width' => 20, 'height' => 20,
        ]);
        $hidden = !$cm->visible;
        $title = \html_writer::span($source['name'], 'aicoach-source-name');
        $caption = $title . self::visibility_badge($hidden, $source['stealth']);
        if (!$source['supported']) {
            $reason = $source['reason'] ?? match ($source['type']) {
                'folder' => 'foldernopdfs',
                'glossary' => 'glossarynoentries',
                'lesson', 'wiki', 'data', 'forum', 'h5pactivity', 'url' => 'no' . $source['type'] . 'sources',
                'resource' => 'pdfunavailable',
                default => 'unsupported',
            };
            $reasonclass = match ($reason) {
                'noimscpsources', 'noscormsources', 'packagescormtype', 'packagescormrestricted', 'packagebudget',
                'packagenocaptions', 'noh5pactivitysources', 'noforumsources' => 'aicoach-source-badge aicoach-empty-source-badge',
                'unsupported' => 'aicoach-source-badge aicoach-unsupported-badge',
                default => 'aicoach-source-reason',
            };
            $caption .= ' ' . \html_writer::span(get_string($reason, 'mod_aicoach'), $reasonclass);
        }
        $caption = $icon . \html_writer::span($caption, 'aicoach-source-caption');
        $muted = $hidden || !$source['supported'];
        $label = \html_writer::span($caption, 'aicoach-source-label' . ($muted ? ' aicoach-source-muted' : ''));
        if (!$source['supported']) {
            $disabled = \html_writer::empty_tag('input', ['type' => 'checkbox', 'disabled' => 'disabled']);
            $mform->addElement('html', \html_writer::tag('label', $disabled . $label, [
                'class' => 'aicoach-source-unavailable',
            ]));
            return;
        }
        $children = $source['files'] ?? $source['entries'] ?? null;
        if ($children === null) {
            $this->add_checkbox($source['cmid'], $label);
            return;
        }
        $id = 'aicoach-' . $source['type'] . '-' . $source['cmid'];
        $this->start_selection_group($id, $label);
        $groups = $source['discussions'] ?? null;
        if (isset($source['records'])) {
            $groups = [];
            foreach ($source['records'] as $recordid => $fields) {
                $groups[$recordid] = ['name' => get_string('sourcerecord', 'mod_aicoach', $recordid), 'items' => $fields];
            }
        }
        if (isset($source['outline'])) {
            foreach ($source['outline'] as $nodeid => $node) {
                if ($node['parent'] === '') {
                    $this->add_package_item($source, (string) $nodeid);
                }
            }
        } else if ($groups !== null) {
            foreach ($groups as $recordid => $group) {
                $recordgroup = $id . '-record-' . $recordid;
                $recordtitle = \html_writer::span(s($group['name']), 'aicoach-source-label');
                $this->start_selection_group($recordgroup, $recordtitle);
                $this->add_items($source['cmid'], $group['items']);
                $mform->addElement('html', '</div></details></div>');
            }
        } else {
            $this->add_items($source['cmid'], $children);
        }
        $mform->addElement('html', '</div></details></div>');
    }

    /**
     * Display a manifest item, preserving the order of its children and its own launch resource.
     *
     * @param array $source Catalogue entry.
     * @param string $id Manifest item identifier.
     */
    private function add_package_item(array $source, string $id): void {
        $node = $source['outline'][$id];
        $branch = $node['children'] || count($node['units']) > 1;
        $mform = $this->_form;
        if ($branch) {
            $groupid = 'aicoach-pkg-' . $source['cmid'] . '-' . substr(hash('sha256', $id), 0, 20);
            $this->start_selection_group($groupid, \html_writer::span(s($node['name']), 'aicoach-source-label'));
        }
        foreach ($node['units'] as $key) {
            $label = $source['entries'][$key];
            if (!$branch && $label !== $node['name']) {
                $label = $node['name'] . ' — ' . $label;
            }
            $this->add_items($source['cmid'], [$key => $label]);
        }
        if ($node['reason'] !== '' || (!$node['units'] && !$branch)) {
            $reason = get_string($node['reason'] ?: 'packageunitunavailable', 'mod_aicoach');
            $badge = \html_writer::span($reason, 'aicoach-source-badge aicoach-empty-source-badge');
            $mform->addElement('html', \html_writer::div(s($node['name']) . ' ' . $badge, 'aicoach-source-unavailable'));
        }
        foreach ($node['children'] as $childid) {
            $this->add_package_item($source, (string) $childid);
        }
        if ($branch) {
            $mform->addElement('html', '</div></details></div>');
        }
    }

    /**
     * Add the selectable source items in the current group.
     *
     * @param int $cmid Source course module ID.
     * @param array $items Labels keyed by the selection key component.
     */
    private function add_items(int $cmid, array $items): void {
        foreach ($items as $key => $name) {
            $this->add_checkbox(\mod_aicoach\local\source_selection::key($cmid, $key), s($name));
        }
    }

    /**
     * Open a group with independent controls for selection and disclosure.
     *
     * @param string $id Unique ID of the activity, discussion or record.
     * @param string $title Formatted title of the disclosure.
     */
    private function start_selection_group(string $id, string $title): void {
        $titleid = $id . '-title';
        $actionid = $id . '-select-all';
        $action = get_string('selectall');
        $toggle = \html_writer::empty_tag('input', [
            'type' => 'checkbox', 'class' => 'form-check-input', 'data-aicoach-select-all' => '',
            'aria-labelledby' => $actionid . ' ' . $titleid,
        ]);
        $hint = \html_writer::tag('span', s($action), ['id' => $actionid, 'hidden' => 'hidden']);
        $label = \html_writer::tag('label', $toggle . $hint, [
            'class' => 'aicoach-bulk-check', 'title' => $action,
        ]);
        $buttonid = $id . '-disclosure';
        $button = \html_writer::tag('button', '', [
            'type' => 'button', 'id' => $buttonid, 'class' => 'aicoach-disclosure',
            'aria-labelledby' => $titleid, 'aria-controls' => $id, 'aria-expanded' => 'false',
        ]);
        $caption = \html_writer::tag('label', '', ['for' => $buttonid, 'class' => 'aicoach-disclosure-title']);
        $heading = \html_writer::tag('div', $button . $label . $caption, [
            'class' => 'aicoach-selection-heading', 'hidden' => 'hidden',
        ]);
        $this->_form->addElement('html', \html_writer::start_tag('div', [
            'class' => 'aicoach-selection-group', 'data-aicoach-selection-group' => '', 'role' => 'group',
            'aria-labelledby' => $titleid,
        ]) . $heading . \html_writer::start_tag('details', ['id' => $id, 'class' => 'aicoach-source-group'])
            . \html_writer::tag('summary', $title, ['id' => $titleid]) . \html_writer::start_div('aicoach-source-children'));
    }

    /**
     * Register a native form control with a clickable, keyboard-accessible label.
     *
     * @param int|string $key Selection key accepted by the source service.
     * @param string $label Formatted label.
     */
    private function add_checkbox(int|string $key, string $label): void {
        $name = 'sources[' . $key . ']';
        $this->_form->addElement('advcheckbox', $name, $label);
        $this->_form->setType($name, PARAM_BOOL);
    }

    /**
     * Expose Moodle visibility in text beside a section or activity name.
     *
     * @param bool $hidden Hidden from students.
     * @param bool $stealth Available through a direct link.
     * @return string Visibility badge or an empty string.
     */
    private static function visibility_badge(bool $hidden, bool $stealth): string {
        if (!$hidden && !$stealth) {
            return '';
        }
        $status = $hidden ? get_string('hiddenfromstudents') : get_string('sourcestealth', 'mod_aicoach');
        return ' ' . \html_writer::span($status, 'aicoach-source-badge');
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
        $keys = array_keys(array_filter($data['sources'] ?? []));
        $count = count(\mod_aicoach\local\source_selection::group_keys($keys));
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
