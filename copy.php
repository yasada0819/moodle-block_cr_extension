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
 * Copy reports from another course into this course.
 *
 * The destination is always the course this page is opened from (the course
 * of the CRE block). Only the source is chosen: course first, then reports.
 * Two plain forms, no AJAX.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_cr_extension\local\access;
use block_cr_extension\local\report_copier;

require(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$fromcourseid = optional_param('fromcourseid', 0, PARAM_INT);

$course = get_course($courseid);
if ((int) $course->id === (int) SITEID) {
    require_login();
} else {
    require_login($course);
}
$context = access::course_context((int) $course->id);
require_capability('block/configurable_reports:managereports', $context);

$url = new moodle_url('/blocks/cr_extension/copy.php', ['courseid' => $course->id]);
$manageurl = new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('copyreports', 'block_cr_extension'));
$PAGE->set_heading(format_string($course->fullname));

// Copy.
if (optional_param('docopy', 0, PARAM_BOOL)) {
    require_sesskey();
    $reportids = optional_param_array('reportids', [], PARAM_INT);
    $results = [report_copier::COPIED => 0, report_copier::SKIPPED_ACCESS => 0, report_copier::SKIPPED_COMPONENTS => 0,
        report_copier::SKIPPED_SQL => 0, report_copier::SKIPPED_SQLCAPABILITY => 0];
    foreach ($reportids as $reportid) {
        $results[report_copier::copy((int) $reportid, (int) $course->id, (int) $USER->id)]++;
    }
    if ($results[report_copier::COPIED]) {
        \core\notification::success(get_string('copiedn', 'block_cr_extension', $results[report_copier::COPIED]));
    } else {
        \core\notification::warning(get_string('copiednone', 'block_cr_extension'));
    }
    if ($results[report_copier::SKIPPED_COMPONENTS]) {
        \core\notification::warning(get_string('skippedcomponents', 'block_cr_extension',
            $results[report_copier::SKIPPED_COMPONENTS]));
    }
    if ($results[report_copier::SKIPPED_SQLCAPABILITY]) {
        \core\notification::warning(get_string('skippedsqlcapability', 'block_cr_extension',
            $results[report_copier::SKIPPED_SQLCAPABILITY]));
    }
    if ($results[report_copier::SKIPPED_SQL]) {
        \core\notification::warning(get_string('skippedsql', 'block_cr_extension', $results[report_copier::SKIPPED_SQL]));
    }
    redirect($manageurl);
}

$courses = report_copier::source_courses((int) $course->id, (int) $USER->id);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('copyreports', 'block_cr_extension'));
echo html_writer::tag('p', get_string('copyreports_desc', 'block_cr_extension', format_string($course->fullname)));

if (!$courses) {
    echo $OUTPUT->notification(get_string('nosourcecourses', 'block_cr_extension'), 'info', false);
    echo html_writer::tag('p', html_writer::link($manageurl, get_string('back')));
    echo $OUTPUT->footer();
    die;
}

// Step 1: source course, in a pull-down you can type into (same course in other years first).
$picker = new \block_cr_extension\form\source_course_form($url, ['courseid' => (int) $course->id, 'courses' => $courses],
    'get');
$picker->set_data(['fromcourseid' => isset($courses[$fromcourseid]) ? $fromcourseid : 0]);
$picker->display();

// Step 2: reports of that course.
if (isset($courses[$fromcourseid])) {
    $reports = report_copier::source_reports($fromcourseid, (int) $USER->id);
    $sourcecontext = access::course_context($fromcourseid);

    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false), 'class' => 'mt-3']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'docopy', 'value' => 1]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'fromcourseid', 'value' => $fromcourseid]);

    $table = new html_table();
    $table->head = ['', get_string('report', 'block_cr_extension'), get_string('type', 'block_cr_extension'),
        get_string('visible')];
    $table->attributes['class'] = 'generaltable';
    foreach ($reports as $report) {
        // Reports this user may not copy here cannot be chosen (copy() refuses them too):
        // SQL reports without the right to write SQL here, and SQL that is not read-only.
        $reason = null;
        if (!report_copier::can_create_type($report, (int) $course->id)) {
            $reason = 'notcopyablesqlcapability';
        } else if (report_copier::has_unsafe_sql($report)) {
            $reason = 'notcopyablesql';
        }
        $checkbox = html_writer::checkbox('reportids[]', $report->id, false, '',
            ['id' => 'report' . $report->id] + ($reason ? ['disabled' => 'disabled'] : []));
        $name = html_writer::label(format_string($report->name, true, ['context' => $sourcecontext]), 'report' . $report->id);
        if ($reason) {
            $name .= html_writer::div(get_string($reason, 'block_cr_extension'), 'small text-muted');
        }
        $table->data[] = [$checkbox, $name, s($report->type), $report->visible ? get_string('yes') : get_string('no')];
    }
    echo html_writer::table($table);
    echo html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-primary',
        'value' => get_string('copyselected', 'block_cr_extension')]);
    echo ' ' . html_writer::link($manageurl, get_string('cancel'), ['class' => 'btn btn-secondary']);
    echo html_writer::end_tag('form');
}

echo $OUTPUT->footer();
