<?php
/**
 * Routeur du serveur PHP intégré : reproduit elbahiferti/.htaccess (dossiers internes interdits,
 * fichiers internes interdits, index.php pour toute adresse qui n'est pas un fichier réel) avec le
 * site à la racine du domaine, comme sur el-bahi.com.
 *   php -S 127.0.0.1:8099 -t <public_html> tests/elbahiferti/router.php
 */
$uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
$deny = preg_match('~^/(lib|templates)(/|$)~', $uri)
    || preg_match('~/(config\.php|config\.example\.php|\.user\.ini|\.htaccess|[^/]*\.sqlite[^/]*|[^/]*\.md)$~', $uri);
if ($deny) { http_response_code(403); echo 'Forbidden'; return true; }
$run = function (string $script, string $name) use ($root) {
    $_SERVER['SCRIPT_NAME'] = $name;
    $_SERVER['PHP_SELF'] = $name;
    $_SERVER['SCRIPT_FILENAME'] = $root . $name;
    chdir(dirname($root . $name));
    require $root . $name;
    return true;
};
$file = $root . $uri;
if ($uri !== '/' && is_dir($file)) {
    if (substr($uri, -1) !== '/') { header('Location: ' . $uri . '/', true, 301); return true; }
    if (is_file($file . 'index.php')) return $run($file . 'index.php', $uri . 'index.php');
}
if ($uri !== '/' && is_file($file) && $uri !== '/index.html') return false; // fichier réel (PHP exécuté par le serveur)
return $run($root . '/index.php', '/index.php');
