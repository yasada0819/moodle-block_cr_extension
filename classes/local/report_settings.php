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

use stdClass;

/**
 * Display settings of a report on the CRE view page.
 *
 * A report without a row uses the defaults: all charts on one page, table shown.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_settings {

    /** @var string Table name. */
    public const TABLE = 'block_cr_extension_report';

    /** @var string Every chart on one page. */
    public const VIEW_ALL = 'all';
    /** @var string One chart at a time, with tabs. */
    public const VIEW_SINGLE = 'single';

    /**
     * Settings of a report, with defaults filled in.
     *
     * @param int $reportid
     * @return stdClass viewmode, showtable
     */
    public static function get(int $reportid): stdClass {
        global $DB;
        $record = $DB->get_record(self::TABLE, ['reportid' => $reportid]);
        return (object) [
            'viewmode' => ($record->viewmode ?? '') === self::VIEW_SINGLE ? self::VIEW_SINGLE : self::VIEW_ALL,
            'showtable' => $record ? (bool) $record->showtable : true,
        ];
    }

    /**
     * Save the settings of a report.
     *
     * @param int $reportid
     * @param string $viewmode
     * @param bool $showtable
     * @return void
     */
    public static function save(int $reportid, string $viewmode, bool $showtable): void {
        global $DB;
        $record = (object) [
            'reportid' => $reportid,
            'viewmode' => $viewmode === self::VIEW_SINGLE ? self::VIEW_SINGLE : self::VIEW_ALL,
            'showtable' => $showtable ? 1 : 0,
            'timemodified' => time(),
        ];
        if ($id = $DB->get_field(self::TABLE, 'id', ['reportid' => $reportid])) {
            $record->id = $id;
            $DB->update_record(self::TABLE, $record);
        } else {
            $DB->insert_record(self::TABLE, $record);
        }
    }

    /**
     * Copy the settings of one report to another (when the report is copied).
     *
     * @param int $fromreportid
     * @param int $toreportid
     * @return void
     */
    public static function copy(int $fromreportid, int $toreportid): void {
        global $DB;
        if ($DB->record_exists(self::TABLE, ['reportid' => $fromreportid])) {
            $settings = self::get($fromreportid);
            self::save($toreportid, $settings->viewmode, $settings->showtable);
        }
    }
}
