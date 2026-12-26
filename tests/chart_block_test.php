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
 * Tests for what a one-chart block loads.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\chart_block
 */
#[CoversClass(\block_cr_extension\local\chart_block::class)]
final class chart_block_test extends \advanced_testcase {

    /**
     * A chart whose column is gone tells the report's manager so, escaped exactly once.
     */
    public function test_missing_column_message(): void {
        global $CFG, $DB, $OUTPUT, $PAGE;
        $this->resetAfterTest();
        // Configurable Reports 5.3.4 refuses to run SQL reports inside a transaction, such as PHPUnit's own.
        $this->preventResetByRollback();
        $this->setAdminUser();
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');
        $course = $this->getDataGenerator()->create_course();
        $PAGE->set_course($course);
        $reportid = (int) $DB->insert_record('block_configurable_reports', (object) [
            'courseid' => $course->id, 'ownerid' => get_admin()->id, 'visible' => 1, 'name' => 'R', 'summary' => '',
            'summaryformat' => FORMAT_HTML, 'type' => 'sql', 'pagination' => 0, 'export' => '', 'jsordering' => 0,
            'global' => 0, 'lastexecutiontime' => 0, 'cron' => 0, 'remote' => 0,
            'components' => cr_serialize(['customsql' => ['config' => (object) ['querysql' => 'SELECT 1 AS n']]]),
        ]);
        $chartid = chart_definition::save($reportid, 'bar', 'C', [
            'labelcol' => 'Q&A <b>', 'series' => [['column' => 'n', 'agg' => 'none', 'label' => '']],
        ]);

        // As in chart_ajax.php: this renderer discards notifications.
        $OUTPUT = new \core\output\core_renderer_ajax($PAGE, RENDERER_TARGET_AJAX);
        $result = chart_block::load($chartid, (int) $course->id, (int) get_admin()->id);

        $this->assertArrayHasKey('html', $result);
        $this->assertStringContainsString('Q&amp;A &lt;b&gt;', $result['html']);
        $this->assertStringNotContainsString('&amp;amp;', $result['html']);
        $this->assertStringNotContainsString('<b>', $result['html']);

        // Someone who may view the report but not manage it is told nothing: the block goes away.
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        assign_capability('block/configurable_reports:viewreports', CAP_ALLOW, $studentrole, \context_system::instance());
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        $this->assertTrue(chart_block::can_view(chart_definition::get($chartid), (int) $course->id, (int) $student->id));
        $this->assertSame(['hide' => true], chart_block::load($chartid, (int) $course->id, (int) $student->id));
    }
}
