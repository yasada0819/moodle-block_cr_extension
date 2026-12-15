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
 * English strings.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['agg_avg'] = 'Average';
$string['agg_count'] = 'Count';
$string['agg_max'] = 'Maximum';
$string['agg_median'] = 'Median';
$string['agg_min'] = 'Minimum';
$string['agg_none'] = 'None (first value)';
$string['agg_q1'] = 'First quartile';
$string['agg_q3'] = 'Third quartile';
$string['agg_sum'] = 'Sum';
$string['chart_radar'] = 'Radar';
$string['charttitle'] = 'Chart title';
$string['charttype'] = 'Chart type';
$string['columnnotfound'] = 'Column "{$a}" was not found in the report result. Check the alias in the report SQL.';
$string['cr_extension:addinstance'] = 'Add a new Configurable Reports chart block';
$string['cr_extension:myaddinstance'] = 'Add a new Configurable Reports chart block to the Dashboard';
$string['display'] = 'Display';
$string['height'] = 'Height (px)';
$string['labelcol'] = 'Label column';
$string['labelcol_help'] = 'The column alias in the report SQL whose values become the chart labels (radar axes). Rows with the same label are aggregated.';
$string['natozero'] = 'Count non-numeric values as 0';
$string['nodata'] = 'The report returned no rows.';
$string['noseries'] = 'Set at least one series column.';
$string['notconfigured'] = 'Configure this block to choose a report and its columns.';
$string['pluginname'] = 'Configurable Reports chart extension';
$string['privacy:metadata'] = 'The block stores no personal data. It displays results of Configurable Reports SQL reports, whose data stays under that plugin.';
$string['querynotallowed'] = 'Only read-only SELECT queries can be charted.';
$string['report'] = 'SQL report';
$string['report_help'] = 'SQL reports of Configurable Reports that you may view from this page. Each viewer sees the chart only if Configurable Reports lets them view the report.';
$string['reportnotavailable'] = 'The report does not exist, is not an SQL report, or cannot be viewed here.';
$string['reportunavailable'] = 'Report {$a} (not available to you)';
$string['scalemax'] = 'Scale maximum';
$string['scalemin'] = 'Scale minimum';
$string['seriesagg'] = 'Aggregation';
$string['seriescol'] = 'Value column';
$string['serieslabel'] = 'Legend label';
$string['seriesn'] = 'Series {$a}';
$string['showlegend'] = 'Show legend';
$string['truncated'] = 'Only the first {$a} rows are charted.';
