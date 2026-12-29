<?php
/**
 * Routeur du serveur PHP intégré : reproduit le bloc « dehini.com » du .htaccess racine et site/.htaccess
 * (dossiers internes interdits, anciennes adresses, index.php pour toute adresse du site qui n'est pas
 * un fichier réel ; les dossiers des autres plateformes ne sont jamais réécrits).
 *   php -S 127.0.0.1:8095 -t <public_html> tests/site/router.php
 */
$uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
$file = $root . $uri;

$forbidden = preg_match('~^/site/(?!assets/)~', $uri)                     // site/.htaccess : tout sauf assets/
    || preg_match('~^/(docs|tests|tools|\.git|\.claude)(/|$)~', $uri)
    || preg_match('~^/(deploy\.sh|README\.md|AGENTS\.md|CLAUDE\.md|HANDOFF\.md)$~', $uri)
    || preg_match('~/(\.htaccess[^/]*|\.user\.ini|config\.php|[^/]*\.sqlite[^/]*)$~', $uri);
if ($forbidden) { http_response_code(403); echo 'Forbidden'; return true; }

$front = function () use ($root) {
    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
    chdir($root);
    require $root . '/index.php';
    return true;
};

if ($uri === '/' || preg_match('~^/(index\.html?|sitemap\.xml)$~', $uri)) return $front();
if ($uri === '/favicon.ico' && !is_file($file)) { header('Content-Type: image/x-icon'); readfile($root . '/site/assets/img/favicon.ico'); return true; }

// site/assets/.htaccess : fichiers texte compressés (mod_deflate) et mis en cache longtemps.
if (preg_match('~^/site/assets/.+\.(css|js|svg)$~', $uri) && is_file($file)) {
    $types = ['css' => 'text/css', 'js' => 'application/javascript', 'svg' => 'image/svg+xml'];
    header('Content-Type: ' . $types[pathinfo($file, PATHINFO_EXTENSION)] . '; charset=utf-8');
    header('Cache-Control: public, max-age=31536000, immutable');
    header('X-Content-Type-Options: nosniff');
    header('Vary: Accept-Encoding');
    $body = (string) file_get_contents($file);
    if (strpos((string) ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip') !== false) { header('Content-Encoding: gzip'); $body = gzencode($body, 6); }
    header('Content-Length: ' . strlen($body));
    echo $body;
    return true;
}

$other = preg_match('~^/(impact|impact-app|metakpis|swanbida|marketing|maillage|studioma|elbahiferti|admin|uploads|img|site|\.well-known|cgi-bin)(/|$)~i', $uri);
if ($other) {
    if (is_dir($file)) {
        if (substr($uri, -1) !== '/') { header('Location: ' . $uri . '/', true, 301); return true; }
        foreach (['index.php', 'index.html'] as $ix) if (is_file($file . $ix)) {
            if ($ix === 'index.html') { header('Content-Type: text/html; charset=utf-8'); readfile($file . $ix); return true; }
            $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $uri . $ix;
            $_SERVER['SCRIPT_FILENAME'] = $file . $ix;
            chdir($file);
            require $file . $ix;
            return true;
        }
    }
    if (is_file($file)) return false;                                     // fichier réel (PHP exécuté par le serveur)
    http_response_code(404); echo 'Not Found'; return true;
}
if (is_file($file)) return false;
return $front();
