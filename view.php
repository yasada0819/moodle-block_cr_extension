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
 * View a report: its charts and, if the report settings say so, its rows.
 *
 * Without chartid every chart is shown; with chartid only that one, so each
 * chart has its own URL. With several charts, tabs switch between "All" and
 * each chart. There is no data download: Configurable Reports already offers it.
 * Each chart can be saved as a PNG or JPEG image.
 *
 * This page takes the place of viewreport.php for CRE users; viewreport.php
 * keeps working as Configurable Reports' own view.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_cr_extension\local\access;
use block_cr_extension\local\chart_definition;
use block_cr_extension\local\data_provider;
use block_cr_extension\local\report_settings;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$courseid = optional_param('courseid', 0, PARAM_INT);
$chartid = optional_param('chartid', 0, PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 50;

$report = $DB->get_record('block_configurable_reports', ['id' => $id, 'type' => 'sql'], '*', MUST_EXIST);
// Same rule as viewreport.php: a global report is viewed from the given course.
if (!$courseid || empty($report->global)) {
    $courseid = (int) $report->courseid;
}
$course = get_course($courseid);
if ((int) $course->id === (int) SITEID) {
    require_login();
} else {
    require_login($course);
}
$context = access::course_context((int) $course->id);

$baseurl = new moodle_url('/blocks/cr_extension/view.php', ['id' => $id, 'courseid' => $course->id]);
$PAGE->set_url($chartid ? new moodle_url($baseurl, ['chartid' => $chartid]) : $baseurl);
$PAGE->set_context($context);

// Filters. Configurable Reports reads their values from the request when it prepares the SQL.
$filters = [];
$filterform = null;
if ($filterreport = data_provider::get_filtered_report($id, (int) $course->id, (int) $USER->id)) {
    $filterform = new \block_cr_extension\form\filter_form(new moodle_url('/blocks/cr_extension/view.php'),
        ['report' => $filterreport, 'id' => $id, 'courseid' => $course->id, 'chartid' => $chartid], 'get');
    if ($filterform->is_cancelled()) {
        redirect($PAGE->url);
    }
    if ($filterform->is_submitted()) {
        redirect(new moodle_url($PAGE->url, $filterform->get_submitted_filters()));
    }
    $filters = $filterform->get_filter_params();
}

// Permission check, SQL preparation and execution all happen here.
$data = data_provider::get_dataset($id, (int) $course->id, (int) $USER->id);
$reportname = format_string($report->name, true, ['context' => $context]);
$settings = report_settings::get($id);
$canmanage = access::can_manage_report($report, (int) $USER->id);
// Hidden charts are seen only by people who manage the report.
$charts = chart_definition::get_for_report($id, $canmanage);

// One chart when the URL names it, otherwise all of them.
$current = null;
foreach ($charts as $chart) {
    if ((int) $chart->id === $chartid) {
        $current = $chart;
    }
}

// The links of this page keep the filters.
$baseurl->params($filters);
$url = $current ? new moodle_url($baseurl, ['chartid' => $current->id]) : $baseurl;
$PAGE->set_url($url);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title($reportname);
$PAGE->set_heading(format_string($course->fullname));


echo $OUTPUT->header();
echo $OUTPUT->heading($reportname);
if (trim($report->summary ?? '') !== '') {
    echo $OUTPUT->box(format_text($report->summary, $report->summaryformat ?? FORMAT_HTML, ['context' => $context]));
}

if ($filterform) {
    // Closed until it is in use.
    echo html_writer::tag('details',
        html_writer::tag('summary', get_string('filters', 'block_cr_extension'), ['class' => 'fw-bold mb-2']) .
        $filterform->render(),
        ['class' => 'border rounded p-3 mb-3'] + ($filters ? ['open' => 'open'] : []));
    if ($filters) {
        echo $OUTPUT->notification(get_string('filtered', 'block_cr_extension'), 'info', false);
    }
}

// Straight to a chart's settings, and back here afterwards.
$editlink = static fn(stdClass $chart): string => $canmanage ? html_writer::link(
    new moodle_url('/blocks/cr_extension/edit.php',
        ['reportid' => $id, 'id' => $chart->id, 'courseid' => $course->id, 'returnto' => 'view']),
    get_string('editchart', 'block_cr_extension'), ['class' => 'btn btn-outline-secondary btn-sm me-1']) : '';

// Charts. Inserted as built, never through format_text(), which strips canvas.
if ($charts && !$data->is_empty()) {
    if (count($charts) > 1) {
        $tabs = [new tabobject('all', $baseurl, get_string('allcharts', 'block_cr_extension'))];
        foreach ($charts as $chart) {
            $label = format_string($chart->name) . ($chart->visible ? '' : ' ' . get_string('hiddensuffix', 'block_cr_extension'));
            $tabs[] = new tabobject((string) $chart->id, new moodle_url($baseurl, ['chartid' => $chart->id]), $label);
        }
        echo $OUTPUT->tabtree($tabs, $current ? (string) $current->id : 'all');
    }
    foreach ($current ? [$current] : $charts as $chart) {
        if (!$chart->visible) {
            echo $OUTPUT->notification(get_string('charthidden', 'block_cr_extension', format_string($chart->name)), 'info', false);
        }
        try {
            echo chart_definition::render($chart, $data, $reportname, $editlink($chart));
        } catch (moodle_exception $e) {
            if ($canmanage) {
                echo $OUTPUT->notification(format_string($chart->name) . ': ' . s($e->getMessage()), 'warning', false) .
                    html_writer::div($editlink($chart), 'mb-3');
            }
        }
    }
    $PAGE->requires->js_call_amd('block_cr_extension/chartrenderer', 'initAll');
}

// Rows.
if ($data->is_empty()) {
    echo $OUTPUT->notification(get_string($filters ? 'nodatafiltered' : 'nodata', 'block_cr_extension'), 'info', false);
    // No chart is drawn, but the one asked for can still be edited.
    echo $current ? html_writer::div($editlink($current), 'mb-3') : '';
} else if ($settings->showtable) {
    echo \block_cr_extension\local\table_view::render($data, $context, $page * $perpage, $perpage);
    echo $OUTPUT->paging_bar(count($data->rows), $page, $perpage, $url);
    if ($data->truncated) {
        echo $OUTPUT->notification(get_string('truncated', 'block_cr_extension', data_provider::MAX_ROWS), 'warning', false);
    }
} else if (!$charts) {
    // Nothing would be shown at all.
    echo $OUTPUT->notification(get_string('nothingtoshow', 'block_cr_extension'), 'info', false);
}

$links = [html_writer::link(new moodle_url('/blocks/configurable_reports/viewreport.php',
    ['id' => $id, 'courseid' => $course->id] + $filters), get_string('viewincr', 'block_cr_extension'))];
if ($canmanage) {
    $links[] = html_writer::link(new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => $course->id]),
        get_string('managecharts', 'block_cr_extension'));
}
echo html_writer::tag('p', implode(' | ', $links), ['class' => 'mt-3']);

echo $OUTPUT->footer();
