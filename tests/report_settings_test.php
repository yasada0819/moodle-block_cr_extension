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
 * Tests for the display settings of a report.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\report_settings
 */
#[CoversClass(\block_cr_extension\local\report_settings::class)]
final class report_settings_test extends \advanced_testcase {

    /**
     * The table of rows is off until it is switched on, and a copied report keeps the choice.
     */
    public function test_table_is_off_by_default(): void {
        $this->resetAfterTest();
        $this->assertFalse(report_settings::get(1)->showtable);

        report_settings::save(1, true);
        $this->assertTrue(report_settings::get(1)->showtable);
        report_settings::copy(1, 2);
        $this->assertTrue(report_settings::get(2)->showtable);

        report_settings::save(1, false);
        $this->assertFalse(report_settings::get(1)->showtable);
    }
}
