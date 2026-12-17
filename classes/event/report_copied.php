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

/**
 * A Configurable Reports report was copied into another course, with its charts.
 *
 * One event per report: the charts copied with it get no chart_created events.
 * The context is the destination course; the object is the new report.
 *
 * @property-read array $other {
 *      - int sourcereportid
 *      - int sourcecourseid
 * }
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_copied extends \core\event\base {

    #[\Override]
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'block_configurable_reports';
    }

    #[\Override]
    public static function get_name() {
        return get_string('eventreportcopied', 'block_cr_extension');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '{$this->userid}' " .
            "copied the report with id '{$this->other['sourcereportid']}' " .
            "from the course with id '{$this->other['sourcecourseid']}' as the report with id '{$this->objectid}'.";
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/blocks/cr_extension/view.php',
            ['id' => $this->objectid, 'courseid' => $this->courseid ?: SITEID]);
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        foreach (['sourcereportid', 'sourcecourseid'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'block_configurable_reports', 'restore' => \core\event\base::NOT_MAPPED];
    }

    #[\Override]
    public static function get_other_mapping() {
        return false;
    }
}
