<?php
/**
 * API minimale de l'admin dehini.com — pas de dépendance externe.
 *
 * Actions (via ?action=...) :
 *   POST login    {password}                 -> {ok, csrf}
 *   POST logout                              -> {ok}
 *   GET  session                              -> {ok, csrf} ou 401
 *   GET  data                                 -> contenu de data.json (auth requise)
 *   POST save     {data, csrf}                -> écrit data.json (auth requise)
 *   POST upload   multipart: file, csrf       -> {ok, url} (auth requise) — image ou PDF
 *   … et les actions du site 2027 (demandes, diagnostics, articles, réglages) : admin/site.php.
 */
declare(strict_types=1);

// Cookie « dehini_admin » partagé avec les autres plateformes (Marketing, Impact, Maillage, Stats Meta KPIs,
// admin Studioma) : chemin « / » obligatoire, et SameSite=Lax pour qu'il accompagne aussi un retour depuis un
// autre site (connexion Meta du Marketing Dashboard). Lax bloque déjà les envois POST venus d'ailleurs, et
// chaque écriture exige en plus le jeton CSRF.
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443';
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
session_name('dehini_admin');

/**
 * Cookies « dehini_admin » en double (même nom, mais chemin ou domaine différents : reste d'une version
 * précédente). Le navigateur envoie d'abord le plus précis ou le plus ancien, PHP ne lit que le premier :
 * la connexion réussit puis la page suivante répond « Session expirée » (constaté le 12 décembre dans un
 * navigateur déjà utilisé, alors qu'une fenêtre privée fonctionnait). Quand l'en-tête Cookie en contient
 * plusieurs, on ouvre celui qui porte une session connectée. Dans ce cas, et à chaque connexion ou déconnexion
 * (le navigateur peut alors n'envoyer que l'ancien), on efface toutes les variantes qui peuvent accompagner
 * cette adresse, sauf la bonne (hôte exact, chemin « / »), puis on repose la bonne en dernier (certains
 * navigateurs confondent la variante « Domain » avec elle). Fait juste avant l'envoi des en-têtes : après
 * session_regenerate_id(), qui retire les en-têtes Set-Cookie du même nom.
 */
function admin_cookie_values(): array
{
    $ids = [];
    foreach (explode(';', (string) ($_SERVER['HTTP_COOKIE'] ?? '')) as $part) {
        $kv = explode('=', $part, 2);
        if (trim($kv[0]) === 'dehini_admin' && preg_match('/^[A-Za-z0-9,-]{16,256}$/', trim($kv[1] ?? ''))) $ids[] = trim($kv[1]);
    }
    return $ids;
}
function admin_cookie_cleanup(bool $https): void
{
    $paths = ['/'];
    $acc = '';
    $segs = array_values(array_filter(explode('/', str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/admin/api.php'))), 'strlen'));
    foreach ($segs as $i => $seg) {
        $acc .= '/' . $seg;
        $paths[] = $acc;                                   // « /admin », « /admin/api.php »
        if ($i < count($segs) - 1) $paths[] = $acc . '/';  // « /admin/ »
    }
    $domains = [''];                                       // '' = cookie de l'hôte exact (sans attribut Domain)
    $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    if (preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $host) && !filter_var($host, FILTER_VALIDATE_IP)) {
        $labels = explode('.', $host);
        for ($i = 0; $i < count($labels) - 1; $i++) $domains[] = implode('.', array_slice($labels, $i));
    }
    $keep = session_status() === PHP_SESSION_ACTIVE && session_id() !== '';   // faux après une déconnexion
    foreach ($domains as $d) {
        foreach ($paths as $p) {
            if ($keep && $d === '' && $p === '/') continue; // le bon cookie, reposé ci-dessous
            $o = ['expires' => 1, 'path' => $p, 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax'];
            if ($d !== '') $o['domain'] = $d;
            setcookie('dehini_admin', '', $o);
        }
    }
    if ($keep) {
        setcookie('dehini_admin', session_id(), ['expires' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    }
}
$ADMIN_SIDS = admin_cookie_values();
$ADMIN_COOKIE_CLEAN = count($ADMIN_SIDS) > 1;
if ($ADMIN_COOKIE_CLEAN) {
    $pick = $ADMIN_SIDS[0];
    foreach ($ADMIN_SIDS as $sid) {
        session_id($sid);
        session_start(['read_and_close' => true]);
        $in = !empty($_SESSION['admin']) && (time() - (int) ($_SESSION['login_at'] ?? 0)) < 12 * 60 * 60;
        $_SESSION = [];
        if ($in) { $pick = $sid; break; }
    }
    session_id($pick);
}
session_start();
header_register_callback(function () use ($https) {
    if (!empty($GLOBALS['ADMIN_COOKIE_CLEAN'])) admin_cookie_cleanup($https);
});

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

$ROOT        = dirname(__DIR__);            // dossier du site (index.html, data.json, uploads/)
$DATA_FILE   = $ROOT . '/data.json';
$UPLOADS_DIR = $ROOT . '/uploads';
$CONFIG_FILE = __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!is_file($CONFIG_FILE)) {
    http_response_code(500);
    echo json_encode(['error' => "config.php manquant — voir README.md pour l'installation."]);
    exit;
}
require $CONFIG_FILE; // définit ADMIN_PASSWORD_HASH

// Code du site 2027 (base des demandes, articles, réglages) : présent une fois deploy.sh en place.
// Sans lui, l'admin continue d'éditer data.json comme avant.
$SITE_ADMIN = is_file($ROOT . '/site/lib/app.php') && is_file(__DIR__ . '/site.php');
if ($SITE_ADMIN) {
    require_once $ROOT . '/site/lib/app.php';
    require_once __DIR__ . '/site.php';
}

function adm_input(): array
{
    $raw = file_get_contents('php://input');
    $d = json_decode($raw !== false && $raw !== '' ? $raw : '[]', true);
    return is_array($d) ? $d : [];
}
function fail(string $msg, int $code = 400): void
{
    http_response_code($code);
    echo json_encode(['error' => $msg]);
    exit;
}
function ok(array $extra = []): void
{
    echo json_encode(['ok' => true] + $extra);
    exit;
}
function is_logged_in(): bool
{
    return !empty($_SESSION['admin'])
        && !empty($_SESSION['login_at'])
        && (time() - (int) $_SESSION['login_at']) < 12 * 60 * 60; // 12h
}
function require_auth(): void
{
    if (!is_logged_in()) fail('Session expirée, reconnecte-toi.', 401);
}
function require_csrf_token(string $token): void
{
    if (empty($_SESSION['csrf']) || $token === '' || !hash_equals((string) $_SESSION['csrf'], $token)) {
        fail('Jeton de sécurité invalide, recharge la page.', 403);
    }
}

$action = $_GET['action'] ?? '';

switch ($action) {

    case 'login': {
        $body = adm_input();
        $pass = (string) ($body['password'] ?? '');

        // Anti-force-brute : compteur d'essais en session + délai croissant, et limite par adresse IP
        // (10 essais par quart d'heure) quand la base du site est disponible.
        $fails = (int) ($_SESSION['fails'] ?? 0);
        if ($fails >= 5) {
            usleep(1500000);
        }
        if ($SITE_ADMIN) {
            try {
                if (!rate_ok('admin-login:' . ip_hash(), 10, 900)) fail('Trop d\'essais. Réessaie dans un quart d\'heure.', 429);
            } catch (Throwable $e) {
                error_log('[dehini admin] limite de connexion : ' . $e->getMessage());
            }
        }
        if ($pass === '' || !password_verify($pass, ADMIN_PASSWORD_HASH)) {
            $_SESSION['fails'] = $fails + 1;
            usleep(400000);
            fail('Mot de passe incorrect.', 401);
        }
        session_regenerate_id(true);
        $ADMIN_COOKIE_CLEAN = true; // efface un éventuel ancien cookie en double (voir admin_cookie_cleanup)
        if ($SITE_ADMIN) { try { rate_clear('admin-login:' . ip_hash()); } catch (Throwable $e) {} }
        $_SESSION['admin']    = true;
        $_SESSION['login_at'] = time();
        $_SESSION['fails']    = 0;
        $_SESSION['csrf']     = bin2hex(random_bytes(24));
        ok(['csrf' => $_SESSION['csrf'], 'site' => $SITE_ADMIN]);
        break;
    }

    case 'logout': {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Méthode non autorisée.', 405);
        $_SESSION = [];
        session_destroy();
        $ADMIN_COOKIE_CLEAN = true;
        ok();
        break;
    }

    case 'session': {
        if (!is_logged_in()) fail('Non connecté.', 401);
        if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
        ok(['csrf' => $_SESSION['csrf'], 'site' => $SITE_ADMIN]);
        break;
    }

    case 'data': {
        require_auth();
        if (!is_file($DATA_FILE)) fail('data.json introuvable sur le serveur.', 404);
        echo file_get_contents($DATA_FILE);
        exit;
    }

    case 'save': {
        require_auth();
        $body = adm_input();
        require_csrf_token((string) ($body['csrf'] ?? ''));

        $data = $body['data'] ?? null;
        if (!is_array($data)) fail('Contenu invalide.');
        foreach (['hero', 'experiences', 'projects', 'skills', 'contact'] as $k) {
            if (!array_key_exists($k, $data)) fail("Champ manquant dans les données : $k");
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) fail('Échec de conversion en JSON.');

        $tmp = $DATA_FILE . '.tmp';
        if (file_put_contents($tmp, $json, LOCK_EX) === false) fail('Écriture impossible (droits du dossier ?).', 500);
        if (!rename($tmp, $DATA_FILE)) fail('Écriture impossible (rename).', 500);
        @chmod($DATA_FILE, 0644);

        ok();
        break;
    }

    case 'upload': {
        require_auth();
        // Au-delà de post_max_size, PHP vide $_POST et $_FILES : sans ce test, l'erreur
        // affichée serait « jeton invalide » au lieu de « fichier trop lourd ».
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            fail('Fichier trop lourd pour le serveur (limite PHP post_max_size : ' . ini_get('post_max_size') . ').');
        }
        require_csrf_token((string) ($_POST['csrf'] ?? ''));

        $err = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            fail('Fichier trop lourd pour le serveur (limite PHP upload_max_filesize : ' . ini_get('upload_max_filesize') . ').');
        }
        if ($err !== UPLOAD_ERR_OK) fail("Envoi du fichier échoué.");
        $f = $_FILES['file'];

        // PDF : reconnu à sa signature « %PDF- » en tête de fichier, pas à son nom.
        if (@file_get_contents($f['tmp_name'], false, null, 0, 5) === '%PDF-') {
            if ($f['size'] > 30 * 1024 * 1024) fail('PDF trop lourd (max 30 Mo).');
            $ext = 'pdf';
        } else {
            if ($f['size'] > 6 * 1024 * 1024) fail('Image trop lourde (max 6 Mo).');
            $info = @getimagesize($f['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
            if (!$info || !isset($allowed[$info['mime']])) {
                fail("Format non accepté (jpg, png, webp, gif ou pdf uniquement).");
            }
            $ext = $allowed[$info['mime']];
        }

        if (!is_dir($UPLOADS_DIR) && !mkdir($UPLOADS_DIR, 0755, true) && !is_dir($UPLOADS_DIR)) {
            fail("Impossible de créer le dossier uploads/.", 500);
        }
        $name = bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = $UPLOADS_DIR . '/' . $name;
        if (!move_uploaded_file($f['tmp_name'], $dest)) fail("Impossible d'enregistrer le fichier.", 500);
        @chmod($dest, 0644);

        ok(['url' => 'uploads/' . $name]);
        break;
    }

    default:
        if ($SITE_ADMIN && site_admin_action((string) $action)) exit;
        fail('Action inconnue.', 404);
}
