<?php
/**
 * Socle du site ELBAHI FERTI — DIAG PMA (https://el-bahi.com/) : configuration, base SQLite,
 * réglages, adresses, sécurité et petites fonctions utilitaires. Aucune dépendance externe.
 *
 * Tout ce qui est « vivant » (rendez-vous, comptes, articles, images envoyées) est dans le dossier
 * des données, hors de public_html : ~/elbahiferti-data/. Le code peut être recopié sans risque.
 */
declare(strict_types=1);

// Configuration locale facultative — jamais dans Git (voir config.example.php).
$efCfg = dirname(__DIR__) . '/config.php';
if (is_file($efCfg)) require $efCfg;

/**
 * Dossier des données par défaut, toujours hors de public_html — que le site soit la racine de
 * son domaine (el-bahi.com : public_html/lib/…) ou un sous-dossier (dehini.com/elbahiferti/).
 */
function ef_default_data_dir(string $appRoot): string
{
    if (basename($appRoot) === 'public_html') return dirname($appRoot) . '/elbahiferti-data';
    if (basename(dirname($appRoot)) === 'public_html') return dirname($appRoot, 2) . '/elbahiferti-data';
    return dirname($appRoot) . '/elbahiferti-data'; // disposition non standard (tests locaux…)
}

$efDefaults = [
    'EF_SITE_URL'     => '',             // ex. https://el-bahi.com/ — déduit de la requête si vide
    'EF_PRIMARY_HOST' => 'el-bahi.com',  // domaine officiel ; ailleurs (dehini.com) le site n'est qu'une copie vitrine
    'EF_DATA_DIR'     => ef_default_data_dir(dirname(__DIR__)),
    'EF_TIMEZONE'     => 'Africa/Algiers',
    'EF_MAIL_FROM'    => '',             // expéditeur des emails (par défaut : no-reply@<domaine>)
    'EF_MAIL_LOG'     => '',             // tests : fichier où écrire les emails au lieu de les envoyer
    'EF_FORCE_HTTPS'  => true,           // en-tête HSTS quand la page est servie en HTTPS
];
foreach ($efDefaults as $k => $v) {
    if (!defined($k)) define($k, $v);
}
define('EF_ROOT', dirname(__DIR__));
define('EF_DB_PATH', EF_DATA_DIR . '/elbahiferti.sqlite');
define('EF_MEDIA_DIR', EF_DATA_DIR . '/media');
const EF_VERSION = '2.0.0';
const EF_LANGS = ['fr', 'ar'];
date_default_timezone_set(EF_TIMEZONE);
mb_internal_encoding('UTF-8');

/** Coordonnées par défaut du laboratoire (modifiables dans l'admin → Réglages). */
const LAB_DEFAULTS = [
    'whatsapp'     => '0655284868',
    'phone1'       => '0655284868',
    'phone2'       => '0770517854',
    'email'        => 'workspacecontact0920@gmail.com',
    'notify_email' => '',
    'hours_fr'     => '',
    'hours_ar'     => '',
];

/* =================================================================== adresses */

/** Chemin d'URL du site, sans barre finale (« » sur el-bahi.com, « /elbahiferti » sur dehini.com). */
function base_path(): string
{
    static $b = null;
    if ($b !== null) return $b;
    if (EF_SITE_URL !== '') return $b = rtrim((string) (parse_url(EF_SITE_URL, PHP_URL_PATH) ?: ''), '/');
    if (PHP_SAPI === 'cli') return $b = '';
    $name = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $file = (string) ($_SERVER['SCRIPT_FILENAME'] ?? '');
    $real = $file !== '' ? str_replace('\\', '/', (string) (realpath($file) ?: $file)) : '';
    $root = str_replace('\\', '/', (string) (realpath(EF_ROOT) ?: EF_ROOT));
    if ($real !== '' && strpos($real, $root . '/') === 0) {
        $rel = substr($real, strlen($root)); // ex. « /admin/api.php »
        if ($rel !== '' && substr($name, -strlen($rel)) === $rel) return $b = rtrim(substr($name, 0, -strlen($rel)), '/');
    }
    return $b = rtrim(str_replace('\\', '/', dirname($name)), '/');
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
    if (($_SERVER['SERVER_PORT'] ?? '') === '443') return true;
    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function request_host(): string
{
    $h = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    return preg_replace('/[^a-z0-9.\-:\[\]]/', '', $h) ?? '';
}

function is_local_host(): bool
{
    return (bool) preg_match('/^(localhost|127\.|\[::1\]|0\.0\.0\.0)/', request_host());
}

/**
 * Copie vitrine : le même code tourne aussi sur dehini.com/elbahiferti/ (vitrine des projets).
 * Là, rien n'est enregistré (pas de rendez-vous, de compte ni d'admin) : tout renvoie vers el-bahi.com.
 */
function is_mirror(): bool
{
    if (PHP_SAPI === 'cli' || EF_PRIMARY_HOST === '' || is_local_host()) return false;
    $host = preg_replace('/:\d+$/', '', request_host()) ?? '';
    if ($host === '') return false;
    $p = strtolower((string) EF_PRIMARY_HOST);
    return $host !== $p && $host !== 'www.' . $p;
}

/** Origine publique de la requête (schéma + hôte). */
function site_origin(): string
{
    if (EF_SITE_URL !== '') {
        $p = parse_url(EF_SITE_URL);
        return ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? EF_PRIMARY_HOST) . (isset($p['port']) ? ':' . $p['port'] : '');
    }
    $host = request_host() ?: EF_PRIMARY_HOST;
    return (is_local_host() && !is_https() ? 'http' : 'https') . '://' . $host;
}

/** Adresse officielle (el-bahi.com) d'un chemin, pour les balises canonical et le partage. */
function canonical_url(string $path = ''): string
{
    if (EF_SITE_URL !== '' || is_local_host() || !is_mirror()) return site_origin() . base_path() . '/' . ltrim($path, '/');
    return 'https://' . EF_PRIMARY_HOST . '/' . ltrim($path, '/');
}

/** Chemin relatif à la racine du domaine (liens internes). */
function rel_url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function abs_url(string $path = ''): string
{
    return site_origin() . rel_url($path);
}

/** Numéro de version d'un fichier statique (rafraîchit le cache des navigateurs après une mise à jour). */
function asset(string $path): string
{
    $f = EF_ROOT . '/' . ltrim($path, '/');
    $v = is_file($f) ? substr(md5((string) filemtime($f) . EF_VERSION), 0, 8) : EF_VERSION;
    return rel_url($path) . '?v=' . $v;
}

/* ======================================================================= base */

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('Extension PHP pdo_sqlite absente : activez-la dans cPanel → Sélectionner la version de PHP.');
    }
    $dir = EF_DATA_DIR;
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('Impossible de créer le dossier des données : ' . $dir);
    }
    $pdo = new PDO('sqlite:' . EF_DB_PATH, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    @chmod(EF_DB_PATH, 0640);
    $pdo->exec('PRAGMA busy_timeout = 8000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    migrate($pdo);
    return $pdo;
}

/**
 * Schéma — migrations additives guidées par PRAGMA user_version, compatibles avec les vieilles
 * versions de SQLite des hébergeurs mutualisés (pas d'UPSERT, de RETURNING ni de fonctions JSON).
 */
function migrate(PDO $pdo): void
{
    $v = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($v < 1) {
        $pdo->beginTransaction();
        $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS meta (k TEXT PRIMARY KEY, v TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS rate (k TEXT PRIMARY KEY, n INTEGER NOT NULL, reset INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS staff (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL UNIQUE COLLATE NOCASE,
  name TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'reception',
  pass TEXT NOT NULL,
  active INTEGER NOT NULL DEFAULT 1,
  sess_v INTEGER NOT NULL DEFAULT 1,
  created INTEGER NOT NULL,
  last_login INTEGER
);
CREATE TABLE IF NOT EXISTS pros (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  kind TEXT NOT NULL,
  name TEXT NOT NULL,
  specialty TEXT NOT NULL DEFAULT '',
  establishment TEXT NOT NULL DEFAULT '',
  city TEXT NOT NULL DEFAULT '',
  phone TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE COLLATE NOCASE,
  pass TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'pending',
  admin_note TEXT NOT NULL DEFAULT '',
  sess_v INTEGER NOT NULL DEFAULT 1,
  reset_hash TEXT,
  reset_exp INTEGER,
  created INTEGER NOT NULL,
  approved INTEGER,
  last_login INTEGER
);
CREATE TABLE IF NOT EXISTS appointments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ref TEXT NOT NULL UNIQUE,
  source TEXT NOT NULL,
  pro_id INTEGER REFERENCES pros(id) ON DELETE SET NULL,
  name TEXT NOT NULL,
  phone TEXT NOT NULL,
  who TEXT NOT NULL DEFAULT '',
  analyses TEXT NOT NULL DEFAULT '',
  pref_date TEXT NOT NULL DEFAULT '',
  pref_slot TEXT NOT NULL DEFAULT '',
  message TEXT NOT NULL DEFAULT '',
  urgent INTEGER NOT NULL DEFAULT 0,
  lang TEXT NOT NULL DEFAULT 'fr',
  status TEXT NOT NULL DEFAULT 'new',
  slot_at TEXT NOT NULL DEFAULT '',
  staff_note TEXT NOT NULL DEFAULT '',
  created INTEGER NOT NULL,
  updated INTEGER NOT NULL,
  ip_hash TEXT NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS appt_status ON appointments(status, created);
CREATE INDEX IF NOT EXISTS appt_pro ON appointments(pro_id, created);
CREATE INDEX IF NOT EXISTS appt_slot ON appointments(slot_at);
CREATE TABLE IF NOT EXISTS appt_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  appt_id INTEGER NOT NULL REFERENCES appointments(id) ON DELETE CASCADE,
  at INTEGER NOT NULL,
  actor TEXT NOT NULL,
  action TEXT NOT NULL,
  detail TEXT NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS appt_log_appt ON appt_log(appt_id, at);
CREATE TABLE IF NOT EXISTS posts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  slug TEXT NOT NULL,
  lang TEXT NOT NULL DEFAULT 'fr',
  title TEXT NOT NULL,
  excerpt TEXT NOT NULL DEFAULT '',
  body TEXT NOT NULL DEFAULT '',
  category TEXT NOT NULL DEFAULT '',
  cover TEXT NOT NULL DEFAULT '',
  status TEXT NOT NULL DEFAULT 'draft',
  published INTEGER,
  author TEXT NOT NULL DEFAULT '',
  created INTEGER NOT NULL,
  updated INTEGER NOT NULL,
  UNIQUE(lang, slug)
);
CREATE INDEX IF NOT EXISTS posts_pub ON posts(lang, status, published);
SQL);
        $pdo->exec('PRAGMA user_version = 1');
        $pdo->commit();
        require_once __DIR__ . '/seed.php';
        seed_posts($pdo); // premiers articles du blog (modifiables ou supprimables dans l'admin)
    }
}

/* ================================================================== réglages */

function meta_get(string $k): ?string
{
    $s = db()->prepare('SELECT v FROM meta WHERE k = ?');
    $s->execute([$k]);
    $v = $s->fetchColumn();
    return $v === false ? null : (string) $v;
}

function meta_set(string $k, string $v): void
{
    db()->prepare('INSERT OR REPLACE INTO meta (k, v) VALUES (?, ?)')->execute([$k, $v]);
}

/** Réglages modifiables dans l'admin (coordonnées, WhatsApp…), avec les valeurs par défaut. */
function settings_all(bool $reset = false): array
{
    static $cache = null;
    if ($reset) $cache = null;
    if ($cache !== null) return $cache;
    $cache = LAB_DEFAULTS;
    try {
        foreach (db()->query('SELECT k, v FROM settings') as $r) {
            if (array_key_exists($r['k'], $cache)) $cache[$r['k']] = (string) $r['v'];
        }
    } catch (Throwable $e) {
        // Base indisponible : le site public s'affiche quand même avec les coordonnées par défaut.
    }
    return $cache;
}

function setting(string $k): string
{
    return (string) (settings_all()[$k] ?? '');
}

function setting_set(string $k, string $v): void
{
    db()->prepare('INSERT OR REPLACE INTO settings (k, v) VALUES (?, ?)')->execute([$k, $v]);
    settings_all(true);
}

/* ===================================================================== crypto */

function token(int $bytes = 24): string
{
    return bin2hex(random_bytes($bytes));
}

function install_salt(): string
{
    $s = meta_get('salt');
    if ($s === null) {
        $s = token(16);
        meta_set('salt', $s);
    }
    return $s;
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR'] as $h) {
        if (!empty($_SERVER[$h])) {
            $cand = trim(explode(',', (string) $_SERVER[$h])[0]);
            if (filter_var($cand, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return $cand;
        }
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}

/** Empreinte de l'IP : l'adresse n'est jamais stockée en clair. */
function ip_hash(): string
{
    return substr(hash('sha256', install_salt() . '|' . client_ip()), 0, 32);
}

/* ============================================================ limites d'essais */

/** Vrai si l'action est encore permise ; compte l'essai. */
function rate_ok(string $key, int $max, int $window): bool
{
    $pdo = db();
    $now = time();
    $s = $pdo->prepare('SELECT n, reset FROM rate WHERE k = ?');
    $s->execute([$key]);
    $r = $s->fetch();
    if (!$r || (int) $r['reset'] < $now) {
        $pdo->prepare('INSERT OR REPLACE INTO rate (k, n, reset) VALUES (?, 1, ?)')->execute([$key, $now + $window]);
        if (random_int(1, 50) === 1) $pdo->prepare('DELETE FROM rate WHERE reset < ?')->execute([$now]);
        return true;
    }
    if ((int) $r['n'] >= $max) return false;
    $pdo->prepare('UPDATE rate SET n = n + 1 WHERE k = ?')->execute([$key]);
    return true;
}

function rate_clear(string $key): void
{
    db()->prepare('DELETE FROM rate WHERE k = ?')->execute([$key]);
}

/* ===================================================================== textes */

function str_clean($s, int $max): string
{
    $s = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $s) ?? '');
    $s = preg_replace("/\r\n?/", "\n", $s) ?? '';
    $s = preg_replace("/\n{3,}/", "\n\n", $s) ?? '';
    return mb_substr($s, 0, $max);
}

function one_line($s, int $max): string
{
    return mb_substr(trim(preg_replace('/\s+/u', ' ', str_clean($s, $max * 2)) ?? ''), 0, $max);
}

function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function slugify(string $s): string
{
    $s = trim($s);
    if (function_exists('transliterator_transliterate')) {
        $t = @transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $s);
        if (is_string($t)) $s = $t;
    } else {
        $s = strtolower((string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s));
    }
    $s = preg_replace('/[^a-z0-9]+/', '-', strtolower($s)) ?? '';
    return trim(substr($s, 0, 80), '-');
}

function valid_email(string $e): bool
{
    return strlen($e) <= 190 && filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
}

/* ================================================================== téléphone */

/**
 * Numéro normalisé : algérien « 0XXXXXXXXX » (mobile 05/06/07 ou fixe), ou international « +XXXXXXXX »
 * (patients à l'étranger). Chaîne vide si le numéro n'est pas valide. Accepte les chiffres arabes.
 */
function normalize_phone(string $p): string
{
    $p = strtr($p, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    $p = preg_replace('/[^\d+]/', '', $p) ?? '';
    if (strpos($p, '00') === 0) $p = '+' . substr($p, 2);
    if (strpos($p, '+213') === 0) $p = '0' . substr($p, 4);
    elseif (strpos($p, '213') === 0 && strlen($p) >= 12) $p = '0' . substr($p, 3);
    if (strlen($p) === 9 && preg_match('/^[567]/', $p)) $p = '0' . $p;
    if (preg_match('/^0[567]\d{8}$/', $p)) return $p;
    if (preg_match('/^0[2-49]\d{7}$/', $p)) return $p;
    if (preg_match('/^\+[1-9]\d{7,14}$/', $p) && strpos($p, '+213') !== 0) return $p;
    return '';
}

/** Format international sans « + » (liens WhatsApp wa.me) : 213XXXXXXXXX. */
function phone_intl(string $p): string
{
    $n = normalize_phone($p);
    if ($n === '') return '';
    return $n[0] === '+' ? substr($n, 1) : '213' . substr($n, 1);
}

function phone_display(string $p): string
{
    $n = normalize_phone($p);
    if ($n === '' || $n[0] === '+') return $n === '' ? $p : $n;
    return strlen($n) === 10
        ? substr($n, 0, 4) . ' ' . substr($n, 4, 2) . ' ' . substr($n, 6, 2) . ' ' . substr($n, 8, 2)
        : substr($n, 0, 3) . ' ' . substr($n, 3, 2) . ' ' . substr($n, 5, 2) . ' ' . substr($n, 7, 2);
}

/* =========================================================== en-têtes communs */

/** En-têtes de sécurité, dont la Content-Security-Policy (aucun script en ligne, aucun script externe). */
function security_headers(bool $private = false): void
{
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com; img-src 'self' data: blob:; connect-src 'self'; "
        . "frame-src https://maps.google.com https://www.google.com; media-src 'self'; object-src 'none'; base-uri 'self'; "
        . "form-action 'self'; frame-ancestors 'self'");
    if (EF_FORCE_HTTPS && is_https()) header('Strict-Transport-Security: max-age=15552000');
    if ($private) {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
    }
}

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function input_json(): array
{
    $raw = file_get_contents('php://input');
    $d = json_decode($raw !== false && $raw !== '' ? $raw : '[]', true);
    return is_array($d) ? $d : [];
}

/**
 * Écritures de l'API : uniquement en JSON (un formulaire d'un autre site ne peut pas en envoyer sans
 * autorisation CORS) et, si le navigateur l'indique, depuis ce même site.
 */
function same_origin_json(): bool
{
    $ct = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (strpos($ct, 'application/json') !== 0) return false;
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin === '') return true;
    $host = parse_url($origin, PHP_URL_HOST);
    $port = parse_url($origin, PHP_URL_PORT);
    $o = strtolower((string) $host) . ($port ? ':' . $port : '');
    return $o === request_host();
}

/** Date lisible (fr / ar) d'un horodatage ou d'une date AAAA-MM-JJ. */
function date_human($d, string $lang = 'fr', bool $withDay = true): string
{
    $t = is_int($d) ? $d : strtotime((string) $d);
    if (!$t) return '';
    $months = [
        'fr' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
        'ar' => ['جانفي', 'فيفري', 'مارس', 'أفريل', 'ماي', 'جوان', 'جويلية', 'أوت', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
    ];
    $days = [
        'fr' => ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'],
        'ar' => ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'],
    ];
    $l = $lang === 'ar' ? 'ar' : 'fr';
    $s = (int) date('j', $t) . ' ' . $months[$l][(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    return $withDay ? $days[$l][(int) date('w', $t)] . ' ' . $s : $s;
}
