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
 * Tests for the order of the "copy reports from" course pull-down.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\course_picker
 */
#[CoversClass(\block_cr_extension\local\course_picker::class)]
final class course_picker_test extends \basic_testcase {

    /**
     * Year notations are removed for comparison, and the latest year is found.
     */
    public function test_base_name_and_year(): void {
        $this->assertSame('内科学', course_picker::base_name('内科学 2026'));
        $this->assertSame('内科学', course_picker::base_name('内科学（2026年度）'));
        $this->assertSame('内科学', course_picker::base_name('2025_内科学'));
        $this->assertSame('anatomy i', course_picker::base_name('Anatomy I (2027)'));
        $this->assertSame(2026, course_picker::year('内科学 2026年度'));
        $this->assertSame(2027, course_picker::year('2025-2027 Seminar'));
        $this->assertSame(0, course_picker::year('内科学'));
    }

    /**
     * Same course in other years first (newest first), then the same category, then the rest.
     */
    public function test_options_order(): void {
        $c = static fn($id, $full, $short, $cat) => (object) [
            'id' => $id, 'fullname' => $full, 'shortname' => $short, 'category' => $cat, 'reports' => 1,
        ];
        $dest = (object) ['fullname' => '内科学 2027', 'shortname' => 'NAI2027', 'category' => 1];
        $courses = [
            $c(10, '外科学 2027', 'GE2027', 2),
            $c(11, '内科学 2025', 'NAI2025', 3),
            $c(12, '小児科学 2027', 'SHO2027', 1),
            $c(13, '内科学 2026', 'NAI2026', 1),
            $c(14, '眼科学 2027', 'GAN2027', 1),
        ];
        $options = course_picker::options($courses, $dest, [1 => 'M4', 2 => 'M5', 3 => 'Old'], '[同名]', '{$a} 件');
        $this->assertSame([13, 11, 12, 14, 10], array_keys($options));
        $this->assertStringStartsWith('[同名] M4 / 内科学 2026 (NAI2026)', $options[13]);
        $this->assertStringEndsWith('— 1 件', $options[10]);
    }
}
