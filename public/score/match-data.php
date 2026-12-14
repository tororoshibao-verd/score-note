<?php
declare(strict_types=1);

// 公式記録を確認した時点のデータ。試合名・スコア・スタッツはすべてホーム→アウェイ順です。
return [
    'updated' => '2026-12-14',
    'season' => '2026/27 明治安田J1リーグ',
    'source' => 'https://www.verdy.co.jp/match/schedule/2026',
    'fixture' => [
        'id' => 'j1-20261219-kashima-tokyov',
        'date' => '2026-12-19',
        'kickoffAt' => '2026-12-19T15:00:00+09:00',
        'round' => 20,
        'competition' => '明治安田J1リーグ',
        'venue' => 'MUFGスタジアム',
        'home' => '鹿島アントラーズ',
        'away' => '東京ヴェルディ',
        'homeId' => 'kashima_antlers',
        'awayId' => 'tokyo_verdy',
        'source' => 'https://www.verdy.co.jp/match/info/2026121901/event',
        'preview' => [
            '8月の直接対決は、味スタで鹿島が2–0で勝利した。東京Vの枠内シュートは2本、鹿島は6本。立場が入れ替わる今回は、東京Vが敵陣で何度シュートまで運べるかに注目したい。',
            '東京Vは直近のG大阪戦でシュート13本、うち枠内7本を記録したが、23分の失点を返せず0–1。京都戦では枠内1本を得点に結びつけている。チャンスの数と、それを得点に変える最後の一手が予想を分ける。',
            '鹿島も前節は広島に1–3で敗れた。東京Vが先に得点すれば、8月とは違う展開を鹿島に迫れる。最初の1点をどちらが取るか、そこからスコアを考えたい。',
        ],
        'previewSources' => [
            '今季の直接対決' => 'https://www.verdy.co.jp/match/info/2026082906/result',
            '東京V対京都' => 'https://www.verdy.co.jp/match/info/2026120504/result',
            'G大阪対東京V' => 'https://www.verdy.co.jp/match/info/2026121203/result',
            '広島対鹿島' => 'https://www.jleague.jp/match/j1/2026/121305/',
        ],
    ],
    // シュート・枠内シュート・xGは公式サイトの試合終了時テキスト速報、セットプレーは試合記録の合計。
    'results' => json_decode(file_get_contents(__DIR__ . '/data/j1-results.json'), true, 512, JSON_THROW_ON_ERROR),
    'cupResults' => json_decode(file_get_contents(__DIR__ . '/data/cup-results.json'), true, 512, JSON_THROW_ON_ERROR),
];
