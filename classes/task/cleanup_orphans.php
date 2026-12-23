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

namespace block_cr_extension\task;

use block_cr_extension\local\cleanup;

/**
 * Daily removal of charts, display settings and dashboards whose report or course is gone.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup_orphans extends \core\task\scheduled_task {

    #[\Override]
    public function get_name() {
        return get_string('taskcleanuporphans', 'block_cr_extension');
    }

    #[\Override]
    public function execute() {
        $removed = cleanup::orphans();
        mtrace("block_cr_extension: removed {$removed['charts']} chart(s), {$removed['settings']} display setting(s), " .
            "{$removed['dashboards']} dashboard(s).");
    }
}
