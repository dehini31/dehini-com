<?php
/**
 * Centre de notifications (docs/impact-2.2.0-spec.md § 8, incrément 5a) : notify_list/notify_mark_read/
 * notify_prefs, et les déclencheurs réels câblés dans duo.php/ourimpact.php. Couvre explicitement, comme
 * demandé : la déduplication (un même événement ne crée jamais deux lignes), le silence envers une
 * personne bloquée (dans aucun sens), et la coupure par type (notify_mute). Lancé par run.sh, derrière le
 * second serveur (drapeau activé, même base, dossier public_html2 partagé avec les autres tests).
 *   php tests/impact/notify.php <url de api.php> <chemin de la base de test> <dossier> <port>
 */
declare(strict_types=1);

[$_, $API, $DBP, $DIR, $PORT] = $argv + [null, null, null, null, null];
if (!$API || !$DBP || !is_file($DBP) || !$DIR || !$PORT) {
    fwrite(STDERR, "usage : notify.php <api> <base> <dossier> <port>\n");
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

$seed = account('Seed', 'seed-notify@example.test');
$r = req1($seed, 'notify_list');
check($r['code'] === 404 && ($r['error'] ?? '') === 'disabled', 'notify_list : désactivé par défaut (IMPACT_BETWEEN_US_ENABLED)');

/* ------------------------------------------------------------- second serveur, drapeau activé (partagé
 * avec library.php/duo.php/ourimpact.php/group_pack.php : réutilise public_html2 s'il existe déjà). */

$PORT2 = (int) $PORT + 1;
$ROOT2 = "$DIR/public_html2";
if (!is_dir("$ROOT2/impact")) {
    mkdir($ROOT2, 0777, true);
    foreach (scandir("$DIR/public_html") as $e) {
        if ($e === '.' || $e === '..') continue;
        $src = "$DIR/public_html/$e";
        is_dir($src) ? copyDir($src, "$ROOT2/$e") : copy($src, "$ROOT2/$e");
    }
    file_put_contents("$ROOT2/impact/config.php", "<?php\ndefine('IMPACT_DB_PATH', " . var_export($DBP, true) . ");\n"
        . "define('IMPACT_SITE_URL', 'http://127.0.0.1:$PORT2/impact/');\ndefine('IMPACT_BETWEEN_US_ENABLED', true);\n");
}
function copyDir(string $src, string $dst): void
{
    mkdir($dst, 0777, true);
    foreach (scandir($src) as $e) {
        if ($e === '.' || $e === '..') continue;
        is_dir("$src/$e") ? copyDir("$src/$e", "$dst/$e") : copy("$src/$e", "$dst/$e");
    }
}
// WORKERS=2, comme les autres tests derrière public_html2. Ce fichier a d'abord montré une « database is
// locked » déterministe (impact/lib/ourimpact.php:125, INSERT INTO ourimpact_spaces) ; WORKERS=1 a été
// essayé pendant le diagnostic et n'a RIEN changé (même échec, même point, à l'identique) — ce qui a
// écarté une course entre processus PHP distincts comme cause. La vraie cause était dans ce fichier de
// test lui-même : plusieurs requêtes directes sur $db réutilisaient la même variable ($cnt) sans jamais
// appeler closeCursor(), laissant un verrou de lecture implicite ouvert assez longtemps pour affamer la
// connexion du serveur au-delà de son busy_timeout = 5000. Le correctif réel est le closeCursor() ajouté
// après chaque requête directe réutilisée plus bas dans ce fichier ; confirmé par 3 suites complètes
// propres avec WORKERS=2 après coup.
$cmd = sprintf('PHP_CLI_SERVER_WORKERS=2 php -S 127.0.0.1:%d -t %s > %s 2>&1 & echo $!', $PORT2, escapeshellarg($ROOT2), escapeshellarg(sys_get_temp_dir() . "/notify-srv2-$PORT2.log"));
$pid2 = (int) trim((string) shell_exec($cmd));
// Arrête ce serveur même si le test plante en cours de route (sinon il garde le port et fausse le run suivant).
register_shutdown_function(function () use (&$pid2) { if ($pid2) shell_exec('kill ' . (int) $pid2 . ' 2>/dev/null'); });
$API2 = "http://127.0.0.1:$PORT2/impact/api.php";
for ($i = 0; $i < 30; $i++) {
    if (@file_get_contents("$API2?action=me") !== false) break;
    usleep(200000);
}

function req(?array $who, string $action, ?array $body = null, array $query = []): array
{
    global $API2;
    $ch = curl_init($API2 . '?' . http_build_query(['action' => $action] + $query));
    $h = ['X-Requested-With: impact'];
    if ($who) { $h[] = 'X-Impact-Token: ' . $who['token']; $h[] = 'X-CSRF: ' . $who['csrf']; }
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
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
function notifKind(array $items, string $kind): ?array
{
    foreach ($items as $n) if ($n['kind'] === $kind) return $n;
    return null;
}

/* ---------------------------------------------------------------------- accès, actions inconnues, 404/401 */

$r = req(null, 'notify_list');
check($r['code'] === 401, 'notify_list : refusé sans connexion');
$r = req(null, 'notify_prefs');
check($r['code'] === 401, 'notify_prefs : refusé sans connexion');

$A = account('Amina', 'amina-notify@example.test');
$B = account('Yacine', 'yacine-notify@example.test');
$C = account('Chaima', 'chaima-notify@example.test');
$D = account('Djamel', 'djamel-notify@example.test');

$r = req($A, 'notify_zzz_unknown');
check($r['code'] === 404, 'notify_zzz_unknown : action inconnue refusée (404)');

$r = req($A, 'notify_prefs');
check($r['code'] === 200 && $r['quiet_start'] === -1 && $r['quiet_end'] === -1 && $r['mute'] === [] && count($r['events']) === 24,
    'notify_prefs : réglages par défaut (pas de silence, 24 événements listés)');

/* ----------------------------------------------------------------------- invitation : reçue, acceptée */

$kPack = packId('how_well_do_you_know_me-5');
check($kPack > 0, 'pack how_well_do_you_know_me-5 trouvé');

$r = req($A, 'duo_create', ['mode' => 'how_well_do_you_know_me', 'play_mode' => 'async', 'pack_id' => $kPack]);
$sidAB = $r['session']['id'];
$r = req($A, 'duo_invite_internal', ['session' => $sidAB, 'target_uid' => $B['id']]);
$inviteAB = $r['invite_id'];

$r = req($B, 'notify_list', null, ['lang' => 'fr']);
$n = notifKind($r['items'] ?? [], 'duo.invitation_received');
check($n !== null && $n['read'] === false && strpos($n['text'], 'Amina') !== false, 'duo_invite_internal : Yacine reçoit « invitation_received », non lue, nom de l’hôte dans le texte');
check($n !== null && strpos($n['text'], 'how_well_do_you_know_me') === false && strpos($n['text'], 'À quel point me connais-tu') !== false,
    'duo_invite_internal : le texte affiche le libellé localisé du mode (DUO_MODE_LABELS), jamais le slug interne');
check(($r['unread'] ?? -1) === 1, 'notify_list : compteur non-lu = 1');
$notifId = $n['id'];

$r = req($B, 'notify_mark_read', ['id' => $notifId]);
check(!empty($r['ok']), 'notify_mark_read : marquage réussi');
$r = req($B, 'notify_list');
check(($r['unread'] ?? -1) === 0, 'notify_mark_read : compteur retombe à 0');
$r = req($B, 'notify_mark_read', ['id' => $notifId]);
check(!empty($r['ok']) && ($r['code'] ?? 0) === 200, 'notify_mark_read : remarquer une notification déjà lue ne provoque pas d’erreur');

$r = req($B, 'duo_accept', ['invite_id' => $inviteAB]);
check($r['code'] === 200, 'duo_accept : accepté');
$r = req($A, 'notify_list');
check(notifKind($r['items'], 'duo.invitation_accepted') !== null, 'duo_accept : Amina reçoit « invitation_accepted »');
check(notifKind($r['items'], 'duo.session_started') !== null, 'duo_accept : Amina reçoit aussi « session_started »');
$r = req($B, 'notify_list');
check(notifKind($r['items'], 'duo.session_started') !== null, 'duo_accept : Yacine reçoit aussi « session_started »');

/* ---------------------------------------------------------------- invité sans compte (lien externe) */

$r = req($A, 'duo_create', ['mode' => 'how_well_do_you_know_me', 'play_mode' => 'async', 'pack_id' => $kPack]);
$sidExt = $r['session']['id'];
$r = req($A, 'duo_invite_external', ['session' => $sidExt]);
$tokExt = $r['token'];
$r = req(null, 'duo_guest_join', ['token' => $tokExt, 'pseudonym' => 'Invité Nadia', 'birth_date' => '2000-01-01', 'terms' => true]);
check($r['code'] === 200 && !empty($r['ok']), 'duo_guest_join : invité sans compte créé et connecté');
$s = $db->prepare("SELECT uid FROM duo_participants WHERE session_id = ? AND role = 'B'");
$s->execute([$sidExt]);
$guestUid = (int) $s->fetchColumn();
$s->closeCursor();
check($guestUid > 0, 'duo_guest_join : participant B enregistré en base');

$r = req($A, 'notify_list', null, ['lang' => 'fr']);
$n = notifKind($r['items'], 'duo.invitation_accepted');
check($n !== null && strpos($n['text'], 'Nadia') !== false,
    'duo_guest_join : l’hôte (Amina) reçoit « invitation_accepted » avec le pseudonyme de l’invité — câblé dans duo_join_session, pas seulement duo_accept');
check(notifKind($r['items'], 'duo.session_started') !== null, 'duo_guest_join : l’hôte reçoit aussi « session_started »');

$cnt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE uid = ? AND kind = 'duo.session_started' AND dedupe_key = ?");
$cnt->execute([$guestUid, 'session:' . $sidExt . ':started']);
check((int) $cnt->fetchColumn() === 1, 'duo_guest_join : l’invité sans compte reçoit lui aussi « session_started »');
$cnt->closeCursor();

/* --------------------------------------------------------------------------------- refus, révocation */

$r = req($A, 'duo_create', ['mode' => 'how_well_do_you_know_me', 'play_mode' => 'async', 'pack_id' => $kPack]);
$sidAC = $r['session']['id'];
$r = req($A, 'duo_invite_internal', ['session' => $sidAC, 'target_uid' => $C['id']]);
req($C, 'duo_decline', ['invite_id' => $r['invite_id']]);
$r = req($A, 'notify_list');
check(notifKind($r['items'], 'duo.invitation_declined') !== null, 'duo_decline : Amina reçoit « invitation_declined »');

// Lien externe décliné par une personne déjà connectée (pas duo_guest_join) : avant le correctif de cette
// session, le garde-fou kind === 'internal' sautait ce cas et l'hôte n'était jamais notifié.
$r = req($A, 'duo_create', ['mode' => 'how_well_do_you_know_me', 'play_mode' => 'async', 'pack_id' => $kPack]);
$sidExtDecline = $r['session']['id'];
$r = req($A, 'duo_invite_external', ['session' => $sidExtDecline]);
$tokExtDecline = $r['token'];
$r = req($D, 'duo_decline', ['token' => $tokExtDecline]);
check($r['code'] === 200, 'duo_decline : lien externe décliné par un compte déjà connecté, accepté');
$r = req($A, 'notify_list');
check(notifKind($r['items'], 'duo.invitation_declined') !== null, 'duo_decline (lien externe) : Amina reçoit malgré tout « invitation_declined »');

$r = req($A, 'duo_create', ['mode' => 'how_well_do_you_know_me', 'play_mode' => 'async', 'pack_id' => $kPack]);
$sidAD = $r['session']['id'];
$r = req($A, 'duo_invite_internal', ['session' => $sidAD, 'target_uid' => $D['id']]);
req($A, 'duo_invite_revoke', ['invite_id' => $r['invite_id']]);
$r = req($D, 'notify_list');
check(notifKind($r['items'], 'duo.invitation_revoked') !== null, 'duo_invite_revoke : Djamel reçoit « invitation_revoked »');

/* --------------------------------------------------------------------------------------- annulation */

$r = req($A, 'duo_cancel', ['session' => $sidAB]);
check($r['code'] === 200, 'duo_cancel : annulé');
$r = req($B, 'notify_list');
check(notifKind($r['items'], 'duo.session_canceled') !== null, 'duo_cancel : Yacine reçoit « session_canceled »');

/* ----------------------------------------------------------------------------- complétion, déduplication */

function completedDuoSession(array $host, array $partner, int $packId): int
{
    $r = req($host, 'duo_create', ['mode' => 'how_well_do_you_know_me', 'play_mode' => 'async', 'pack_id' => $packId]);
    $sid = $r['session']['id'];
    $r = req($host, 'duo_invite_internal', ['session' => $sid, 'target_uid' => $partner['id']]);
    req($partner, 'duo_accept', ['invite_id' => $r['invite_id']]);
    foreach ([$host, $partner] as $who) {
        for ($i = 0; $i < 5; $i++) {
            $r = req($who, 'duo_state', null, ['session' => $sid]);
            req($who, 'duo_skip', ['session' => $sid, 'ord' => $r['questions'][0]['ord']]);
        }
    }
    req($partner, 'duo_state', null, ['session' => $sid]);
    return $sid;
}
$sidAC2 = completedDuoSession($A, $C, $kPack);
// Un second appel à duo_state sur une session déjà « completed » ne rejoue jamais la promotion (garde sur
// in_progress dans duo_state_action) : au plus une ligne par (uid, dedupe_key), vérifié directement en base.
req($A, 'duo_state', null, ['session' => $sidAC2]);
req($C, 'duo_state', null, ['session' => $sidAC2]);
$cnt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE kind = 'duo.session_completed' AND dedupe_key = ?");
$cnt->execute(['session:' . $sidAC2 . ':completed']);
check((int) $cnt->fetchColumn() === 2, 'duo_state_action : « session_completed » exactement une fois par participant (A + C), jamais dupliqué par un second duo_state');
$cnt->closeCursor();

// Garde-fou ajouté à duo_cancel (revue de cet incrément) : une session déjà « completed » ne peut plus
// être re-annulée — sans quoi elle bloquait le ourimpact_propose qui suit et envoyait une fausse
// notification « session annulée » après une partie déjà terminée.
$r = req($A, 'duo_cancel', ['session' => $sidAC2]);
check($r['code'] === 400, 'duo_cancel : une session déjà « completed » ne peut plus être re-annulée');
$cnt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE kind = 'duo.session_canceled' AND dedupe_key = ?");
$cnt->execute(['session:' . $sidAC2 . ':canceled']);
check((int) $cnt->fetchColumn() === 0, 'duo_cancel (refusé) : aucune fausse notification « session annulée »');
$cnt->closeCursor();

/* --------------------------------------------------------------------------------------- Our Impact */

$r = req($A, 'ourimpact_propose', ['session' => $sidAC2]);
check($r['code'] === 200, 'ourimpact_propose : espace créé');
$spaceAC = $r['space']['id'];
$r = req($C, 'notify_list');
check(notifKind($r['items'], 'ourimpact.space_proposed') !== null, 'ourimpact_propose : Chaima reçoit « space_proposed »');

$r = req($C, 'ourimpact_accept', ['space' => $spaceAC]);
check($r['code'] === 200, 'ourimpact_accept : accepté');
$r = req($A, 'notify_list');
check(notifKind($r['items'], 'ourimpact.space_accepted') !== null, 'ourimpact_accept : Amina reçoit « space_accepted »');

$r = req($A, 'ourimpact_memory_add', ['space' => $spaceAC, 'title' => 'Un souvenir privé', 'text' => 'Texte confidentiel.']);
check($r['code'] === 200, 'ourimpact_memory_add : enregistré');
$r = req($C, 'notify_list');
$mn = notifKind($r['items'], 'ourimpact.memory_proposed');
check($mn !== null, 'ourimpact_memory_add : Chaima reçoit « memory_proposed »');
check($mn !== null && strpos(json_encode($mn['ref']), 'confidentiel') === false && strpos(json_encode($mn['ref']), 'privé') === false,
    'ourimpact_memory_add : le texte du souvenir n’apparaît jamais dans la notification (ref = identifiants seulement)');

$r = req($C, 'ourimpact_goal_add', ['space' => $spaceAC, 'title' => 'Objectif commun']);
check($r['code'] === 200, 'ourimpact_goal_add : créé');
$goalId = $r['id'];
$r = req($A, 'notify_list');
check(notifKind($r['items'], 'ourimpact.goal_updated') !== null, 'ourimpact_goal_add : Amina reçoit « goal_updated »');

$r = req($A, 'ourimpact_goal_done', ['id' => $goalId]);
check($r['code'] === 200, 'ourimpact_goal_done : marqué');
$r = req($C, 'notify_list');
$gDone = null;
foreach ($r['items'] as $x) if ($x['kind'] === 'ourimpact.goal_updated' && ($x['ref']['status'] ?? '') === 'active') { $gDone = $x; break; }
check($gDone !== null, 'ourimpact_goal_done : Chaima reçoit « goal_updated » (status=active, Amina seule a validé)');

$r = req($C, 'ourimpact_message_send', ['space' => $spaceAC, 'text' => 'Message privé entre nous.']);
check($r['code'] === 200, 'ourimpact_message_send : envoyé');
$r = req($A, 'notify_list');
$mg = notifKind($r['items'], 'ourimpact.message_received');
check($mg !== null, 'ourimpact_message_send : Amina reçoit « message_received »');
check($mg !== null && strpos(json_encode($mg['ref']), 'privé entre nous') === false,
    'ourimpact_message_send : le texte du message n’apparaît jamais dans la notification');

$r = req($A, 'ourimpact_leave', ['space' => $spaceAC]);
check($r['code'] === 200, 'ourimpact_leave : espace fermé');
$r = req($C, 'notify_list');
check(notifKind($r['items'], 'ourimpact.space_closed') !== null, 'ourimpact_leave : Chaima reçoit « space_closed »');

/* --------------------------------------------------------------------------------- refus Our Impact */

$sidBD = completedDuoSession($B, $D, $kPack);
$r = req($B, 'ourimpact_propose', ['session' => $sidBD]);
$spaceBD = $r['space']['id'];
req($D, 'ourimpact_decline', ['space' => $spaceBD]);
$r = req($B, 'notify_list');
check(notifKind($r['items'], 'ourimpact.space_declined') !== null, 'ourimpact_decline : Yacine reçoit « space_declined »');

/* ---------------------------------------------- blocage : jamais de notification vers la personne bloquée,
 * dans aucun sens, même si l’action (ici duo_cancel) réussit par ailleurs */

$r = req($B, 'duo_create', ['mode' => 'how_well_do_you_know_me', 'play_mode' => 'async', 'pack_id' => $kPack]);
$sidBC = $r['session']['id'];
$r = req($B, 'duo_invite_internal', ['session' => $sidBC, 'target_uid' => $C['id']]);
req($C, 'duo_accept', ['invite_id' => $r['invite_id']]);
$db->prepare('INSERT INTO blocks (uid, target, created) VALUES (?, ?, ?)')->execute([$B['id'], $C['id'], time()]);
$r = req($B, 'duo_cancel', ['session' => $sidBC]);
check($r['code'] === 200, 'blocage : duo_cancel réussit malgré le blocage (l’action elle-même n’est pas refusée)');
$cnt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE uid = ? AND kind = 'duo.session_canceled' AND dedupe_key = ?");
$cnt->execute([$C['id'], 'session:' . $sidBC . ':canceled']);
check((int) $cnt->fetchColumn() === 0, 'blocage : Chaima (bloquée par Yacine) ne reçoit aucune notification « session_canceled »');
$cnt->closeCursor();
$db->prepare('DELETE FROM blocks WHERE uid = ? AND target = ?')->execute([$B['id'], $C['id']]);

/* --------------------------------------------------------------------------------------- notify_mute */

$r = req($D, 'notify_prefs', ['mute' => ['duo.invitation_received']]);
check($r['code'] === 200 && in_array('duo.invitation_received', $r['mute'] ?? [], true), 'notify_prefs : coupure de « invitation_received » enregistrée');

// Djamel a déjà reçu une « invitation_received » plus haut (sidAD, avant la coupure) : on compare un
// compteur avant/après la nouvelle invitation, pas un total absolu, pour isoler l'effet de la coupure.
$cnt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE uid = ? AND kind = 'duo.invitation_received'");
$cnt->execute([$D['id']]);
$before = (int) $cnt->fetchColumn();
$cnt->closeCursor();
$r = req($A, 'duo_create', ['mode' => 'how_well_do_you_know_me', 'play_mode' => 'async', 'pack_id' => $kPack]);
$sidAD2 = $r['session']['id'];
req($A, 'duo_invite_internal', ['session' => $sidAD2, 'target_uid' => $D['id']]);
$cnt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE uid = ? AND kind = 'duo.invitation_received'");
$cnt->execute([$D['id']]);
check((int) $cnt->fetchColumn() === $before, 'notify_mute : Djamel (type coupé) ne reçoit aucune nouvelle « invitation_received »');
$cnt->closeCursor();

$r = req($D, 'notify_prefs', ['mute' => []]);
check($r['code'] === 200 && ($r['mute'] ?? ['x']) === [], 'notify_prefs : la liste de coupure peut être vidée (remplacement complet, pas un ajout)');

/* ------------------------------------------- quiet_start/quiet_end : mise à jour partielle (pas de reset) */

$r = req($D, 'notify_prefs', ['quiet_start' => 1320, 'quiet_end' => 420]);
check($r['code'] === 200 && ($r['quiet_start'] ?? null) === 1320 && ($r['quiet_end'] ?? null) === 420, 'notify_prefs : heures de silence enregistrées');
// Un POST qui ne touche que « mute » ne doit jamais remettre les heures calmes à -1 par absence des deux clés.
$r = req($D, 'notify_prefs', ['mute' => ['duo.invitation_received']]);
check(($r['quiet_start'] ?? null) === 1320 && ($r['quiet_end'] ?? null) === 420, 'notify_prefs : un POST qui ne porte que sur « mute » préserve les heures de silence déjà enregistrées');
$r = req($D, 'notify_prefs', ['mute' => []]);
check(($r['quiet_start'] ?? null) === 1320 && ($r['quiet_end'] ?? null) === 420, 'notify_prefs : vider « mute » préserve toujours les heures de silence');
// Changer une seule des deux bornes préserve l'autre (pas de reset implicite de celle non envoyée).
$r = req($D, 'notify_prefs', ['quiet_start' => 60]);
check(($r['quiet_start'] ?? null) === 60 && ($r['quiet_end'] ?? null) === 420, 'notify_prefs : changer quiet_start seul préserve quiet_end');
$r = req($D, 'notify_prefs', ['quiet_start' => -1, 'quiet_end' => -1]);
check(($r['quiet_start'] ?? null) === -1 && ($r['quiet_end'] ?? null) === -1, 'notify_prefs : désactivation explicite des heures de silence (les deux à -1) acceptée');

/* --------------------------------------------------------------------------------- validations, « all » */

$r = req($A, 'notify_prefs', ['quiet_start' => 2000, 'quiet_end' => 100]);
check($r['code'] === 400, 'notify_prefs : heure de silence hors plage (0-1439) refusée');

$r = req($A, 'notify_mark_read', ['all' => true]);
check(!empty($r['ok']), 'notify_mark_read : marquage global accepté');
$r = req($A, 'notify_list');
check(($r['unread'] ?? -1) === 0, 'notify_mark_read (all) : plus aucune notification non lue pour Amina');

if ($pid2) { shell_exec("kill $pid2 2>/dev/null"); }

echo "\n$pass vérifications réussies, " . count($failed) . " en échec\n";
exit($failed ? 1 : 0);
