<?php
/**
 * « Our Impact » (docs/impact-2.2.0-spec.md § 4) : espace privé permanent entre deux comptes, proposé
 * après une session « Between Us » terminée et créé uniquement après accord distinct des deux (jamais
 * automatique, jamais de fusion de comptes). Chargé par api.php pour les actions ourimpact_*, après
 * lib/duo.php dont il réutilise les fonctions (duo_find, duo_role, duo_partner_uid, duo_fail_fields) —
 * cette dépendance est sûre car duo.php est chargé sans condition dans api.php, à la différence de
 * lib/play.php (chargement conditionnel, jamais une dépendance de duo.php ni de ce fichier).
 *
 * Confidentialité : la question du jour / le défi de la semaine réutilisent la même règle structurelle que
 * duo.php (ourimpact_prompt_view() ne révèle la réponse du partenaire que lorsque les deux ont verrouillé).
 * Dans l'espace lui-même (souvenirs, objectifs, messages), les deux membres se voient mutuellement — ce
 * n'est pas une révélation différée comme Between Us, c'est un journal partagé une fois l'espace accepté.
 */
declare(strict_types=1);

const OURIMPACT_PROMPT_MODES = ['how_well_do_you_know_me', 'what_connects_us', 'do_you_remember', 'things_i_never_told_you', 'our_impact_on_each_other'];

function ourimpact_route(string $action, bool $isPost, array $b): void
{
    $pdo = db();
    // Interrupteur propre (reporté après 2.2.0) : Between Us peut être actif sans Our Impact.
    if (!IMPACT_BETWEEN_US_ENABLED || !IMPACT_OUR_IMPACT_ENABLED) fail('disabled', 404);
    $u = require_user();
    $uid = (int) $u['id'];

    switch ($action) {
        case 'ourimpact_propose':        ourimpact_propose($pdo, $uid, $b); break;
        case 'ourimpact_accept':         ourimpact_accept($pdo, $uid, $b); break;
        case 'ourimpact_decline':        ourimpact_decline($pdo, $uid, $b); break;
        case 'ourimpact_leave':          ourimpact_leave($pdo, $uid, $b); break;
        case 'ourimpact_my':             ourimpact_my($pdo, $uid); break;
        case 'ourimpact_get':            ok(['space' => ourimpact_public($pdo, (int) ($_GET['space'] ?? 0), $uid)]); break;
        case 'ourimpact_history':        ourimpact_history($pdo, $uid); break;
        case 'ourimpact_settings':       ourimpact_settings($pdo, $uid, $b); break;
        case 'ourimpact_memories_list':  ourimpact_memories_list($pdo, $uid); break;
        case 'ourimpact_memory_add':     ourimpact_memory_add($pdo, $uid, $b); break;
        case 'ourimpact_memory_edit':    ourimpact_memory_edit($pdo, $uid, $b); break;
        case 'ourimpact_memory_delete':  ourimpact_memory_delete($pdo, $uid, $b); break;
        case 'ourimpact_goals_list':     ourimpact_goals_list($pdo, $uid); break;
        case 'ourimpact_goal_add':       ourimpact_goal_add($pdo, $uid, $b); break;
        case 'ourimpact_goal_done':      ourimpact_goal_done($pdo, $uid, $b); break;
        case 'ourimpact_goal_abandon':   ourimpact_goal_abandon($pdo, $uid, $b); break;
        case 'ourimpact_messages_list':  ourimpact_messages_list($pdo, $uid); break;
        case 'ourimpact_message_send':   ourimpact_message_send($pdo, $uid, $b); break;
        case 'ourimpact_message_delete': ourimpact_message_delete($pdo, $uid, $b); break;
        case 'ourimpact_prompt':         ourimpact_prompt_get($pdo, $uid); break;
        case 'ourimpact_prompt_answer':  ourimpact_prompt_answer($pdo, $uid, $b); break;
        case 'ourimpact_export':         ourimpact_export($pdo, $uid); break;
        default: fail('unknown', 404);
    }
}

/* -------------------------------------------------------------------------- utilitaires */

/** Ferme l'espace si un blocage existe entre les deux membres (la fonctionnalité de blocage est générale,
 * pas propre à Our Impact — même logique d'auto-guérison que duo_release_if_no_pending_invite). */
function ourimpact_release_if_blocked(PDO $pdo, array $space): array
{
    if (!in_array($space['status'], ['proposed', 'active'], true)) return $space;
    $s = $pdo->prepare('SELECT 1 FROM blocks WHERE (uid = ? AND target = ?) OR (uid = ? AND target = ?)');
    $s->execute([(int) $space['member_lo'], (int) $space['member_hi'], (int) $space['member_hi'], (int) $space['member_lo']]);
    if ($s->fetchColumn()) {
        $now = time();
        $pdo->prepare("UPDATE ourimpact_spaces SET status = 'closed', close_reason = 'blocked', closed_at = ?, updated = ? WHERE id = ?")
            ->execute([$now, $now, $space['id']]);
        $space['status'] = 'closed';
        $space['close_reason'] = 'blocked';
    }
    return $space;
}

/** Espace trouvé, $uid vérifié comme membre (403 sinon, 404 si l'espace n'existe pas). */
function ourimpact_require_member(PDO $pdo, int $spaceId, int $uid): array
{
    $s = $pdo->prepare('SELECT * FROM ourimpact_spaces WHERE id = ?');
    $s->execute([$spaceId]);
    $space = $s->fetch();
    if (!$space) fail('not_found', 404);
    if ((int) $space['member_lo'] !== $uid && (int) $space['member_hi'] !== $uid) fail('auth', 403);
    return ourimpact_release_if_blocked($pdo, $space);
}

function ourimpact_partner_uid(array $space, int $uid): int
{
    return (int) $space['member_lo'] === $uid ? (int) $space['member_hi'] : (int) $space['member_lo'];
}

function ourimpact_public(PDO $pdo, int $spaceId, int $uid): array
{
    $space = ourimpact_require_member($pdo, $spaceId, $uid);
    $partnerUid = ourimpact_partner_uid($space, $uid);
    $u = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $u->execute([$partnerUid]);
    $isLo = (int) $space['member_lo'] === $uid;
    return [
        'id' => (int) $space['id'], 'status' => $space['status'], 'relation' => $space['relation'], 'lang' => $space['lang'],
        'is_proposer' => (int) $space['proposed_by'] === $uid, 'partner_name' => (string) $u->fetchColumn(),
        'daily_question' => (bool) ($isLo ? $space['daily_question_a'] : $space['daily_question_b']),
        'daily_question_partner' => (bool) ($isLo ? $space['daily_question_b'] : $space['daily_question_a']),
        'weekly_challenge' => (bool) ($isLo ? $space['weekly_challenge_a'] : $space['weekly_challenge_b']),
        'weekly_challenge_partner' => (bool) ($isLo ? $space['weekly_challenge_b'] : $space['weekly_challenge_a']),
        'created' => (int) $space['created'], 'accepted_at' => (int) $space['accepted_at'],
        'closed_at' => (int) $space['closed_at'], 'close_reason' => $space['close_reason'],
    ];
}

/* ------------------------------------------------------------------------- cycle de vie de l'espace */

function ourimpact_propose(PDO $pdo, int $uid, array $b): void
{
    $session = duo_find($pdo, $b['session'] ?? 0);
    $role = duo_require_participant($pdo, (int) $session['id'], $uid);
    if ($session['status'] !== 'completed') fail('invalid', 400);
    $partnerUid = duo_partner_uid($pdo, (int) $session['id'], $role);
    if (!$partnerUid) fail('invalid', 400);
    $lo = min($uid, $partnerUid);
    $hi = max($uid, $partnerUid);

    $s = $pdo->prepare("SELECT 1 FROM ourimpact_spaces WHERE member_lo = ? AND member_hi = ? AND status IN ('proposed', 'active')");
    $s->execute([$lo, $hi]);
    if ($s->fetchColumn()) fail('exists', 409);

    $now = time();
    $pdo->prepare('INSERT INTO ourimpact_spaces (member_lo, member_hi, proposed_by, source_session_id, relation, lang, status, created, updated) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$lo, $hi, $uid, (int) $session['id'], (string) $session['relation'], (string) $session['lang'], 'proposed', $now, $now]);
    $spaceId = (int) $pdo->lastInsertId();
    $n = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $n->execute([$uid]);
    notify($pdo, $partnerUid, 'ourimpact.space_proposed', ['actor' => (string) $n->fetchColumn(), 'space_id' => $spaceId], 'ourimpact:' . $spaceId . ':proposed', $uid);
    ok(['space' => ourimpact_public($pdo, $spaceId, $uid)]);
}

function ourimpact_accept(PDO $pdo, int $uid, array $b): void
{
    $space = ourimpact_require_member($pdo, (int) ($b['space'] ?? 0), $uid);
    if ($space['status'] !== 'proposed') fail('invalid', 400);
    if ((int) $space['proposed_by'] === $uid) fail('invalid', 400); // seul l'autre membre peut accepter
    $now = time();
    $pdo->prepare("UPDATE ourimpact_spaces SET status = 'active', accepted_at = ?, updated = ? WHERE id = ?")->execute([$now, $now, $space['id']]);
    $n = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $n->execute([$uid]);
    notify($pdo, (int) $space['proposed_by'], 'ourimpact.space_accepted', ['actor' => (string) $n->fetchColumn(), 'space_id' => (int) $space['id']], 'ourimpact:' . $space['id'] . ':accepted', $uid);
    ok(['space' => ourimpact_public($pdo, (int) $space['id'], $uid)]);
}

function ourimpact_decline(PDO $pdo, int $uid, array $b): void
{
    $space = ourimpact_require_member($pdo, (int) ($b['space'] ?? 0), $uid);
    if ($space['status'] !== 'proposed') fail('invalid', 400);
    if ((int) $space['proposed_by'] === $uid) fail('invalid', 400);
    $now = time();
    $pdo->prepare("UPDATE ourimpact_spaces SET status = 'declined', closed_by = ?, closed_at = ?, updated = ? WHERE id = ?")
        ->execute([$uid, $now, $now, $space['id']]);
    $n = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $n->execute([$uid]);
    notify($pdo, (int) $space['proposed_by'], 'ourimpact.space_declined', ['actor' => (string) $n->fetchColumn(), 'space_id' => (int) $space['id']], 'ourimpact:' . $space['id'] . ':declined', $uid);
    ok();
}

/** Quitter : ferme l'espace pour les deux (retrait de la proposition par son auteur compris). Message
 * neutre côté client ; les données existantes ne sont pas supprimées automatiquement (ourimpact_export
 * reste disponible), seul l'accès partagé futur est coupé (§ 4 « politique de conservation »). */
function ourimpact_leave(PDO $pdo, int $uid, array $b): void
{
    $space = ourimpact_require_member($pdo, (int) ($b['space'] ?? 0), $uid);
    if (!in_array($space['status'], ['proposed', 'active'], true)) fail('invalid', 400);
    $now = time();
    $pdo->prepare("UPDATE ourimpact_spaces SET status = 'closed', close_reason = 'left', closed_by = ?, closed_at = ?, updated = ? WHERE id = ?")
        ->execute([$uid, $now, $now, $space['id']]);
    $partnerUid = ourimpact_partner_uid($space, $uid);
    $n = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $n->execute([$uid]);
    notify($pdo, $partnerUid, 'ourimpact.space_closed', ['actor' => (string) $n->fetchColumn(), 'space_id' => (int) $space['id']], 'ourimpact:' . $space['id'] . ':closed', $uid);
    ok();
}

function ourimpact_my(PDO $pdo, int $uid): void
{
    $s = $pdo->prepare('SELECT id FROM ourimpact_spaces WHERE member_lo = ? OR member_hi = ? ORDER BY updated DESC LIMIT 50');
    $s->execute([$uid, $uid]);
    ok(['items' => array_map(fn($id) => ourimpact_public($pdo, (int) $id, $uid), $s->fetchAll(PDO::FETCH_COLUMN))]);
}

/** Historique des sessions Between Us entre les deux membres — lecture seule, pas de copie des données. */
function ourimpact_history(PDO $pdo, int $uid): void
{
    $space = ourimpact_require_member($pdo, (int) ($_GET['space'] ?? 0), $uid);
    $s = $pdo->prepare('
        SELECT s.id, s.code, s.mode, s.play_mode, s.status, s.started_at, s.ended_at
        FROM duo_sessions s
        JOIN duo_participants pa ON pa.session_id = s.id AND pa.uid = ?
        JOIN duo_participants pb ON pb.session_id = s.id AND pb.uid = ?
        WHERE s.deleted = 0
        ORDER BY s.created DESC
    ');
    $s->execute([(int) $space['member_lo'], (int) $space['member_hi']]);
    ok(['items' => array_map(fn($r) => [
        'id' => (int) $r['id'], 'code' => $r['code'], 'mode' => $r['mode'], 'play_mode' => $r['play_mode'],
        'status' => $r['status'], 'started_at' => (int) $r['started_at'], 'ended_at' => (int) $r['ended_at'],
    ], $s->fetchAll())]);
}

/** Opt-in propre à chaque membre pour la question du jour / le défi de la semaine (§ 4 « opt-in et réglables »). */
function ourimpact_settings(PDO $pdo, int $uid, array $b): void
{
    $space = ourimpact_require_member($pdo, (int) ($b['space'] ?? 0), $uid);
    if ($space['status'] !== 'active') fail('invalid', 400);
    $isLo = (int) $space['member_lo'] === $uid;
    $sets = [];
    $vals = [];
    if (isset($b['daily_question'])) { $sets[] = ($isLo ? 'daily_question_a' : 'daily_question_b') . ' = ?'; $vals[] = !empty($b['daily_question']) ? 1 : 0; }
    if (isset($b['weekly_challenge'])) { $sets[] = ($isLo ? 'weekly_challenge_a' : 'weekly_challenge_b') . ' = ?'; $vals[] = !empty($b['weekly_challenge']) ? 1 : 0; }
    if ($sets) {
        $vals[] = time();
        $vals[] = $space['id'];
        $pdo->prepare('UPDATE ourimpact_spaces SET ' . implode(', ', $sets) . ', updated = ? WHERE id = ?')->execute($vals);
    }
    ok(['space' => ourimpact_public($pdo, (int) $space['id'], $uid)]);
}

/** Export limité aux données de cet espace que $uid est autorisé à voir (§ 4 « export individuel limité
 * aux données autorisées ») — les deux membres se voient mutuellement une fois l'espace actif, donc ceci
 * reprend exactement ce que les listes ci-dessous exposent déjà, sans filtrage supplémentaire. */
function ourimpact_export(PDO $pdo, int $uid): void
{
    $space = ourimpact_require_member($pdo, (int) ($_GET['space'] ?? 0), $uid);
    $mem = $pdo->prepare('SELECT * FROM ourimpact_memories WHERE space_id = ? ORDER BY created');
    $mem->execute([$space['id']]);
    $goals = $pdo->prepare('SELECT * FROM ourimpact_goals WHERE space_id = ? ORDER BY created');
    $goals->execute([$space['id']]);
    $msgs = $pdo->prepare('SELECT * FROM ourimpact_messages WHERE space_id = ? ORDER BY id');
    $msgs->execute([$space['id']]);
    ok([
        'space' => ourimpact_public($pdo, (int) $space['id'], $uid),
        'memories' => array_map('ourimpact_memory_view', $mem->fetchAll()),
        'goals' => array_map(fn($g) => ourimpact_goal_view($g), $goals->fetchAll()),
        'messages' => array_map('ourimpact_message_view', $msgs->fetchAll()),
    ]);
}

/* -------------------------------------------------------------------------------- souvenirs */

function ourimpact_memory_view(array $m): array
{
    return [
        'id' => (int) $m['id'], 'author_uid' => (int) $m['author_uid'], 'title' => $m['title'],
        'memory_date' => $m['memory_date'], 'text' => $m['text'], 'created' => (int) $m['created'], 'updated' => (int) $m['updated'],
    ];
}

function ourimpact_valid_date_or_fail(string $date, string $field): void
{
    if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) duo_fail_fields([$field => 'Date invalide.']);
}

function ourimpact_memories_list(PDO $pdo, int $uid): void
{
    $space = ourimpact_require_member($pdo, (int) ($_GET['space'] ?? 0), $uid);
    $limit = max(1, min(50, (int) ($_GET['limit'] ?? 20)));
    $offset = max(0, (int) ($_GET['offset'] ?? 0));
    $s = $pdo->prepare('SELECT * FROM ourimpact_memories WHERE space_id = ? ORDER BY created DESC LIMIT ? OFFSET ?');
    $s->bindValue(1, $space['id'], PDO::PARAM_INT);
    $s->bindValue(2, $limit, PDO::PARAM_INT);
    $s->bindValue(3, $offset, PDO::PARAM_INT);
    $s->execute();
    ok(['items' => array_map('ourimpact_memory_view', $s->fetchAll())]);
}

function ourimpact_memory_add(PDO $pdo, int $uid, array $b): void
{
    $space = ourimpact_require_member($pdo, (int) ($b['space'] ?? 0), $uid);
    if ($space['status'] !== 'active') fail('invalid', 400);
    $title = str_clean((string) ($b['title'] ?? ''), 120);
    $text = str_clean((string) ($b['text'] ?? ''), 4000);
    $date = (string) ($b['memory_date'] ?? '');
    ourimpact_valid_date_or_fail($date, 'memory_date');
    if ($title === '' && $text === '') duo_fail_fields(['title' => 'Titre ou texte requis.']);
    $now = time();
    $pdo->prepare('INSERT INTO ourimpact_memories (space_id, author_uid, title, memory_date, text, created, updated) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$space['id'], $uid, $title, $date, $text, $now, $now]);
    $memoryId = (int) $pdo->lastInsertId();
    $n = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $n->execute([$uid]);
    // ref ne porte jamais le texte du souvenir, seulement son id (notify.php : jamais de contenu privé).
    notify($pdo, ourimpact_partner_uid($space, $uid), 'ourimpact.memory_proposed', ['actor' => (string) $n->fetchColumn(), 'space_id' => (int) $space['id'], 'memory_id' => $memoryId], 'ourimpact:memory:' . $memoryId, $uid);
    ok(['id' => $memoryId]);
}

/** Souvenir trouvé, $uid vérifié membre de son espace ET auteur (403 sinon) — modification/suppression
 * réservées à l'auteur (§ 4 « gérer leurs propres contributions »). */
function ourimpact_memory_owned(PDO $pdo, int $id, int $uid): array
{
    $s = $pdo->prepare('SELECT * FROM ourimpact_memories WHERE id = ?');
    $s->execute([$id]);
    $m = $s->fetch();
    if (!$m) fail('not_found', 404);
    ourimpact_require_member($pdo, (int) $m['space_id'], $uid);
    if ((int) $m['author_uid'] !== $uid) fail('auth', 403);
    return $m;
}

function ourimpact_memory_edit(PDO $pdo, int $uid, array $b): void
{
    $m = ourimpact_memory_owned($pdo, (int) ($b['id'] ?? 0), $uid);
    $title = str_clean((string) ($b['title'] ?? $m['title']), 120);
    $text = str_clean((string) ($b['text'] ?? $m['text']), 4000);
    $date = (string) ($b['memory_date'] ?? $m['memory_date']);
    ourimpact_valid_date_or_fail($date, 'memory_date');
    $pdo->prepare('UPDATE ourimpact_memories SET title = ?, memory_date = ?, text = ?, updated = ? WHERE id = ?')
        ->execute([$title, $date, $text, time(), $m['id']]);
    ok();
}

function ourimpact_memory_delete(PDO $pdo, int $uid, array $b): void
{
    $m = ourimpact_memory_owned($pdo, (int) ($b['id'] ?? 0), $uid);
    $pdo->prepare('DELETE FROM ourimpact_memories WHERE id = ?')->execute([$m['id']]);
    ok();
}

/* --------------------------------------------------------------------------------- objectifs */

function ourimpact_goal_view(array $g): array
{
    return [
        'id' => (int) $g['id'], 'title' => $g['title'], 'target_date' => $g['target_date'], 'status' => $g['status'],
        'created_by' => (int) $g['created_by'], 'done_lo' => (int) $g['done_lo'] > 0, 'done_hi' => (int) $g['done_hi'] > 0,
        'created' => (int) $g['created'],
    ];
}

function ourimpact_goals_list(PDO $pdo, int $uid): void
{
    $space = ourimpact_require_member($pdo, (int) ($_GET['space'] ?? 0), $uid);
    $s = $pdo->prepare('SELECT * FROM ourimpact_goals WHERE space_id = ? ORDER BY created DESC');
    $s->execute([$space['id']]);
    ok(['items' => array_map('ourimpact_goal_view', $s->fetchAll())]);
}

function ourimpact_goal_add(PDO $pdo, int $uid, array $b): void
{
    $space = ourimpact_require_member($pdo, (int) ($b['space'] ?? 0), $uid);
    if ($space['status'] !== 'active') fail('invalid', 400);
    $title = str_clean((string) ($b['title'] ?? ''), 160);
    if ($title === '') duo_fail_fields(['title' => 'Titre requis.']);
    $date = (string) ($b['target_date'] ?? '');
    ourimpact_valid_date_or_fail($date, 'target_date');
    $now = time();
    $pdo->prepare('INSERT INTO ourimpact_goals (space_id, title, target_date, created_by, status, created, updated) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$space['id'], $title, $date, $uid, 'active', $now, $now]);
    $goalId = (int) $pdo->lastInsertId();
    $n = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $n->execute([$uid]);
    notify($pdo, ourimpact_partner_uid($space, $uid), 'ourimpact.goal_updated', ['actor' => (string) $n->fetchColumn(), 'space_id' => (int) $space['id'], 'goal_id' => $goalId, 'status' => 'active'], 'ourimpact:goal:' . $goalId . ':added', $uid);
    ok(['id' => $goalId]);
}

/** Objectif trouvé avec son espace joint, $uid vérifié membre (403 sinon, 404 si introuvable). */
function ourimpact_goal_find(PDO $pdo, int $id, int $uid): array
{
    $s = $pdo->prepare('SELECT g.*, s.member_lo, s.member_hi, s.status AS space_status FROM ourimpact_goals g JOIN ourimpact_spaces s ON s.id = g.space_id WHERE g.id = ?');
    $s->execute([$id]);
    $g = $s->fetch();
    if (!$g) fail('not_found', 404);
    if ((int) $g['member_lo'] !== $uid && (int) $g['member_hi'] !== $uid) fail('auth', 403);
    return $g;
}

/** Chacun valide sa propre contribution (§ 4) ; l'objectif passe « done » seulement quand les deux l'ont fait. */
function ourimpact_goal_done(PDO $pdo, int $uid, array $b): void
{
    $g = ourimpact_goal_find($pdo, (int) ($b['id'] ?? 0), $uid);
    if ($g['space_status'] !== 'active') fail('invalid', 400);
    if ($g['status'] !== 'active') fail('invalid', 400);
    $isLo = (int) $g['member_lo'] === $uid;
    $col = $isLo ? 'done_lo' : 'done_hi';
    $otherDone = (int) ($isLo ? $g['done_hi'] : $g['done_lo']) > 0;
    $now = time();
    $newStatus = $otherDone ? 'done' : 'active';
    $pdo->prepare("UPDATE ourimpact_goals SET $col = ?, status = ?, updated = ? WHERE id = ?")->execute([$now, $newStatus, $now, $g['id']]);
    $partnerUid = $isLo ? (int) $g['member_hi'] : (int) $g['member_lo'];
    $n = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $n->execute([$uid]);
    notify($pdo, $partnerUid, 'ourimpact.goal_updated', ['actor' => (string) $n->fetchColumn(), 'space_id' => (int) $g['space_id'], 'goal_id' => (int) $g['id'], 'status' => $newStatus], 'ourimpact:goal:' . $g['id'] . ':done:' . $uid, $uid);
    ok();
}

function ourimpact_goal_abandon(PDO $pdo, int $uid, array $b): void
{
    $g = ourimpact_goal_find($pdo, (int) ($b['id'] ?? 0), $uid);
    if ($g['status'] === 'abandoned') fail('invalid', 400);
    $pdo->prepare("UPDATE ourimpact_goals SET status = 'abandoned', updated = ? WHERE id = ?")->execute([time(), $g['id']]);
    ok();
}

/* --------------------------------------------------------------------------------- messages (texte) */

function ourimpact_message_view(array $m): array
{
    return [
        'id' => (int) $m['id'], 'sender_uid' => (int) $m['sender_uid'], 'created' => (int) $m['created'],
        'text' => (int) $m['deleted'] ? null : $m['text'], 'deleted' => (bool) $m['deleted'],
    ];
}

function ourimpact_messages_list(PDO $pdo, int $uid): void
{
    $space = ourimpact_require_member($pdo, (int) ($_GET['space'] ?? 0), $uid);
    $limit = max(1, min(50, (int) ($_GET['limit'] ?? 30)));
    $beforeId = (int) ($_GET['before_id'] ?? 0);
    if ($beforeId > 0) {
        $s = $pdo->prepare('SELECT * FROM ourimpact_messages WHERE space_id = ? AND id < ? ORDER BY id DESC LIMIT ?');
        $s->bindValue(1, $space['id'], PDO::PARAM_INT);
        $s->bindValue(2, $beforeId, PDO::PARAM_INT);
        $s->bindValue(3, $limit, PDO::PARAM_INT);
    } else {
        $s = $pdo->prepare('SELECT * FROM ourimpact_messages WHERE space_id = ? ORDER BY id DESC LIMIT ?');
        $s->bindValue(1, $space['id'], PDO::PARAM_INT);
        $s->bindValue(2, $limit, PDO::PARAM_INT);
    }
    $s->execute();
    ok(['items' => array_reverse(array_map('ourimpact_message_view', $s->fetchAll()))]);
}

function ourimpact_message_send(PDO $pdo, int $uid, array $b): void
{
    $space = ourimpact_require_member($pdo, (int) ($b['space'] ?? 0), $uid);
    if ($space['status'] !== 'active') fail('invalid', 400);
    rate('ourimpact_msg', 30, 60);
    $text = str_clean((string) ($b['text'] ?? ''), 2000);
    if ($text === '') duo_fail_fields(['text' => 'Message vide.']);
    $now = time();
    $pdo->prepare('INSERT INTO ourimpact_messages (space_id, sender_uid, text, created) VALUES (?, ?, ?, ?)')->execute([$space['id'], $uid, $text, $now]);
    $messageId = (int) $pdo->lastInsertId();
    $n = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $n->execute([$uid]);
    // ref ne porte jamais le texte du message, seulement son id.
    notify($pdo, ourimpact_partner_uid($space, $uid), 'ourimpact.message_received', ['actor' => (string) $n->fetchColumn(), 'space_id' => (int) $space['id'], 'message_id' => $messageId], 'ourimpact:message:' . $messageId, $uid);
    ok(['id' => $messageId]);
}

/** Suppression réservée à l'auteur (§ 9 « lecture, arrêt, suppression par l'auteur selon règles ») —
 * conserve la ligne (ordre/pagination stables) mais vide le texte, pas de suppression physique. */
function ourimpact_message_delete(PDO $pdo, int $uid, array $b): void
{
    $id = (int) ($b['id'] ?? 0);
    $s = $pdo->prepare('SELECT m.*, s.member_lo, s.member_hi FROM ourimpact_messages m JOIN ourimpact_spaces s ON s.id = m.space_id WHERE m.id = ?');
    $s->execute([$id]);
    $m = $s->fetch();
    if (!$m) fail('not_found', 404);
    if ((int) $m['member_lo'] !== $uid && (int) $m['member_hi'] !== $uid) fail('auth', 403);
    if ((int) $m['sender_uid'] !== $uid) fail('auth', 403);
    $pdo->prepare("UPDATE ourimpact_messages SET deleted = 1, deleted_at = ?, text = '' WHERE id = ?")->execute([time(), $id]);
    ok();
}

/* ------------------------------------------------------------------- question du jour / défi de la semaine */

function ourimpact_period_key(string $kind): string
{
    return $kind === 'weekly' ? gmdate('o-\WW') : gmdate('Y-m-d');
}

/** Modèle jamais répété tant que le fonds de la bibliothèque (5 expériences Between Us) n'est pas épuisé
 * pour cet espace ; au-delà, le cycle reprend plutôt que d'échouer. */
function ourimpact_pick_template(PDO $pdo, int $spaceId): array
{
    // AND EXISTS (...) : un modèle publié dont la seule version a depuis été archivée (incrément 5b) ne
    // doit jamais être choisi, pas seulement filtré après coup — sinon $versionId = 0 serait inséré dans
    // ourimpact_prompts (clé étrangère invalide ou prompt sans texte).
    $existsPublishedVersion = "EXISTS (SELECT 1 FROM lib_versions v WHERE v.template_id = lib_templates.id AND v.status = 'published')";
    $placeholders = implode(',', array_fill(0, count(OURIMPACT_PROMPT_MODES), '?'));
    $s = $pdo->prepare("SELECT id FROM lib_templates WHERE status = 'published' AND mode IN ($placeholders) AND $existsPublishedVersion AND id NOT IN (SELECT template_id FROM ourimpact_prompts WHERE space_id = ?) ORDER BY RANDOM() LIMIT 1");
    $s->execute([...OURIMPACT_PROMPT_MODES, $spaceId]);
    $tid = $s->fetchColumn();
    if (!$tid) {
        $s = $pdo->prepare("SELECT id FROM lib_templates WHERE status = 'published' AND mode IN ($placeholders) AND $existsPublishedVersion ORDER BY RANDOM() LIMIT 1");
        $s->execute(OURIMPACT_PROMPT_MODES);
        $tid = $s->fetchColumn();
    }
    if (!$tid) fail('not_found', 404);
    // Dernière version PUBLIÉE (jamais un brouillon admin) : même règle que lib_latest_version() dans
    // library.php, dupliquée ici par isolation (ourimpact.php ne dépend jamais de library.php).
    $v = $pdo->prepare("SELECT id FROM lib_versions WHERE template_id = ? AND status = 'published' ORDER BY version DESC LIMIT 1");
    $v->execute([(int) $tid]);
    $versionId = (int) $v->fetchColumn();
    // Garde-fou de défense en profondeur : avec le filtre EXISTS ci-dessus, ce cas ne devrait jamais se
    // produire, mais on ne laisse jamais un version_id = 0 atteindre l'INSERT dans ourimpact_prompts.
    if (!$versionId) fail('not_found', 404);
    return [(int) $tid, $versionId];
}

/** Même règle de confidentialité structurelle que duo_question_for() : jamais la réponse du partenaire
 * avant que les deux aient verrouillé la leur pour cette période. */
function ourimpact_prompt_view(PDO $pdo, int $promptId, int $uid, int $partnerUid, string $lang): array
{
    $s = $pdo->prepare('SELECT p.*, t.stable_id, t.type FROM ourimpact_prompts p JOIN lib_templates t ON t.id = p.template_id WHERE p.id = ?');
    $s->execute([$promptId]);
    $p = $s->fetch();
    $v = $pdo->prepare('SELECT * FROM lib_versions WHERE id = ?');
    $v->execute([(int) $p['version_id']]);
    $version = $v->fetch();
    $opts = $pdo->prepare('SELECT * FROM lib_options WHERE version_id = ? ORDER BY ord');
    $opts->execute([(int) $p['version_id']]);
    $options = array_map(fn($o) => ['id' => $o['option_key'], 'text' => lib_pick($o, 'text', $lang)], $opts->fetchAll());

    $mine = $pdo->prepare('SELECT * FROM ourimpact_prompt_answers WHERE prompt_id = ? AND uid = ?');
    $mine->execute([$promptId, $uid]);
    $mineRow = $mine->fetch();
    $partner = $pdo->prepare('SELECT * FROM ourimpact_prompt_answers WHERE prompt_id = ? AND uid = ?');
    $partner->execute([$promptId, $partnerUid]);
    $partnerRow = $partner->fetch();
    $bothLocked = (bool) ($mineRow['locked'] ?? 0) && (bool) ($partnerRow['locked'] ?? 0);

    return [
        'id' => $promptId, 'period_key' => $p['period_key'], 'kind' => $p['kind'], 'stable_id' => $p['stable_id'], 'type' => $p['type'],
        'text' => $version ? lib_pick($version, 'text', $lang) : '', 'options' => $options,
        'mine' => $mineRow ? ['option_key' => $mineRow['option_key'], 'text' => $mineRow['text'], 'locked' => (bool) $mineRow['locked']] : null,
        'partner_locked' => (bool) ($partnerRow['locked'] ?? 0),
        'revealed' => $bothLocked,
        'partner' => $bothLocked ? ['option_key' => $partnerRow['option_key'], 'text' => $partnerRow['text']] : null,
    ];
}

/** Lazy : crée la question de la période en cours à la première consultation ; exige l'opt-in des deux
 * membres (§ 4 « opt-in et réglables ») — sinon une case ne partagerait un contenu qu'à moitié accepté. */
function ourimpact_prompt_get(PDO $pdo, int $uid): void
{
    $space = ourimpact_require_member($pdo, (int) ($_GET['space'] ?? 0), $uid);
    $kind = (string) ($_GET['kind'] ?? 'daily');
    if (!in_array($kind, ['daily', 'weekly'], true)) fail('invalid', 400);
    $bothOptIn = $kind === 'daily'
        ? ((int) $space['daily_question_a'] && (int) $space['daily_question_b'])
        : ((int) $space['weekly_challenge_a'] && (int) $space['weekly_challenge_b']);
    if (!$bothOptIn) fail('disabled', 404);
    if ($space['status'] !== 'active') fail('invalid', 400);

    $period = ourimpact_period_key($kind);
    $find = $pdo->prepare('SELECT * FROM ourimpact_prompts WHERE space_id = ? AND kind = ? AND period_key = ?');
    $find->execute([$space['id'], $kind, $period]);
    $prompt = $find->fetch();
    if (!$prompt) {
        [$tid, $vid] = ourimpact_pick_template($pdo, (int) $space['id']);
        $now = time();
        try {
            $pdo->prepare('INSERT INTO ourimpact_prompts (space_id, kind, period_key, template_id, version_id, created) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$space['id'], $kind, $period, $tid, $vid, $now]);
            $promptId = (int) $pdo->lastInsertId();
        } catch (PDOException $e) {
            // Création concurrente par le partenaire entre le SELECT et l'INSERT : relire plutôt qu'échouer.
            $find->execute([$space['id'], $kind, $period]);
            $prompt = $find->fetch();
            if (!$prompt) throw $e;
            $promptId = (int) $prompt['id'];
        }
    } else {
        $promptId = (int) $prompt['id'];
    }
    $lang = impact_lang((string) ($_GET['lang'] ?? $space['lang']));
    ok(['prompt' => ourimpact_prompt_view($pdo, $promptId, $uid, ourimpact_partner_uid($space, $uid), $lang)]);
}

function ourimpact_prompt_answer(PDO $pdo, int $uid, array $b): void
{
    $space = ourimpact_require_member($pdo, (int) ($b['space'] ?? 0), $uid);
    if ($space['status'] !== 'active') fail('invalid', 400);
    $kind = (string) ($b['kind'] ?? 'daily');
    if (!in_array($kind, ['daily', 'weekly'], true)) fail('invalid', 400);
    $period = ourimpact_period_key($kind);
    $s = $pdo->prepare('SELECT * FROM ourimpact_prompts WHERE space_id = ? AND kind = ? AND period_key = ?');
    $s->execute([$space['id'], $kind, $period]);
    $prompt = $s->fetch();
    if (!$prompt) fail('not_found', 404); // ourimpact_prompt la crée d'abord

    $t = $pdo->prepare('SELECT type FROM lib_templates WHERE id = ?');
    $t->execute([(int) $prompt['template_id']]);
    $type = $t->fetchColumn();

    $optionKey = (string) ($b['option_key'] ?? '');
    $text = str_clean((string) ($b['text'] ?? ''), 2000);
    $needsOption = in_array($type, ['single_choice', 'impact'], true);
    if ($needsOption && $optionKey === '') duo_fail_fields(['option_key' => 'Choix requis.']);
    if (!$needsOption) $optionKey = '';
    if ($needsOption) {
        $ok = $pdo->prepare('SELECT 1 FROM lib_options WHERE version_id = ? AND option_key = ?');
        $ok->execute([(int) $prompt['version_id'], $optionKey]);
        if (!$ok->fetchColumn()) duo_fail_fields(['option_key' => 'Choix inconnu pour cette question.']);
    }
    if ($type === 'open' && $text === '') duo_fail_fields(['text' => 'Réponse requise.']);

    $s = $pdo->prepare('SELECT locked FROM ourimpact_prompt_answers WHERE prompt_id = ? AND uid = ?');
    $s->execute([$prompt['id'], $uid]);
    $existing = $s->fetch();
    if ($existing && (int) $existing['locked']) fail('locked', 409);
    $now = time();
    if ($existing) {
        $pdo->prepare('UPDATE ourimpact_prompt_answers SET option_key = ?, text = ?, locked = 1, updated = ? WHERE prompt_id = ? AND uid = ?')
            ->execute([$optionKey, $text, $now, $prompt['id'], $uid]);
    } else {
        $pdo->prepare('INSERT INTO ourimpact_prompt_answers (prompt_id, uid, option_key, text, locked, created, updated) VALUES (?, ?, ?, ?, 1, ?, ?)')
            ->execute([$prompt['id'], $uid, $optionKey, $text, $now, $now]);
    }
    $lang = impact_lang((string) ($b['lang'] ?? $space['lang']));
    ok(['prompt' => ourimpact_prompt_view($pdo, (int) $prompt['id'], $uid, ourimpact_partner_uid($space, $uid), $lang)]);
}
