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
 * Charts of the SQL reports in a course.
 *
 * Lists the reports the user may manage in Configurable Reports, with their
 * charts. Reports themselves are still created in Configurable Reports.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_cr_extension\local\access;
use block_cr_extension\local\chart_definition;

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');

$courseid = optional_param('courseid', SITEID, PARAM_INT);
$course = get_course($courseid);

if ((int) $course->id === (int) SITEID) {
    require_login();
} else {
    require_login($course);
}
$context = access::course_context((int) $course->id);
if (!access::can_manage_any($context)) {
    throw new required_capability_exception($context, 'block/configurable_reports:managereports', 'nopermissions', '');
}

$url = new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('managecharts', 'block_cr_extension'));
$PAGE->set_heading(format_string($course->fullname));

/**
 * Moodle's usual eye: shown -> "hide" icon, hidden -> "show" icon. The target page toggles with sesskey.
 *
 * @param moodle_url $url Page that takes show=0|1.
 * @param bool $visible
 * @return string
 */
function block_cr_extension_eye(moodle_url $url, bool $visible): string {
    global $OUTPUT;
    $url = new moodle_url($url, ['show' => $visible ? 0 : 1, 'sesskey' => sesskey()]);
    $icon = $visible ? new pix_icon('t/hide', get_string('hide')) : new pix_icon('t/show', get_string('show'));
    return $OUTPUT->action_icon($url, $icon);
}

// Only reports this user may manage, so hidden charts of other people's reports stay hidden.
$reports = array_filter(cr_get_my_reports((int) $course->id, (int) $USER->id, false),
    static fn($r) => $r->type === 'sql' && access::can_manage_report($r, (int) $USER->id));
$canmanagedashboards = access::can_manage_dashboards($context);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('managecharts', 'block_cr_extension'));

$crmanage = new moodle_url('/blocks/configurable_reports/managereport.php', ['courseid' => $course->id]);
$links = [html_writer::link($crmanage, get_string('managereportsincr', 'block_cr_extension'))];
if (get_config('block_cr_extension', 'showmigrate') !== '0') {
    $links[] = html_writer::link(new moodle_url('/blocks/cr_extension/migrate.php', ['courseid' => $course->id]),
        get_string('migrate', 'block_cr_extension'));
}
if (\block_cr_extension\local\report_copier::can_copy_into((int) $course->id)) {
    $links[] = html_writer::link(new moodle_url('/blocks/cr_extension/copy.php', ['courseid' => $course->id]),
        get_string('copyreports', 'block_cr_extension'));
}
echo html_writer::tag('p', implode(' | ', $links));

// Dashboards of this course (managereports only: they are not owned by anyone).
if ($canmanagedashboards) {
    echo $OUTPUT->heading(get_string('dashboards', 'block_cr_extension'), 3);
    $dashboards = \block_cr_extension\local\dashboard::get_for_course((int) $course->id, true);
    if ($dashboards) {
        $items = [];
        foreach ($dashboards as $dash) {
            $view = new moodle_url('/blocks/cr_extension/dashboard.php', ['id' => $dash->id]);
            $edit = new moodle_url('/blocks/cr_extension/dashboard_edit.php', ['courseid' => $course->id, 'id' => $dash->id]);
            $del = new moodle_url('/blocks/cr_extension/dashboard_edit.php', ['courseid' => $course->id, 'delete' => $dash->id]);
            $name = html_writer::link($view, format_string($dash->name, true, ['context' => $context]),
                $dash->visible ? [] : ['class' => 'dimmed_text']);
            $items[] = $name . ' ' .
                $OUTPUT->action_icon($view, new pix_icon('t/preview', get_string('viewdashboard', 'block_cr_extension'))) .
                block_cr_extension_eye(new moodle_url('/blocks/cr_extension/dashboard_edit.php',
                    ['courseid' => $course->id, 'id' => $dash->id]), (bool) $dash->visible) .
                $OUTPUT->action_icon($edit, new pix_icon('t/edit', get_string('edit'))) .
                $OUTPUT->action_icon($del, new pix_icon('t/delete', get_string('delete')));
        }
        echo html_writer::alist($items, ['class' => 'list-unstyled']);
    } else {
        echo html_writer::tag('p', get_string('nodashboards', 'block_cr_extension'), ['class' => 'text-muted']);
    }
    echo html_writer::tag('p', html_writer::link(
        new moodle_url('/blocks/cr_extension/dashboard_edit.php', ['courseid' => $course->id]),
        get_string('adddashboard', 'block_cr_extension'), ['class' => 'btn btn-secondary btn-sm']));
}

echo $OUTPUT->heading(get_string('reportsandcharts', 'block_cr_extension'), 3);

if (!$reports) {
    echo $OUTPUT->notification(get_string('noreports', 'block_cr_extension'), 'info', false);
    echo $OUTPUT->footer();
    die;
}

$table = new html_table();
$table->head = [
    get_string('report', 'block_cr_extension'),
    get_string('charts', 'block_cr_extension'),
    get_string('permissions', 'block_cr_extension'),
    get_string('actions'),
];
$table->attributes['class'] = 'generaltable';
$withoutcharts = 0;

foreach ($reports as $report) {
    $items = [];
    foreach (chart_definition::get_for_report((int) $report->id) as $chart) {
        $edit = new moodle_url('/blocks/cr_extension/edit.php',
            ['reportid' => $report->id, 'id' => $chart->id, 'courseid' => $course->id]);
        $delete = new moodle_url('/blocks/cr_extension/edit.php',
            ['reportid' => $report->id, 'delete' => $chart->id, 'courseid' => $course->id]);
        $viewchart = new moodle_url('/blocks/cr_extension/view.php',
            ['id' => $report->id, 'courseid' => $course->id, 'chartid' => $chart->id]);
        $chartname = html_writer::span(format_string($chart->name) . ' (' .
            get_string('chart_' . $chart->charttype, 'block_cr_extension') . ')', $chart->visible ? '' : 'dimmed_text');
        $items[] = $chartname . ' ' .
            $OUTPUT->action_icon($viewchart, new pix_icon('t/preview', get_string('viewchart', 'block_cr_extension'))) .
            block_cr_extension_eye(new moodle_url('/blocks/cr_extension/edit.php',
                ['reportid' => $report->id, 'id' => $chart->id, 'courseid' => $course->id]), (bool) $chart->visible) .
            $OUTPUT->action_icon($edit, new pix_icon('t/edit', get_string('edit'))) .
            $OUTPUT->action_icon($delete, new pix_icon('t/delete', get_string('delete')));
    }
    $charts = $items ? html_writer::alist($items, ['class' => 'list-unstyled mb-0']) :
        html_writer::span(get_string('nocharts', 'block_cr_extension'), 'text-muted');

    $add = new moodle_url('/blocks/cr_extension/edit.php', ['reportid' => $report->id, 'courseid' => $course->id]);
    $view = new moodle_url('/blocks/cr_extension/view.php', ['id' => $report->id, 'courseid' => $course->id]);
    $settings = new moodle_url('/blocks/cr_extension/report_settings.php', ['reportid' => $report->id, 'courseid' => $course->id]);
    $actions = html_writer::link($add, get_string('addchart', 'block_cr_extension'), ['class' => 'btn btn-secondary btn-sm me-1']) .
        html_writer::link($settings, get_string('displaysettings', 'block_cr_extension'), ['class' => 'btn btn-secondary btn-sm me-1']) .
        html_writer::link($view, get_string('viewallcharts', 'block_cr_extension'), ['class' => 'btn btn-secondary btn-sm']);

    // Hidden in Configurable Reports, where it is also shown again: not in the block's list, managers only.
    $name = format_string($report->name, true, ['context' => $context]);
    if (empty($report->visible)) {
        $name = html_writer::span($name . ' ' . get_string('hiddensuffix', 'block_cr_extension'), 'dimmed_text',
            ['title' => get_string('reporthidden', 'block_cr_extension')]);
    }
    // Who may view it: set in Configurable Reports, only shown here.
    $permissions = \block_cr_extension\local\permission_summary::render($report) .
        html_writer::link(new moodle_url('/blocks/configurable_reports/editcomp.php',
            ['id' => $report->id, 'comp' => 'permissions']), get_string('editpermissions', 'block_cr_extension'), ['class' => 'small']);
    $table->data[] = [$name, $charts, $permissions, $actions];
    $table->rowclasses[] = $items ? '' : 'cr-report-nocharts';
    $withoutcharts += $items ? 0 : 1;
}
echo html_writer::tag('p', get_string('permissions_desc', 'block_cr_extension'), ['class' => 'text-muted small']);
if ($withoutcharts && $withoutcharts < count($reports)) {
    // Only for this view of the page: the choice is not stored, and reloading shows everything again.
    echo html_writer::div(
        html_writer::empty_tag('input', ['type' => 'checkbox', 'id' => 'cr-hide-nocharts', 'class' => 'form-check-input',
            'autocomplete' => 'off']) .
        html_writer::label(get_string('hidenocharts', 'block_cr_extension', $withoutcharts), 'cr-hide-nocharts', true,
            ['class' => 'form-check-label']),
        'form-check mb-2');
    $PAGE->requires->js_amd_inline("
        const box = document.getElementById('cr-hide-nocharts');
        const apply = () => document.querySelectorAll('tr.cr-report-nocharts').forEach(row => {
            row.hidden = box.checked;
        });
        box.addEventListener('change', apply);
        apply();
    ");
}
echo html_writer::table($table);
echo $OUTPUT->footer();
