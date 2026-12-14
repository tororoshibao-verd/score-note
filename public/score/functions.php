<?php
declare(strict_types=1);

session_name('score_note');
session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

const PREDICTION_COLUMNS = ['nickname', 'email', 'home_score', 'away_score', 'player', 'created_at'];

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formToken(): string
{
    return $_SESSION['form_token'] ??= bin2hex(random_bytes(32));
}

function takeFormState(): array
{
    $state = $_SESSION['form_state'] ?? [[], []];
    unset($_SESSION['form_state']);
    return $state;
}

function takeSuccess(): bool
{
    $success = $_SESSION['saved'] ?? false;
    unset($_SESSION['saved']);
    return $success;
}

function predictionFile(string $matchId): string
{
    // 公開フォルダの外に保存するので、メールを含むCSVにURLから直接アクセスできません。
    return dirname(__DIR__, 2) . '/score-note-data/' . rawurlencode($matchId) . '.csv';
}

function savePrediction(string $matchId, array $prediction): void
{
    $path = predictionFile($matchId);
    $directory = dirname($path);
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('保存先を準備できませんでした。');
    }

    $file = @fopen($path, 'c+b');
    if ($file === false) {
        throw new RuntimeException('予想の保存先を開けませんでした。');
    }
    try {
        // 同時投稿でも1件ずつ、必ずCSVの末尾に書く。
        if (!flock($file, LOCK_EX) || fseek($file, 0, SEEK_END) !== 0) {
            throw new RuntimeException('予想の保存先を使用できませんでした。');
        }
        $start = ftell($file);
        if ($start === false) {
            throw new RuntimeException('予想の書き込み位置を取得できませんでした。');
        }
        $row = [];
        foreach (PREDICTION_COLUMNS as $column) {
            $row[] = $prediction[$column];
        }
        if (@fputcsv($file, $row, ',', '"', '') === false || !fflush($file)) {
            ftruncate($file, $start);
            throw new RuntimeException('予想を書き込めませんでした。');
        }
    } finally {
        fclose($file); // ロックも解放されます。
    }
}

function readPredictions(string $matchId): array
{
    $path = predictionFile($matchId);
    if (!file_exists($path)) {
        return [];
    }
    $file = @fopen($path, 'rb');
    if ($file === false) {
        throw new RuntimeException('予想一覧を読み込めませんでした。');
    }
    try {
        if (!flock($file, LOCK_SH)) {
            throw new RuntimeException('予想一覧を読み込めませんでした。');
        }
        $predictions = [];
        while (($row = fgetcsv($file, 0, ',', '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            if (count($row) !== count(PREDICTION_COLUMNS)) {
                throw new RuntimeException('予想データの形式を確認できませんでした。');
            }
            $predictions[] = array_combine(PREDICTION_COLUMNS, $row);
        }
        if (!feof($file)) {
            throw new RuntimeException('予想一覧を最後まで読み込めませんでした。');
        }
        return $predictions;
    } finally {
        fclose($file);
    }
}
