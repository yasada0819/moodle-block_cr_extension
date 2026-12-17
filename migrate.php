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
 * Migrate legacy plots of this course's reports into CRE charts.
 *
 * Lists the plots stored inside the SQL reports the user may manage, with what each
 * becomes. Selected plots are copied as CRE charts; the plots themselves stay in
 * Configurable Reports. Plain form, no AJAX.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_cr_extension\local\access;
use block_cr_extension\local\legacy_migrator;

require(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);

// Switched off in Site administration once every legacy chart is migrated.
if (get_config('block_cr_extension', 'showmigrate') === '0') {
    throw new moodle_exception('migratedisabled', 'block_cr_extension');
}
$course = get_course($courseid);
if ((int) $course->id === (int) SITEID) {
    require_login();
} else {
    require_login($course);
}
$context = access::course_context((int) $course->id);
if (!access::can_manage_any($context)) {
    throw new required_capability_exception($context, 'block/configurable_reports:managereports', 'nopermissions', '');
}

$url = new moodle_url('/blocks/cr_extension/migrate.php', ['courseid' => $course->id]);
$manageurl = new moodle_url('/blocks/cr_extension/manage.php', ['courseid' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('migrate', 'block_cr_extension'));
$PAGE->set_heading(format_string($course->fullname));

// Migrate the selected plots ("reportid:elementid"). Each one is converted again on the server.
if (optional_param('domigrate', 0, PARAM_BOOL)) {
    require_sesskey();
    $count = 0;
    foreach (optional_param_array('plots', [], PARAM_RAW_TRIMMED) as $value) {
        if (!preg_match('~^(\d+):([A-Za-z0-9_\-]+)$~', $value, $m)) {
            continue;
        }
        if (legacy_migrator::migrate((int) $m[1], $m[2], (int) $course->id, (int) $USER->id)) {
            $count++;
        }
    }
    if ($count) {
        \core\notification::success(get_string('migratedn', 'block_cr_extension', $count));
    } else {
        \core\notification::warning(get_string('migratednone', 'block_cr_extension'));
    }
    redirect($manageurl);
}

$items = legacy_migrator::find((int) $course->id, (int) $USER->id);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('migrate', 'block_cr_extension'));
echo html_writer::tag('p', get_string('migrate_desc', 'block_cr_extension'));

if (!$items) {
    echo $OUTPUT->notification(get_string('nolegacyplots', 'block_cr_extension'), 'info', false);
    echo html_writer::tag('p', html_writer::link($manageurl, get_string('back')));
    echo $OUTPUT->footer();
    die;
}

$table = new html_table();
$table->head = ['', get_string('report', 'block_cr_extension'), get_string('legacyplot', 'block_cr_extension'),
    get_string('migrateto', 'block_cr_extension')];
$table->attributes['class'] = 'generaltable';
$table->size = ['2em', '28%', '30%', ''];

foreach ($items as $item) {
    $report = $item['report'];
    $element = $item['element'];
    $plan = $item['plan'];
    $value = $report->id . ':' . ($element['id'] ?? '');
    $checkboxid = 'plot-' . preg_replace('~[^A-Za-z0-9_\-]~', '', $value);

    $plugin = s((string) ($element['pluginname'] ?? '?'));
    $summary = trim(strip_tags((string) ($element['summary'] ?? '')));
    $legacy = $plugin . ($summary !== '' ? html_writer::div(s(shorten_text($summary, 80)), 'small text-muted') : '');

    if ($plan['error'] !== null) {
        [$key, $param] = $plan['error'];
        $message = $key === 'columnmissing' && $param === '—' ?
            get_string('migrate_nocolumn', 'block_cr_extension') :
            get_string('migrate_' . $key, 'block_cr_extension', s($param));
        $target = html_writer::span(get_string('migrate_cannot', 'block_cr_extension', $message), 'text-danger small');
        $checkbox = html_writer::checkbox('plots[]', $value, false, '', ['id' => $checkboxid, 'disabled' => 'disabled']);
    } else {
        $target = get_string('chart_' . $plan['charttype'], 'block_cr_extension');
        if (!empty($plan['config']['tilecol'])) {
            $target .= ' + ' . get_string('tiles', 'block_cr_extension');
        }
        foreach ($plan['notes'] as $note) {
            $target .= html_writer::div(get_string($note, 'block_cr_extension'), 'small text-warning');
        }
        if ($item['migrated']) {
            $target .= ' ' . html_writer::span(get_string('migrated', 'block_cr_extension'), 'badge bg-success');
        }
        $checkbox = html_writer::checkbox('plots[]', $value, !$item['migrated'], '', ['id' => $checkboxid]);
    }
    $table->data[] = [
        $checkbox,
        html_writer::label(format_string($report->name, true, ['context' => $context]), $checkboxid),
        $legacy,
        $target,
    ];
}

echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'domigrate', 'value' => 1]);
echo html_writer::table($table);
echo html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-primary',
    'value' => get_string('migrateselected', 'block_cr_extension')]);
echo ' ' . html_writer::link($manageurl, get_string('cancel'), ['class' => 'btn btn-secondary']);
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
