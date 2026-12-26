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
 * Chart settings form. The chart type class adds its own fields.
 *
 * Custom data: reportid, courseid, id, charttype, columns (name => label, with '' => choose),
 * seriescount (series already stored, to size the repeated series rows).
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class chart_form extends \moodleform {

    /**
     * The chart type class.
     *
     * @return string
     */
    protected function type_class(): string {
        return \block_cr_extension\local\chart_definition::types()[$this->_customdata['charttype']];
    }

    /**
     * Form fields.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        foreach (['reportid', 'courseid', 'id'] as $field) {
            $mform->addElement('hidden', $field, $this->_customdata[$field]);
            $mform->setType($field, PARAM_INT);
        }
        $mform->addElement('hidden', 'charttype', $this->_customdata['charttype']);
        $mform->setType('charttype', PARAM_ALPHA);
        $mform->addElement('hidden', 'returnto', $this->_customdata['returnto'] ?? '');
        $mform->setType('returnto', PARAM_ALPHA);

        $mform->addElement('text', 'name', get_string('chartname', 'block_cr_extension'), ['size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addElement('advcheckbox', 'visible', get_string('chartvisible', 'block_cr_extension'));
        $mform->setDefault('visible', 1);

        $class = $this->type_class();
        $class::define_form($mform, $this->_customdata['columns'], $this, (int) ($this->_customdata['seriescount'] ?? 0));

        $this->add_action_buttons();
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $class = $this->type_class();
        return array_merge($errors, $class::validate_form($data));
    }
}
