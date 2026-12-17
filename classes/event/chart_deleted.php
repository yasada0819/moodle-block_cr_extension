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
 * A chart was deleted.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class chart_deleted extends chart_base {

    #[\Override]
    protected function init() {
        parent::init();
        $this->data['crud'] = 'd';
    }

    #[\Override]
    public static function get_name() {
        return get_string('eventchartdeleted', 'block_cr_extension');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '{$this->userid}' " .
            "deleted the chart with id '{$this->objectid}' of the report with id '{$this->other['reportid']}'.";
    }

    #[\Override]
    public function get_url() {
        return null;
    }
}
