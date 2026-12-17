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
 * Base of the chart events. The context is the course of the chart's report (system for site reports).
 *
 * @property-read array $other {
 *      - int reportid: Configurable Reports report the chart belongs to.
 *      - string charttype
 *      - string name
 * }
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class chart_base extends \core\event\base {

    #[\Override]
    protected function init() {
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'block_cr_extension_chart';
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/blocks/cr_extension/view.php',
            ['id' => $this->other['reportid'], 'courseid' => $this->courseid ?: SITEID, 'chartid' => $this->objectid]);
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['reportid'])) {
            throw new \coding_exception("The 'reportid' value must be set in other.");
        }
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'block_cr_extension_chart', 'restore' => \core\event\base::NOT_MAPPED];
    }

    #[\Override]
    public static function get_other_mapping() {
        return false;
    }
}
