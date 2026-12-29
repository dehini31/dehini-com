<?php
// La sauvegarde v7 restaurée redonne exactement la base d'avant la migration, utilisable par l'ancien code.
require __DIR__ . '/lib.php';
[$_, $API, $DBP, $SNAP] = $argv;
$d = pdo($DBP);
check((int) $d->query('PRAGMA user_version')->fetchColumn() === 7, 'base restaurée en v7');
check(json_encode(snapshot($d)) === file_get_contents($SNAP), "contenu identique à l'avant-migration");
$r = req($API, null, 'stats');
check(($r['code'] ?? 0) === 200, 'ancien code sur la sauvegarde');
done('Restauration');
