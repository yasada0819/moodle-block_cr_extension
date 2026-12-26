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
 * Add, edit, show / hide or delete a chart of a report.
 *
 * New chart: choose the chart type first, then the settings form with the
 * report's columns as pull-downs. No AJAX.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_cr_extension\form\chart_form;
use block_cr_extension\local\access;
use block_cr_extension\local\chart_definition;
use block_cr_extension\local\data_provider;

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');

$reportid = required_param('reportid', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT);
$delete = optional_param('delete', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);
$charttype = optional_param('charttype', '', PARAM_ALPHA);
$show = optional_param('show', -1, PARAM_INT);
$returnto = optional_param('returnto', '', PARAM_ALPHA);

require_login();
$report = access::require_manage_report($reportid);
// Global reports can be managed from any course; others only from their own.
$courseid = optional_param('courseid', (int) $report->courseid, PARAM_INT);
if (empty($report->global)) {
    $courseid = (int) $report->courseid;
}
$course = get_course($courseid);
if ((int) $course->id !== (int) SITEID) {
    require_login($course);
}
$context = access::course_context((int) $course->id);

$manageurl = new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => $course->id]);
// Where saving and cancelling go: the chart, when its settings were opened from there.
$returnurl = $id && $returnto === 'view' ?
    new moodle_url('/blocks/cr_extension/view.php', ['id' => $reportid, 'courseid' => $course->id, 'chartid' => $id]) : $manageurl;
$PAGE->set_url(new moodle_url('/blocks/cr_extension/edit.php', ['reportid' => $reportid, 'id' => $id, 'courseid' => $course->id]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('editchart', 'block_cr_extension'));
$PAGE->set_heading(format_string($course->fullname));

// Show / hide from the management page (eye icon).
if ($id && $show !== -1) {
    require_sesskey();
    $chart = chart_definition::get($id);
    if (!$chart || (int) $chart->reportid !== $reportid) {
        throw new moodle_exception('invalidrecord', 'error', $manageurl);
    }
    chart_definition::set_visible($id, (bool) $show);
    redirect($manageurl);
}

// Delete.
if ($delete) {
    $chart = chart_definition::get($delete);
    if (!$chart || (int) $chart->reportid !== $reportid) {
        throw new moodle_exception('invalidrecord', 'error', $manageurl);
    }
    if ($confirm && confirm_sesskey()) {
        chart_definition::delete($delete);
        redirect($manageurl, get_string('chartdeleted', 'block_cr_extension'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    $yes = new moodle_url($PAGE->url, ['delete' => $delete, 'confirm' => 1, 'sesskey' => sesskey()]);
    echo $OUTPUT->confirm(get_string('confirmdelete', 'block_cr_extension', format_string($chart->name)), $yes, $manageurl);
    echo $OUTPUT->footer();
    die;
}

// Existing chart, or the type chosen for a new one.
$chart = null;
$config = [];
if ($id) {
    $chart = chart_definition::get($id);
    if (!$chart || (int) $chart->reportid !== $reportid) {
        throw new moodle_exception('invalidrecord', 'error', $manageurl);
    }
    $charttype = $chart->charttype;
    $config = chart_definition::config($chart);
}
$types = chart_definition::types();

if (!isset($types[$charttype])) {
    // Step 1: choose the chart type.
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('addchart', 'block_cr_extension') . ': ' . format_string($report->name));
    $options = [];
    foreach (array_keys($types) as $type) {
        $options[$type] = get_string('chart_' . $type, 'block_cr_extension');
    }
    echo $OUTPUT->single_select($PAGE->url, 'charttype', $options, '', ['' => 'choosedots'], null,
        ['label' => get_string('charttype', 'block_cr_extension')]);
    echo html_writer::tag('p', html_writer::link($manageurl, get_string('back')), ['class' => 'mt-3']);
    echo $OUTPUT->footer();
    die;
}
$typeclass = $types[$charttype];

// Step 2: settings, with the report's columns as choices.
$columnerror = null;
try {
    $columns = data_provider::get_columns($reportid, (int) $course->id, (int) $USER->id);
} catch (moodle_exception $e) {
    $columns = [];
    $columnerror = s($e->getMessage());
}
// Column names come from the report's SQL aliases, which the report's author chooses, and
// core's select template prints option labels unescaped: escape the label, keep the raw value.
// These labels feed every column pull-down, including the tile and scatter ones in chart\base.
$options = ['' => get_string('choosedots')];
foreach ($columns as $column) {
    $options[$column] = s($column);
}
// Keep columns the chart already uses selectable, even if the SQL no longer returns them.
foreach ($typeclass::all_referenced_columns($config) as $column) {
    if (!isset($options[$column])) {
        $options[$column] = get_string('missingcolumn', 'block_cr_extension', s($column));
    }
}

$form = new chart_form(null, [
    'reportid' => $reportid,
    'courseid' => (int) $course->id,
    'id' => $id,
    'charttype' => $charttype,
    'returnto' => $returnto,
    'columns' => $options,
    'seriescount' => count($config['series'] ?? []),
]);

if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $newconfig = $typeclass::form_to_config($data);
    // Keep the mark of a migrated legacy plot, so it is not offered for migration again.
    if (isset($config[\block_cr_extension\local\legacy_migrator::SOURCE_KEY])) {
        $newconfig[\block_cr_extension\local\legacy_migrator::SOURCE_KEY] = $config[\block_cr_extension\local\legacy_migrator::SOURCE_KEY];
    }
    chart_definition::save($reportid, $charttype, $data->name, $newconfig, $id, !empty($data->visible));
    redirect($returnurl, get_string('chartsaved', 'block_cr_extension'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($chart) {
    $form->set_data(['name' => $chart->name, 'visible' => (int) $chart->visible] + $typeclass::config_to_form($config));
}

echo $OUTPUT->header();
echo $OUTPUT->heading(($id ? get_string('editchart', 'block_cr_extension') : get_string('addchart', 'block_cr_extension')) .
    ': ' . format_string($report->name));
if ($columnerror !== null) {
    echo $OUTPUT->notification(get_string('columnsunavailable', 'block_cr_extension', $columnerror), 'warning', false);
}
$form->display();
echo $OUTPUT->footer();
