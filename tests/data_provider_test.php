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
 * Tests for running a report through Configurable Reports.
 *
 * Runs against the installed Configurable Reports, so the differences between its
 * versions (prepare_sql() returns a string in 5.2 and [$sql, $params] in 5.3.3) are covered.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\data_provider
 */
#[CoversClass(\block_cr_extension\local\data_provider::class)]
final class data_provider_test extends \advanced_testcase {

    /**
     * A Configurable Reports SQL report.
     *
     * @param int $courseid
     * @param string $sql
     * @param bool $global
     * @return int Report id.
     */
    private function create_report(int $courseid, string $sql, bool $global = false): int {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');
        return (int) $DB->insert_record('block_configurable_reports', (object) [
            'courseid' => $courseid, 'ownerid' => $USER->id, 'visible' => 1, 'name' => 'R', 'summary' => '',
            'summaryformat' => FORMAT_HTML, 'type' => 'sql', 'pagination' => 0, 'export' => '', 'jsordering' => 0,
            'global' => $global ? 1 : 0, 'lastexecutiontime' => 0, 'cron' => 0, 'remote' => 0,
            'components' => cr_serialize(['customsql' => ['config' => (object) ['querysql' => $sql]]]),
        ]);
    }

    /**
     * Be on a page of this course, as require_login($course) makes it on real pages:
     * Configurable Reports fills %%COURSEID%% from $COURSE.
     *
     * @param \stdClass $course
     */
    private function on_course_page(\stdClass $course): void {
        global $PAGE;
        $PAGE->set_course($course);
    }

    /**
     * A report runs and its rows come back keyed by column, with %%COURSEID%% filled in.
     */
    public function test_get_dataset(): void {
        $this->resetAfterTest();
        // Configurable Reports 5.3.4 refuses to run SQL reports inside a transaction, such as PHPUnit's own.
        $this->preventResetByRollback();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $this->on_course_page($course);
        $id = $this->create_report((int) $course->id,
            'SELECT c.id AS cid, c.shortname AS sn FROM {course} c WHERE c.id = %%COURSEID%%');

        $data = data_provider::get_dataset($id, (int) $course->id, (int) get_admin()->id);
        $this->assertSame(['cid', 'sn'], $data->columns);
        $this->assertCount(1, $data->rows);
        $this->assertEquals($course->id, $data->rows[0]['cid']);
        $this->assertSame($course->shortname, $data->rows[0]['sn']);
        $this->assertTrue(data_provider::can_view_report($id, (int) $course->id, (int) get_admin()->id));
    }

    /**
     * A global report takes the course it is viewed from.
     */
    public function test_global_report_takes_the_viewing_course(): void {
        $this->resetAfterTest();
        // Configurable Reports 5.3.4 refuses to run SQL reports inside a transaction, such as PHPUnit's own.
        $this->preventResetByRollback();
        $this->setAdminUser();
        $home = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $id = $this->create_report((int) $home->id, 'SELECT %%COURSEID%% AS cid', true);
        $this->on_course_page($other);

        $data = data_provider::get_dataset($id, (int) $other->id, (int) get_admin()->id);
        $this->assertEquals($other->id, $data->rows[0]['cid']);
    }

    /**
     * A course report is not available from another course, with or without running it.
     */
    public function test_out_of_scope(): void {
        $this->resetAfterTest();
        // Configurable Reports 5.3.4 refuses to run SQL reports inside a transaction, such as PHPUnit's own.
        $this->preventResetByRollback();
        $this->setAdminUser();
        $home = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $id = $this->create_report((int) $home->id, 'SELECT 1 AS a');

        $this->assertFalse(data_provider::can_view_report($id, (int) $other->id, (int) get_admin()->id));
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('reportnotavailable', 'block_cr_extension'));
        data_provider::get_dataset($id, (int) $other->id, (int) get_admin()->id);
    }

    /**
     * Statements other than SELECT / WITH never run, even for an admin.
     */
    public function test_write_statement_refused(): void {
        global $DB;
        $this->resetAfterTest();
        // Configurable Reports 5.3.4 refuses to run SQL reports inside a transaction, such as PHPUnit's own.
        $this->preventResetByRollback();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $id = $this->create_report((int) $course->id, "UPDATE {course} SET fullname = 'x' WHERE id = %%COURSEID%%");

        try {
            data_provider::get_dataset($id, (int) $course->id, (int) get_admin()->id);
            $this->fail('A write statement must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('querynotallowed', $e->errorcode);
        }
        $this->assertSame($course->fullname, $DB->get_field('course', 'fullname', ['id' => $course->id]));
    }
}
