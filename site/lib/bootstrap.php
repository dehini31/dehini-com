<?php
/**
 * Socle du site dehini.com (version 2027) : configuration, base SQLite, réglages, sécurité et petites
 * fonctions utilitaires. Aucune dépendance externe.
 *
 * Ce qui est « vivant » (demandes commerciales, diagnostics, articles, réglages) est dans le dossier des
 * données, hors de public_html : ~/dehini-data/. Le contenu personnel (parcours, liens, projets, photo)
 * reste dans data.json, modifié depuis /admin comme avant.
 */
declare(strict_types=1);

// Configuration locale facultative — jamais dans Git (voir site/config.example.php).
$dhCfg = dirname(__DIR__) . '/config.php';
if (is_file($dhCfg)) require $dhCfg;

$dhDefaults = [
    'DH_SITE_URL'    => 'https://dehini.com',              // adresse officielle (canonical, sitemap, partage)
    'DH_DATA_DIR'    => dirname(__DIR__, 3) . '/dehini-data', // ~/dehini-data à côté de public_html
    'DH_TIMEZONE'    => 'Africa/Algiers',
    'DH_MAIL_FROM'   => '',      // expéditeur des alertes (par défaut : no-reply@dehini.com)
    'DH_MAIL_LOG'    => '',      // tests : fichier où écrire les emails au lieu de les envoyer
    'DH_META_LOG'    => '',      // tests : fichier où écrire les événements Meta au lieu de les envoyer
    'DH_FORCE_HTTPS' => true,    // redirection HTTPS des pages du site + en-tête HSTS
    'DH_TRUST_PROXY' => false,   // true seulement derrière un proxy (Cloudflare…) : IP lue dans ses en-têtes
];
foreach ($dhDefaults as $k => $v) {
    if (!defined($k)) define($k, $v);
}
define('DH_ROOT', dirname(__DIR__, 2));         // racine du site (public_html)
define('DH_SITE', dirname(__DIR__));            // dossier site/
define('DH_DB_PATH', DH_DATA_DIR . '/site.sqlite');
const DH_VERSION = '2027.1';
const DH_LANGS = ['fr', 'en', 'ar'];             // langues publiées (en et ar : pages de DH_I18N_ROUTES, voir site/lib/i18n.php)
const DH_I18N_ROUTES = ['', 'realisations', 'approche', 'services', 'contact', 'prochaine-etape', 'merci']; // pages traduites ; les autres restent en français
date_default_timezone_set(DH_TIMEZONE);
mb_internal_encoding('UTF-8');

/** Réglages modifiables dans l'admin (onglet « Réglages du site ») et leurs valeurs par défaut. */
const SITE_SETTINGS = [
    'whatsapp'         => '0540722838',  // numéro WhatsApp affiché (bouton flottant, contact)
    'notify_email'     => '',            // alertes des nouvelles demandes ; vide = email de contact de data.json
    'booking_url'      => '',            // prise de rendez-vous (Calendly, Google Agenda…) ; vide = bouton masqué
    'gtm_id'           => '',            // Google Tag Manager (GTM-XXXXXXX)
    'ga4_id'           => '',            // Google Analytics 4 (G-XXXXXXXXXX)
    'meta_pixel_id'    => '',            // Meta Pixel (chiffres)
    'meta_test_code'   => '',            // code de test de l'API Conversions (Gestionnaire d'événements)
    'gsc_verification' => '',            // Google Search Console : contenu de la balise meta de validation
];

/* ======================================================================= base */

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('Extension PHP pdo_sqlite absente : activez-la dans cPanel → Sélectionner la version de PHP.');
    }
    $dir = DH_DATA_DIR;
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('Impossible de créer le dossier des données : ' . $dir);
    }
    $pdo = new PDO('sqlite:' . DH_DB_PATH, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    @chmod(DH_DB_PATH, 0640);
    $pdo->exec('PRAGMA busy_timeout = 8000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    migrate($pdo);
    return $pdo;
}

/**
 * Schéma — migrations additives guidées par PRAGMA user_version, compatibles avec les vieilles versions de
 * SQLite des hébergeurs mutualisés (pas d'UPSERT, de RETURNING ni de fonctions JSON).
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
CREATE TABLE IF NOT EXISTS diagnostics (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  token TEXT NOT NULL UNIQUE,
  sector TEXT NOT NULL DEFAULT '',
  size TEXT NOT NULL DEFAULT '',
  target TEXT NOT NULL DEFAULT '',
  answers TEXT NOT NULL DEFAULT '{}',
  scores TEXT NOT NULL DEFAULT '{}',
  score INTEGER NOT NULL DEFAULT 0,
  source TEXT NOT NULL DEFAULT '',
  utm TEXT NOT NULL DEFAULT '{}',
  lead_id INTEGER,
  created INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS diag_created ON diagnostics(created);
CREATE TABLE IF NOT EXISTS leads (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ref TEXT NOT NULL UNIQUE,
  kind TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'new',
  name TEXT NOT NULL,
  company TEXT NOT NULL DEFAULT '',
  role TEXT NOT NULL DEFAULT '',
  email TEXT NOT NULL DEFAULT '',
  phone TEXT NOT NULL DEFAULT '',
  sector TEXT NOT NULL DEFAULT '',
  size TEXT NOT NULL DEFAULT '',
  target TEXT NOT NULL DEFAULT '',
  needs TEXT NOT NULL DEFAULT '',
  goals TEXT NOT NULL DEFAULT '',
  digital TEXT NOT NULL DEFAULT '',
  timeline TEXT NOT NULL DEFAULT '',
  contact_pref TEXT NOT NULL DEFAULT '',
  message TEXT NOT NULL DEFAULT '',
  diag_id INTEGER REFERENCES diagnostics(id) ON DELETE SET NULL,
  score INTEGER,
  source TEXT NOT NULL DEFAULT '',
  utm_source TEXT NOT NULL DEFAULT '',
  utm_medium TEXT NOT NULL DEFAULT '',
  utm_campaign TEXT NOT NULL DEFAULT '',
  utm_term TEXT NOT NULL DEFAULT '',
  utm_content TEXT NOT NULL DEFAULT '',
  landing TEXT NOT NULL DEFAULT '',
  referrer TEXT NOT NULL DEFAULT '',
  page TEXT NOT NULL DEFAULT '',
  notes TEXT NOT NULL DEFAULT '',
  ip_hash TEXT NOT NULL DEFAULT '',
  created INTEGER NOT NULL,
  updated INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS leads_status ON leads(status, created);
CREATE INDEX IF NOT EXISTS leads_created ON leads(created);
CREATE TABLE IF NOT EXISTS lead_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  lead_id INTEGER NOT NULL REFERENCES leads(id) ON DELETE CASCADE,
  at INTEGER NOT NULL,
  action TEXT NOT NULL,
  detail TEXT NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS lead_log_lead ON lead_log(lead_id, at);
CREATE TABLE IF NOT EXISTS posts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  slug TEXT NOT NULL,
  lang TEXT NOT NULL DEFAULT 'fr',
  title TEXT NOT NULL,
  excerpt TEXT NOT NULL DEFAULT '',
  body TEXT NOT NULL DEFAULT '',
  category TEXT NOT NULL DEFAULT '',
  cover TEXT NOT NULL DEFAULT '',
  cover_alt TEXT NOT NULL DEFAULT '',
  status TEXT NOT NULL DEFAULT 'draft',
  published INTEGER,
  created INTEGER NOT NULL,
  updated INTEGER NOT NULL,
  UNIQUE(lang, slug)
);
CREATE INDEX IF NOT EXISTS posts_pub ON posts(lang, status, published);
SQL);
        $pdo->exec('PRAGMA user_version = 1');
        $pdo->commit();
        require_once __DIR__ . '/posts.php';
        seed_posts($pdo); // premiers articles proposés, en brouillon (à relire et publier dans l'admin)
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

function settings_all(bool $reset = false): array
{
    static $cache = null;
    if ($reset) $cache = null;
    if ($cache !== null) return $cache;
    $cache = SITE_SETTINGS;
    try {
        foreach (db()->query('SELECT k, v FROM settings') as $r) {
            if (array_key_exists($r['k'], $cache)) $cache[$r['k']] = (string) $r['v'];
        }
    } catch (Throwable $e) {
        // Base indisponible : les pages publiques s'affichent quand même avec les valeurs par défaut.
        error_log('[dehini] réglages : ' . $e->getMessage());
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

/**
 * Valide un réglage saisi dans l'admin. Renvoie [valeur normalisée, message d'erreur ou ''].
 * Les identifiants de suivi sont contrôlés strictement : ils sont insérés dans les pages.
 */
function setting_clean(string $k, string $v): array
{
    $v = trim($v);
    if ($v === '') return ['', ''];
    switch ($k) {
        case 'whatsapp':
            $n = normalize_phone($v);
            return $n === '' ? ['', 'Numéro WhatsApp invalide.'] : [$n, ''];
        case 'notify_email':
            return valid_email($v) ? [$v, ''] : ['', 'Adresse email invalide.'];
        case 'booking_url':
            return preg_match('~^https://[^\s<>"\']{4,300}$~', $v) ? [$v, ''] : ['', 'Lien de rendez-vous invalide (https://…).'];
        case 'gtm_id':
            return preg_match('/^GTM-[A-Z0-9]{4,12}$/', strtoupper($v)) ? [strtoupper($v), ''] : ['', 'Identifiant GTM invalide (GTM-XXXXXXX).'];
        case 'ga4_id':
            return preg_match('/^G-[A-Z0-9]{4,14}$/', strtoupper($v)) ? [strtoupper($v), ''] : ['', 'Identifiant GA4 invalide (G-XXXXXXXXXX).'];
        case 'meta_pixel_id':
            return preg_match('/^\d{6,20}$/', $v) ? [$v, ''] : ['', 'Identifiant du Pixel invalide (chiffres uniquement).'];
        case 'meta_test_code':
            return preg_match('/^[A-Z0-9]{3,20}$/i', $v) ? [$v, ''] : ['', 'Code de test invalide.'];
        case 'gsc_verification':
            // On accepte la balise complète copiée depuis Search Console ou seulement son contenu.
            if (preg_match('/content=["\']([^"\']+)["\']/', $v, $m)) $v = $m[1];
            return preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $v) ? [$v, ''] : ['', 'Code Search Console invalide.'];
    }
    return ['', 'Réglage inconnu.'];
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
    // Les en-têtes de proxy se falsifient : ils ne sont lus que si le site est déclaré derrière un proxy
    // (DH_TRUST_PROXY, ex. Cloudflare). Sinon les limites d'envoi utilisent l'adresse réelle de la connexion.
    if (!DH_TRUST_PROXY) return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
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

/**
 * Jeton des formulaires publics : horodatage signé. Sert de piège à robots (envoi trop rapide ou jeton
 * absent) sans cookie ni session, donc compatible avec le cache des pages.
 */
function form_token(): string
{
    $t = (string) time();
    return $t . '.' . substr(hash_hmac('sha256', 'form|' . $t, install_salt()), 0, 24);
}

/** Vrai si le jeton est authentique, assez ancien (humain) et pas périmé. */
function form_token_ok(string $tok, int $minAge = 3, int $maxAge = 86400): bool
{
    if (!preg_match('/^(\d{9,11})\.([a-f0-9]{24})$/', $tok, $m)) return false;
    if (!hash_equals(substr(hash_hmac('sha256', 'form|' . $m[1], install_salt()), 0, 24), $m[2])) return false;
    $age = time() - (int) $m[1];
    return $age >= $minAge && $age <= $maxAge;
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
    return mb_substr(trim(preg_replace('/\s+/u', ' ', str_clean(is_scalar($s) ? $s : '', $max * 2)) ?? ''), 0, $max);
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

/**
 * Numéro normalisé : algérien « 0XXXXXXXXX » ou international « +XXXXXXXX ». Chaîne vide si invalide.
 * Accepte les chiffres arabes.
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

/** Format international sans « + » (liens wa.me) : 213XXXXXXXXX. */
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

/* ===================================================================== réseau */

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

/** Adresse absolue officielle d'un chemin (canonical, sitemap, partage) : toujours https://dehini.com/… */
function abs_url(string $path = '/'): string
{
    return rtrim(DH_SITE_URL, '/') . '/' . ltrim($path, '/');
}

/** Numéro de version d'un fichier statique de site/assets (rafraîchit le cache après une mise à jour). */
function asset(string $path): string
{
    $f = DH_SITE . '/assets/' . ltrim($path, '/');
    $v = is_file($f) ? substr(md5((string) filemtime($f) . DH_VERSION), 0, 8) : DH_VERSION;
    return '/site/assets/' . ltrim($path, '/') . '?v=' . $v;
}

/**
 * En-têtes de sécurité des pages du site, dont la Content-Security-Policy : aucun script en ligne ; les
 * outils de mesure (Google, Meta) ne sont autorisés que s'ils sont configurés, et ne se chargent qu'après
 * le consentement du visiteur (site.js). $extra : origines supplémentaires par directive.
 */
function security_headers(bool $private = false, array $extra = []): void
{
    $script = ["'self'"];
    $img = ["'self'", 'data:', 'blob:'];
    $connect = ["'self'"];
    $frame = ["'self'"];
    if (setting('gtm_id') !== '' || setting('ga4_id') !== '') {
        $script[] = 'https://www.googletagmanager.com';
        $img = array_merge($img, ['https://www.googletagmanager.com', 'https://*.google-analytics.com']);
        $connect = array_merge($connect, ['https://*.google-analytics.com', 'https://*.analytics.google.com', 'https://www.googletagmanager.com']);
        $frame[] = 'https://www.googletagmanager.com';
    }
    if (setting('meta_pixel_id') !== '') {
        $script[] = 'https://connect.facebook.net';
        $img[] = 'https://www.facebook.com';
        $connect = array_merge($connect, ['https://www.facebook.com', 'https://connect.facebook.net']);
    }
    $script = array_merge($script, $extra['script'] ?? []);
    $connect = array_merge($connect, $extra['connect'] ?? []);
    $worker = array_merge(["'self'", 'blob:'], $extra['worker'] ?? []);
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: default-src 'self'; script-src " . implode(' ', $script)
        . "; style-src 'self' 'unsafe-inline'; font-src " . implode(' ', array_merge(["'self'"], $extra['font'] ?? [])) . '; img-src ' . implode(' ', $img)
        . '; connect-src ' . implode(' ', $connect) . '; frame-src ' . implode(' ', $frame)
        . '; worker-src ' . implode(' ', $worker) . "; media-src 'self'; object-src 'none'; base-uri 'self'; "
        . "form-action 'self'; frame-ancestors 'self'");
    if (DH_FORCE_HTTPS && is_https()) header('Strict-Transport-Security: max-age=15552000');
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
    header('X-Robots-Tag: noindex');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function input_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw !== false && strlen($raw) > 64 * 1024) return [];
    $d = json_decode($raw !== false && $raw !== '' ? $raw : '[]', true);
    return is_array($d) ? $d : [];
}

/**
 * Écritures de l'API publique : uniquement en JSON (un formulaire d'un autre site ne peut pas en envoyer
 * sans autorisation CORS) et, si le navigateur l'indique, depuis ce même site.
 */
function same_origin_json(): bool
{
    $ct = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (strpos($ct, 'application/json') !== 0) return false;
    return same_origin();
}

/** Vrai si l'en-tête Origin (quand le navigateur l'envoie) désigne ce site. */
function same_origin(): bool
{
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin === '' || $origin === 'null') return $origin === '';
    $host = parse_url($origin, PHP_URL_HOST);
    $port = parse_url($origin, PHP_URL_PORT);
    $o = strtolower((string) $host) . ($port ? ':' . $port : '');
    return $o === request_host();
}

/** Date lisible en français d'un horodatage. */
function date_fr($t, bool $withDay = false): string
{
    $t = is_int($t) ? $t : strtotime((string) $t);
    if (!$t) return '';
    $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $s = (int) date('j', $t) . ' ' . $months[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    return $withDay ? $days[(int) date('w', $t)] . ' ' . $s : $s;
}
