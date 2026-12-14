<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('予想は入力フォームから送信してください。');
}

function backToForm(array $values, array $errors): void
{
    $_SESSION['form_state'] = [$values, $errors];
    header('Location: index.php#prediction', true, 303);
    exit;
}

$token = $_POST['token'] ?? '';
if (!is_string($token) || $token === '') {
    backToForm([], ['_form' => 'フォームを開き直して、もう一度送信してください。']);
}
// 同じ送信を連打した場合は、先に保存した結果を表示します。
if (isset($_SESSION['last_saved_token']) && hash_equals($_SESSION['last_saved_token'], $token)) {
    header('Location: index.php#answers', true, 303);
    exit;
}
if (!isset($_SESSION['form_token']) || !hash_equals($_SESSION['form_token'], $token)) {
    backToForm([], ['_form' => 'フォームの有効期限が切れました。もう一度入力してください。']);
}

// 表示後に対象試合が切り替わっても、別の試合の予想として登録しない。
$data = require __DIR__ . '/match-data.php';
$matchId = (string) ($data['fixture']['id'] ?? '');
if ($matchId === '' || ($_POST['match_id'] ?? null) !== $matchId) {
    backToForm([], ['_form' => '対象の試合が変わりました。対戦カードを確認してください。']);
}

$values = [];
foreach (['nickname', 'email', 'home_score', 'away_score', 'player'] as $field) {
    $input = $_POST[$field] ?? '';
    $values[$field] = is_string($input) ? trim($input) : '';
}

$errors = [];
foreach (['nickname' => '名前', 'player' => '注目選手'] as $field => $label) {
    if (!preg_match('/\A[^\p{C}]{1,40}\z/u', $values[$field]) || preg_match('/\A\s+\z/u', $values[$field])) {
        $errors[$field] = $label . 'を1〜40文字で入力してください。';
    }
}
$email = $values['email'];
if ($email !== '' && (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
    $errors['email'] = 'メールアドレスの形式を確認してください。';
}
foreach (['home_score', 'away_score'] as $field) {
    if (!preg_match('/\A[0-9]{1,2}\z/', $values[$field])) {
        $errors[$field] = '得点は0〜99の半角数字で入力してください。';
    }
}
if ($errors) {
    backToForm($values, $errors);
}

$prediction = $values;
$prediction['home_score'] = (int) $values['home_score'];
$prediction['away_score'] = (int) $values['away_score'];
$prediction['created_at'] = (new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo')))->format('Y-m-d H:i:s');
try {
    savePrediction($matchId, $prediction);
} catch (RuntimeException $error) {
    backToForm($values, ['_form' => $error->getMessage() . ' 時間をおいて再度送信してください。']);
}
$_SESSION['last_saved_token'] = $token;
$_SESSION['saved'] = true;
unset($_SESSION['form_token'], $_SESSION['form_state']);
header('Location: index.php#answers', true, 303);
exit;
