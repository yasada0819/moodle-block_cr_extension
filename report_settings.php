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
 * Display settings of a report on the CRE view page.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_cr_extension\form\report_settings_form;
use block_cr_extension\local\access;
use block_cr_extension\local\report_settings;

require(__DIR__ . '/../../config.php');

$reportid = required_param('reportid', PARAM_INT);

require_login();
$report = access::require_manage_report($reportid);
$courseid = optional_param('courseid', (int) $report->courseid, PARAM_INT);
if (empty($report->global)) {
    $courseid = (int) $report->courseid;
}
$course = get_course($courseid);
if ((int) $course->id !== SITEID) {
    require_login($course);
}
$context = access::course_context((int) $course->id);

$manageurl = new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => $course->id]);
$PAGE->set_url(new moodle_url('/blocks/cr_extension/report_settings.php', ['reportid' => $reportid, 'courseid' => $course->id]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('displaysettings', 'block_cr_extension'));
$PAGE->set_heading(format_string($course->fullname));

$form = new report_settings_form(null, ['reportid' => $reportid, 'courseid' => (int) $course->id]);
if ($form->is_cancelled()) {
    redirect($manageurl);
}
if ($data = $form->get_data()) {
    report_settings::save($reportid, $data->viewmode, !empty($data->showtable));
    redirect($manageurl, get_string('settingssaved', 'block_cr_extension'), null, \core\output\notification::NOTIFY_SUCCESS);
}
$settings = report_settings::get($reportid);
$form->set_data(['viewmode' => $settings->viewmode, 'showtable' => $settings->showtable ? 1 : 0]);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('displaysettings', 'block_cr_extension') . ': ' . format_string($report->name));
$form->display();
echo $OUTPUT->footer();
