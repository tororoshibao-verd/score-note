<?php
require_once __DIR__ . '/functions.php';

$data = ['updated' => '', 'season' => '', 'source' => '', 'fixture' => null, 'results' => []];
$dataError = false;
try {
    if (!is_readable(__DIR__ . '/match-data.php')) {
        throw new RuntimeException();
    }
    $loaded = require __DIR__ . '/match-data.php';
    if (!is_array($loaded) || !isset($loaded['results']) || !is_array($loaded['results'])) {
        throw new RuntimeException();
    }
    $data = $loaded + $data;
} catch (Throwable $error) {
    $dataError = true;
}

$fixture = $data['fixture'];
$latest = $data['results'][0] ?? null;
$odds = null;
if ($fixture && is_file(__DIR__ . '/elo.php')) {
    try {
        require_once __DIR__ . '/elo.php';
        $odds = scoreOdds($fixture);
    } catch (Throwable $error) {
        $odds = null;
    }
}
[$values, $errors] = takeFormState();
$success = takeSuccess();
$predictions = [];
$storageError = false;
if ($fixture) {
    try {
        $predictions = readPredictions($fixture['id']);
    } catch (RuntimeException $error) {
        $storageError = true;
    }
}
$counts = ['home' => 0, 'draw' => 0, 'away' => 0];
foreach ($predictions as $row) {
    $homeScore = (int) $row['home_score'];
    $awayScore = (int) $row['away_score'];
    if ($homeScore > $awayScore) {
        $counts['home']++;
    } elseif ($homeScore < $awayScore) {
        $counts['away']++;
    } else {
        $counts['draw']++;
    }
}

function roundLabel($round): string
{
    return is_numeric($round) ? '第' . $round . '節' : (string) $round;
}

function teamLabel(string $name): string
{
    return ['東京ヴェルディ' => '東京V', '鹿島アントラーズ' => '鹿島'][$name] ?? $name;
}
$labels = $fixture ? ['home' => teamLabel($fixture['home']) . '勝ち', 'draw' => '引き分け', 'away' => teamLabel($fixture['away']) . '勝ち'] : [];
$resultGroups = ['history' => ['title' => '全節の結果・スタッツ', 'matches' => $data['results']]];
if (!empty($data['cupResults'])) {
    $resultGroups['cup-history'] = ['title' => 'カップ戦の結果', 'matches' => $data['cupResults']];
}
?>
<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Score Note | 東京ヴェルディのスコア予想</title>
  <link rel="stylesheet" href="style.css">
  <script src="score.js" defer></script>
</head>
<body>
  <a href="#main" class="skip">本文へ</a>
  <header class="masthead"><div class="wrap">
    <h1 class="brand" lang="en">SCORE NOTE</h1>
  </div></header>
  <main id="main" class="wrap">
    <div class="season-line"><strong>東京ヴェルディ<span class="season"><?= h($data['season']) ?></span></strong>
      <?php if ($data['updated']): ?><span>データ確認 <time><?= h($data['updated']) ?></time></span><?php endif; ?>
    </div>
    <?php if ($dataError): ?><p class="notice error" role="alert">試合データを読み込めませんでした。</p><?php endif; ?>
    <section aria-labelledby="last-title" class="last-match">
      <header class="match-header"><h2 id="last-title">直近のリーグ戦</h2>
        <?php if ($latest): ?><span><?= h(roundLabel($latest['round'])) ?> ・ <?= h($latest['date']) ?></span><?php endif; ?>
      </header>
      <?php if ($latest): ?>
        <div class="scoreboard">
          <div class="club"><small lang="en">HOME</small><strong><?= h($latest['home']) ?></strong></div>
          <div class="final-score"><b><?= h($latest['home_score']) ?></b><span>–</span><b><?= h($latest['away_score']) ?></b></div>
          <div class="club away"><small lang="en">AWAY</small><strong><?= h($latest['away']) ?></strong></div>
        </div>
        <?php if (!empty($latest['stats'])): ?>
          <dl class="recent-stats">
            <?php foreach (array_slice($latest['stats'], 0, 3, true) as $name => $value): ?>
              <div><dt><?= h($name) ?></dt><dd><?= h($value) ?></dd></div>
            <?php endforeach; ?>
          </dl>
        <?php endif; ?>
      <?php else: ?><p class="plain-message">確認済みのリーグ戦結果はまだありません。</p><?php endif; ?>
    </section>
    <?php foreach ($resultGroups as $groupId => $group): ?>
    <details id="<?= $groupId ?>" class="disclosure history">
      <summary><strong><?= h($group['title']) ?></strong><span class="summary-tail"><?= count($group['matches']) ?> 試合<i class="chevron" aria-hidden="true"></i></span></summary>
      <div class="history-list">
        <?php foreach ($group['matches'] as $index => $match): ?>
          <details class="round-row" id="<?= $groupId ?>-<?= $index ?>">
            <summary>
              <span class="round-label"><?= $groupId === 'cup-history' ? h(($match['competition'] ?? '') . ' ') : '' ?><?= h(roundLabel($match['round'])) ?><small><?= h($match['date']) ?></small></span>
              <span class="round-teams"><?= h(teamLabel($match['home'])) ?> <b><?= h($match['home_score']) ?> – <?= h($match['away_score']) ?></b> <?= h(teamLabel($match['away'])) ?><?php if (!empty($match['penalties'])): ?>（PK <?= h($match['penalties']) ?>）<?php endif; ?></span>
              <i class="chevron" aria-hidden="true"></i>
            </summary>
            <div class="round-body">
              <p class="hint">ホーム <?= h($match['home']) ?> ／ アウェー <?= h($match['away']) ?></p>
              <?php if ($match['stats']): ?>
                <dl class="row-stats"><?php foreach ($match['stats'] as $name => $value): ?><div><dt><?= h($name) ?></dt><dd><?= h($value) ?></dd></div><?php endforeach; ?></dl>
              <?php else: ?><p class="hint">この試合のスタッツは未収録です。</p><?php endif; ?>
              <?php if (!empty($match['source'])): ?><a class="source" href="<?= h($match['source']) ?>">試合記録の出典 <span aria-hidden="true">↗</span></a><?php endif; ?>
            </div>
          </details>
        <?php endforeach; ?>
      </div>
    </details>
    <?php endforeach; ?>

    <section class="next-match" aria-labelledby="next-title">
      <div class="match-header"><h2 id="next-title">次節の試合予想</h2>
        <?php if ($fixture): ?><span><?= h($fixture['competition']) ?><?php if (isset($fixture['round'])): ?> ・ <?= h(roundLabel($fixture['round'])) ?><?php endif; ?></span><?php endif; ?>
      </div>
      <?php if ($fixture): ?>
        <div class="versus-line"><strong><?= h($fixture['home']) ?></strong><small lang="en">vs</small><strong><?= h($fixture['away']) ?></strong></div>
        <p class="fixture-meta">
          <?php if (!empty($fixture['kickoffAt'])): ?>
            <time datetime="<?= h($fixture['kickoffAt']) ?>"><?= h((new DateTimeImmutable($fixture['kickoffAt']))->setTimezone(new DateTimeZone('Asia/Tokyo'))->format('Y.m.d H:i')) ?>（日本時間）</time>
          <?php else: ?><?= h($fixture['date']) ?><?php endif; ?>
          <?php if (!empty($fixture['venue'])): ?><span><?= h($fixture['venue']) ?></span><?php endif; ?>
        </p>
        <details class="preview" id="preview">
          <summary>次節プレビューを読む <i class="chevron" aria-hidden="true"></i></summary>
          <div class="preview-copy">
            <?php foreach ($fixture['preview'] as $paragraph): ?><p><?= h($paragraph) ?></p><?php endforeach; ?>
            <?php if (empty($fixture['preview'])): ?><p>プレビューは準備中です。</p><?php endif; ?>
            <ul class="preview-sources" aria-label="プレビューの出典">
              <?php if (!empty($fixture['source'])): ?><li><a class="source" href="<?= h($fixture['source']) ?>">対戦カード ↗</a></li><?php endif; ?>
              <?php foreach ($fixture['previewSources'] ?? [] as $name => $url): ?>
                <li><a class="source" href="<?= h($url) ?>"><?= h($name) ?> ↗</a></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </details>
      <?php else: ?><p class="plain-message">次の対戦カードが決まり次第、予想を受け付けます。</p><?php endif; ?>
    </section>
    <?php if ($fixture): ?>
      <div class="prediction-grid">
        <section class="prediction-panel" id="prediction" aria-labelledby="prediction-title">
          <h2 id="prediction-title">スコアを予想する</h2>
          <div class="elo-card">
            <h3>Eloレーティングによる勝敗確率</h3>
            <?php if ($odds): ?>
              <div class="probability-bar" aria-hidden="true"><?php foreach ($labels as $key => $label): ?><span class="<?= $key ?>" style="width:<?= (float) $odds[$key] ?>%"></span><?php endforeach; ?></div>
              <dl class="probability-labels">
                <?php foreach ($labels as $key => $label): ?>
                  <div class="<?= $key ?>"><dt><?= h($label) ?></dt><dd><?= number_format($odds[$key], 1) ?><small>%</small></dd></div>
                <?php endforeach; ?>
              </dl>
              <p class="rating-note"><?= h($odds['asOf']) ?> 時点のElo　<?= h(teamLabel($fixture['home'])) ?> <?= round($odds['ratings']['home']) ?> ／ <?= h(teamLabel($fixture['away'])) ?> <?= round($odds['ratings']['away']) ?></p>
            <?php else: ?><p class="hint">算出に必要なデータを確認中です。</p><?php endif; ?>
          </div>
          <form action="write.php" method="post" id="prediction-form">
            <input type="hidden" name="token" value="<?= h(formToken()) ?>">
            <input type="hidden" name="match_id" value="<?= h($fixture['id']) ?>">
            <?php if ($errors): ?><p class="notice error" role="alert" tabindex="-1"><?= h($errors['_form'] ?? '入力内容を確認してください。') ?></p><?php endif; ?>
            <fieldset><legend>90分終了時のスコア</legend>
              <div class="score-pair"><?php foreach (['home_score' => $fixture['home'], 'away_score' => $fixture['away']] as $key => $team): ?>
                <div class="score-field">
                  <label for="<?= $key ?>"><?= h($team) ?></label>
                  <input type="number" id="<?= $key ?>" name="<?= $key ?>" min="0" max="99" step="1" inputmode="numeric" placeholder="0" required
                         value="<?= h($values[$key] ?? '') ?>" <?php if (isset($errors[$key])): ?>aria-invalid="true" aria-describedby="<?= $key ?>-error"<?php endif; ?>>
                  <?php if (isset($errors[$key])): ?><small class="field-error" id="<?= $key ?>-error"><?= h($errors[$key]) ?></small><?php endif; ?>
                </div>
              <?php endforeach; ?></div>
            </fieldset>
            <?php foreach (['player' => '注目選手', 'nickname' => '表示名', 'email' => 'メールアドレス'] as $key => $label): ?>
              <div class="field">
                <label for="<?= $key ?>"><?= $label ?><?php if ($key === 'email'): ?><span class="private">任意・非公開</span><?php endif; ?></label>
                <input id="<?= $key ?>" name="<?= $key ?>" type="<?= $key === 'email' ? 'email' : 'text' ?>" maxlength="<?= $key === 'email' ? 254 : 40 ?>"
                       <?php if ($key === 'email' || $key === 'nickname'): ?>autocomplete="<?= $key ?>"<?php endif; ?>
                       <?php if ($key !== 'email'): ?>required<?php endif; ?> value="<?= h($values[$key] ?? '') ?>" <?php if (isset($errors[$key])): ?>aria-invalid="true" aria-describedby="<?= $key ?>-error"<?php endif; ?>>
                <?php if (isset($errors[$key])): ?><small class="field-error" id="<?= $key ?>-error"><?= h($errors[$key]) ?></small><?php endif; ?>
              </div>
            <?php endforeach; ?>
            <button class="submit" type="submit">予想を投稿する <span aria-hidden="true">→</span></button>
            <p id="send-status" role="status" class="hint"></p>
          </form>
        </section>
        <section class="answers-panel" id="answers" aria-labelledby="answers-title">
          <div class="section-heading"><h2 id="answers-title" tabindex="-1">みんなの予想</h2>
            <?php if (!$storageError): ?><span><?= count($predictions) ?> 件</span><?php endif; ?>
          </div>
          <?php if ($success): ?><p class="notice success" role="status" tabindex="-1">予想を登録しました。</p><?php endif; ?>
          <?php if ($storageError): ?><p class="notice error" role="alert">予想を読み込めませんでした。時間をおいてもう一度お試しください。</p>
          <?php else: ?>
            <dl class="vote-counts"><?php foreach ($labels as $key => $label): ?><div><dt><?= h($label) ?></dt><dd><?= $counts[$key] ?><small> 件</small></dd></div><?php endforeach; ?></dl>
            <?php if (!$predictions): ?><p class="empty">この試合の予想はまだありません。</p>
            <?php else: ?>
              <div class="table-scroll" tabindex="0" role="region" aria-label="予想一覧、新しい順">
                <table><thead><tr><th scope="col">表示名</th><th scope="col"><?= h(teamLabel($fixture['home'])) ?> – <?= h(teamLabel($fixture['away'])) ?></th><th scope="col">注目選手</th><th scope="col">投稿日時（日本時間）</th></tr></thead>
                  <tbody><?php foreach (array_reverse($predictions) as $row): ?><tr><td><?= h($row['nickname']) ?></td><td class="score-cell"><?= (int) $row['home_score'] ?> – <?= (int) $row['away_score'] ?></td><td><?= h($row['player']) ?></td><td><?= h($row['created_at']) ?></td></tr><?php endforeach; ?></tbody>
                </table>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </section>
      </div>
    <?php endif; ?>
  </main>
  <footer class="wrap"><span>Score Note ／ 非公式ファンサイト</span><?php if ($data['source']): ?><a href="<?= h($data['source']) ?>">試合データの出典 ↗</a><?php endif; ?></footer>
</body>
</html>
