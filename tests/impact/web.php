<?php
/**
 * Page web « Between Us » (impact/go.php) dans un vrai navigateur : prépare le compte de l'hôte, une session
 * historique (flow 0, créée sans l'en-tête 2.4.0) et un second serveur drapeau activé (port $PORT+15,
 * server2.php), puis lance tests/impact/web.js (Playwright). WEB_SHOTS=<dossier> : captures d'écran du parcours.
 *   php tests/impact/web.php <url de api.php> <chemin de la base de test> <dossier $DIR de run.sh> <port>
 * Sans Playwright (require('playwright') impossible), la suite est sautée avec un message, pas en échec.
 */
declare(strict_types=1);

[$_, $API, $DBP, $DIR, $PORT] = $argv + [null, null, null, null, null];
if (!$API || !$DBP || !is_file($DBP) || !$DIR || !$PORT) {
    fwrite(STDERR, "usage : web.php <api> <base> <dossier> <port>\n");
    exit(2);
}
exec('node -e "require(\'playwright\')" 2>/dev/null', $_out, $code);
if ($code !== 0) {
    echo "web.php : Playwright introuvable (NODE_PATH ?), parcours navigateur non testé\n";
    exit(0);
}

$db = new PDO('sqlite:' . $DBP, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA busy_timeout = 5000');
$db->prepare('INSERT INTO users (email, name, pass, lang, created, verified, utoken) VALUES (?, ?, ?, ?, ?, 1, ?)')
    ->execute(['host-web@example.test', 'Hôte Web', '', 'fr', time(), bin2hex(random_bytes(8))]);
$uid = (int) $db->lastInsertId();
$raw = bin2hex(random_bytes(24));
$csrf = bin2hex(random_bytes(16));
$db->prepare('INSERT INTO sessions (hash, uid, csrf, exp) VALUES (?, ?, ?, ?)')
    ->execute([hash('sha256', $raw), $uid, $csrf, time() + 86400]);
// Partenaire d'une session historique (flow 0), créée comme par l'application 2.3.0 (sans X-Impact-Duo).
$db->prepare('INSERT INTO users (email, name, pass, lang, created, verified, utoken) VALUES (?, ?, ?, ?, ?, 1, ?)')
    ->execute(['legacy-web@example.test', 'Ancien Partenaire', '', 'fr', time(), bin2hex(random_bytes(8))]);
$uid2 = (int) $db->lastInsertId();
$raw2 = bin2hex(random_bytes(24));
$csrf2 = bin2hex(random_bytes(16));
$db->prepare('INSERT INTO sessions (hash, uid, csrf, exp) VALUES (?, ?, ?, ?)')
    ->execute([hash('sha256', $raw2), $uid2, $csrf2, time() + 86400]);
$pack = (int) $db->query("SELECT id FROM lib_packs WHERE slug = 'what_connects_us-5'")->fetchColumn();
// La limite « duo_token » (30 par minute et par IP) est partagée avec les suites précédentes (même base, même IP).
$db->exec("DELETE FROM rate WHERE k LIKE 'duo_token|%'");
$db = null; // aucun verrou de lecture laissé ouvert pendant le parcours

require_once __DIR__ . '/server2.php';
$API2 = server2_start($DIR, $DBP, (int) $PORT + 15, 'web');
$on = substr($API2, 0, -strlen('api.php'));
$off = substr((string) $API, 0, -strlen('api.php'));

/** Appel sans en-tête de protocole 2.4.0 (comme l'application 2.3.0) : la session créée reste historique. */
function legacy_call(string $api, string $token, string $csrf, string $action, array $body): array
{
    $ch = curl_init($api . '?action=' . $action);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_POSTFIELDS => json_encode($body),
        CURLOPT_HTTPHEADER => ['X-Requested-With: impact', 'Content-Type: application/json', 'X-Impact-Token: ' . $token, 'X-CSRF: ' . $csrf]]);
    return json_decode((string) curl_exec($ch), true) ?: [];
}
$r = legacy_call($API2, $raw, $csrf, 'duo_create', ['mode' => 'what_connects_us', 'play_mode' => 'async', 'pack_id' => $pack]);
$legacy = (int) ($r['session']['id'] ?? 0);
$l = legacy_call($API2, $raw, $csrf, 'duo_invite_external', ['session' => $legacy]);
parse_str((string) parse_url((string) ($l['link'] ?? ''), PHP_URL_QUERY), $q);
legacy_call($API2, $raw2, $csrf2, 'duo_accept', ['token' => (string) ($q['duo'] ?? '')]);
if ($legacy <= 0 || ($r['session']['flow'] ?? -1) !== 0) { echo "  ÉCHEC : préparation de la session historique\n"; exit(1); }

passthru('node ' . escapeshellarg(__DIR__ . '/web.js') . ' ' . escapeshellarg($on) . ' ' . escapeshellarg($off) . ' ' . escapeshellarg($raw) . ' ' . $legacy, $code);
exit($code);
