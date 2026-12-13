<?php
/** Only against the disposable loopback server and DB prepared by tests/impact/run.sh. */
declare(strict_types=1);
[$_, $API, $DBP] = $argv + [null, null, null];
if (!$API || !$DBP || !is_file($DBP) || parse_url($API, PHP_URL_HOST) !== '127.0.0.1' ||
    parse_url($API, PHP_URL_SCHEME) !== 'http' || basename($DBP) !== 'impact.sqlite' ||
    !str_contains(str_replace('\\', '/', $DBP), '/impact-data/')) {
    fwrite(STDERR, "Only a disposable loopback fixture database is allowed.\n");
    exit(2);
}
$db = new PDO('sqlite:' . $DBP, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('PRAGMA busy_timeout = 5000');
$checks = 0;
function check(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
    echo "ok - $label\n";
}
function sessionFor(int $uid): array {
    global $db;
    $token = bin2hex(random_bytes(24)); $csrf = bin2hex(random_bytes(16));
    $db->prepare('INSERT INTO sessions (hash, uid, csrf, exp) VALUES (?, ?, ?, ?)')->execute([hash('sha256', $token), $uid, $csrf, time() + 3600]);
    return ['token' => $token, 'csrf' => $csrf];
}
function req(string $action, ?array $body, ?array $who = null): array {
    global $API;
    $ch = curl_init($API . '?' . http_build_query(['action' => $action]));
    $h = ['X-Impact-App: 1', 'X-Requested-With: impact'];
    if ($who) { $h[] = 'X-Impact-Token: ' . $who['token']; $h[] = 'X-CSRF: ' . $who['csrf']; }
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $result = json_decode((string) curl_exec($ch), true);
    return ['status' => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE)] + (is_array($result) ? $result : ['error' => 'not_json']);
}
function makeUser(string $hash, string $resetToken): int {
    global $db;
    $db->prepare('INSERT INTO users (email,name,pass,lang,created,verified,utoken,rhash,rexp) VALUES (?,?,?,?,?,1,?,?,?)')
        ->execute(['pw-' . bin2hex(random_bytes(8)) . '@test.local', 'Password fixture', $hash, 'fr', time(), bin2hex(random_bytes(16)), hash('sha256', $resetToken), time()+3600]);
    return (int) $db->lastInsertId();
}
$old = 'fixture-password-old-2026';
$new = 'fixture-password-new-2026';
$uid = makeUser(password_hash($old, PASSWORD_DEFAULT), 'fixture-reset');
$otherUid = makeUser('', 'fixture-google-reset');
$a = sessionFor($uid);
$b = sessionFor($uid);
$google = sessionFor($otherUid);
$body = ['current_password' => $old, 'new_password' => $new];
check(req('password_change', $body)['status'] === 401, 'unauthenticated rejected');
check(req('password_change', null, $a)['status'] === 405, 'GET rejected');
check(req('password_change', $body, ['token'=>$a['token'],'csrf'=>'bad'])['status'] === 401, 'bad CSRF rejected');
check((req('me', null, $a)['user']['password_change'] ?? false) === true, 'feature advertised');
check((req('password_change', ['current_password'=>'wrong','new_password'=>$new], $a)['error'] ?? '') === 'bad_current_password', 'wrong current password rejected');
check((req('password_change', ['current_password'=>$old,'new_password'=>'short'], $a)['error'] ?? '') === 'password_change_length', 'short password rejected');
check((req('password_change', ['current_password'=>$old,'new_password'=>str_repeat('a',73)], $a)['error'] ?? '') === 'password_change_length', 'bcrypt truncation prevented');
check((req('password_change', ['current_password'=>$old,'new_password'=>$old], $a)['error'] ?? '') === 'password_same', 'same password rejected');
check((req('password_change', $body, $google)['error'] ?? '') === 'password_reset_required', 'account without password requires email verification');
$r = req('password_change', $body, $a);
check(($r['ok'] ?? false) === true, 'password changed');
$stmt = $db->prepare('SELECT pass,rhash,rexp FROM users WHERE id=?');
$stmt->execute([$uid]); $row = $stmt->fetch(); $stmt->closeCursor();
check(password_verify($new, $row['pass']) && !password_verify($old, $row['pass']), 'new hash stored and old password invalid');
check($row['rhash'] === null && (int)$row['rexp'] === 0, 'old reset token invalidated');
check((req('reset', ['token'=>'fixture-reset','password'=>'fixture-old-reset-2026'])['error'] ?? '') === 'bad_token', 'old reset link cannot override new password');
check(is_array(req('me', null, $a)['user'] ?? null), 'current session preserved');
check((req('me', null, $b)['user'] ?? null) === null, 'other session revoked');
check(is_array(req('me', null, $google)['user'] ?? null), 'unrelated session preserved');
check((req('password_change', $body, $a)['error'] ?? '') === 'bad_current_password', 'old password cannot change again');
echo "$checks checks passed.\n";
