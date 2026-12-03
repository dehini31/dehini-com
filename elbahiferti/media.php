<?php
/**
 * Images du blog, stockées hors de public_html (dossier des données /media) : media.php?f=<nom>.
 * Seuls les noms générés par l'envoi (32 caractères hexadécimaux + extension) sont servis.
 */
declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/blog.php';

$f = (string) ($_GET['f'] ?? '');
$path = EF_MEDIA_DIR . '/' . $f;
if (!media_name_ok($f) || !is_file($path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Image introuvable.';
    exit;
}
$types = ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'png' => 'image/png'];
$etag = '"' . substr(md5($f . filemtime($path)), 0, 16) . '"';
header('Content-Type: ' . $types[pathinfo($f, PATHINFO_EXTENSION)]);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=31536000, immutable');
header('ETag: ' . $etag);
if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Length: ' . filesize($path));
readfile($path);
