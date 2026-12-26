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

$string['addchart'] = 'グラフを追加';
$string['adddashboard'] = 'ダッシュボードを追加';
$string['addseries'] = '系列を {no} つ追加';
$string['agg_avg'] = '平均';
$string['agg_count'] = '件数';
$string['agg_max'] = '最大値';
$string['agg_median'] = '中央値';
$string['agg_min'] = '最小値';
$string['agg_none'] = 'なし（最初の値）';
$string['agg_q1'] = '第1四分位';
$string['agg_q3'] = '第3四分位';
$string['agg_rows'] = 'なし（1行を1つの扇形に）';
$string['agg_sum'] = '合計';
$string['allcharts'] = 'すべて';
$string['applyfilters'] = '適用';
$string['axis_left'] = '左の軸';
$string['axis_right'] = '右の軸';
$string['bardirection'] = '棒の向き';
$string['bardirection_horizontal'] = '横';
$string['bardirection_vertical'] = '縦';
$string['bargrouping'] = '棒の並べ方';
$string['bargrouping_grouped'] = '横に並べる';
$string['bargrouping_stacked'] = '積み上げる';
$string['blocknotarget'] = 'このブロックで選んだダッシュボードまたはグラフが、ここにはもうありません。ブロックの設定で選び直してください。';
$string['blocktitle'] = 'ブロックのタイトル';
$string['builder_addrow'] = '行を追加';
$string['builder_cellchart'] = 'グラフ';
$string['builder_cellempty'] = '空き';
$string['builder_celltable'] = '表';
$string['builder_celltext'] = 'テキスト';
$string['builder_choose'] = '選択してください';
$string['builder_columns'] = '列数';
$string['builder_deleterow'] = '行を削除';
$string['builder_formathtml'] = 'HTML';
$string['builder_formatmarkdown'] = 'Markdown';
$string['builder_movedown'] = '下へ';
$string['builder_moveup'] = '上へ';
$string['builder_row'] = '行 {$a}';
$string['builder_tablerows'] = '先頭 {$a} 行';
$string['chart'] = 'グラフ';
$string['chart_bar'] = '棒グラフ';
$string['chart_combo'] = '棒＋折れ線';
$string['chart_line'] = '折れ線グラフ';
$string['chart_pie'] = '円グラフ';
$string['chart_pivot'] = 'ピボット';
$string['chart_radar'] = 'レーダー';
$string['chart_scatter'] = '散布図';
$string['chartdeleted'] = 'グラフを削除しました。';
$string['charthidden'] = '「{$a}」は非表示です。レポートを管理できる人にだけ見えています。';
$string['chartname'] = 'グラフの名前';
$string['charts'] = 'グラフ';
$string['chartsaved'] = 'グラフを保存しました。';
$string['charttype'] = 'グラフの種類';
$string['chartvisible'] = 'レポートを閲覧できる人に表示する';
$string['clearfilters'] = '絞り込みを解除';
$string['colors'] = '色';
$string['colors_help'] = '1行に1色を書きます。「#rrggbb」だけの行は上から順に使われ、「ラベル=#rrggbb」の行はそのラベルの色を固定します。空欄なら標準の色になります。';
$string['colors_invalid'] = '次の行は色として読めません：{$a}';
$string['columnnotfound'] = 'レポートの結果に列「{$a}」がありません。レポートのSQLのエイリアスを確認してください。';
$string['columnsunavailable'] = 'レポートの列を読み込めませんでした：{$a}';
$string['combo_dualaxis'] = '折れ線を右の軸に表示する';
$string['confirmdelete'] = 'グラフ「{$a}」を削除しますか？';
$string['confirmdeletedashboard'] = 'ダッシュボード「{$a}」を削除しますか？表示しているレポートやグラフは削除されません。';
$string['copiedn'] = '{$a} 件のレポートをコピーしました。';
$string['copiednone'] = 'コピーしたレポートはありません。';
$string['copyreports'] = '他のコースからレポートをコピー';
$string['copyreports_desc'] = 'レポートはグラフごと {$a} にコピーされます。表示・非表示は元のレポートのままで、所有者はあなたになります。';
$string['copyselected'] = '選んだレポートをコピー';
$string['cr_extension:addinstance'] = '設定可能レポート 機能拡張ブロックを追加する';
$string['cr_extension:myaddinstance'] = '設定可能レポート 機能拡張ブロックをダッシュボードに追加する';
$string['dashboard'] = 'ダッシュボード';
$string['dashboarddeleted'] = 'ダッシュボードを削除しました。';
$string['dashboardhidden'] = 'このダッシュボードは非表示です。レポートを管理できる人だけに見えています。';
$string['dashboardname'] = 'ダッシュボードの名前';
$string['dashboards'] = 'ダッシュボード';
$string['dashboardsaved'] = 'ダッシュボードを保存しました。';
$string['dashboardvisible'] = 'レポートを閲覧できる人に表示する';
$string['datasettings'] = 'データ';
$string['display'] = '表示';
$string['displaymode'] = '表示する内容';
$string['displaymode_chart'] = 'グラフを1つ';
$string['displaymode_dashboard'] = 'ダッシュボード';
$string['displaymode_list'] = 'レポートとダッシュボードの一覧';
$string['displaysettings'] = '表示設定';
$string['doughnut'] = 'ドーナツ型（中央を空ける）';
$string['editchart'] = 'グラフを編集';
$string['editdashboard'] = 'ダッシュボードを編集';
$string['editpermissions'] = 'Configurable Reports で変更';
$string['eventchartcreated'] = 'グラフを作成した';
$string['eventchartdeleted'] = 'グラフを削除した';
$string['eventchartupdated'] = 'グラフを更新した';
$string['eventdashboardcreated'] = 'ダッシュボードを作成した';
$string['eventdashboarddeleted'] = 'ダッシュボードを削除した';
$string['eventdashboardupdated'] = 'ダッシュボードを更新した';
$string['eventreportcopied'] = '他コースからレポートをコピーした';
$string['filled'] = '線の下を塗りつぶす';
$string['filterbyperiod'] = '期間で絞り込む';
$string['filtered'] = '絞り込み中のデータを表示しています。';
$string['filters'] = '絞り込み';
$string['groupcol'] = 'グループ列';
$string['groupcol_help'] = '任意。この列の値が同じ点を1つのグループとして色分けし、凡例にも表示します。';
$string['height'] = '高さ（px）';
$string['hiddensuffix'] = '（非表示）';
$string['hidenocharts'] = 'グラフのないレポートを隠す（{$a} 件）';
$string['histogram'] = 'ヒストグラム（棒の間をあけない）';
$string['labelcol'] = 'ラベル列';
$string['labelcol_help'] = 'グラフのラベル（レーダーの軸）にする列です。同じラベルの行は集計されます。';
$string['layout'] = 'レイアウト';
$string['legacyplot'] = '旧グラフ';
$string['loading'] = '読み込み中…';
$string['managecharts'] = 'グラフとダッシュボードを管理';
$string['managereportsincr'] = 'レポートの作成・編集は Configurable Reports で行います';
$string['migrate'] = '旧グラフを移行';
$string['migrate_cannot'] = '移行できません：{$a}';
$string['migrate_columnmissing'] = '列「{$a}」がレポートにありません';
$string['migrate_desc'] = 'Configurable Reports のレポートの中に作ったグラフ（旧 Extension または Configurable Reports 本体のもの）を、このプラグインのグラフとしてコピーします。元のグラフは Configurable Reports に残ります。';
$string['migrate_nocolumn'] = '列が選ばれていません';
$string['migrate_unsupportedplot'] = '種類「{$a}」のグラフには対応していません';
$string['migrated'] = '移行済み';
$string['migratedisabled'] = '旧グラフの移行は、サイト管理でオフになっています。';
$string['migratedn'] = '{$a} 件のグラフを移行しました。';
$string['migratednone'] = '移行したグラフはありません。';
$string['migrateselected'] = '選んだグラフを移行';
$string['migrateto'] = '移行先';
$string['missingcolumn'] = '{$a}（現在の結果にはありません）';
$string['natozero'] = '数値でない値を0として数える';
$string['nocharts'] = 'グラフなし';
$string['nocolumn'] = '（なし）';
$string['nodashboards'] = 'ダッシュボードはまだありません。';
$string['nodata'] = 'レポートの結果が0行でした。';
$string['nodatafiltered'] = '条件に合うデータがありません。';
$string['nolegacyplots'] = 'このコースに、あなたが管理できるレポートで旧グラフのあるものはありません。';
$string['noreports'] = 'このコースに、あなたが管理できる SQL レポートがありません。先に Configurable Reports でレポートを作成してください。';
$string['noseries'] = '系列の列を1つ以上設定してください。';
$string['nosourcecourses'] = 'あなたが管理できるレポートのある、他のコースがありません。';
$string['notcopyablesql'] = 'コピーできません：SQL が閲覧専用ではありません（データを変更する文や、複数の文を含んでいます）。';
$string['notcopyablesqlcapability'] = 'コピーできません：このコースで SQL レポートを作成する権限がありません（block/configurable_reports:managesqlreports が必要です）。';
$string['note_pchartline'] = 'pChart の折れ線グラフは、折れ線で描くピボットになります。同じ X に系列ごとの値が複数あるときは、最初の値を使います。';
$string['note_scatterlabel'] = '点のラベル列は移りません。';
$string['note_tiledpie'] = '円グラフのタイルでは、最初の系列だけを使います。';
$string['nothinglisted'] = '表示中のダッシュボードやグラフはありません。非表示のものは管理ページで確認できます。';
$string['nothingtoshow'] = 'このレポートにはグラフがなく、表も非表示になっています。表示設定を確認してください。';
$string['opendashboard'] = 'ダッシュボードを開く';
$string['openreport'] = 'レポートを開く';
$string['permissions'] = '見られる人';
$string['permissions_condition'] = '組み合わせ：{$a}';
$string['permissions_default'] = '指定なし（viewreports 権限を持つ人）';
$string['permissions_desc'] = '「見られる人」は Configurable Reports での設定です。レポートを管理できる人は、設定にかかわらず見られます。';
$string['permissions_missing'] = 'このサイトにない種類の権限が含まれているため、レポートを管理できる人しか見られません。';
$string['permissions_nocondition'] = '組み合わせの条件が設定されていないため、レポートを管理できる人しか見られません。';
$string['pluginname'] = '設定可能レポート 機能拡張';
$string['pointsize'] = '点の大きさ';
$string['privacy:metadata:chart'] = 'Configurable Reports の SQL レポートに紐づくグラフ定義です。レポートの結果は保存しません。';
$string['privacy:metadata:chart:name'] = 'グラフの名前';
$string['privacy:metadata:chart:timemodified'] = 'グラフを最後に変更した日時';
$string['privacy:metadata:chart:usermodified'] = 'グラフを最後に変更したユーザー';
$string['privacy:metadata:dash'] = 'コースの中でグラフやレポートの表を並べるダッシュボードです。レポートの結果は保存しません。';
$string['privacy:metadata:dash:name'] = 'ダッシュボードの名前';
$string['privacy:metadata:dash:timemodified'] = 'ダッシュボードを最後に変更した日時';
$string['privacy:metadata:dash:usermodified'] = 'ダッシュボードを最後に変更したユーザー';
$string['querynotallowed'] = 'グラフにできるのは読み取り専用の SELECT 文だけです。';
$string['rcol'] = '大きさの列';
$string['rcol_help'] = '任意。点の大きさを決める数値の列です。設定するとバブルチャートになります。';
$string['report'] = 'レポート';
$string['reporthidden'] = 'このレポートは Configurable Reports で非表示になっています。レポートを管理できる人にだけ見えます。';
$string['reportnotavailable'] = 'レポートが存在しないか、SQL レポートでないか、ここでは閲覧できません。';
$string['reports'] = 'レポート';
$string['reportsandcharts'] = 'レポートとグラフ';
$string['reportsn'] = 'レポート{$a}件';
$string['reversedatasets'] = '系列の順番を逆にする';
$string['rscale'] = '大きさの換算';
$string['rscale_auto'] = '点の大きさに合わせて換算する';
$string['rscale_raw'] = '値をそのままピクセルとして使う';
$string['samecourse'] = '［同名］';
$string['saveasjpeg'] = 'JPEG で保存';
$string['saveaspng'] = 'PNG で保存';
$string['scalemax'] = '目盛りの最大値';
$string['scalemin'] = '目盛りの最小値';
$string['seriesagg'] = '集計方法';
$string['seriesaxis'] = '軸';
$string['seriescol'] = '値の列';
$string['seriescolumn'] = '系列にする列';
$string['seriescolumn_help'] = 'この列の値ごとに1つの系列（凡例の1色）になります。X の値と系列ごとに1行ずつ並んだ、縦長のデータに使います。';
$string['serieslabel'] = '凡例のラベル';
$string['seriesn'] = '系列 {$a}';
$string['seriesrender'] = '表示の形';
$string['settingssaved'] = '表示設定を保存しました。';
$string['showlegend'] = '凡例を表示する';
$string['showmigrate'] = '旧グラフの移行を表示する';
$string['showmigrate_desc'] = '管理ページに「旧グラフを移行」を表示します。Configurable Reports の中に作ったグラフをすべて移行したら、オフにしてください。';
$string['showreports'] = 'レポートを表示';
$string['showtable'] = 'データの表を表示する';
$string['sitemanage'] = '設定可能レポート 機能拡張：サイト全体のグラフとダッシュボード';
$string['skippedcomponents'] = '{$a} 件のレポートはコピーしませんでした。このサイトにないコンポーネントを使っており、それを外してコピーすると閲覧できる人が変わるおそれがあるためです。';
$string['skippedsql'] = '{$a} 件のレポートはコピーしませんでした。SQL が閲覧専用ではないためです。';
$string['skippedsqlcapability'] = '{$a} 件の SQL レポートはコピーしませんでした。このコースで SQL レポートを作成する権限がないためです。';
$string['smooth'] = '線をなめらかにする';
$string['sourcecourse'] = 'コピー元';
$string['sourcecourse_help'] = 'あなたが管理できるレポートのあるコースです。コース名・短縮名・カテゴリ名の一部を入力すると絞り込めます。年度違いの同じコース（年度を除いた名前が同じもの。たとえば「A 2027」に対する「A 2026」）が先頭に、次に同じカテゴリのコースが並びます。';
$string['sourcecourse_search'] = 'コース名・カテゴリ名で検索';
$string['taskcleanuporphans'] = '削除されたレポート・コースのグラフとダッシュボードを片付ける';
$string['tilecol'] = 'タイルに分ける列';
$string['tilecol_help'] = '任意。この列の値ごとに小さいグラフを並べて描きます。（なし）のままなら1枚のグラフです。';
$string['tilecolumns'] = '1行に並べる枚数';
$string['tilecolumns_auto'] = '自動';
$string['tileempty'] = '（空欄）';
$string['tileheight'] = '1枚の高さ（px）';
$string['tiles'] = 'タイル分割';
$string['tilesamescale'] = '目盛りをそろえる';
$string['tilesamescale_desc'] = 'すべてのタイルで値の範囲を共通にして、見比べやすくする';
$string['tilestruncated'] = '{$a->total} 枚のうち、先頭の {$a->shown} 枚だけを表示しています。';
$string['truncated'] = '先頭の {$a} 行だけを使っています。';
$string['type'] = '種類';
$string['unavailableitem'] = '#{$a}（あなたは閲覧できません）';
$string['unknowncharttype'] = '不明なグラフの種類：{$a}';
$string['valuecol'] = '値の列';
$string['viewallcharts'] = 'すべてのグラフを表示';
$string['viewallrows'] = 'すべての行を見る（{$a} 行）';
$string['viewchart'] = 'このグラフを表示';
$string['viewdashboard'] = 'ダッシュボードを表示';
$string['viewincr'] = 'Configurable Reports で表示';
$string['xcol'] = 'X の列';
$string['ycol'] = 'Y の列';
