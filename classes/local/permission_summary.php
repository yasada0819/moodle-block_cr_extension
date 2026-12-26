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

use html_writer;
use stdClass;

/**
 * Who may view a report, as set in Configurable Reports, in words.
 *
 * For reading only: the decision itself is always Configurable Reports' check_permissions()
 * (see data_provider), and the settings are edited there. Each line is worded again by the
 * permission's own class rather than taken from the stored summary, because a stored summary
 * can be out of date (a copied report still names the course it was copied from).
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class permission_summary {

    /** @var string No permission is set: Configurable Reports' viewreports capability decides. */
    public const NOTE_DEFAULT = 'permissions_default';
    /** @var string Several permissions but no condition to combine them: nobody passes. */
    public const NOTE_NOCONDITION = 'permissions_nocondition';
    /** @var string A permission type that is not installed here: nobody passes. */
    public const NOTE_MISSING = 'permissions_missing';

    /**
     * The permissions of a report.
     *
     * @param stdClass $report Row of block_configurable_reports.
     * @return array rules (list of ['name' => string, 'summary' => string, 'missing' => bool]),
     *         condition (e.g. "c1 and c2", '' when there is nothing to combine), note (a NOTE_ constant or null).
     */
    public static function describe(stdClass $report): array {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');
        require_once($CFG->dirroot . '/blocks/configurable_reports/report.class.php');

        $permissions = cr_unserialize($report->components ?? '')['permissions'] ?? [];
        $elements = (array) ($permissions['elements'] ?? []);
        if (!$elements) {
            return ['rules' => [], 'condition' => '', 'note' => self::NOTE_DEFAULT];
        }

        $rules = [];
        foreach ($elements as $element) {
            $rules[] = self::rule((array) $element, $report);
        }
        $condition = count($rules) > 1 ? trim((string) ($permissions['config']->conditionexpr ?? '')) : '';
        $note = null;
        if (in_array(true, array_column($rules, 'missing'), true)) {
            $note = self::NOTE_MISSING;
        } else if (count($rules) > 1 && $condition === '') {
            $note = self::NOTE_NOCONDITION;
        }
        return ['rules' => $rules, 'condition' => $condition, 'note' => $note];
    }

    /**
     * The permissions of a report as HTML, for the management page.
     *
     * @param stdClass $report
     * @return string
     */
    public static function render(stdClass $report): string {
        ['rules' => $rules, 'condition' => $condition, 'note' => $note] = self::describe($report);
        $lines = [];
        foreach ($rules as $i => $rule) {
            // Numbered as in Configurable Reports, whose condition refers to c1, c2, ...
            $line = (count($rules) > 1 ? 'c' . ($i + 1) . ': ' : '') . format_string($rule['name']);
            if ($rule['summary'] !== '' && $rule['summary'] !== $rule['name']) {
                $line .= html_writer::div(format_string($rule['summary']), 'text-muted');
            }
            $lines[] = $line;
        }
        $html = $lines ? html_writer::alist($lines, ['class' => 'list-unstyled mb-0']) : '';
        if ($condition !== '') {
            $html .= html_writer::div(get_string('permissions_condition', 'block_cr_extension', s($condition)));
        }
        if ($note !== null) {
            $html .= html_writer::div(get_string($note, 'block_cr_extension'),
                $note === self::NOTE_DEFAULT ? 'text-muted' : 'text-danger');
        }
        return html_writer::div($html, 'small');
    }

    /**
     * One permission element.
     *
     * @param array $element ['pluginname', 'pluginfullname', 'summary', 'formdata', ...]
     * @param stdClass $report
     * @return array ['name' => string, 'summary' => string, 'missing' => bool]
     */
    protected static function rule(array $element, stdClass $report): array {
        $plugin = (string) ($element['pluginname'] ?? '');
        $rule = [
            'name' => trim((string) ($element['pluginfullname'] ?? '')) ?: $plugin,
            'summary' => trim((string) ($element['summary'] ?? '')),
            'missing' => false,
        ];
        $class = self::plugin_class($plugin);
        if ($class === null) {
            $rule['missing'] = true;
            return $rule;
        }
        try {
            $instance = new $class($report);
            $rule['name'] = trim((string) $instance->fullname) ?: $rule['name'];
            $rule['summary'] = trim((string) $instance->summary((object) ($element['formdata'] ?? [])));
        } catch (\Throwable $e) {
            // Incomplete settings: keep what Configurable Reports stored.
            debugging('block_cr_extension: cannot describe permission ' . $plugin . ': ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
        return $rule;
    }

    /**
     * Load a permission plugin the way the installed Configurable Reports does.
     *
     * @param string $plugin
     * @return string|null Class name, or null when it is not installed.
     */
    protected static function plugin_class(string $plugin): ?string {
        global $CFG;
        if ($plugin === '' || $plugin !== clean_param($plugin, PARAM_ALPHANUMEXT)) {
            return null;
        }
        if (function_exists('cr_require_component_plugin')) {
            try {
                return cr_require_component_plugin('permissions', $plugin);
            } catch (\moodle_exception $e) {
                return null;
            }
        }
        // Configurable Reports 5.2; the fork also looks in the legacy Extension.
        $dir = method_exists('report_base', 'get_component_path') ?
            \report_base::get_component_path('permissions', $plugin) :
            $CFG->dirroot . '/blocks/configurable_reports/components/permissions/' . $plugin;
        if (!is_readable($dir . '/plugin.class.php')) {
            return null;
        }
        require_once($dir . '/plugin.class.php');
        return 'plugin_' . $plugin;
    }
}
