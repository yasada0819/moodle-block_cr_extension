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
 * Tests for migrating a legacy plot into a chart, with a real report.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\legacy_migrator
 */
#[CoversClass(\block_cr_extension\local\legacy_migrator::class)]
final class legacy_migration_test extends \advanced_testcase {

    /**
     * The chart name is stored as plain text (it is escaped when shown), and a plot is migrated once.
     */
    public function test_migrated_name_is_plain_text(): void {
        global $CFG, $DB, $PAGE;
        $this->resetAfterTest();
        // Configurable Reports 5.3.4 refuses to run SQL reports inside a transaction, such as PHPUnit's own.
        $this->preventResetByRollback();
        $this->setAdminUser();
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');
        $course = $this->getDataGenerator()->create_course();
        $PAGE->set_course($course);
        $components = [
            'customsql' => ['config' => (object) ['querysql' => "SELECT 'x' AS grade, 1 AS n"]],
            'plot' => ['elements' => [[
                'id' => 'p1', 'pluginname' => 'pie', 'formdata' => (object) ['areaname' => '0', 'areavalue' => '1'],
            ]]],
        ];
        $reportid = (int) $DB->insert_record('block_configurable_reports', (object) [
            'courseid' => $course->id, 'ownerid' => get_admin()->id, 'visible' => 1, 'name' => 'Q&A <b>',
            'summary' => '', 'summaryformat' => FORMAT_HTML, 'type' => 'sql', 'pagination' => 0, 'export' => '',
            'jsordering' => 0, 'global' => 0, 'lastexecutiontime' => 0, 'cron' => 0, 'remote' => 0,
            'components' => cr_serialize($components),
        ]);

        $this->assertTrue(legacy_migrator::migrate($reportid, 'p1', (int) $course->id, (int) get_admin()->id));
        $this->assertFalse(legacy_migrator::migrate($reportid, 'p1', (int) $course->id, (int) get_admin()->id),
            'a plot is migrated once');

        $charts = array_values(chart_definition::get_for_report($reportid));
        $this->assertCount(1, $charts);
        $this->assertStringStartsWith('Q&A <b>', $charts[0]->name);
        $this->assertStringNotContainsString('&amp;', $charts[0]->name);
    }

    /**
     * The upgrade restores the names of charts migrated before 0.12.3, and only those.
     */
    public function test_upgrade_restores_migrated_names(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        // Configurable Reports 5.3.4 refuses to run SQL reports inside a transaction, such as PHPUnit's own.
        $this->preventResetByRollback();
        $this->setAdminUser();
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/blocks/cr_extension/db/upgrade.php');
        $migrated = chart_definition::save(1, 'bar', 'Q&amp;A (Bar)', [legacy_migrator::SOURCE_KEY => 'p1'], 0, true, false);
        $plain = chart_definition::save(1, 'bar', 'Sales (Bar)', [legacy_migrator::SOURCE_KEY => 'p2'], 0, true, false);
        $own = chart_definition::save(1, 'bar', 'About &amp; in HTML', [], 0, true, false);

        set_config('version', 2026121704, 'block_cr_extension');
        $this->assertTrue(xmldb_block_cr_extension_upgrade(2026121704));

        $names = $DB->get_records_menu(chart_definition::TABLE, null, '', 'id, name');
        $this->assertSame('Q&A (Bar)', $names[$migrated]);
        $this->assertSame('Sales (Bar)', $names[$plain]);
        $this->assertSame('About &amp; in HTML', $names[$own]);
    }
}
