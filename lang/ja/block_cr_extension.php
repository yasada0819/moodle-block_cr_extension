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
 * Japanese strings.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['agg_avg'] = '平均';
$string['agg_count'] = '件数';
$string['agg_max'] = '最大値';
$string['agg_median'] = '中央値';
$string['agg_min'] = '最小値';
$string['agg_none'] = 'なし（最初の値）';
$string['agg_q1'] = '第1四分位';
$string['agg_q3'] = '第3四分位';
$string['agg_sum'] = '合計';
$string['chart_radar'] = 'レーダー';
$string['charttitle'] = 'グラフのタイトル';
$string['charttype'] = 'グラフの種類';
$string['columnnotfound'] = 'レポートの結果に列「{$a}」がありません。レポートのSQLのエイリアスを確認してください。';
$string['cr_extension:addinstance'] = 'Configurable Reports グラフブロックを追加する';
$string['cr_extension:myaddinstance'] = 'Configurable Reports グラフブロックをダッシュボードに追加する';
$string['display'] = '表示';
$string['height'] = '高さ（px）';
$string['labelcol'] = 'ラベル列';
$string['labelcol_help'] = 'グラフのラベル（レーダーの軸）にする列の、レポートSQLでのエイリアス。同じラベルの行は集計されます。';
$string['natozero'] = '数値でない値を0として数える';
$string['nodata'] = 'レポートの結果が0行でした。';
$string['noseries'] = '系列の列を1つ以上設定してください。';
$string['notconfigured'] = 'ブロックを設定して、レポートと列を選んでください。';
$string['pluginname'] = 'Configurable Reports グラフ拡張';
$string['privacy:metadata'] = 'このブロックは個人データを保存しません。Configurable Reports の SQL レポートの結果を表示するだけで、データはそのプラグインの管理下にあります。';
$string['querynotallowed'] = 'グラフにできるのは読み取り専用の SELECT 文だけです。';
$string['report'] = 'SQL レポート';
$string['report_help'] = 'このページから閲覧できる Configurable Reports の SQL レポートです。グラフは、Configurable Reports がそのレポートの閲覧を許可した人にだけ表示されます。';
$string['reportnotavailable'] = 'レポートが存在しないか、SQL レポートでないか、ここでは閲覧できません。';
$string['reportunavailable'] = 'レポート {$a}（あなたは閲覧できません）';
$string['scalemax'] = '目盛りの最大値';
$string['scalemin'] = '目盛りの最小値';
$string['seriesagg'] = '集計方法';
$string['seriescol'] = '値の列';
$string['serieslabel'] = '凡例のラベル';
$string['seriesn'] = '系列 {$a}';
$string['showlegend'] = '凡例を表示する';
$string['truncated'] = '先頭の {$a} 行だけをグラフにしています。';
