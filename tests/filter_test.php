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

namespace block_cr_extension;

use block_cr_extension\form\filter_form;
use block_cr_extension\local\data_provider;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the filters of the view page, against the installed Configurable Reports.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\form\filter_form
 * @covers     \block_cr_extension\local\data_provider
 */
#[CoversClass(\block_cr_extension\form\filter_form::class)]
#[CoversClass(\block_cr_extension\local\data_provider::class)]
final class filter_test extends \advanced_testcase {

    /** @var \stdClass Course of the report. */
    private \stdClass $course;

    /**
     * Two users and a course, on a page of the course.
     */
    protected function setUp(): void {
        global $CFG, $PAGE;
        parent::setUp();
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');
        $this->resetAfterTest();
        // Configurable Reports 5.3.4 refuses to run SQL reports inside a transaction, such as PHPUnit's own.
        $this->preventResetByRollback();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_user(['firstname' => 'Hanako', 'timecreated' => make_timestamp(2020, 5, 1)]);
        $this->getDataGenerator()->create_user(['firstname' => 'Taro', 'timecreated' => make_timestamp(2024, 5, 1)]);
        $PAGE->set_course($this->course);
        $PAGE->set_url('/blocks/cr_extension/view.php');
    }

    /**
     * Forget the request parameters.
     */
    protected function tearDown(): void {
        $_GET = [];
        parent::tearDown();
    }

    /**
     * A report on the two users, with a text and a period filter.
     *
     * @param bool $filters
     * @return int Report id.
     */
    private function create_report(bool $filters = true): int {
        global $DB, $USER;
        $components = ['customsql' => ['config' => (object) ['querysql' =>
            "SELECT u.firstname AS name FROM {user} u WHERE u.firstname IN ('Hanako', 'Taro')
             %%FILTER_SEARCHTEXT_name:u.firstname:~%%
             %%FILTER_STARTTIME:u.timecreated:>=%% %%FILTER_ENDTIME:u.timecreated:<=%%
             ORDER BY u.firstname"]]];
        if ($filters) {
            $components['filters'] = ['elements' => [
                ['id' => 'a', 'pluginname' => 'searchtext', 'pluginfullname' => 'Text', 'summary' => '',
                    'formdata' => (object) ['idnumber' => 'name', 'label' => 'Name']],
                ['id' => 'b', 'pluginname' => 'startendtime', 'pluginfullname' => 'Period', 'summary' => '',
                    'formdata' => (object) []],
            ]];
        }
        return (int) $DB->insert_record('block_configurable_reports', (object) [
            'courseid' => $this->course->id, 'ownerid' => $USER->id, 'visible' => 1, 'name' => 'R', 'summary' => '',
            'summaryformat' => FORMAT_HTML, 'type' => 'sql', 'pagination' => 0, 'export' => '', 'jsordering' => 0,
            'global' => 0, 'lastexecutiontime' => 0, 'cron' => 0, 'remote' => 0, 'components' => cr_serialize($components),
        ]);
    }

    /**
     * The report with its filters; skips the test where Configurable Reports would not apply them.
     *
     * @param int $id
     * @return \report_sql
     */
    private function filtered_report(int $id): \report_sql {
        $report = data_provider::get_filtered_report($id, (int) $this->course->id, (int) get_admin()->id);
        if (!data_provider::has_sql_filters()) {
            $this->assertNull($report);
            $this->markTestSkipped('This version of Configurable Reports has no filters for prepare_sql().');
        }
        $this->assertNotNull($report);
        return $report;
    }

    /**
     * A date as the date selector sends it.
     *
     * @param int $year
     * @return array
     */
    private function date(int $year): array {
        return ['day' => 1, 'month' => 1, 'year' => $year, 'hour' => 0, 'minute' => 0];
    }

    /**
     * The values of the request narrow the rows down; quotes in them stay part of the text.
     */
    public function test_values_reach_the_query(): void {
        $id = $this->create_report();
        $this->filtered_report($id);
        $names = fn(): array => array_column(
            data_provider::get_dataset($id, (int) $this->course->id, (int) get_admin()->id)->rows, 'name');

        $this->assertSame(['Hanako', 'Taro'], $names());
        $_GET = ['filter_searchtext_name' => 'hana'];
        $this->assertSame(['Hanako'], $names());
        $_GET = ['filter_starttime' => $this->date(2023), 'filter_endtime' => $this->date(2025)];
        $this->assertSame(['Taro'], $names());
        $_GET['filter_searchtext_name'] = 'hana';
        $this->assertSame([], $names());
        $_GET = ['filter_searchtext_name' => "' OR 1=1 --"];
        $this->assertSame([], $names());
    }

    /**
     * The form has the report's filters and reports the ones in use; the period counts only when asked for.
     */
    public function test_form(): void {
        $id = $this->create_report();
        $report = $this->filtered_report($id);
        $form = fn(): filter_form => new filter_form(new \moodle_url('/blocks/cr_extension/view.php'),
            ['report' => $report, 'id' => $id, 'courseid' => $this->course->id, 'chartid' => 0], 'get');

        $this->assertSame([], $form()->get_filter_params());
        $html = $form()->render();
        $this->assertStringContainsString('name="filter_searchtext_name"', $html);
        $this->assertStringContainsString('name="filter_starttime[year]"', $html);
        $this->assertStringNotContainsString(get_string('clearfilters', 'block_cr_extension'), $html);

        $_GET = ['filter_searchtext_name' => 'a"b', 'filter_starttime' => $this->date(2023),
            'filter_endtime' => $this->date(2025)];
        $this->assertSame($_GET, $form()->get_filter_params());
        $this->assertSame(['filter_searchtext_name' => 'a"b'], $form()->get_submitted_filters());
        $html = $form()->render();
        $this->assertStringContainsString('value="a&quot;b"', $html);
        $this->assertMatchesRegularExpression('~<option value="2023"\s+selected~', $html);
        $this->assertStringContainsString(get_string('clearfilters', 'block_cr_extension'), $html);

        $_GET['useperiod'] = 1;
        $filters = $form()->get_submitted_filters();
        $this->assertCount(3, $filters);
        // The dates survive in the URL that view.php redirects to and builds its links with.
        parse_str(parse_url((new \moodle_url('/blocks/cr_extension/view.php', $filters))->out(false), PHP_URL_QUERY), $query);
        $this->assertEquals($filters, $query);
    }

    /**
     * No form for a report without filters, or for someone who may not view the report.
     */
    public function test_no_form(): void {
        global $DB;
        $this->filtered_report($this->create_report());
        $this->assertNull(data_provider::get_filtered_report($this->create_report(false), (int) $this->course->id,
            (int) get_admin()->id));
        // Hidden in Configurable Reports: managers only.
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $hidden = $this->create_report();
        $DB->set_field('block_configurable_reports', 'visible', 0, ['id' => $hidden]);
        $this->assertNull(data_provider::get_filtered_report($hidden, (int) $this->course->id, (int) $student->id));
    }
}
