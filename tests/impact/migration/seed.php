<?php
// Données d'exemple écrites par l'ANCIEN code (v7) : comptes, réponses, récits, réactions, signalement, suppression.
require __DIR__ . '/lib.php';
[$_, $API, $DBP] = $argv;
$db = pdo($DBP);
$a = account($db, 'Amina B.', 'amina@example.test');
$b = account($db, 'Karim D.', 'karim@example.test');
$c = account($db, 'Sara L.', 'sara@example.test');
$qs = req($API, null, 'questions', null, ['lang' => 'fr']);
check(($qs['code'] ?? 0) === 200, 'questions (v7)');
$ids = array_slice(array_map(fn($q) => (int) $q['id'], $qs['items'] ?? []), 0, 30);
check(count($ids) === 30, '30 questions');
$t = (int) (microtime(true) * 1000) - 5000;
foreach ([$a, $b, $c] as $k => $who) {
    $set = [];
    foreach ($ids as $i => $qid) $set[(string) $qid] = [($i + $k) % 3, $t + $i];
    $r = req($API, $who, 'answers', ['set' => $set]);
    check(!empty($r['ok']), 'answers ' . $who['name'] . ' ' . $r['raw']);
}
$r = req($API, $a, 'story_save', ['qid' => $ids[0], 'exp' => 'Une expérience racontée avant la migration.', 'imp' => 'Elle a beaucoup compté.', 'author' => 'Amina', 'public' => true, 'lang' => 'fr']);
check(!empty($r['ok']), 'récit public ' . $r['raw']);
$r = req($API, $b, 'story_save', ['qid' => $ids[1], 'exp' => 'Un récit privé écrit en version 7.', 'imp' => 'Gardé pour moi seul.', 'anon' => true, 'lang' => 'fr']);
check(!empty($r['ok']), 'récit privé ' . $r['raw']);
$r = req($API, $c, 'story_save', ['qid' => $ids[2], 'exp' => 'Le récit de Sara, qui supprimera son compte.', 'imp' => 'Il doit disparaître avec elle.', 'author' => 'Sara', 'public' => true, 'lang' => 'fr']);
check(!empty($r['ok']), 'récit de Sara ' . $r['raw']);
$sid = (int) $db->query("SELECT id FROM stories WHERE uid = {$a['id']}")->fetchColumn();
$r = req($API, $b, 'react', ['id' => $sid, 'v' => 1]);
check(($r['code'] ?? 0) === 200, 'réaction ' . $r['raw']);
$r = req($API, $b, 'report', ['id' => $sid, 'why' => 'test']);
check(($r['code'] ?? 0) < 500, 'signalement ' . $r['raw']);
$r = req($API, $c, 'delete_account', ['confirm' => true]);
check(!empty($r['ok']), 'suppression du compte de Sara (v7) ' . $r['raw']);
check((int) $db->query("SELECT COUNT(*) FROM users WHERE id = {$c['id']}")->fetchColumn() === 0, 'Sara supprimée');
check((int) $db->query("SELECT COUNT(*) FROM stories WHERE uid = {$c['id']}")->fetchColumn() === 0, 'récit de Sara supprimé (cascade)');
file_put_contents(dirname($DBP) . '/accounts.json', json_encode(['a' => $a, 'b' => $b]));
check((int) $db->query('PRAGMA user_version')->fetchColumn() === 7, 'base en v7');
done('Données v7');
