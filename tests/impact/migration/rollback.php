<?php
// Retour arrière : l'ANCIEN code (v7) sur la base déjà en v8.
require __DIR__ . '/lib.php';
[$_, $API, $DBP] = $argv;
$db = pdo($DBP);
$acc = json_decode(file_get_contents(dirname($DBP) . '/accounts.json'), true);
[$a, $b] = [$acc['a'], $acc['b']];
foreach (['config', 'stats'] as $act) { $r = req($API, null, $act); check(($r['code'] ?? 0) === 200, "$act (ancien code) " . $r['raw']); }
$r = req($API, null, 'questions', null, ['lang' => 'ar']);
check(count($r['items'] ?? []) > 0, 'questions (ancien code)');
$r = req($API, $a, 'me');
check(($r['user']['email'] ?? '') === 'amina@example.test', 'session (ancien code)');
$r = req($API, $a, 'answers', ['set' => []]);
check(!empty($r['ok']), 'réponses (ancien code)');
$r = req($API, $a, 'story_save', ['qid' => 1, 'exp' => 'Récit écrit après retour arrière.', 'imp' => 'Le site continue.', 'author' => 'Amina', 'public' => true, 'lang' => 'fr']);
check(!empty($r['ok']), 'récit (ancien code) ' . $r['raw']);
$r = req($API, $b, 'delete_account', ['confirm' => true]);
check(!empty($r['ok']), 'suppression d\'un compte avec données sociales (ancien code) ' . $r['raw']);
check((int) $db->query("SELECT COUNT(*) FROM profiles WHERE uid = {$b['id']}")->fetchColumn() === 0, 'profil social supprimé par cascade');
check((int) $db->query('PRAGMA user_version')->fetchColumn() === 14, 'user_version reste 14');
check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'integrity_check');
check(count($db->query('PRAGMA foreign_key_check')->fetchAll()) === 0, 'foreign_key_check vide');
done('Ancien code sur base v8');
