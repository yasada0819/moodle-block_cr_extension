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

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for removing charts, settings and dashboards whose report or course is gone.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\cleanup
 * @covers     \block_cr_extension\observer
 * @covers     \block_cr_extension\task\cleanup_orphans
 */
#[CoversClass(\block_cr_extension\local\cleanup::class)]
#[CoversClass(\block_cr_extension\observer::class)]
#[CoversClass(\block_cr_extension\task\cleanup_orphans::class)]
final class cleanup_test extends \advanced_testcase {

    /**
     * A report with a chart and display settings, in a course.
     *
     * @param int $courseid
     * @return int Report id.
     */
    private function report_with_chart(int $courseid): int {
        global $DB;
        $reportid = (int) $DB->insert_record('block_configurable_reports', (object) [
            'courseid' => $courseid, 'ownerid' => get_admin()->id, 'visible' => 1, 'name' => 'R',
            'summaryformat' => 0, 'type' => 'sql', 'global' => 0, 'lastexecutiontime' => 0, 'cron' => 0,
        ]);
        chart_definition::save($reportid, 'bar', 'C', []);
        report_settings::save($reportid, false);
        return $reportid;
    }

    /**
     * The task removes rows of reports and courses that no longer exist, and nothing else.
     */
    public function test_orphans(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $keep = $this->getDataGenerator()->create_course();
        $kept = $this->report_with_chart((int) $keep->id);
        $gone = $this->report_with_chart((int) $keep->id);
        dashboard::save((int) $keep->id, 'Kept', true, ['rows' => []]);
        // A dashboard of a course that is gone (written directly: save() needs the course's context).
        $DB->insert_record(dashboard::TABLE, (object) ['courseid' => 999999, 'name' => 'Orphan', 'visible' => 1,
            'layout' => '{"rows":[]}', 'usermodified' => 0, 'timecreated' => time(), 'timemodified' => time()]);
        $DB->delete_records('block_configurable_reports', ['id' => $gone]);

        $this->assertSame(['charts' => 1, 'settings' => 1, 'dashboards' => 1], cleanup::orphans());
        $this->assertTrue($DB->record_exists(chart_definition::TABLE, ['reportid' => $kept]));
        $this->assertTrue($DB->record_exists(report_settings::TABLE, ['reportid' => $kept]));
        $this->assertFalse($DB->record_exists(chart_definition::TABLE, ['reportid' => $gone]));
        $this->assertSame(['Kept'], array_values($DB->get_fieldset_select(dashboard::TABLE, 'name', '1 = 1')));
        $this->assertSame(['charts' => 0, 'settings' => 0, 'dashboards' => 0], cleanup::orphans());

        $task = new \block_cr_extension\task\cleanup_orphans();
        $this->expectOutputRegex('~removed 0 chart~');
        $task->execute();
    }

    /**
     * Deleting a course removes its dashboards straight away.
     */
    public function test_course_deleted(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        dashboard::save((int) $course->id, 'A', true, ['rows' => []]);
        dashboard::save((int) $other->id, 'B', true, ['rows' => []]);

        delete_course($course, false);

        $this->assertFalse($DB->record_exists(dashboard::TABLE, ['courseid' => $course->id]));
        $this->assertTrue($DB->record_exists(dashboard::TABLE, ['courseid' => $other->id]));
    }

    /**
     * Configurable Reports' report_deleted event (5.3.3 and later) removes the report's charts.
     */
    public function test_report_deleted_event(): void {
        global $DB;
        if (!class_exists('\block_configurable_reports\event\report_deleted')) {
            $this->markTestSkipped('This Configurable Reports has no report_deleted event; the task covers it.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $reportid = $this->report_with_chart((int) $course->id);
        $report = $DB->get_record('block_configurable_reports', ['id' => $reportid]);

        $DB->delete_records('block_configurable_reports', ['id' => $reportid]);
        \block_configurable_reports\event\report_deleted::create_from_report($report)->trigger();

        $this->assertFalse($DB->record_exists(chart_definition::TABLE, ['reportid' => $reportid]));
        $this->assertFalse($DB->record_exists(report_settings::TABLE, ['reportid' => $reportid]));
    }
}
