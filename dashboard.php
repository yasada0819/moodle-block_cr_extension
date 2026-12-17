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
 * View a dashboard. The cells are filled by dashboard.js, one report at a time.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_cr_extension\local\access;
use block_cr_extension\local\dashboard;
use block_cr_extension\local\dashboard_view;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);

$dash = dashboard::get($id);
if (!$dash) {
    throw new moodle_exception('invalidrecord', 'error');
}
$course = get_course((int) $dash->courseid);
if ((int) $course->id === (int) SITEID) {
    require_login();
} else {
    require_login($course);
}
$context = access::course_context((int) $course->id);
if (!dashboard::can_view($dash)) {
    throw new required_capability_exception($context, 'block/configurable_reports:managereports', 'nopermissions', '');
}

$name = format_string($dash->name, true, ['context' => $context]);
$PAGE->set_url(new moodle_url('/blocks/cr_extension/dashboard.php', ['id' => $id]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title($name);
$PAGE->set_heading(format_string($course->fullname));

echo $OUTPUT->header();
echo $OUTPUT->heading($name);
if (empty($dash->visible)) {
    echo $OUTPUT->notification(get_string('dashboardhidden', 'block_cr_extension'), 'info', false);
}
echo dashboard_view::skeleton($dash);
if (access::can_manage_dashboards($context)) {
    $edit = new moodle_url('/blocks/cr_extension/dashboard_edit.php', ['id' => $id, 'courseid' => $course->id]);
    $manage = new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => $course->id]);
    echo html_writer::tag('p', html_writer::link($edit, get_string('editdashboard', 'block_cr_extension')) . ' | ' .
        html_writer::link($manage, get_string('managecharts', 'block_cr_extension')), ['class' => 'mt-3']);
}
echo $OUTPUT->footer();
