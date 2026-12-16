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

use block_cr_extension\local\access;
use block_cr_extension\local\chart_definition;
use block_cr_extension\local\dashboard;
use block_cr_extension\local\data_provider;

/**
 * Block settings: what the block shows.
 *
 * List (default): the reports with charts and the dashboards of the page's course.
 * Dashboard: one dashboard of that course, embedded.
 * Chart: one chart, drawn in the block.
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
        $courseid = (int) $this->page->course->id;

        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));
        $mform->addElement('text', 'config_title', get_string('blocktitle', 'block_cr_extension'));
        $mform->setType('config_title', PARAM_TEXT);

        $mform->addElement('select', 'config_displaymode', get_string('displaymode', 'block_cr_extension'), [
            'list' => get_string('displaymode_list', 'block_cr_extension'),
            'dashboard' => get_string('displaymode_dashboard', 'block_cr_extension'),
            'chart' => get_string('displaymode_chart', 'block_cr_extension'),
        ]);
        $mform->setDefault('config_displaymode', 'list');

        // Hidden dashboards only for people who manage dashboards: anyone may configure a block on their own /my.
        $canmanagedashboards = access::can_manage_dashboards(access::course_context($courseid));
        $dashboards = [0 => get_string('choosedots')];
        foreach (dashboard::get_for_course($courseid, $canmanagedashboards) as $dash) {
            $dashboards[$dash->id] = format_string($dash->name);
        }
        $mform->addElement('select', 'config_dashboardid', get_string('dashboard', 'block_cr_extension'), $dashboards);
        $mform->setType('config_dashboardid', PARAM_INT);
        $mform->hideIf('config_dashboardid', 'config_displaymode', 'neq', 'dashboard');

        // Charts of reports the editor may view from this page's course
        // (hidden ones only of reports the editor manages, as on view.php).
        $charts = [0 => get_string('choosedots')];
        $available = data_provider::get_available_reports($courseid, (int) $USER->id);
        $manageable = access::manageable_report_ids(array_keys($available), (int) $USER->id);
        foreach ($available as $reportid => $reportname) {
            $includehidden = in_array((int) $reportid, $manageable, true);
            foreach (chart_definition::get_for_report((int) $reportid, $includehidden) as $chart) {
                $charts[$chart->id] = $reportname . ' — ' . format_string($chart->name) .
                    ($chart->visible ? '' : ' ' . get_string('hiddensuffix', 'block_cr_extension'));
            }
        }
        $current = (int) ($this->block->config->chartid ?? 0);
        if ($current && !isset($charts[$current])) {
            $charts[$current] = get_string('unavailableitem', 'block_cr_extension', $current);
        }
        $mform->addElement('select', 'config_chartid', get_string('chart', 'block_cr_extension'), $charts);
        $mform->setType('config_chartid', PARAM_INT);
        $mform->hideIf('config_chartid', 'config_displaymode', 'neq', 'chart');
    }

    /**
     * The chosen dashboard or chart is required for those modes.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $mode = $data['config_displaymode'] ?? 'list';
        if ($mode === 'dashboard' && empty($data['config_dashboardid'])) {
            $errors['config_dashboardid'] = get_string('required');
        }
        if ($mode === 'chart' && empty($data['config_chartid'])) {
            $errors['config_chartid'] = get_string('required');
        }
        return $errors;
    }
}
