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

use block_cr_extension\local\chart_definition;
use block_cr_extension\local\dashboard;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the list the block shows.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension
 */
#[CoversClass(\block_cr_extension::class)]
final class block_list_test extends \advanced_testcase {

    /**
     * A report with one chart.
     *
     * @param int $courseid
     * @param string $name
     * @param bool $visible Shown in Configurable Reports.
     * @param bool $chartvisible
     * @return void
     */
    private function create_report(int $courseid, string $name, bool $visible, bool $chartvisible): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');
        $reportid = (int) $DB->insert_record('block_configurable_reports', (object) [
            'courseid' => $courseid, 'ownerid' => get_admin()->id, 'visible' => (int) $visible, 'name' => $name,
            'summary' => '', 'summaryformat' => FORMAT_HTML, 'type' => 'sql', 'pagination' => 0, 'export' => '',
            'jsordering' => 0, 'global' => 0, 'lastexecutiontime' => 0, 'cron' => 0, 'remote' => 0,
            'components' => cr_serialize(['customsql' => ['config' => (object) ['querysql' => 'SELECT 1 AS n']]]),
        ]);
        chart_definition::save($reportid, 'bar', 'Chart', [], 0, $chartvisible);
    }

    /**
     * The block's text on a course page, for the current user.
     *
     * @param \stdClass $course
     * @return string
     */
    private function block_text(\stdClass $course): string {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/cr_extension/block_cr_extension.php');
        $page = new \moodle_page();
        $page->set_course($course);
        $block = new \block_cr_extension();
        $block->page = $page;
        return $block->get_content()->text;
    }

    /**
     * Hidden things are not listed, not even for an administrator.
     */
    public function test_hidden_items_are_not_listed(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $this->create_report((int) $course->id, 'Hidden report', false, true);
        $this->create_report((int) $course->id, 'Hidden chart only', true, false);
        dashboard::save((int) $course->id, 'Hidden dashboard', false, ['rows' => []]);

        // Nothing is shown yet: managers are told where the hidden ones are.
        $text = $this->block_text($course);
        $this->assertStringContainsString(get_string('nothinglisted', 'block_cr_extension'), $text);

        $this->create_report((int) $course->id, 'Shown report', true, true);
        dashboard::save((int) $course->id, 'Shown dashboard', true, ['rows' => []]);
        $text = $this->block_text($course);
        $this->assertStringContainsString('Shown report', $text);
        $this->assertStringContainsString('Shown dashboard', $text);
        $this->assertStringNotContainsString('Hidden', $text);
    }
}
