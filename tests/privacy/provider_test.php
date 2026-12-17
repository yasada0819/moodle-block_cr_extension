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

namespace block_cr_extension\privacy;

use PHPUnit\Framework\Attributes\CoversClass;
use block_cr_extension\local\chart_definition;
use block_cr_extension\local\dashboard;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

/**
 * Tests for the privacy provider: the only personal data is usermodified on charts and dashboards.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\privacy\provider
 */
#[CoversClass(\block_cr_extension\privacy\provider::class)]
final class provider_test extends provider_testcase {

    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $user;

    /** @var \stdClass */
    private $other;

    /** @var int */
    private $chartid;

    /** @var int */
    private $dashid;

    #[\Override]
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->user = $this->getDataGenerator()->create_user();
        $this->other = $this->getDataGenerator()->create_user();
        $reportid = $DB->insert_record('block_configurable_reports', (object) [
            'courseid' => $this->course->id, 'ownerid' => $this->user->id, 'visible' => 1, 'name' => 'R',
            'summaryformat' => 0, 'type' => 'sql', 'global' => 0, 'lastexecutiontime' => 0, 'cron' => 0,
        ]);
        $this->setUser($this->user);
        $this->chartid = chart_definition::save($reportid, 'bar', 'Mine', []);
        $this->dashid = dashboard::save((int) $this->course->id, 'My board', true, ['rows' => []]);
        $this->setUser($this->other);
        chart_definition::save($reportid, 'pie', 'Theirs', []);
        $this->setUser(null);
    }

    /**
     * Metadata names both tables.
     */
    public function test_get_metadata(): void {
        $items = provider::get_metadata(new \core_privacy\local\metadata\collection('block_cr_extension'))
            ->get_collection();
        $this->assertCount(2, $items);
    }

    /**
     * The course is found for the user, and both users are found in it.
     */
    public function test_contexts_and_users(): void {
        $context = \context_course::instance($this->course->id);
        $contextids = provider::get_contexts_for_userid((int) $this->user->id)->get_contextids();
        $this->assertSame([(int) $context->id], array_map('intval', $contextids));

        $userlist = new userlist($context, 'block_cr_extension');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([(int) $this->user->id, (int) $this->other->id], $userlist->get_userids());
    }

    /**
     * Export lists the user's chart and dashboard only.
     */
    public function test_export_user_data(): void {
        $context = \context_course::instance($this->course->id);
        $this->export_context_data_for_user((int) $this->user->id, $context, 'block_cr_extension');
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'block_cr_extension')]);
        $this->assertSame(['Mine'], array_column($data->charts, 'name'));
        $this->assertSame(['My board'], array_column($data->dashboards, 'name'));
    }

    /**
     * Deleting for one user anonymises only that user's rows; nothing is deleted.
     */
    public function test_delete_data_for_user(): void {
        global $DB;
        $context = \context_course::instance($this->course->id);
        provider::delete_data_for_user(new approved_contextlist($this->user, 'block_cr_extension', [$context->id]));
        $this->assertSame(0, (int) $DB->get_field('block_cr_extension_chart', 'usermodified', ['id' => $this->chartid]));
        $this->assertSame(0, (int) $DB->get_field('block_cr_extension_dash', 'usermodified', ['id' => $this->dashid]));
        $this->assertTrue($DB->record_exists('block_cr_extension_chart', ['usermodified' => $this->other->id]));
        $this->assertSame(2, $DB->count_records('block_cr_extension_chart'));
    }

    /**
     * Deleting for a user list and for the whole context.
     */
    public function test_delete_for_users_and_context(): void {
        global $DB;
        $context = \context_course::instance($this->course->id);
        provider::delete_data_for_users(new approved_userlist($context, 'block_cr_extension', [(int) $this->other->id]));
        $this->assertFalse($DB->record_exists('block_cr_extension_chart', ['usermodified' => $this->other->id]));
        $this->assertTrue($DB->record_exists('block_cr_extension_chart', ['usermodified' => $this->user->id]));

        provider::delete_data_for_all_users_in_context($context);
        $this->assertSame(2, $DB->count_records('block_cr_extension_chart', ['usermodified' => 0]));
        $this->assertSame(1, $DB->count_records('block_cr_extension_dash', ['usermodified' => 0]));
    }
}
