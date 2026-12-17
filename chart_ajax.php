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
 * One chart of a block in "single chart" mode, as JSON: {"html": "<html>"} or {"hide": true}.
 *
 * Called by chartblock.js after the page has loaded, so the report's SQL does not hold
 * up the page. The block already checked that the viewer may see the chart, but
 * everything is checked again here; nothing is cached between requests.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_cr_extension\local\access;
use block_cr_extension\local\chart_block;

define('AJAX_SCRIPT', true);

require(__DIR__ . '/../../config.php');

$chartid = required_param('chartid', PARAM_INT);
$courseid = required_param('courseid', PARAM_INT);

// The course of the page showing the block: it is what %%COURSEID%% stands for.
$course = get_course($courseid);
if ((int) $course->id === (int) SITEID) {
    require_login();
} else {
    require_login($course);
}
require_sesskey();

// format_text() and the chart renderer need a page context.
$PAGE->set_context(access::course_context((int) $course->id));
$PAGE->set_url(new moodle_url('/blocks/cr_extension/chart_ajax.php', ['chartid' => $chartid, 'courseid' => $courseid]));

echo json_encode(chart_block::load($chartid, (int) $course->id, (int) $USER->id), JSON_UNESCAPED_UNICODE);
