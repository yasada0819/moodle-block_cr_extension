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

namespace block_cr_extension\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Dashboard settings. The layout is edited by dashboardbuilder.js, which keeps the
 * hidden "layout" field up to date; the server normalises it on save.
 *
 * Custom data: id, courseid, builder (choices and strings for dashboardbuilder.js).
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dashboard_form extends \moodleform {

    /**
     * Form fields.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        foreach (['id', 'courseid'] as $field) {
            $mform->addElement('hidden', $field, $this->_customdata[$field]);
            $mform->setType($field, PARAM_INT);
        }
        $mform->addElement('text', 'name', get_string('dashboardname', 'block_cr_extension'), ['size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addElement('advcheckbox', 'visible', get_string('dashboardvisible', 'block_cr_extension'));
        $mform->setDefault('visible', 1);

        $mform->addElement('header', 'layoutheader', get_string('layout', 'block_cr_extension'));
        $mform->setExpanded('layoutheader');
        $mform->addElement('hidden', 'layout', '{"rows":[]}');
        $mform->setType('layout', PARAM_RAW);
        // The builder's choices travel in a data attribute: js_call_amd() arguments are limited to about 1 KB.
        $mform->addElement('html', \html_writer::div('', 'cr-dashboard-builder', [
            'id' => 'cr-dashboard-builder',
            'data-config' => json_encode($this->_customdata['builder'] ?? [], JSON_UNESCAPED_UNICODE),
        ]));

        $this->add_action_buttons();
    }
}
