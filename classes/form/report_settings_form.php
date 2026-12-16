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

use block_cr_extension\local\report_settings;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Display settings form for a report.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_settings_form extends \moodleform {

    /**
     * Form fields.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        foreach (['reportid', 'courseid'] as $field) {
            $mform->addElement('hidden', $field, $this->_customdata[$field]);
            $mform->setType($field, PARAM_INT);
        }
        $mform->addElement('select', 'viewmode', get_string('viewmode', 'block_cr_extension'), [
            report_settings::VIEW_ALL => get_string('viewmode_all', 'block_cr_extension'),
            report_settings::VIEW_SINGLE => get_string('viewmode_single', 'block_cr_extension'),
        ]);
        $mform->addHelpButton('viewmode', 'viewmode', 'block_cr_extension');
        $mform->addElement('advcheckbox', 'showtable', get_string('showtable', 'block_cr_extension'));
        $mform->setDefault('showtable', 1);
        $this->add_action_buttons();
    }
}
