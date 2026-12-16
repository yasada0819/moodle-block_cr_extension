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
 * Turns legacy plots stored inside Configurable Reports reports into CRE charts.
 *
 * Legacy plots are the plot components of a report (components['plot']['elements']):
 * the ten plot plugins of block_configurablereports_extension and the pChart bar, line
 * and pie of Configurable Reports itself. Each element keeps its form data as saved.
 *
 * Columns were stored in three ways, all handled here:
 * - "3,score": index and column name (Extension forms, core bar);
 * - 1-based index (core pChart line);
 * - 0-based index (core and Extension pie).
 * An index is turned into a name with the report's columns (data_provider::get_columns,
 * which falls back to the SELECT clause when the report returns no rows).
 *
 * The plots stay in Configurable Reports. Each CRE chart made here records the element id
 * in its settings ('_legacy'), so a plot already migrated is recognised and not copied twice.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class legacy_migrator {

    /** @var string Settings key holding the legacy element id. */
    public const SOURCE_KEY = '_legacy';

    /** @var string[] Column names of the report being converted. */
    protected array $columns;

    /**
     * Constructor.
     *
     * @param string[] $columns Column names of the report, in query order (may be empty if unknown).
     */
    public function __construct(array $columns) {
        $this->columns = array_values($columns);
    }

    /**
     * Legacy plots of the SQL reports a user may manage in a course, with their conversion.
     *
     * @param int $courseid
     * @param int $userid
     * @return array[] Each: report, element, plan (see plan()), migrated (bool).
     */
    public static function find(int $courseid, int $userid): array {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');

        $items = [];
        $reports = $DB->get_records('block_configurable_reports', ['courseid' => $courseid, 'type' => 'sql'], 'name ASC');
        foreach ($reports as $report) {
            if (!access::can_manage_report($report, $userid)) {
                continue;
            }
            $components = cr_unserialize($report->components ?? '');
            $elements = $components['plot']['elements'] ?? [];
            if (!$elements) {
                continue;
            }
            try {
                $columns = data_provider::get_columns((int) $report->id, $courseid, $userid);
            } catch (\moodle_exception $e) {
                $columns = [];
            }
            $migrator = new self($columns);
            $done = self::migrated_ids((int) $report->id);
            foreach ($elements as $element) {
                $element = (array) $element;
                $items[] = [
                    'report' => $report,
                    'element' => $element,
                    'plan' => $migrator->plan($element, format_string($report->name)),
                    'migrated' => in_array((string) ($element['id'] ?? ''), $done, true),
                ];
            }
        }
        return $items;
    }

    /**
     * Ids of the legacy elements already migrated for a report.
     *
     * @param int $reportid
     * @return string[]
     */
    public static function migrated_ids(int $reportid): array {
        $ids = [];
        foreach (chart_definition::get_for_report($reportid) as $chart) {
            $source = chart_definition::config($chart)[self::SOURCE_KEY] ?? '';
            if ($source !== '') {
                $ids[] = (string) $source;
            }
        }
        return $ids;
    }

    /**
     * Migrate one element of a report: creates the CRE chart.
     *
     * The conversion is worked out again here from the stored element, never taken from the browser.
     *
     * @param int $reportid
     * @param string $elementid
     * @param int $courseid
     * @param int $userid
     * @return bool True if a chart was created.
     */
    public static function migrate(int $reportid, string $elementid, int $courseid, int $userid): bool {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/blocks/configurable_reports/locallib.php');

        $report = $DB->get_record('block_configurable_reports', ['id' => $reportid, 'courseid' => $courseid, 'type' => 'sql']);
        if (!$report || !access::can_manage_report($report, $userid)) {
            return false;
        }
        if (in_array($elementid, self::migrated_ids($reportid), true)) {
            return false;
        }
        $components = cr_unserialize($report->components ?? '');
        foreach ($components['plot']['elements'] ?? [] as $element) {
            $element = (array) $element;
            if ((string) ($element['id'] ?? '') !== $elementid) {
                continue;
            }
            try {
                $columns = data_provider::get_columns($reportid, $courseid, $userid);
            } catch (\moodle_exception $e) {
                $columns = [];
            }
            $plan = (new self($columns))->plan($element, format_string($report->name));
            if ($plan['error'] !== null) {
                return false;
            }
            chart_definition::save($reportid, $plan['charttype'], $plan['name'],
                $plan['config'] + [self::SOURCE_KEY => $elementid]);
            return true;
        }
        return false;
    }

    /**
     * How one element converts.
     *
     * @param array $element ['id', 'pluginname', 'formdata', ...]
     * @param string $reportname For the chart name.
     * @return array charttype, name, config, notes (lang keys), error (lang key + param, or null)
     */
    public function plan(array $element, string $reportname): array {
        $data = (object) ($element['formdata'] ?? []);
        $plugin = (string) ($element['pluginname'] ?? '');
        $notes = [];
        try {
            [$type, $config] = $this->convert($plugin, $data, $notes);
        } catch (column_missing $e) {
            return ['charttype' => null, 'name' => '', 'config' => [], 'notes' => [],
                'error' => ['columnmissing', $e->column]];
        } catch (\coding_exception $e) {
            return ['charttype' => null, 'name' => '', 'config' => [], 'notes' => [],
                'error' => ['unsupportedplot', $plugin]];
        }

        $config += [
            'showlegend' => !isset($data->show_legend) || !empty($data->show_legend),
            'height' => max(200, min(1200, (int) ($data->height ?? 0) ?: 400)),
        ];
        $name = $reportname . ' (' . get_string('chart_' . $type, 'block_cr_extension') . ')';
        return ['charttype' => $type, 'name' => \core_text::substr($name, 0, 255), 'config' => $config,
            'notes' => $notes, 'error' => null];
    }

    /**
     * Chart type and settings for one plugin's form data.
     *
     * @param string $plugin
     * @param stdClass $d Form data.
     * @param string[] $notes Lang keys of things that do not carry over.
     * @return array [string type, array config]
     * @throws column_missing
     * @throws \coding_exception Unknown plugin.
     */
    protected function convert(string $plugin, stdClass $d, array &$notes): array {
        $natozero = ($d->nahandling ?? '') === 'zero';
        switch ($plugin) {
            case 'radar':
                return ['radar', [
                    'labelcol' => $this->col($d->label_field ?? null),
                    'series' => $this->series($d),
                    'natozero' => $natozero,
                    'scalemin' => (string) ($d->scalemin ?? ''),
                    'scalemax' => (string) ($d->scalemax ?? ''),
                ]];

            case 'bar':
                if ($this->has_series($d)) {
                    $series = $this->series($d);
                } else {
                    // Older form: several value columns, no aggregation.
                    $series = [];
                    foreach ((array) ($d->value_fields ?? []) as $v) {
                        $series[] = ['column' => $this->col($v), 'agg' => 'none', 'label' => ''];
                    }
                }
                return ['bar', [
                    'labelcol' => $this->col($d->label_field ?? null),
                    'series' => $series,
                    'natozero' => $natozero,
                    'bardirection' => ($d->bardirection ?? '') === 'horizontal' ? 'horizontal' : 'vertical',
                    'bargrouping' => ($d->bargrouping ?? '') === 'stacked' ? 'stacked' : 'grouped',
                    'histogram' => !empty($d->histogram),
                    'reversedatasets' => !empty($d->reversedatasets),
                ]];

            case 'line':
                if (!$this->has_series($d)) {
                    // pChart line: X, series and value columns (1-based) -> a pivot drawn as lines.
                    $notes[] = 'note_pchartline';
                    return ['pivot', [
                        'xcol' => $this->col($d->xaxis ?? null, 1),
                        'seriescol' => $this->col($d->serieid ?? null, 1),
                        'valuecol' => $this->col($d->yaxis ?? null, 1),
                        'agg' => 'none',
                        'natozero' => true,
                        'render' => 'line',
                    ]];
                }
                $right = !empty($d->dualaxis) ? (array) ($d->series_y2 ?? []) : [];
                $series = $this->series($d, static fn(int $i) => ['axis' => !empty($right[$i]) ? 'y2' : 'y']);
                return ['line', [
                    'labelcol' => $this->col($d->xaxis ?? null),
                    'series' => $series,
                    'natozero' => $natozero,
                    'smooth' => !empty($d->smooth),
                    'filled' => !empty($d->filled),
                ]];

            case 'pie':
                $label = $this->col($d->areaname ?? null, 0);
                $value = $this->col($d->areavalue ?? null, 0);
                $agg = $label === $value ? 'count' : (!empty($d->group) ? 'sum' : 'none');
                return ['pie', [
                    'labelcol' => $label,
                    'valuecol' => $value,
                    'agg' => $agg,
                    'natozero' => false,
                    'doughnut' => !empty($d->doughnut),
                    'colors' => $this->pie_colors($d),
                ]];

            case 'scatter':
                return ['scatter', $this->scatter($d, $notes)];

            case 'combo':
                $series = [];
                foreach (['bar' => 'bar_fields', 'line' => 'line_fields'] as $render => $field) {
                    foreach ((array) ($d->$field ?? []) as $v) {
                        $series[] = ['column' => $this->col($v), 'agg' => 'none', 'label' => '', 'render' => $render];
                    }
                }
                return ['combo', [
                    'labelcol' => $this->col($d->label_field ?? null),
                    'series' => $series,
                    'natozero' => false,
                    'bargrouping' => ($d->bargrouping ?? '') === 'stacked' ? 'stacked' : 'grouped',
                    'smooth' => !empty($d->smooth),
                    'filled' => !empty($d->filled),
                    'dualaxis' => !empty($d->dualaxis),
                ]];

            case 'pivotchart':
                return ['pivot', $this->pivot($d, 'x_field')];

            case 'tiledchart':
                [$type, $config] = $this->tiled_base($d, $notes);
                return [$type, $config + $this->tiles($d, 'group_field')];

            case 'tiledscatter':
                return ['scatter', $this->scatter($d, $notes) + $this->tiles($d, 'group_field')];

            case 'tiledpivot':
                return ['pivot', $this->pivot($d, 'x_field') + $this->tiles($d, 'tile_field')];
        }
        throw new \coding_exception('Unsupported legacy plot: ' . $plugin);
    }

    /**
     * Pivot settings (pivotchart, tiledpivot). "Area" becomes a filled line.
     *
     * @param stdClass $d
     * @param string $xfield
     * @return array
     */
    protected function pivot(stdClass $d, string $xfield): array {
        $type = (string) ($d->charttype ?? 'bar');
        $agg = (string) ($d->value_agg ?? 'sum');
        return [
            'xcol' => $this->col($d->$xfield ?? null),
            'seriescol' => $this->col($d->series_field ?? null),
            'valuecol' => $this->col($d->value_field ?? null),
            'agg' => in_array($agg, aggregator::METHODS, true) ? $agg : 'sum',
            'natozero' => false,
            'render' => $type === 'bar' ? 'bar' : 'line',
            'filled' => $type === 'area',
            'bardirection' => ($d->bardirection ?? '') === 'horizontal' ? 'horizontal' : 'vertical',
            'bargrouping' => ($d->bargrouping ?? '') === 'stacked' ? 'stacked' : 'grouped',
        ];
    }

    /**
     * Scatter settings (scatter, tiledscatter).
     *
     * @param stdClass $d
     * @param string[] $notes
     * @return array
     */
    protected function scatter(stdClass $d, array &$notes): array {
        if ($this->optional_col($d->label_field ?? null) !== '') {
            $notes[] = 'note_scatterlabel';
        }
        return [
            'xcol' => $this->col($d->x_field ?? null),
            'ycol' => $this->col($d->y_field ?? null),
            'groupcol' => '',
            'rcol' => $this->optional_col($d->r_field ?? null),
            'rscale' => ($d->rscale ?? '') === 'raw' ? 'raw' : 'auto',
            'pointsize' => max(1, (int) ($d->rdefault ?? 5) ?: 5),
        ];
    }

    /**
     * The base chart of a tiledchart: bar, line (area = filled), pie / doughnut or radar.
     *
     * @param stdClass $d
     * @param string[] $notes
     * @return array [type, config]
     */
    protected function tiled_base(stdClass $d, array &$notes): array {
        $type = (string) ($d->charttype ?? 'bar');
        $labelcol = $this->col($d->x_field ?? null);
        $series = $this->series($d);
        $natozero = ($d->nahandling ?? '') === 'zero';
        switch ($type) {
            case 'pie':
            case 'doughnut':
                if (count($series) > 1) {
                    $notes[] = 'note_tiledpie';
                }
                return ['pie', ['labelcol' => $labelcol, 'valuecol' => $series[0]['column'], 'agg' => $series[0]['agg'],
                    'natozero' => $natozero, 'doughnut' => $type === 'doughnut', 'colors' => '']];
            case 'radar':
                return ['radar', ['labelcol' => $labelcol, 'series' => $series, 'natozero' => $natozero,
                    'scalemin' => '', 'scalemax' => '']];
            case 'line':
            case 'area':
                return ['line', ['labelcol' => $labelcol, 'series' => $series, 'natozero' => $natozero,
                    'smooth' => false, 'filled' => $type === 'area']];
            default:
                return ['bar', ['labelcol' => $labelcol, 'series' => $series, 'natozero' => $natozero,
                    'bardirection' => 'vertical', 'bargrouping' => 'grouped', 'histogram' => false,
                    'reversedatasets' => false]];
        }
    }

    /**
     * Tile settings. Legacy tiles allowed 1-6 per row; CRE has automatic or 2-4.
     *
     * @param stdClass $d
     * @param string $field Tile column field.
     * @return array
     */
    protected function tiles(stdClass $d, string $field): array {
        $cols = (string) ($d->tilecolumns ?? 'auto');
        if (in_array($cols, ['5', '6'], true)) {
            $cols = '4';
        } else if (!in_array($cols, ['2', '3', '4'], true)) {
            $cols = 'auto';
        }
        return [
            'tilecol' => $this->col($d->$field ?? null),
            'tilecolumns' => $cols,
            'tileheight' => max(120, min(800, (int) ($d->tileheight ?? 280) ?: 280)),
            'tilesamescale' => true,
            'height' => max(200, min(1200, (int) ($d->tileheight ?? 280) ?: 280)),
        ];
    }

    /**
     * Pie colours as CRE's colour lines: palette lines, then "label=#hex" lines.
     *
     * @param stdClass $d
     * @return string
     */
    protected function pie_colors(stdClass $d): string {
        $lines = [];
        foreach (preg_split('~\R~', (string) ($d->generalcolorpalette ?? '')) as $c) {
            $c = trim($c);
            if ($c !== '') {
                $lines[] = '#' . ltrim($c, '#');
            }
        }
        $labels = (array) ($d->piechart_label ?? []);
        $colours = (array) ($d->piechart_label_color ?? []);
        foreach ($labels as $i => $label) {
            if (trim((string) $label) !== '' && trim((string) ($colours[$i] ?? '')) !== '') {
                $lines[] = trim((string) $label) . '=#' . ltrim(trim((string) $colours[$i]), '#');
            }
        }
        return implode("\n", $lines);
    }

    /**
     * Whether the form data uses the series rows (series_field[]).
     *
     * @param stdClass $d
     * @return bool
     */
    protected function has_series(stdClass $d): bool {
        return (bool) array_filter((array) ($d->series_field ?? []), static fn($v) => (string) $v !== '');
    }

    /**
     * Series from the series rows (series_field[], series_agg[], series_label[]).
     *
     * @param stdClass $d
     * @param callable|null $extra fn(int $i): array of extra settings for row i.
     * @return array
     * @throws column_missing
     */
    protected function series(stdClass $d, ?callable $extra = null): array {
        $fields = (array) ($d->series_field ?? []);
        $aggs = (array) ($d->series_agg ?? []);
        $labels = (array) ($d->series_label ?? []);
        $series = [];
        foreach ($fields as $i => $v) {
            if ((string) $v === '') {
                continue;
            }
            $agg = (string) ($aggs[$i] ?? 'none');
            $item = [
                'column' => $this->col($v),
                'agg' => in_array($agg, aggregator::METHODS, true) ? $agg : 'none',
                'label' => (string) ($labels[$i] ?? ''),
            ];
            $series[] = $extra ? $item + $extra((int) $i) : $item;
        }
        if (!$series) {
            throw new column_missing('—');
        }
        return $series;
    }

    /**
     * Column name of a stored column reference, or '' for none.
     *
     * @param mixed $value
     * @return string
     * @throws column_missing
     */
    protected function optional_col($value): string {
        $value = trim((string) $value);
        if ($value === '' || $value === 'none') {
            return '';
        }
        return $this->col($value);
    }

    /**
     * Column name of a stored column reference.
     *
     * @param mixed $value "3,name", an index, or a name.
     * @param int|null $base 0 or 1 when the value is a bare index; null when it never is.
     * @return string
     * @throws column_missing
     */
    protected function col($value, ?int $base = null): string {
        $value = trim((string) $value);
        if ($value === '' || $value === 'none') {
            throw new column_missing('—');
        }
        if (strpos($value, ',') !== false) {
            $name = explode(',', $value, 2)[1];
            return $this->match($name);
        }
        if ($base !== null && ctype_digit($value)) {
            $name = $this->columns[(int) $value - $base] ?? null;
            if ($name === null) {
                throw new column_missing('#' . $value);
            }
            return $name;
        }
        return $this->match($value);
    }

    /**
     * The report's own spelling of a column name. Without known columns, the name is trusted.
     *
     * @param string $name
     * @return string
     * @throws column_missing
     */
    protected function match(string $name): string {
        if (!$this->columns) {
            return $name;
        }
        foreach ($this->columns as $column) {
            if (strcasecmp($column, $name) === 0) {
                return $column;
            }
        }
        throw new column_missing($name);
    }
}
