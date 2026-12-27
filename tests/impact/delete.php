<?php
/**
 * 2.5.1 — suppression et masquage (cercles, défis, parcours Between Us), sur le faux hébergement de run.sh :
 * seul le propriétaire supprime pour tous, un membre quitte ou retire de SON historique, un tiers ne peut
 * rien ; rien de supprimé ne réapparaît dans les listes ni par lien direct ; suppression douce (lignes
 * gardées en base). Les parcours Between Us passent par un second serveur propre à la suite (server2.php),
 * avec Between Us et les médias activés.
 *   php tests/impact/delete.php <url de api.php> <chemin de la base de test> <dossier $DIR de run.sh> <port>
 */
declare(strict_types=1);

[$_, $API, $DBP, $DIR, $PORT] = $argv + [null, null, null, null, null];
if (!$API || !$DBP || !is_file($DBP) || !$DIR || !$PORT) {
    fwrite(STDERR, "usage : delete.php <api> <base> <dossier> <port>\n");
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

/** Requête d'application (en-têtes 2.4.0+ : X-Impact-Duo 2, X-Impact-Media 1) vers $api (serveur principal par défaut). */
function req(?array $who, string $action, ?array $body = null, array $query = [], ?string $api = null): array
{
    global $API;
    $ch = curl_init(($api ?? $API) . '?' . http_build_query(['action' => $action] + $query));
    $h = ['X-Impact-App: 1', 'X-Requested-With: impact', 'X-Impact-Duo: 2', 'X-Impact-Media: 1'];
    if ($who) { $h[] = 'X-Impact-Token: ' . $who['token']; $h[] = 'X-CSRF: ' . $who['csrf']; }
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code, 'raw' => $raw] + (is_array($j) ? $j : ['error' => 'not_json']);
}
function n(string $sql, array $p = []): int { global $db; $s = $db->prepare($sql); $s->execute($p); return (int) $s->fetchColumn(); }
function ids(array $items): array { return array_map(fn($i) => (int) ($i['id'] ?? 0), $items); }
function ms(): int { return (int) floor(microtime(true) * 1000); }
function page(string $url): string { $c = curl_init($url); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]); return (string) curl_exec($c); }

$O = account('Owner Delta', 'owner-del@example.test');
$M = account('Membre Delta', 'member-del@example.test');
$T = account('Tiers Delta', 'third-del@example.test');
foreach ([$O, $M, $T] as $who) {
    $r = req($who, 'social_profile', ['social_ok' => true, 'avatar' => 'a2', 'birth_date' => '1990-05-14']);
    check(!empty($r['ok']), 'profil social : ' . $who['name']);
}
check(n('PRAGMA user_version') === 20, 'schéma v20 (suppression douce)');

/* ------------------------------------------------------------------------------------ cercles */

$r = req($O, 'circle_create', ['name' => 'Cercle à supprimer']);
$cid = (int) ($r['circle']['id'] ?? 0);
$invite = (string) ($r['circle']['invite'] ?? '');
check($cid > 0 && $invite !== '' && ($r['circle']['can_delete'] ?? null) === true, 'DEL-C1 cercle créé : can_delete pour le propriétaire');
$r = req($M, 'circle_join', ['code' => $invite]);
check(($r['circle']['role'] ?? '') === 'member' && ($r['circle']['can_delete'] ?? null) === false, 'DEL-C1 membre : can_delete faux');
$db->prepare('INSERT INTO voice_notes (circle_id, uid, nonce, wav, duration_ms, created) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute([$cid, $O['id'], 'n-c1', 'RIFF', 1000, time()]);

// Défi ouvert rattaché au cercle (annulé par la suppression du cercle).
function questions(): array
{
    $q = [];
    foreach ([6, 5, 4, 3, 2] as $i => $n) {
        $opts = [];
        for ($j = 0; $j < $n; $j++) $opts[] = 'Choix ' . ($i + 1) . '-' . ($j + 1);
        $q[] = ['prompt' => 'Question ' . ($i + 1), 'options' => $opts, 'correct' => $n - 1];
    }
    return $q;
}
function publish(array $host, string $title, ?int $circle): array
{
    $draft = ['title' => $title, 'visibility' => 'link', 'questions' => questions(),
        'ties' => [['prompt' => 'Départage', 'options' => ['Oui', 'Non'], 'correct' => 0]],
        'starts_at' => ms() + 120000, 'lobby_min' => 5, 'max_players' => 5, 'places' => 1, 'answer_s' => 10, 'read_s' => 5,
        'chat_text' => true, 'chat_voice' => false, 'lang' => 'fr'];
    if ($circle) $draft['circle_id'] = $circle;
    $r = req($host, 'play_draft_save', ['draft' => $draft]);
    $r = req($host, 'play_publish', ['id' => (int) ($r['id'] ?? 0)]);
    return $r['game'] ?? [];
}
$cg = publish($O, 'Défi du cercle', $cid);
check(($cg['status'] ?? '') === 'LOBBY', 'DEL-C2 défi du cercle publié (salle d\'attente)');

$r = req($M, 'circle_delete', ['id' => $cid]);
check($r['code'] === 403 && ($r['error'] ?? '') === 'forbidden', 'DEL-C3 un membre ne supprime pas le cercle (403)');
$r = req($T, 'circle_delete', ['id' => $cid]);
check($r['code'] === 403, 'DEL-C3 un tiers ne supprime pas le cercle (403)');
$r = req($O, 'circle_delete', ['id' => $cid]);
check(!empty($r['ok']), 'DEL-C4 le propriétaire supprime son cercle');
$r = req($O, 'circle_delete', ['id' => $cid]);
check($r['code'] === 404, 'DEL-C4 seconde suppression : 404');
check(!in_array($cid, ids(req($O, 'circle_list')['items'] ?? []), true), 'DEL-C5 absent de la liste du propriétaire');
check(!in_array($cid, ids(req($M, 'circle_list')['items'] ?? []), true), 'DEL-C5 absent de la liste du membre');
check(req($M, 'circle_get', null, ['id' => $cid])['code'] === 404, 'DEL-C5 lien direct (circle_get) : 404');
check(req($M, 'circle_send', ['id' => $cid, 'body' => 'encore là ?'])['code'] === 404, 'DEL-C5 plus aucun message possible');
check(req($T, 'circle_join', ['code' => $invite])['code'] === 404, 'DEL-C5 ancien code d\'invitation : 404');
check(req($M, 'media_voice_list', null, ['scope' => 'circle', 'id' => $cid])['code'] === 404, 'DEL-C5 notes vocales du cercle inaccessibles');
check($db->query('SELECT status FROM games WHERE id = ' . (int) ($cg['id'] ?? 0))->fetchColumn() === 'CANCELLED', 'DEL-C6 son défi encore ouvert est annulé');
check(n('SELECT COUNT(*) FROM circles WHERE id = ? AND deleted > 0', [$cid]) === 1 && n('SELECT COUNT(*) FROM circle_members WHERE circle_id = ?', [$cid]) === 2
    && n('SELECT COUNT(*) FROM voice_notes WHERE circle_id = ?', [$cid]) === 1, 'DEL-C7 suppression douce : cercle, membres et notes gardés en base');
check(!str_contains(page(dirname($API) . '/defi.php?cercle=' . $invite), 'Cercle à supprimer'), 'DEL-C8 page d\'invitation web : le cercle supprimé n\'apparaît plus');
$r = req($O, 'circle_create', ['name' => 'Nouveau cercle']);
$c2 = (int) ($r['circle']['id'] ?? 0);
check($c2 > 0, 'DEL-C9 la place libérée permet un nouveau cercle');
req($M, 'circle_join', ['code' => (string) ($r['circle']['invite'] ?? '')]);
check(!empty(req($M, 'circle_leave', ['id' => $c2])['ok']) && in_array($c2, ids(req($O, 'circle_list')['items'] ?? []), true),
    'DEL-C9 un membre quitte (circle_leave) : le cercle reste pour le propriétaire');
check(req($O, 'circle_leave', ['id' => $c2])['code'] === 409, 'DEL-C9 le propriétaire ne « quitte » pas son cercle (409) : il le supprime');

/* -------------------------------------------------------------------------------------- défis */

$g1 = publish($O, 'Défi ouvert', null);
$gid1 = (int) ($g1['id'] ?? 0);
$code1 = (string) ($g1['code'] ?? '');
check($gid1 > 0 && ($g1['can_delete'] ?? null) === true && ($g1['can_hide'] ?? null) === false, 'DEL-G1 défi ouvert : can_delete pour l\'organisateur');
$r = req($M, 'play_join', ['code' => $code1]);
check($r['code'] === 200 && !empty($r['ok']), 'DEL-G1 le membre rejoint');
$r = req($M, 'play_get', null, ['code' => $code1]);
check(($r['game']['can_delete'] ?? null) === false && ($r['game']['can_hide'] ?? null) === false, 'DEL-G1 joueur : ni suppression ni masquage d\'un défi ouvert');
check(req($M, 'play_delete', ['id' => $gid1])['code'] === 404, 'DEL-G2 un joueur ne supprime pas le défi');
check(req($T, 'play_delete', ['id' => $gid1])['code'] === 404, 'DEL-G2 un tiers ne supprime pas le défi');
$r = req($M, 'play_hide_game', ['id' => $gid1]);
check($r['code'] === 409 && ($r['error'] ?? '') === 'active', 'DEL-G2 masquer un défi ouvert : 409 active (le quitter d\'abord)');
check(!empty(req($O, 'play_delete', ['id' => $gid1])['ok']), 'DEL-G3 l\'organisateur supprime un défi ouvert');
check($db->query("SELECT status FROM games WHERE id = $gid1")->fetchColumn() === 'CANCELLED' && n('SELECT deleted FROM games WHERE id = ?', [$gid1]) > 0,
    'DEL-G3 annulé puis supprimé (doux)');
check(req($M, 'play_get', null, ['code' => $code1])['code'] === 404 && req($O, 'play_state', null, ['id' => $gid1])['code'] === 404, 'DEL-G3 lien direct : 404 pour tous');
$home = req($M, 'play_home');
check(!in_array($gid1, ids(array_merge($home['joined'] ?? [], $home['discover'] ?? [], $home['past'] ?? [])), true), 'DEL-G3 absent de l\'accueil du joueur');
check(!str_contains(page(dirname($API) . '/defi.php?c=' . $code1), 'Défi ouvert'), 'DEL-G3 page web du défi : plus affiché');

$g2 = publish($O, 'Défi terminé', null);
$gid2 = (int) ($g2['id'] ?? 0);
req($M, 'play_join', ['code' => (string) ($g2['code'] ?? '')]);
$db->prepare("UPDATE games SET status = 'FINISHED', phase_end = ? WHERE id = ?")->execute([ms(), $gid2]);
$past = req($M, 'play_home')['past'] ?? [];
$card = array_values(array_filter($past, fn($g) => (int) $g['id'] === $gid2))[0] ?? [];
check(($card['can_hide'] ?? null) === true && ($card['can_delete'] ?? null) === false, 'DEL-G4 défi terminé : le joueur peut le retirer de son historique');
check(req($T, 'play_hide_game', ['id' => $gid2])['code'] === 404, 'DEL-G4 un tiers ne masque rien');
check(!empty(req($M, 'play_hide_game', ['id' => $gid2])['ok']) && !empty(req($M, 'play_hide_game', ['id' => $gid2])['ok']), 'DEL-G4 masquer (deux fois : idempotent)');
check(!in_array($gid2, ids(req($M, 'play_home')['past'] ?? []), true), 'DEL-G4 absent des « terminés » du joueur');
check(in_array($gid2, ids(req($O, 'play_home')['past'] ?? []), true), 'DEL-G4 l\'organisateur le voit toujours');
check(!empty(req($O, 'play_delete', ['id' => $gid2])['ok']) && !in_array($gid2, ids(req($O, 'play_home')['past'] ?? []), true), 'DEL-G5 l\'organisateur supprime un défi terminé');

/* ------------------------------------------------------------------ parcours Between Us (serveur 2) */

require_once __DIR__ . '/server2.php';
$API2 = server2_start($DIR, $DBP, (int) $PORT + 18, 'delete', false, "define('IMPACT_MEDIA_ENABLED', true);\n");
// Current Between Us uses validated virtual packs, not the retired library modes.
require_once __DIR__ . '/../../impact/lib/baynana.php';
$pack = 810005;
check((BAY_PACKS['impact_compare'][$pack] ?? null) === 5, 'pack impact_compare-5 available');
function journey(array $a, array $b): int
{
    global $API2, $pack;
    $r = req($a, 'duo_create', ['mode' => 'impact_compare', 'play_mode' => 'async', 'pack_id' => $pack, 'lang' => 'fr'], [], $API2);
    $sid = (int) ($r['session']['id'] ?? 0);
    $l = req($a, 'duo_invite_external', ['session' => $sid], [], $API2);
    parse_str((string) parse_url((string) ($l['link'] ?? ''), PHP_URL_QUERY), $q);
    $r = req($b, 'duo_accept', ['token' => (string) ($q['duo'] ?? '')], [], $API2);
    return ($r['session']['status'] ?? '') === 'in_progress' ? $sid : 0;
}
function mine(array $who): array { global $API2; return req($who, 'duo_my', null, [], $API2)['items'] ?? []; }
function item(array $who, int $sid): array { return array_values(array_filter(mine($who), fn($i) => (int) $i['id'] === $sid))[0] ?? []; }

$s1 = journey($O, $M);
check($s1 > 0, 'DEL-D1 parcours en cours entre O (hôte) et M');
check((item($O, $s1)['can_delete'] ?? null) === true && (item($O, $s1)['can_hide'] ?? null) === false, 'DEL-D1 hôte : can_delete ; pas de masquage d\'un parcours en cours');
check((item($M, $s1)['can_delete'] ?? null) === false, 'DEL-D1 partenaire : can_delete faux');
$r = req($M, 'duo_delete', ['session' => $s1], [], $API2);
check($r['code'] === 403 && ($r['error'] ?? '') === 'forbidden', 'DEL-D2 le partenaire ne supprime pas pour les deux (403)');
check(req($T, 'duo_delete', ['session' => $s1], [], $API2)['code'] === 403 && req($T, 'duo_hide', ['session' => $s1], [], $API2)['code'] === 403, 'DEL-D2 un tiers : 403');
$r = req($M, 'duo_hide', ['session' => $s1], [], $API2);
check($r['code'] === 409 && ($r['error'] ?? '') === 'active', 'DEL-D2 masquer un parcours en cours : 409 active');

/* ------------------------------------------- conversation 2.5.1 (séparée de la révélation, décision I15) */

function nonce(): string { return bin2hex(random_bytes(16)); }
$n1 = nonce();
$r = req($O, 'duo_msg_send', ['session' => $s1, 'body' => 'Coucou, prêt·e ?', 'nonce' => $n1], [], $API2);
check(($r['msg']['mine'] ?? null) === true && ($r['msg']['body'] ?? '') === 'Coucou, prêt·e ?', 'CHAT-1 message envoyé AVANT toute réponse');
$again = req($O, 'duo_msg_send', ['session' => $s1, 'body' => 'Coucou, prêt·e ?', 'nonce' => $n1], [], $API2);
check(($again['msg']['id'] ?? 0) === ($r['msg']['id'] ?? -1) && n('SELECT COUNT(*) FROM duo_msgs WHERE session_id = ?', [$s1]) === 1, 'CHAT-2 renvoi (même nonce) : idempotent, pas de doublon');
req($O, 'duo_msg_send', ['session' => $s1, 'body' => 'Deuxième message', 'nonce' => nonce()], [], $API2);
check((item($M, $s1)['unread'] ?? 0) === 2 && (item($M, $s1)['chat'] ?? null) === true, 'CHAT-3 non-lus du partenaire : 2 ; conversation ouverte');
$r = req($M, 'duo_msgs', null, ['session' => $s1, 'read' => 1], $API2);
check(count($r['items'] ?? []) === 2 && ($r['items'][0]['mine'] ?? true) === false && ($r['voice'] ?? null) === true, 'CHAT-4 le partenaire lit la conversation (voix proposée : médias actifs, deux comptes)');
check((item($M, $s1)['unread'] ?? -1) === 0, 'CHAT-4 lu : plus de non-lus');
check(n("SELECT COUNT(*) FROM notifications WHERE uid = ? AND kind = 'duo.message_received'", [$M['id']]) === 1, 'CHAT-5 une seule notification pour plusieurs messages (par heure), sans le contenu');
check(!str_contains((string) $db->query("SELECT ref FROM notifications WHERE kind = 'duo.message_received'")->fetchColumn(), 'Coucou'), 'CHAT-5 la notification ne contient pas le message');
check(req($T, 'duo_msgs', null, ['session' => $s1], $API2)['code'] === 403 && req($T, 'duo_msg_send', ['session' => $s1, 'body' => 'x', 'nonce' => nonce()], [], $API2)['code'] === 403, 'CHAT-6 un tiers ne lit ni n\'écrit');
$r = req($M, 'duo_msg_send', ['session' => $s1, 'body' => str_repeat('a', 1001), 'nonce' => nonce()], [], $API2);
check($r['code'] === 400 && isset($r['fields']['body']), 'CHAT-7 message trop long refusé');
check(!(req($M, 'media_voice_list', null, ['scope' => 'duo', 'id' => $s1], $API2)['can_send'] ?? true), 'CHAT-8 voice disabled by default');
check(req($M, 'media_duo_voice_set', ['id'=>$s1,'enabled'=>true], [], $API2)['code'] === 403, 'CHAT-8 non-host cannot activate');
check(req($O, 'media_duo_voice_set', ['id'=>$s1,'enabled'=>true], [], $API2)['code'] === 200, 'CHAT-8 host activates for two adults');
check(req($M, 'media_voice_list', null, ['scope' => 'duo', 'id' => $s1], $API2)['can_send'] ?? false, 'CHAT-8 voix ouverte avant la révélation (rang 1, aucune réponse)');
$st = req($M, 'duo_state', null, ['session' => $s1, 'lang' => 'fr'], $API2);
check(($st['journey']['ord'] ?? 0) === 1 && ($st['journey']['phase'] ?? '') === 'answer' && !str_contains($st['raw'] ?? '', 'Coucou'), 'CHAT-9 la conversation ne change ni le rang ni la phase, et n\'apparaît pas dans l\'état du parcours');
$mid = (int) ($again['msg']['id'] ?? 0);
check(req($M, 'duo_msg_delete', ['session' => $s1, 'id' => $mid], [], $API2)['code'] === 404 && !empty(req($O, 'duo_msg_delete', ['session' => $s1, 'id' => $mid], [], $API2)['ok']), 'CHAT-10 chacun efface seulement ses propres messages');

$s2 = journey($O, $M);
$db->prepare("UPDATE duo_sessions SET status = 'completed', ended_at = ? WHERE id = ?")->execute([time(), $s2]);
$db->prepare('INSERT INTO voice_notes (duo_id, uid, nonce, wav, duration_ms, created) VALUES (?, ?, ?, ?, ?, ?)')->execute([$s2, $O['id'], 'n-d2', 'RIFF', 1000, time()]);
check((item($M, $s2)['can_hide'] ?? null) === true, 'DEL-D3 parcours terminé : le partenaire peut le retirer');
check(req($M, 'media_voice_list', null, ['scope' => 'duo', 'id' => $s2], $API2)['code'] === 200, 'DEL-D3 notes vocales servies avant suppression');
check(!empty(req($M, 'duo_msg_send', ['session' => $s2, 'body' => 'Merci pour ce parcours', 'nonce' => nonce()], [], $API2)['msg']), 'CHAT-11 conversation encore ouverte après la fin');
check(!empty(req($M, 'duo_hide', ['session' => $s2], [], $API2)['ok']), 'DEL-D3 le partenaire retire le parcours de son historique');
check(!in_array($s2, ids(mine($M)), true) && in_array($s2, ids(mine($O)), true), 'DEL-D3 absent chez lui seulement ; l\'hôte le garde');

check(!empty(req($O, 'duo_delete', ['session' => $s1], [], $API2)['ok']), 'DEL-D4 l\'hôte supprime un parcours en cours');
check(!in_array($s1, ids(mine($O)), true) && !in_array($s1, ids(mine($M)), true), 'DEL-D4 absent des deux listes (aucune réapparition)');
check(req($M, 'duo_state', null, ['session' => $s1, 'lang' => 'fr'], $API2)['code'] === 404 && req($M, 'duo_msgs', null, ['session' => $s1], $API2)['code'] === 404, 'DEL-D4 lien direct (duo_state) et conversation : 404');
check(n("SELECT COUNT(*) FROM duo_invites WHERE session_id = ? AND status = 'pending'", [$s1]) === 0, 'DEL-D4 aucune invitation encore valable');
check(n("SELECT COUNT(*) FROM notifications WHERE uid = ? AND kind = 'duo.session_canceled'", [$M['id']]) === 1, 'DEL-D4 le partenaire est prévenu une fois (annulation)');
check(!empty(req($O, 'duo_delete', ['session' => $s2], [], $API2)['ok']) && !in_array($s2, ids(mine($O)), true), 'DEL-D5 l\'hôte supprime un parcours terminé');
check(req($O, 'media_voice_list', null, ['scope' => 'duo', 'id' => $s2], $API2)['code'] === 404, 'DEL-D5 ses notes vocales ne sont plus servies');
check(n('SELECT COUNT(*) FROM duo_sessions WHERE id IN (?, ?) AND deleted > 0', [$s1, $s2]) === 2 && n('SELECT COUNT(*) FROM voice_notes WHERE duo_id = ?', [$s2]) === 1,
    'DEL-D6 suppression douce : sessions et notes gardées en base');
check(req($O, 'duo_delete', ['session' => $s2], [], $API2)['code'] === 404, 'DEL-D6 seconde suppression : 404');

echo $failed ? "delete.php : " . count($failed) . " échec(s), $pass réussite(s)\n" : "ok - delete.php : $pass vérifications (suppression / masquage 2.5.1)\n";
exit($failed ? 1 : 0);
