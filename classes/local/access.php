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

namespace block_cr_extension\local;

use context;
use context_course;
use context_system;
use stdClass;

/**
 * Who may manage charts: the same people who may manage the report in
 * Configurable Reports (managereports, or manageownreports for their own reports).
 *
 * No capability of its own, so chart editing never grants more than report editing.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access {

    /**
     * Context of a course id (system for the site).
     *
     * @param int $courseid
     * @return context
     */
    public static function course_context(int $courseid): context {
        return $courseid === SITEID ? context_system::instance() : context_course::instance($courseid);
    }

    /**
     * Whether the user may manage reports at all in this context.
     *
     * @param context $context
     * @return bool
     */
    public static function can_manage_any(context $context): bool {
        return has_capability('block/configurable_reports:managereports', $context)
            || has_capability('block/configurable_reports:manageownreports', $context);
    }

    /**
     * Whether the user may manage this report's charts.
     *
     * @param stdClass $report Row of block_configurable_reports.
     * @param int $userid
     * @return bool
     */
    public static function can_manage_report(stdClass $report, int $userid): bool {
        $context = self::course_context((int) $report->courseid);
        if (has_capability('block/configurable_reports:managereports', $context, $userid)) {
            return true;
        }
        return has_capability('block/configurable_reports:manageownreports', $context, $userid)
            && (int) $report->ownerid === $userid;
    }

    /**
     * Load a report and require the right to manage it.
     *
     * @param int $reportid
     * @return stdClass
     * @throws \moodle_exception
     */
    public static function require_manage_report(int $reportid): stdClass {
        global $DB, $USER;
        $report = $DB->get_record('block_configurable_reports', ['id' => $reportid, 'type' => 'sql'], '*', MUST_EXIST);
        if (!self::can_manage_report($report, (int) $USER->id)) {
            throw new \required_capability_exception(self::course_context((int) $report->courseid),
                'block/configurable_reports:managereports', 'nopermissions', '');
        }
        return $report;
    }
}
