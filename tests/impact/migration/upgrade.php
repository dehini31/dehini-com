<?php
// Le NOUVEAU code (v8) ouvre la base v7 : migration, intégrité, données conservées, nouvelles fonctions.
require __DIR__ . '/lib.php';
[$_, $API, $DBP, $SNAP] = $argv;
$before = json_decode(file_get_contents($SNAP), true);
$r = req($API, null, 'config');
check(($r['code'] ?? 0) === 200, 'premier appel v8 ' . $r['raw']);
$db = pdo($DBP);
check((int) $db->query('PRAGMA user_version')->fetchColumn() === 18, 'user_version = 18');
check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'integrity_check');
check(count($db->query('PRAGMA foreign_key_check')->fetchAll()) === 0, 'foreign_key_check vide');
// migrate_v13 (additif, ALTER TABLE ADD COLUMN ... DEFAULT 'published') : la colonne existe et toute
// version déjà en base (seed inclus) a été rétro-remplie à 'published', jamais NULL ni vide.
$libCols = array_column($db->query('PRAGMA table_info(lib_versions)')->fetchAll(), 'name');
check(in_array('status', $libCols, true), 'migrate_v13 : lib_versions a gagné la colonne status');
check((int) $db->query("SELECT COUNT(*) FROM lib_versions WHERE status IS NULL OR status != 'published'")->fetchColumn() === 0,
    'migrate_v13 : toutes les versions existantes sont rétro-remplies à published (aucune NULL, aucun autre statut)');
// migrate_v14 (additif) : table d'anti-rejeu des jetons Google, vide après la mise à niveau.
check((int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'google_seen'")->fetchColumn() === 1, 'migrate_v14 : table google_seen créée');
// migrate_v15 (additif, 2.3.0) : thèmes des cercles, type de défi (live par défaut), réserve sans répétition, résultats Quick.
check(in_array('themes', array_column($db->query('PRAGMA table_info(circles)')->fetchAll(), 'name'), true), 'migrate_v15 : circles.themes');
check(in_array('kind', array_column($db->query('PRAGMA table_info(games)')->fetchAll(), 'name'), true), 'migrate_v15 : games.kind');
check((int) $db->query("SELECT COUNT(*) FROM games WHERE kind != 'live'")->fetchColumn() === 0, 'migrate_v15 : toute partie existante reste live');
check((int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name IN ('dykm_used', 'quick_results')")->fetchColumn() === 2, 'migrate_v15 : tables dykm_used et quick_results');
check(in_array('no_repeat', array_column($db->query('PRAGMA table_info(duo_sessions)')->fetchAll(), 'name'), true), 'migrate_v15 : duo_sessions.no_repeat');
check((int) $db->query('SELECT COUNT(*) FROM duo_sessions WHERE no_repeat != 0')->fetchColumn() === 0, 'migrate_v15 : sessions Between Us existantes jamais modifiées (no_repeat = 0)');
// migrate_v16 (additif, 2.4.0) : parcours synchronisé ; toute session existante reste historique (flow 0).
$cols = array_column($db->query('PRAGMA table_info(duo_sessions)')->fetchAll(), 'name');
check(in_array('flow', $cols, true) && in_array('cur_ord', $cols, true), 'migrate_v16 : duo_sessions.flow et cur_ord');
check((int) $db->query('SELECT COUNT(*) FROM duo_sessions WHERE flow != 0 OR cur_ord != 0')->fetchColumn() === 0, 'migrate_v16 : sessions existantes historiques (flow 0), jamais converties');
check((int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name IN ('duo_ready', 'duo_reactions')")->fetchColumn() === 2, 'migrate_v16 : tables duo_ready et duo_reactions');
$pc = array_column($db->query('PRAGMA table_info(duo_participants)')->fetchAll(), 'name');
check(in_array('typing_ord', $pc, true) && in_array('typing_until', $pc, true), 'migrate_v16 : duo_participants.typing_ord et typing_until');
// « users » a gagné la colonne guest (migrate_v10, additive) depuis la fixture v7 : projetée hors du
// hachage, comme chaque colonne déjà ajoutée par une migration précédente (google_sub, opt_msg…).
$after = snapshot($db, ['rate', 'sessions', 'meta'], ['users' => [
    'id', 'email', 'name', 'pass', 'lang', 'created', 'verified', 'vtoken', 'utoken',
    'opt_daily', 'opt_digest', 'last_daily', 'last_digest', 'digest_check', 'rhash', 'rexp',
    'google_sub', 'opt_msg', 'last_alert', 'opt_tips', 'opt_pro',
]]);
foreach ($before as $t => $v) {
    if (in_array($t, ['rate', 'sessions', 'meta'], true)) continue;
    check(isset($after[$t]), "table $t toujours là");
    check(($after[$t] ?? null) === $v, "table $t inchangée ($v[0] lignes)");
}
$new = array_diff(array_keys($after), array_keys($before));
sort($new);
echo '  Nouvelles tables : ' . implode(', ', $new) . "\n";
foreach (['profiles', 'follows', 'blocks', 'user_goals', 'social_reports', 'circles', 'circle_members', 'circle_msgs', 'games', 'game_questions', 'game_players', 'game_answers', 'game_chat', 'lib_templates', 'lib_versions', 'lib_options', 'lib_packs', 'lib_pack_items', 'duo_sessions', 'duo_participants', 'duo_invites', 'duo_questions', 'duo_answers', 'ourimpact_spaces', 'ourimpact_memories', 'ourimpact_goals', 'ourimpact_messages', 'ourimpact_prompts', 'ourimpact_prompt_answers', 'notifications', 'notify_mute', 'notify_prefs', 'google_seen', 'profile_photos', 'voice_notes'] as $t)
    check(in_array($t, $new, true), "nouvelle table $t");
// Les comptes v7 utilisent les nouvelles fonctions.
$acc = json_decode(file_get_contents(dirname($DBP) . '/accounts.json'), true);
[$a, $b] = [$acc['a'], $acc['b']];
$me = req($API, $a, 'me');
check(($me['user']['email'] ?? '') === 'amina@example.test', 'session v7 toujours valide');
$r = req($API, $a, 'social_profile', ['social_ok' => true, 'avatar' => 'a3', 'birth_date' => '1990-05-14']);
check(!empty($r['ok']), 'consentement social (compte v7) ' . $r['raw']);
$r = req($API, $b, 'social_profile', ['social_ok' => true, 'avatar' => 'a2', 'birth_date' => '1992-02-03']);
check(!empty($r['ok']), 'consentement social (2e compte v7) ' . $r['raw']);
$r = req($API, $a, 'circle_create', ['name' => 'Cercle après migration']);
check(!empty($r['ok']), 'cercle créé ' . $r['raw']);
$r = req($API, $b, 'answers', ['set' => []]);
check(!empty($r['ok']), 'réponses (nouveau code, compte v7)');
$r = req($API, null, 'stories', null, ['lang' => 'fr']);
check(($r['code'] ?? 0) === 200, 'récits publics ' . $r['raw']);
check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'integrity_check après usage');
check(count($db->query('PRAGMA foreign_key_check')->fetchAll()) === 0, 'foreign_key_check après usage');
// Migration idempotente : un second passage ne change rien.
$r = req($API, null, 'config');
check((int) $db->query('PRAGMA user_version')->fetchColumn() === 18, 'second passage : toujours v18');
done('Migration v7 → v8');
