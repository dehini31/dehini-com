<?php
/**
 * Page web « Between Us » (impact/go.php) dans un vrai navigateur : prépare le compte de l'hôte et un
 * second serveur drapeau activé (port $PORT+15, server2.php), puis lance tests/impact/web.js (Playwright).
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
$db->prepare('INSERT INTO sessions (hash, uid, csrf, exp) VALUES (?, ?, ?, ?)')
    ->execute([hash('sha256', $raw), $uid, bin2hex(random_bytes(16)), time() + 86400]);
$db = null; // aucun verrou de lecture laissé ouvert pendant le parcours

require_once __DIR__ . '/server2.php';
$API2 = server2_start($DIR, $DBP, (int) $PORT + 15, 'web');
$on = substr($API2, 0, -strlen('api.php'));
$off = substr((string) $API, 0, -strlen('api.php'));

passthru('node ' . escapeshellarg(__DIR__ . '/web.js') . ' ' . escapeshellarg($on) . ' ' . escapeshellarg($off) . ' ' . escapeshellarg($raw), $code);
exit($code);
