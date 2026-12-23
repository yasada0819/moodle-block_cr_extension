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
 * Tests for copying reports between courses.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\report_copier
 */
#[CoversClass(\block_cr_extension\local\report_copier::class)]
final class report_copier_test extends \advanced_testcase {

    /**
     * A Configurable Reports SQL report.
     *
     * @param int $courseid
     * @param string $sql
     * @return \stdClass
     */
    private function create_report(int $courseid, string $sql): \stdClass {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');
        $report = (object) [
            'courseid' => $courseid, 'ownerid' => $USER->id, 'visible' => 1, 'name' => 'R', 'summary' => '',
            'summaryformat' => FORMAT_HTML, 'type' => 'sql', 'pagination' => 0, 'export' => '', 'jsordering' => 0,
            'global' => 0, 'lastexecutiontime' => 0, 'cron' => 0, 'remote' => 0,
            'components' => cr_serialize(['customsql' => ['config' => (object) ['querysql' => $sql]]]),
        ];
        $report->id = $DB->insert_record('block_configurable_reports', $report);
        return $report;
    }

    /**
     * A report whose SQL changes data is not copied, and nothing is logged.
     */
    public function test_unsafe_sql_is_not_copied(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $source = $this->getDataGenerator()->create_course();
        $dest = $this->getDataGenerator()->create_course();
        $report = $this->create_report((int) $source->id, "UPDATE {course} SET fullname = 'x'");
        $hidden = $this->create_report((int) $source->id, "SELECT '--'; DELETE FROM {user}");

        $this->assertTrue(report_copier::has_unsafe_sql($report));
        $this->assertTrue(report_copier::has_unsafe_sql($hidden));

        $sink = $this->redirectEvents();
        $this->assertSame(report_copier::SKIPPED_SQL, report_copier::copy((int) $report->id, (int) $dest->id,
            (int) get_admin()->id));
        $this->assertSame(report_copier::SKIPPED_SQL, report_copier::copy((int) $hidden->id, (int) $dest->id,
            (int) get_admin()->id));
        $this->assertSame(0, $sink->count());
        $sink->close();
        $this->assertFalse($DB->record_exists('block_configurable_reports', ['courseid' => $dest->id]));
    }

    /**
     * Copying an SQL report needs the right to write SQL reports in the destination, as in
     * Configurable Reports; managing reports there is not enough.
     */
    public function test_sql_report_needs_managesqlreports(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $source = $gen->create_course();
        $dest = $gen->create_course();
        $user = $gen->create_user();
        $roleid = $gen->create_role(['shortname' => 'crmanager']);
        assign_capability('block/configurable_reports:managereports', CAP_ALLOW, $roleid, \context_system::instance());
        $gen->role_assign($roleid, $user->id, \context_course::instance($source->id)->id);
        $gen->role_assign($roleid, $user->id, \context_course::instance($dest->id)->id);
        $this->setUser($user);
        $report = $this->create_report((int) $source->id, 'SELECT 1 AS a');

        $this->assertFalse(report_copier::can_create_type($report, (int) $dest->id));
        $this->assertSame(report_copier::SKIPPED_SQLCAPABILITY,
            report_copier::copy((int) $report->id, (int) $dest->id, (int) $user->id));
        $this->assertFalse($DB->record_exists('block_configurable_reports', ['courseid' => $dest->id]));

        assign_capability('block/configurable_reports:managesqlreports', CAP_ALLOW, $roleid, \context_system::instance());
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertTrue(report_copier::can_create_type($report, (int) $dest->id));
        $this->assertSame(report_copier::COPIED, report_copier::copy((int) $report->id, (int) $dest->id, (int) $user->id));
    }

    /**
     * A read-only report is copied, even with SQL words inside its strings.
     */
    public function test_read_only_sql_is_copied(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $source = $this->getDataGenerator()->create_course();
        $dest = $this->getDataGenerator()->create_course();
        $report = $this->create_report((int) $source->id,
            "SELECT COUNT(1) AS n FROM {logstore_standard_log} l WHERE l.action = 'update' AND l.courseid = %%COURSEID%%");

        $this->assertFalse(report_copier::has_unsafe_sql($report));
        $this->assertSame(report_copier::COPIED, report_copier::copy((int) $report->id, (int) $dest->id,
            (int) get_admin()->id));
        $this->assertTrue($DB->record_exists('block_configurable_reports', ['courseid' => $dest->id]));
    }
}
