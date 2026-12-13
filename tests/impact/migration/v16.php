<?php
// Migration v15 → v16 (Between Us 2.4.0, parcours synchronisé) et retour arrière, avec de vraies sessions Between Us :
//   php v16.php <étape> <api> <base> <dossier>   étape = seed | upgrade | rollback | restore
// seed     : ANCIEN code (production 2.3.0, v15) — comptes, session historique A = 5 / B = 2, invitation en attente ;
// upgrade  : code 2.4.0 — v16, données d'avant intactes, clients mêlés (2.3.0 sans en-tête, 2.4.0 avec X-Impact-Duo: 2) ;
// rollback : ANCIEN code sur la base v16 — rien de perdu, aucune révélation anticipée, la base reste v16 ;
// restore  : la sauvegarde v15 restaurée redonne exactement la base d'avant, utilisable par l'ancien code.
require __DIR__ . '/lib.php';
[$_, $STEP, $API, $DBP, $DIR] = $argv;
$db = pdo($DBP);
$stateFile = "$DIR/v16-state.json";

/** Appel HTTP ; $proto = 2 ajoute l'en-tête du client 2.4.0, 0 imite un client 2.3.0 (aucun en-tête). */
function call(string $api, ?array $who, string $action, ?array $body = null, array $q = [], int $proto = 0): array
{
    $ch = curl_init($api . '?' . http_build_query(['action' => $action] + $q));
    $h = ['X-Impact-App: 1', 'X-Requested-With: impact'];
    if ($proto >= 2) $h[] = 'X-Impact-Duo: ' . $proto;
    if ($who) { $h[] = 'X-Impact-Token: ' . $who['token']; $h[] = 'X-CSRF: ' . $who['csrf']; }
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code, 'raw' => substr($raw, 0, 300)] + (is_array($j) ? $j : ['error' => 'not_json']);
}
function pack_id(PDO $db, string $slug): int { $s = $db->prepare('SELECT id FROM lib_packs WHERE slug = ?'); $s->execute([$slug]); return (int) $s->fetchColumn(); }
function token(string $link): string { parse_str((string) parse_url($link, PHP_URL_QUERY), $o); return (string) ($o['duo'] ?? ''); }
/** Session historique : répond au prochain rang (la forme historique place ce rang en tête de « questions »). */
function answer_next(string $api, array $who, int $sid, int $opt, string $share, int $proto = 0): array
{
    $q = call($api, $who, 'duo_state', null, ['session' => $sid, 'lang' => 'fr'], $proto)['questions'][0] ?? [];
    $r = call($api, $who, 'duo_answer', ['session' => $sid, 'ord' => (int) ($q['ord'] ?? 0), 'option_key' => $q['options'][$opt]['id'] ?? '', 'share' => $share], [], $proto);
    return ['code' => $r['code'], 'ord' => (int) ($q['ord'] ?? 0)];
}
function n(PDO $db, string $sql): int { return (int) $db->query($sql)->fetchColumn(); }
/** Colonnes de chaque table (pour comparer après une migration additive sur les seules colonnes d'avant). */
function columns(PDO $db): array
{
    $out = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $out[$t] = array_column($db->query("PRAGMA table_info(\"$t\")")->fetchAll(), 'name');
    }
    return $out;
}
function duo_tables(array $snap): array { return array_intersect_key($snap, array_flip(['duo_sessions', 'duo_participants', 'duo_questions', 'duo_answers', 'duo_invites', 'users', 'answers', 'stories', 'lib_packs', 'lib_templates', 'lib_versions', 'lib_options', 'games', 'circles'])); }

if ($STEP === 'seed') {
    check(call($API, null, 'config')['code'] === 200, 'ancien code : config');
    check(n($db, 'PRAGMA user_version') === 15, 'ancien code (2.3.0) : base créée en v15');
    $A = account($db, 'Amina', 'amina-v16@example.test');
    $B = account($db, 'Bilal', 'bilal-v16@example.test');
    // Session historique « qu'est-ce qui nous relie » : A répond aux 5 rangs, B à 2 (dont une réponse privée).
    $r = call($API, $A, 'duo_create', ['mode' => 'what_connects_us', 'play_mode' => 'async', 'pack_id' => pack_id($db, 'what_connects_us-5')]);
    check($r['code'] === 200, 'ancien code : duo_create ' . $r['raw']);
    $L = (int) ($r['session']['id'] ?? 0);
    $l = call($API, $A, 'duo_invite_external', ['session' => $L]);
    check(call($API, $B, 'duo_accept', ['token' => token((string) ($l['link'] ?? ''))])['code'] === 200, 'ancien code : B accepte');
    for ($i = 1; $i <= 5; $i++) { $r = answer_next($API, $A, $L, 0, 'shared'); check($r['code'] === 200 && $r['ord'] === $i, "ancien code : A répond au rang $i"); }
    for ($i = 1; $i <= 2; $i++) { $r = answer_next($API, $B, $L, 1, $i === 2 ? 'private' : 'shared'); check($r['code'] === 200 && $r['ord'] === $i, "ancien code : B répond au rang $i"); }
    // Invitation créée par l'ancien code, acceptée seulement après la migration.
    $r = call($API, $A, 'duo_create', ['mode' => 'what_connects_us', 'play_mode' => 'async', 'pack_id' => pack_id($db, 'what_connects_us-5')]);
    $P = (int) ($r['session']['id'] ?? 0);
    $pl = call($API, $A, 'duo_invite_external', ['session' => $P]);
    check($P > 0 && !empty($pl['link']), 'ancien code : invitation en attente');
    check(n($db, "SELECT COUNT(*) FROM duo_answers WHERE session_id = $L") === 7, 'ancien code : 7 réponses (A = 5, B = 2)');
    $cols = columns($db);
    file_put_contents($stateFile, json_encode(['A' => $A, 'B' => $B, 'L' => $L, 'P' => $P, 'ptoken' => token((string) $pl['link']), 'cols' => $cols]));
    file_put_contents("$DIR/snap-v15.json", json_encode(duo_tables(snapshot($db, [], $cols))));
    done('Ancien code (v15) : données Between Us');
}

$st = json_decode((string) file_get_contents($stateFile), true);
[$A, $B, $L, $P] = [$st['A'], $st['B'], $st['L'], $st['P']];

if ($STEP === 'upgrade') {
    check(call($API, null, 'config')['code'] === 200, 'code 2.4.0 : premier appel');
    check(n($db, 'PRAGMA user_version') === 18, 'migration : user_version = 18 (v16 + médias + suppression douce)');
    check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'migration : integrity_check');
    check(count($db->query('PRAGMA foreign_key_check')->fetchAll()) === 0, 'migration : foreign_key_check vide');
    check(json_encode(duo_tables(snapshot($db, [], $st['cols']))) === file_get_contents("$DIR/snap-v15.json"), 'migration : comptes, réponses, sessions et bibliothèque identiques (colonnes d\'avant)');
    check(n($db, 'SELECT COUNT(*) FROM duo_sessions WHERE flow != 0 OR cur_ord != 0') === 0, 'migration : toute session existante reste historique (flow 0)');
    check(n($db, 'SELECT COUNT(*) FROM duo_ready') + n($db, 'SELECT COUNT(*) FROM duo_reactions') === 0, 'migration : tables duo_ready et duo_reactions vides');

    // Session historique : un client 2.3.0 et un client 2.4.0 la lisent sous l'ancienne forme et la terminent.
    $old = call($API, $B, 'duo_state', null, ['session' => $L, 'lang' => 'fr']);
    check($old['code'] === 200 && array_column($old['questions'] ?? [], 'ord') === [3, 1, 2] && !isset($old['journey']), 'client 2.3.0 : session historique lisible telle quelle (rang 3 à répondre, 1-2 revus)');
    $new = call($API, $B, 'duo_state', null, ['session' => $L, 'lang' => 'fr'], 2);
    check($new['code'] === 200 && array_column($new['questions'] ?? [], 'ord') === [3, 1, 2] && ($new['session']['flow'] ?? -1) === 0, 'client 2.4.0 : session historique sous l\'ancienne forme (flow 0)');
    $r = answer_next($API, $B, $L, 0, 'shared');
    check($r['code'] === 200 && $r['ord'] === 3, 'client 2.3.0 : B reprend au rang 3');
    for ($i = 4; $i <= 5; $i++) { $r = answer_next($API, $B, $L, 0, 'shared', 2); check($r['code'] === 200 && $r['ord'] === $i, "client 2.4.0 : B répond au rang $i"); }
    $r = call($API, $A, 'duo_state', null, ['session' => $L, 'lang' => 'fr'], 2);
    check(($r['session']['status'] ?? '') === 'completed' && n($db, "SELECT COUNT(*) FROM duo_answers WHERE session_id = $L") === 10, 'session historique terminée : 10 réponses, aucune perdue');

    // Invitation de l'ancien code acceptée par un client 2.3.0 : session historique, aucun blocage.
    $C = account($db, 'Chahra', 'chahra-v16@example.test');
    $r = call($API, $C, 'duo_accept', ['token' => $st['ptoken']]);
    check($r['code'] === 200 && n($db, "SELECT flow FROM duo_sessions WHERE id = $P") === 0, 'invitation d\'avant la migration acceptée (client 2.3.0), session historique');

    // Nouveau parcours synchronisé (client 2.4.0) ; un client 2.3.0 ne peut pas le contourner.
    $r = call($API, $A, 'duo_create', ['mode' => 'what_connects_us', 'play_mode' => 'async', 'pack_id' => pack_id($db, 'what_connects_us-5')], [], 2);
    $S = (int) ($r['session']['id'] ?? 0);
    check(($r['session']['flow'] ?? 0) === 1, 'client 2.4.0 : nouvelle session synchronisée (flow 1)');
    $l = call($API, $A, 'duo_invite_external', ['session' => $S], [], 2);
    $r = call($API, $B, 'duo_accept', ['token' => token((string) $l['link'])]);
    check($r['code'] === 426 && ($r['error'] ?? '') === 'update_required', 'client 2.3.0 : rejoindre un parcours synchronisé → mise à jour demandée');
    check(call($API, $B, 'duo_accept', ['token' => token((string) $l['link'])], [], 2)['code'] === 200, 'client 2.4.0 : l\'invitation n\'a pas été consommée par le refus');
    $cur = call($API, $A, 'duo_state', null, ['session' => $S, 'lang' => 'fr'], 2)['current'] ?? [];
    check(call($API, $A, 'duo_answer', ['session' => $S, 'ord' => 1, 'option_key' => $cur['options'][0]['id'], 'share' => 'shared'], [], 2)['code'] === 200, 'A confirme le rang 1');
    $r = call($API, $B, 'duo_state', null, ['session' => $S, 'lang' => 'fr']);
    check($r['code'] === 426, 'client 2.3.0 : état d\'un parcours synchronisé refusé (426)');
    $r = call($API, $B, 'duo_answer', ['session' => $S, 'ord' => 2, 'option_key' => $cur['options'][0]['id'], 'share' => 'shared']);
    check($r['code'] === 426, 'client 2.3.0 : répondre en avance refusé (426), aucune écriture');
    check(call($API, $B, 'duo_answer', ['session' => $S, 'ord' => 1, 'option_key' => $cur['options'][1]['id'], 'share' => 'shared'], [], 2)['code'] === 200, 'B confirme le rang 1');
    call($API, $A, 'duo_ready', ['session' => $S, 'ord' => 1], [], 2);
    $r = call($API, $B, 'duo_ready', ['session' => $S, 'ord' => 1], [], 2);
    check(($r['journey']['ord'] ?? 0) === 2, 'les deux prêts : rang 2');
    $cur2 = $r['current'] ?? [];
    check(call($API, $A, 'duo_answer', ['session' => $S, 'ord' => 2, 'option_key' => $cur2['options'][0]['id'], 'share' => 'shared'], [], 2)['code'] === 200, 'A confirme le rang 2 (B pas encore)');
    call($API, $A, 'duo_react', ['session' => $S, 'ord' => 1, 'emoji' => '❤️'], [], 2);
    check(n($db, "SELECT COUNT(*) FROM duo_reactions WHERE session_id = $S") === 1 && n($db, "SELECT COUNT(*) FROM duo_ready WHERE session_id = $S") === 2, 'réaction et « prêts » enregistrés');
    $st['S'] = $S; $st['C'] = $C; $st['cur2'] = $cur2;
    file_put_contents($stateFile, json_encode($st));
    done('Code 2.4.0 sur la base v15');
}

if ($STEP === 'rollback') {
    $S = (int) $st['S'];
    check(call($API, null, 'config')['code'] === 200 && call($API, null, 'stats')['code'] === 200, 'ancien code sur la base v16 : config, stats');
    check(n($db, 'PRAGMA user_version') === 18, 'ancien code : la base reste v18 (aucune migration descendante)');
    $r = call($API, $A, 'duo_my');
    check($r['code'] === 200 && count($r['items'] ?? $r['sessions'] ?? []) >= 3, 'ancien code : liste des sessions de A ' . $r['raw']);
    $r = call($API, $B, 'duo_state', null, ['session' => $L, 'lang' => 'fr']);
    check(($r['session']['status'] ?? '') === 'completed' && array_column($r['questions'] ?? [], 'ord') === [1, 2, 3, 4, 5], 'ancien code : session historique terminée lisible (5 rangs)');
    // Parcours synchronisé lu par l'ancien code : il devient une session historique, sans révélation anticipée.
    $r = call($API, $B, 'duo_state', null, ['session' => $S, 'lang' => 'fr']);
    check($r['code'] === 200, 'ancien code : parcours synchronisé lisible ' . $r['raw']);
    $byOrd = []; foreach ($r['questions'] ?? [] as $q) $byOrd[$q['ord']] = $q;
    check(!empty($byOrd[1]['partner']) && !empty($byOrd[1]['revealed']), 'ancien code : rang 1 (deux réponses) révélé');
    check(($byOrd[2]['partner'] ?? null) === [] && empty($byOrd[2]['revealed']), 'ancien code : réponse de A au rang 2 jamais révélée avant celle de B');
    $o = $st['cur2']['options'][1]['id'];
    check(call($API, $B, 'duo_answer', ['session' => $S, 'ord' => 2, 'option_key' => $o, 'share' => 'shared'])['code'] === 200, 'ancien code : B répond au rang 2');
    check(n($db, "SELECT COUNT(*) FROM duo_answers WHERE session_id = $S") === 4, 'ancien code : 4 réponses, aucune perdue');
    $r = call($API, $A, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => pack_id($db, 'do_you_remember-5')]);
    check($r['code'] === 200 && n($db, 'SELECT flow FROM duo_sessions WHERE id = ' . (int) ($r['session']['id'] ?? 0)) === 0, 'ancien code : nouvelle session créée en flow 0 (valeur par défaut)');
    check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'integrity_check');
    check(count($db->query('PRAGMA foreign_key_check')->fetchAll()) === 0, 'foreign_key_check vide');
    done('Ancien code sur la base v16');
}

if ($STEP === 'restore') {
    check(n($db, 'PRAGMA user_version') === 15, 'base restaurée en v15');
    check(json_encode(snapshot($db)) === file_get_contents("$DIR/snap-v15-full.json"), 'contenu identique à l\'avant-migration');
    $r = call($API, $B, 'duo_state', null, ['session' => $L, 'lang' => 'fr']);
    check($r['code'] === 200 && n($db, "SELECT COUNT(*) FROM duo_answers WHERE session_id = $L") === 7, 'ancien code sur la sauvegarde : session historique (7 réponses)');
    done('Restauration v15');
}
fwrite(STDERR, "étape inconnue : $STEP\n");
exit(2);
