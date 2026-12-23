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

use block_cr_extension\local\cleanup;

/**
 * Event observers: forget charts and dashboards whose report or course was deleted.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {

    /**
     * A course was deleted: remove its dashboards.
     *
     * @param \core\event\course_deleted $event
     * @return void
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        cleanup::course_deleted((int) $event->objectid);
    }

    /**
     * A Configurable Reports report was deleted (5.3.3 and later): remove its charts and settings.
     *
     * @param \core\event\base $event \block_configurable_reports\event\report_deleted
     * @return void
     */
    public static function report_deleted(\core\event\base $event): void {
        cleanup::report_deleted((int) $event->objectid);
    }
}
