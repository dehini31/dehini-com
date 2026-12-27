<?php
/** Regression for story reports. Uses only the isolated database built by run_local.py. */
declare(strict_types=1);
[$_, $api, $dbPath] = $argv + [null, null, null];
if (!$api || !str_starts_with($api, 'http://127.0.0.1:') || !$dbPath || !is_file($dbPath)) exit(2);
$db = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$check = function ($condition, $label) { if (!$condition) { fwrite(STDERR, "FAIL $label\n"); exit(1); } echo "PASS $label\n"; };
function report(string $api, int $id): array {
    $c = curl_init($api . '?action=report');
    curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['id' => $id]), CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['X-Requested-With: impact','Content-Type: application/json'], CURLOPT_TIMEOUT => 10]);
    $r = curl_exec($c);
    $status = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
    return [$status, json_decode((string) $r, true)];
}
$insert = $db->prepare("INSERT INTO stories(qid,author,exp,imp,lang,status,ehash,created,updated) VALUES(1,'Test','Example','Example','fr',?,?,?,?)");
$ids = [];
foreach (['published','pending','hidden'] as $status) { $insert->execute([$status, bin2hex(random_bytes(16)), time(), time()]); $ids[$status] = (int) $db->lastInsertId(); }
foreach ([0,99999999,$ids['pending'],$ids['hidden']] as $id) { [$code,$body] = report($api,$id); $check($code === 404 && ($body['error'] ?? '') === 'not_found', 'non-reportable story rejected'); }
[$code,$body] = report($api,$ids['published']);
$check($code === 200 && !empty($body['ok']), 'published story accepted');
$counts = $db->query('SELECT status, reports FROM stories ORDER BY id DESC LIMIT 3')->fetchAll(PDO::FETCH_KEY_PAIR);
$check((int)$counts['published'] === 1 && (int)$counts['pending'] === 0 && (int)$counts['hidden'] === 0,'only the published story report is recorded');
[$code,$body] = report($api,$ids['published']);
$check($code === 429 && ($body['error'] ?? '') === 'rate','duplicate IP report rate limited');
echo "REPORT_REGRESSION_OK\n";
