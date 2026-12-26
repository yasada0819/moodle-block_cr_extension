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
 * Tests for describing who may view a report.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\permission_summary
 */
#[CoversClass(\block_cr_extension\local\permission_summary::class)]
final class permission_summary_test extends \advanced_testcase {

    /**
     * A report (not saved) with these permissions.
     *
     * @param int $courseid
     * @param array $elements pluginname => form data
     * @param string|null $condition
     * @return \stdClass
     */
    private function report(int $courseid, array $elements, ?string $condition = null): \stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');
        $permissions = ['elements' => []];
        foreach ($elements as $plugin => $data) {
            $permissions['elements'][] = ['id' => $plugin, 'pluginname' => $plugin, 'pluginfullname' => 'Stored ' . $plugin,
                'summary' => 'Stored summary', 'formdata' => (object) $data];
        }
        if ($condition !== null) {
            $permissions['config'] = (object) ['conditionexpr' => $condition];
        }
        return (object) ['id' => 1, 'courseid' => $courseid, 'type' => 'sql', 'ownerid' => 0, 'visible' => 1, 'global' => 0,
            'components' => cr_serialize(['permissions' => $permissions])];
    }

    /**
     * Without permissions, Configurable Reports falls back to a capability.
     */
    public function test_not_set(): void {
        $this->resetAfterTest();
        $result = permission_summary::describe($this->report(SITEID, []));
        $this->assertSame([], $result['rules']);
        $this->assertSame(permission_summary::NOTE_DEFAULT, $result['note']);
    }

    /**
     * Permissions are worded for the report's own course, not from the stored summary.
     */
    public function test_rules_and_condition(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Anatomy 2026']);
        $student = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        $elements = ['roleincourse' => ['roleid' => $student], 'puserfield' => ['field' => 'city', 'value' => '<i>X</i>']];

        $result = permission_summary::describe($this->report((int) $course->id, $elements, 'c1 and c2'));
        $this->assertStringContainsString('student', $result['rules'][0]['summary']);
        $this->assertStringContainsString('Anatomy 2026', $result['rules'][0]['summary']);
        $this->assertStringNotContainsString('Stored', $result['rules'][0]['name']);
        $this->assertSame('c1 and c2', $result['condition']);
        $this->assertNull($result['note']);

        $html = permission_summary::render($this->report((int) $course->id, $elements, 'c1 and c2'));
        $this->assertStringContainsString('c2: ', $html);
        $this->assertStringContainsString('c1 and c2', $html);
        $this->assertStringNotContainsString('<i>', $html);

        // Two permissions and nothing to combine them: Configurable Reports lets nobody through.
        $result = permission_summary::describe($this->report((int) $course->id, $elements));
        $this->assertSame(permission_summary::NOTE_NOCONDITION, $result['note']);
    }

    /**
     * A permission type that is not installed is named from what was stored, with a warning.
     */
    public function test_missing_plugin(): void {
        $this->resetAfterTest();
        foreach (['nosuchplugin', '../../filters/courses'] as $plugin) {
            $result = permission_summary::describe($this->report(SITEID, [$plugin => []]));
            $this->assertTrue($result['rules'][0]['missing']);
            $this->assertSame('Stored summary', $result['rules'][0]['summary']);
            $this->assertSame(permission_summary::NOTE_MISSING, $result['note']);
        }
    }
}
