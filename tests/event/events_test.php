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

namespace block_cr_extension\event;

use PHPUnit\Framework\Attributes\CoversClass;
use block_cr_extension\local\chart_definition;
use block_cr_extension\local\dashboard;
use block_cr_extension\local\legacy_migrator;
use block_cr_extension\local\report_copier;

/**
 * Tests that every change made through this plugin is logged.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\event\chart_created
 * @covers     \block_cr_extension\event\chart_updated
 * @covers     \block_cr_extension\event\chart_deleted
 * @covers     \block_cr_extension\event\dashboard_created
 * @covers     \block_cr_extension\event\dashboard_updated
 * @covers     \block_cr_extension\event\dashboard_deleted
 * @covers     \block_cr_extension\event\report_copied
 */
#[CoversClass(\block_cr_extension\event\chart_created::class)]
#[CoversClass(\block_cr_extension\event\chart_updated::class)]
#[CoversClass(\block_cr_extension\event\chart_deleted::class)]
#[CoversClass(\block_cr_extension\event\dashboard_created::class)]
#[CoversClass(\block_cr_extension\event\dashboard_updated::class)]
#[CoversClass(\block_cr_extension\event\dashboard_deleted::class)]
#[CoversClass(\block_cr_extension\event\report_copied::class)]
final class events_test extends \advanced_testcase {

    /**
     * A Configurable Reports SQL report in a course.
     *
     * @param int $courseid
     * @param string $sql
     * @return \stdClass
     */
    private function create_report(int $courseid, string $sql = 'SELECT 1 AS a'): \stdClass {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');
        $components = ['customsql' => ['config' => (object) ['querysql' => $sql, 'courseid' => $courseid]]];
        $report = (object) [
            'courseid' => $courseid,
            'ownerid' => $USER->id,
            'visible' => 1,
            'name' => 'Report',
            'summary' => '',
            'summaryformat' => FORMAT_HTML,
            'type' => 'sql',
            'pagination' => 0,
            'components' => cr_serialize($components),
            'export' => '',
            'jsordering' => 0,
            'global' => 0,
            'lastexecutiontime' => 0,
            'cron' => 0,
            'remote' => 0,
        ];
        $report->id = $DB->insert_record('block_configurable_reports', $report);
        return $report;
    }

    /**
     * Creating, editing, hiding and deleting a chart.
     */
    public function test_chart_events(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $report = $this->create_report((int) $course->id);
        $context = \context_course::instance($course->id);

        $sink = $this->redirectEvents();
        $id = chart_definition::save((int) $report->id, 'bar', 'Bars', ['labelcol' => 'a']);
        chart_definition::save((int) $report->id, 'bar', 'Bars 2', ['labelcol' => 'a'], $id);
        chart_definition::set_visible($id, false);
        chart_definition::delete($id);
        chart_definition::delete($id);
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(4, $events, 'deleting a missing chart logs nothing');
        [$created, $updated, $hidden, $deleted] = $events;
        $this->assertInstanceOf(chart_created::class, $created);
        $this->assertInstanceOf(chart_updated::class, $updated);
        $this->assertInstanceOf(chart_updated::class, $hidden);
        $this->assertInstanceOf(chart_deleted::class, $deleted);
        foreach ($events as $event) {
            $this->assertSame($id, (int) $event->objectid);
            $this->assertEquals($context, $event->get_context());
            $this->assertSame((int) $report->id, $event->other['reportid']);
            $this->assertNotEmpty($event->get_description());
            $this->assertEventContextNotUsed($event);
        }
        $this->assertSame('Bars 2', $updated->other['name']);
        $this->assertSame(1, $updated->other['visible']);
        $this->assertSame(0, $hidden->other['visible']);
        $this->assertSame('c', $created->crud);
        $this->assertSame('d', $deleted->crud);
        $this->assertNull($deleted->get_url());
        $this->assertArrayNotHasKey('legacyelement', $created->other);
    }

    /**
     * A chart made from a legacy plot records the element it came from.
     */
    public function test_migrated_chart_records_its_source(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $report = $this->create_report((int) $course->id);

        $sink = $this->redirectEvents();
        chart_definition::save((int) $report->id, 'bar', 'Old', [legacy_migrator::SOURCE_KEY => 'abc123']);
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(1, $events);
        $this->assertSame('abc123', $events[0]->other['legacyelement']);
    }

    /**
     * Charts of site reports are logged in the system context.
     */
    public function test_site_report_chart_context(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $report = $this->create_report(SITEID);

        $sink = $this->redirectEvents();
        chart_definition::save((int) $report->id, 'pie', 'Pie', []);
        $events = $sink->get_events();
        $sink->close();

        $this->assertEquals(\context_system::instance(), $events[0]->get_context());
    }

    /**
     * Creating, editing, hiding and deleting a dashboard.
     */
    public function test_dashboard_events(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);

        $sink = $this->redirectEvents();
        $id = dashboard::save((int) $course->id, 'Board', true, ['rows' => []]);
        dashboard::save((int) $course->id, 'Board 2', true, ['rows' => []], $id);
        dashboard::set_visible($id, false);
        dashboard::delete($id);
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(4, $events);
        $this->assertInstanceOf(dashboard_created::class, $events[0]);
        $this->assertInstanceOf(dashboard_updated::class, $events[1]);
        $this->assertInstanceOf(dashboard_updated::class, $events[2]);
        $this->assertInstanceOf(dashboard_deleted::class, $events[3]);
        $this->assertSame(0, $events[2]->other['visible']);
        foreach ($events as $event) {
            $this->assertSame($id, (int) $event->objectid);
            $this->assertEquals($context, $event->get_context());
            $this->assertEventContextNotUsed($event);
        }
    }

    /**
     * Copying a report with charts logs one report_copied and no chart_created.
     */
    public function test_report_copied(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $source = $this->getDataGenerator()->create_course();
        $dest = $this->getDataGenerator()->create_course();
        $report = $this->create_report((int) $source->id);
        chart_definition::save((int) $report->id, 'bar', 'One', []);
        chart_definition::save((int) $report->id, 'line', 'Two', []);

        $sink = $this->redirectEvents();
        $result = report_copier::copy((int) $report->id, (int) $dest->id, (int) get_admin()->id);
        // Configurable Reports 5.3.3 also gets its own report_created for the copy.
        $events = array_values(array_filter($sink->get_events(),
            static fn($e) => strpos(get_class($e), 'block_cr_extension\\') === 0));
        $crcreated = array_filter($sink->get_events(),
            static fn($e) => get_class($e) === 'block_configurable_reports\\event\\report_created');
        $sink->close();

        $this->assertSame(report_copier::COPIED, $result);
        $this->assertCount(1, $events, 'one report_copied, no chart_created');
        $this->assertCount(class_exists('\\block_configurable_reports\\event\\report_created') ? 1 : 0, $crcreated);
        $event = reset($events);
        $this->assertInstanceOf(report_copied::class, $event);
        $this->assertEquals(\context_course::instance($dest->id), $event->get_context());
        $this->assertSame((int) $report->id, $event->other['sourcereportid']);
        $this->assertSame((int) $source->id, $event->other['sourcecourseid']);
        $newreport = $DB->get_record('block_configurable_reports', ['id' => $event->objectid], '*', MUST_EXIST);
        $this->assertSame((int) $dest->id, (int) $newreport->courseid);
        $this->assertCount(2, chart_definition::get_for_report((int) $newreport->id));
        $this->assertEventContextNotUsed($event);
    }
}
