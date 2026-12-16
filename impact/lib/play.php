<?php
/**
 * « Do You Know Me? », cercles et profils sociaux du défi Impact (application Impact Challenge, site).
 * Chargé par api.php pour les actions play_*, circle_*, social_* et mod_social*, après ses outils
 * (session, CSRF, rate, out/ok/fail) : ce fichier n'a pas de point d'entrée propre.
 *
 * Moteur des défis en direct — le serveur seul fait avancer la partie :
 *   DRAFT → SCHEDULED → LOBBY → QUESTION_READING → ANSWERING → ANSWER_REVEAL → INTERMISSION → … (5 manches,
 *   6/5/4/3/2 choix) → [TIE_BREAKER → ANSWER_REVEAL]* → FINISHED ; CANCELLED (hôte, personne d'inscrit).
 * Pas de WebSocket sur l'hébergement mutualisé : les clients interrogent play_state (≈ 1 s en jeu) et chaque
 * requête fait avancer la machine quand l'heure de fin de phase est passée, dans une transaction
 * BEGIN IMMEDIATE (une seule requête avance une phase donnée). Les phases s'enchaînent à heure fixe à partir
 * de la fin de la précédente : même sans aucun client connecté, la partie se déroule comme prévu.
 * Heures en millisecondes (horloge du serveur) ; les clients calculent le temps restant avec « now ».
 *
 * Règles provisoires (à confirmer, voir docs) : une mauvaise réponse ou l'absence de réponse élimine ; si
 * personne ne trouve, ceux qui ont répondu restent (l'absence de réponse élimine toujours ; si plus personne
 * n'est en lice, la partie se termine sans gagnant) ; après la 5e manche, s'il reste plus de
 * qualifiés que de places, départages ; ensuite, classement au nombre de bonnes réponses puis au temps cumulé.
 * La bonne réponse n'est jamais envoyée avant la fin de la manche (ni dans un aperçu public).
 */
declare(strict_types=1);

const PLAY_ROUND_OPTIONS = [1 => 6, 2 => 5, 3 => 4, 4 => 3, 5 => 2];
const PLAY_ROUNDS = 5;
const PLAY_TIES_MAX = 3;
const PLAY_GRACE_MS = 400;          // réponses acceptées jusqu'à 0,4 s après la fin affichée (réseau)
const PLAY_LIVE = ['LOBBY', 'QUESTION_READING', 'ANSWERING', 'ANSWER_REVEAL', 'INTERMISSION', 'TIE_BREAKER'];
const PLAY_RUNNING = ['QUESTION_READING', 'ANSWERING', 'ANSWER_REVEAL', 'INTERMISSION', 'TIE_BREAKER'];
const PLAY_OUT = ['eliminated', 'spectator', 'left'];
// Âge minimal des fonctions sociales (défis, cercles, profils), aligné sur Google Play : la seule source de
// cette règle. Le site (defi.php) et l'application lisent la valeur renvoyée par social_me, jamais une copie.
const SOCIAL_MIN_AGE = 16;
const SOCIAL_ADULT_AGE = 18;        // mineurs et majeurs ne sont jamais appariés
const CIRCLE_MATCH_KINDS = ['journey', 'perspectives', 'beginnings', 'unexpected'];
const SOCIAL_GOALS = ['health', 'studies', 'work', 'family', 'move', 'create', 'language', 'sport', 'money', 'friends', 'volunteer', 'calm'];
const SOCIAL_AVATARS = ['a1', 'a2', 'a3', 'a4', 'a5', 'a6', 'a7', 'a8', 'a9', 'a10', 'a11', 'a12'];
const REPORT_KINDS = ['user', 'game', 'game_msg', 'circle', 'circle_msg'];

function now_ms(): int
{
    return (int) floor(microtime(true) * 1000);
}

/** Réglage entier de l'admin (table meta « cfg. »), borné, avec sa valeur par défaut. */
function play_cfg(string $k, int $def, int $min, int $max): int
{
    $v = setting($k);
    if ($v === '' || !preg_match('/^\d+$/', $v)) return $def;
    return max($min, min($max, (int) $v));
}

function rows(string $sql, array $args = []): array
{
    $s = db()->prepare($sql);
    $s->execute($args);
    return $s->fetchAll();
}
function row1(string $sql, array $args = []): ?array
{
    $s = db()->prepare($sql);
    $s->execute($args);
    $r = $s->fetch();
    return $r ?: null;
}
function val(string $sql, array $args = [])
{
    $s = db()->prepare($sql);
    $s->execute($args);
    return $s->fetchColumn();
}
function run(string $sql, array $args = []): int
{
    $s = db()->prepare($sql);
    $s->execute($args);
    return $s->rowCount();
}

/** Erreur de validation détaillée champ par champ (le client affiche chaque message à sa place). */
function fail_fields(array $fields): void
{
    out(['error' => 'invalid', 'fields' => (object) $fields], 400);
}

/* ------------------------------------------------------------- profils */

function profile_of(int $uid): array
{
    return row1('SELECT * FROM profiles WHERE uid = ?', [$uid])
        ?? ['uid' => $uid, 'handle' => null, 'bio' => '', 'avatar' => '', 'birth_date' => '', 'social_ok' => 0, 'match_ok' => 0];
}

/** Date de naissance « AAAA-MM-JJ » réelle, depuis 1900 et pas dans le futur ; sinon null. */
function birth_date_parse(string $s): ?DateTimeImmutable
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) || (int) $m[1] < 1900 || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) return null;
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
    return $d && $d <= new DateTimeImmutable('today') ? $d : null;
}

/** Âge en années révolues, à la date du jour du serveur (IMPACT_TIMEZONE) : 16 ans le jour des 16 ans. */
function age_years(DateTimeImmutable $birth, ?DateTimeImmutable $today = null): int
{
    return $birth->diff($today ?? new DateTimeImmutable('today'))->y;
}

/**
 * Tranche d'âge à partir de la date de naissance complète (jamais affichée, jamais envoyée à d'autres) :
 * « too_young » sous SOCIAL_MIN_AGE (pas de fonctions sociales), « minor » jusqu'à 18 ans, « adult » ensuite ;
 * '' tant que la date n'est pas connue. Recalculée à chaque requête : l'accès s'ouvre le jour des 16 ans.
 */
function age_band(array $p): string
{
    $d = birth_date_parse((string) ($p['birth_date'] ?? ''));
    if (!$d) return '';
    $age = age_years($d);
    if ($age < SOCIAL_MIN_AGE) return 'too_young';
    return $age >= SOCIAL_ADULT_AGE ? 'adult' : 'minor';
}

/** Compte connecté qui a accepté d'apparaître dans les fonctions sociales (prénom et avatar visibles). */
function social_user(): array
{
    $u = require_user();
    $p = profile_of((int) $u['id']);
    if (!(int) $p['social_ok']) fail('consent', 403);
    // Âge vérifié à chaque action sociale, quel que soit le client (application, site, appel direct à l'API).
    if (!in_array(age_band($p), ['minor', 'adult'], true)) fail('age', 403);
    return $u;
}

/**
 * 2.4.0 : titre par défaut explicite d'un défi sans titre (« هل تعرف محمد؟ », « Connais-tu Mohammed ? »),
 * depuis le prénom de l'hôte (la partie de display_name déjà publique), dans la langue du défi. Seulement à
 * la création : les titres existants ne sont jamais modifiés. Sans prénom : l'ancien titre générique.
 */
function dykm_default_title(string $name, string $lang): string
{
    $first = (string) ((preg_split('/\s+/u', trim($name)) ?: [''])[0] ?? '');
    if ($first === '') return 'Do You Know Me?';
    $tpl = ['ar' => 'هل تعرف %s؟', 'fr' => 'Connais-tu %s ?', 'en' => 'Do you know %s?'][$lang] ?? 'Do you know %s?';
    return mb_substr(sprintf($tpl, $first), 0, 80);
}

/** Prénom + initiale (comme le mur des soutiens) : jamais le nom complet ni l'email. */
function display_name(string $name): string
{
    $w = preg_split('/\s+/u', trim($name)) ?: [];
    $first = (string) ($w[0] ?? '');
    return $first . (count($w) > 1 ? ' ' . mb_substr((string) end($w), 0, 1) . '.' : '');
}

/** Cartes publiques {id,name,handle,avatar} indexées par id. */
function people(array $uids): array
{
    $uids = array_values(array_unique(array_filter(array_map('intval', $uids))));
    if (!$uids) return [];
    $out = [];
    foreach (array_chunk($uids, 400) as $chunk) {
        $in = implode(',', array_fill(0, count($chunk), '?'));
        foreach (rows("SELECT u.id, u.name, p.handle, p.avatar, p.social_ok, f.photo_key FROM users u LEFT JOIN profiles p ON p.uid = u.id LEFT JOIN profile_photos f ON f.uid = u.id WHERE u.id IN ($in)", $chunk) as $r) {
            $avatar = (string) ($r['avatar'] ?? '');
            // Preserve the old client's built-in avatar contract; only v1 media clients get opaque photo keys.
            if (function_exists('current_user') && function_exists('media_photo_enabled') && media_photo_enabled() && media_client() && $r['photo_key'] && (int) $r['social_ok']) {
                $viewer = current_user();
                if ($viewer && ((int) $viewer['id'] === (int) $r['id'] || !blocked_between((int) $viewer['id'], (int) $r['id']))) $avatar = (string) $r['photo_key'];
            }
            $out[(int) $r['id']] = ['id' => (int) $r['id'], 'name' => display_name((string) $r['name']),
                'handle' => $r['handle'] !== null ? (string) $r['handle'] : null, 'avatar' => $avatar];
        }
    }
    return $out;
}
function person(int $uid): array
{
    return people([$uid])[$uid] ?? ['id' => $uid, 'name' => '', 'handle' => null, 'avatar' => ''];
}

/** Abonnés comptés pour les paliers : comptes vérifiés seulement (pas de faux comptes gonflant un palier). */
function followers_count(int $uid, bool $verifiedOnly = false): int
{
    $sql = $verifiedOnly
        ? 'SELECT COUNT(*) FROM follows f JOIN users u ON u.id = f.uid WHERE f.target = ? AND u.verified = 1'
        : 'SELECT COUNT(*) FROM follows WHERE target = ?';
    return (int) val($sql, [$uid]);
}

/**
 * Nombre de cercles personnels actifs autorisés selon les abonnés vérifiés. Réglage admin « circle_tiers »
 * (« abonnés:cercles,… », par défaut 0:1,1000:2,10000:3,100000:5) : tout le monde a au moins 1 cercle.
 * Si les abonnés baissent, aucun cercle n'est supprimé : seule la création d'un nouveau est refusée.
 */
function circle_limit(int $followers): int
{
    $tiers = setting('circle_tiers');
    if ($tiers === '') $tiers = '0:1,1000:2,10000:3,100000:5';
    $limit = 1;
    foreach (explode(',', $tiers) as $t) {
        $p = explode(':', trim($t));
        if (count($p) === 2 && ctype_digit($p[0]) && ctype_digit($p[1]) && $followers >= (int) $p[0]) $limit = max($limit, (int) $p[1]);
    }
    return min($limit, 50);
}

function blocked_between(int $a, int $b): bool
{
    return (bool) val('SELECT 1 FROM blocks WHERE (uid = ? AND target = ?) OR (uid = ? AND target = ?) LIMIT 1', [$a, $b, $b, $a]);
}
function my_blocks(int $uid): array
{
    $out = [];
    foreach (rows('SELECT target FROM blocks WHERE uid = ?', [$uid]) as $r) $out[(int) $r['target']] = true;
    return $out;
}

/* ------------------------------------------------------------- cercles */

function circle_row(int $id): ?array
{
    // 2.5.1 : un cercle supprimé par son propriétaire (circles.deleted) n'existe plus pour personne.
    return row1('SELECT * FROM circles WHERE id = ? AND deleted = 0', [$id]);
}
function member_of(int $cid, int $uid): ?array
{
    return row1('SELECT * FROM circle_members WHERE circle_id = ? AND uid = ?', [$cid, $uid]);
}
function circle_count(int $cid): int
{
    return (int) val('SELECT COUNT(*) FROM circle_members WHERE circle_id = ?', [$cid]);
}

/** Résumé d'un cercle pour les listes. */
function circle_card(array $c, int $uid): array
{
    $m = member_of((int) $c['id'], $uid);
    return [
        'id' => (int) $c['id'], 'kind' => $c['kind'], 'name' => $c['name'], 'about' => $c['about'],
        'qid' => (int) $c['qid'], 'v' => $c['kind'] === 'journey' ? (int) $c['v'] : null, 'goal' => $c['goal'],
        'status' => $c['status'], 'members' => circle_count((int) $c['id']), 'cap' => (int) $c['cap'],
        'role' => $m ? $m['role'] : null, 'owner' => $c['owner'] !== null ? (int) $c['owner'] : null,
        // 2.5.1 : seul le propriétaire d'un cercle personnel le supprime pour tous ; les autres le quittent.
        'can_delete' => $c['kind'] === 'personal' && $c['owner'] !== null && (int) $c['owner'] === $uid,
    ];
}

/** Droits de discussion dans un cercle : texte on|read|off, voix on|listen|off (la voix n'est pas encore servie). */
function circle_perm(array $c, ?array $m): array
{
    if (!$m) return ['text' => 'off', 'voice' => 'off'];
    if ($c['status'] !== 'active' || (int) $m['muted']) {
        return ['text' => (int) $c['chat'] ? 'read' : 'off', 'voice' => (int) $c['voice'] ? 'listen' : 'off'];
    }
    return ['text' => (int) $c['chat'] ? 'on' : 'off', 'voice' => (int) $c['voice'] ? 'on' : 'off'];
}

function circle_msgs(int $cid, int $uid, int $after, int $limit = 50): array
{
    $list = rows('SELECT id, uid, body, at FROM circle_msgs WHERE circle_id = ? AND hidden = 0 AND id > ? ORDER BY id DESC LIMIT ' . $limit, [$cid, $after]);
    if (!$list) return [];
    $blocked = my_blocks($uid);
    $list = array_reverse($list);
    $ppl = people(array_column($list, 'uid'));
    $out = [];
    foreach ($list as $r) {
        if (isset($blocked[(int) $r['uid']])) continue;
        $out[] = ['id' => (int) $r['id'], 'from' => $ppl[(int) $r['uid']] ?? null, 'body' => $r['body'], 'at' => (int) $r['at'], 'mine' => (int) $r['uid'] === $uid];
    }
    return $out;
}

function circle_view(array $c, int $uid, int $after = 0): array
{
    $cid = (int) $c['id'];
    $m = member_of($cid, $uid);
    $members = rows('SELECT uid, role, v, muted FROM circle_members WHERE circle_id = ? ORDER BY (role = \'owner\') DESC, (role = \'mod\') DESC, joined LIMIT 200', [$cid]);
    $ppl = people(array_column($members, 'uid'));
    $list = [];
    foreach ($members as $r) {
        $e = ($ppl[(int) $r['uid']] ?? person((int) $r['uid'])) + ['role' => $r['role'], 'muted' => (bool) $r['muted']];
        // Regards différents : chacun a accepté de montrer comment il a vécu l'expérience à ce cercle.
        if ($c['kind'] === 'perspectives') $e['v'] = (int) $r['v'];
        $list[] = $e;
    }
    $games = [];
    foreach (rows("SELECT * FROM games WHERE circle_id = ? AND deleted = 0 AND status NOT IN ('DRAFT','CANCELLED') ORDER BY (status = 'FINISHED'), starts_at DESC LIMIT 10", [$cid]) as $g) {
        $games[] = game_card($g, $uid);
    }
    $canManage = $m && in_array($m['role'], ['owner', 'mod'], true);
    return circle_card($c, $uid) + [
        'perm' => circle_perm($c, $m), 'voice_available' => false,
        'invite' => $canManage && $c['kind'] === 'personal' && $c['status'] === 'active' ? $c['invite'] : null,
        'list' => $list, 'games' => $games, 'messages' => $m ? circle_msgs($cid, $uid, $after) : [],
        'chat' => (bool) $c['chat'], 'voice' => (bool) $c['voice'], 'created' => (int) $c['created'],
        'themes' => circle_themes($c),
        'waiting' => $c['kind'] !== 'personal' && count($list) < 2,
    ];
}

function circle_for_member(int $cid, int $uid): array
{
    $c = circle_row($cid);
    if (!$c) fail('not_found', 404);
    if (!member_of($cid, $uid)) fail('forbidden', 403);
    return $c;
}

function circle_invite_code(): string
{
    do {
        $code = strtoupper(substr(bin2hex(random_bytes(8)), 0, 10));
    } while (val('SELECT 1 FROM circles WHERE invite = ?', [$code]));
    return $code;
}

/** Expérience vécue la plus rare de la personne (connexions inattendues), ou 0. */
function rarest_experience(int $uid): int
{
    $mine = [];
    foreach (rows('SELECT qid FROM answers WHERE pid = ?', ['u' . $uid]) as $r) $mine[(int) $r['qid']] = true;
    $qs = questions();
    $best = 0;
    $bestN = PHP_INT_MAX;
    foreach (rows('SELECT qid, COUNT(*) AS n FROM answers GROUP BY qid') as $r) {
        $q = (int) $r['qid'];
        $n = (int) $r['n'];
        // Au moins une autre personne l'a vécue : sinon personne ne pourrait jamais rejoindre ce cercle.
        if (!isset($mine[$q]) || !isset($qs[$q]) || $n < 2) continue;
        // Une expérience privée ou sensible de My Impact n'est jamais choisie automatiquement (2.3.0).
        if (question_sensitive($q)) continue;
        if ($n < $bestN) {
            $best = $q;
            $bestN = $n;
        }
    }
    return $best;
}

/* --------------------------------------------------------------- jeux */

function game_row(int $id): ?array
{
    // 2.5.1 : un défi supprimé par son organisateur (games.deleted) n'existe plus pour personne.
    return row1('SELECT * FROM games WHERE id = ? AND deleted = 0', [$id]);
}
function game_by_code(string $code): ?array
{
    $code = strtoupper(trim($code));
    if (!preg_match('/^[A-Z0-9]{6,12}$/', $code)) return null;
    return row1('SELECT * FROM games WHERE code = ? AND deleted = 0', [$code]);
}
function game_code(): string
{
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = '';
        for ($i = 0; $i < 8; $i++) $code .= $abc[random_int(0, strlen($abc) - 1)];
    } while (val('SELECT 1 FROM games WHERE code = ?', [$code]));
    return $code;
}
function game_player(int $gid, int $uid): ?array
{
    return row1('SELECT * FROM game_players WHERE game_id = ? AND uid = ?', [$gid, $uid]);
}
function game_question(int $gid, int $ord): ?array
{
    $q = row1('SELECT * FROM game_questions WHERE game_id = ? AND ord = ?', [$gid, $ord]);
    if ($q) $q['options'] = json_decode((string) $q['options'], true) ?: [];
    return $q;
}
function count_status(int $gid, array $statuses): int
{
    $in = implode(',', array_fill(0, count($statuses), '?'));
    return (int) val("SELECT COUNT(*) FROM game_players WHERE game_id = ? AND status IN ($in)", array_merge([$gid], $statuses));
}

/** Heure à laquelle la phase doit céder la place à la suivante (avec la tolérance réseau pour les réponses). */
function phase_due(array $g): int
{
    $end = (int) $g['phase_end'];
    return in_array($g['status'], ['ANSWERING', 'TIE_BREAKER'], true) ? $end + PLAY_GRACE_MS : $end;
}

function game_set(array $g, string $status, int $start, int $dur, array $extra = []): array
{
    $g = array_merge($g, $extra, ['status' => $status, 'phase_start' => $start, 'phase_end' => $start + max(0, $dur)]);
    run('UPDATE games SET status = ?, phase_start = ?, phase_end = ?, ord = ?, outcome = ?, updated = ? WHERE id = ?',
        [$status, $g['phase_start'], $g['phase_end'], (int) $g['ord'], (string) $g['outcome'], time(), (int) $g['id']]);
    return $g;
}

/** Fait avancer la partie jusqu'à l'heure actuelle. Sans effet si aucune phase n'est échue. */
function game_tick(int $gid): ?array
{
    $g = game_row($gid);
    if (!$g || !in_array($g['status'], array_merge(['SCHEDULED'], PLAY_LIVE), true) || now_ms() < phase_due($g)) return $g;
    $pdo = db();
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $g = game_row($gid);
        $guard = 0;
        while ($g && in_array($g['status'], array_merge(['SCHEDULED'], PLAY_LIVE), true) && now_ms() >= phase_due($g) && $guard++ < 80) {
            $g = game_advance($g);
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
    return $g;
}

function game_advance(array $g): array
{
    $gid = (int) $g['id'];
    $t = (int) $g['phase_end'];
    $ord = (int) $g['ord'];
    switch ($g['status']) {
        case 'SCHEDULED':
            return game_set($g, 'LOBBY', $t, (int) $g['starts_at'] - $t);
        case 'LOBBY':
            if (count_status($gid, ['registered']) === 0) return game_set($g, 'CANCELLED', $t, 0, ['outcome' => 'nobody']);
            run("UPDATE game_players SET status = 'qualified' WHERE game_id = ? AND status = 'registered'", [$gid]);
            return game_set($g, 'QUESTION_READING', $t, (int) $g['read_ms'], ['ord' => 1]);
        case 'QUESTION_READING':
            return game_set($g, 'ANSWERING', $t, (int) $g['answer_ms']);
        case 'ANSWERING':
        case 'TIE_BREAKER':
            game_judge($g);
            return game_set($g, 'ANSWER_REVEAL', $t, (int) $g['reveal_ms']);
        case 'ANSWER_REVEAL':
            $left = count_status($gid, ['qualified']);
            if ($left === 0) return game_finish($g, $t, 'nobody');
            if ($ord < PLAY_ROUNDS) return game_set($g, 'INTERMISSION', $t, (int) $g['pause_ms']);
            if ($left <= (int) $g['places']) return game_finish($g, $t, 'winners');
            if (val('SELECT 1 FROM game_questions WHERE game_id = ? AND ord = ? AND tie = 1', [$gid, $ord + 1])) {
                return game_set($g, 'TIE_BREAKER', $t, (int) $g['read_ms'] + (int) $g['answer_ms'], ['ord' => $ord + 1]);
            }
            return game_finish($g, $t, 'ranked');
        case 'INTERMISSION':
            return game_set($g, 'QUESTION_READING', $t, (int) $g['read_ms'], ['ord' => $ord + 1]);
    }
    return $g;
}

/** Fin de manche : une mauvaise réponse ou pas de réponse élimine (voir l'exception quand personne n'a trouvé). */
function game_judge(array $g): void
{
    $gid = (int) $g['id'];
    $ord = (int) $g['ord'];
    $q = game_question($gid, $ord);
    if (!$q) return;
    $answers = [];
    foreach (rows('SELECT uid, choice, ms FROM game_answers WHERE game_id = ? AND ord = ?', [$gid, $ord]) as $a) $answers[(int) $a['uid']] = $a;
    $players = array_map('intval', array_column(rows("SELECT uid FROM game_players WHERE game_id = ? AND status = 'qualified'", [$gid]), 'uid'));
    $right = [];
    foreach ($players as $uid) {
        if (isset($answers[$uid]) && (int) $answers[$uid]['choice'] === (int) $q['correct']) $right[$uid] = (int) $answers[$uid]['ms'];
    }
    foreach ($players as $uid) {
        if (isset($right[$uid])) run('UPDATE game_players SET good = good + 1, total_ms = total_ms + ? WHERE game_id = ? AND uid = ?', [$right[$uid], $gid, $uid]);
        // Personne n'a trouvé : ceux qui ont répondu restent (la manche ne compte pas pour eux) ;
        // l'absence de réponse élimine toujours (sinon un joueur absent pourrait gagner seul).
        elseif (!$right && isset($answers[$uid])) continue;
        else run("UPDATE game_players SET status = 'eliminated', out_ord = ? WHERE game_id = ? AND uid = ?", [$ord, $gid, $uid]);
    }
}

/** Fin de partie : les premières places (bonnes réponses, puis temps cumulé, puis ordre d'inscription). */
function game_finish(array $g, int $t, string $outcome): array
{
    $gid = (int) $g['id'];
    $list = rows("SELECT uid FROM game_players WHERE game_id = ? AND status = 'qualified' ORDER BY good DESC, total_ms ASC, joined ASC", [$gid]);
    foreach ($list as $i => $r) {
        run('UPDATE game_players SET status = ? WHERE game_id = ? AND uid = ?', [$i < (int) $g['places'] ? 'winner' : 'finalist', $gid, (int) $r['uid']]);
    }
    return game_set($g, 'FINISHED', $t, 0, ['outcome' => $outcome]);
}

/**
 * Droits de discussion selon l'état (règle du cahier des charges, appliquée ici et non dans l'application) :
 *   Salle d'attente : voix et texte si l'hôte les a ouverts · Lecture de la question : voix de l'hôte seul,
 *   pas de texte · Réponses : rien · Entre les manches : joueurs encore en lice (et l'hôte) ·
 *   Spectateurs (éliminés, arrivés trop tard) : écoute et lecture seulement · Fin : texte pour tous les inscrits.
 */
function game_perm(array $g, string $role, bool $muted): array
{
    $st = $g['status'];
    $text = 'off';
    $voice = 'off';
    $spectator = in_array($role, ['eliminated', 'spectator', 'left', 'none'], true);
    if ($st === 'FINISHED') {
        $text = $role !== 'none' ? 'on' : 'read';
    } elseif ($st === 'SCHEDULED' || $st === 'LOBBY') {
        $text = $voice = $spectator ? 'read' : 'on';
    } elseif ($st === 'QUESTION_READING') {
        $text = 'read';
        $voice = $role === 'host' ? 'on' : 'listen';
    } elseif ($st === 'ANSWERING' || $st === 'TIE_BREAKER') {
        $text = $voice = 'off';
    } elseif ($st === 'ANSWER_REVEAL' || $st === 'INTERMISSION') {
        $text = $voice = in_array($role, ['host', 'qualified'], true) ? 'on' : 'read';
    }
    if ($spectator && $text === 'on' && $st !== 'FINISHED') $text = 'read';
    if ($voice === 'read') $voice = 'listen';
    if ($spectator && $voice === 'on') $voice = 'listen';
    if ($muted) {
        if ($text === 'on') $text = 'read';
        if ($voice === 'on') $voice = 'listen';
    }
    if (!(int) $g['chat_text']) $text = 'off';
    if (!(int) $g['chat_voice']) $voice = 'off';
    return ['text' => $text, 'voice' => $voice];
}

function game_role(array $g, int $uid): array
{
    if ($uid && $uid === (int) $g['host']) return ['host', false, null];
    $p = $uid ? game_player((int) $g['id'], $uid) : null;
    return [$p ? (string) $p['status'] : 'none', $p ? (bool) $p['muted'] : false, $p];
}

/** La personne peut-elle voir ce défi (cercle privé : membres seulement) ? */
function game_visible(array $g, int $uid): bool
{
    if ($g['status'] === 'DRAFT') return $uid === (int) $g['host'];
    if ($uid === (int) $g['host']) return true;
    if ($g['visibility'] === 'circle' && $g['circle_id'] !== null) {
        return $uid && (member_of((int) $g['circle_id'], $uid) || game_player((int) $g['id'], $uid));
    }
    return true;
}

/** Carte publique d'un défi (listes, aperçu d'invitation) : jamais de question ni de réponse. */
function game_card(array $g, int $uid): array
{
    $gid = (int) $g['id'];
    [$role] = game_role($g, $uid);
    $c = $g['circle_id'] !== null ? circle_row((int) $g['circle_id']) : null;
    return [
        'id' => $gid, 'code' => $g['code'], 'title' => $g['title'], 'lang' => $g['lang'], 'status' => $g['status'],
        'visibility' => $g['visibility'], 'starts_at' => (int) $g['starts_at'], 'lobby_opens' => (int) $g['starts_at'] - (int) $g['lobby_ms'],
        'host' => person((int) $g['host']), 'circle' => $c ? ['id' => (int) $c['id'], 'name' => $c['name']] : null,
        'players' => count_status($gid, ['registered', 'qualified', 'eliminated', 'left', 'winner', 'finalist']),
        'max_players' => (int) $g['max_players'], 'places' => (int) $g['places'], 'rounds' => PLAY_ROUNDS,
        'role' => $role, 'outcome' => $g['outcome'], 'kind' => (string) ($g['kind'] ?? 'live'),
        // 2.3.0 : l'organisateur démarre lui-même un défi Live quand les joueurs sont prêts (date facultative).
        'can_start' => $role === 'host' && ($g['kind'] ?? 'live') === 'live' && in_array($g['status'], ['SCHEDULED', 'LOBBY'], true),
        // 2.5.1 : l'organisateur supprime pour tous ; un joueur retire un défi terminé de son historique.
        'can_delete' => $role === 'host',
        'can_hide' => $role !== 'none' && in_array($g['status'], ['FINISHED', 'CANCELLED'], true),
    ];
}

/** État complet pour play_state (salle d'attente, partie, résultats). */
function game_view(array $g, int $uid, int $after): array
{
    $gid = (int) $g['id'];
    $now = now_ms();
    [$role, $muted, $me] = game_role($g, $uid);
    $st = $g['status'];
    $ord = (int) $g['ord'];
    $view = game_card($g, $uid) + [
        'now' => $now, 'phase_start' => (int) $g['phase_start'], 'phase_end' => (int) $g['phase_end'], 'ord' => $ord,
        'ties' => (int) val('SELECT COUNT(*) FROM game_questions WHERE game_id = ? AND tie = 1', [$gid]),
        'read_ms' => (int) $g['read_ms'], 'answer_ms' => (int) $g['answer_ms'], 'reveal_ms' => (int) $g['reveal_ms'],
        'pause_ms' => (int) $g['pause_ms'], 'lobby_ms' => (int) $g['lobby_ms'],
        'host_online' => (int) $g['host_seen'] > $now - 15000,
        'me' => ['role' => $role, 'muted' => $muted, 'good' => $me ? (int) $me['good'] : 0, 'out_ord' => $me ? (int) $me['out_ord'] : 0],
        'counts' => [
            'qualified' => count_status($gid, ['qualified', 'registered']),
            'spectators' => count_status($gid, PLAY_OUT),
            'answered' => in_array($st, ['ANSWERING', 'TIE_BREAKER'], true) ? (int) val('SELECT COUNT(*) FROM game_answers WHERE game_id = ? AND ord = ?', [$gid, $ord]) : 0,
        ],
        'question' => null, 'results' => null,
    ];
    if (in_array($st, PLAY_RUNNING, true) && $ord > 0 && ($q = game_question($gid, $ord))) {
        $judged = in_array($st, ['ANSWER_REVEAL', 'INTERMISSION'], true);
        $mine = $uid ? val('SELECT choice FROM game_answers WHERE game_id = ? AND ord = ? AND uid = ?', [$gid, $ord, $uid]) : false;
        $qv = ['ord' => $ord, 'tie' => (bool) $q['tie'], 'prompt' => $q['prompt'], 'options' => $q['options'],
            'my_choice' => $mine === false ? null : (int) $mine, 'correct' => null, 'stats' => null];
        if ($judged || $role === 'host') $qv['correct'] = (int) $q['correct'];
        if ($judged) {
            $stats = array_fill(0, count($q['options']), 0);
            foreach (rows('SELECT choice, COUNT(*) AS n FROM game_answers WHERE game_id = ? AND ord = ? GROUP BY choice', [$gid, $ord]) as $r) {
                if (isset($stats[(int) $r['choice']])) $stats[(int) $r['choice']] = (int) $r['n'];
            }
            $qv['stats'] = $stats;
        }
        // Pendant la lecture, les choix restent cachés : tout le monde les découvre au même moment.
        if ($st === 'QUESTION_READING' && $role !== 'host') $qv['options'] = [];
        $view['question'] = $qv;
    }
    $plist = rows("SELECT uid, status, good, muted, seen FROM game_players WHERE game_id = ? AND status != 'spectator'
        ORDER BY CASE status WHEN 'winner' THEN 0 WHEN 'qualified' THEN 1 WHEN 'registered' THEN 1 WHEN 'finalist' THEN 2 ELSE 3 END, good DESC, total_ms, joined LIMIT 60", [$gid]);
    $ppl = people(array_column($plist, 'uid'));
    $view['list'] = [];
    foreach ($plist as $r) {
        $view['list'][] = ($ppl[(int) $r['uid']] ?? person((int) $r['uid'])) + ['status' => $r['status'], 'good' => (int) $r['good'],
            'online' => (int) $r['seen'] > $now - 15000, 'muted' => (bool) $r['muted']];
    }
    if ($st === 'FINISHED') {
        $win = rows("SELECT uid, good, total_ms FROM game_players WHERE game_id = ? AND status = 'winner' ORDER BY good DESC, total_ms, joined", [$gid]);
        $wp = people(array_column($win, 'uid'));
        $view['results'] = ['outcome' => $g['outcome'], 'winners' => array_map(function ($r) use ($wp) {
            return ($wp[(int) $r['uid']] ?? person((int) $r['uid'])) + ['good' => (int) $r['good'], 'ms' => (int) $r['total_ms']];
        }, $win), 'can_join_circle' => $role === 'winner' && $g['circle_id'] !== null && !member_of((int) $g['circle_id'], $uid)];
    }
    $perm = game_perm($g, $role, $muted);
    $blocked = $uid ? my_blocks($uid) : [];
    $msgs = rows('SELECT id, uid, body, at FROM game_chat WHERE game_id = ? AND hidden = 0 AND id > ? ORDER BY id DESC LIMIT 40', [$gid, $after]);
    $mp = people(array_column($msgs, 'uid'));
    $chat = [];
    foreach (array_reverse($msgs) as $m) {
        if (isset($blocked[(int) $m['uid']])) continue;
        $chat[] = ['id' => (int) $m['id'], 'from' => $mp[(int) $m['uid']] ?? null, 'body' => $m['body'], 'at' => (int) $m['at'],
            'mine' => (int) $m['uid'] === $uid, 'host' => (int) $m['uid'] === (int) $g['host']];
    }
    $view['chat'] = $perm + ['voice_available' => false, 'messages' => $chat];
    return $view;
}

/* ------------------------------------------------------ brouillon du défi */

function draft_question($q, int $maxOptions): array
{
    $q = is_array($q) ? $q : [];
    $opts = [];
    foreach (array_slice(is_array($q['options'] ?? null) ? $q['options'] : [], 0, $maxOptions) as $o) $opts[] = str_clean(is_string($o) ? $o : '', 80);
    $c = $q['correct'] ?? -1;
    return ['prompt' => str_clean(is_string($q['prompt'] ?? null) ? $q['prompt'] : '', 160), 'options' => $opts, 'correct' => is_int($c) ? $c : -1];
}

/** Brouillon nettoyé (types, longueurs, tailles) : il peut être incomplet, jamais malformé. */
function draft_clean($d): array
{
    $d = is_array($d) ? $d : [];
    $questions = [];
    $src = is_array($d['questions'] ?? null) ? array_values($d['questions']) : [];
    foreach (PLAY_ROUND_OPTIONS as $r => $n) $questions[] = draft_question($src[$r - 1] ?? [], $n);
    $ties = [];
    foreach (array_slice(is_array($d['ties'] ?? null) ? array_values($d['ties']) : [], 0, PLAY_TIES_MAX) as $t) $ties[] = draft_question($t, 4);
    $int = function (string $k, int $def) use ($d): int {
        return isset($d[$k]) && is_numeric($d[$k]) ? (int) $d[$k] : $def;
    };
    $vis = (string) ($d['visibility'] ?? 'link');
    return [
        'title' => str_clean(is_string($d['title'] ?? null) ? $d['title'] : '', 80),
        'circle_id' => max(0, $int('circle_id', 0)),
        'visibility' => in_array($vis, ['circle', 'link', 'public'], true) ? $vis : 'link',
        'questions' => $questions, 'ties' => $ties,
        'starts_at' => max(0, $int('starts_at', 0)), 'lobby_min' => $int('lobby_min', 10), 'max_players' => $int('max_players', 30),
        'places' => $int('places', 1), 'answer_s' => $int('answer_s', 10), 'read_s' => $int('read_s', 5),
        'chat_text' => !empty($d['chat_text']), 'chat_voice' => !empty($d['chat_voice']),
        'lang' => impact_lang($d['lang'] ?? 'fr'),
    ];
}

/** Vérifie un brouillon avant publication : [] si tout va bien, sinon {champ: code}. */
function draft_errors(array $d, int $uid): array
{
    $e = [];
    if (mb_strlen($d['title']) < 3) $e['title'] = 'required';
    $check = function (array $q, string $key, int $need, int $min) use (&$e) {
        if (mb_strlen($q['prompt']) < 3) $e["$key.prompt"] = 'required';
        $n = $need > 0 ? $need : count($q['options']);
        if ($need > 0 && count($q['options']) !== $need) $e["$key.options"] = 'count';
        if ($need === 0 && ($n < $min || $n > 4)) $e["$key.options"] = 'count';
        $seen = [];
        foreach ($q['options'] as $j => $o) {
            if ($o === '') $e["$key.o$j"] = 'required';
            elseif (isset($seen[mb_strtolower($o)])) $e["$key.o$j"] = 'duplicate';
            $seen[mb_strtolower($o)] = true;
        }
        if ($q['correct'] < 0 || $q['correct'] >= $n) $e["$key.correct"] = 'required';
    };
    foreach ($d['questions'] as $i => $q) $check($q, 'q' . ($i + 1), PLAY_ROUND_OPTIONS[$i + 1], 0);
    foreach ($d['ties'] as $i => $q) $check($q, 't' . ($i + 1), 0, 2);
    if ($d['visibility'] === 'circle' && $d['circle_id'] === 0) $e['circle_id'] = 'required';
    if ($d['circle_id'] > 0) {
        $c = circle_row($d['circle_id']);
        $m = $c ? member_of((int) $c['id'], $uid) : null;
        if (!$c || $c['kind'] !== 'personal' || $c['status'] !== 'active' || !$m || !in_array($m['role'], ['owner', 'mod'], true)) $e['circle_id'] = 'circle';
    }
    $now = now_ms();
    if ($d['starts_at'] < $now + 60000) $e['starts_at'] = 'too_soon';
    elseif ($d['starts_at'] > $now + 30 * 86400000) $e['starts_at'] = 'too_far';
    $maxPlayers = play_cfg('play_max_players', 100, 2, 1000);
    if ($d['lobby_min'] < 1 || $d['lobby_min'] > 30) $e['lobby_min'] = 'range';
    if ($d['max_players'] < 2 || $d['max_players'] > $maxPlayers) $e['max_players'] = 'range';
    if ($d['places'] < 1 || $d['places'] > 10 || $d['places'] >= max(2, $d['max_players'])) $e['places'] = 'range';
    if ($d['answer_s'] < 5 || $d['answer_s'] > 30) $e['answer_s'] = 'range';
    if ($d['read_s'] < 3 || $d['read_s'] > 15) $e['read_s'] = 'range';
    return $e;
}

function own_game(int $gid, int $uid): array
{
    $g = game_row($gid);
    if (!$g || (int) $g['host'] !== $uid) fail('not_found', 404);
    return $g;
}

/**
 * Prévient la personne qui modère (IMPACT_NOTIFY_EMAIL) qu'un signalement attend dans l'administration
 * (onglet Récits). Au plus un email toutes les 15 minutes : la file regroupe les signalements suivants.
 */
function notify_social_report(): void
{
    if (IMPACT_NOTIFY_EMAIL === '') return;
    $last = (int) (meta_get('social_report_mail') ?? 0);
    if (time() - $last < 900) return;
    meta_set('social_report_mail', (string) time());
    $open = (int) val("SELECT COUNT(*) FROM social_reports WHERE status = 'open'");
    $url = site_url() . 'admin.html#recits';
    $text = "Signalement(s) à traiter dans les défis et les cercles du défi Impact : $open en attente.\n\nModérer : $url";
    $html = mail_layout('fr', 'Signalement à traiter', 'Un signalement attend une décision',
        '<p style="margin:0 0 12px">Signalement(s) en attente dans les défis et les cercles : <b>' . $open . '</b>.</p>'
        . mail_button($url, 'Ouvrir la modération'));
    try {
        send_mail(IMPACT_NOTIFY_EMAIL, 'Impact Challenge — signalement à traiter', $html, $text);
    } catch (Throwable $e) {
        error_log('impact social report notify: ' . $e->getMessage());
    }
}

/* -------------------------------------------- brouillon depuis la bibliothèque (2.2.0, collectif, § 6) */

/**
 * Les gabarits « réserve » (tie-break) d'un pack thématique du collectif : les prochains modèles publiés
 * en mode do_you_know_me_group, triés par stable_id, après le dernier déjà utilisé par le pack (cycle en
 * fin de liste) — jamais un modèle du pack lui-même ni un modèle dépublié. Les dix packs seedés (§ 6)
 * n'ont pas de réserve propre : elle est calculée ici, sans jamais toucher aux lignes déjà seedées de
 * lib_pack_items.
 */
function group_pack_reserve(array $usedStableIds, int $count): array
{
    $all = array_column(rows(
        "SELECT stable_id FROM lib_templates WHERE mode = 'do_you_know_me_group' AND status = 'published' ORDER BY stable_id"
    ), 'stable_id');
    $n = count($all);
    if (!$n) return [];
    $used = array_flip($usedStableIds);
    $lastIdx = $usedStableIds ? array_search(end($usedStableIds), $all, true) : false;
    $start = $lastIdx === false ? 0 : $lastIdx + 1;
    $out = [];
    for ($i = 0; $i < $n && count($out) < $count; $i++) {
        $sid = $all[($start + $i) % $n];
        if (!isset($used[$sid])) $out[] = $sid;
    }
    return $out;
}

/**
 * Construit les cinq manches d'un pack collectif prêt à l'emploi plus ses réserves tie-break, gelées à cet
 * instant (texte et mélange des options) à partir de la dernière version de chaque modèle — la plus
 * récente *publiée* de chaque modèle (lib_latest_version(), même règle que duo.php/ourimpact.php), gelées
 * à cet instant : un réimport admin ultérieur (nouvelle version) ne change plus ce brouillon une fois
 * construit (préservation des versions historiques). $correct :
 * stable_id => option_key choisi par l'hôte, sa vraie réponse — jamais fixée par l'admin. Retourne des
 * entrées brutes {prompt, options, correct} dans la forme attendue par draft_question(), pour réutiliser
 * exactement le même chemin de sauvegarde que play_draft_save (aucun changement à draft_clean/
 * draft_errors/play_publish/le moteur de partie).
 */
function group_pack_questions(int $packId, array $correct, string $lang): array
{
    $pack = row1("SELECT * FROM lib_packs WHERE id = ? AND mode = 'do_you_know_me_group' AND status = 'published'", [$packId]);
    if (!$pack) fail('not_found', 404);
    if ((int) $pack['size'] !== PLAY_ROUNDS) fail('invalid', 400);

    $mainIds = array_column(rows(
        'SELECT t.stable_id FROM lib_pack_items pi JOIN lib_templates t ON t.id = pi.template_id WHERE pi.pack_id = ? ORDER BY pi.ord',
        [$packId]
    ), 'stable_id');
    if (count($mainIds) !== PLAY_ROUNDS) fail('invalid', 400);
    $reserveIds = group_pack_reserve($mainIds, PLAY_TIES_MAX);

    $build = fn (string $stableId, int $shown) => dykm_freeze($stableId, (string) ($correct[$stableId] ?? ''), $shown, $lang);

    $questions = [];
    foreach ($mainIds as $i => $sid) $questions[] = $build($sid, PLAY_ROUND_OPTIONS[$i + 1]);
    $ties = [];
    foreach ($reserveIds as $sid) $ties[] = $build($sid, 4);
    return ['questions' => $questions, 'ties' => $ties];
}

/* ------------------------------------------- défi simplifié 2.3.0 (Quick / Live, thèmes du cercle) */

/** Thèmes des questions collectives (les dix packs, LIB_GROUP_THEMES) : slug et nom dans la langue. */
function dykm_themes(string $lang): array
{
    $out = [];
    foreach (LIB_GROUP_THEMES as [$from, $to, $slug, $fr, $ar, $en]) {
        $out[] = ['key' => $slug, 'name' => ['fr' => $fr, 'ar' => $ar, 'en' => $en][impact_lang($lang)] ?? $fr];
    }
    return $out;
}

/** Thèmes autorisés par le propriétaire du cercle ([] = tous). */
function circle_themes(?array $c): array
{
    if (!$c) return [];
    $t = json_decode((string) ($c['themes'] ?? ''), true);
    $valid = array_column(dykm_themes('fr'), 'key');
    return is_array($t) ? array_values(array_intersect($valid, array_map('strval', $t))) : [];
}

/** Portée du « sans répétition » : le cercle, ou l'hôte pour un défi hors cercle. */
function dykm_scope(int $circleId, int $uid): string
{
    return $circleId > 0 ? 'c:' . $circleId : 'h:' . $uid;
}

/** Modèles collectifs encore disponibles (publiés, version publiée, thème autorisé, jamais utilisés dans la portée). */
function dykm_pool(array $themes, string $scope, array $exclude = []): array
{
    $ids = array_column(rows(
        "SELECT t.stable_id FROM lib_templates t WHERE t.mode = 'do_you_know_me_group' AND t.status = 'published'
           AND EXISTS (SELECT 1 FROM lib_versions v WHERE v.template_id = t.id AND v.status = 'published')
           AND t.stable_id NOT IN (SELECT stable_id FROM dykm_used WHERE scope = ?) ORDER BY t.stable_id", [$scope]), 'stable_id');
    $out = [];
    foreach ($ids as $sid) {
        if (in_array($sid, $exclude, true)) continue;
        if ($themes && !in_array(lib_seed_theme($sid), $themes, true)) continue;
        $out[] = $sid;
    }
    return $out;
}

/** Un modèle collectif tel que le créateur y répond : texte et toutes ses options (aucune « bonne réponse » côté serveur). */
function dykm_template(string $sid, string $lang): ?array
{
    $t = row1("SELECT * FROM lib_templates WHERE stable_id = ? AND mode = 'do_you_know_me_group' AND status = 'published'", [$sid]);
    $v = $t ? lib_latest_version(db(), (int) $t['id']) : null;
    if (!$v) return null;
    $opts = [];
    foreach (rows('SELECT option_key, text_fr, text_ar, text_en FROM lib_options WHERE version_id = ? ORDER BY ord', [(int) $v['id']]) as $o) {
        $opts[] = ['id' => $o['option_key'], 'text' => lib_pick($o, 'text', $lang)];
    }
    return ['stable_id' => $sid, 'theme' => lib_seed_theme($sid), 'text' => lib_pick($v, 'text', $lang), 'options' => $opts];
}

/**
 * Gèle une question à cet instant (texte de la dernière version publiée, $shown options mélangées dont la
 * réponse du créateur) : forme {prompt, options, correct} de draft_question(). Utilisé par les packs (2.2.0)
 * et le défi simplifié (2.3.0) ; une nouvelle version du modèle ne change plus un défi déjà construit.
 */
function dykm_freeze(string $stableId, string $correctKey, int $shown, string $lang): array
{
    $t = row1("SELECT * FROM lib_templates WHERE stable_id = ? AND mode = 'do_you_know_me_group' AND status = 'published'", [$stableId]);
    if (!$t) fail('not_found', 404);
    $v = lib_latest_version(db(), (int) $t['id']);
    if (!$v) fail('not_found', 404);
    $opts = rows('SELECT * FROM lib_options WHERE version_id = ? ORDER BY ord', [(int) $v['id']]);
    $correctOpt = null;
    foreach ($opts as $o) if ($o['option_key'] === $correctKey) { $correctOpt = $o; break; }
    if (!$correctOpt) fail_fields(['correct.' . $stableId => 'required']);
    $others = array_values(array_filter($opts, fn($o) => $o['option_key'] !== $correctKey));
    shuffle($others);
    $shownOpts = array_merge([$correctOpt], array_slice($others, 0, max(0, $shown - 1)));
    shuffle($shownOpts);
    $correctIdx = 0;
    foreach ($shownOpts as $i => $o) if ($o['option_key'] === $correctKey) { $correctIdx = $i; break; }
    return ['prompt' => lib_pick($v, 'text', $lang), 'options' => array_map(fn($o) => lib_pick($o, 'text', $lang), $shownOpts), 'correct' => $correctIdx];
}

/** Cercle où la personne peut lancer un défi (propriétaire ou modérateur d'un cercle personnel actif), sinon erreur. */
function dykm_circle_for_host(int $cid, int $uid): ?array
{
    if ($cid <= 0) return null;
    $c = circle_row($cid);
    $m = $c ? member_of($cid, $uid) : null;
    if (!$c || $c['kind'] !== 'personal' || $c['status'] !== 'active' || !$m || !in_array($m['role'], ['owner', 'mod'], true)) fail('forbidden', 403);
    return $c;
}

/** Classement d'un défi Quick : bonnes réponses, puis temps, puis ordre d'arrivée. */
function quick_board(int $gid, int $limit = 50): array
{
    $list = rows('SELECT uid, good, total, ms FROM quick_results WHERE game_id = ? ORDER BY good DESC, ms ASC, submitted ASC LIMIT ' . (int) $limit, [$gid]);
    $ppl = people(array_column($list, 'uid'));
    $out = [];
    foreach ($list as $i => $r) $out[] = ($ppl[(int) $r['uid']] ?? person((int) $r['uid'])) + ['rank' => $i + 1, 'good' => (int) $r['good'], 'total' => (int) $r['total'], 'ms' => (int) $r['ms']];
    return $out;
}

/** Vue d'un défi Quick : jamais la bonne réponse avant que la personne ait soumis les siennes (l'hôte la connaît). */
function quick_view(array $g, int $uid): array
{
    $gid = (int) $g['id'];
    $mine = $uid ? row1('SELECT * FROM quick_results WHERE game_id = ? AND uid = ?', [$gid, $uid]) : null;
    $isHost = $uid === (int) $g['host'];
    $reveal = $mine !== null || $isHost;
    $qs = [];
    foreach (rows('SELECT ord, prompt, options, correct FROM game_questions WHERE game_id = ? AND tie = 0 ORDER BY ord', [$gid]) as $q) {
        $qs[] = ['ord' => (int) $q['ord'], 'prompt' => $q['prompt'], 'options' => json_decode((string) $q['options'], true) ?: [],
            'correct' => $reveal ? (int) $q['correct'] : null];
    }
    $me = null;
    if ($mine) {
        $rank = 1 + (int) val('SELECT COUNT(*) FROM quick_results WHERE game_id = ? AND (good > ? OR (good = ? AND ms < ?))', [$gid, (int) $mine['good'], (int) $mine['good'], (int) $mine['ms']]);
        $me = ['good' => (int) $mine['good'], 'total' => (int) $mine['total'], 'ms' => (int) $mine['ms'], 'rank' => $rank,
            'choices' => json_decode((string) $mine['choices'], true) ?: []];
    }
    return game_card($g, $uid) + ['kind' => 'quick', 'questions' => $qs, 'me' => $me, 'is_host' => $isHost,
        'players' => (int) val('SELECT COUNT(*) FROM quick_results WHERE game_id = ?', [$gid]),
        'board' => $reveal ? quick_board($gid) : null];
}

/* =============================================================== routes */

function play_route(string $action, bool $isPost, array $b): void
{
    $needPost = !in_array($action, ['social_me', 'social_user', 'social_search', 'circle_list', 'circle_get', 'circle_msgs',
        'play_home', 'play_get', 'play_state', 'play_draft', 'mod_social', 'play_themes', 'play_quick'], true);
    if ($needPost && !$isPost) fail('generic', 405);
    $id = (int) ($isPost ? ($b['id'] ?? 0) : ($_GET['id'] ?? 0));

    switch ($action) {

        /* ------------------------------------------------ profil, abonnements */

        case 'social_me': {
            $u = require_user();
            $uid = (int) $u['id'];
            $p = profile_of($uid);
            $verified = followers_count($uid, true);
            ok([
                // La date de naissance n'est renvoyée qu'à la personne elle-même.
                'profile' => ['handle' => $p['handle'], 'bio' => $p['bio'], 'avatar' => $p['avatar'], 'birth_date' => (string) $p['birth_date'] ?: null,
                    'social_ok' => (bool) $p['social_ok'], 'match_ok' => (bool) $p['match_ok'], 'band' => age_band($p)],
                'min_age' => SOCIAL_MIN_AGE,
                'me' => person($uid),
                'followers' => followers_count($uid), 'following' => (int) val('SELECT COUNT(*) FROM follows WHERE uid = ?', [$uid]),
                'goals' => array_column(rows('SELECT goal FROM user_goals WHERE uid = ? ORDER BY created', [$uid]), 'goal'),
                'circles' => ['limit' => circle_limit($verified), 'active' => (int) val("SELECT COUNT(*) FROM circles WHERE owner = ? AND kind = 'personal' AND status = 'active'", [$uid]),
                    'tiers' => setting('circle_tiers') ?: '0:1,1000:2,10000:3,100000:5'],
                'goal_keys' => SOCIAL_GOALS, 'avatars' => SOCIAL_AVATARS,
            ]);
        }

        case 'social_profile': {
            $u = require_user();
            $uid = (int) $u['id'];
            $p = profile_of($uid);
            $f = [];
            if (array_key_exists('handle', $b)) {
                $h = strtolower(trim((string) $b['handle']));
                if ($h === '') $p['handle'] = null;
                elseif (!preg_match('/^[a-z0-9_]{3,20}$/', $h)) $f['handle'] = 'format';
                elseif (val('SELECT 1 FROM profiles WHERE handle = ? AND uid != ?', [$h, $uid])) $f['handle'] = 'taken';
                else $p['handle'] = $h;
            }
            if (array_key_exists('bio', $b)) $p['bio'] = str_clean((string) $b['bio'], 160);
            if (array_key_exists('avatar', $b)) {
                if (!in_array($b['avatar'], SOCIAL_AVATARS, true) && $b['avatar'] !== '') $f['avatar'] = 'format';
                else $p['avatar'] = (string) $b['avatar'];
            }
            $newBirth = false;
            if (array_key_exists('birth_date', $b)) {
                $s = trim((string) $b['birth_date']);
                // Fixée une fois : pas de changement de tranche d'âge, ni de second essai après un refus.
                if ((string) $p['birth_date'] !== '' && $s !== (string) $p['birth_date']) $f['birth_date'] = 'locked';
                elseif (!birth_date_parse($s)) $f['birth_date'] = 'range';
                elseif ((string) $p['birth_date'] === '') { $p['birth_date'] = $s; $newBirth = true; }
            }
            if ($f) fail_fields($f);
            foreach (['social_ok', 'match_ok'] as $k) if (array_key_exists($k, $b)) $p[$k] = $b[$k] ? 1 : 0;
            $band = age_band($p);
            if ($band === 'too_young') {
                // Refus sous l'âge minimal. Une date nouvelle est tout de même gardée (et figée) : une autre
                // date ne peut pas être essayée ensuite. Elle disparaît avec le compte.
                if ($newBirth) {
                    run('INSERT OR IGNORE INTO profiles (uid, updated) VALUES (?, ?)', [$uid, time()]);
                    run('UPDATE profiles SET birth_date = ?, social_ok = 0, match_ok = 0, updated = ? WHERE uid = ?', [$p['birth_date'], time(), $uid]);
                }
                fail_fields(['birth_date' => 'age']);
            }
            // Pas de fonctions sociales sans date de naissance : le contrôle d'âge ne peut pas être évité.
            if ((int) $p['social_ok'] && $band === '') fail_fields(['birth_date' => 'required']);
            if (!(int) $p['social_ok']) $p['match_ok'] = 0;
            db()->beginTransaction();
            run('INSERT OR IGNORE INTO profiles (uid, updated) VALUES (?, ?)', [$uid, time()]);
            run('UPDATE profiles SET handle = ?, bio = ?, avatar = ?, birth_date = ?, social_ok = ?, match_ok = ?, updated = ? WHERE uid = ?',
                [$p['handle'], $p['bio'], $p['avatar'], (string) $p['birth_date'], (int) $p['social_ok'], (int) $p['match_ok'], time(), $uid]);
            // A withdrawn social consent also removes the uploaded photo, never a built-in avatar.
            if (!(int) $p['social_ok']) run('DELETE FROM profile_photos WHERE uid = ?', [$uid]);
            // Consentement retiré : on quitte les cercles Impact (appariés), jamais les cercles personnels.
            if (!(int) $p['match_ok']) run("DELETE FROM circle_members WHERE uid = ? AND circle_id IN (SELECT id FROM circles WHERE kind != 'personal')", [$uid]);
            db()->commit();
            ok(['saved' => true]);
        }

        case 'social_goals': {
            $u = social_user();
            $goals = array_values(array_intersect(SOCIAL_GOALS, is_array($b['goals'] ?? null) ? $b['goals'] : []));
            db()->beginTransaction();
            run('DELETE FROM user_goals WHERE uid = ?', [(int) $u['id']]);
            foreach (array_slice($goals, 0, 5) as $g) run('INSERT INTO user_goals (uid, goal, created) VALUES (?, ?, ?)', [(int) $u['id'], $g, time()]);
            db()->commit();
            ok(['goals' => array_slice($goals, 0, 5)]);
        }

        case 'social_user': {
            $u = require_user();
            $uid = (int) $u['id'];
            $p = profile_of($id);
            if ($id !== $uid && (!(int) $p['social_ok'] || !val('SELECT 1 FROM users WHERE id = ?', [$id]))) fail('not_found', 404);
            ok(['user' => person($id) + ['bio' => $p['bio'],
                'followers' => followers_count($id), 'following' => (int) val('SELECT COUNT(*) FROM follows WHERE uid = ?', [$id]),
                'hosted' => (int) val("SELECT COUNT(*) FROM games WHERE host = ? AND status = 'FINISHED' AND deleted = 0", [$id]),
                'i_follow' => (bool) val('SELECT 1 FROM follows WHERE uid = ? AND target = ?', [$uid, $id]),
                'blocked' => (bool) val('SELECT 1 FROM blocks WHERE uid = ? AND target = ?', [$uid, $id]),
                'self' => $id === $uid]]);
        }

        case 'social_search': {
            $u = social_user();
            $q = strtolower(trim((string) ($_GET['q'] ?? '')));
            if (mb_strlen($q) < 2) ok(['items' => []]);
            $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $list = rows("SELECT u.id FROM users u JOIN profiles p ON p.uid = u.id WHERE p.social_ok = 1 AND u.id != ?
                AND (p.handle LIKE ? ESCAPE '\\' OR lower(u.name) LIKE ? ESCAPE '\\') ORDER BY u.id LIMIT 20", [(int) $u['id'], $like, $like]);
            $blocked = my_blocks((int) $u['id']);
            ok(['items' => array_values(array_filter(people(array_column($list, 'id')), function ($p) use ($blocked) { return !isset($blocked[$p['id']]); }))]);
        }

        case 'social_follow': {
            $u = social_user();
            $uid = (int) $u['id'];
            if ($id === $uid || !(int) profile_of($id)['social_ok']) fail('not_found', 404);
            if (!empty($b['on'])) {
                if (blocked_between($uid, $id)) fail('blocked', 403);
                rate('follow.' . $uid, 120, 3600);
                run('INSERT OR IGNORE INTO follows (uid, target, created) VALUES (?, ?, ?)', [$uid, $id, time()]);
            } else {
                run('DELETE FROM follows WHERE uid = ? AND target = ?', [$uid, $id]);
            }
            ok(['followers' => followers_count($id), 'i_follow' => !empty($b['on'])]);
        }

        case 'social_block': {
            $u = require_user();
            $uid = (int) $u['id'];
            if ($id === $uid || !val('SELECT 1 FROM users WHERE id = ?', [$id])) fail('not_found', 404);
            if (!empty($b['on'])) {
                db()->beginTransaction();
                run('INSERT OR IGNORE INTO blocks (uid, target, created) VALUES (?, ?, ?)', [$uid, $id, time()]);
                run('DELETE FROM follows WHERE (uid = ? AND target = ?) OR (uid = ? AND target = ?)', [$uid, $id, $id, $uid]);
                db()->commit();
            } else {
                run('DELETE FROM blocks WHERE uid = ? AND target = ?', [$uid, $id]);
            }
            ok(['blocked' => !empty($b['on'])]);
        }

        case 'social_report': {
            $u = require_user();
            $kind = (string) ($b['kind'] ?? '');
            $ref = (int) ($b['ref'] ?? 0);
            if (!in_array($kind, REPORT_KINDS, true) || $ref <= 0) fail('generic');
            rate('sreport.' . $u['id'], 30, 3600);
            run('INSERT INTO social_reports (uid, kind, ref, reason, created) VALUES (?, ?, ?, ?, ?)',
                [(int) $u['id'], $kind, $ref, str_clean((string) ($b['reason'] ?? ''), 300), time()]);
            notify_social_report();
            ok(['reported' => true]);
        }

        /* --------------------------------------------------------- cercles */

        case 'circle_list': {
            $u = require_user();
            $uid = (int) $u['id'];
            $mine = [];
            foreach (rows('SELECT c.* FROM circles c JOIN circle_members m ON m.circle_id = c.id WHERE m.uid = ? AND c.deleted = 0 ORDER BY c.status, m.joined DESC LIMIT 100', [$uid]) as $c) {
                $mine[] = circle_card($c, $uid);
            }
            $verified = followers_count($uid, true);
            ok(['items' => $mine, 'limit' => circle_limit($verified),
                'active' => (int) val("SELECT COUNT(*) FROM circles WHERE owner = ? AND kind = 'personal' AND status = 'active'", [$uid])]);
        }

        case 'circle_get':
        case 'circle_msgs': {
            $u = require_user();
            $uid = (int) $u['id'];
            $c = circle_for_member($id, $uid);
            $after = max(0, (int) ($_GET['after'] ?? 0));
            if ($action === 'circle_msgs') ok(['messages' => circle_msgs($id, $uid, $after)]);
            ok(['circle' => circle_view($c, $uid, $after)]);
        }

        case 'circle_create': {
            $u = social_user();
            $uid = (int) $u['id'];
            $name = str_clean((string) ($b['name'] ?? ''), 60);
            if (mb_strlen($name) < 2) fail_fields(['name' => 'required']);
            rate('circle_new.' . $uid, 10, 86400);
            $active = (int) val("SELECT COUNT(*) FROM circles WHERE owner = ? AND kind = 'personal' AND status = 'active'", [$uid]);
            if ($active >= circle_limit(followers_count($uid, true))) fail('limit', 403);
            db()->beginTransaction();
            run("INSERT INTO circles (kind, owner, name, about, invite, chat, voice, created) VALUES ('personal', ?, ?, ?, ?, ?, ?, ?)",
                [$uid, $name, str_clean((string) ($b['about'] ?? ''), 300), circle_invite_code(), !isset($b['chat']) || $b['chat'] ? 1 : 0, !empty($b['voice']) ? 1 : 0, time()]);
            $cid = (int) db()->lastInsertId();
            run("INSERT INTO circle_members (circle_id, uid, role, joined) VALUES (?, ?, 'owner', ?)", [$cid, $uid, time()]);
            db()->commit();
            ok(['circle' => circle_view(circle_row($cid), $uid)]);
        }

        case 'circle_update': {
            $u = social_user();
            $c = circle_for_member($id, (int) $u['id']);
            $m = member_of($id, (int) $u['id']);
            if ($c['kind'] !== 'personal' || !in_array($m['role'], ['owner', 'mod'], true)) fail('forbidden', 403);
            $name = array_key_exists('name', $b) ? str_clean((string) $b['name'], 60) : $c['name'];
            if (mb_strlen($name) < 2) fail_fields(['name' => 'required']);
            run('UPDATE circles SET name = ?, about = ?, chat = ?, voice = ? WHERE id = ?', [$name,
                array_key_exists('about', $b) ? str_clean((string) $b['about'], 300) : $c['about'],
                array_key_exists('chat', $b) ? ($b['chat'] ? 1 : 0) : (int) $c['chat'],
                array_key_exists('voice', $b) ? ($b['voice'] ? 1 : 0) : (int) $c['voice'], $id]);
            ok(['circle' => circle_view(circle_row($id), (int) $u['id'])]);
        }

        case 'circle_invite': {
            $u = social_user();
            $c = circle_for_member($id, (int) $u['id']);
            $m = member_of($id, (int) $u['id']);
            if ($c['kind'] !== 'personal' || $c['status'] !== 'active' || !in_array($m['role'], ['owner', 'mod'], true)) fail('forbidden', 403);
            $code = (string) $c['invite'];
            if (!empty($b['rotate']) || $code === '') {
                $code = circle_invite_code();
                run('UPDATE circles SET invite = ? WHERE id = ?', [$code, $id]);
            }
            ok(['invite' => $code]);
        }

        case 'circle_join': {
            $u = social_user();
            $uid = (int) $u['id'];
            rate('circle_join.' . $uid, 30, 3600);
            $code = strtoupper(trim((string) ($b['code'] ?? '')));
            $c = preg_match('/^[A-Z0-9]{6,16}$/', $code) ? row1("SELECT * FROM circles WHERE invite = ? AND kind = 'personal' AND deleted = 0", [$code]) : null;
            if (!$c) fail('not_found', 404);
            if ($c['status'] !== 'active') fail('archived', 409);
            if ($c['owner'] !== null && blocked_between($uid, (int) $c['owner'])) fail('blocked', 403);
            if (circle_count((int) $c['id']) >= play_cfg('circle_max_members', 500, 2, 5000) && !member_of((int) $c['id'], $uid)) fail('full', 409);
            run("INSERT OR IGNORE INTO circle_members (circle_id, uid, role, joined) VALUES (?, ?, 'member', ?)", [(int) $c['id'], $uid, time()]);
            ok(['circle' => circle_view($c, $uid)]);
        }

        case 'circle_leave': {
            $u = require_user();
            $uid = (int) $u['id'];
            $c = circle_for_member($id, $uid);
            if ((int) $c['owner'] === $uid && $c['kind'] === 'personal') fail('owner', 409);
            run('DELETE FROM circle_members WHERE circle_id = ? AND uid = ?', [$id, $uid]);
            ok(['left' => true]);
        }

        // 2.5.1 — supprimer un cercle personnel pour tous (propriétaire seulement ; les membres le quittent par
        // circle_leave). Suppression douce : le cercle, ses messages et ses notes vocales restent en base mais
        // ne sont plus servis à personne (circle_row) ; ses défis encore ouverts sont annulés d'abord.
        case 'circle_delete': {
            $u = require_user();
            $uid = (int) $u['id'];
            $c = circle_for_member($id, $uid);
            if ($c['kind'] !== 'personal' || (int) $c['owner'] !== $uid) fail('forbidden', 403);
            foreach (rows("SELECT * FROM games WHERE circle_id = ? AND deleted = 0 AND status NOT IN ('FINISHED','CANCELLED','DRAFT')", [$id]) as $g) {
                game_set($g, 'CANCELLED', now_ms(), 0, ['outcome' => 'host']);
            }
            run("UPDATE circles SET status = 'archived', archived = ?, deleted = ? WHERE id = ? AND deleted = 0", [time(), time(), $id]);
            ok(['deleted' => true]);
        }

        case 'circle_send': {
            $u = social_user();
            $uid = (int) $u['id'];
            $c = circle_for_member($id, $uid);
            if (circle_perm($c, member_of($id, $uid))['text'] !== 'on') fail('chat_closed', 403);
            $body = str_clean((string) ($b['body'] ?? ''), 500);
            if ($body === '') fail('generic');
            rate('cmsg.' . $uid, 30, 60);
            run('INSERT INTO circle_msgs (circle_id, uid, body, at) VALUES (?, ?, ?, ?)', [$id, $uid, $body, now_ms()]);
            ok(['messages' => circle_msgs($id, $uid, max(0, (int) ($b['after'] ?? 0)))]);
        }

        case 'circle_mod': {
            $u = social_user();
            $uid = (int) $u['id'];
            $c = circle_for_member($id, $uid);
            $me = member_of($id, $uid);
            $target = (int) ($b['uid'] ?? 0);
            $t = member_of($id, $target);
            $what = (string) ($b['do'] ?? '');
            if (!$t || $target === $uid || !in_array($me['role'], ['owner', 'mod'], true) || $t['role'] === 'owner') fail('forbidden', 403);
            if ($me['role'] === 'mod' && ($t['role'] === 'mod' || in_array($what, ['promote', 'demote'], true))) fail('forbidden', 403);
            if ($what === 'remove') run('DELETE FROM circle_members WHERE circle_id = ? AND uid = ?', [$id, $target]);
            elseif ($what === 'mute' || $what === 'unmute') run('UPDATE circle_members SET muted = ? WHERE circle_id = ? AND uid = ?', [$what === 'mute' ? 1 : 0, $id, $target]);
            elseif (($what === 'promote' || $what === 'demote') && $c['kind'] === 'personal') run('UPDATE circle_members SET role = ? WHERE circle_id = ? AND uid = ?', [$what === 'promote' ? 'mod' : 'member', $id, $target]);
            else fail('generic');
            ok(['circle' => circle_view(circle_row($id), $uid)]);
        }

        case 'circle_msg_hide': {
            $u = social_user();
            $uid = (int) $u['id'];
            circle_for_member($id, $uid);
            $mid = (int) ($b['mid'] ?? 0);
            $msg = row1('SELECT * FROM circle_msgs WHERE id = ? AND circle_id = ?', [$mid, $id]);
            $me = member_of($id, $uid);
            if (!$msg || ((int) $msg['uid'] !== $uid && !in_array($me['role'], ['owner', 'mod'], true))) fail('forbidden', 403);
            run('UPDATE circle_msgs SET hidden = 1 WHERE id = ?', [$mid]);
            ok(['hidden' => true]);
        }

        case 'circle_archive': {
            $u = social_user();
            $uid = (int) $u['id'];
            $c = circle_for_member($id, $uid);
            if ($c['kind'] !== 'personal' || (int) $c['owner'] !== $uid) fail('forbidden', 403);
            if (!empty($b['on'])) {
                run("UPDATE circles SET status = 'archived', archived = ? WHERE id = ?", [time(), $id]);
            } else {
                // Restaurer compte dans la limite des cercles actifs (rien n'est supprimé si la limite a baissé).
                $active = (int) val("SELECT COUNT(*) FROM circles WHERE owner = ? AND kind = 'personal' AND status = 'active'", [$uid]);
                if ($c['status'] !== 'active' && $active >= circle_limit(followers_count($uid, true))) fail('limit', 403);
                run("UPDATE circles SET status = 'active', archived = 0 WHERE id = ?", [$id]);
            }
            ok(['circle' => circle_view(circle_row($id), $uid)]);
        }

        case 'circle_match': {
            $u = social_user();
            $uid = (int) $u['id'];
            $p = profile_of($uid);
            if (!(int) $p['match_ok']) fail('consent_match', 403);
            $band = age_band($p);
            if ($band === '') fail('age_needed', 403);
            $kind = (string) ($b['kind'] ?? '');
            if (!in_array($kind, CIRCLE_MATCH_KINDS, true)) fail('generic');
            rate('cmatch.' . $uid, 30, 3600);
            $qid = 0;
            $v = 0;
            $goal = '';
            $mine = function (int $q) use ($uid) {
                return val('SELECT v FROM answers WHERE pid = ? AND qid = ?', ['u' . $uid, $q]);
            };
            if ($kind === 'journey' || $kind === 'perspectives') {
                $qid = (int) ($b['qid'] ?? 0);
                $a = $mine($qid);
                if (!isset(questions()[$qid]) || $a === false) fail('not_answered', 409);
                $v = (int) $a;
            } elseif ($kind === 'beginnings') {
                $goal = (string) ($b['goal'] ?? '');
                if (!in_array($goal, SOCIAL_GOALS, true)) fail('generic');
                run('INSERT OR IGNORE INTO user_goals (uid, goal, created) VALUES (?, ?, ?)', [$uid, $goal, time()]);
            } else {
                $qid = rarest_experience($uid);
                if (!$qid) fail('not_answered', 409);
                $v = (int) $mine($qid);
            }
            $keyV = $kind === 'journey' ? $v : 0;
            $existing = row1('SELECT c.* FROM circles c JOIN circle_members m ON m.circle_id = c.id WHERE m.uid = ? AND c.kind = ? AND c.qid = ? AND c.v = ? AND c.goal = ?',
                [$uid, $kind, $qid, $keyV, $goal]);
            if ($existing) ok(['circle' => circle_view($existing, $uid), 'joined' => false]);
            if ((int) val("SELECT COUNT(*) FROM circle_members m JOIN circles c ON c.id = m.circle_id WHERE m.uid = ? AND c.kind != 'personal'", [$uid]) >= play_cfg('circle_match_max', 8, 1, 50)) fail('limit', 403);
            $cap = play_cfg('circle_match_cap', 8, 2, 50);
            db()->exec('BEGIN IMMEDIATE');
            $found = null;
            foreach (rows("SELECT c.* FROM circles c WHERE c.kind = ? AND c.qid = ? AND c.v = ? AND c.goal = ? AND c.band = ? AND c.status = 'active'
                    AND (SELECT COUNT(*) FROM circle_members m WHERE m.circle_id = c.id) < c.cap ORDER BY c.id LIMIT 20", [$kind, $qid, $keyV, $goal, $band]) as $c) {
                $members = array_map('intval', array_column(rows('SELECT uid, v FROM circle_members WHERE circle_id = ?', [(int) $c['id']]), 'uid'));
                $clash = false;
                foreach ($members as $m) if (blocked_between($uid, $m)) $clash = true;
                // Regards différents : pas plus de la moitié du cercle avec la même façon de l'avoir vécue.
                if ($kind === 'perspectives' && (int) val('SELECT COUNT(*) FROM circle_members WHERE circle_id = ? AND v = ?', [(int) $c['id'], $v]) >= intdiv((int) $c['cap'], 2)) $clash = true;
                if (!$clash) {
                    $found = $c;
                    break;
                }
            }
            if (!$found) {
                run('INSERT INTO circles (kind, qid, v, goal, band, cap, chat, voice, created) VALUES (?, ?, ?, ?, ?, ?, 1, 0, ?)', [$kind, $qid, $keyV, $goal, $band, $cap, time()]);
                $found = circle_row((int) db()->lastInsertId());
            }
            run("INSERT OR IGNORE INTO circle_members (circle_id, uid, role, v, joined) VALUES (?, ?, 'member', ?, ?)", [(int) $found['id'], $uid, $v, time()]);
            db()->exec('COMMIT');
            ok(['circle' => circle_view($found, $uid), 'joined' => true]);
        }

        /* ------------------------------------------------------------ défis */

        case 'play_home': {
            $u = require_user();
            $uid = (int) $u['id'];
            $circleIds = array_map('intval', array_column(rows('SELECT circle_id FROM circle_members WHERE uid = ?', [$uid]), 'circle_id'));
            $cin = $circleIds ? implode(',', $circleIds) : '0';
            $cards = function (array $list) use ($uid) {
                $out = [];
                foreach ($list as $g) $out[] = game_card(game_tick((int) $g['id']) ?? $g, $uid);
                return $out;
            };
            $live = "'SCHEDULED','LOBBY','QUESTION_READING','ANSWERING','ANSWER_REVEAL','INTERMISSION','TIE_BREAKER','QUICK'";
            // 2.5.1 : jamais un défi supprimé (deleted) ; « Terminés » sans ceux que j'ai retirés de mon historique.
            $hidden = "g.id NOT IN (SELECT ref FROM user_hidden WHERE uid = $uid AND kind = 'game')";
            ok([
                'now' => now_ms(),
                'hosting' => $cards(rows("SELECT * FROM games WHERE host = ? AND deleted = 0 AND status IN ('DRAFT',$live) ORDER BY (status = 'DRAFT'), starts_at LIMIT 20", [$uid])),
                'joined' => $cards(rows("SELECT g.* FROM games g JOIN game_players p ON p.game_id = g.id WHERE p.uid = ? AND g.deleted = 0 AND g.status IN ($live) ORDER BY g.starts_at LIMIT 20", [$uid])),
                'discover' => $cards(rows("SELECT * FROM games WHERE status IN ($live) AND deleted = 0 AND host != ? AND (visibility = 'public' OR circle_id IN ($cin))
                    AND id NOT IN (SELECT game_id FROM game_players WHERE uid = ?) ORDER BY starts_at LIMIT 20", [$uid, $uid])),
                'past' => $cards(rows("SELECT g.* FROM games g LEFT JOIN game_players p ON p.game_id = g.id AND p.uid = ? WHERE g.status = 'FINISHED'
                    AND g.deleted = 0 AND $hidden AND (g.host = ? OR p.uid IS NOT NULL) ORDER BY g.phase_end DESC LIMIT 10", [$uid, $uid])),
            ]);
        }

        case 'play_get': {
            $u = current_user();
            $uid = $u ? (int) $u['id'] : 0;
            $g = game_by_code((string) ($_GET['code'] ?? ''));
            if (!$g || $g['status'] === 'DRAFT') fail('not_found', 404);
            $g = game_tick((int) $g['id']);
            if (!game_visible($g, $uid)) {
                ok(['game' => ['code' => $g['code'], 'title' => $g['title'], 'status' => $g['status'], 'host' => person((int) $g['host']), 'private' => true]]);
            }
            ok(['game' => game_card($g, $uid) + ['private' => false]]);
        }

        case 'play_draft': {
            $u = require_user();
            $g = own_game($id, (int) $u['id']);
            ok(['id' => (int) $g['id'], 'status' => $g['status'], 'code' => $g['status'] === 'DRAFT' ? null : $g['code'],
                'draft' => json_decode((string) $g['draft'], true) ?: draft_clean([])]);
        }

        case 'play_draft_save': {
            $u = social_user();
            $uid = (int) $u['id'];
            rate('draft.' . $uid, 600, 3600);
            $d = draft_clean($b['draft'] ?? []);
            $json = json_encode($d, JSON_UNESCAPED_UNICODE);
            if ($id > 0) {
                $g = own_game($id, $uid);
                if ($g['status'] !== 'DRAFT') fail('locked', 409);
                run('UPDATE games SET draft = ?, title = ?, updated = ? WHERE id = ?', [$json, $d['title'], time(), $id]);
            } else {
                if ((int) val("SELECT COUNT(*) FROM games WHERE host = ? AND status = 'DRAFT' AND deleted = 0", [$uid]) >= 10) fail('limit', 403);
                run('INSERT INTO games (code, host, title, lang, draft, created, updated) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [game_code(), $uid, $d['title'], $d['lang'], $json, time(), time()]);
                $id = (int) db()->lastInsertId();
            }
            ok(['id' => $id, 'saved_at' => now_ms(), 'errors' => (object) draft_errors($d, $uid)]);
        }

        /*
         * Brouillon « Do You Know Me? » collectif rempli depuis un pack de la bibliothèque (2.2.0, § 6) :
         * le draft doit déjà exister (play_draft_save d'abord, pour le titre et le reste des réglages).
         * L'hôte fournit sa vraie réponse pour chaque modèle (option_key) ; group_pack_questions() gèle le
         * texte et le mélange des options à cet instant et écrit dans le même games.draft, via le même
         * draft_question() que la saisie manuelle — aucun changement au moteur de partie.
         */
        case 'play_draft_from_pack': {
            if (!IMPACT_BETWEEN_US_ENABLED) fail('disabled', 404);
            $u = social_user();
            $uid = (int) $u['id'];
            rate('draft.' . $uid, 600, 3600);
            if ($id <= 0) fail('invalid', 400);
            $g = own_game($id, $uid);
            if ($g['status'] !== 'DRAFT') fail('locked', 409);
            $packId = (int) ($b['pack_id'] ?? 0);
            $correct = is_array($b['correct'] ?? null) ? $b['correct'] : [];
            $lang = impact_lang((string) ($b['lang'] ?? $g['lang']));
            $built = group_pack_questions($packId, $correct, $lang);

            $d = draft_clean(json_decode((string) $g['draft'], true));
            foreach ($built['questions'] as $i => $q) $d['questions'][$i] = draft_question($q, PLAY_ROUND_OPTIONS[$i + 1]);
            $ties = [];
            foreach ($built['ties'] as $q) $ties[] = draft_question($q, 4);
            $d['ties'] = $ties;
            $d['lang'] = $lang;
            $json = json_encode($d, JSON_UNESCAPED_UNICODE);
            run('UPDATE games SET draft = ?, lang = ?, updated = ? WHERE id = ?', [$json, $lang, time(), $id]);
            ok(['id' => $id, 'saved_at' => now_ms(), 'draft' => $d, 'errors' => (object) draft_errors($d, $uid)]);
        }

        case 'play_draft_delete': {
            $u = require_user();
            $g = own_game($id, (int) $u['id']);
            if ($g['status'] !== 'DRAFT') fail('locked', 409);
            run('DELETE FROM games WHERE id = ?', [$id]);
            ok(['deleted' => true]);
        }

        case 'play_publish': {
            $u = social_user();
            $uid = (int) $u['id'];
            $g = own_game($id, $uid);
            if ($g['status'] !== 'DRAFT') fail('locked', 409);
            $d = draft_clean(json_decode((string) $g['draft'], true));
            if ($e = draft_errors($d, $uid)) fail_fields($e);
            rate('publish.' . $uid, 20, 86400);
            $now = now_ms();
            $lobby = $d['lobby_min'] * 60000;
            $opens = $d['starts_at'] - $lobby;
            db()->beginTransaction();
            foreach ($d['questions'] as $i => $q) {
                run('INSERT INTO game_questions (game_id, ord, tie, prompt, options, correct) VALUES (?, ?, 0, ?, ?, ?)',
                    [$id, $i + 1, $q['prompt'], json_encode($q['options'], JSON_UNESCAPED_UNICODE), $q['correct']]);
            }
            foreach ($d['ties'] as $i => $q) {
                run('INSERT INTO game_questions (game_id, ord, tie, prompt, options, correct) VALUES (?, ?, 1, ?, ?, ?)',
                    [$id, PLAY_ROUNDS + 1 + $i, $q['prompt'], json_encode($q['options'], JSON_UNESCAPED_UNICODE), $q['correct']]);
            }
            run('UPDATE games SET status = ?, title = ?, lang = ?, visibility = ?, circle_id = ?, starts_at = ?, lobby_ms = ?, max_players = ?, places = ?,
                read_ms = ?, answer_ms = ?, chat_text = ?, chat_voice = ?, phase_start = ?, phase_end = ?, updated = ? WHERE id = ?', [
                $opens <= $now ? 'LOBBY' : 'SCHEDULED', $d['title'], $d['lang'], $d['visibility'], $d['circle_id'] ?: null, $d['starts_at'], $lobby,
                $d['max_players'], $d['places'], $d['read_s'] * 1000, $d['answer_s'] * 1000, (int) $d['chat_text'], (int) $d['chat_voice'],
                $now, $opens <= $now ? $d['starts_at'] : $opens, time(), $id]);
            db()->commit();
            ok(['game' => game_card(game_row($id), $uid)]);
        }

        /* ---- 2.3.0 : thèmes du cercle, suggestion, création simplifiée, démarrage par l'organisateur, Quick */

        case 'circle_themes_set': {
            if (!$isPost) fail('generic', 405);
            $u = social_user();
            $c = circle_for_member($id, (int) $u['id']);
            $m = member_of($id, (int) $u['id']);
            if ($c['kind'] !== 'personal' || $m['role'] !== 'owner') fail('forbidden', 403);
            $valid = array_column(dykm_themes('fr'), 'key');
            $themes = array_values(array_unique(array_filter(array_map('strval', is_array($b['themes'] ?? null) ? $b['themes'] : []), fn($t) => in_array($t, $valid, true))));
            run('UPDATE circles SET themes = ? WHERE id = ?', [$themes ? json_encode($themes) : '', $id]);
            ok(['circle' => circle_view(circle_row($id), (int) $u['id'])]);
        }

        case 'play_themes': {
            ok(['themes' => dykm_themes((string) ($_GET['lang'] ?? 'fr'))]);
        }

        case 'play_suggest': {
            if (!$isPost) fail('generic', 405);
            $u = social_user();
            $uid = (int) $u['id'];
            rate('suggest.' . $uid, 300, 3600);
            $cid = max(0, (int) ($b['circle_id'] ?? 0));
            $c = dykm_circle_for_host($cid, $uid);
            $count = max(1, min(PLAY_ROUNDS, (int) ($b['count'] ?? PLAY_ROUNDS)));
            $exclude = array_map('strval', is_array($b['exclude'] ?? null) ? $b['exclude'] : []);
            $lang = impact_lang((string) ($b['lang'] ?? 'fr'));
            $pool = dykm_pool(circle_themes($c), dykm_scope($cid, $uid), $exclude);
            // Jamais de réutilisation silencieuse : stock insuffisant = erreur explicite (créer manuellement, ou élargir les thèmes).
            if (count($pool) < $count) out(['error' => 'stock', 'available' => count($pool)], 409);
            shuffle($pool);
            $items = [];
            foreach (array_slice($pool, 0, $count) as $sid) if ($t = dykm_template($sid, $lang)) $items[] = $t;
            ok(['items' => $items, 'available' => count($pool), 'themes' => circle_themes($c)]);
        }

        case 'play_create': {
            if (!$isPost) fail('generic', 405);
            $u = social_user();
            $uid = (int) $u['id'];
            rate('publish.' . $uid, 20, 86400);
            $kind = (string) ($b['kind'] ?? '');
            if (!in_array($kind, ['quick', 'live'], true)) fail_fields(['kind' => 'required']);
            $cid = max(0, (int) ($b['circle_id'] ?? 0));
            $c = dykm_circle_for_host($cid, $uid);
            $lang = impact_lang((string) ($b['lang'] ?? 'fr'));
            $answers = is_array($b['answers'] ?? null) ? $b['answers'] : [];
            $sids = array_values(array_unique(array_map('strval', array_keys($answers))));
            if (count($sids) !== PLAY_ROUNDS || count($answers) !== PLAY_ROUNDS) fail_fields(['answers' => 'count']);
            $title = str_clean(is_string($b['title'] ?? null) ? $b['title'] : '', 80);
            if (mb_strlen($title) < 3) $title = dykm_default_title((string) $u['name'], $lang);
            $now = now_ms();
            $startsAt = max(0, (int) ($b['starts_at'] ?? 0));
            if ($kind === 'live' && $startsAt > 0) {
                if ($startsAt < $now + 60000) fail_fields(['starts_at' => 'too_soon']);
                if ($startsAt > $now + 30 * 86400000) fail_fields(['starts_at' => 'too_far']);
            }
            $scope = dykm_scope($cid, $uid);
            db()->exec('BEGIN IMMEDIATE');
            try {
                // Les modèles choisis doivent être encore disponibles pour ce cercle (thèmes autorisés, jamais utilisés).
                $pool = dykm_pool(circle_themes($c), $scope);
                foreach ($sids as $sid) if (!in_array($sid, $pool, true)) fail_fields(['answers.' . $sid => 'unavailable']);
                $questions = [];
                foreach ($sids as $i => $sid) $questions[] = draft_question(dykm_freeze($sid, (string) $answers[$sid], PLAY_ROUND_OPTIONS[$i + 1], $lang), PLAY_ROUND_OPTIONS[$i + 1]);
                $lobbyMs = 10 * 60000;
                if ($kind === 'quick') { $status = 'QUICK'; $start = $now; $pEnd = 0; $startsAt = $now; }
                elseif ($startsAt > 0) { $status = $startsAt - $lobbyMs <= $now ? 'LOBBY' : 'SCHEDULED'; $pEnd = $status === 'LOBBY' ? $startsAt : $startsAt - $lobbyMs; $start = $now; }
                else { $status = 'LOBBY'; $start = $now; $lobbyMs = 6 * 3600000; $startsAt = $now + $lobbyMs; $pEnd = $startsAt; } // l'organisateur démarre (play_start) ; sinon début automatique après 6 h
                run('INSERT INTO games (code, host, title, lang, draft, created, updated, status, visibility, circle_id, starts_at, lobby_ms, max_players, places,
                    read_ms, answer_ms, chat_text, chat_voice, phase_start, phase_end, kind) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    game_code(), $uid, $title, $lang, '', time(), time(), $status, $cid ? 'circle' : 'link', $cid ?: null, $startsAt, $lobbyMs,
                    max(2, min(play_cfg('play_max_players', 100, 2, 1000), (int) ($b['max_players'] ?? 30))), 1, 5000, 10000,
                    array_key_exists('chat_text', $b) ? (int) (bool) $b['chat_text'] : 1, 0, $start, $pEnd, $kind]);
                $gid = (int) db()->lastInsertId();
                foreach ($questions as $i => $q) {
                    run('INSERT INTO game_questions (game_id, ord, tie, prompt, options, correct) VALUES (?, ?, 0, ?, ?, ?)',
                        [$gid, $i + 1, $q['prompt'], json_encode($q['options'], JSON_UNESCAPED_UNICODE), $q['correct']]);
                }
                foreach ($sids as $sid) run('INSERT OR IGNORE INTO dykm_used (scope, stable_id, game_id, used) VALUES (?, ?, ?, ?)', [$scope, $sid, $gid, time()]);
                db()->exec('COMMIT');
            } catch (Throwable $e) {
                db()->exec('ROLLBACK');
                throw $e;
            }
            ok(['game' => game_card(game_row($gid), $uid)]);
        }

        case 'play_start': {
            if (!$isPost) fail('generic', 405);
            $u = social_user();
            $g = own_game($id, (int) $u['id']);
            if (($g['kind'] ?? 'live') !== 'live' || !in_array($g['status'], ['SCHEDULED', 'LOBBY'], true)) fail('locked', 409);
            db()->exec('BEGIN IMMEDIATE');
            $g = game_row($id);
            if (!in_array($g['status'], ['SCHEDULED', 'LOBBY'], true)) { db()->exec('ROLLBACK'); fail('locked', 409); }
            if (count_status($id, ['registered']) === 0) { db()->exec('ROLLBACK'); fail('nobody', 409); }
            // Même passage que la fin de la salle d'attente (game_advance, LOBBY), maintenant.
            run("UPDATE game_players SET status = 'qualified' WHERE game_id = ? AND status = 'registered'", [$id]);
            $g = game_set($g, 'QUESTION_READING', now_ms(), (int) $g['read_ms'], ['ord' => 1]);
            db()->exec('COMMIT');
            ok(['state' => game_view(game_row($id), (int) $u['id'], 0)]);
        }

        case 'play_quick': {
            $u = current_user();
            $uid = $u ? (int) $u['id'] : 0;
            $g = game_by_code((string) ($_GET['code'] ?? ''));
            if (!$g || ($g['kind'] ?? 'live') !== 'quick' || !game_visible($g, $uid)) fail('not_found', 404);
            ok(['quick' => quick_view($g, $uid)]);
        }

        case 'play_quick_submit': {
            if (!$isPost) fail('generic', 405);
            $u = social_user();
            $uid = (int) $u['id'];
            rate('quick.' . $uid, 60, 3600);
            $g = game_by_code((string) ($b['code'] ?? ''));
            if (!$g || ($g['kind'] ?? 'live') !== 'quick' || !game_visible($g, $uid)) fail('not_found', 404);
            if ((int) $g['host'] === $uid) fail('host', 409);
            if (blocked_between($uid, (int) $g['host'])) fail('blocked', 403);
            if ($g['status'] !== 'QUICK') fail('closed', 409);
            $gid = (int) $g['id'];
            $qs = rows('SELECT ord, options, correct FROM game_questions WHERE game_id = ? AND tie = 0 ORDER BY ord', [$gid]);
            $choices = is_array($b['choices'] ?? null) ? array_values($b['choices']) : [];
            if (count($choices) !== count($qs)) fail_fields(['choices' => 'count']);
            $good = 0;
            foreach ($qs as $i => $q) {
                $n = count(json_decode((string) $q['options'], true) ?: []);
                $ch = $choices[$i];
                if (!is_int($ch) || $ch < 0 || $ch >= $n) fail_fields(["choices.$i" => 'range']);
                if ($ch === (int) $q['correct']) $good++;
            }
            $ms = max(0, min(3600000, (int) ($b['ms'] ?? 0)));
            db()->exec('BEGIN IMMEDIATE');
            if (val('SELECT 1 FROM quick_results WHERE game_id = ? AND uid = ?', [$gid, $uid])) { db()->exec('ROLLBACK'); fail('already', 409); }
            run('INSERT INTO quick_results (game_id, uid, choices, good, total, ms, submitted) VALUES (?, ?, ?, ?, ?, ?, ?)', [$gid, $uid, json_encode($choices), $good, count($qs), $ms, now_ms()]);
            run("INSERT OR IGNORE INTO game_players (game_id, uid, status, joined, seen) VALUES (?, ?, 'finalist', ?, ?)", [$gid, $uid, now_ms(), now_ms()]);
            run('UPDATE game_players SET good = ?, total_ms = ? WHERE game_id = ? AND uid = ?', [$good, $ms, $gid, $uid]);
            db()->exec('COMMIT');
            ok(['quick' => quick_view(game_row($gid), $uid)]);
        }

        case 'play_cancel': {
            $u = require_user();
            $g = own_game($id, (int) $u['id']);
            if (in_array($g['status'], ['FINISHED', 'CANCELLED', 'DRAFT'], true)) fail('locked', 409);
            game_set($g, 'CANCELLED', now_ms(), 0, ['outcome' => 'host']);
            ok(['game' => game_card(game_row($id), (int) $u['id'])]);
        }

        // 2.5.1 — supprimer un défi pour tous (organisateur seulement, quel que soit son état). Un défi encore
        // ouvert est d'abord annulé comme par play_cancel (joueurs prévenus) ; puis suppression douce.
        case 'play_delete': {
            $u = require_user();
            $g = own_game($id, (int) $u['id']);
            if (!in_array($g['status'], ['FINISHED', 'CANCELLED', 'DRAFT'], true)) game_set($g, 'CANCELLED', now_ms(), 0, ['outcome' => 'host']);
            run('UPDATE games SET deleted = ? WHERE id = ? AND deleted = 0', [time(), $id]);
            ok(['deleted' => true]);
        }

        // 2.5.1 — retirer un défi terminé (ou annulé) de MON historique seulement ; les autres le voient encore.
        // Un défi en cours se quitte d'abord (play_leave) : pas de masquage silencieux d'une partie active.
        case 'play_hide_game': {
            $u = require_user();
            $uid = (int) $u['id'];
            $g = game_row($id);
            if (!$g || ((int) $g['host'] !== $uid && !game_player($id, $uid))) fail('not_found', 404);
            if (!in_array($g['status'], ['FINISHED', 'CANCELLED'], true)) fail('active', 409);
            run("INSERT OR IGNORE INTO user_hidden (uid, kind, ref, at) VALUES (?, 'game', ?, ?)", [$uid, $id, time()]);
            ok(['hidden' => true]);
        }

        case 'play_join': {
            $u = social_user();
            $uid = (int) $u['id'];
            rate('pjoin.' . $uid, 60, 3600);
            $g = game_by_code((string) ($b['code'] ?? ''));
            if (!$g || $g['status'] === 'DRAFT' || !game_visible($g, $uid)) fail('not_found', 404);
            if ((int) $g['host'] === $uid) fail('host', 409);
            if (blocked_between($uid, (int) $g['host'])) fail('blocked', 403);
            if (($g['kind'] ?? 'live') === 'quick') fail('quick', 409); // se joue par play_quick / play_quick_submit
            $g = game_tick((int) $g['id']);
            if (in_array($g['status'], ['FINISHED', 'CANCELLED'], true)) fail('closed', 409);
            $gid = (int) $g['id'];
            db()->exec('BEGIN IMMEDIATE');
            if (!game_player($gid, $uid)) {
                $open = in_array($g['status'], ['SCHEDULED', 'LOBBY'], true)
                    && count_status($gid, ['registered']) < (int) $g['max_players'];
                run('INSERT INTO game_players (game_id, uid, status, joined, seen) VALUES (?, ?, ?, ?, ?)', [$gid, $uid, $open ? 'registered' : 'spectator', now_ms(), now_ms()]);
            }
            db()->exec('COMMIT');
            ok(['state' => game_view(game_row($gid), $uid, 0)]);
        }

        case 'play_leave': {
            $u = require_user();
            $uid = (int) $u['id'];
            $g = game_tick($id);
            $p = $g ? game_player($id, $uid) : null;
            if (!$p) fail('not_found', 404);
            if (in_array($g['status'], ['SCHEDULED', 'LOBBY'], true) || $p['status'] === 'spectator') run('DELETE FROM game_players WHERE game_id = ? AND uid = ?', [$id, $uid]);
            elseif ($p['status'] === 'qualified') run("UPDATE game_players SET status = 'left', out_ord = ? WHERE game_id = ? AND uid = ?", [(int) $g['ord'], $id, $uid]);
            ok(['left' => true]);
        }

        case 'play_state': {
            $u = current_user();
            $uid = $u ? (int) $u['id'] : 0;
            $g = game_row($id);
            if (!$g || !game_visible($g, $uid)) fail('not_found', 404);
            $g = game_tick($id);
            // Présence : au plus une écriture toutes les 10 s par personne (SQLite partagé par tous les joueurs).
            $now = now_ms();
            if ($uid === (int) $g['host'] && (int) $g['host_seen'] < $now - 10000) run('UPDATE games SET host_seen = ? WHERE id = ?', [$now, $id]);
            elseif ($uid) run('UPDATE game_players SET seen = ? WHERE game_id = ? AND uid = ? AND seen < ?', [$now, $id, $uid, $now - 10000]);
            ok(['state' => game_view(game_row($id), $uid, max(0, (int) ($_GET['after'] ?? 0)))]);
        }

        case 'play_answer': {
            $u = require_user();
            $uid = (int) $u['id'];
            $ord = (int) ($b['ord'] ?? 0);
            $choice = $b['choice'] ?? null;
            if (!is_int($choice)) fail('generic');
            $pdo = db();
            $pdo->exec('BEGIN IMMEDIATE');
            $g = game_row($id);
            $p = $g ? game_player($id, $uid) : null;
            $now = now_ms();
            $err = null;
            if (!$g || !$p) $err = ['not_found', 404];
            elseif ($existing = row1('SELECT choice FROM game_answers WHERE game_id = ? AND ord = ? AND uid = ?', [$id, $ord, $uid])) {
                $pdo->exec('COMMIT');
                ok(['accepted' => true, 'already' => true, 'choice' => (int) $existing['choice']]);
            } elseif ($p['status'] !== 'qualified') $err = ['spectator', 403];
            elseif (!in_array($g['status'], ['ANSWERING', 'TIE_BREAKER'], true) || (int) $g['ord'] !== $ord || $now > (int) $g['phase_end'] + PLAY_GRACE_MS) {
                // Trop tard : manche déjà passée, ou temps écoulé (même si personne n'a encore fait avancer la partie).
                $late = $ord < (int) $g['ord'] || ($ord === (int) $g['ord'] && in_array($g['status'], ['ANSWERING', 'TIE_BREAKER', 'ANSWER_REVEAL', 'INTERMISSION'], true));
                $err = [$late ? 'late' : 'phase', 409];
            } else {
                $q = game_question($id, $ord);
                if (!$q || $choice < 0 || $choice >= count($q['options'])) $err = ['generic', 400];
            }
            if ($err) {
                $pdo->exec('ROLLBACK');
                fail($err[0], $err[1]);
            }
            run('INSERT OR IGNORE INTO game_answers (game_id, ord, uid, choice, ms, at) VALUES (?, ?, ?, ?, ?, ?)',
                [$id, $ord, $uid, $choice, max(0, $now - (int) $g['phase_start']), $now]);
            $pdo->exec('COMMIT');
            ok(['accepted' => true, 'already' => false, 'choice' => $choice]);
        }

        case 'play_chat': {
            $u = social_user();
            $uid = (int) $u['id'];
            $g = game_tick($id);
            if (!$g || !game_visible($g, $uid)) fail('not_found', 404);
            [$role, $muted] = game_role($g, $uid);
            if (game_perm($g, $role, $muted)['text'] !== 'on') fail('chat_closed', 403);
            $body = str_clean((string) ($b['body'] ?? ''), 300);
            if ($body === '') fail('generic');
            rate('pchat.' . $uid, 20, 60);
            run('INSERT INTO game_chat (game_id, uid, body, at) VALUES (?, ?, ?, ?)', [$id, $uid, $body, now_ms()]);
            ok(['state' => game_view(game_row($id), $uid, max(0, (int) ($b['after'] ?? 0)))]);
        }

        case 'play_mute': {
            $u = require_user();
            own_game($id, (int) $u['id']);
            $n = run('UPDATE game_players SET muted = ? WHERE game_id = ? AND uid = ?', [!empty($b['on']) ? 1 : 0, $id, (int) ($b['uid'] ?? 0)]);
            if (!$n) fail('not_found', 404);
            ok(['muted' => !empty($b['on'])]);
        }

        case 'play_hide': {
            $u = require_user();
            own_game($id, (int) $u['id']);
            run('UPDATE game_chat SET hidden = 1 WHERE id = ? AND game_id = ?', [(int) ($b['mid'] ?? 0), $id]);
            ok(['hidden' => true]);
        }

        case 'play_join_circle': {
            $u = social_user();
            $uid = (int) $u['id'];
            $g = game_row($id);
            $p = $g ? game_player($id, $uid) : null;
            if (!$g || !$p || $p['status'] !== 'winner' || $g['circle_id'] === null) fail('forbidden', 403);
            $c = circle_row((int) $g['circle_id']);
            if (!$c || $c['status'] !== 'active') fail('archived', 409);
            if ($c['owner'] !== null && blocked_between($uid, (int) $c['owner'])) fail('blocked', 403);
            run("INSERT OR IGNORE INTO circle_members (circle_id, uid, role, joined) VALUES (?, ?, 'member', ?)", [(int) $c['id'], $uid, time()]);
            ok(['circle' => circle_view($c, $uid)]);
        }

        /* ---------------------------------------------- modération (admin) */

        case 'mod_social': {
            require_admin();
            $items = [];
            foreach (rows("SELECT * FROM social_reports WHERE status = 'open' ORDER BY id DESC LIMIT 100") as $r) {
                $ctx = null;
                if ($r['kind'] === 'game_msg') $ctx = row1('SELECT id, game_id, uid, body, hidden FROM game_chat WHERE id = ?', [(int) $r['ref']]);
                elseif ($r['kind'] === 'circle_msg') $ctx = row1('SELECT id, circle_id, uid, body, hidden FROM circle_msgs WHERE id = ?', [(int) $r['ref']]);
                elseif ($r['kind'] === 'voice_note') $ctx = row1('SELECT id, circle_id, duo_id, uid, duration_ms, created FROM voice_notes WHERE id = ?', [(int) $r['ref']]);
                elseif ($r['kind'] === 'game') $ctx = row1('SELECT id, code, title, host, status FROM games WHERE id = ?', [(int) $r['ref']]);
                elseif ($r['kind'] === 'circle') $ctx = row1('SELECT id, name, owner, status FROM circles WHERE id = ?', [(int) $r['ref']]);
                elseif ($r['kind'] === 'user') $ctx = person((int) $r['ref']) + ['has_photo'=>(bool)val('SELECT 1 FROM profile_photos WHERE uid=?',[(int)$r['ref']])];
                $items[] = ['id' => (int) $r['id'], 'kind' => $r['kind'], 'ref' => (int) $r['ref'], 'reason' => $r['reason'], 'created' => (int) $r['created'],
                    'by' => person((int) $r['uid']), 'context' => $ctx];
            }
            ok(['items' => $items]);
        }

        case 'mod_social_set': {
            require_admin();
            $r = row1('SELECT * FROM social_reports WHERE id = ?', [$id]);
            if (!$r) fail('not_found', 404);
            if (!empty($b['hide'])) {
                if ($r['kind'] === 'game_msg') run('UPDATE game_chat SET hidden = 1 WHERE id = ?', [(int) $r['ref']]);
                if ($r['kind'] === 'circle_msg') run('UPDATE circle_msgs SET hidden = 1 WHERE id = ?', [(int) $r['ref']]);
                if ($r['kind'] === 'voice_note') run('DELETE FROM voice_notes WHERE id = ?', [(int) $r['ref']]);
                if ($r['kind'] === 'user' && !empty($b['remove_photo'])) run('DELETE FROM profile_photos WHERE uid = ?', [(int)$r['ref']]);
                if ($r['kind'] === 'circle') run("UPDATE circles SET status = 'archived', archived = ? WHERE id = ?", [time(), (int) $r['ref']]);
                if ($r['kind'] === 'game') run("UPDATE games SET status = 'CANCELLED', outcome = 'moderation' WHERE id = ? AND status != 'FINISHED'", [(int) $r['ref']]);
            }
            run("UPDATE social_reports SET status = 'closed' WHERE id = ?", [$id]);
            ok(['closed' => true]);
        }
    }
    fail('not_found', 404);
}
