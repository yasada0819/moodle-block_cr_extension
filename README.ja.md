# 設定可能レポート 機能拡張（block_cr_extension）

[English](README.md)

[Configurable Reports](https://github.com/jleyva/moodle-block_configurablereports)（設定可能レポート）の SQL レポートに、グラフ・ダッシュボード・レポートのコピーを追加する Moodle のブロックです。グラフはすべて Configurable Reports の**外側**で描くので、`block_configurable_reports` のファイルには一切手を加えません。

開発段階：アルファ版

## できること

- **グラフ**：SQL レポートから、棒・折れ線・棒と折れ線・ピボット・円／ドーナツ・散布図／バブル・レーダーのグラフを作れます。列はプルダウンで選び、系列は集計できます（件数、合計、平均、最小、四分位、中央値、最大）。どのグラフも、ある列の値ごとに小さなグラフを並べる「タイル」に分けられ、目盛りをそろえることもできます。
- **閲覧ページ**：レポートのグラフを一覧できます。グラフごとに URL があり、データの表も表示できます（初めはオフ。レポートの「表示設定」でオンにします）。PNG・JPEG での保存はブラウザの中で行います。
- **ダッシュボード**：行と列のマスに、グラフ・レポートの先頭数行・テキスト（Markdown か HTML）を並べられます。
- **ブロック**：表示する内容を3つから選べます（コースのダッシュボードとグラフの一覧、ダッシュボード1つ、グラフ1つ）。
- **レポートのコピー**：他のコースのレポートを、グラフごとこのコースにコピーできます。
- **旧グラフの移行**：Configurable Reports のレポートの中に作ったグラフ（旧 Extension のグラフや、Configurable Reports 本体の pChart の棒・折れ線・円）を、このプラグインのグラフに移せます。元のグラフはそのまま残ります。

レポートのデータは、グラフ・ダッシュボードのマス・ブロックのどれでも、表示のたびに Configurable Reports 自身の権限チェックを通してから読みます。

## これまでの経緯

Configurable Reports のグラフ機能は、2026年5月から [Configurable Reports Extension (legacy)](https://github.com/yasada0819/moodle-block_configurablereports_extension) として開発してきました。Configurable Reports の中で動く Chart.js のグラフ・テンプレートの作成画面・権限の要素で、Configurable Reports 本体にも小さな改修を加えていました（[フォーク、`extension_based` ブランチ](https://github.com/yasada0819/moodle-block_configurablereports/tree/extension_based)）。

2026年12月に、[block_cr_charts](https://pukunui.com.my/turning-sql-reports-into-charts-configurable-reports-chart-for-moodle/)（Pukunui）を参考に、Configurable Reports の外からレポートを読む方式で、グラフ機能をこのプラグインに作り直しました。これで Configurable Reports 本体の改修は不要になりました。旧 Extension で作ったグラフは「旧グラフを移行」でこちらに移せます。

## 動作環境

- Moodle 4.5 以降
- `block_configurable_reports`（5.2、5.3.3、5.3.4 のいずれか）

## インストール

1. このリポジトリを Moodle の `blocks/cr_extension` に置きます（Moodle 5.1 以降は `public/blocks/cr_extension`）。フォルダ名は必ず `cr_extension` にしてください。
   ```
   git clone https://github.com/yasada0819/moodle-block_cr_extension.git blocks/cr_extension
   ```
2. 「サイト管理 > 通知」を開くとインストールされます。
3. アップグレードのたびにキャッシュをクリアしてください。ブラウザに新しい JavaScript を読み込ませるためです。

## 使い始める

1. Configurable Reports の SQL レポートがあるコースに、ブロック「設定可能レポート 機能拡張」を追加します。
2. ブロックの下にある「グラフとダッシュボードを管理」を開きます。管理ページには、あなたが管理できる SQL レポートが、グラフと「見られる人」（Configurable Reports での設定）とともに並びます。
3. レポートの「グラフを追加」から、グラフの種類を選び、使う列を選びます。
4. 必要なら「ダッシュボードを追加」で、グラフ・レポートの表・テキストを並べたページを作ります。
5. ブロックの設定で、ブロックに表示する内容（一覧、ダッシュボード1つ、グラフ1つ）を選びます。

サイト全体のレポートは、「サイト管理 > レポート」か、ダッシュボード（/my）に置いたブロックから管理します。

## 権限

このプラグイン独自の権限はなく、Configurable Reports の権限をそのまま使います。

| 操作 | 必要なもの |
|---|---|
| グラフやダッシュボードのマスを見る | そのレポートについての、Configurable Reports の権限チェック（閲覧する人ごと） |
| レポートのグラフを追加・編集・表示切り替え・削除する | `managereports`、または自分のレポートなら `manageownreports` |
| ダッシュボードを管理する | `managereports`（ダッシュボードは特定のレポートの持ち主ではなく、コースに属するため） |
| 他のコースからレポートをコピーする | コピー先での `managereports` と、コピー元のレポートの管理権限 |

このプラグインが実行するのは、SQL が `SELECT` か `WITH` の文1つだけのレポートです。Configurable Reports 本体で `INSERT` や `CREATE` などの文を実行できるようにしているサイト（「SQL セキュリティ」`block_configurable_reports | sqlsecurity` をオフにし、`config.php` で `$CFG->block_configurable_reports_enable_sql_execution` を有効にした場合）でも、同じです。そうしたレポートにはグラフが表示されず、他のコースへのコピーもできません。ただし、このチェックは SQL の文面を見るものなので、データベースの関数を呼んで行う変更までは見分けられません。あくまで二段目の守りで、一段目は Configurable Reports 自身の SQL のチェックと、誰にレポートの SQL を書かせるかです。

非表示にしたグラフは、そのレポートを管理できる人にだけ見えます。非表示にしたダッシュボードは、`managereports` を持つ人にだけ見えます。ブロックの一覧には、非表示のダッシュボード、Configurable Reports で非表示にしたレポート、グラフがすべて非表示のレポートは、管理できる人にも出しません。これらは管理ページで確認できます。ダッシュボードで見る権限のないマスは空欄になり、ほかのマスの位置は変わりません。

## 設定

- 「サイト管理 > プラグイン > ブロック > 設定可能レポート 機能拡張」の「旧グラフの移行を表示する」：旧グラフの移行がすべて終わったら、オフにして移行ページを隠せます。

## 現在の制限

- フィルタ（`%%FILTER_*%%`）が使えるのは閲覧ページだけで、Configurable Reports 5.3.3 以降が必要です。ブロックとダッシュボードは絞り込みなしで表示します。絞り込みの値はページの URL に入ります。
- `%%COURSEID%%` には、グラフを表示しているページのコースが入ります。ダッシュボード（/my）やサイト全体の管理ページでは「サイト」になるため、コース用のレポートをそこにコピーしても行は返りません。
- キャッシュはありません。表示のたびにレポートの SQL を実行します。ダッシュボードと「グラフ1つ」のブロックは、ページを表示したあとにレポートを1つずつ順番に読み込むので、重い SQL があってもページの表示は止まりません。

## ログ

変更はイベントとしてログに記録されます。`chart_created` / `chart_updated` / `chart_deleted`（レポートのコースに記録。表示・非表示の切り替えは更新として記録）、`dashboard_created` / `dashboard_updated` / `dashboard_deleted`（ダッシュボードのコースに記録）、`report_copied`（コピー先のコースに、レポート1件につき1件）です。旧グラフから移行したグラフには、移行元の要素 ID も記録します。

## 個人情報

保存する個人データは、グラフやダッシュボードを最後に変更したユーザー（`usermodified`）だけです。削除の依頼があると 0 に置き換え、グラフやダッシュボード自体は残します。レポートの結果は保存しません。

## 開発者向け

### 仕組み

```
ページ・ブロック ──▶ data_provider ──▶ グラフの組み立て ──▶ Chart.js（core/chartjs）
                     1. スコープの解決（viewreport.php と同じ規則）
                     2. report_base::check_permissions()
                     3. report_sql::prepare_sql()（5.2 は文字列、5.3.3 は [sql, params]）
                     4. 読み取り専用のチェック、execute_query()、行の取得
```

- `classes/local/data_provider.php`：レポートの結果を読む唯一の入口です。権限チェックを1か所にまとめるためです。
- `classes/local/chart/`：グラフの種類ごとのクラス。共通部分は `base.php` と `series_chart.php`、タイル分割は `tiler.php` にあります。
- `classes/local/aggregator.php`：すべてのグラフで使う集計。
- `classes/local/sql_columns.php`：SELECT 句から列名を取り出します。レポートが0行のときでもプルダウンが空にならないようにするためです。
- `classes/local/access.php`：誰が何を管理できるか。
- テーブル：`block_cr_extension_chart`（レポートごとのグラフ定義）、`block_cr_extension_report`（レポートごとの表示設定）、`block_cr_extension_dash`（ダッシュボード）。

### テスト

PHPUnit のテストは `tests/` にあります。インストールされている Configurable Reports を通して動くテストもあるので、運用するバージョンで実行してください（5.2、5.3.3、5.3.4 で通ることを確認しています）。

```
vendor/bin/phpunit --testsuite block_cr_extension_testsuite
```

### JavaScript のビルド

`amd/build/*.min.js` と `.map` は、Moodle の grunt で生成したものです。`amd/src/` を変えたら、プラグインを置いた Moodle で次を実行し、`amd/src` と `amd/build` を同じコミットに入れてください。

```
cd public/blocks/cr_extension
npx grunt amd
```

## ライセンス

GNU GPL v3 以降
