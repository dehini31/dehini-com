<?php
/**
 * Moteur « Between Us » (docs/impact-2.2.0-spec.md § 2-3) : sessions à deux, invitations internes et
 * externes, invité navigateur, confidentialité de la révélation. Lancé par run.sh, derrière un second
 * serveur avec IMPACT_BETWEEN_US_ENABLED activé (même base ; serveur propre à la suite, server2.php).
 *   php tests/impact/duo.php <url de api.php> <chemin de la base de test> <dossier $DIR de run.sh> <port>
 */
declare(strict_types=1);

[$_, $API, $DBP, $DIR, $PORT] = $argv + [null, null, null, null, null];
if (!$API || !$DBP || !is_file($DBP) || !$DIR || !$PORT) {
    fwrite(STDERR, "usage : duo.php <api> <base> <dossier> <port>\n");
    exit(2);
}
$db = new PDO('sqlite:' . $DBP, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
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

/** Compte de test + session d'application (jeton et CSRF connus), comme tests/impact/play.php. */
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

/* --------------------------------------------------------- disponibilité par défaut (serveur principal) */

function req1(?array $who, string $action, ?array $body = null, array $query = []): array
{
    global $API;
    $ch = curl_init($API . '?' . http_build_query(['action' => $action] + $query));
    $h = ['X-Requested-With: impact'];
    if ($who) { $h[] = 'X-Impact-Token: ' . $who['token']; $h[] = 'X-CSRF: ' . $who['csrf']; }
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code] + (is_array($j) ? $j : ['error' => 'not_json']);
}

$seed = account('Seed', 'seed-duo@example.test');
$r = req1($seed, 'duo_create', ['mode' => 'how_well_do_you_know_me', 'play_mode' => 'direct']);
check($r['code'] === 404 && ($r['error'] ?? '') === 'disabled', 'duo_create : désactivé par défaut (IMPACT_BETWEEN_US_ENABLED)');

/* ------------------------------------------------------------- second serveur, drapeau activé (propre
 * à cette suite, voir server2.php). */

// Second serveur propre à cette suite (port, dossier et journal à elle, arrêté même en cas d'échec) :
// tests/impact/server2.php.
require_once __DIR__ . '/server2.php';
$API2 = server2_start($DIR, $DBP, (int) $PORT + 11, 'duo');

$JAR = tempnam(sys_get_temp_dir(), 'duo-guest-');
function req(?array $who, string $action, ?array $body = null, array $query = [], bool $cookieJar = false, ?string $cookieCsrf = null): array
{
    global $API2, $JAR;
    $ch = curl_init($API2 . '?' . http_build_query(['action' => $action] + $query));
    $h = ['X-Requested-With: impact'];
    if ($who) { $h[] = 'X-Impact-Token: ' . $who['token']; $h[] = 'X-CSRF: ' . $who['csrf']; }
    if ($cookieCsrf !== null) { $h[] = 'X-CSRF: ' . $cookieCsrf; }
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20];
    if ($cookieJar) { $opts[CURLOPT_COOKIEJAR] = $JAR; $opts[CURLOPT_COOKIEFILE] = $JAR; }
    curl_setopt_array($ch, $opts);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code] + (is_array($j) ? $j : ['error' => 'not_json', 'raw' => $raw]);
}
function packId(string $slug): int
{
    global $db;
    $s = $db->prepare('SELECT id FROM lib_packs WHERE slug = ?');
    $s->execute([$slug]);
    return (int) $s->fetchColumn();
}

$A = account('Amina', 'amina-duo@example.test');
$B = account('Yacine', 'yacine-duo@example.test');
$C = account('Chaima', 'chaima-duo@example.test');

/* ----------------------------------------------------------------- création, invitation interne, jeu K */

$kPack = packId('how_well_do_you_know_me-5');
check($kPack > 0, 'pack how_well_do_you_know_me-5 trouvé');

$r = req($A, 'duo_create', ['mode' => 'how_well_do_you_know_me', 'play_mode' => 'direct', 'pack_id' => $kPack]);
check($r['code'] === 200 && ($r['session']['status'] ?? '') === 'draft' && ($r['session']['role'] ?? '') === 'A' && ($r['session']['total'] ?? 0) === 5, 'duo_create : session brouillon, hôte = rôle A, 5 questions');
$sid = $r['session']['id'];

$r = req($A, 'duo_invite_internal', ['session' => $sid, 'target_uid' => $A['id']]);
check($r['code'] === 400 && isset($r['fields']['target_uid']), 'duo_invite_internal : se cibler soi-même refusé');
$r = req($A, 'duo_invite_internal', ['session' => $sid, 'target_uid' => 999999]);
check($r['code'] === 404, 'duo_invite_internal : destinataire inconnu refusé');
$db->prepare('INSERT INTO blocks (uid, target, created) VALUES (?, ?, ?)')->execute([$A['id'], $C['id'], time()]);
$r = req($A, 'duo_invite_internal', ['session' => $sid, 'target_uid' => $C['id']]);
check($r['code'] === 403 && ($r['error'] ?? '') === 'blocked', 'duo_invite_internal : destinataire bloqué refusé');
$db->prepare('DELETE FROM blocks WHERE uid = ? AND target = ?')->execute([$A['id'], $C['id']]);

$r = req($A, 'duo_invite_internal', ['session' => $sid, 'target_uid' => $B['id']]);
check($r['code'] === 200 && !empty($r['invite_id']), 'duo_invite_internal : invitation créée');
$inviteId = $r['invite_id'];

$r = req($A, 'duo_invite_internal', ['session' => $sid, 'target_uid' => $C['id']]);
check($r['code'] === 400, 'duo_invite_internal : session non brouillon (déjà invitée) refusée');

$r = req($B, 'duo_invites_pending');
check($r['code'] === 200 && count($r['items'] ?? []) === 1 && ($r['items'][0]['host_name'] ?? '') === 'Amina', 'duo_invites_pending : B voit l’invitation d’Amina');

$r = req($C, 'duo_accept', ['invite_id' => $inviteId]);
check($r['code'] === 404, 'duo_accept : invitation adressée à un autre compte refusée');

$r = req($B, 'duo_accept', ['invite_id' => $inviteId]);
check($r['code'] === 200 && ($r['session']['status'] ?? '') === 'in_progress' && ($r['session']['role'] ?? '') === 'B' && !empty($r['session']['has_partner']), 'duo_accept : session démarrée, rôle B, les deux côtés se voient');

$r = req($A, 'duo_state', null, ['session' => $sid]);
check($r['code'] === 200 && ($r['questions'][0]['ord'] ?? 0) === 1, 'duo_state A : prochaine question = rang 1');
$ord1 = $r['questions'][0]['ord'];
$opt = $r['questions'][0]['options'][0]['id'] ?? '';

// Préservation des versions historiques (incrément 5b, migrate_v13) : la question du rang 1 a figé un
// version_id précis dans duo_questions au lancement. Si l'admin dépublie ensuite cette version (ou en
// publie une nouvelle), la session déjà en cours doit continuer de lire exactement le même texte — la
// lecture par id dans duo_question_for() n'est jamais filtrée par statut, à la différence du choix de la
// dernière version pour une NOUVELLE session (lib_latest_version()).
$textBeforeArchive = $r['questions'][0]['text'];
$vid1 = (int) $db->query("SELECT version_id FROM duo_questions WHERE session_id = $sid AND ord = $ord1")->fetchColumn();
$db->prepare("UPDATE lib_versions SET status = 'archived' WHERE id = ?")->execute([$vid1]);
$r2 = req($A, 'duo_state', null, ['session' => $sid]);
check($r2['code'] === 200 && ($r2['questions'][0]['text'] ?? null) === $textBeforeArchive,
    'préservation des versions historiques : dépublier la version après coup ne change rien au texte déjà servi à une session en cours');
$db->prepare("UPDATE lib_versions SET status = 'published' WHERE id = ?")->execute([$vid1]);

// À l'inverse, choisir un modèle (composition personnalisée) dont la SEULE version a depuis été archivée
// doit échouer proprement (404), jamais planter sur un version_id = 0 (incrément 5b, revue).
$k11 = (int) $db->query("SELECT id FROM lib_templates WHERE stable_id = 'K11'")->fetchColumn();
check($k11 > 0, 'K11 trouvé (pour le cas « plus aucune version publiée »)');
$db->prepare("UPDATE lib_versions SET status = 'archived' WHERE template_id = ?")->execute([$k11]);
$r = req($A, 'duo_create', ['mode' => 'how_well_do_you_know_me', 'play_mode' => 'direct', 'template_ids' => [$k11]]);
check($r['code'] === 404, 'duo_create : un modèle sans aucune version publiée échoue proprement (404), pas de version_id = 0');
$db->prepare("UPDATE lib_versions SET status = 'published' WHERE template_id = ?")->execute([$k11]);

$r = req($A, 'duo_answer', ['session' => $sid, 'ord' => $ord1, 'option_key' => $opt]);
check($r['code'] === 200 && ($r['question']['mine'][0]['kind'] ?? '') === 'answer', 'duo_answer A (K, rôle A) : enregistrée comme « answer »');

$r = req($B, 'duo_state', null, ['session' => $sid]);
check(($r['questions'][0]['partner_locked'] ?? null) === true && ($r['questions'][0]['revealed'] ?? null) === false && ($r['questions'][0]['partner'] ?? ['x']) === [],
    'confidentialité : B voit qu’Amina a verrouillé, mais jamais son contenu avant sa propre réponse');

$r = req($A, 'duo_answer', ['session' => $sid, 'ord' => $ord1, 'option_key' => $opt]);
check($r['code'] === 409 && ($r['error'] ?? '') === 'locked', 'duo_answer : modifier une réponse déjà verrouillée refusé');

$r = req($B, 'duo_answer', ['session' => $sid, 'ord' => $ord1, 'option_key' => $opt]);
check($r['code'] === 200 && ($r['question']['mine'][0]['kind'] ?? '') === 'guess' && ($r['question']['revealed'] ?? null) === true, 'duo_answer B (K, rôle B) : enregistrée comme « guess », révélation déclenchée');
check(($r['question']['partner'][0]['kind'] ?? '') === 'answer', '… et B voit désormais la réponse d’Amina (kind answer)');

// duo_state ne renvoie que ma prochaine question non répondue (ord2, puisqu'Amina n'a pas encore répondu)
// suivie de mon historique verrouillé (ord1, désormais révélé) — jamais dans un ordre fixe par index.
$r = req($A, 'duo_state', null, ['session' => $sid]);
$byOrd = [];
foreach ($r['questions'] as $q) $byOrd[$q['ord']] = $q;
check(($byOrd[$ord1]['revealed'] ?? null) === true && ($byOrd[$ord1]['partner'][0]['kind'] ?? '') === 'guess', '… symétriquement, Amina voit la devinette de Yacine une fois révélée');
$ord2 = null;
foreach ($byOrd as $o => $q) if ($o !== $ord1) $ord2 = $o;

$r = req($B, 'duo_skip', ['session' => $sid, 'ord' => $ord2]);
check($r['code'] === 200, 'duo_skip : passer une question acceptée');
$r = req($B, 'duo_skip', ['session' => $sid, 'ord' => $ord2]);
check($r['code'] === 409, 'duo_skip : repasser une question déjà verrouillée (passée) refusé');

$r = req($A, 'duo_my');
$mine = array_values(array_filter($r['items'] ?? [], fn($it) => $it['id'] === $sid));
check($r['code'] === 200 && count($mine) === 1 && $mine[0]['role'] === 'A' && $mine[0]['my_progress'] === 1, 'duo_my : session listée pour Amina, rôle et progression corrects');

/* ---------------------------------------- blocage en cours de session : lecture impossible, partout */

$db->prepare('INSERT INTO blocks (uid, target, created) VALUES (?, ?, ?)')->execute([$A['id'], $B['id'], time()]);

$r = req($A, 'duo_state', null, ['session' => $sid]);
check(($r['session']['status'] ?? '') === 'canceled', 'blocage : la session en cours est auto-annulée (duo_release_if_blocked)');
$byOrd = [];
foreach ($r['questions'] ?? [] as $q) $byOrd[$q['ord']] = $q;
check(($byOrd[$ord1]['revealed'] ?? null) === false && ($byOrd[$ord1]['partner'] ?? ['x']) === [] && ($byOrd[$ord1]['partner_locked'] ?? null) === false,
    'blocage : le rang déjà révélé avant le blocage redevient illisible (ni revealed, ni partner, ni partner_locked)');

$r = req($B, 'duo_state', null, ['session' => $sid]);
check(($r['session']['status'] ?? '') === 'canceled', 'blocage : symétrique, Yacine voit aussi la session annulée');

$r = req($A, 'duo_answer', ['session' => $sid, 'ord' => $ord2, 'option_key' => $opt]);
check($r['code'] === 400, 'blocage : répondre à une session bloquée/annulée refusé');
$r = req($A, 'duo_skip', ['session' => $sid, 'ord' => $ord2]);
check($r['code'] === 400, 'blocage : passer une question d\'une session bloquée/annulée refusé');

$db->prepare('DELETE FROM blocks WHERE uid = ? AND target = ?')->execute([$A['id'], $B['id']]);

/* ------------------------------------------------------------------- révocation et refus d’invitation */

$r = req($A, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => packId('do_you_remember-5')]);
$sid2 = $r['session']['id'];
$r = req($A, 'duo_invite_internal', ['session' => $sid2, 'target_uid' => $C['id']]);
$inviteId2 = $r['invite_id'];
$r = req($A, 'duo_invite_revoke', ['invite_id' => $inviteId2]);
check($r['code'] === 200, 'duo_invite_revoke : révocation acceptée par l’hôte');
$r = req($C, 'duo_accept', ['invite_id' => $inviteId2]);
check($r['code'] === 404, '… l’invitation révoquée n’est plus acceptable');

$r = req($A, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => packId('do_you_remember-5')]);
$sid3 = $r['session']['id'];
$r = req($A, 'duo_invite_internal', ['session' => $sid3, 'target_uid' => $C['id']]);
$inviteId3 = $r['invite_id'];
$r = req($C, 'duo_decline', ['invite_id' => $inviteId3]);
check($r['code'] === 200, 'duo_decline : refus accepté');
$r = req($C, 'duo_accept', ['invite_id' => $inviteId3]);
check($r['code'] === 404, '… une invitation refusée n’est plus acceptable');

/* ------------------------------------------------------- invitation externe et invité navigateur (async) */

$cPack = packId('what_connects_us-5');
$r = req($A, 'duo_create', ['mode' => 'what_connects_us', 'play_mode' => 'async', 'pack_id' => $cPack]);
$sidExt = $r['session']['id'];

$r = req($A, 'duo_invite_external', ['session' => $sidExt]);
check($r['code'] === 200 && !empty($r['token']) && str_contains($r['link'] ?? '', $r['token']), 'duo_invite_external : jeton et lien générés');
$token = $r['token'];

$r = req(null, 'duo_invite_peek', null, ['token' => $token]);
check($r['code'] === 200 && ($r['mode'] ?? '') === 'what_connects_us' && !isset($r['session']) && !isset($r['questions']), 'duo_invite_peek : aperçu minimal, sans accès au contenu ni à un compte');

$r = req($A, 'duo_invite_external', ['session' => $sidExt]);
check($r['code'] === 400, 'duo_invite_external : nouvelle invitation sur une session déjà invitée refusée');

$r = req(null, 'duo_guest_join', ['token' => $token, 'pseudonym' => 'Invité Sara', 'birth_date' => '2015-01-01', 'terms' => true]);
check($r['code'] === 400 && isset($r['fields']['birth_date']), 'duo_guest_join : âge minimal non atteint refusé');
$r = req(null, 'duo_guest_join', ['token' => $token, 'pseudonym' => 'Invité Sara', 'birth_date' => '2000-01-01']);
check($r['code'] === 400 && isset($r['fields']['terms']), 'duo_guest_join : conditions non acceptées refusées');
$r = req(null, 'duo_guest_join', ['token' => $token, 'pseudonym' => 'Invité Sara', 'birth_date' => '2000-01-01', 'terms' => true], [], true);
check($r['code'] === 200 && !empty($r['ok']) && str_starts_with($r['user']['email'] ?? '', 'guest-'), 'duo_guest_join : compte invité créé et connecté (cookie)');
check((int) $db->query("SELECT guest FROM users WHERE email = " . $db->quote($r['user']['email']))->fetchColumn() === 1, '… marqué guest=1 en base');
$guestCsrf = $r['csrf'];

$r = req(null, 'duo_guest_join', ['token' => $token, 'pseudonym' => 'Autre', 'birth_date' => '2000-01-01', 'terms' => true]);
check($r['code'] === 410 && ($r['error'] ?? '') === 'invite_used', 'duo_guest_join : jeton déjà consommé refusé à la deuxième tentative (« invite_used », 2.3.0)');

$r = req(null, 'duo_state', null, ['session' => $sidExt], true, $guestCsrf);
check($r['code'] === 200 && ($r['session']['role'] ?? '') === 'B' && ($r['questions'][0]['type'] ?? '') === 'single_choice', 'guest duo_state : rôle B, première question résolue');
$ordC = $r['questions'][0]['ord'];
$optC = $r['questions'][0]['options'][0]['id'] ?? '';

$r = req($A, 'duo_state', null, ['session' => $sidExt]);
check(($r['questions'][0]['revealed'] ?? null) === false, 'guest pas encore répondu : rien à révéler côté hôte');

$r = req(null, 'duo_answer', ['session' => $sidExt, 'ord' => $ordC, 'option_key' => $optC], [], true, $guestCsrf);
check($r['code'] === 200 && ($r['question']['revealed'] ?? null) === false, 'guest répond : verrouillé, mais pas encore révélé (Amina n’a pas répondu)');

$r = req($A, 'duo_answer', ['session' => $sidExt, 'ord' => $ordC, 'option_key' => $optC]);
check($r['code'] === 200 && ($r['question']['revealed'] ?? null) === true && ($r['question']['partner'][0]['kind'] ?? '') === 'answer', 'Amina répond à son tour : révélation symétrique, contenu de l’invitée visible');

$r = req(null, 'duo_cancel', ['session' => $sidExt], [], true, $guestCsrf);
check($r['code'] === 200, 'duo_cancel : l’invitée peut annuler la session');
$r = req($A, 'duo_answer', ['session' => $sidExt, 'ord' => $ordC, 'option_key' => $optC]);
check($r['code'] === 400, '… une session annulée refuse toute nouvelle réponse');

/* ------------------------------------------------- achèvement asynchrone : ne bloque pas le plus lent */

$pack5 = packId('do_you_remember-5');
$r = req($A, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => $pack5]);
$sidAsync = $r['session']['id'];
$r = req($A, 'duo_invite_internal', ['session' => $sidAsync, 'target_uid' => $B['id']]);
$r = req($B, 'duo_accept', ['invite_id' => $r['invite_id']]);
for ($i = 0; $i < 5; $i++) {
    $r = req($A, 'duo_state', null, ['session' => $sidAsync]);
    $o = $r['questions'][0]['ord'];
    req($A, 'duo_skip', ['session' => $sidAsync, 'ord' => $o]);
}
$r = req($A, 'duo_state', null, ['session' => $sidAsync]);
check(($r['session']['status'] ?? '') !== 'completed', 'async : Amina finit ses 5 questions avant Yacine — session pas encore complétée pour autant');
$r = req($B, 'duo_state', null, ['session' => $sidAsync]);
check(($r['questions'][0]['ord'] ?? 0) === 1, 'async : Yacine, parti après, peut toujours répondre au rang 1');
$r = req($B, 'duo_answer', ['session' => $sidAsync, 'ord' => 1, 'text' => 'Je me souviens.']);
check($r['code'] === 200, '… et sa réponse est acceptée (la session ne s’est pas refermée sous elle)');
for ($i = 0; $i < 4; $i++) {
    $r = req($B, 'duo_state', null, ['session' => $sidAsync]);
    $o = $r['questions'][0]['ord'];
    req($B, 'duo_skip', ['session' => $sidAsync, 'ord' => $o]);
}
$r = req($B, 'duo_state', null, ['session' => $sidAsync]);
check(($r['session']['status'] ?? '') === 'completed', 'async : une fois les deux côtés terminés, la session passe bien à completed');

/* ----------------------------------------------- invitation : révocation puis réinvitation, expiration */

$r = req($A, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => $pack5]);
$sidReinvite = $r['session']['id'];
$r = req($A, 'duo_invite_internal', ['session' => $sidReinvite, 'target_uid' => $B['id']]);
req($A, 'duo_invite_revoke', ['invite_id' => $r['invite_id']]);
$r = req($A, 'duo_invite_internal', ['session' => $sidReinvite, 'target_uid' => $C['id']]);
check($r['code'] === 200, 'invite_revoke : la session redevient draft, Amina peut inviter quelqu’un d’autre juste après');

$r = req($A, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => $pack5]);
$sidExpire = $r['session']['id'];
$r = req($A, 'duo_invite_external', ['session' => $sidExpire]);
$tokExpired = $r['token'];
$db->prepare("UPDATE duo_invites SET expires_at = ? WHERE session_id = ? AND kind = 'external'")->execute([time() - 10, $sidExpire]);
$r = req(null, 'duo_invite_peek', null, ['token' => $tokExpired]);
check($r['code'] === 404, 'invitation expirée : peek refusé');
$r = req(null, 'duo_guest_join', ['token' => $tokExpired, 'pseudonym' => 'Trop tard', 'birth_date' => '2000-01-01', 'terms' => true]);
check($r['code'] === 404, 'invitation expirée : guest_join refusé');
$r = req($A, 'duo_invite_internal', ['session' => $sidExpire, 'target_uid' => $B['id']]);
check($r['code'] === 200, 'invitation expirée : la session redevient draft dès la prochaine invitation (pas bloquée indéfiniment)');

/* --------------------------------------------------------------- option_key validé contre lib_options */

$r = req($A, 'duo_create', ['mode' => 'what_connects_us', 'play_mode' => 'direct', 'pack_id' => $cPack]);
$sidBad = $r['session']['id'];
$r = req($A, 'duo_invite_internal', ['session' => $sidBad, 'target_uid' => $B['id']]);
req($B, 'duo_accept', ['invite_id' => $r['invite_id']]);
$r = req($A, 'duo_answer', ['session' => $sidBad, 'ord' => 1, 'option_key' => 'ne-existe-pas']);
check($r['code'] === 400 && isset($r['fields']['option_key']), 'duo_answer : option_key inconnu de la question refusé');

/* --------------------------------------------- mode « notre impact l'un sur l'autre » (catégorie + texte) */

$iPack = packId('our_impact_on_each_other-5');
$r = req($A, 'duo_create', ['mode' => 'our_impact_on_each_other', 'play_mode' => 'direct', 'pack_id' => $iPack]);
$sidImpact = $r['session']['id'];
$r = req($A, 'duo_invite_internal', ['session' => $sidImpact, 'target_uid' => $B['id']]);
req($B, 'duo_accept', ['invite_id' => $r['invite_id']]);
$r = req($A, 'duo_state', null, ['session' => $sidImpact]);
check(count($r['questions'][0]['options'] ?? []) === 4, "mode impact : catégorie positive/négative/neutre/mixte résolue (4 options), pas de texte libre par question");
$catKey = $r['questions'][0]['options'][0]['id'] ?? '';
$r = req($A, 'duo_answer', ['session' => $sidImpact, 'ord' => 1]);
check($r['code'] === 400 && isset($r['fields']['option_key']), 'mode impact : catégorie obligatoire, refusé sans option_key');
$r = req($A, 'duo_answer', ['session' => $sidImpact, 'ord' => 1, 'option_key' => $catKey]);
check($r['code'] === 200 && ($r['question']['mine'][0]['option_key'] ?? '') === $catKey, 'mode impact : catégorie seule acceptée, texte facultatif');
$r = req($B, 'duo_answer', ['session' => $sidImpact, 'ord' => 1, 'option_key' => $catKey, 'text' => 'Et un mot en plus.']);
check($r['code'] === 200 && ($r['question']['mine'][0]['text'] ?? '') === 'Et un mot en plus.', 'mode impact : catégorie + texte optionnel acceptés ensemble');

/* ------------------------------------------------- préservation des versions historiques (par session) */

$tplRow = $db->query("SELECT template_id, version_id FROM duo_questions WHERE session_id = $sid AND ord = $ord1")->fetch();
$origText = $db->prepare('SELECT text_fr FROM lib_versions WHERE id = ?');
$origText->execute([$tplRow['version_id']]);
$origTextFr = $origText->fetchColumn();
$origText->closeCursor(); // sinon ce curseur garde un verrou de lecture et la prochaine écriture du serveur échoue (« database is locked »)
$now = time();
// $tplRow['template_id'] peut déjà avoir une v2 (le test de library.php en ajoute une sur K01, même base).
$nextVersion = 1 + (int) $db->query("SELECT MAX(version) FROM lib_versions WHERE template_id = {$tplRow['template_id']}")->fetchColumn();
$db->prepare('INSERT INTO lib_versions (template_id, version, origin, text_fr, text_ar, text_en, created) VALUES (?, ?, \'admin\', ?, ?, ?, ?)')
    ->execute([$tplRow['template_id'], $nextVersion, 'Texte modifié par un·e admin après coup', 'نص معدّل', 'Admin-edited text', $now]);
$r = req($A, 'duo_state', null, ['session' => $sid]);
$after = null;
foreach ($r['questions'] as $q) if ($q['ord'] === $ord1) $after = $q;
check($after !== null && $after['text'] === $origTextFr, 'préservation des versions : une session déjà créée garde le texte figé à sa version d’origine, même après l’ajout d’une v2 admin');
// Cette version de test n'a pas d'options : l'archiver pour ne pas laisser K01 sans réponses possibles aux suites
// suivantes, qui partagent la même base (duo_sync.php crée de nouvelles sessions sur ce paquet).
$db->prepare("UPDATE lib_versions SET status = 'archived' WHERE template_id = ? AND version = ?")->execute([$tplRow['template_id'], $nextVersion]);

/* ------------------------- duo_cancel révoque les invitations en attente (jamais de ranimation tardive) */

$r = req($A, 'duo_create', ['mode' => 'what_connects_us', 'play_mode' => 'async', 'pack_id' => $cPack]);
$sidCancelThenJoin = $r['session']['id'];
$r = req($A, 'duo_invite_external', ['session' => $sidCancelThenJoin]);
$tokCanceled = $r['token'];
$usersBefore = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$notifBefore = (int) $db->query("SELECT COUNT(*) FROM notifications WHERE kind IN ('duo.session_started', 'duo.invitation_accepted')")->fetchColumn();
req($A, 'duo_cancel', ['session' => $sidCancelThenJoin]);
check((string) $db->query("SELECT status FROM duo_invites WHERE session_id = $sidCancelThenJoin AND kind = 'external'")->fetchColumn() === 'revoked',
    'duo_cancel : l’invitation externe encore « pending » est révoquée (plus jamais rejoignable)');
$r = req(null, 'duo_guest_join', ['token' => $tokCanceled, 'pseudonym' => 'Trop tard', 'birth_date' => '2000-01-01', 'terms' => true]);
check($r['code'] !== 200, 'duo_cancel puis duo_guest_join avec le jeton : refusé (jamais une session annulée ranimée)');
$usersAfter = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
check($usersAfter === $usersBefore, 'duo_guest_join refusé : aucun compte invité orphelin créé');
$notifAfter = (int) $db->query("SELECT COUNT(*) FROM notifications WHERE kind IN ('duo.session_started', 'duo.invitation_accepted')")->fetchColumn();
check($notifAfter === $notifBefore, 'duo_cancel puis duo_guest_join refusé : aucune fausse notification « session_started »/« invitation_accepted »');

/* Garde-fou de second rang dans duo_join_session lui-même : même avec une invitation encore « pending »
 * (simulée directement en base, hors du chemin normal de duo_cancel), une session qui n'est plus « invited »
 * ne doit jamais pouvoir être rejointe. */
$r = req($A, 'duo_create', ['mode' => 'what_connects_us', 'play_mode' => 'async', 'pack_id' => $cPack]);
$sidRaceGuard = $r['session']['id'];
$r = req($A, 'duo_invite_external', ['session' => $sidRaceGuard]);
$tokRace = $r['token'];
$db->prepare("UPDATE duo_sessions SET status = 'canceled' WHERE id = ?")->execute([$sidRaceGuard]); // invite reste « pending »
$r = req(null, 'duo_guest_join', ['token' => $tokRace, 'pseudonym' => 'Course', 'birth_date' => '2000-01-01', 'terms' => true]);
check($r['code'] === 409 && ($r['error'] ?? '') === 'session_closed', 'duo_join_session : garde-fou de second rang refuse une session pas « invited », même invitation encore pending (code explicite 2.3.0)');

/* ----------------------------------------------- blocage effectif même via une invitation déjà acceptable */

$r = req($A, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'direct', 'pack_id' => $pack5]);
$sidBlockedAccept = $r['session']['id'];
$r = req($A, 'duo_invite_internal', ['session' => $sidBlockedAccept, 'target_uid' => $B['id']]);
$inviteBlockedAccept = $r['invite_id'];
$db->prepare('INSERT INTO blocks (uid, target, created) VALUES (?, ?, ?)')->execute([$A['id'], $B['id'], time()]);
$r = req($B, 'duo_accept', ['invite_id' => $inviteBlockedAccept]);
check($r['code'] === 403 && ($r['error'] ?? '') === 'blocked', 'duo_accept : rejoindre une invitation reste refusé si un blocage existe entre hôte et invité (§ 7)');
$db->prepare('DELETE FROM blocks WHERE uid = ? AND target = ?')->execute([$A['id'], $B['id']]);
$r = req($B, 'duo_accept', ['invite_id' => $inviteBlockedAccept]);
check($r['code'] === 200, 'duo_accept : redevient possible une fois le blocage levé (même invitation, toujours pending)');


// Our Impact reporté : son interrupteur propre reste éteint ici alors que Between Us répond.
$r = req($A, 'ourimpact_my', []);
check($r['code'] === 404 && ($r['error'] ?? '') === 'disabled', 'Our Impact éteint (IMPACT_OUR_IMPACT_ENABLED absent) : ourimpact_my répond 404 disabled');
$r = req($A, 'ourimpact_propose', ['session' => $sidBlockedAccept]);
check($r['code'] === 404 && ($r['error'] ?? '') === 'disabled', 'Our Impact éteint : ourimpact_propose refusé, indépendamment de Between Us');
$r = req($A, 'duo_my', []);
check($r['code'] === 200, 'Between Us reste actif quand Our Impact est éteint (duo_my 200)');


/* ----------------------------------------------- 2.3.0 : erreurs claires, pack au hasard, sans répétition */
$D = account('Dounia', 'dounia-duo@example.test');
$E = account('Elyes', 'elyes-duo@example.test');
// Sa propre invitation : l'aperçu le dit, l'accepter donne un code explicite (plus « invitation expirée »).
$r = req($D, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'random' => true]);
check($r['code'] === 200 && ($r['session']['total'] ?? 0) > 0, 'duo_create random : un pack compatible tiré au sort');
$sidOwn = $r['session']['id'];
check((int) $db->query("SELECT no_repeat FROM duo_sessions WHERE id = $sidOwn")->fetchColumn() === 1, 'session créée depuis un pack : sans répétition activé');
$tok = req($D, 'duo_invite_external', ['session' => $sidOwn])['token'] ?? '';
$r = req($D, 'duo_invite_peek', null, ['token' => $tok]);
check($r['code'] === 200 && ($r['own'] ?? null) === true, 'duo_invite_peek : « own » pour l\'hôte');
check((req(null, 'duo_invite_peek', null, ['token' => $tok])['own'] ?? null) === false, 'duo_invite_peek : « own » faux sans compte');
$r = req($D, 'duo_accept', ['token' => $tok]);
check($r['code'] === 409 && ($r['error'] ?? '') === 'own_invite', 'accepter sa propre invitation : erreur « own_invite »');
$r = req(null, 'duo_guest_join', ['token' => $tok, 'pseudonym' => 'Invité', 'birth_date' => '2000-01-01', 'terms' => true]);
check($r['code'] === 200, 'l\'invitation reste utilisable par une autre personne');
$r = req($E, 'duo_accept', ['token' => $tok]);
check($r['code'] === 410 && ($r['error'] ?? '') === 'invite_used', 'lien déjà utilisé : erreur « invite_used »');
$sidRev = req($D, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'random' => true])['session']['id'];
$x = req($D, 'duo_invite_external', ['session' => $sidRev]);
req($D, 'duo_invite_revoke', ['invite_id' => (int) $db->query("SELECT id FROM duo_invites WHERE session_id = $sidRev")->fetchColumn()]);
$r = req(null, 'duo_invite_peek', null, ['token' => $x['token']]);
check($r['code'] === 410 && ($r['error'] ?? '') === 'invite_closed', 'lien retiré par l\'hôte : erreur « invite_closed »');
// Sans répétition : deux expériences du même pack entre Dounia et Elyes ne rejouent aucune question.
$pk = packId('do_you_remember-5');
$tpl = function (int $sid) use ($db): array { return array_map('intval', $db->query("SELECT template_id FROM duo_questions WHERE session_id = $sid ORDER BY ord")->fetchAll(PDO::FETCH_COLUMN)); };
$played = [];
for ($round = 1; $round <= 3; $round++) {
    $sidN = req($D, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => $pk])['session']['id'];
    $inv = req($D, 'duo_invite_internal', ['session' => $sidN, 'target_uid' => $E['id']]);
    $r = req($E, 'duo_accept', ['invite_id' => $inv['invite_id']]);
    check($r['code'] === 200 && ($r['session']['status'] ?? '') === 'in_progress', "expérience $round : acceptée");
    $now = $tpl($sidN);
    check(count($now) === 5 && !array_intersect($now, $played), "expérience $round : aucune question déjà jouée par ces deux personnes");
    $played = array_merge($played, $now);
}
// Avec une autre personne, le même pack redonne ses questions d'origine (la règle vaut pour une paire).
$sidC = req($D, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => $pk])['session']['id'];
$orig = $tpl($sidC);
$inv = req($D, 'duo_invite_internal', ['session' => $sidC, 'target_uid' => $C['id']]);
req($C, 'duo_accept', ['invite_id' => $inv['invite_id']]);
check($tpl($sidC) === $orig, 'autre partenaire : questions du pack inchangées');
// Plus assez de questions inédites (20 modèles, 15 déjà joués) : on garde plutôt que d'inventer.
$sidL = req($D, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => $pk])['session']['id'];
$inv = req($D, 'duo_invite_internal', ['session' => $sidL, 'target_uid' => $E['id']]);
req($E, 'duo_accept', ['invite_id' => $inv['invite_id']]);
$last = $tpl($sidL);
check(count($last) === 5 && count(array_diff($last, $played)) === 5, 'quatrième expérience : les 5 derniers modèles inédits');
$sidZ = req($D, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => $pk])['session']['id'];
$inv = req($D, 'duo_invite_internal', ['session' => $sidZ, 'target_uid' => $E['id']]);
check(req($E, 'duo_accept', ['invite_id' => $inv['invite_id']])['code'] === 200 && count($tpl($sidZ)) === 5, 'stock épuisé : session jouable, questions gardées');

echo "\n$pass vérifications réussies, " . count($failed) . " en échec\n";
exit($failed ? 1 : 0);
