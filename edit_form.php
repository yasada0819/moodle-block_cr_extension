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

use block_cr_extension\local\aggregator;
use block_cr_extension\local\data_provider;

/**
 * Block instance settings.
 *
 * Series use flat field names (series1_column, series1_agg, ...) instead of
 * repeated groups: array fields inside addGroup are not restored correctly
 * when the form is reopened.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_cr_extension_edit_form extends block_edit_form {

    /**
     * Form fields.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    protected function specific_definition($mform) {
        global $USER;

        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));

        $mform->addElement('text', 'config_title', get_string('charttitle', 'block_cr_extension'));
        $mform->setType('config_title', PARAM_TEXT);

        // Only reports this user may view from this course are offered.
        $reports = data_provider::get_available_reports((int) $this->page->course->id, (int) $USER->id);
        $current = (int) ($this->block->config->reportid ?? 0);
        if ($current && !isset($reports[$current])) {
            $reports[$current] = get_string('reportunavailable', 'block_cr_extension', $current);
        }
        $options = [0 => get_string('choosedots')] + $reports;
        $mform->addElement('select', 'config_reportid', get_string('report', 'block_cr_extension'), $options);
        $mform->addHelpButton('config_reportid', 'report', 'block_cr_extension');
        $mform->setType('config_reportid', PARAM_INT);

        $mform->addElement('select', 'config_charttype', get_string('charttype', 'block_cr_extension'),
            ['radar' => get_string('chart_radar', 'block_cr_extension')]);
        $mform->setDefault('config_charttype', 'radar');

        $mform->addElement('text', 'config_labelcol', get_string('labelcol', 'block_cr_extension'));
        // PARAM_TEXT, not ALPHANUMEXT: aliases may be Japanese (AS 学生数).
        $mform->setType('config_labelcol', PARAM_TEXT);
        $mform->addHelpButton('config_labelcol', 'labelcol', 'block_cr_extension');

        $aggs = [];
        foreach (aggregator::METHODS as $method) {
            $aggs[$method] = get_string('agg_' . $method, 'block_cr_extension');
        }
        for ($i = 1; $i <= block_cr_extension::MAX_SERIES; $i++) {
            $mform->addElement('static', "series{$i}_heading", '',
                html_writer::tag('strong', get_string('seriesn', 'block_cr_extension', $i)));
            $mform->addElement('text', "config_series{$i}_column", get_string('seriescol', 'block_cr_extension'));
            $mform->setType("config_series{$i}_column", PARAM_TEXT);
            $mform->addElement('select', "config_series{$i}_agg", get_string('seriesagg', 'block_cr_extension'), $aggs);
            $mform->addElement('text', "config_series{$i}_label", get_string('serieslabel', 'block_cr_extension'));
            $mform->setType("config_series{$i}_label", PARAM_TEXT);
        }

        $mform->addElement('header', 'displayheader', get_string('display', 'block_cr_extension'));
        $mform->addElement('advcheckbox', 'config_natozero', get_string('natozero', 'block_cr_extension'));
        $mform->addElement('advcheckbox', 'config_showlegend', get_string('showlegend', 'block_cr_extension'));
        $mform->setDefault('config_showlegend', 1);
        $mform->addElement('text', 'config_scalemin', get_string('scalemin', 'block_cr_extension'));
        $mform->setType('config_scalemin', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'config_scalemax', get_string('scalemax', 'block_cr_extension'));
        $mform->setType('config_scalemax', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'config_height', get_string('height', 'block_cr_extension'));
        $mform->setType('config_height', PARAM_INT);
        $mform->setDefault('config_height', 400);
    }

    /**
     * Validate scale bounds and the required fields.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach (['config_scalemin', 'config_scalemax'] as $field) {
            if (($data[$field] ?? '') !== '' && !is_numeric($data[$field])) {
                $errors[$field] = get_string('err_numeric', 'form');
            }
        }
        if (!empty($data['config_reportid']) && trim($data['config_labelcol'] ?? '') === '') {
            $errors['config_labelcol'] = get_string('required');
        }
        if (!empty($data['config_reportid']) && trim($data['config_series1_column'] ?? '') === '') {
            $errors['config_series1_column'] = get_string('required');
        }
        return $errors;
    }
}
