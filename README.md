# SCORE NOTE

東京ヴェルディのリーグ戦を見返し、次の試合のスコアを予想するPHPアプリ。結果、スタッツ、プレビュー、Eloによる勝敗予測、投稿とその集計を1ページで表示する。

公開版はさくらのレンタルサーバで動作する。[SCORE NOTEを開く](https://fancdesign.sakura.ne.jp/score/)

## XAMPPで開く

このMacで `start-xampp.command` をダブルクリックして [SCORE NOTE](http://127.0.0.1:8187/score/) を開く。Mac版XAMPPのApacheとPHPを使用する。終了時は起動したターミナルで Control + C を押す。

## 試合とElo

2026年12月14日時点のデータを同梱。リーグ戦の第1〜19節が対象で、予想カードは12月19日の第20節、鹿島対東京V。画面ではホーム、アウェーの順にスコアを読む。スタッツとプレビューには確認に使った公式ページへのリンクがある。[東京ヴェルディ公式試合一覧](https://www.verdy.co.jp/match/schedule/2026) · [Jリーグ公式日程](https://www.jleague.jp/j1/match/search-list/?all=true&club=tokyov)

Eloのバーは90分でのホーム勝ち、引き分け、アウェー勝ちのモデル予測。みんなの投稿は別に集計する。`match-data.php` が対象試合・結果・記事を、`elo.php` がレーティングから勝敗の確率を求める処理を担当する。対象節を更新するときは試合データとEloの基準日を合わせる。

## 投稿の流れ

1. `index.php` でスコア、注目選手、表示名を入力する。メールアドレスの入力は任意。
2. `write.php` がPOSTで受け取り、試合IDと入力内容を検証する。`functions.php` が排他ロックを使って、その試合のCSVに1行追記する。
3. 登録後、ページ内のみんなの予想と集計が更新される。メールアドレスは一覧に表示しない。

## さくらに配置する場合

`public/score/` を `www/score/` に転送する。公開先は `https://取得したドメイン/score/`。CSVは公開領域の外、`www` と同じ階層の `score-note-data/` に保存する。このディレクトリはPHPの実行ユーザーが書き込める状態にする。
