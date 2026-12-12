<?php
// Outils communs du test de migration (tests/impact/migration.sh) : comptes de test, appels HTTP, empreintes de tables.
declare(strict_types=1);
function pdo(string $p): PDO { $d = new PDO('sqlite:' . $p, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]); $d->exec('PRAGMA busy_timeout = 5000'); return $d; }
function account(PDO $db, string $name, string $email): array {
    $db->prepare('INSERT INTO users (email, name, pass, lang, created, verified, utoken) VALUES (?, ?, ?, ?, ?, 1, ?)')->execute([$email, $name, '', 'fr', time(), bin2hex(random_bytes(8))]);
    $uid = (int) $db->lastInsertId(); $raw = bin2hex(random_bytes(24)); $csrf = bin2hex(random_bytes(16));
    $db->prepare('INSERT INTO sessions (hash, uid, csrf, exp) VALUES (?, ?, ?, ?)')->execute([hash('sha256', $raw), $uid, $csrf, time() + 86400]);
    return ['id' => $uid, 'token' => $raw, 'csrf' => $csrf, 'name' => $name];
}
function req(string $api, ?array $who, string $action, ?array $body = null, array $q = []): array {
    $ch = curl_init($api . '?' . http_build_query(['action' => $action] + $q));
    $h = ['X-Impact-App: 1', 'X-Requested-With: impact'];
    if ($who) { $h[] = 'X-Impact-Token: ' . $who['token']; $h[] = 'X-CSRF: ' . $who['csrf']; }
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code, 'raw' => substr($raw, 0, 300)] + (is_array($j) ? $j : ['error' => 'not_json']);
}
$pass = 0; $fail = [];
function check(bool $ok, string $what): void { global $pass, $fail; if ($ok) $pass++; else { $fail[] = $what; echo "  ÉCHEC : $what\n"; } }
function done(string $title): void { global $pass, $fail; echo "$title : $pass vérifications, " . count($fail) . " échec(s)\n"; exit($fail ? 1 : 0); }
/** Empreinte de chaque table (nombre de lignes + hachage du contenu trié). $cols projette certaines
 * tables sur une liste de colonnes explicite (ex. celles d'avant une migration qui en a ajouté : une
 * migration additive change le hachage « avant/après » d'une table existante sans changer ses données). */
function snapshot(PDO $db, array $skip = [], array $cols = []): array {
    $out = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        if (in_array($t, $skip, true)) continue;
        $select = isset($cols[$t]) ? '"' . implode('","', $cols[$t]) . '"' : '*';
        $rows = $db->query("SELECT $select FROM \"$t\"")->fetchAll(PDO::FETCH_NUM);
        $lines = array_map(fn($r) => json_encode($r), $rows); sort($lines);
        $out[$t] = [count($rows), md5(implode("\n", $lines))];
    }
    return $out;
}
