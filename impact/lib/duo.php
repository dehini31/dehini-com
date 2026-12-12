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
 */
declare(strict_types=1);

const DUO_MODES = ['how_well_do_you_know_me', 'what_connects_us', 'do_you_remember', 'things_i_never_told_you', 'our_impact_on_each_other', 'mixed'];
const DUO_PLAY_MODES = ['direct', 'async', 'single_phone'];
const DUO_INVITE_DAYS = 7;
const DUO_MIN_AGE = 16; // alignée sur SOCIAL_MIN_AGE (lib/play.php) : même règle produit, pas de copie qui diverge.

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
        ? $pdo->prepare('SELECT * FROM duo_sessions WHERE id = ?')
        : $pdo->prepare('SELECT * FROM duo_sessions WHERE code = ?');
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
    $packId = isset($b['pack_id']) ? (int) $b['pack_id'] : null;
    $templateIds = array_map('intval', (array) ($b['template_ids'] ?? []));
    // 2.3.0 : « au hasard » = un pack publié de cette expérience, tiré au sort côté serveur.
    if (!empty($b['random']) && !$templateIds) {
        if ($mode === 'mixed') fail('invalid', 400);
        $s = $pdo->prepare("SELECT id FROM lib_packs WHERE mode = ? AND status = 'published' ORDER BY RANDOM() LIMIT 1");
        $s->execute([$mode]);
        $packId = (int) $s->fetchColumn() ?: null;
        if ($packId === null) fail('not_found', 404);
    }
    $questions = duo_build_questions($pdo, $mode, $packId, $templateIds);
    // Questions d'un pack (choisi ou tiré au sort) : jamais rejouées entre les deux mêmes personnes (duo_join_session).
    $noRepeat = $packId !== null ? 1 : 0;
    $relation = str_clean((string) ($b['relation'] ?? ''), 40);
    $lang = impact_lang((string) ($b['lang'] ?? 'fr'));
    $now = time();

    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO duo_sessions (code, host_uid, mode, play_mode, relation, lang, status, created, updated, no_repeat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([duo_code(), $uid, $mode, $playMode, $relation, $lang, 'draft', $now, $now, $noRepeat]);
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
        WHERE p.uid = ? AND s.status NOT IN (\'canceled\', \'declined\', \'expired\')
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
    // own = la personne connectée est l'hôte : l'interface dit « c'est votre invitation » au lieu de proposer de la rejoindre.
    $me = current_user();
    ok(['mode' => $session['mode'], 'play_mode' => $session['play_mode'], 'lang' => $session['lang'], 'kind' => $inv['kind'],
        'own' => $me !== null && (int) $me['id'] === (int) $session['host_uid']]);
}

/** Invitations internes en attente adressées à mon compte (jamais le contenu des questions avant accord). */
function duo_invites_pending(PDO $pdo, int $uid): void
{
    $s = $pdo->prepare("
        SELECT i.id AS invite_id, s.id AS session_id, s.code, s.mode, s.play_mode, s.relation, s.lang, u.name AS host_name
        FROM duo_invites i JOIN duo_sessions s ON s.id = i.session_id JOIN users u ON u.id = s.host_uid
        WHERE i.kind = 'internal' AND i.target_uid = ? AND i.status = 'pending' AND i.expires_at > ?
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
    // Vérifié avant de créer le compte invité (jamais après) : si l'hôte a annulé ou que la session a déjà
    // été rejointe entre l'aperçu et la validation du formulaire, ne pas laisser un compte invité orphelin
    // derrière un échec qui arriverait plus tard dans duo_join_session (qui refait ce contrôle, pour la
    // course concurrente résiduelle, mais ne doit jamais être le seul endroit où il est fait).
    if ($session['status'] !== 'invited') fail('session_closed', 409);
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
    // La session doit toujours être « invited » pour être rejointe : sans ce garde-fou, une invitation
    // restée « pending » après une annulation (duo_cancel, avant son propre correctif ci-dessous) ranimait
    // une session fermée (repasse en in_progress) et déclenchait de fausses notifications côté hôte (§ 8,
    // « aucune fausse notification »). Jamais non plus pour une session déjà en cours ou déjà terminée.
    $hostUid = (int) $session['host_uid'];
    // 2.3.0 : codes explicites (l'hôte qui ouvre son propre lien n'est plus renvoyé vers « invitation expirée »).
    if ($hostUid === $uid) fail('own_invite', 409);
    if ($session['status'] !== 'invited') fail('session_closed', 409);
    if (duo_role($pdo, $sessionId, $uid) !== null) fail('already_joined', 409); // déjà participant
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
    $pdo->prepare("UPDATE duo_sessions SET status = 'in_progress', started_at = ?, updated = ? WHERE id = ?")->execute([$now, $now, $sessionId]);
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

    $pub = fn(array $row) => ['kind' => $row['kind'], 'option_key' => $row['option_key'], 'text' => $row['text'], 'share' => $row['share'], 'locked' => (bool) $row['locked']];
    return [
        'ord' => $ord, 'template_id' => (int) $q['tid'], 'stable_id' => $q['stable_id'], 'mode' => $q['mode'], 'type' => $q['type'],
        'text' => $v ? lib_pick($v, 'text', $lang) : '', 'options' => $options,
        'mine' => array_map($pub, $mineRows),
        'partner_locked' => !$blocked && (bool) $partnerRows,
        'revealed' => $revealed,
        // Le contenu du partenaire ne sort jamais avant la révélation ; au-delà, seul ce qu'il a choisi de
        // partager est inclus (§ 2 « garder pour moi / partager / passer »).
        'partner' => $revealed ? array_values(array_filter(array_map($pub, $partnerRows), fn($r) => $r['share'] !== 'private')) : [],
    ];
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
    return [
        'id' => (int) $session['id'], 'code' => $session['code'], 'mode' => $session['mode'], 'play_mode' => $session['play_mode'],
        'relation' => $session['relation'], 'lang' => $session['lang'], 'status' => $session['status'],
        'role' => $role, 'is_host' => (int) $session['host_uid'] === $uid, 'has_partner' => $partnerUid > 0,
        'total' => $total, 'my_progress' => $myDone,
    ];
}

function duo_state_action(PDO $pdo, int $uid): void
{
    $session = duo_find($pdo, $_GET['session'] ?? 0);
    $sessionId = (int) $session['id'];
    $role = duo_require_participant($pdo, $sessionId, $uid);
    $partnerUid = duo_partner_uid($pdo, $sessionId, $role);
    duo_release_if_blocked($pdo, $sessionId, $uid, $partnerUid);
    $session = duo_find($pdo, $sessionId);
    $lang = impact_lang((string) ($_GET['lang'] ?? $session['lang']));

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
    $sessionId = (int) $session['id'];
    $role = duo_require_participant($pdo, $sessionId, $uid);
    duo_release_if_blocked($pdo, $sessionId, $uid, duo_partner_uid($pdo, $sessionId, $role));
    $session = duo_find($pdo, $sessionId);
    if (!in_array($session['status'], ['in_progress'], true)) fail('invalid', 400);
    $ord = (int) ($b['ord'] ?? 0);
    $s = $pdo->prepare('SELECT t.type, q.version_id FROM duo_questions q JOIN lib_templates t ON t.id = q.template_id WHERE q.session_id = ? AND q.ord = ?');
    $s->execute([$sessionId, $ord]);
    $q = $s->fetch();
    if (!$q) fail('not_found', 404);
    $type = $q['type'];

    // K : A répond pour elle-même (« answer »), B devine (« guess »). Les autres expériences : chacun
    // répond pour lui-même (« answer »). Jamais l'inverse : une tentative de deviner alors qu'on est A
    // (ou réciproquement) est refusée, la devinette n'aurait aucun sens.
    $kind = 'answer';
    if ($session['mode'] === 'how_well_do_you_know_me') $kind = $role === 'A' ? 'answer' : 'guess';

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
        if (!$ok->fetchColumn()) duo_fail_fields(['option_key' => 'Choix inconnu pour cette question.']);
    }
    if ($type === 'open' && $text === '') duo_fail_fields(['text' => 'Réponse requise (ou utilise duo_skip).']);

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
    $sessionId = (int) $session['id'];
    $role = duo_require_participant($pdo, $sessionId, $uid);
    duo_release_if_blocked($pdo, $sessionId, $uid, duo_partner_uid($pdo, $sessionId, $role));
    $session = duo_find($pdo, $sessionId);
    if (!in_array($session['status'], ['in_progress'], true)) fail('invalid', 400);
    $ord = (int) ($b['ord'] ?? 0);
    $kind = $session['mode'] === 'how_well_do_you_know_me' ? ($role === 'A' ? 'answer' : 'guess') : 'answer';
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
    $partnerUid = duo_partner_uid($pdo, $sessionId, $role);
    $pdo->prepare("UPDATE duo_sessions SET status = 'canceled', ended_at = ?, updated = ? WHERE id = ?")->execute([time(), time(), $sessionId]);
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
    ok();
}
