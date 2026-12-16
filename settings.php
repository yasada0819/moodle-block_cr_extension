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

/**
 * Site administration: the block's settings (Plugins > Blocks), and a link to the site-level
 * charts and dashboards (Reports).
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('reports', new admin_externalpage(
    'block_cr_extension_site',
    get_string('sitemanage', 'block_cr_extension'),
    new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => SITEID]),
    'block/configurable_reports:managereports'
));

if ($ADMIN->fulltree) {
    // Once every legacy chart is migrated, the migration page can be switched off.
    $settings->add(new admin_setting_configcheckbox('block_cr_extension/showmigrate',
        get_string('showmigrate', 'block_cr_extension'),
        get_string('showmigrate_desc', 'block_cr_extension'), 1));
}
