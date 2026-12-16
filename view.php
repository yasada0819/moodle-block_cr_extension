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
if ((int) $course->id === SITEID) {
    require_login();
} else {
    require_login($course);
}
$context = access::course_context((int) $course->id);

// Permission check, SQL preparation and execution all happen here.
$data = data_provider::get_dataset($id, (int) $course->id, (int) $USER->id);
$reportname = format_string($report->name, true, ['context' => $context]);
$settings = report_settings::get($id);
$charts = chart_definition::get_for_report($id);

// One chart when the URL names it, otherwise all of them.
$current = null;
foreach ($charts as $chart) {
    if ((int) $chart->id === $chartid) {
        $current = $chart;
    }
}

$baseurl = new moodle_url('/blocks/cr_extension/view.php', ['id' => $id, 'courseid' => $course->id]);
$url = $current ? new moodle_url($baseurl, ['chartid' => $current->id]) : $baseurl;
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title($reportname);
$PAGE->set_heading(format_string($course->fullname));

$canmanage = access::can_manage_report($report, (int) $USER->id);

echo $OUTPUT->header();
echo $OUTPUT->heading($reportname);
if (trim($report->summary ?? '') !== '') {
    echo $OUTPUT->box(format_text($report->summary, $report->summaryformat ?? FORMAT_HTML, ['context' => $context]));
}

// Charts. Inserted as built, never through format_text(), which strips canvas.
if ($charts && !$data->is_empty()) {
    if (count($charts) > 1) {
        $tabs = [new tabobject('all', $baseurl, get_string('allcharts', 'block_cr_extension'))];
        foreach ($charts as $chart) {
            $tabs[] = new tabobject((string) $chart->id, new moodle_url($baseurl, ['chartid' => $chart->id]),
                format_string($chart->name));
        }
        echo $OUTPUT->tabtree($tabs, $current ? (string) $current->id : 'all');
    }
    foreach ($current ? [$current] : $charts as $chart) {
        try {
            echo chart_definition::render($chart, $data, $reportname);
        } catch (moodle_exception $e) {
            if ($canmanage) {
                echo $OUTPUT->notification(format_string($chart->name) . ': ' . $e->getMessage(), 'warning', false);
            }
        }
    }
    $PAGE->requires->js_call_amd('block_cr_extension/chartrenderer', 'initAll');
}

// Rows.
if ($data->is_empty()) {
    echo $OUTPUT->notification(get_string('nodata', 'block_cr_extension'), 'info', false);
} else if ($settings->showtable) {
    // Cells go through format_text() like in Configurable Reports, so links built in SQL still work.
    $table = new html_table();
    $table->head = array_map('s', $data->columns);
    $table->attributes['class'] = 'generaltable mt-3';
    foreach (array_slice($data->rows, $page * $perpage, $perpage) as $row) {
        $cells = [];
        foreach ($data->columns as $column) {
            $cells[] = format_text((string) ($row[$column] ?? ''), FORMAT_HTML, ['para' => false, 'context' => $context]);
        }
        $table->data[] = $cells;
    }
    echo html_writer::table($table);
    echo $OUTPUT->paging_bar(count($data->rows), $page, $perpage, $url);
    if ($data->truncated) {
        echo $OUTPUT->notification(get_string('truncated', 'block_cr_extension', data_provider::MAX_ROWS), 'warning', false);
    }
} else if (!$charts) {
    // Nothing would be shown at all.
    echo $OUTPUT->notification(get_string('nothingtoshow', 'block_cr_extension'), 'info', false);
}

$links = [html_writer::link(new moodle_url('/blocks/configurable_reports/viewreport.php',
    ['id' => $id, 'courseid' => $course->id]), get_string('viewincr', 'block_cr_extension'))];
if ($canmanage) {
    $links[] = html_writer::link(new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => $course->id]),
        get_string('managecharts', 'block_cr_extension'));
}
echo html_writer::tag('p', implode(' | ', $links), ['class' => 'mt-3']);

echo $OUTPUT->footer();
