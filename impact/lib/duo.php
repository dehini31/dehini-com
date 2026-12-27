<?php
/**
 * « Between Us » (docs/impact-2.2.0-spec.md § 2-3) : invitations (internes, externes, invité navigateur),
 * sessions à deux (direct, asynchrone, un seul téléphone — ce dernier est une différence d'interface
 * client ; le serveur traite les trois modes de la même façon) et réponses. Chargé par api.php pour les
 * actions duo_*, après ses outils (session, CSRF, token(), start_session(), require_user()…) ; pas de
 * point d'entrée propre. Comme lib/library.php : ne dépend jamais de lib/play.php (ordre de chargement).
 *
 * Confidentialité (§ 2) : une réponse n'est jamais exposée avant que les deux rôles aient verrouillé la
 * leur pour ce rang — duo_reveal_ready() est recalculée à chaque lecture, jamais mémorisée, et
 * duo_question_for() n'inclut la réponse du partenaire que lorsqu'elle est vraie.
 *
 * 2.4.0 — parcours synchronisé (duo_sessions.flow = 1, migration v16) : les deux avancent ensemble sur un
 * rang commun (duo_sessions.cur_ord, seule autorité). Rang N : chacun répond, passe ou garde sa réponse
 * privée (verrou) ; quand les deux ont verrouillé N, N est révélé ; chacun confirme « prêt » (duo_ready) ;
 * le second « prêt » fait passer les deux à N+1 une seule fois (ou termine la session au dernier rang), dans
 * une transaction BEGIN IMMEDIATE. Une réponse hors rang est refusée (not_current), « prêt » avant les deux
 * verrous aussi (not_revealed). Présence et saisie (duo_ping) : éphémères, jamais de texte ni de longueur.
 * Les sessions existantes (flow 0) gardent exactement l'ancien comportement. Un client qui ne déclare pas le
 * protocole 2 (en-tête X-Impact-Duo: 2, envoyé par l'application 2.4.0 et par go.php) reçoit 426
 * « update_required » sur une session synchronisée : une application 2.3.0 ne peut jamais contourner les
 * barrières de rang ni de « prêt » (docs/impact-2.4.0-contrat.md).
 */
declare(strict_types=1);

require_once __DIR__.'/baynana.php';
const DUO_MODES = ['impact_compare', 'impact_guess'];
const DUO_PLAY_MODES = ['direct', 'async', 'single_phone'];
const DUO_INVITE_DAYS = 7;
const DUO_MIN_AGE = 16; // alignée sur SOCIAL_MIN_AGE (lib/play.php) : même règle produit, pas de copie qui diverge.
/** 2.4.0 : réactions privées autorisées après une révélation (une par personne et par rang, jamais de compteur). */
const DUO_REACTIONS = ['❤️', '😊', '🤗', '😮', '👏'];
/** Indicateur « écrit sa réponse » : expire DUO_TYPING_TTL s après le dernier signal réel du champ. */
const DUO_TYPING_TTL = 12;
/** Présence : « en ligne » si un signal de premier plan (duo_ping) date de moins de DUO_PRESENCE_TTL s ;
 * « hors ligne » si la personne a déjà envoyé un signal mais plus depuis ; « inconnue » si jamais aucun. */
const DUO_PRESENCE_TTL = 45;

/** Protocole déclaré par le client : 2 = comprend le parcours synchronisé (application 2.4.0, go.php). */
function duo_client_proto(): int
{
    return (int) ($_SERVER['HTTP_X_IMPACT_DUO'] ?? 0);
}

/** Session synchronisée ouverte par un client qui ne la comprend pas (application 2.3.0) : refus explicite,
 * jamais une lecture ni une écriture qui contournerait le rang commun ou les « prêts ». */
function duo_require_proto(array $session): void
{
    if ((int) ($session['flow'] ?? 0) >= 1 && duo_client_proto() < 2) fail('update_required', 426);
}

/** Annule la transaction ouverte (BEGIN IMMEDIATE) puis répond par une erreur métier. */
function duo_tx_fail(PDO $pdo, string $code, int $http): void
{
    $pdo->exec('ROLLBACK');
    fail($code, $http);
}

/** uids ayant verrouillé une réponse (ou un « passer ») au rang $ord, en clés. */
function duo_locked_uids(PDO $pdo, int $sessionId, int $ord): array
{
    $s = $pdo->prepare('SELECT DISTINCT uid FROM duo_answers WHERE session_id = ? AND ord = ? AND locked = 1');
    $s->execute([$sessionId, $ord]);
    return array_fill_keys(array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN)), true);
}

/** uids ayant confirmé « prêt » au rang $ord, en clés. */
function duo_ready_uids(PDO $pdo, int $sessionId, int $ord): array
{
    $s = $pdo->prepare('SELECT uid FROM duo_ready WHERE session_id = ? AND ord = ?');
    $s->execute([$sessionId, $ord]);
    return array_fill_keys(array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN)), true);
}

function duo_total(PDO $pdo, int $sessionId): int
{
    $s = $pdo->prepare('SELECT COUNT(*) FROM duo_questions WHERE session_id = ?');
    $s->execute([$sessionId]);
    return (int) $s->fetchColumn();
}

function duo_user_name(PDO $pdo, int $uid): string
{
    $s = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $s->execute([$uid]);
    return (string) $s->fetchColumn();
}

// Copie locale de lib/play.php::fail_fields() — duo.php ne doit pas dépendre de play.php (chargement conditionnel).
function duo_fail_fields(array $fields): void
{
    out(['error' => 'invalid', 'fields' => (object) $fields], 400);
}

function duo_route(string $action, bool $isPost, array $b): void
{
    $pdo = db();
    if (!IMPACT_BETWEEN_US_ENABLED) fail('disabled', 404);

    // Deux actions n'exigent pas de compte connecté : rejoindre en invité, et consulter son propre statut
    // d'invitation avant de se décider (le serveur ne révèle jamais le contenu de la session avant accord).
    if ($action === 'duo_guest_join') { duo_guest_join($pdo, $b); return; }
    if ($action === 'duo_invite_peek') { duo_invite_peek($pdo); return; }

    $u = require_user();
    $uid = (int) $u['id'];

    switch ($action) {
        case 'duo_create':      duo_create($pdo, $uid, $b); break;
        case 'duo_my':           duo_my($pdo, $uid); break;
        case 'duo_invite_internal':  duo_invite_internal($pdo, $uid, $b); break;
        case 'duo_invite_external':  duo_invite_external($pdo, $uid, $b); break;
        case 'duo_invite_revoke':    duo_invite_revoke($pdo, $uid, $b); break;
        case 'duo_invites_pending':  duo_invites_pending($pdo, $uid); break;
        case 'duo_accept':       duo_accept($pdo, $uid, $b); break;
        case 'duo_decline':      duo_decline($pdo, $uid, $b); break;
        case 'duo_state':        duo_state_action($pdo, $uid); break;
        case 'duo_answer':       duo_answer($pdo, $uid, $b); break;
        case 'duo_skip':         duo_skip($pdo, $uid, $b); break;
        case 'duo_cancel':       duo_cancel($pdo, $uid, $b); break;
        // 2.5.1 — supprimer pour tous (hôte) / retirer de mon historique (participant)
        case 'duo_delete':       duo_delete($pdo, $uid, $b); break;
        case 'duo_hide':         duo_hide($pdo, $uid, $b); break;
        // 2.5.1 — conversation du binôme (texte ; la voix passe par media_voice_*), hors règles de révélation
        case 'duo_msgs':         duo_msgs($pdo, $uid); break;
        case 'duo_msg_send':     duo_msg_send($pdo, $uid, $b); break;
        case 'duo_msg_delete':   duo_msg_delete($pdo, $uid, $b); break;
        case 'duo_partner_block':
        case 'duo_partner_report':
            if (!$isPost) fail('generic',405);
            duo_partner_safety($pdo,$uid,$b,$action==='duo_partner_block');
            break;
        // 2.4.0 — parcours synchronisé (flow 1)
        case 'duo_ready':        duo_ready_action($pdo, $uid, $b); break;
        case 'duo_react':        duo_react($pdo, $uid, $b); break;
        case 'duo_ping':         duo_ping($pdo, $uid, $b); break;
        default: fail('unknown', 404);
    }
}

/* -------------------------------------------------------------------------- utilitaires */

function duo_code(): string
{
    do {
        $code = strtoupper(substr(bin2hex(random_bytes(6)), 0, 8));
        $s = db()->prepare('SELECT 1 FROM duo_sessions WHERE code = ?');
        $s->execute([$code]);
    } while ($s->fetchColumn());
    return $code;
}

/** Session trouvée par identifiant ou code ; sinon fail('not_found'). */
function duo_find(PDO $pdo, $idOrCode): array
{
    $s = is_numeric($idOrCode)
        // 2.5.1 : une session supprimée par son hôte (deleted) n'existe plus pour personne (notes vocales comprises).
        ? $pdo->prepare('SELECT * FROM duo_sessions WHERE id = ? AND deleted = 0')
        : $pdo->prepare('SELECT * FROM duo_sessions WHERE code = ? AND deleted = 0');
    $s->execute([$idOrCode]);
    $row = $s->fetch();
    if (!$row) fail('not_found', 404);
    return $row;
}

/** Rôle ('A'/'B') du compte dans cette session, ou null s'il n'y participe pas. */
function duo_role(PDO $pdo, int $sessionId, int $uid): ?string
{
    $s = $pdo->prepare('SELECT role FROM duo_participants WHERE session_id = ? AND uid = ?');
    $s->execute([$sessionId, $uid]);
    $r = $s->fetchColumn();
    return $r !== false ? (string) $r : null;
}

/** Appelle fail('auth', 403) si $uid ne participe pas à la session ; renvoie son rôle. */
function duo_require_participant(PDO $pdo, int $sessionId, int $uid): string
{
    $role = duo_role($pdo, $sessionId, $uid);
    if ($role === null) fail('auth', 403);
    return $role;
}

/** uid du partenaire (l'autre rôle), ou 0 si pas encore rejoint. */
function duo_partner_uid(PDO $pdo, int $sessionId, string $role): int
{
    $other = $role === 'A' ? 'B' : 'A';
    $s = $pdo->prepare('SELECT uid FROM duo_participants WHERE session_id = ? AND role = ?');
    $s->execute([$sessionId, $other]);
    return (int) $s->fetchColumn();
}

/** $a et $b se sont bloqués, dans un sens ou l'autre. */
function duo_blocked(PDO $pdo, int $a, int $b): bool
{
    if (!$a || !$b) return false;
    $s = $pdo->prepare('SELECT 1 FROM blocks WHERE (uid = ? AND target = ?) OR (uid = ? AND target = ?)');
    $s->execute([$a, $b, $b, $a]);
    return (bool) $s->fetchColumn();
}

/** Fait passer la session à « canceled » si les deux participants se sont bloqués (toute direction) —
 * auto-guérison, même principe que duo_release_if_no_pending_invite : un blocage doit être effectif
 * partout, y compris pour reprendre une session déjà en cours (§ 7, « blocage effectif dans toutes les
 * fonctionnalités »). N'agit que sur une session encore active ; ne touche jamais une session déjà
 * terminée (completed/canceled). */
function duo_release_if_blocked(PDO $pdo, int $sessionId, int $uid, int $partnerUid): void
{
    if (!$partnerUid || !duo_blocked($pdo, $uid, $partnerUid)) return;
    $pdo->prepare("UPDATE duo_sessions SET status = 'canceled', ended_at = ?, updated = ? WHERE id = ? AND status IN ('invited', 'in_progress')")
        ->execute([time(), time(), $sessionId]);
}

/** Date de naissance « AAAA-MM-JJ » réelle et âge >= DUO_MIN_AGE (même règle que lib/play.php, appliquée
 * ici indépendamment : fichier sans dépendance sur lib/play.php, voir l'en-tête du fichier). */
function duo_age_ok(string $birthDate): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $birthDate, $m) || (int) $m[1] < 1900 || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return false;
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
    if (!$d || $d > new DateTimeImmutable('today')) return false;
    $age = (new DateTimeImmutable('today'))->diff($d)->y;
    return $age >= DUO_MIN_AGE;
}

/**
 * Compose les questions d'une session (instantané figé, jamais modifié après coup) depuis un pack ou une
 * liste de modèles choisis par l'hôte (« composition personnalisée », § 2). $mode = 'mixed' exige une
 * liste explicite (un pack est toujours à une seule expérience).
 */
function duo_build_questions(PDO $pdo, string $mode, ?int $packId, array $templateIds): array
{
    $templates = [];
    if ($packId !== null) {
        if ($mode === 'mixed') fail('invalid', 400);
        $s = $pdo->prepare("SELECT id, mode FROM lib_packs WHERE id = ? AND status = 'published'");
        $s->execute([$packId]);
        $pack = $s->fetch();
        if (!$pack || $pack['mode'] !== $mode) fail('not_found', 404);
        $s = $pdo->prepare('SELECT template_id FROM lib_pack_items WHERE pack_id = ? ORDER BY ord');
        $s->execute([$packId]);
        $templateIds = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    }
    if (!$templateIds) fail('invalid', 400);
    $questions = [];
    foreach ($templateIds as $tid) {
        $s = $pdo->prepare("SELECT id, mode FROM lib_templates WHERE id = ? AND status = 'published'");
        $s->execute([(int) $tid]);
        $t = $s->fetch();
        if (!$t) fail('not_found', 404);
        if ($mode !== 'mixed' && $t['mode'] !== $mode) fail('invalid', 400);
        // Dernière version PUBLIÉE (jamais un brouillon admin) : même règle que lib_latest_version() dans
        // library.php, dupliquée ici par isolation (duo.php ne dépend jamais de library.php).
        $v = $pdo->prepare("SELECT id FROM lib_versions WHERE template_id = ? AND status = 'published' ORDER BY version DESC LIMIT 1");
        $v->execute([(int) $t['id']]);
        $versionId = (int) $v->fetchColumn();
        if (!$versionId) fail('not_found', 404);
        $questions[] = [(int) $t['id'], $versionId];
    }
    return $questions;
}

/* ------------------------------------------------------------------------- création */

function duo_create(PDO $pdo, int $uid, array $b): void
{
    $mode = (string) ($b['mode'] ?? '');
    $playMode = (string) ($b['play_mode'] ?? '');
    if (!in_array($mode, DUO_MODES, true)) duo_fail_fields(['mode' => 'Expérience invalide.']);
    if (!in_array($playMode, DUO_PLAY_MODES, true)) duo_fail_fields(['play_mode' => 'Mode de jeu invalide.']);
    if (!IMPACT_DUO_SYNC_ENABLED || duo_client_proto() < 2 || $playMode !== 'async') fail('invalid', 400);
    $sizes = BAY_PACKS[$mode];
    $packId = !empty($b['random']) ? array_rand($sizes) : (int)($b['pack_id'] ?? 0);
    if (!isset($sizes[$packId]) || !empty($b['template_ids'])) fail('invalid', 400);
    $pool = bay_draw($mode, $sizes[$packId]);
    $noRepeat = 0; // A fresh draw without replacement for each journey.
    $relation = str_clean((string) ($b['relation'] ?? ''), 40);
    $lang = impact_lang((string) ($b['lang'] ?? 'fr'));
    $now = time();
    // 2.4.0 : parcours synchronisé pour un client qui le comprend (sauf suspension IMPACT_DUO_SYNC_ENABLED) ;
    // une application 2.3.0 continue de créer des sessions historiques, qu'elle sait jouer.
    $flow = IMPACT_DUO_SYNC_ENABLED && duo_client_proto() >= 2 ? 1 : 0;

    $pdo->beginTransaction();
    $questions = bay_snapshot($pdo, $mode, $pool);
    $pdo->prepare('INSERT INTO duo_sessions (code, host_uid, mode, play_mode, relation, lang, status, created, updated, no_repeat, flow) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([duo_code(), $uid, $mode, $playMode, $relation, $lang, 'draft', $now, $now, $noRepeat, $flow]);
    $sessionId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO duo_participants (session_id, role, uid, joined) VALUES (?, ?, ?, ?)')->execute([$sessionId, 'A', $uid, $now]);
    $ord = 1;
    $ins = $pdo->prepare('INSERT INTO duo_questions (session_id, ord, template_id, version_id) VALUES (?, ?, ?, ?)');
    foreach ($questions as [$templateId, $versionId]) $ins->execute([$sessionId, $ord++, $templateId, $versionId]);
    $pdo->commit();

    ok(['session' => duo_session_public($pdo, $sessionId, $uid)]);
}

function duo_my(PDO $pdo, int $uid): void
{
    $s = $pdo->prepare('
        SELECT s.id FROM duo_sessions s JOIN duo_participants p ON p.session_id = s.id
        WHERE p.uid = ? AND s.mode IN (\'impact_compare\',\'impact_guess\',\'impact_letters\') AND s.status NOT IN (\'canceled\', \'declined\', \'expired\') AND s.deleted = 0
          AND s.id NOT IN (SELECT ref FROM user_hidden WHERE uid = p.uid AND kind = \'duo\')
        ORDER BY s.updated DESC LIMIT 50
    ');
    $s->execute([$uid]);
    $items = array_map(fn($id) => duo_session_public($pdo, (int) $id, $uid), $s->fetchAll(PDO::FETCH_COLUMN));
    ok(['items' => $items]);
}

/* ---------------------------------------------------------------------- invitations */

/** Une session « invited » sans invitation interne/externe encore valable (révoquée, refusée, ou
 * simplement expirée faute d'action) redevient « draft » : l'hôte doit toujours pouvoir réinviter sans
 * être bloqué indéfiniment par une invitation morte. Appelée avant chaque nouvelle invitation et après
 * toute action qui peut faire disparaître la dernière invitation en attente (revoke, decline). */
function duo_release_if_no_pending_invite(PDO $pdo, int $sessionId): void
{
    $s = $pdo->prepare("SELECT 1 FROM duo_sessions WHERE id = ? AND status = 'invited'");
    $s->execute([$sessionId]);
    if (!$s->fetchColumn()) return;
    $s = $pdo->prepare("SELECT 1 FROM duo_invites WHERE session_id = ? AND status = 'pending' AND expires_at > ?");
    $s->execute([$sessionId, time()]);
    if (!$s->fetchColumn()) {
        $pdo->prepare("UPDATE duo_sessions SET status = 'draft', updated = ? WHERE id = ?")->execute([time(), $sessionId]);
    }
}

function duo_invite_internal(PDO $pdo, int $uid, array $b): void
{
    $session = duo_find($pdo, $b['session'] ?? 0);
    if (!isset(BAY_PACKS[$session['mode']])) fail('session_closed', 409);
    if ((int) $session['host_uid'] !== $uid) fail('auth', 403);
    duo_release_if_no_pending_invite($pdo, (int) $session['id']);
    $session = duo_find($pdo, $session['id']);
    if ($session['status'] !== 'draft') fail('invalid', 400);
    $target = (int) ($b['target_uid'] ?? 0);
    if (!$target || $target === $uid) duo_fail_fields(['target_uid' => 'Destinataire invalide.']);
    $s = $pdo->prepare('SELECT 1 FROM users WHERE id = ?');
    $s->execute([$target]);
    if (!$s->fetchColumn()) fail('not_found', 404);
    if (duo_blocked($pdo, $uid, $target)) fail('blocked', 403);

    $now = time();
    $pdo->prepare('INSERT INTO duo_invites (session_id, kind, target_uid, status, expires_at, created) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$session['id'], 'internal', $target, 'pending', $now + DUO_INVITE_DAYS * 86400, $now]);
    $inviteId = (int) $pdo->lastInsertId();
    $pdo->prepare("UPDATE duo_sessions SET status = 'invited', updated = ? WHERE id = ?")->execute([$now, $session['id']]);
    $s = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $s->execute([$uid]);
    notify($pdo, $target, 'duo.invitation_received', ['actor' => (string) $s->fetchColumn(), 'mode' => $session['mode'], 'session_id' => (int) $session['id']], 'invite:' . $inviteId, $uid);
    ok(['invite_id' => $inviteId]);
}

function duo_invite_external(PDO $pdo, int $uid, array $b): void
{
    $session = duo_find($pdo, $b['session'] ?? 0);
    if (!isset(BAY_PACKS[$session['mode']])) fail('session_closed', 409);
    if ((int) $session['host_uid'] !== $uid) fail('auth', 403);
    duo_release_if_no_pending_invite($pdo, (int) $session['id']);
    $session = duo_find($pdo, $session['id']);
    if ($session['status'] !== 'draft') fail('invalid', 400);

    $raw = token(20);
    $now = time();
    $exp = $now + DUO_INVITE_DAYS * 86400;
    $pdo->prepare('INSERT INTO duo_invites (session_id, kind, token_hash, status, expires_at, created) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$session['id'], 'external', hash('sha256', $raw), 'pending', $exp, $now]);
    $pdo->prepare("UPDATE duo_sessions SET status = 'invited', updated = ? WHERE id = ?")->execute([$now, $session['id']]);
    ok(['token' => $raw, 'link' => site_url() . 'go.php?duo=' . $raw, 'expires_at' => $exp]);
}

function duo_invite_revoke(PDO $pdo, int $uid, array $b): void
{
    $id = (int) ($b['invite_id'] ?? 0);
    $s = $pdo->prepare('SELECT i.*, s.host_uid FROM duo_invites i JOIN duo_sessions s ON s.id = i.session_id WHERE i.id = ?');
    $s->execute([$id]);
    $inv = $s->fetch();
    if (!$inv) fail('not_found', 404);
    if ((int) $inv['host_uid'] !== $uid) fail('auth', 403);
    $pdo->prepare("UPDATE duo_invites SET status = 'revoked' WHERE id = ? AND status = 'pending'")->execute([$id]);
    duo_release_if_no_pending_invite($pdo, (int) $inv['session_id']);
    if ($inv['kind'] === 'internal' && (int) $inv['target_uid']) {
        $sess = duo_find($pdo, (int) $inv['session_id']);
        $s = $pdo->prepare('SELECT name FROM users WHERE id = ?');
        $s->execute([$uid]);
        notify($pdo, (int) $inv['target_uid'], 'duo.invitation_revoked', ['actor' => (string) $s->fetchColumn(), 'mode' => $sess['mode'], 'session_id' => (int) $inv['session_id']], 'invite:' . $id . ':revoked', $uid);
    }
    ok();
}

/** Trouve une invitation valide par son jeton (jamais par énumération d'identifiant). */
function duo_invite_by_token(PDO $pdo, string $token): ?array
{
    rate('duo_token', 30, 60);
    $s = $pdo->prepare('SELECT * FROM duo_invites WHERE token_hash = ?');
    $s->execute([hash('sha256', $token)]);
    $inv = $s->fetch();
    if (!$inv) return null;
    $pdo->prepare('UPDATE duo_invites SET attempts = attempts + 1 WHERE id = ?')->execute([$inv['id']]);
    if ($inv['status'] !== 'pending' || (int) $inv['expires_at'] < time()) return null;
    return $inv;
}

/**
 * Jeton inutilisable : l'erreur la plus précise possible (2.3.0) au lieu d'un « introuvable » unique.
 * invite_used = déjà acceptée ; invite_closed = refusée ou retirée par l'hôte ; not_found = inconnue ou expirée.
 */
function duo_invite_fail(PDO $pdo, string $token): void
{
    $s = $pdo->prepare('SELECT status FROM duo_invites WHERE token_hash = ?');
    $s->execute([hash('sha256', $token)]);
    $st = (string) $s->fetchColumn();
    if ($st === 'accepted') fail('invite_used', 410);
    if ($st === 'declined' || $st === 'revoked') fail('invite_closed', 410);
    fail('not_found', 404);
}

/** Aperçu minimal avant de rejoindre (mode, langue) — jamais le contenu des questions ni un compte. */
function duo_invite_peek(PDO $pdo): void
{
    $token = (string) ($_GET['token'] ?? '');
    if ($token === '') fail('invalid', 400);
    $inv = duo_invite_by_token($pdo, $token);
    if (!$inv) duo_invite_fail($pdo, $token);
    $session = duo_find($pdo, $inv['session_id']);
    if (!isset(BAY_PACKS[$session['mode']])) fail('session_closed', 409);
    // own = la personne connectée est l'hôte : l'interface dit « c'est votre invitation » au lieu de proposer de la rejoindre.
    $me = current_user();
    ok(['mode' => $session['mode'], 'play_mode' => $session['play_mode'], 'lang' => $session['lang'], 'kind' => $inv['kind'],
        'own' => $me !== null && (int) $me['id'] === (int) $session['host_uid'],
        // 2.4.0 : prénom de la personne qui invite (déjà affiché dans une invitation interne) et type de parcours.
        'host_name' => duo_user_name($pdo, (int) $session['host_uid']), 'flow' => (int) ($session['flow'] ?? 0)]);
}

/** Invitations internes en attente adressées à mon compte (jamais le contenu des questions avant accord). */
function duo_invites_pending(PDO $pdo, int $uid): void
{
    $s = $pdo->prepare("
        SELECT i.id AS invite_id, s.id AS session_id, s.code, s.mode, s.play_mode, s.relation, s.lang, u.name AS host_name
        FROM duo_invites i JOIN duo_sessions s ON s.id = i.session_id JOIN users u ON u.id = s.host_uid
        WHERE s.mode IN ('impact_compare','impact_guess','impact_letters') AND i.kind = 'internal' AND i.target_uid = ? AND i.status = 'pending' AND i.expires_at > ?
        ORDER BY i.created DESC
    ");
    $s->execute([$uid, time()]);
    ok(['items' => array_map(fn($r) => [
        'invite_id' => (int) $r['invite_id'], 'session_id' => (int) $r['session_id'], 'code' => $r['code'],
        'mode' => $r['mode'], 'play_mode' => $r['play_mode'], 'relation' => $r['relation'], 'lang' => $r['lang'], 'host_name' => $r['host_name'],
    ], $s->fetchAll())]);
}

/** Invitation interne en attente adressée à $uid, trouvée par son identifiant (jamais par énumération libre :
 * seule celle dont target_uid == $uid est renvoyée). */
function duo_internal_invite_for(PDO $pdo, int $inviteId, int $uid): ?array
{
    $s = $pdo->prepare("SELECT * FROM duo_invites WHERE id = ? AND kind = 'internal' AND target_uid = ?");
    $s->execute([$inviteId, $uid]);
    $inv = $s->fetch();
    if (!$inv || $inv['status'] !== 'pending' || (int) $inv['expires_at'] < time()) return null;
    return $inv ?: null;
}

/** duo_accept prend soit {invite_id} (invitation interne, le compte connecté est le destinataire), soit
 * {token} (lien externe, accepté en étant déjà connecté plutôt qu'en invité). */
function duo_accept(PDO $pdo, int $uid, array $b): void
{
    if (isset($b['invite_id'])) {
        $inv = duo_internal_invite_for($pdo, (int) $b['invite_id'], $uid);
    } else {
        $inv = duo_invite_by_token($pdo, (string) ($b['token'] ?? ''));
        if ($inv && $inv['kind'] === 'internal' && (int) $inv['target_uid'] !== $uid) fail('auth', 403);
        if (!$inv) duo_invite_fail($pdo, (string) ($b['token'] ?? ''));
    }
    if (!$inv) fail('not_found', 404);
    duo_join_session($pdo, (int) $inv['id'], (int) $inv['session_id'], $uid);
    // notify() (invitation_accepted/session_started) : câblé dans duo_join_session, commun à duo_accept et
    // duo_guest_join, pas ici.
    ok(['session' => duo_session_public($pdo, (int) $inv['session_id'], $uid)]);
}

function duo_decline(PDO $pdo, int $uid, array $b): void
{
    if (isset($b['invite_id'])) {
        $inv = duo_internal_invite_for($pdo, (int) $b['invite_id'], $uid);
    } else {
        $inv = duo_invite_by_token($pdo, (string) ($b['token'] ?? ''));
    }
    if (!$inv) fail('not_found', 404);
    $pdo->prepare("UPDATE duo_invites SET status = 'declined', used_at = ? WHERE id = ?")->execute([time(), $inv['id']]);
    duo_release_if_no_pending_invite($pdo, (int) $inv['session_id']);
    // Notifie l'hôte quel que soit le type d'invitation (interne ou lien externe) : seul $uid (toujours un
    // compte connecté, require_user() dans duo_route()) manquait d'être notifié côté lien externe avant ce
    // correctif ; on ne saute que l'auto-refus en théorie impossible (l'hôte déclinerait sa propre session).
    $sess = duo_find($pdo, (int) $inv['session_id']);
    if ((int) $sess['host_uid'] !== $uid) {
        $s = $pdo->prepare('SELECT name FROM users WHERE id = ?');
        $s->execute([$uid]);
        notify($pdo, (int) $sess['host_uid'], 'duo.invitation_declined', ['actor' => (string) $s->fetchColumn(), 'mode' => $sess['mode'], 'session_id' => (int) $inv['session_id']], 'invite:' . $inv['id'] . ':declined', $uid);
    }
    ok();
}

/** Crée un compte invité minimal (pseudonyme, pas d'email réel) puis rejoint la session, en une fois. */
function duo_guest_join(PDO $pdo, array $b): void
{
    $token = (string) ($b['token'] ?? '');
    $inv = duo_invite_by_token($pdo, $token);
    if (!$inv) duo_invite_fail($pdo, $token);
    if ($inv['kind'] !== 'external') fail('not_found', 404);
    if (empty($b['terms'])) duo_fail_fields(['terms' => 'Acceptation des conditions requise.']);
    $birth = (string) ($b['birth_date'] ?? '');
    if (!duo_age_ok($birth)) duo_fail_fields(['birth_date' => 'Âge minimal non atteint ou date invalide.']);
    $pseudo = str_clean((string) ($b['pseudonym'] ?? ''), 40);
    if ($pseudo === '') duo_fail_fields(['pseudonym' => 'Pseudonyme requis.']);

    $session = duo_find($pdo, $inv['session_id']);
    if (!isset(BAY_PACKS[$session['mode']])) fail('session_closed', 409);
    // Vérifié avant de créer le compte invité (jamais après) : si l'hôte a annulé ou que la session a déjà
    // été rejointe entre l'aperçu et la validation du formulaire, ne pas laisser un compte invité orphelin
    // derrière un échec qui arriverait plus tard dans duo_join_session (qui refait ce contrôle, pour la
    // course concurrente résiduelle, mais ne doit jamais être le seul endroit où il est fait).
    if ($session['status'] !== 'invited') fail('session_closed', 409);
    duo_require_proto($session); // avant de créer le compte invité, jamais après
    $email = 'guest-' . bin2hex(random_bytes(12)) . '@invite.local';
    $now = time();
    $pdo->prepare('INSERT INTO users (email, name, pass, lang, created, verified, utoken, guest) VALUES (?, ?, ?, ?, ?, 0, ?, 1)')
        ->execute([$email, $pseudo, '', impact_lang((string) ($b['lang'] ?? $session['lang'])), $now, token(16)]);
    $uid = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO profiles (uid, birth_date, updated) VALUES (?, ?, ?)')->execute([$uid, $birth, $now]);

    duo_join_session($pdo, (int) $inv['id'], (int) $inv['session_id'], $uid);
    $csrf = start_session($uid);
    $s = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $s->execute([$uid]);
    signed_in($s->fetch(), $csrf);
}

/** Partagé par duo_accept et duo_guest_join : fixe le rôle B et démarre la session. */
function duo_join_session(PDO $pdo, int $inviteId, int $sessionId, int $uid): void
{
    $session = duo_find($pdo, $sessionId);
    if (!isset(BAY_PACKS[$session['mode']])) fail('session_closed', 409);
    // La session doit toujours être « invited » pour être rejointe : sans ce garde-fou, une invitation
    // restée « pending » après une annulation (duo_cancel, avant son propre correctif ci-dessous) ranimait
    // une session fermée (repasse en in_progress) et déclenchait de fausses notifications côté hôte (§ 8,
    // « aucune fausse notification »). Jamais non plus pour une session déjà en cours ou déjà terminée.
    $hostUid = (int) $session['host_uid'];
    // 2.3.0 : codes explicites (l'hôte qui ouvre son propre lien n'est plus renvoyé vers « invitation expirée »).
    if ($hostUid === $uid) fail('own_invite', 409);
    if ($session['status'] !== 'invited') fail('session_closed', 409);
    if (duo_role($pdo, $sessionId, $uid) !== null) fail('already_joined', 409); // déjà participant
    duo_require_proto($session); // 2.3.0 : ne rejoint jamais un parcours synchronisé qu'elle ne saurait pas jouer
    // Un compte bloqué par l'hôte (ou qui l'a bloqué) ne doit jamais pouvoir rejoindre via un jeton resté
    // valide, même accepté en étant déjà connecté (duo_accept) : le blocage doit être effectif dans toutes
    // les fonctionnalités (§ 7), pas seulement une fois la session déjà en cours.
    if (duo_blocked($pdo, $hostUid, $uid)) fail('blocked', 403);
    $existingB = $pdo->prepare('SELECT 1 FROM duo_participants WHERE session_id = ? AND role = ?');
    $existingB->execute([$sessionId, 'B']);
    if ($existingB->fetchColumn()) fail('full', 409);

    $now = time();
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO duo_participants (session_id, role, uid, joined) VALUES (?, ?, ?, ?)')->execute([$sessionId, 'B', $uid, $now]);
    $pdo->prepare("UPDATE duo_invites SET status = 'accepted', used_at = ? WHERE id = ?")->execute([$now, $inviteId]);
    // Parcours synchronisé : les deux commencent ensemble au rang 1 (cur_ord reste 0 pour une session historique).
    $pdo->prepare("UPDATE duo_sessions SET status = 'in_progress', started_at = ?, updated = ?, cur_ord = CASE WHEN flow >= 1 THEN 1 ELSE cur_ord END WHERE id = ?")->execute([$now, $now, $sessionId]);
    if ((int) ($session['no_repeat'] ?? 0) === 1) duo_avoid_repeats($pdo, $sessionId, $hostUid, $uid, (string) $session['mode']);
    $pdo->commit();

    // Ici (pas dans duo_accept) pour que duo_guest_join (rejoindre par lien externe, sans compte au départ)
    // déclenche aussi « invitation_accepted »/« session_started » côté hôte : seul point commun aux deux
    // chemins d'acceptation. $hostUid déjà résolu plus haut (garde-fou de blocage).
    $s = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $s->execute([$uid]);
    $myName = (string) $s->fetchColumn();
    notify($pdo, $hostUid, 'duo.invitation_accepted', ['actor' => $myName, 'mode' => $session['mode'], 'session_id' => $sessionId], 'invite:' . $inviteId . ':accepted', $uid);
    notify($pdo, $hostUid, 'duo.session_started', ['mode' => $session['mode'], 'session_id' => $sessionId], 'session:' . $sessionId . ':started');
    notify($pdo, $uid, 'duo.session_started', ['mode' => $session['mode'], 'session_id' => $sessionId], 'session:' . $sessionId . ':started');
}

/**
 * 2.3.0 : au moment où le duo se forme (aucune réponse encore), remplace chaque question déjà jouée par ces
 * deux mêmes personnes dans une session précédente (en cours ou terminée) par un modèle publié de la même
 * expérience qu'ils n'ont pas encore joué. S'il n'en reste plus, la question est gardée (jamais d'invention).
 */
function duo_avoid_repeats(PDO $pdo, int $sessionId, int $a, int $b, string $mode): void
{
    $s = $pdo->prepare("SELECT DISTINCT q.template_id FROM duo_questions q JOIN duo_sessions s ON s.id = q.session_id
        WHERE s.id != ? AND s.status IN ('in_progress', 'completed')
          AND EXISTS (SELECT 1 FROM duo_participants p WHERE p.session_id = s.id AND p.uid = ?)
          AND EXISTS (SELECT 1 FROM duo_participants p WHERE p.session_id = s.id AND p.uid = ?)");
    $s->execute([$sessionId, $a, $b]);
    $played = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    if (!$played) return;
    $s = $pdo->prepare('SELECT ord, template_id FROM duo_questions WHERE session_id = ? ORDER BY ord');
    $s->execute([$sessionId]);
    $current = $s->fetchAll();
    $taken = array_map('intval', array_column($current, 'template_id'));
    $s = $pdo->prepare("SELECT t.id, (SELECT v.id FROM lib_versions v WHERE v.template_id = t.id AND v.status = 'published' ORDER BY v.version DESC LIMIT 1) AS vid
        FROM lib_templates t WHERE t.mode = ? AND t.status = 'published' ORDER BY RANDOM()");
    $s->execute([$mode]);
    $pool = array_values(array_filter($s->fetchAll(), fn($r) => $r['vid'] && !in_array((int) $r['id'], $played, true) && !in_array((int) $r['id'], $taken, true)));
    $upd = $pdo->prepare('UPDATE duo_questions SET template_id = ?, version_id = ? WHERE session_id = ? AND ord = ?');
    foreach ($current as $q) {
        if (!in_array((int) $q['template_id'], $played, true) || !$pool) continue;
        $next = array_shift($pool);
        $upd->execute([(int) $next['id'], (int) $next['vid'], $sessionId, (int) $q['ord']]);
    }
}

/* -------------------------------------------------------------------------- jeu */

/** Les deux rôles ont verrouillé une réponse pour ce rang (quel que soit leur « kind »). */
function duo_reveal_ready(PDO $pdo, int $sessionId, int $ord): bool
{
    $s = $pdo->prepare('SELECT COUNT(DISTINCT uid) FROM duo_answers WHERE session_id = ? AND ord = ? AND locked = 1');
    $s->execute([$sessionId, $ord]);
    return (int) $s->fetchColumn() >= 2;
}

/** Représentation publique d'un rang pour $uid : jamais le contenu du partenaire avant duo_reveal_ready(). */
function duo_question_for(PDO $pdo, int $sessionId, int $ord, string $lang, int $uid, int $partnerUid): array
{
    $s = $pdo->prepare('SELECT q.ord, t.id tid, t.stable_id, t.mode, t.type, v.id vid FROM duo_questions q JOIN lib_templates t ON t.id = q.template_id JOIN lib_versions v ON v.id = q.version_id WHERE q.session_id = ? AND q.ord = ?');
    $s->execute([$sessionId, $ord]);
    $q = $s->fetch();
    if (!$q) return [];
    $tpl = ['text_fr' => '', 'text_ar' => '', 'text_en' => ''];
    $vrow = $pdo->prepare('SELECT * FROM lib_versions WHERE id = ?'); $vrow->execute([(int) $q['vid']]); $v = $vrow->fetch();
    $opts = $pdo->prepare('SELECT * FROM lib_options WHERE version_id = ? ORDER BY ord'); $opts->execute([(int) $q['vid']]);
    $options = array_map(fn($o) => ['id' => $o['option_key'], 'text' => lib_pick($o, 'text', $lang)], $opts->fetchAll());

    $mine = $pdo->prepare('SELECT * FROM duo_answers WHERE session_id = ? AND ord = ? AND uid = ?');
    $mine->execute([$sessionId, $ord, $uid]);
    $mineRows = $mine->fetchAll();
    $partner = $pdo->prepare('SELECT * FROM duo_answers WHERE session_id = ? AND ord = ? AND uid = ?');
    $partner->execute([$sessionId, $ord, $partnerUid]);
    $partnerRows = $partner->fetchAll();
    // Un blocage (dans un sens ou l'autre) rend la lecture des réponses du partenaire impossible, même si
    // elles avaient déjà été révélées avant le blocage (§ 7, « blocage effectif dans toutes les
    // fonctionnalités ») : la session elle-même est par ailleurs auto-annulée (duo_release_if_blocked).
    $blocked = duo_blocked($pdo, $uid, $partnerUid);
    $revealed = !$blocked && duo_reveal_ready($pdo, $sessionId, $ord);

    $disclose = $revealed && (!isset(BAY_PACKS[$q['mode']]) ||
        (($mineRows[0]['share'] ?? '') === 'shared' && ($partnerRows[0]['share'] ?? '') === 'shared'));
    $pub = fn(array $row) => ['kind' => $row['kind'], 'option_key' => $row['option_key'], 'text' => $row['text'], 'share' => $row['share'], 'locked' => (bool) $row['locked']];
    return [
        'ord' => $ord, 'template_id' => (int) $q['tid'], 'stable_id' => $q['stable_id'], 'mode' => $q['mode'], 'type' => $q['type'],
        'text' => $v ? lib_pick($v, 'text', $lang) : '', 'options' => $options,
        'mine' => array_map($pub, $mineRows),
        'partner_locked' => !$blocked && (bool) $partnerRows,
        'revealed' => $revealed,
        // Le contenu du partenaire ne sort jamais avant la révélation ; au-delà, seul ce qu'il a choisi de
        // partager est inclus (§ 2 « garder pour moi / partager / passer »).
        'partner' => $disclose ? array_values(array_filter(array_map($pub, $partnerRows), fn($r) => $r['share'] !== 'private')) : [],
        // 2.4.0 : statut seul (shared / private / skip) après révélation, jamais le contenu d'une réponse privée.
        'partner_share' => $revealed && $partnerRows ? (string) $partnerRows[0]['share'] : null,
        'reactions' => $revealed ? duo_reactions_for($pdo, $sessionId, $ord, $uid, $partnerUid) : ['mine' => null, 'partner' => null],
    ];
}

/** Réactions du rang $ord : la mienne et celle du partenaire (jamais un compteur, jamais une troisième personne). */
function duo_reactions_for(PDO $pdo, int $sessionId, int $ord, int $uid, int $partnerUid): array
{
    $s = $pdo->prepare('SELECT uid, emoji FROM duo_reactions WHERE session_id = ? AND ord = ? AND uid IN (?, ?)');
    $s->execute([$sessionId, $ord, $uid, $partnerUid]);
    $out = ['mine' => null, 'partner' => null];
    foreach ($s->fetchAll() as $r) $out[(int) $r['uid'] === $uid ? 'mine' : 'partner'] = (string) $r['emoji'];
    return $out;
}

function duo_session_public(PDO $pdo, int $sessionId, int $uid): array
{
    $session = duo_find($pdo, $sessionId);
    $role = duo_role($pdo, $sessionId, $uid);
    $partnerUid = $role ? duo_partner_uid($pdo, $sessionId, $role) : 0;
    $s = $pdo->prepare('SELECT COUNT(*) FROM duo_questions WHERE session_id = ?');
    $s->execute([$sessionId]);
    $total = (int) $s->fetchColumn();
    $s = $pdo->prepare('SELECT COUNT(DISTINCT ord) FROM duo_answers WHERE session_id = ? AND uid = ? AND locked = 1');
    $s->execute([$sessionId, $uid]);
    $myDone = (int) $s->fetchColumn();
    // 2.4.0 : phase et progression commune (stations terminées ensemble), nom du partenaire s'il a rejoint
    // (jamais une réponse, jamais un contenu dans une liste).
    $flow = (int) ($session['flow'] ?? 0);
    $blocked = $partnerUid > 0 && duo_blocked($pdo, $uid, $partnerUid);
    $status = (string) $session['status'];
    $ord = (int) ($session['cur_ord'] ?? 0);
    $meReady = false;
    if ($flow >= 1) {
        $shared = $status === 'completed' ? $total : max(0, $ord - 1);
        if ($status === 'in_progress') {
            $locks = duo_locked_uids($pdo, $sessionId, $ord);
            $meReady = isset(duo_ready_uids($pdo, $sessionId, $ord)[$uid]);
            $phase = isset($locks[$uid]) ? (isset($locks[$partnerUid]) ? 'reveal' : 'waiting') : 'answer';
        }
    } else {
        $s = $pdo->prepare('SELECT COUNT(*) FROM (SELECT ord FROM duo_answers WHERE session_id = ? AND locked = 1 GROUP BY ord HAVING COUNT(DISTINCT uid) >= 2)');
        $s->execute([$sessionId]);
        $shared = (int) $s->fetchColumn();
        if ($status === 'in_progress') $phase = $myDone < $total ? 'answer' : 'waiting';
    }
    if ($status === 'draft' || $status === 'invited') $phase = 'invite';
    elseif ($status === 'completed') $phase = 'done';
    elseif ($status !== 'in_progress') $phase = 'closed';
    return [
        'id' => (int) $session['id'], 'code' => $session['code'], 'mode' => $session['mode'], 'play_mode' => $session['play_mode'],
        'relation' => $session['relation'], 'lang' => $session['lang'], 'status' => $session['status'],
        'role' => $role, 'is_host' => (int) $session['host_uid'] === $uid, 'has_partner' => $partnerUid > 0,
        'total' => $total, 'my_progress' => $myDone,
        'flow' => $flow, 'ord' => $flow >= 1 ? $ord : 0, 'phase' => $phase ?? 'closed', 'me_ready' => $meReady,
        'shared_progress' => $shared,
        'partner_name' => $partnerUid > 0 && !$blocked ? duo_user_name($pdo, $partnerUid) : null,
        'updated' => (int) $session['updated'],
        // 2.5.1 : l'hôte supprime pour les deux ; chacun retire une session close de son propre historique.
        'can_delete' => (int) $session['host_uid'] === $uid,
        'can_hide' => !in_array($status, ['draft', 'invited', 'in_progress'], true),
        // 2.5.1 : conversation ouverte (mêmes règles que duo_chat_access) et non-lus du partenaire.
        'chat' => $partnerUid > 0 && !$blocked && in_array($status, ['in_progress', 'completed'], true) && $session['play_mode'] !== 'single_phone',
        'unread' => $role ? duo_chat_unread($pdo, $sessionId, $uid) : 0,
    ];
}

function duo_state_action(PDO $pdo, int $uid): void
{
    $session = duo_find($pdo, $_GET['session'] ?? 0);
    if (!isset(BAY_PACKS[$session['mode']])) fail('session_closed', 409);
    $sessionId = (int) $session['id'];
    $role = duo_require_participant($pdo, $sessionId, $uid);
    $partnerUid = duo_partner_uid($pdo, $sessionId, $role);
    duo_release_if_blocked($pdo, $sessionId, $uid, $partnerUid);
    $session = duo_find($pdo, $sessionId);
    $lang = impact_lang((string) ($_GET['lang'] ?? $session['lang']));
    if ((int) ($session['flow'] ?? 0) >= 1) {
        duo_require_proto($session);
        ok(duo_sync_payload($pdo, $sessionId, $uid, $lang));
    }

    $s = $pdo->prepare('SELECT COUNT(*) FROM duo_questions WHERE session_id = ?');
    $s->execute([$sessionId]);
    $total = (int) $s->fetchColumn();
    // Mon prochain rang : le plus petit où je n'ai pas encore verrouillé de réponse (direct et asynchrone
    // suivent tous deux cette règle — chacun avance à son rythme, § 2).
    $s = $pdo->prepare('SELECT MIN(ord) FROM duo_questions WHERE session_id = ? AND ord NOT IN (SELECT ord FROM duo_answers WHERE session_id = ? AND uid = ? AND locked = 1)');
    $s->execute([$sessionId, $sessionId, $uid]);
    $nextOrd = $s->fetchColumn();
    $nextOrd = $nextOrd !== false && $nextOrd !== null ? (int) $nextOrd : 0;

    $questions = [];
    if ($nextOrd > 0) $questions[] = duo_question_for($pdo, $sessionId, $nextOrd, $lang, $uid, $partnerUid);
    // Rangs déjà répondus par moi : utile pour revoir les révélations passées (historique de la session).
    $s = $pdo->prepare('SELECT DISTINCT ord FROM duo_answers WHERE session_id = ? AND uid = ? AND locked = 1 ORDER BY ord');
    $s->execute([$sessionId, $uid]);
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $ord) $questions[] = duo_question_for($pdo, $sessionId, (int) $ord, $lang, $uid, $partnerUid);

    // Jamais « completed » tant qu'un des deux n'a pas fini : sinon la première personne à finir ses 5
    // questions bloquerait l'autre (duo_answer refuse toute réponse hors du statut in_progress). Condition
    // précise sur in_progress (pas juste « != completed ») : une session canceled (blocage ou annulation
    // explicite) ne doit jamais être repromue à completed même si les deux ont par ailleurs tout verrouillé.
    if ($partnerUid > 0 && $nextOrd === 0 && $session['status'] === 'in_progress') {
        // $total lié en PDO::PARAM_INT : SQLite compare un entier et un texte par type (le numérique est
        // toujours « avant » le texte, quelle que soit sa valeur), donc un paramètre texte ici ferait
        // toujours échouer HAVING COUNT(...) >= $total — comparer deux entiers l'exige.
        $s = $pdo->prepare('SELECT uid FROM duo_answers WHERE session_id = ? AND locked = 1 AND uid IN (?, ?) AND ord IN (SELECT ord FROM duo_questions WHERE session_id = ?) GROUP BY uid HAVING COUNT(DISTINCT ord) >= ?');
        $s->bindValue(1, $sessionId, PDO::PARAM_INT);
        $s->bindValue(2, $uid, PDO::PARAM_INT);
        $s->bindValue(3, $partnerUid, PDO::PARAM_INT);
        $s->bindValue(4, $sessionId, PDO::PARAM_INT);
        $s->bindValue(5, $total, PDO::PARAM_INT);
        $s->execute();
        if (count($s->fetchAll()) >= 2) {
            $pdo->prepare("UPDATE duo_sessions SET status = 'completed', ended_at = ?, updated = ? WHERE id = ?")->execute([time(), time(), $sessionId]);
            notify($pdo, $uid, 'duo.session_completed', ['mode' => $session['mode'], 'session_id' => $sessionId], 'session:' . $sessionId . ':completed');
            notify($pdo, $partnerUid, 'duo.session_completed', ['mode' => $session['mode'], 'session_id' => $sessionId], 'session:' . $sessionId . ':completed');
        }
    }
    ok(['session' => duo_session_public($pdo, $sessionId, $uid), 'questions' => $questions, 'total' => $total]);
}

function duo_answer(PDO $pdo, int $uid, array $b): void
{
    $session = duo_find($pdo, $b['session'] ?? 0);
    if (!isset(BAY_PACKS[$session['mode']])) fail('session_closed', 409);
    $sessionId = (int) $session['id'];
    $role = duo_require_participant($pdo, $sessionId, $uid);
    duo_release_if_blocked($pdo, $sessionId, $uid, duo_partner_uid($pdo, $sessionId, $role));
    $session = duo_find($pdo, $sessionId);
    duo_require_proto($session);
    if (!in_array($session['status'], ['in_progress'], true)) fail('invalid', 400);
    $ord = (int) ($b['ord'] ?? 0);
    $s = $pdo->prepare('SELECT t.type, q.version_id FROM duo_questions q JOIN lib_templates t ON t.id = q.template_id WHERE q.session_id = ? AND q.ord = ?');
    $s->execute([$sessionId, $ord]);
    $q = $s->fetch();
    // Lecture refermée tout de suite : une lecture encore ouverte au BEGIN IMMEDIATE de duo_sync_lock ferait
    // échouer SQLite sans attendre (busy_timeout ignoré) dès qu'une autre requête écrit (500 « database is locked »).
    $s->closeCursor();
    if (!$q) fail('not_found', 404);
    $type = $q['type'];

    // K : A répond pour elle-même (« answer »), B devine (« guess »). Les autres expériences : chacun
    // répond pour lui-même (« answer »). Jamais l'inverse : une tentative de deviner alors qu'on est A
    // (ou réciproquement) est refusée, la devinette n'aurait aucun sens.
    $kind = bay_kind($session['mode'], $role, $ord);

    $share = (string) ($b['share'] ?? 'shared');
    if (!in_array($share, ['private', 'shared'], true)) $share = 'shared';
    $optionKey = (string) ($b['option_key'] ?? '');
    $text = str_clean((string) ($b['text'] ?? ''), 2000);
    // single_choice : choix obligatoire. impact : catégorie obligatoire (positive/négative/neutre/mixte,
    // § 2), texte toujours optionnel. open : texte obligatoire, pas de choix.
    $needsOption = in_array($type, ['single_choice', 'impact'], true);
    if ($needsOption && $optionKey === '') duo_fail_fields(['option_key' => 'Choix requis.']);
    if (!$needsOption) $optionKey = '';
    if ($needsOption) {
        $ok = $pdo->prepare('SELECT 1 FROM lib_options WHERE version_id = ? AND option_key = ?');
        $ok->execute([(int) $q['version_id'], $optionKey]);
        $known = $ok->fetchColumn();
        $ok->closeCursor();
        if (!$known) duo_fail_fields(['option_key' => 'Choix inconnu pour cette question.']);
    }
    if ($type === 'open' && $text === '') duo_fail_fields(['text' => 'Réponse requise (ou utilise duo_skip).']);

    if ((int) ($session['flow'] ?? 0) >= 1) {
        duo_sync_lock($pdo, $session, $role, $uid, $ord, $kind, $optionKey, $text, $share, impact_lang((string) ($b['lang'] ?? $session['lang'])));
        return;
    }

    $now = time();
    $s = $pdo->prepare('SELECT locked FROM duo_answers WHERE session_id = ? AND ord = ? AND uid = ? AND kind = ?');
    $s->execute([$sessionId, $ord, $uid, $kind]);
    $existing = $s->fetch();
    if ($existing && (int) $existing['locked']) fail('locked', 409); // modification possible seulement avant verrouillage (§ 2)
    if ($existing) {
        $pdo->prepare('UPDATE duo_answers SET option_key = ?, text = ?, share = ?, locked = 1, updated = ? WHERE session_id = ? AND ord = ? AND uid = ? AND kind = ?')
            ->execute([$optionKey, $text, $share, $now, $sessionId, $ord, $uid, $kind]);
    } else {
        $pdo->prepare('INSERT INTO duo_answers (session_id, ord, uid, kind, option_key, text, share, locked, created, updated) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)')
            ->execute([$sessionId, $ord, $uid, $kind, $optionKey, $text, $share, $now, $now]);
    }
    $pdo->prepare('UPDATE duo_sessions SET updated = ? WHERE id = ?')->execute([$now, $sessionId]);
    $partnerUid = duo_partner_uid($pdo, $sessionId, $role);
    ok(['question' => duo_question_for($pdo, $sessionId, $ord, impact_lang((string) ($b['lang'] ?? $session['lang'])), $uid, $partnerUid)]);
}

/** « Passer » est une action distincte, jamais une option (§ 2) ; compte quand même comme verrouillé. */
function duo_skip(PDO $pdo, int $uid, array $b): void
{
    $session = duo_find($pdo, $b['session'] ?? 0);
    if (!isset(BAY_PACKS[$session['mode']])) fail('session_closed', 409);
    $sessionId = (int) $session['id'];
    $role = duo_require_participant($pdo, $sessionId, $uid);
    duo_release_if_blocked($pdo, $sessionId, $uid, duo_partner_uid($pdo, $sessionId, $role));
    $session = duo_find($pdo, $sessionId);
    duo_require_proto($session);
    if (!in_array($session['status'], ['in_progress'], true)) fail('invalid', 400);
    $ord = (int) ($b['ord'] ?? 0);
    $kind = bay_kind($session['mode'], $role, $ord);
    if ((int) ($session['flow'] ?? 0) >= 1) {
        $s = $pdo->prepare('SELECT 1 FROM duo_questions WHERE session_id = ? AND ord = ?');
        $s->execute([$sessionId, $ord]);
        $exists = $s->fetchColumn();
        $s->closeCursor();   // voir duo_answer : aucune lecture ouverte avant BEGIN IMMEDIATE
        if (!$exists) fail('not_found', 404);
        duo_sync_lock($pdo, $session, $role, $uid, $ord, $kind, '', '', 'skip', impact_lang((string) ($b['lang'] ?? $session['lang'])));
        return;
    }
    $now = time();
    $s = $pdo->prepare('SELECT locked FROM duo_answers WHERE session_id = ? AND ord = ? AND uid = ? AND kind = ?');
    $s->execute([$sessionId, $ord, $uid, $kind]);
    $existing = $s->fetch();
    if ($existing && (int) $existing['locked']) fail('locked', 409);
    $pdo->prepare('INSERT OR REPLACE INTO duo_answers (session_id, ord, uid, kind, option_key, text, share, locked, created, updated) VALUES (?, ?, ?, ?, \'\', \'\', \'skip\', 1, ?, ?)')
        ->execute([$sessionId, $ord, $uid, $kind, $now, $now]);
    ok();
}

function duo_cancel(PDO $pdo, int $uid, array $b): void
{
    $session = duo_find($pdo, $b['session'] ?? 0);
    $sessionId = (int) $session['id'];
    $role = duo_require_participant($pdo, $sessionId, $uid);
    // Une session déjà terminée ou déjà annulée ne peut pas être re-annulée (pré-existant, corrigé ici) :
    // sans ce garde-fou, annuler une partie déjà complétée bloquait un ourimpact_propose ultérieur et
    // envoyait une fausse notification « session annulée » après coup (§ 8, « aucune fausse notification »).
    if (!in_array($session['status'], ['draft', 'invited', 'in_progress'], true)) fail('invalid', 400);
    duo_cancel_session($pdo, $session, $role, $uid);
    ok();
}

/** Annule une session encore ouverte (corps de duo_cancel, réutilisé par duo_delete) : statut, frappe,
 * invitations révoquées, partenaire prévenu une fois. */
function duo_cancel_session(PDO $pdo, array $session, string $role, int $uid): void
{
    $sessionId = (int) $session['id'];
    $partnerUid = duo_partner_uid($pdo, $sessionId, $role);
    $pdo->prepare("UPDATE duo_sessions SET status = 'canceled', ended_at = ?, updated = ? WHERE id = ?")->execute([time(), time(), $sessionId]);
    $pdo->prepare('UPDATE duo_participants SET typing_ord = 0, typing_until = 0 WHERE session_id = ?')->execute([$sessionId]);
    // Révoque toute invitation restée « pending » : sans ça, un jeton externe envoyé avant l'annulation
    // reste valable jusqu'à expiration (DUO_INVITE_DAYS) et duo_guest_join/duo_accept pourrait rejoindre une
    // session déjà annulée — duo_join_session s'en protège désormais aussi (garde-fou de second rang), mais
    // l'invitation elle-même ne doit plus jamais sembler « pending » après une annulation explicite.
    $pdo->prepare("UPDATE duo_invites SET status = 'revoked' WHERE session_id = ? AND status = 'pending'")->execute([$sessionId]);
    if ($partnerUid > 0) {
        $s = $pdo->prepare('SELECT name FROM users WHERE id = ?');
        $s->execute([$uid]);
        notify($pdo, $partnerUid, 'duo.session_canceled', ['actor' => (string) $s->fetchColumn(), 'mode' => $session['mode'], 'session_id' => $sessionId], 'session:' . $sessionId . ':canceled', $uid);
    }
}

/**
 * 2.5.1 — supprimer une session pour les deux : hôte seulement, quel que soit son état. Encore ouverte, elle
 * est d'abord annulée comme par duo_cancel (invitations révoquées, partenaire prévenu). Suppression douce :
 * réponses, réactions et notes vocales restent en base mais ne sont plus servies (duo_find).
 */
function duo_delete(PDO $pdo, int $uid, array $b): void
{
    $session = duo_find($pdo, $b['session'] ?? 0);
    $sessionId = (int) $session['id'];
    $role = duo_require_participant($pdo, $sessionId, $uid);
    if ((int) $session['host_uid'] !== $uid) fail('forbidden', 403);
    if (in_array($session['status'], ['draft', 'invited', 'in_progress'], true)) duo_cancel_session($pdo, $session, $role, $uid);
    $pdo->prepare('UPDATE duo_sessions SET deleted = ?, updated = ? WHERE id = ? AND deleted = 0')->execute([time(), time(), $sessionId]);
    ok(['deleted' => true]);
}

/**
 * 2.5.1 — droit de converser dans un parcours, SÉPARÉ des règles de révélation : la conversation est ouverte
 * avant de répondre, pendant l'attente et après la fin, sans jamais exposer une réponse (elle n'en contient
 * pas ; ce que chacun écrit est son choix) ni modifier la progression. Conditions : participant, partenaire
 * arrivé et non bloqué, session en cours ou terminée, pas en mode « un seul téléphone ». Renvoie
 * [rôle, uid du partenaire] ; sinon fail.
 */
function duo_chat_access(PDO $pdo, array $session, int $uid): array
{
    $sessionId = (int) $session['id'];
    $role = duo_require_participant($pdo, $sessionId, $uid);
    $partner = duo_partner_uid($pdo, $sessionId, $role);
    if ($partner <= 0 || duo_blocked($pdo, $uid, $partner)) fail('chat_closed', 403);
    if (!in_array($session['status'], ['in_progress', 'completed'], true) || $session['play_mode'] === 'single_phone') fail('chat_closed', 403);
    return [$role, $partner];
}

/** Non-lus de $uid dans la conversation : textes et notes vocales du partenaire depuis son dernier passage. */
function duo_chat_unread(PDO $pdo, int $sessionId, int $uid): int
{
    $s = $pdo->prepare('SELECT chat_seen FROM duo_participants WHERE session_id = ? AND uid = ?');
    $s->execute([$sessionId, $uid]);
    $seen = (int) $s->fetchColumn();
    $s->closeCursor();
    $s = $pdo->prepare('SELECT (SELECT COUNT(*) FROM duo_msgs WHERE session_id = ? AND uid != ? AND at > ?)
        + (SELECT COUNT(*) FROM voice_notes WHERE duo_id = ? AND uid != ? AND created > ?)');
    $s->execute([$sessionId, $uid, $seen, $sessionId, $uid, $seen]);
    return (int) $s->fetchColumn();
}

/** Horloge en millisecondes (comme now_ms() de play.php, non chargé pour les actions duo_*) : même unité que
 * voice_notes.created, pour compter ensemble textes et notes vocales non lus. */
function duo_ms(): int
{
    return (int) floor(microtime(true) * 1000);
}

function duo_msg_view(array $m, int $uid): array
{
    return ['id' => (int) $m['id'], 'mine' => (int) $m['uid'] === $uid, 'body' => (string) $m['body'], 'at' => (int) $m['at'], 'nonce' => (string) $m['nonce']];
}

/** GET duo_msgs?session=&after= : les 100 messages suivants (ordre chronologique) ; marque la conversation lue. */
function duo_msgs(PDO $pdo, int $uid): void
{
    $session = duo_find($pdo, $_GET['session'] ?? 0);
    $sessionId = (int) $session['id'];
    [$role, $partner] = duo_chat_access($pdo, $session, $uid);
    $s = $pdo->prepare('SELECT * FROM duo_msgs WHERE session_id = ? AND id > ? ORDER BY id LIMIT 100');
    $s->execute([$sessionId, max(0, (int) ($_GET['after'] ?? 0))]);
    $items = array_map(fn($m) => duo_msg_view($m, $uid), $s->fetchAll());
    $s = $pdo->prepare('SELECT uid, chat_seen FROM duo_participants WHERE session_id = ?');
    $s->execute([$sessionId]);
    $seen = [];
    foreach ($s->fetchAll() as $p) $seen[(int) $p['uid']] = (int) $p['chat_seen'];
    $now = duo_ms();
    if (!empty($_GET['read'])) {
        $latest = $pdo->prepare('SELECT MAX(at) FROM (SELECT MAX(at) AS at FROM duo_msgs WHERE session_id=? AND uid=? UNION ALL SELECT MAX(created) FROM voice_notes WHERE duo_id=? AND uid=?)');
        $latest->execute([$sessionId,$partner,$sessionId,$partner]);
        $lastIncoming = (int)$latest->fetchColumn();
        $latest->closeCursor();
        if ($lastIncoming > ($seen[$uid] ?? 0)) {
            $pdo->prepare('UPDATE duo_participants SET chat_seen = ? WHERE session_id = ? AND uid = ? AND chat_seen < ?')->execute([$lastIncoming,$sessionId,$uid,$lastIncoming]);
        }
    }
    $policy = media_enabled() ? media_duo_voice_policy($session,$uid,$partner) : null;
    $voice = $policy !== null && $policy['registered'];
    ok(['items'=>$items,'partner_seen'=>$seen[$partner] ?? 0,'now'=>$now,'voice'=>$voice,
        'voice_enabled'=>$voice && $policy['enabled'],'voice_eligible'=>$voice && $policy['eligible'],
        'voice_can_manage'=>$voice && $policy['manage'],'partner_safety'=>true]);
}

/** POST duo_msg_send {session, body, nonce} : envoi idempotent (nonce par personne) ; le partenaire reçoit au plus
 * une notification par heure et par parcours, sans le contenu du message. */
function duo_msg_send(PDO $pdo, int $uid, array $b): void
{
    $session = duo_find($pdo, $b['session'] ?? 0);
    $sessionId = (int) $session['id'];
    [$role, $partner] = duo_chat_access($pdo, $session, $uid);
    $nonce = (string) ($b['nonce'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $nonce)) duo_fail_fields(['nonce' => 'invalid']);
    $body = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) ($b['body'] ?? '')) ?? '');
    if ($body === '') duo_fail_fields(['body' => 'required']);
    if (mb_strlen($body) > 1000) duo_fail_fields(['body' => 'too_long']);
    $s = $pdo->prepare('SELECT * FROM duo_msgs WHERE uid = ? AND nonce = ?');
    $s->execute([$uid, $nonce]);
    $old = $s->fetch();
    $s->closeCursor();
    if ($old) {
        if ((int) $old['session_id'] !== $sessionId) duo_fail_fields(['nonce' => 'invalid']);
        ok(['msg' => duo_msg_view($old, $uid)]);
    }
    rate('duomsg.' . $uid, 120, 3600);
    $now = duo_ms();
    $pdo->prepare('INSERT OR IGNORE INTO duo_msgs (session_id,uid,nonce,body,at) SELECT ?,?,?,?,? WHERE NOT EXISTS (SELECT 1 FROM blocks WHERE (uid=? AND target=?) OR (uid=? AND target=?))')
        ->execute([$sessionId,$uid,$nonce,$body,$now,$uid,$partner,$partner,$uid]);
    $s = $pdo->prepare('SELECT * FROM duo_msgs WHERE uid = ? AND nonce = ?');
    $s->execute([$uid, $nonce]);
    $msg = $s->fetch();
    $s->closeCursor();
    if (!$msg) fail('chat_closed',403);
    $pdo->prepare('UPDATE duo_participants SET chat_seen = ? WHERE session_id = ? AND uid = ?')->execute([$now, $sessionId, $uid]);
    notify($pdo, $partner, 'duo.message_received', ['actor' => duo_user_name($pdo, $uid), 'mode' => $session['mode'], 'session_id' => $sessionId],
        'session:' . $sessionId . ':msg:' . intdiv(time(), 3600), $uid);
    ok(['msg' => duo_msg_view($msg, $uid)]);
}

/** Safety operations resolve the partner on the server; no arbitrary account ID is accepted. */
function duo_partner_safety(PDO $pdo,int $uid,array $b,bool $block):void
{
    $session=duo_find($pdo,$b['session']??0);
    duo_require_proto($session);
    $sid=(int)$session['id'];
    $role=duo_require_participant($pdo,$sid,$uid);
    $partner=duo_partner_uid($pdo,$sid,$role);
    if ($partner<=0 || $partner===$uid || $session['play_mode']==='single_phone') fail('chat_closed',403);
    if ($block) {
        rate('duo_partner_block.'.$uid,30,3600);
        impact_set_block($uid,$partner,true);
        ok(['blocked'=>true]);
    }
    rate('duo_partner_report.'.$uid,30,3600);
    rate('duo_partner_report.'.$uid.'.'.$partner,1,86400);
    $pdo->prepare('INSERT INTO social_reports(uid,kind,ref,reason,created) VALUES(?,?,?,?,?)')
        ->execute([$uid,'user',$partner,'Between Us #'.$sid,time()]);
    require_once __DIR__.'/play.php';
    notify_social_report();
    ok(['reported'=>true]);
}

/** POST duo_msg_delete {session, id} : chacun efface ses propres messages (pas ceux de l'autre). */
function duo_msg_delete(PDO $pdo, int $uid, array $b): void
{
    $session = duo_find($pdo, $b['session'] ?? 0);
    duo_require_participant($pdo, (int) $session['id'], $uid);
    $s = $pdo->prepare('DELETE FROM duo_msgs WHERE id = ? AND session_id = ? AND uid = ?');
    $s->execute([(int) ($b['id'] ?? 0), (int) $session['id'], $uid]);
    if (!$s->rowCount()) fail('not_found', 404);
    ok();
}

/** 2.5.1 — retirer une session terminée de MON historique seulement (le partenaire la garde). Une session
 * encore ouverte s'annule d'abord (duo_cancel) : refus « active » pour ne rien masquer d'un parcours en cours. */
function duo_hide(PDO $pdo, int $uid, array $b): void
{
    $session = duo_find($pdo, $b['session'] ?? 0);
    $sessionId = (int) $session['id'];
    duo_require_participant($pdo, $sessionId, $uid);
    if (in_array($session['status'], ['draft', 'invited', 'in_progress'], true)) fail('active', 409);
    $pdo->prepare("INSERT OR IGNORE INTO user_hidden (uid, kind, ref, at) VALUES (?, 'duo', ?, ?)")->execute([$uid, $sessionId, time()]);
    ok(['hidden' => true]);
}

/* ------------------------------------------------------- 2.4.0 : parcours synchronisé (flow 1) */

/**
 * Verrouille ma réponse (ou mon « passer ») au rang courant d'une session synchronisée, dans une transaction :
 * rang commun relu sous verrou d'écriture, refus hors rang (not_current) ou déjà verrouillé (locked, que le
 * client traite comme « déjà enregistré »). Quand ce verrou est le second du rang, le partenaire (qui
 * attendait) reçoit une notification générique, dédupliquée par rang. Répond par l'état complet.
 */
function duo_sync_lock(PDO $pdo, array $session, string $role, int $uid, int $ord, string $kind, string $optionKey, string $text, string $share, string $lang): void
{
    $sessionId = (int) $session['id'];
    $partnerUid = duo_partner_uid($pdo, $sessionId, $role);
    $now = time();
    $pdo->exec('BEGIN IMMEDIATE');
    $cur = duo_find($pdo, $sessionId);
    if ($cur['status'] !== 'in_progress') duo_tx_fail($pdo, 'invalid', 400);
    if ($ord !== (int) $cur['cur_ord']) duo_tx_fail($pdo, 'not_current', 409);
    $s = $pdo->prepare('SELECT locked FROM duo_answers WHERE session_id = ? AND ord = ? AND uid = ?');
    $s->execute([$sessionId, $ord, $uid]);
    if ((int) $s->fetchColumn() === 1) duo_tx_fail($pdo, 'locked', 409);
    $pdo->prepare('INSERT OR REPLACE INTO duo_answers (session_id, ord, uid, kind, option_key, text, share, locked, created, updated) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)')
        ->execute([$sessionId, $ord, $uid, $kind, $optionKey, $text, $share, $now, $now]);
    $pdo->prepare('UPDATE duo_participants SET typing_ord = 0, typing_until = 0 WHERE session_id = ? AND uid = ?')->execute([$sessionId, $uid]);
    $pdo->prepare('UPDATE duo_sessions SET updated = ? WHERE id = ?')->execute([$now, $sessionId]);
    $both = duo_reveal_ready($pdo, $sessionId, $ord);
    $pdo->exec('COMMIT');
    if ($both && $partnerUid > 0) {
        notify($pdo, $partnerUid, 'duo.reveal_ready', ['mode' => $session['mode'], 'session_id' => $sessionId], 'session:' . $sessionId . ':reveal:' . $ord, $uid);
    }
    ok(duo_sync_payload($pdo, $sessionId, $uid, $lang));
}

/**
 * État complet d'une session synchronisée pour $uid : phase, rang commun, mon état et celui du partenaire
 * (verrou, prêt, saisie et présence éphémères), question courante (contenu du partenaire seulement après les
 * deux verrous, jamais une réponse privée), puis les stations déjà terminées, de la plus récente à la plus
 * ancienne. Une session annulée, refusée ou expirée ne renvoie plus aucun contenu (perte d'accès).
 */
function duo_sync_payload(PDO $pdo, int $sessionId, int $uid, string $lang): array
{
    $session = duo_find($pdo, $sessionId);
    $role = duo_role($pdo, $sessionId, $uid) ?? 'A';
    $partnerUid = duo_partner_uid($pdo, $sessionId, $role);
    $blocked = $partnerUid > 0 && duo_blocked($pdo, $uid, $partnerUid);
    $total = duo_total($pdo, $sessionId);
    $status = (string) $session['status'];
    $active = $status === 'in_progress';
    $n = $active ? max(1, min($total, (int) $session['cur_ord'])) : 0;
    $now = time();

    $locks = $active ? duo_locked_uids($pdo, $sessionId, $n) : [];
    $readies = $active ? duo_ready_uids($pdo, $sessionId, $n) : [];
    $meLocked = isset($locks[$uid]);
    $pLocked = $partnerUid > 0 && !$blocked && isset($locks[$partnerUid]);
    $phase = match (true) {
        $status === 'draft' || $status === 'invited' => 'invite',
        $active => $meLocked && $pLocked ? 'reveal' : ($meLocked ? 'waiting' : 'answer'),
        $status === 'completed' => 'done',
        default => 'closed',
    };

    $partner = ['joined' => $partnerUid > 0 && !$blocked, 'name' => null, 'locked' => $pLocked,
        'ready' => $pLocked && isset($readies[$partnerUid]), 'typing' => false, 'presence' => 'unknown'];
    if ($partnerUid > 0 && !$blocked) {
        $partner['name'] = duo_user_name($pdo, $partnerUid);
        $s = $pdo->prepare('SELECT last_seen, typing_ord, typing_until FROM duo_participants WHERE session_id = ? AND uid = ?');
        $s->execute([$sessionId, $partnerUid]);
        $p = $s->fetch() ?: ['last_seen' => 0, 'typing_ord' => 0, 'typing_until' => 0];
        $partner['typing'] = $active && !$pLocked && (int) $p['typing_ord'] === $n && (int) $p['typing_until'] >= $now;
        $seen = (int) $p['last_seen'];
        $partner['presence'] = $seen <= 0 ? 'unknown' : ($now - $seen <= DUO_PRESENCE_TTL ? 'online' : 'offline');
    }

    $current = $active ? duo_question_for($pdo, $sessionId, $n, $lang, $uid, $partnerUid) : null;
    $history = [];
    $last = $status === 'completed' ? $total : ($active ? $n - 1 : 0);
    for ($o = $last; $o >= 1; $o--) $history[] = duo_question_for($pdo, $sessionId, $o, $lang, $uid, $partnerUid);

    return [
        'session' => duo_session_public($pdo, $sessionId, $uid),
        'questions' => [],
        'total' => $total,
        'journey' => [
            'flow' => 1, 'phase' => $phase, 'ord' => $n, 'total' => $total,
            'done' => $status === 'completed' ? $total : max(0, $n - 1),
            'me' => ['locked' => $meLocked, 'ready' => $meLocked && $pLocked && isset($readies[$uid])],
            'partner' => $partner,
            'reactions' => DUO_REACTIONS,
            'typing_ttl' => DUO_TYPING_TTL, 'presence_ttl' => DUO_PRESENCE_TTL,
            'now' => $now,
        ],
        'current' => $current,
        'history' => $history,
    ];
}

/** Participant d'une session synchronisée encore lisible ; renvoie [session, role, partnerUid]. */
function duo_sync_context(PDO $pdo, int $uid, array $b): array
{
    $session = duo_find($pdo, $b['session'] ?? 0);
    if (!isset(BAY_PACKS[$session['mode']])) fail('session_closed', 409);
    $sessionId = (int) $session['id'];
    $role = duo_require_participant($pdo, $sessionId, $uid);
    $partnerUid = duo_partner_uid($pdo, $sessionId, $role);
    duo_release_if_blocked($pdo, $sessionId, $uid, $partnerUid);
    $session = duo_find($pdo, $sessionId);
    if ((int) ($session['flow'] ?? 0) < 1) fail('not_sync', 409);
    duo_require_proto($session);
    return [$session, $role, $partnerUid];
}

/**
 * « Je suis prêt à continuer » au rang courant, valable seulement après les deux verrous (not_revealed sinon).
 * Idempotent : un « prêt » rejoué pour un rang déjà dépassé, ou une session déjà terminée, renvoie l'état sans
 * rien écrire. Le second « prêt » fait passer les deux au rang suivant une seule fois (UPDATE conditionnel sur
 * cur_ord, sous BEGIN IMMEDIATE), ou termine la session au dernier rang.
 */
function duo_ready_action(PDO $pdo, int $uid, array $b): void
{
    [$session, , $partnerUid] = duo_sync_context($pdo, $uid, $b);
    $sessionId = (int) $session['id'];
    $lang = impact_lang((string) ($b['lang'] ?? $session['lang']));
    $ord = (int) ($b['ord'] ?? 0);
    $now = time();
    $pdo->exec('BEGIN IMMEDIATE');
    $cur = duo_find($pdo, $sessionId);
    $n = (int) $cur['cur_ord'];
    if ($cur['status'] === 'completed' || ($cur['status'] === 'in_progress' && $ord >= 1 && $ord < $n)) {
        $pdo->exec('COMMIT');
        ok(duo_sync_payload($pdo, $sessionId, $uid, $lang));
    }
    if ($cur['status'] !== 'in_progress') duo_tx_fail($pdo, 'invalid', 400);
    if ($ord !== $n) duo_tx_fail($pdo, 'not_current', 409);
    $locks = duo_locked_uids($pdo, $sessionId, $n);
    if ($partnerUid <= 0 || !isset($locks[$uid], $locks[$partnerUid])) duo_tx_fail($pdo, 'not_revealed', 409);
    $pdo->prepare('INSERT OR IGNORE INTO duo_ready (session_id, ord, uid, at) VALUES (?, ?, ?, ?)')->execute([$sessionId, $n, $uid, $now]);
    $readies = duo_ready_uids($pdo, $sessionId, $n);
    $moved = '';
    if (isset($readies[$uid], $readies[$partnerUid])) {
        if ($n < duo_total($pdo, $sessionId)) {
            $u = $pdo->prepare('UPDATE duo_sessions SET cur_ord = ?, updated = ? WHERE id = ? AND cur_ord = ?');
            $u->execute([$n + 1, $now, $sessionId, $n]);
            if ($u->rowCount() === 1) $moved = 'next';
        } else {
            $u = $pdo->prepare("UPDATE duo_sessions SET status = 'completed', ended_at = ?, updated = ? WHERE id = ? AND status = 'in_progress'");
            $u->execute([$now, $now, $sessionId]);
            if ($u->rowCount() === 1) $moved = 'done';
        }
        $pdo->prepare('UPDATE duo_participants SET typing_ord = 0, typing_until = 0 WHERE session_id = ?')->execute([$sessionId]);
    } else {
        $pdo->prepare('UPDATE duo_sessions SET updated = ? WHERE id = ?')->execute([$now, $sessionId]);
    }
    $pdo->exec('COMMIT');
    // Le partenaire attendait (il était prêt le premier) : une notification générique, une seule par rang.
    if ($moved === 'next') {
        notify($pdo, $partnerUid, 'duo.next_question', ['mode' => $session['mode'], 'session_id' => $sessionId], 'session:' . $sessionId . ':next:' . ($n + 1), $uid);
    } elseif ($moved === 'done') {
        notify($pdo, $uid, 'duo.session_completed', ['mode' => $session['mode'], 'session_id' => $sessionId], 'session:' . $sessionId . ':completed');
        notify($pdo, $partnerUid, 'duo.session_completed', ['mode' => $session['mode'], 'session_id' => $sessionId], 'session:' . $sessionId . ':completed');
    }
    ok(duo_sync_payload($pdo, $sessionId, $uid, $lang));
}

/**
 * Réaction privée et facultative à une station révélée : un emoji de DUO_REACTIONS, ou « » pour la retirer.
 * Une par personne et par rang (rejouer la même requête ne crée rien de plus) ; aucune notification, aucun
 * compteur ; la progression n'en dépend jamais.
 */
function duo_react(PDO $pdo, int $uid, array $b): void
{
    rate('duo_react.' . $uid, 60, 60);
    [$session, , $partnerUid] = duo_sync_context($pdo, $uid, $b);
    $sessionId = (int) $session['id'];
    if (!in_array($session['status'], ['in_progress', 'completed'], true)) fail('invalid', 400);
    $ord = (int) ($b['ord'] ?? 0);
    $s = $pdo->prepare('SELECT 1 FROM duo_questions WHERE session_id = ? AND ord = ?');
    $s->execute([$sessionId, $ord]);
    $exists = $s->fetchColumn();
    $s->closeCursor();   // voir duo_answer : aucune lecture ouverte avant l'écriture
    if (!$exists) fail('not_found', 404);
    if ($partnerUid <= 0 || duo_blocked($pdo, $uid, $partnerUid) || !duo_reveal_ready($pdo, $sessionId, $ord)) fail('not_revealed', 409);
    $emoji = (string) ($b['emoji'] ?? '');
    if ($emoji === '') {
        $pdo->prepare('DELETE FROM duo_reactions WHERE session_id = ? AND ord = ? AND uid = ?')->execute([$sessionId, $ord, $uid]);
    } else {
        if (!in_array($emoji, DUO_REACTIONS, true)) duo_fail_fields(['emoji' => 'Réaction non autorisée.']);
        $pdo->prepare('INSERT OR REPLACE INTO duo_reactions (session_id, ord, uid, emoji, at) VALUES (?, ?, ?, ?, ?)')->execute([$sessionId, $ord, $uid, $emoji, time()]);
    }
    ok(['ord' => $ord, 'reactions' => duo_reactions_for($pdo, $sessionId, $ord, $uid, $partnerUid)]);
}

/**
 * Signal éphémère de premier plan : présence (last_seen) et, si le champ de réponse ouvert vient d'être
 * réellement modifié, « écrit sa réponse » pour le rang courant (expire après DUO_TYPING_TTL s). Ne reçoit
 * et ne stocke jamais de texte ni de longueur. {leave: true} (écran quitté, application en arrière-plan) :
 * plus de saisie, présence passée immédiatement à « hors ligne ».
 */
function duo_ping(PDO $pdo, int $uid, array $b): void
{
    rate('duo_ping.' . $uid, 120, 60);
    [$session] = duo_sync_context($pdo, $uid, $b);
    $sessionId = (int) $session['id'];
    $now = time();
    if ($session['status'] !== 'in_progress') ok(['now' => $now]);
    $leave = !empty($b['leave']);
    $typing = !$leave && !empty($b['typing']);
    $ord = (int) ($b['ord'] ?? 0);
    if ($typing && ($ord !== (int) $session['cur_ord'] || isset(duo_locked_uids($pdo, $sessionId, $ord)[$uid]))) $typing = false;
    $pdo->prepare('UPDATE duo_participants SET last_seen = ?, typing_ord = ?, typing_until = ? WHERE session_id = ? AND uid = ?')
        ->execute([$leave ? max(1, $now - DUO_PRESENCE_TTL - 1) : $now, $typing ? $ord : 0, $typing ? $now + DUO_TYPING_TTL : 0, $sessionId, $uid]);
    ok(['now' => $now]);
}
