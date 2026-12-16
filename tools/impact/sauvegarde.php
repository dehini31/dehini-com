<?php
/**
 * Sauvegarde cohérente de la base du défi Impact, à lancer en ligne de commande AVANT toute mise en production
 * (terminal cPanel). Utilise l'API de sauvegarde en ligne de SQLite : la copie est exacte même si le site écrit
 * dans la base au même moment (une simple copie de fichier ne le garantit pas). Vérifie ensuite la copie.
 *
 *   php sauvegarde.php [base] [dossier] [--retention-days=N]
 *     base    : par défaut ~/impact-data/impact.sqlite
 *     dossier : par défaut ~/backups/impact/
 *
 * Écrit impact-AAAAMMJJ-HHMMSS-v<version>-<random>.sqlite et affiche sa version de schéma, le résultat de
 * PRAGMA integrity_check et le nombre de comptes. Code de sortie 1 en cas de problème. Ne modifie jamais la base.
 * Ce fichier n'est pas copié dans public_html (le dossier tools/ n'est pas déployé).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
// Private from the instant of creation, not merely after a successful copy.
umask(0077);
$home = getenv('HOME') ?: (getenv('USERPROFILE') ?: dirname(__DIR__, 3));
$src = $argv[1] ?? $home . '/impact-data/impact.sqlite';
$dir = rtrim($argv[2] ?? $home . '/backups/impact', '/\\');
$retention = null;
if (isset($argv[3])) {
    if (!preg_match('/^--retention-days=([1-9][0-9]{0,3})$/', $argv[3], $m) || (int)$m[1] > 3650 || isset($argv[4])) {
        fwrite(STDERR, "Usage: --retention-days=N (1..3650)\n");
        exit(2);
    }
    $retention = (int)$m[1];
}
if (!is_file($src) || !class_exists('SQLite3')) {
    fwrite(STDERR, "Missing source database or SQLite3 extension.\n");
    exit(1);
}
if (is_link($dir) || (!is_dir($dir) && !mkdir($dir,0700,true))) {
    fwrite(STDERR, "Unsafe or inaccessible backup directory.\n");
    exit(1);
}
$dir = realpath($dir);
if ($dir === false || preg_match('~(?:^|[/\\\\])(?:public_html|www|htdocs)(?:[/\\\\]|$)~i',$dir)) {
    fwrite(STDERR, "Backups must stay outside web document roots.\n");
    exit(1);
}
if (DIRECTORY_SEPARATOR === '/' && ((fileperms($dir) & 0077) !== 0)) {
    fwrite(STDERR, "Backup directory must be private (0700).\n");
    exit(1);
}
$from = new SQLite3($src, SQLITE3_OPEN_READONLY);
$from->busyTimeout(15000);
$v = (int) $from->querySingle('PRAGMA user_version');
$dst = sprintf('%s/impact-%s-v%d-%s.sqlite', $dir, date('Ymd-His'), $v, bin2hex(random_bytes(6)));
$handle = @fopen($dst,'x+b'); // Never overwrite another backup or follow a pre-existing link.
if (!$handle) { fwrite(STDERR,"Cannot create backup exclusively.\n"); exit(1); }
fclose($handle);
if (!chmod($dst,0600) && DIRECTORY_SEPARATOR === '/') { @unlink($dst); exit(1); }
$to = new SQLite3($dst);
$ok = $from->backup($to);
$to->close();
$from->close();
if (!$ok) {
    @unlink($dst);
    fwrite(STDERR, "Échec de la sauvegarde.\n");
    exit(1);
}
$chk = new SQLite3($dst, SQLITE3_OPEN_READONLY);
$integrity = (string)$chk->querySingle('PRAGMA integrity_check');
$foreignKeys = $chk->query('PRAGMA foreign_key_check');
$foreignOk = $foreignKeys !== false && $foreignKeys->fetchArray(SQLITE3_NUM) === false;
if ($foreignKeys !== false) $foreignKeys->finalize();
$users = (int)$chk->querySingle('SELECT COUNT(*) FROM users');
$chk->close();
$size = filesize($dst);
if ($integrity !== 'ok' || !$foreignOk || !$size) {
    @unlink($dst);
    fwrite(STDERR,"Backup integrity/foreign-key verification failed.\n");
    exit(1);
}
echo "Sauvegarde : $dst\n  version du schéma : $v\n  integrity_check : $integrity\n  comptes : $users\n  taille : $size octets\n";
echo '  SHA-256 : ' . hash_file('sha256', $dst) . "\n";
// Prune only after successful verification, and only with explicit retention requested.
if ($retention !== null) {
    $cutoff = time()-$retention*86400;
    $removed=0;
    foreach (new DirectoryIterator($dir) as $candidate) {
        $name=$candidate->getFilename();
        if ($candidate->isDot() || $candidate->isLink() || !$candidate->isFile() ||
            !preg_match('/^impact-[0-9]{8}-[0-9]{6}-v[0-9]+(?:-[a-f0-9]{12})?\\.sqlite$/D',$name) ||
            $candidate->getPathname()===$dst || $candidate->getMTime()>=$cutoff) continue;
        if (!@unlink($candidate->getPathname())) {
            fwrite(STDERR,"Could not remove one expired backup.\n");
            exit(1);
        }
        $removed++;
    }
    echo "Expired backups removed: $removed\n";
}
exit(0);
