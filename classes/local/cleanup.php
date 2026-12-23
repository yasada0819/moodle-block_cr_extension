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

/**
 * Removes rows that point to reports or courses that no longer exist.
 *
 * Charts and display settings hang on Configurable Reports reports by reportid, and dashboards
 * on courses by courseid, but neither of those belongs to this plugin. Configurable Reports
 * 5.3.3 announces a deleted report (observer.php), but 5.2 does not, and neither announces
 * the reports it removes with a deleted course; the scheduled task catches whatever is left.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup {

    /**
     * Forget a deleted report: its charts and its display settings.
     *
     * @param int $reportid
     * @return void
     */
    public static function report_deleted(int $reportid): void {
        global $DB;
        $DB->delete_records(chart_definition::TABLE, ['reportid' => $reportid]);
        $DB->delete_records(report_settings::TABLE, ['reportid' => $reportid]);
    }

    /**
     * Forget a deleted course's dashboards.
     *
     * @param int $courseid
     * @return void
     */
    public static function course_deleted(int $courseid): void {
        global $DB;
        $DB->delete_records(dashboard::TABLE, ['courseid' => $courseid]);
    }

    /**
     * Remove every chart, display setting and dashboard whose report or course is gone.
     *
     * @return array Rows removed: ['charts' => int, 'settings' => int, 'dashboards' => int]
     */
    public static function orphans(): array {
        global $DB;
        $report = "SELECT 1 FROM {block_configurable_reports} r WHERE r.id = t.reportid";
        $course = "SELECT 1 FROM {course} c WHERE c.id = t.courseid";
        $removed = [];
        foreach ([
            'charts' => [chart_definition::TABLE, $report],
            'settings' => [report_settings::TABLE, $report],
            'dashboards' => [dashboard::TABLE, $course],
        ] as $key => [$table, $exists]) {
            $ids = $DB->get_fieldset_sql("SELECT t.id FROM {{$table}} t WHERE NOT EXISTS ($exists)");
            if ($ids) {
                $DB->delete_records_list($table, 'id', $ids);
            }
            $removed[$key] = count($ids);
        }
        return $removed;
    }
}
