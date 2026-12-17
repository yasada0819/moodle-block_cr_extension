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
 * Cells of one report on a dashboard, as JSON: {"cells": {"0-1": "<html>"}, "hide": ["1-0"]}.
 *
 * Called by dashboard.js once per report. The report's permission check runs here for
 * every call; nothing is cached between requests.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_cr_extension\local\access;
use block_cr_extension\local\dashboard;
use block_cr_extension\local\dashboard_view;

define('AJAX_SCRIPT', true);

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$reportid = required_param('reportid', PARAM_INT);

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
require_sesskey();
if (!dashboard::can_view($dash)) {
    throw new required_capability_exception(access::course_context((int) $course->id),
        'block/configurable_reports:managereports', 'nopermissions', '');
}

// format_text() and the chart renderer need a page context.
$PAGE->set_context(access::course_context((int) $course->id));
$PAGE->set_url(new moodle_url('/blocks/cr_extension/dashboard_ajax.php', ['id' => $id, 'reportid' => $reportid]));

echo json_encode(dashboard_view::report_cells($dash, $reportid, (int) $USER->id), JSON_UNESCAPED_UNICODE);
