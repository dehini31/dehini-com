<?php
/**
 * Répétition de la migration du défi Impact sur une COPIE de la base (jamais la base en service) :
 * charge le code donné, ouvre la copie (ce qui applique les migrations manquantes, comme au premier appel
 * du site), puis compare chaque table d'avant avec celle d'après et vérifie l'intégrité.
 *
 *   php verifier-migration.php <dossier impact du nouveau code> <copie de la base>
 *
 * Exemple sur l'hébergement, après sauvegarde.php et avant toute fusion dans main :
 *   cp ~/backups/impact/impact-…-v7.sqlite ~/impact-essai/impact.sqlite
 *   php verifier-migration.php ~/impact-essai/impact ~/impact-essai/impact.sqlite
 * Le dossier ~/impact-essai/ est hors de public_html : rien n'est servi ni envoyé.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
[$_, $code, $copy] = $argv + [null, null, null];
if (!$code || !$copy || !is_file("$code/lib/bootstrap.php") || !is_file($copy)) {
    fwrite(STDERR, "usage : php verifier-migration.php <dossier impact> <copie de la base>\n");
    exit(2);
}
$copy = realpath($copy);
if (is_file("$code/config.php")) {
    fwrite(STDERR, "Le dossier de code contient un config.php : utiliser une copie sans config.php.\n");
    exit(2);
}

function tables(PDO $p): array
{
    $out = [];
    foreach ($p->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $rows = $p->query("SELECT * FROM \"$t\"")->fetchAll(PDO::FETCH_NUM);
        $lines = array_map('json_encode', $rows);
        sort($lines);
        $out[$t] = [count($rows), md5(implode("\n", $lines))];
    }
    return $out;
}

$raw = new PDO('sqlite:' . $copy, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$v0 = (int) $raw->query('PRAGMA user_version')->fetchColumn();
$before = tables($raw);
$raw = null;

define('IMPACT_DB_PATH', $copy);
require "$code/lib/bootstrap.php";
$pdo = db(); // applique les migrations manquantes
$v1 = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
$integrity = (string) $pdo->query('PRAGMA integrity_check')->fetchColumn();
$fk = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
$after = tables($pdo);

$bad = 0;
echo "Version du schéma : $v0 → $v1\nintegrity_check : $integrity\nforeign_key_check : " . (count($fk) ? count($fk) . ' anomalie(s)' : 'aucune anomalie') . "\n";
foreach ($before as $t => [$n, $h]) {
    $same = ($after[$t] ?? null) === [$n, $h];
    if (!$same) $bad++;
    printf("  %-22s %6d ligne(s)  %s\n", $t, $n, $same ? 'inchangée' : 'MODIFIÉE');
}
foreach (array_diff_key($after, $before) as $t => [$n]) printf("  %-22s %6d ligne(s)  nouvelle table\n", $t, $n);
$ok = $integrity === 'ok' && !$fk && $bad === 0 && $v1 >= $v0;
echo $ok ? "RÉSULTAT : migration sans perte.\n" : "RÉSULTAT : ÉCHEC — ne pas déployer.\n";
exit($ok ? 0 : 1);
