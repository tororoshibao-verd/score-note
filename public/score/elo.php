<?php
declare(strict_types=1);

// VerdyApps の EloReplayEngine で公式結果を反映したレーティングを使う。
// 予測式と補正値は Android 版の MatchOutlookCalculator / DashboardState に合わせる。
function scoreOdds(array $fixture): ?array
{
    $snapshot = json_decode(file_get_contents(__DIR__ . '/elo-ratings.json'), true, 512, JSON_THROW_ON_ERROR);
    $homeId = $fixture['homeId'] ?? $snapshot['clubIds'][$fixture['home'] ?? ''] ?? null;
    $awayId = $fixture['awayId'] ?? $snapshot['clubIds'][$fixture['away'] ?? ''] ?? null;
    $home = $snapshot['ratings'][$homeId] ?? null;
    $away = $snapshot['ratings'][$awayId] ?? null;
    if ($home === null || $away === null || $homeId === $awayId) {
        return null;
    }

    // 試合前の予想に、その試合以降の結果を含むスナップショットを使わない。
    $kickoff = $fixture['kickoffAt'] ?? $fixture['date'] ?? '';
    if ($kickoff === '' || strtotime($kickoff) <= strtotime($snapshot['asOfJst'])) {
        return null;
    }

    $homeAdvantage = !empty($fixture['neutralVenue']) ? 0.0 : 40.0;
    $expected = 1.0 / (1.0 + 10.0 ** (($away - $home - $homeAdvantage) / 200.0));
    $drawChance = 0.27 * 4.0 * $expected * (1.0 - $expected);
    $homeChance = (1.0 - $drawChance) * $expected;

    // 0.1ポイント単位で合計100%になるよう、最後の項目で丸めの端数を調整。
    $homeTenths = (int) round($homeChance * 1000);
    $drawTenths = (int) round($drawChance * 1000);
    return [
        'home' => $homeTenths / 10,
        'draw' => $drawTenths / 10,
        'away' => (1000 - $homeTenths - $drawTenths) / 10,
        'ratings' => ['home' => $home, 'away' => $away],
        'source' => $snapshot['model'],
        'asOf' => $snapshot['asOf'],
    ];
}
