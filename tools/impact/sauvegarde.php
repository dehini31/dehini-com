<?php
/**
 * Sauvegarde cohérente de la base du défi Impact, à lancer en ligne de commande AVANT toute mise en production
 * (terminal cPanel). Utilise l'API de sauvegarde en ligne de SQLite : la copie est exacte même si le site écrit
 * dans la base au même moment (une simple copie de fichier ne le garantit pas). Vérifie ensuite la copie.
 *
 *   php sauvegarde.php [base] [dossier]
 *     base    : par défaut ~/impact-data/impact.sqlite
 *     dossier : par défaut ~/backups/impact/
 *
 * Écrit impact-AAAAMMJJ-HHMMSS-v<version>.sqlite et affiche sa version de schéma, le résultat de
 * PRAGMA integrity_check et le nombre de comptes. Code de sortie 1 en cas de problème. Ne modifie jamais la base.
 * Ce fichier n'est pas copié dans public_html (le dossier tools/ n'est pas déployé).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$home = getenv('HOME') ?: dirname(__DIR__, 3);
$src = $argv[1] ?? $home . '/impact-data/impact.sqlite';
$dir = rtrim($argv[2] ?? $home . '/backups/impact', '/');
if (!is_file($src)) {
    fwrite(STDERR, "Base introuvable : $src\n");
    exit(1);
}
if (!class_exists('SQLite3')) {
    fwrite(STDERR, "Extension sqlite3 absente : copier la base pendant une période calme (cp) et vérifier la copie.\n");
    exit(1);
}
if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
    fwrite(STDERR, "Impossible de créer $dir\n");
    exit(1);
}
$from = new SQLite3($src, SQLITE3_OPEN_READONLY);
$from->busyTimeout(15000);
$v = (int) $from->querySingle('PRAGMA user_version');
$dst = sprintf('%s/impact-%s-v%d.sqlite', $dir, date('Ymd-His'), $v);
$to = new SQLite3($dst);
$ok = $from->backup($to);
$to->close();
$from->close();
if (!$ok) {
    @unlink($dst);
    fwrite(STDERR, "Échec de la sauvegarde.\n");
    exit(1);
}
chmod($dst, 0600);
$chk = new SQLite3($dst, SQLITE3_OPEN_READONLY);
$integrity = (string) $chk->querySingle('PRAGMA integrity_check');
$users = (int) $chk->querySingle('SELECT COUNT(*) FROM users');
$size = filesize($dst);
echo "Sauvegarde : $dst\n  version du schéma : $v\n  integrity_check : $integrity\n  comptes : $users\n  taille : $size octets\n";
echo '  SHA-256 : ' . hash_file('sha256', $dst) . "\n";
exit($integrity === 'ok' ? 0 : 1);
