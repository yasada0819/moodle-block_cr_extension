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
 * Add, edit, show / hide or delete a dashboard of a course.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_cr_extension\form\dashboard_form;
use block_cr_extension\local\access;
use block_cr_extension\local\chart_definition;
use block_cr_extension\local\dashboard;
use block_cr_extension\local\data_provider;

require(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT);
$delete = optional_param('delete', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);
$show = optional_param('show', -1, PARAM_INT);

$course = get_course($courseid);
if ((int) $course->id === (int) SITEID) {
    require_login();
} else {
    require_login($course);
}
$context = access::course_context((int) $course->id);
// Dashboards belong to the course, so managing them needs managereports ("own reports only" is not enough).
require_capability('block/configurable_reports:managereports', $context);

$manageurl = new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => $course->id]);
$PAGE->set_url(new moodle_url('/blocks/cr_extension/dashboard_edit.php', ['courseid' => $course->id, 'id' => $id]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('editdashboard', 'block_cr_extension'));
$PAGE->set_heading(format_string($course->fullname));

// The dashboard must belong to this course.
$loadid = $delete ?: $id;
$dash = null;
if ($loadid) {
    $dash = dashboard::get($loadid);
    if (!$dash || (int) $dash->courseid !== (int) $course->id) {
        throw new moodle_exception('invalidrecord', 'error', $manageurl);
    }
}

// Show / hide from the management page (eye icon).
if ($dash && $show !== -1) {
    require_sesskey();
    dashboard::set_visible((int) $dash->id, (bool) $show);
    redirect($manageurl);
}

// Delete.
if ($delete) {
    if ($confirm && confirm_sesskey()) {
        dashboard::delete($delete);
        redirect($manageurl, get_string('dashboarddeleted', 'block_cr_extension'), null,
            \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    $yes = new moodle_url($PAGE->url, ['delete' => $delete, 'confirm' => 1, 'sesskey' => sesskey()]);
    echo $OUTPUT->confirm(get_string('confirmdeletedashboard', 'block_cr_extension', format_string($dash->name)), $yes, $manageurl);
    echo $OUTPUT->footer();
    die;
}

$layout = $dash ? dashboard::layout($dash) : ['rows' => [['cols' => 2, 'cells' => [['type' => 'empty'], ['type' => 'empty']]]]];

// Choices: charts and reports the editor may view from this course.
// Hidden charts only of reports the editor manages, as on view.php.
$charts = [];
$reports = [];
$available = data_provider::get_available_reports((int) $course->id, (int) $USER->id);
$manageable = access::manageable_report_ids(array_keys($available), (int) $USER->id);
// Labels go to dashboardbuilder.js as JSON in a data attribute and are set with textContent,
// so they must be plain text: get_available_reports() gives HTML-escaped names.
$plain = static fn(string $html): string => html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
foreach ($available as $reportid => $reportname) {
    $reportname = $plain($reportname);
    $reports[] = ['id' => (int) $reportid, 'label' => $reportname];
    $includehidden = in_array((int) $reportid, $manageable, true);
    foreach (chart_definition::get_for_report((int) $reportid, $includehidden) as $chart) {
        $charts[] = ['id' => (int) $chart->id, 'label' => $reportname . ' — ' . format_string($chart->name, true, ['escape' => false]) .
            ($chart->visible ? '' : ' ' . get_string('hiddensuffix', 'block_cr_extension'))];
    }
}
// Keep what the layout already uses selectable, even if the editor cannot see it.
$known = ['chart' => array_column($charts, 'id'), 'table' => array_column($reports, 'id')];
foreach ($layout['rows'] as $row) {
    foreach ($row['cells'] as $cell) {
        if ($cell['type'] === 'chart' && !in_array($cell['chartid'], $known['chart'], true)) {
            $charts[] = ['id' => $cell['chartid'], 'label' => get_string('unavailableitem', 'block_cr_extension', $cell['chartid'])];
            $known['chart'][] = $cell['chartid'];
        } else if ($cell['type'] === 'table' && !in_array($cell['reportid'], $known['table'], true)) {
            $reports[] = ['id' => $cell['reportid'], 'label' => get_string('unavailableitem', 'block_cr_extension', $cell['reportid'])];
            $known['table'][] = $cell['reportid'];
        }
    }
}

$strings = [];
foreach (['row', 'columns', 'cellempty', 'cellchart', 'celltable', 'celltext', 'formatmarkdown', 'formathtml', 'tablerows',
        'addrow', 'moveup', 'movedown', 'deleterow', 'choose'] as $key) {
    $strings[$key] = get_string('builder_' . $key, 'block_cr_extension');
}
$builder = [
    'charts' => $charts,
    'reports' => $reports,
    'tablerows' => dashboard::TABLE_ROWS,
    'maxcols' => dashboard::MAX_COLS,
    'maxrows' => dashboard::MAX_ROWS,
    'maxtext' => dashboard::MAX_TEXT,
    'strings' => $strings,
];

$form = new dashboard_form(null, ['id' => $id, 'courseid' => (int) $course->id, 'builder' => $builder]);
if ($form->is_cancelled()) {
    redirect($manageurl);
}
if ($data = $form->get_data()) {
    $submitted = json_decode($data->layout, true);
    $newid = dashboard::save((int) $course->id, $data->name, !empty($data->visible),
        is_array($submitted) ? $submitted : [], $id);
    redirect(new moodle_url('/blocks/cr_extension/dashboard.php', ['id' => $newid]),
        get_string('dashboardsaved', 'block_cr_extension'), null, \core\output\notification::NOTIFY_SUCCESS);
}
$form->set_data(['layout' => json_encode($layout)] + ($dash ? ['name' => $dash->name, 'visible' => $dash->visible] : []));
$PAGE->requires->js_call_amd('block_cr_extension/dashboardbuilder', 'init');

echo $OUTPUT->header();
echo $OUTPUT->heading($dash ? get_string('editdashboard', 'block_cr_extension') : get_string('adddashboard', 'block_cr_extension'));
$form->display();
echo $OUTPUT->footer();
