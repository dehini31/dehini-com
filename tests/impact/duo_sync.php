<?php
/**
 * Between Us 2.4.0 — parcours synchronisé (flow 1, migration v16) : rang commun, attente, révélation,
 * « prêt » des deux, transition unique, réactions privées, présence et saisie éphémères, confidentialité
 * (tiers C, réponse privée, passer), annulation et blocage, fin de parcours, sessions historiques (flow 0)
 * et clients 2.3.0 (sans l'en-tête X-Impact-Duo: 2). Scénarios DUO-01 à DUO-14 de la recette 2.4.0.
 * Lancé par run.sh derrière son propre second serveur (Between Us activé), port PORT+16 (et PORT+17 pour
 * l'interrupteur IMPACT_DUO_SYNC_ENABLED éteint).
 *   php tests/impact/duo_sync.php <url de api.php> <chemin de la base de test> <dossier $DIR de run.sh> <port>
 */
declare(strict_types=1);

[$_, $API, $DBP, $DIR, $PORT] = $argv + [null, null, null, null, null];
if (!$API || !$DBP || !is_file($DBP) || !$DIR || !$PORT) {
    fwrite(STDERR, "usage : duo_sync.php <api> <base> <dossier> <port>\n");
    exit(2);
}
$db = new PDO('sqlite:' . $DBP, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
// Les suites partagent la même base et la même IP (127.0.0.1) : la limite « duo_token » (30 par minute et par IP)
// déjà consommée par la suite précédente ferait échouer les invitations. Ce n'est pas l'objet de cette suite.
function fresh_rate(): void { global $db; $db->exec("DELETE FROM rate WHERE k LIKE 'duo_token|%'"); }
fresh_rate();
$db->exec('PRAGMA busy_timeout = 5000');

$pass = 0;
$failed = [];
function check(bool $ok, string $what): void
{
    global $pass, $failed;
    if ($ok) $pass++;
    else {
        $failed[] = $what;
        echo "  ÉCHEC : $what\n";
    }
}

function account(string $name, string $email): array
{
    global $db;
    $db->prepare('INSERT INTO users (email, name, pass, lang, created, verified, utoken) VALUES (?, ?, ?, ?, ?, 1, ?)')
        ->execute([$email, $name, '', 'fr', time(), bin2hex(random_bytes(8))]);
    $uid = (int) $db->lastInsertId();
    $raw = bin2hex(random_bytes(24));
    $csrf = bin2hex(random_bytes(16));
    $db->prepare('INSERT INTO sessions (hash, uid, csrf, exp) VALUES (?, ?, ?, ?)')->execute([hash('sha256', $raw), $uid, $csrf, time() + 86400]);
    return ['id' => $uid, 'token' => $raw, 'csrf' => $csrf, 'name' => $name];
}

require_once __DIR__ . '/server2.php';
$API2 = server2_start($DIR, $DBP, (int) $PORT + 16, 'duo_sync');

/** Une requête préparée : $proto = 2 (client 2.4.0 / go.php) ou 0 (application 2.3.0, sans en-tête). */
function handle(?array $who, string $action, ?array $body = null, array $query = [], int $proto = 2, ?string $api = null)
{
    global $API2;
    $ch = curl_init(($api ?? $API2) . '?' . http_build_query(['action' => $action] + $query));
    $h = ['X-Requested-With: impact'];
    if ($proto) $h[] = 'X-Impact-Duo: ' . $proto;
    if ($who) { $h[] = 'X-Impact-Token: ' . $who['token']; $h[] = 'X-CSRF: ' . $who['csrf']; }
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    return $ch;
}
function decode($ch, string $raw): array
{
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code, 'raw' => $raw] + (is_array($j) ? $j : ['error' => 'not_json']);
}
function req(?array $who, string $action, ?array $body = null, array $query = [], int $proto = 2, ?string $api = null): array
{
    $ch = handle($who, $action, $body, $query, $proto, $api);
    return decode($ch, (string) curl_exec($ch));
}
/** Plusieurs requêtes envoyées en même temps (curl_multi) : les clics simultanés de A et B. */
function parallel(array $calls): array
{
    $mh = curl_multi_init();
    $hs = [];
    foreach ($calls as $c) { $h = handle(...$c); curl_multi_add_handle($mh, $h); $hs[] = $h; }
    do { $st = curl_multi_exec($mh, $running); if ($running) curl_multi_select($mh, 1.0); } while ($running && $st === CURLM_OK);
    $out = [];
    foreach ($hs as $h) { $out[] = decode($h, (string) curl_multi_getcontent($h)); curl_multi_remove_handle($mh, $h); }
    curl_multi_close($mh);
    return $out;
}
function packId(string $slug): int
{
    global $db;
    $s = $db->prepare('SELECT id FROM lib_packs WHERE slug = ?');
    $s->execute([$slug]);
    return (int) $s->fetchColumn();
}
function st(array $who, int $sid, int $proto = 2): array { return req($who, 'duo_state', null, ['session' => $sid, 'lang' => 'fr'], $proto); }
function count_rows(string $sql, array $p): int { global $db; $s = $db->prepare($sql); $s->execute($p); return (int) $s->fetchColumn(); }
/** La clé existe et vaut null (l'opérateur ?? confondrait « absente » et « null »). */
function nul(array $a, string $k): bool { return array_key_exists($k, $a) && $a[$k] === null; }
function token_of(string $link): string { return (string) (parse_url($link, PHP_URL_QUERY) ? (function ($q) { parse_str($q, $o); return $o['duo'] ?? ''; })(parse_url($link, PHP_URL_QUERY)) : ''); }

$A = account('Amina Belkacem', 'amina-sync@example.test');
$B = account('Yacine', 'yacine-sync@example.test');
$C = account('Chaima', 'chaima-sync@example.test');
$openPack = packId('do_you_remember-5');
check($openPack > 0, 'pack do_you_remember-5 (questions ouvertes) trouvé');

/* ------------------------------------------------------------------ DUO-01 : créer, quitter, reprendre */

$r = req($A, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => $openPack, 'lang' => 'fr']);
check($r['code'] === 200 && ($r['session']['flow'] ?? -1) === 1 && ($r['session']['phase'] ?? '') === 'invite' && ($r['session']['total'] ?? 0) === 5,
    'DUO-01 duo_create (client 2.4.0) : parcours synchronisé (flow 1), phase invitation, 5 stations');
$sid = (int) ($r['session']['id'] ?? 0);
$r = req($A, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => $openPack], [], 0);
check($r['code'] === 200 && ($r['session']['flow'] ?? -1) === 0, 'duo_create (application 2.3.0, sans en-tête) : session historique (flow 0)');

$r = req($A, 'duo_invite_external', ['session' => $sid]);
check($r['code'] === 200 && str_contains((string) ($r['link'] ?? ''), 'go.php?duo='), 'DUO-01 lien d\'invitation créé (7 jours)');
$token1 = token_of((string) ($r['link'] ?? ''));
check(abs((int) ($r['expires_at'] ?? 0) - (time() + 7 * 86400)) < 60, 'DUO-01 lien valable 7 jours');
// « Quitter puis reprendre » : la session reste listée, au même état, avec un statut non ambigu.
$r = req($A, 'duo_my');
$mine = array_values(array_filter($r['items'] ?? [], fn($i) => $i['id'] === $sid));
check(($mine[0]['status'] ?? '') === 'invited' && ($mine[0]['phase'] ?? '') === 'invite' && nul($mine[0] ?? [], 'partner_name'),
    'DUO-01 reprise : « mes parcours » montre l\'invitation en attente (lien créé, personne n\'a rejoint)');
$r = st($A, $sid);
check(($r['journey']['phase'] ?? '') === 'invite' && nul($r, 'current') && ($r['history'] ?? null) === [], 'DUO-01 duo_state : phase invitation, aucune question avant l\'arrivée du partenaire');
$r = req(null, 'duo_invite_peek', null, ['token' => $token1]);
check($r['code'] === 200 && ($r['host_name'] ?? '') === 'Amina Belkacem' && ($r['flow'] ?? 0) === 1, 'DUO-01 aperçu du lien : prénom de l\'hôte et parcours synchronisé, sans contenu');
// Lien révoqué puis lien expiré : erreurs explicites, et l'hôte peut réinviter.
$inv = (int) $db->query("SELECT id FROM duo_invites WHERE session_id = $sid AND status = 'pending'")->fetchColumn();
$r = req($A, 'duo_invite_revoke', ['invite_id' => $inv]);
$r = req(null, 'duo_invite_peek', null, ['token' => $token1]);
check($r['code'] === 410 && ($r['error'] ?? '') === 'invite_closed', 'DUO-01 lien révoqué : invite_closed');
$r = req($A, 'duo_invite_external', ['session' => $sid]);
$token2 = token_of((string) ($r['link'] ?? ''));
$db->prepare('UPDATE duo_invites SET expires_at = ? WHERE token_hash = ?')->execute([time() - 10, hash('sha256', $token2)]);
$r = req(null, 'duo_invite_peek', null, ['token' => $token2]);
check($r['code'] === 404 && ($r['error'] ?? '') === 'not_found', 'DUO-01 lien expiré : refusé (not_found)');
$r = req($A, 'duo_invite_external', ['session' => $sid]);
check($r['code'] === 200, 'DUO-01 après expiration, l\'hôte peut créer un nouveau lien');
$token = token_of((string) ($r['link'] ?? ''));

/* --------------------------------------------- client 2.3.0 : ne rejoint jamais un parcours synchronisé */

$r = req($B, 'duo_accept', ['token' => $token], [], 0);
check($r['code'] === 426 && ($r['error'] ?? '') === 'update_required', 'DUO-14 application 2.3.0 : rejoindre un parcours synchronisé → 426 update_required');
check(count_rows("SELECT COUNT(*) FROM duo_invites WHERE token_hash = ? AND status = 'pending'", [hash('sha256', $token)]) === 1, 'DUO-14 l\'invitation n\'est pas consommée par le refus');

/* ------------------------------------------------------- DUO-02 : B accepte (navigateur ou application) */

$r = req($B, 'duo_accept', ['token' => $token]);
check($r['code'] === 200 && ($r['session']['status'] ?? '') === 'in_progress' && ($r['session']['ord'] ?? 0) === 1, 'DUO-02 B accepte : session en cours, rang commun 1');
$a = st($A, $sid); $b = st($B, $sid);
check(($a['journey']['ord'] ?? 0) === 1 && ($b['journey']['ord'] ?? 0) === 1 && ($a['current']['ord'] ?? 0) === 1 && ($b['current']['ord'] ?? 0) === 1, 'DUO-02 A et B voient le même rang (1)');
check(($a['journey']['partner']['name'] ?? '') === 'Yacine' && ($b['journey']['partner']['name'] ?? '') === 'Amina Belkacem' && ($a['journey']['partner']['joined'] ?? false) === true,
    'DUO-02 chacun voit le prénom de l\'autre');
check(($a['journey']['phase'] ?? '') === 'answer' && ($b['journey']['phase'] ?? '') === 'answer', 'DUO-02 phase « réponse » pour les deux');
check(($a['journey']['partner']['presence'] ?? '') === 'unknown', 'DUO-04 présence inconnue tant qu\'aucun signal n\'a été reçu (jamais « hors ligne » par défaut)');
check(count_rows("SELECT COUNT(*) FROM notifications WHERE uid = ? AND kind = 'duo.invitation_accepted'", [$A['id']]) === 1, 'DUO-02 A est notifié de l\'acceptation (une fois)');
$r = st($C, $sid);
check($r['code'] === 403 && !str_contains($r['raw'], 'Yacine'), 'DUO-02/11 C (tiers) : duo_state refusé, aucune donnée');

/* ----------------------------------------------------- DUO-03 : A confirme N, B pas encore */

$secretA1 = "Notre premier voyage à Oran, la pluie et le thé.\n\nEt ce fou rire au retour.";
$r = req($A, 'duo_answer', ['session' => $sid, 'ord' => 1, 'text' => $secretA1, 'share' => 'shared', 'lang' => 'fr']);
check($r['code'] === 200 && ($r['journey']['phase'] ?? '') === 'waiting' && ($r['journey']['me']['locked'] ?? false) === true, 'DUO-03 A confirme le rang 1 : « ta réponse est enregistrée », phase attente');
$r = req($A, 'duo_answer', ['session' => $sid, 'ord' => 2, 'text' => 'trop tôt', 'share' => 'shared']);
check($r['code'] === 409 && ($r['error'] ?? '') === 'not_current', 'DUO-03 A ne peut pas répondre au rang 2 (API directe) : not_current');
$r = req($A, 'duo_skip', ['session' => $sid, 'ord' => 2]);
check($r['code'] === 409 && ($r['error'] ?? '') === 'not_current', 'DUO-03 ni passer le rang 2 : not_current');
$r = req($A, 'duo_ready', ['session' => $sid, 'ord' => 1]);
check($r['code'] === 409 && ($r['error'] ?? '') === 'not_revealed', 'DUO-03 « prêt » refusé avant les deux verrous');
$b = st($B, $sid);
check(($b['journey']['phase'] ?? '') === 'answer' && ($b['journey']['partner']['locked'] ?? false) === true && !str_contains($b['raw'], 'Oran'),
    'DUO-03 B : A a confirmé, sa réponse n\'est pas divulguée');
check(($b['current']['partner'] ?? null) === [] && ($b['current']['revealed'] ?? true) === false && nul($b['current'] ?? [], 'partner_share'), 'DUO-03 B : aucun contenu partenaire avant révélation');
$r = st($B, $sid, 0);
check($r['code'] === 426 && ($r['error'] ?? '') === 'update_required', 'DUO-14 application 2.3.0 : duo_state d\'un parcours synchronisé → 426');
$r = req($B, 'duo_answer', ['session' => $sid, 'ord' => 1, 'text' => 'x', 'share' => 'shared'], [], 0);
check($r['code'] === 426, 'DUO-14 application 2.3.0 : duo_answer refusé (aucun contournement du rang)');
$r = req($A, 'duo_answer', ['session' => $sid, 'ord' => 2, 'text' => 'x', 'share' => 'shared'], [], 0);
check($r['code'] === 426, 'DUO-14 application 2.3.0 : réponse hors rang refusée avant toute écriture');

/* ---------------------------------------------- DUO-04 : B tape puis s'arrête (présence et saisie) */

// Longueur sonde volontairement improbable : « 42 » seul peut apparaître par hasard dans un horodatage ou un id.
$r = req($B, 'duo_ping', ['session' => $sid, 'ord' => 1, 'typing' => true, 'text' => 'brouillon secret de B', 'length' => 987654321]);
check($r['code'] === 200 && isset($r['now']), 'DUO-04 duo_ping (saisie) accepté');
$a = st($A, $sid);
check(($a['journey']['partner']['typing'] ?? false) === true && ($a['journey']['partner']['presence'] ?? '') === 'online', 'DUO-04 A voit « écrit sa réponse » et « en ligne »');
check(!str_contains($a['raw'], 'brouillon') && !str_contains($a['raw'], '987654321') && !preg_match('/"(length|draft|text_len)"/', $a['raw']), 'DUO-04 aucun brouillon ni longueur dans l\'état de A');
$row = $db->query("SELECT * FROM duo_participants WHERE session_id = $sid AND uid = {$B['id']}")->fetch();
check(!str_contains(json_encode($row), 'brouillon') && (int) $row['typing_ord'] === 1 && (int) $row['typing_until'] > time(), 'DUO-04 la base ne garde que rang + échéance (jamais le texte)');
$db->prepare('UPDATE duo_participants SET typing_until = ? WHERE session_id = ? AND uid = ?')->execute([time() - 1, $sid, $B['id']]);
$a = st($A, $sid);
check(($a['journey']['partner']['typing'] ?? true) === false, 'DUO-04 la saisie expire après inactivité (' . 12 . ' s)');
$r = req($B, 'duo_ping', ['session' => $sid, 'ord' => 2, 'typing' => true]);
check(($st = st($A, $sid))['journey']['partner']['typing'] === false, 'DUO-04 saisie déclarée pour un autre rang : ignorée');
$r = req($B, 'duo_ping', ['session' => $sid, 'ord' => 1, 'leave' => true]);
check(st($A, $sid)['journey']['partner']['presence'] === 'offline', 'DUO-04 écran quitté (leave) : « hors ligne » selon la règle documentée');
$db->prepare('UPDATE duo_participants SET last_seen = ? WHERE session_id = ? AND uid = ?')->execute([time() - 46, $sid, $B['id']]);
check(st($A, $sid)['journey']['partner']['presence'] === 'offline', 'DUO-04 plus de signal depuis plus de 45 s : « hors ligne »');
$r = req($C, 'duo_ping', ['session' => $sid, 'ord' => 1, 'typing' => true]);
check($r['code'] === 403, 'DUO-11 C ne peut pas émettre de présence sur la session');
$r = req($A, 'duo_ping', ['session' => $sid, 'ord' => 1, 'typing' => true]);
check(st($B, $sid)['journey']['partner']['typing'] === false, 'DUO-04 A a déjà confirmé : son signal de saisie est ignoré');

/* ---------------------------------------------------------- B répond : révélation du rang 1 */

$secretB1 = 'La plage de Tichy, et le coucher de soleil.';
$r = req($B, 'duo_answer', ['session' => $sid, 'ord' => 1, 'text' => $secretB1, 'share' => 'shared', 'lang' => 'fr']);
check($r['code'] === 200 && ($r['journey']['phase'] ?? '') === 'reveal', 'B confirme le rang 1 : révélation');
check(($r['current']['partner'][0]['text'] ?? '') === $secretA1, 'Révélation : B lit la réponse de A en entier (paragraphes conservés)');
$a = st($A, $sid);
check(($a['journey']['phase'] ?? '') === 'reveal' && ($a['current']['partner'][0]['text'] ?? '') === $secretB1 && ($a['current']['mine'][0]['text'] ?? '') === $secretA1, 'Révélation : A lit sa réponse puis celle de B');
check(count_rows("SELECT COUNT(*) FROM notifications WHERE uid = ? AND kind = 'duo.reveal_ready'", [$A['id']]) === 1
    && count_rows("SELECT COUNT(*) FROM notifications WHERE uid = ? AND kind = 'duo.reveal_ready'", [$B['id']]) === 0, 'A (qui attendait) reçoit une notification générique, B non');
$n = $db->query("SELECT ref FROM notifications WHERE uid = {$A['id']} AND kind = 'duo.reveal_ready'")->fetchColumn();
check(!str_contains((string) $n, 'Tichy'), 'La notification ne contient aucune réponse');

/* --------------------------------------------- DUO-06 : A prêt, B pas prêt ; puis B prêt */

$r = req($A, 'duo_ready', ['session' => $sid, 'ord' => 1]);
check($r['code'] === 200 && ($r['journey']['me']['ready'] ?? false) === true && ($r['journey']['partner']['ready'] ?? true) === false && ($r['journey']['ord'] ?? 0) === 1,
    'DUO-06 A prêt, B pas encore : A reste au rang 1');
$r = req($A, 'duo_ready', ['session' => $sid, 'ord' => 1]);
check($r['code'] === 200 && ($r['journey']['ord'] ?? 0) === 1 && count_rows('SELECT COUNT(*) FROM duo_ready WHERE session_id = ?', [$sid]) === 1, 'DUO-06 « prêt » rejoué : idempotent');
$b = st($B, $sid);
check(($b['journey']['partner']['ready'] ?? false) === true && ($b['journey']['me']['ready'] ?? true) === false, 'DUO-06 B voit que A est prêt');
$a = st($A, $sid);
check(($a['journey']['me']['ready'] ?? false) === true, 'DUO-06 reprise : l\'état « prêt » de A est restauré');
$r = req($B, 'duo_react', ['session' => $sid, 'ord' => 1, 'emoji' => '🤗']);
check($r['code'] === 200 && ($r['reactions']['mine'] ?? '') === '🤗', 'DUO-09 B réagit (facultatif) avant de continuer');
$r = req($B, 'duo_ready', ['session' => $sid, 'ord' => 1]);
check($r['code'] === 200 && ($r['journey']['ord'] ?? 0) === 2 && ($r['journey']['phase'] ?? '') === 'answer', 'DUO-06 B prêt : les deux passent au rang 2');
check(count_rows("SELECT COUNT(*) FROM notifications WHERE uid = ? AND kind = 'duo.next_question'", [$A['id']]) === 1, 'DUO-06 A (prêt le premier) est notifié une fois');
$r = req($A, 'duo_ready', ['session' => $sid, 'ord' => 1]);
check($r['code'] === 200 && ($r['journey']['ord'] ?? 0) === 2 && (int) $db->query("SELECT cur_ord FROM duo_sessions WHERE id = $sid")->fetchColumn() === 2, 'DUO-06 ancien « prêt » rejoué après la transition : aucun double avancement');
$r = req($A, 'duo_ready', ['session' => $sid, 'ord' => 3]);
check($r['code'] === 409 && ($r['error'] ?? '') === 'not_current', 'DUO-06 « prêt » pour un rang futur : not_current');
$a = st($A, $sid);
check(($a['history'][0]['ord'] ?? 0) === 1 && ($a['history'][0]['reactions']['partner'] ?? '') === '🤗' && ($a['current']['ord'] ?? 0) === 2, 'DUO-09 A voit la réaction de B dans l\'historique (station 1)');

/* ------------------------------------------------ DUO-05 : les deux confirment en même temps */

$rs = parallel([
    [$A, 'duo_answer', ['session' => $sid, 'ord' => 2, 'text' => 'Réponse A2', 'share' => 'shared']],
    [$B, 'duo_answer', ['session' => $sid, 'ord' => 2, 'text' => 'Réponse B2', 'share' => 'shared']],
]);
check($rs[0]['code'] === 200 && $rs[1]['code'] === 200, 'DUO-05 confirmations simultanées : les deux acceptées');
check(count_rows('SELECT COUNT(*) FROM duo_answers WHERE session_id = ? AND ord = 2', [$sid]) === 2, 'DUO-05 une seule ligne par personne');
check(count_rows("SELECT COUNT(*) FROM notifications WHERE kind = 'duo.reveal_ready' AND dedupe_key = ?", ["session:$sid:reveal:2"]) === 1, 'DUO-05 révélation notifiée exactement une fois');
$rs = parallel([
    [$A, 'duo_answer', ['session' => $sid, 'ord' => 2, 'text' => 'Réessai A2', 'share' => 'shared']],
    [$A, 'duo_answer', ['session' => $sid, 'ord' => 2, 'text' => 'Réessai A2', 'share' => 'shared']],
]);
check($rs[0]['code'] === 409 && $rs[1]['code'] === 409 && count_rows('SELECT COUNT(*) FROM duo_answers WHERE session_id = ? AND ord = 2', [$sid]) === 2, 'DUO-10 réessai réseau après enregistrement : « déjà enregistré » (locked), pas de doublon');
check($db->query("SELECT text FROM duo_answers WHERE session_id = $sid AND ord = 2 AND uid = {$A['id']}")->fetchColumn() === 'Réponse A2', 'DUO-10 la réponse confirmée reste verrouillée (non modifiée)');
$rs = parallel([
    [$A, 'duo_ready', ['session' => $sid, 'ord' => 2]],
    [$B, 'duo_ready', ['session' => $sid, 'ord' => 2]],
]);
check($rs[0]['code'] === 200 && $rs[1]['code'] === 200 && (int) $db->query("SELECT cur_ord FROM duo_sessions WHERE id = $sid")->fetchColumn() === 3, 'DUO-05 « prêts » simultanés : rang 3, une seule transition');
check(count_rows("SELECT COUNT(*) FROM notifications WHERE kind = 'duo.next_question' AND dedupe_key = ?", ["session:$sid:next:3"]) === 1, 'DUO-05 transition notifiée une seule fois');

/* --------------------------------------------------- DUO-07 : réponse privée, passer, mixte */

$secretPriv = 'SECRET-PRIVE-A3';
$r = req($A, 'duo_answer', ['session' => $sid, 'ord' => 3, 'text' => $secretPriv, 'share' => 'private']);
$r = req($B, 'duo_skip', ['session' => $sid, 'ord' => 3]);
check($r['code'] === 200 && ($r['journey']['phase'] ?? '') === 'reveal', 'DUO-07 privé + passer : les deux comptent comme confirmations, révélation');
check(($r['current']['partner_share'] ?? '') === 'private' && ($r['current']['partner'] ?? null) === [] && !str_contains($r['raw'], $secretPriv), 'DUO-07 B voit seulement « réponse gardée privée », jamais son contenu');
$a = st($A, $sid);
check(($a['current']['partner_share'] ?? '') === 'skip' && ($a['current']['mine'][0]['text'] ?? '') === $secretPriv, 'DUO-07 A voit « passée » pour B et sa propre réponse privée');
$r = req($B, 'duo_react', ['session' => $sid, 'ord' => 4, 'emoji' => '😊']);
check($r['code'] === 409 && ($r['error'] ?? '') === 'not_revealed', 'DUO-09 réaction sur une station non révélée : refusée');
$r = req($B, 'duo_react', ['session' => $sid, 'ord' => 3, 'emoji' => '💋']);
check($r['code'] === 400, 'DUO-09 emoji hors liste : refusé');
$r = req($C, 'duo_react', ['session' => $sid, 'ord' => 3, 'emoji' => '😊']);
check($r['code'] === 403, 'DUO-11 C ne peut pas réagir');
req($A, 'duo_react', ['session' => $sid, 'ord' => 3, 'emoji' => '😊']);
req($A, 'duo_react', ['session' => $sid, 'ord' => 3, 'emoji' => '😊']);
check(count_rows('SELECT COUNT(*) FROM duo_reactions WHERE session_id = ? AND ord = 3', [$sid]) === 1, 'DUO-09 réaction rejouée : dédupliquée');
req($A, 'duo_react', ['session' => $sid, 'ord' => 3, 'emoji' => '']);
check(count_rows('SELECT COUNT(*) FROM duo_reactions WHERE session_id = ? AND ord = 3', [$sid]) === 0, 'DUO-09 réaction retirée');
req($A, 'duo_ready', ['session' => $sid, 'ord' => 3]);
$r = req($B, 'duo_ready', ['session' => $sid, 'ord' => 3]);
check(($r['journey']['ord'] ?? 0) === 4, 'DUO-09 on continue sans réagir');

/* ----------------------------------------------- DUO-08 : texte long AR/FR, paragraphes, limite */

$long = str_repeat("تجربة طويلة جداً بالعربية مع فقرات.\n\n", 40) . str_repeat('Un texte français long. ', 80);
$r = req($A, 'duo_answer', ['session' => $sid, 'ord' => 4, 'text' => $long, 'share' => 'shared']);
$r = req($B, 'duo_answer', ['session' => $sid, 'ord' => 4, 'text' => 'Courte.', 'share' => 'shared']);
$got = (string) ($r['current']['partner'][0]['text'] ?? '');
check(mb_strlen($got) === 2000 && str_contains($got, "\n\n"), 'DUO-08 texte long : enregistré jusqu\'à la limite (2000), paragraphes conservés, lu en entier par B');
req($A, 'duo_ready', ['session' => $sid, 'ord' => 4]);
req($B, 'duo_ready', ['session' => $sid, 'ord' => 4]);
$b = st($B, $sid);
check(array_column($b['history'] ?? [], 'ord') === [4, 3, 2, 1], 'DUO-08 historique : dernière station révélée d\'abord (4, 3, 2, 1)');
check(($b['history'][1]['partner_share'] ?? '') === 'private' && !str_contains($b['raw'], $secretPriv), 'DUO-07 historique : la réponse privée reste privée');

/* ----------------------------------------------------------------- DUO-13 : dernière station, fin */

req($A, 'duo_answer', ['session' => $sid, 'ord' => 5, 'text' => 'Merci pour tout.', 'share' => 'shared']);
req($B, 'duo_answer', ['session' => $sid, 'ord' => 5, 'text' => 'Merci à toi.', 'share' => 'shared']);
$r = req($A, 'duo_ready', ['session' => $sid, 'ord' => 5]);
check(($r['session']['status'] ?? '') === 'in_progress' && ($r['journey']['phase'] ?? '') === 'reveal', 'DUO-13 dernière station : révélée, pas de fin tant que B n\'est pas prêt');
$r = req($B, 'duo_ready', ['session' => $sid, 'ord' => 5]);
check(($r['session']['status'] ?? '') === 'completed' && ($r['journey']['phase'] ?? '') === 'done' && ($r['journey']['done'] ?? 0) === 5, 'DUO-13 fin après les deux « prêts »');
check(array_column($r['history'] ?? [], 'ord') === [5, 4, 3, 2, 1] && nul($r, 'current'), 'DUO-13 récapitulatif : les 5 stations, de la plus récente à la plus ancienne');
check(!preg_match('/score|compat|percent/i', implode(',', array_keys($r['journey'] ?? []))), 'DUO-13 aucun score ni note de compatibilité');
check(count_rows("SELECT COUNT(*) FROM notifications WHERE kind = 'duo.session_completed' AND dedupe_key = ?", ["session:$sid:completed"]) === 2, 'DUO-13 fin notifiée une fois à chacun');
$r = req($A, 'duo_ready', ['session' => $sid, 'ord' => 5]);
check($r['code'] === 200 && ($r['session']['status'] ?? '') === 'completed', 'DUO-13 « prêt » rejoué après la fin : idempotent');
$r = req($A, 'duo_react', ['session' => $sid, 'ord' => 5, 'emoji' => '❤️']);
check($r['code'] === 200, 'DUO-09 réaction possible sur une station d\'un parcours terminé (privée)');
$r = req($A, 'duo_my');
$mine = array_values(array_filter($r['items'] ?? [], fn($i) => $i['id'] === $sid));
check(($mine[0]['phase'] ?? '') === 'done' && ($mine[0]['shared_progress'] ?? 0) === 5 && !str_contains($r['raw'], 'Merci'), 'Liste « mes parcours » : terminé, 5/5, aucune réponse dans l\'aperçu');

/* --------------------------------------------------------- DUO-11 : tiers C, lien déjà utilisé */

$r = req(null, 'duo_invite_peek', null, ['token' => $token]);
check($r['code'] === 410 && ($r['error'] ?? '') === 'invite_used', 'DUO-11 lien déjà utilisé : invite_used');
$r = req($C, 'duo_accept', ['token' => $token]);
check($r['code'] === 410, 'DUO-11 C ne peut pas rejoindre avec un lien utilisé');
foreach (['duo_answer' => ['session' => $sid, 'ord' => 5, 'text' => 'x'], 'duo_ready' => ['session' => $sid, 'ord' => 5], 'duo_skip' => ['session' => $sid, 'ord' => 5], 'duo_cancel' => ['session' => $sid]] as $act => $body) {
    $r = req($C, $act, $body);
    check($r['code'] === 403, "DUO-11 C : $act refusé (403)");
}
$r = req($C, 'duo_my');
check(($r['items'] ?? null) === [], 'DUO-11 C : la session n\'apparaît dans aucune de ses listes');
$r = req($C, 'notify_list', null, ['lang' => 'fr']);
check($r['code'] === 200 && ($r['items'] ?? null) === [], 'DUO-11 C : centre de notifications vide (rien de cette session)');
check(count_rows('SELECT COUNT(*) FROM notifications WHERE uid = ?', [$C['id']]) === 0, 'DUO-11 C : aucune notification reçue');

/* ------------------------------------------- DUO-12 : annulation et blocage pendant la session */

function new_pair(array $host, array $guest, string $mode = 'what_connects_us', string $pack = 'what_connects_us-5'): int
{
    fresh_rate();
    $r = req($host, 'duo_create', ['mode' => $mode, 'play_mode' => 'async', 'pack_id' => packId($pack)]);
    $id = (int) $r['session']['id'];
    $l = req($host, 'duo_invite_external', ['session' => $id]);
    req($guest, 'duo_accept', ['token' => token_of((string) $l['link'])]);
    return $id;
}
$s2 = new_pair($A, $B);
$q = st($A, $s2)['current'];
req($A, 'duo_answer', ['session' => $s2, 'ord' => 1, 'option_key' => $q['options'][0]['id'], 'share' => 'shared']);
$r = req($A, 'duo_cancel', ['session' => $s2]);
check($r['code'] === 200, 'DUO-12 A annule pendant la session');
$b = st($B, $s2);
check(($b['journey']['phase'] ?? '') === 'closed' && nul($b, 'current') && ($b['history'] ?? null) === [], 'DUO-12 B : état « fermé », plus aucun contenu');
$r = req($B, 'duo_answer', ['session' => $s2, 'ord' => 1, 'option_key' => $q['options'][1]['id'], 'share' => 'shared']);
check($r['code'] === 400, 'DUO-12 répondre après annulation : refusé');
$r = req($B, 'duo_ready', ['session' => $s2, 'ord' => 1]);
check($r['code'] === 400, 'DUO-12 « prêt » après annulation : refusé');
check(count_rows("SELECT COUNT(*) FROM notifications WHERE uid = ? AND kind = 'duo.session_canceled'", [$B['id']]) === 1, 'DUO-12 B est notifié de l\'annulation');

$s3 = new_pair($A, $B);
$q = st($A, $s3)['current'];
req($A, 'duo_answer', ['session' => $s3, 'ord' => 1, 'option_key' => $q['options'][0]['id'], 'share' => 'shared']);
req($B, 'duo_answer', ['session' => $s3, 'ord' => 1, 'option_key' => $q['options'][0]['id'], 'share' => 'shared']);
$db->prepare('INSERT INTO blocks (uid, target, created) VALUES (?, ?, ?)')->execute([$B['id'], $A['id'], time()]);
$a = st($A, $s3);
check(($a['journey']['phase'] ?? '') === 'closed' && nul($a['journey']['partner'] ?? [], 'name') && ($a['journey']['partner']['joined'] ?? true) === false && ($a['history'] ?? null) === [],
    'DUO-12 blocage : session fermée, plus de nom ni de contenu du partenaire');
$r = req($A, 'duo_react', ['session' => $s3, 'ord' => 1, 'emoji' => '😊']);
check($r['code'] === 400 || $r['code'] === 409, 'DUO-12 blocage : réaction refusée');
$db->prepare('DELETE FROM blocks WHERE uid = ? AND target = ?')->execute([$B['id'], $A['id']]);

/* ------------------------------ mode « À quel point me connais-tu ? » : A répond, B devine, même barrière */

$s4 = new_pair($A, $B, 'how_well_do_you_know_me', 'how_well_do_you_know_me-5');
$q = st($A, $s4)['current'];
req($A, 'duo_answer', ['session' => $s4, 'ord' => 1, 'option_key' => $q['options'][0]['id'], 'share' => 'shared']);
$r = req($B, 'duo_answer', ['session' => $s4, 'ord' => 1, 'option_key' => $q['options'][1]['id'], 'share' => 'shared']);
check(($r['current']['mine'][0]['kind'] ?? '') === 'guess' && ($r['current']['partner'][0]['kind'] ?? '') === 'answer' && ($r['journey']['phase'] ?? '') === 'reveal',
    'Mode Duo « me connais-tu » : A répond, B devine, révélation commune');
$r = req($B, 'duo_answer', ['session' => $s4, 'ord' => 2, 'option_key' => $q['options'][0]['id'], 'share' => 'shared']);
check($r['code'] === 409 && ($r['error'] ?? '') === 'not_current', 'Mode Duo : même barrière de rang');

/* ---------------------------------------------- DUO-14 : session historique A = 5, B = 2 (flow 0) */

$D = account('Djamel', 'djamel-sync@example.test');
$E = account('Lina', 'lina-sync@example.test');
$r = req($D, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => $openPack], [], 0);
$legacy = (int) $r['session']['id'];
$l = req($D, 'duo_invite_external', ['session' => $legacy], [], 0);
$r = req($E, 'duo_accept', ['token' => token_of((string) $l['link'])], [], 0);
check(($r['session']['flow'] ?? -1) === 0 && ($r['session']['status'] ?? '') === 'in_progress', 'DUO-14 session historique créée et rejointe par l\'application 2.3.0');
for ($o = 1; $o <= 5; $o++) req($D, 'duo_answer', ['session' => $legacy, 'ord' => $o, 'text' => "D$o", 'share' => 'shared'], [], 0);
for ($o = 1; $o <= 2; $o++) req($E, 'duo_answer', ['session' => $legacy, 'ord' => $o, 'text' => "E$o", 'share' => 'shared'], [], 0);
$r = st($E, $legacy);   // le nouveau client relit la session historique
check($r['code'] === 200 && !isset($r['journey']) && ($r['questions'][0]['ord'] ?? 0) === 3 && ($r['session']['flow'] ?? -1) === 0,
    'DUO-14 nouveau client : la session historique garde son format (prochaine question de E = 3)');
check(($r['session']['shared_progress'] ?? -1) === 2 && ($r['session']['phase'] ?? '') === 'answer', 'DUO-14 progression commune 2/5, E doit répondre');
$r = st($D, $legacy);
check(($r['session']['phase'] ?? '') === 'waiting' && count($r['questions'] ?? []) === 5, 'DUO-14 D (5/5) attend E, ses 5 réponses sont intactes');
$r = req($E, 'duo_answer', ['session' => $legacy, 'ord' => 4, 'text' => 'E4', 'share' => 'shared']);
check($r['code'] === 200, 'DUO-14 historique : aucune barrière de rang imposée a posteriori (comportement 2.3.0 conservé)');
foreach ([3, 5] as $o) req($E, 'duo_answer', ['session' => $legacy, 'ord' => $o, 'text' => "E$o", 'share' => 'shared']);
$r = st($E, $legacy, 0);
check(($r['session']['status'] ?? '') === 'completed', 'DUO-14 historique : terminée quand les deux ont tout verrouillé, comme en 2.3.0');
check(count_rows('SELECT COUNT(*) FROM duo_answers WHERE session_id = ?', [$legacy]) === 10, 'DUO-14 aucune réponse perdue');
$r = req($D, 'duo_ready', ['session' => $legacy, 'ord' => 1]);
check($r['code'] === 409 && ($r['error'] ?? '') === 'not_sync', 'DUO-14 actions du parcours synchronisé refusées sur une session historique');

/* ------------------------------- verrou SQLite : une réponse pendant l'écriture d'une autre requête (recette) */
// Régression trouvée par web.js : duo_answer et duo_skip gardaient une lecture ouverte avant BEGIN IMMEDIATE.
// SQLite ne fait alors pas attendre la demande de verrou d'écriture (busy_timeout ignoré) : si une autre requête
// écrivait au même moment (présence, réponse du partenaire), la réponse échouait aussitôt (500 « database is
// locked »). Reproduction : une seconde connexion tient le verrou d'écriture, la réponse part, puis cette
// connexion valide 0,8 s plus tard. Attendu : la réponse attend puis passe.
const DUO_TEST_HEART = '❤️';
function answer_while_locked(array $who, array $body, string $action = 'duo_answer'): array
{
    global $DBP;
    $x = new PDO('sqlite:' . $DBP, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $x->exec('PRAGMA busy_timeout = 5000');
    $x->exec('BEGIN IMMEDIATE');   // verrou d'écriture tenu, comme une autre requête en train d'écrire
    $mh = curl_multi_init();
    $h = handle($who, $action, $body);
    curl_multi_add_handle($mh, $h);
    $end = microtime(true) + 0.8;
    do { curl_multi_exec($mh, $running); if ($running) curl_multi_select($mh, 0.05); } while ($running && microtime(true) < $end);
    $x->exec('COMMIT');
    do { $st = curl_multi_exec($mh, $running); if ($running) curl_multi_select($mh, 1.0); } while ($running && $st === CURLM_OK);
    $r = decode($h, (string) curl_multi_getcontent($h));
    curl_multi_remove_handle($mh, $h);
    curl_multi_close($mh);
    return $r;
}
$s5 = new_pair($A, $B);
$q = st($A, $s5)['current'];
$r = answer_while_locked($A, ['session' => $s5, 'ord' => 1, 'option_key' => $q['options'][0]['id'], 'share' => 'shared']);
check($r['code'] === 200 && ($r['journey']['me']['locked'] ?? false) === true, 'Verrou : une réponse envoyée pendant l\'écriture d\'une autre requête attend puis passe (' . $r['code'] . ')');
$r = answer_while_locked($B, ['session' => $s5, 'ord' => 1], 'duo_skip');
check($r['code'] === 200 && ($r['journey']['phase'] ?? '') === 'reveal', 'Verrou : « passer » pendant une écriture concurrente attend puis passe (' . $r['code'] . ')');
$r = answer_while_locked($A, ['session' => $s5, 'ord' => 1], 'duo_ready');
check($r['code'] === 200 && ($r['journey']['me']['ready'] ?? false) === true, 'Verrou : « prêt » pendant une écriture concurrente attend puis passe (' . $r['code'] . ')');
$r = answer_while_locked($A, ['session' => $s5, 'ord' => 1, 'emoji' => DUO_TEST_HEART], 'duo_react');
check($r['code'] === 200 && ($r['reactions']['mine'] ?? '') === DUO_TEST_HEART, 'Verrou : une réaction pendant une écriture concurrente attend puis passe (' . $r['code'] . ')');
$r = answer_while_locked($B, ['session' => $s5, 'ord' => 1, 'typing' => false], 'duo_ping');
check($r['code'] === 200, 'Verrou : la présence (ping, limite par IP incluse) pendant une écriture concurrente attend puis passe (' . $r['code'] . ')');

/* -------------------------------------- suspension du nouveau parcours (IMPACT_DUO_SYNC_ENABLED = false) */

$API3 = server2_start($DIR, $DBP, (int) $PORT + 17, 'duo_sync_off', false, "define('IMPACT_DUO_SYNC_ENABLED', false);\n");
$r = req($A, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => $openPack], [], 2, $API3);
check($r['code'] === 200 && ($r['session']['flow'] ?? -1) === 0, 'Suspension : nouvelles sessions historiques même pour un client 2.4.0');
$r = req($A, 'duo_state', null, ['session' => $s4], 2, $API3);
check($r['code'] === 200 && ($r['journey']['flow'] ?? 0) === 1, 'Suspension : une session synchronisée déjà commencée continue (rien d\'effacé)');

fresh_rate(); // les suites suivantes repartent d'un compteur vide
echo "\nBetween Us 2.4.0 — parcours synchronisé\n";
echo "\n$pass vérifications réussies, " . count($failed) . " en échec\n";
exit($failed ? 1 : 0);
