<?php
/**
 * Socle commun du défi Impact (api.php, cron.php) : configuration, base SQLite,
 * questions et petites fonctions utilitaires. Aucune dépendance externe.
 */
declare(strict_types=1);

// Configuration locale facultative (SMTP, chemin de la base…) — jamais dans Git.
$cfg = dirname(__DIR__) . '/config.php';
if (is_file($cfg)) require $cfg;

// Valeurs par défaut : le site fonctionne sans config.php (envoi via mail()).
$defaults = [
    'IMPACT_SITE_URL'       => '',          // ex. https://dehini.com/impact/ — déduit de la requête si vide
    'IMPACT_DB_PATH'        => dirname(__DIR__, 3) . '/impact-data/impact.sqlite', // hors public_html
    'IMPACT_TIMEZONE'       => 'Africa/Algiers',
    'IMPACT_MAIL_FROM'      => '',          // ex. impact@dehini.com — par défaut impact@<domaine>
    'IMPACT_MAIL_FROM_NAME' => 'Défi Impact',  // nom d'expéditeur (sans nom de domaine : les filtres anti-spam s'en méfient)
    'IMPACT_SMTP_HOST'      => '',          // vide = fonction mail() de PHP
    'IMPACT_SMTP_PORT'      => 465,
    'IMPACT_SMTP_SECURE'    => 'ssl',       // ssl (465) | tls (587, STARTTLS) | none
    'IMPACT_SMTP_USER'      => '',
    'IMPACT_SMTP_PASS'      => '',
    'IMPACT_SMTP_VERIFY'    => true,        // vérification du certificat TLS
    'IMPACT_BREVO_KEY'      => '',          // clé API Brevo : si renseignée, les emails partent par Brevo (HTTPS) au lieu du SMTP
    'IMPACT_BREVO_URL'      => 'https://api.brevo.com/v3/smtp/email',
    'IMPACT_MODERATION'     => 'auto',      // auto = publié tout de suite | manual = validé dans /impact/admin.html
    'IMPACT_NOTIFY_EMAIL'   => '',          // reçoit un email quand un récit attend une validation
    'IMPACT_DAILY_HOUR'     => 9,           // heure locale à partir de laquelle part la question du jour
    'IMPACT_DIGEST_DAYS'    => 7,           // au plus un email « impacts positifs » tous les N jours
    'IMPACT_ALERT_HOURS'    => 6,           // alertes « nouvelle expérience positive » : au plus une toutes les N heures par personne
    'IMPACT_ALERT_DAYS'     => 7,           // … sur les récits publiés depuis N jours au plus
    'IMPACT_MAIL_BATCH'     => 80,          // emails max par passage du cron (limites de l'hébergeur)
    'IMPACT_GOOGLE_CLIENT_ID' => '',        // « Se connecter avec Google » (le réglage de l'admin a priorité)
    'IMPACT_GOOGLE_CERTS'   => 'https://www.googleapis.com/oauth2/v1/certs', // clés publiques de Google
    'IMPACT_SOFIZPAY_URL'   => '',          // vide = sofizpay.com (ou son bac à sable, selon l'admin)
    'IMPACT_INTRO_MAX_MB'   => 40,          // vidéo d'introduction (2.3.0) : taille max en Mo (limites PHP de l'hébergeur en plus)
    'IMPACT_BETWEEN_US_ENABLED' => false,   // Between Us (2.2.0) : duo_*, lib_*, notify_*, play_draft_from_pack
    'IMPACT_OUR_IMPACT_ENABLED' => false,   // Our Impact (ourimpact_*), reporté à une version ultérieure : exige AUSSI
                                            // IMPACT_BETWEEN_US_ENABLED ; éteint, ses actions répondent 404 « disabled »
    'IMPACT_DUO_SYNC_ENABLED' => true,      // Between Us 2.4.0 : nouvelles sessions en parcours synchronisé (flow 1) ;
                                            // false = suspend le nouveau parcours (les nouvelles sessions redeviennent
                                            // historiques, les sessions flow 1 déjà commencées continuent, rien n'est effacé)
];
foreach ($defaults as $k => $v) {
    if (!defined($k)) define($k, $v);
}
date_default_timezone_set(IMPACT_TIMEZONE);

// Journal prive uniquement, hors racine web, creation exclusive en mode 0600.
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('zend.exception_ignore_args', '1');
    $impactLog = dirname(__DIR__, 3) . '/impact-data/php-errors.log';
    if (!file_exists($impactLog) && is_dir(dirname($impactLog)) && !is_link(dirname($impactLog))) {
        $oldMask = umask(0077);
        try {
            $newLog = @fopen($impactLog, 'xb');
            if ($newLog !== false) fclose($newLog);
        } finally {
            umask($oldMask);
        }
    }
    if (is_file($impactLog) && !is_link($impactLog) && is_writable($impactLog)
        && ini_set('error_log', $impactLog) !== false) {
        ini_set('log_errors', '1');
    }
    unset($impactLog);
}

const IMPACT_LANGS = ['fr', 'ar', 'en'];

function impact_lang($l): string
{
    return in_array($l, IMPACT_LANGS, true) ? $l : 'fr';
}

/** URL publique du dossier /impact/ (avec la barre finale). */
function site_url(): string
{
    if (IMPACT_SITE_URL !== '') return rtrim(IMPACT_SITE_URL, '/') . '/';
    if (PHP_SAPI === 'cli') return 'https://dehini.com/impact/';
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $host  = $_SERVER['HTTP_HOST'] ?? 'dehini.com';
    $dir   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/impact/api.php')), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir . '/';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    $dir = dirname(IMPACT_DB_PATH);
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('Impossible de créer le dossier de la base : ' . $dir);
    }
    $pdo = new PDO('sqlite:' . IMPACT_DB_PATH, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    migrate($pdo);
    return $pdo;
}

/**
 * Schéma — volontairement compatible avec les vieilles versions de SQLite des
 * hébergeurs mutualisés (pas d'UPSERT, de RETURNING ni de fonctions JSON).
 */
function migrate(PDO $pdo): void
{
    $v = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($v < 1) migrate_v1($pdo);
    if ($v < 2) migrate_v2($pdo);
    if ($v < 3) migrate_v3($pdo);
    if ($v < 4) migrate_v4($pdo);
    if ($v < 5) migrate_v5($pdo);
    if ($v < 6) migrate_v6($pdo);
    if ($v < 7) migrate_v7($pdo);
    if ($v < 8) migrate_v8($pdo);
    if ($v < 9) migrate_v9($pdo);
    if ($v < 10) migrate_v10($pdo);
    if ($v < 11) migrate_v11($pdo);
    if ($v < 12) migrate_v12($pdo);
    if ($v < 13) migrate_v13($pdo);
    if ($v < 14) migrate_v14($pdo);
    if ($v < 15) migrate_v15($pdo);
    if ($v < 16) migrate_v16($pdo);
    if ($v < 17) migrate_v17($pdo);
    if ($v < 18) migrate_v18($pdo);
    if ($v < 19) migrate_v19($pdo);
    if ($v < 20) migrate_v20($pdo);
    if ($v < 21) migrate_v21($pdo);
}

function migrate_v1(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL,
        pass TEXT NOT NULL,
        lang TEXT NOT NULL DEFAULT 'fr',
        created INTEGER NOT NULL,
        verified INTEGER NOT NULL DEFAULT 0,
        vtoken TEXT,
        utoken TEXT NOT NULL,
        opt_daily INTEGER NOT NULL DEFAULT 1,
        opt_digest INTEGER NOT NULL DEFAULT 1,
        last_daily TEXT,
        last_digest INTEGER NOT NULL DEFAULT 0,
        digest_check INTEGER NOT NULL DEFAULT 0,
        rhash TEXT,
        rexp INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS sessions (
        hash TEXT PRIMARY KEY,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        csrf TEXT NOT NULL,
        exp INTEGER NOT NULL
    );
    -- pid = « u<id> » pour un compte, « d<appareil> » pour un visiteur sans compte.
    CREATE TABLE IF NOT EXISTS answers (
        pid TEXT NOT NULL,
        qid INTEGER NOT NULL,
        v INTEGER NOT NULL,
        t INTEGER NOT NULL,
        PRIMARY KEY (pid, qid)
    );
    CREATE INDEX IF NOT EXISTS answers_q ON answers(qid, v);
    CREATE TABLE IF NOT EXISTS stories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        qid INTEGER NOT NULL,
        uid INTEGER REFERENCES users(id) ON DELETE CASCADE,
        author TEXT NOT NULL DEFAULT '',
        exp TEXT NOT NULL,
        imp TEXT NOT NULL,
        lang TEXT NOT NULL,
        status TEXT NOT NULL,
        likes INTEGER NOT NULL DEFAULT 0,
        reports INTEGER NOT NULL DEFAULT 0,
        ehash TEXT NOT NULL,
        iph TEXT NOT NULL DEFAULT '',
        created INTEGER NOT NULL,
        updated INTEGER NOT NULL
    );
    CREATE INDEX IF NOT EXISTS stories_q ON stories(status, qid);
    CREATE INDEX IF NOT EXISTS stories_t ON stories(status, created);
    CREATE TABLE IF NOT EXISTS digest_seen (
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        sid INTEGER NOT NULL,
        PRIMARY KEY (uid, sid)
    );
    CREATE TABLE IF NOT EXISTS rate (
        k TEXT PRIMARY KEY,
        n INTEGER NOT NULL,
        reset INTEGER NOT NULL
    );
    CREATE TABLE IF NOT EXISTS meta (
        k TEXT PRIMARY KEY,
        v TEXT NOT NULL
    );
    PRAGMA user_version = 1;
    SQL);
}

/**
 * v2 : les questions passent dans la base (modifiables depuis l'admin, jamais écrasées
 * par le déploiement) et chaque participant garde son pays pour l'impact mondial.
 * AUTOINCREMENT : un numéro de question supprimée n'est jamais réattribué.
 */
function migrate_v2(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS questions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        cat TEXT NOT NULL,
        fr TEXT NOT NULL DEFAULT '',
        ar TEXT NOT NULL DEFAULT '',
        en TEXT NOT NULL DEFAULT '',
        active INTEGER NOT NULL DEFAULT 1,
        pos INTEGER NOT NULL DEFAULT 0,
        updated INTEGER NOT NULL DEFAULT 0
    );
    CREATE INDEX IF NOT EXISTS questions_pos ON questions(active, pos);
    CREATE TABLE IF NOT EXISTS people (
        pid TEXT PRIMARY KEY,
        cc TEXT NOT NULL DEFAULT '',
        seen INTEGER NOT NULL DEFAULT 0
    );
    CREATE INDEX IF NOT EXISTS answers_pid ON answers(pid);
    SQL);
    // Premier passage : on part des questions livrées avec le site (questions.json).
    if (!(int) $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn()) {
        $raw = json_decode((string) @file_get_contents(dirname(__DIR__) . '/questions.json'), true) ?: [];
        $ins = $pdo->prepare('INSERT INTO questions (id, cat, fr, ar, en, active, pos, updated) VALUES (?, ?, ?, ?, ?, 1, ?, ?)');
        $pdo->beginTransaction();
        foreach ($raw as $q) {
            $ins->execute([(int) $q['id'], (string) $q['cat'], (string) ($q['fr'] ?? ''), (string) ($q['ar'] ?? ''), (string) ($q['en'] ?? ''), (int) $q['id'], time()]);
        }
        $pdo->commit();
    }
    $pdo->exec('PRAGMA user_version = 2');
}

/** Ajoute une colonne si elle manque (deux requêtes simultanées peuvent migrer en même temps). */
function add_column(PDO $pdo, string $table, string $col, string $def): void
{
    foreach ($pdo->query("PRAGMA table_info($table)") as $c) {
        if ($c['name'] === $col) return;
    }
    try {
        $pdo->exec("ALTER TABLE $table ADD COLUMN $col $def");
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'duplicate column') === false) throw $e;
    }
}

/**
 * v3 : connexion Google, « j'aime / je n'aime pas » par personne, conversations
 * privées entre l'auteur d'un récit et un lecteur, et dons en ligne (SofizPay).
 */
function migrate_v3(PDO $pdo): void
{
    add_column($pdo, 'users', 'google_sub', 'TEXT');
    add_column($pdo, 'users', 'opt_msg', 'INTEGER NOT NULL DEFAULT 1');
    add_column($pdo, 'stories', 'dislikes', 'INTEGER NOT NULL DEFAULT 0');
    $pdo->exec(<<<SQL
    CREATE UNIQUE INDEX IF NOT EXISTS users_google ON users(google_sub);
    -- pid = « u<id> » ou « d<appareil> », comme pour les réponses ; v = 1 (j'aime) ou -1.
    CREATE TABLE IF NOT EXISTS reactions (
        sid INTEGER NOT NULL REFERENCES stories(id) ON DELETE CASCADE,
        pid TEXT NOT NULL,
        v INTEGER NOT NULL,
        PRIMARY KEY (sid, pid)
    );
    CREATE INDEX IF NOT EXISTS reactions_pid ON reactions(pid);
    -- Une conversation par récit et par lecteur : seuls l'auteur (owner) et ce lecteur (guest) la voient.
    CREATE TABLE IF NOT EXISTS threads (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        sid INTEGER NOT NULL REFERENCES stories(id) ON DELETE CASCADE,
        owner INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        guest INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        created INTEGER NOT NULL,
        updated INTEGER NOT NULL,
        owner_read INTEGER NOT NULL DEFAULT 0,
        guest_read INTEGER NOT NULL DEFAULT 0,
        owner_mailed INTEGER NOT NULL DEFAULT 0,
        guest_mailed INTEGER NOT NULL DEFAULT 0,
        blocked INTEGER NOT NULL DEFAULT 0,
        UNIQUE (sid, guest)
    );
    CREATE INDEX IF NOT EXISTS threads_owner ON threads(owner, updated);
    CREATE INDEX IF NOT EXISTS threads_guest ON threads(guest, updated);
    CREATE TABLE IF NOT EXISTS messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        tid INTEGER NOT NULL REFERENCES threads(id) ON DELETE CASCADE,
        uid INTEGER NOT NULL,
        body TEXT NOT NULL,
        created INTEGER NOT NULL
    );
    CREATE INDEX IF NOT EXISTS messages_t ON messages(tid, id);
    CREATE INDEX IF NOT EXISTS messages_u ON messages(uid, created);
    -- Dons par carte CIB / EDAHABIA. ref = identifiant aléatoire porté par l'URL de retour.
    CREATE TABLE IF NOT EXISTS donations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ref TEXT NOT NULL UNIQUE,
        amount INTEGER NOT NULL,
        name TEXT NOT NULL,
        email TEXT NOT NULL,
        phone TEXT NOT NULL,
        message TEXT NOT NULL DEFAULT '',
        public INTEGER NOT NULL DEFAULT 0,
        lang TEXT NOT NULL DEFAULT 'fr',
        uid INTEGER,
        status TEXT NOT NULL DEFAULT 'pending',
        tx TEXT NOT NULL DEFAULT '',
        cib TEXT NOT NULL DEFAULT '',
        note TEXT NOT NULL DEFAULT '',
        created INTEGER NOT NULL,
        paid INTEGER NOT NULL DEFAULT 0
    );
    CREATE INDEX IF NOT EXISTS donations_s ON donations(status, created);
    CREATE INDEX IF NOT EXISTS donations_cib ON donations(cib);
    PRAGMA user_version = 3;
    SQL);
}

/**
 * v4 : présence (qui est sur le site en ce moment, pour l'admin), rafraîchie par un
 * signal léger envoyé par la page toutes les ~45 s tant que l'onglet est visible.
 */
function migrate_v4(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS presence (
        pid TEXT PRIMARY KEY,
        seen INTEGER NOT NULL,
        view TEXT NOT NULL DEFAULT ''
    );
    CREATE INDEX IF NOT EXISTS presence_seen ON presence(seen);
    PRAGMA user_version = 4;
    SQL);
}

/**
 * v5 : pages professionnelles (entreprises, auto-entrepreneurs…) liées à des questions,
 * récits publiés au nom d'une page pro, et abonnés par email sans compte (alertes quand
 * une expérience positive est publiée sur une question où ils ont répondu « négatif »).
 */
function migrate_v5(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS pros (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        uid INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
        slug TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL,
        kind TEXT NOT NULL,
        domain TEXT NOT NULL,
        keywords TEXT NOT NULL DEFAULT '',
        city TEXT NOT NULL DEFAULT '',
        bio TEXT NOT NULL DEFAULT '',
        website TEXT NOT NULL DEFAULT '',
        phone TEXT NOT NULL DEFAULT '',
        email TEXT NOT NULL DEFAULT '',
        logo TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'active',
        verified INTEGER NOT NULL DEFAULT 0,
        featured INTEGER NOT NULL DEFAULT 0,
        lang TEXT NOT NULL DEFAULT 'fr',
        created INTEGER NOT NULL,
        updated INTEGER NOT NULL
    );
    CREATE INDEX IF NOT EXISTS pros_status ON pros(status, featured);
    CREATE TABLE IF NOT EXISTS pro_questions (
        pro_id INTEGER NOT NULL REFERENCES pros(id) ON DELETE CASCADE,
        qid INTEGER NOT NULL,
        PRIMARY KEY (pro_id, qid)
    );
    CREATE INDEX IF NOT EXISTS pro_questions_q ON pro_questions(qid);
    -- Abonnés sans compte : pid = l'appareil (« d… ») dont les réponses négatives déclenchent les alertes.
    CREATE TABLE IF NOT EXISTS subscribers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL UNIQUE,
        pid TEXT NOT NULL DEFAULT '',
        lang TEXT NOT NULL DEFAULT 'fr',
        token TEXT NOT NULL,
        confirmed INTEGER NOT NULL DEFAULT 0,
        created INTEGER NOT NULL,
        confirmed_at INTEGER NOT NULL DEFAULT 0,
        last_alert INTEGER NOT NULL DEFAULT 0,
        mailed INTEGER NOT NULL DEFAULT 0
    );
    CREATE INDEX IF NOT EXISTS subscribers_pid ON subscribers(pid);
    CREATE TABLE IF NOT EXISTS sub_seen (
        sub INTEGER NOT NULL REFERENCES subscribers(id) ON DELETE CASCADE,
        sid INTEGER NOT NULL,
        PRIMARY KEY (sub, sid)
    );
    SQL);
    add_column($pdo, 'stories', 'pro_id', 'INTEGER REFERENCES pros(id) ON DELETE SET NULL');
    add_column($pdo, 'stories', 'published', 'INTEGER NOT NULL DEFAULT 0');
    add_column($pdo, 'users', 'last_alert', 'INTEGER NOT NULL DEFAULT 0');
    $pdo->exec(<<<SQL
    UPDATE stories SET published = created WHERE status = 'published' AND published = 0;
    CREATE INDEX IF NOT EXISTS stories_pro ON stories(pro_id);
    CREATE INDEX IF NOT EXISTS stories_pub ON stories(status, published);
    PRAGMA user_version = 5;
    SQL);
}

/** Minuscules sans accents (comparaisons et recherches sur les textes en français / anglais). */
function fold(string $s): string
{
    return strtr(mb_strtolower($s), ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e',
        'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ú' => 'u', 'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae', '’' => "'"]);
}

/** Fenêtre considérée « en ligne » : un peu plus que deux signaux manqués. */
const ONLINE_WINDOW = 150;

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

/** Réglages modifiables depuis l'admin (table meta, préfixe « cfg. »). */
function setting(string $k): string
{
    return meta_get('cfg.' . $k) ?? '';
}
function setting_set(string $k, string $v): void
{
    meta_set('cfg.' . $k, $v);
}

/**
 * Requête GET sortante (API Google, SofizPay) : [code HTTP, corps, en-têtes en minuscules].
 * curl si disponible, sinon les flux de PHP.
 */
function http_get(string $url, array $query = [], int $timeout = 20, array $send = []): array
{
    if ($query) $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
    $headers = [];
    $follow = !$send; // une clé (en-tête api-key…) n'est jamais renvoyée vers un autre site par une redirection
    $send = array_merge(['Accept: application/json'], $send);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => $follow, CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $send,
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$headers): int {
                $p = explode(':', $line, 2);
                if (count($p) === 2) $headers[strtolower(trim($p[0]))] = trim($p[1]);
                return strlen($line);
            },
        ]);
        $body = curl_exec($ch);
        if ($body === false) throw new RuntimeException('HTTP ' . $url . ' : ' . curl_error($ch));
        return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (string) $body, $headers];
    }
    $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'ignore_errors' => true, 'follow_location' => $follow ? 1 : 0, 'header' => implode("\r\n", $send) . "\r\n"]]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) throw new RuntimeException('HTTP ' . $url . ' : échec');
    $code = 0;
    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('~^HTTP/\S+\s+(\d+)~', $line, $m)) $code = (int) $m[1];
        elseif (strpos($line, ':') !== false) {
            [$k, $v] = explode(':', $line, 2);
            $headers[strtolower(trim($k))] = trim($v);
        }
    }
    return [$code, $body, $headers];
}

/** POST JSON (API d'envoi d'emails…). Renvoie [code HTTP, corps]. */
function http_post_json(string $url, array $data, array $headers = [], int $timeout = 20): array
{
    $body = (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $headers = array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $res = curl_exec($ch);
        if ($res === false) throw new RuntimeException('HTTP ' . $url . ' : ' . curl_error($ch));
        return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (string) $res];
    }
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => $timeout, 'ignore_errors' => true, 'follow_location' => 0,
        'header' => implode("\r\n", $headers) . "\r\n", 'content' => $body]]);
    $res = @file_get_contents($url, false, $ctx);
    if ($res === false) throw new RuntimeException('HTTP ' . $url . ' : échec');
    $code = 0;
    foreach ($http_response_header ?? [] as $line) if (preg_match('~^HTTP/\S+\s+(\d+)~', $line, $m)) $code = (int) $m[1];
    return [$code, (string) $res];
}

/** Sel propre à l'installation (hachage des IP, jamais stockées en clair). */
function install_salt(): string
{
    $s = meta_get('salt');
    if ($s === null) {
        $s = bin2hex(random_bytes(16));
        meta_set('salt', $s);
    }
    return $s;
}

function token(int $bytes = 24): string
{
    return bin2hex(random_bytes($bytes));
}

const IMPACT_CATS = ['perso', 'social', 'pro'];

/**
 * Questions indexées par id, dans l'ordre du défi.
 * $all = true inclut les questions masquées (pour retrouver le texte d'un ancien récit).
 * @return array<int, array{id:int,cat:string,fr:string,ar:string,en:string,active:int}>
 */
function questions(bool $all = false): array
{
    static $cache = [];
    $k = $all ? 'all' : 'active';
    if (isset($cache[$k])) return $cache[$k];
    $rows = db()->query('SELECT id, cat, fr, ar, en, active FROM questions' . ($all ? '' : ' WHERE active = 1') . ' ORDER BY pos, id')->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $r['id'] = (int) $r['id'];
        $r['active'] = (int) $r['active'];
        $out[$r['id']] = $r;
    }
    return $cache[$k] = $out;
}

/** Texte d'une question dans une langue, avec repli si l'admin ne l'a pas encore traduite. */
function qtext(array $q, string $lang): string
{
    foreach ([$lang, 'fr', 'en', 'ar'] as $l) {
        if (!empty($q[$l])) return (string) $q[$l];
    }
    return '';
}

/**
 * Groupes thématiques des expériences My Impact (2.3.0, lib/data/question-groups.json) : métadonnées seules,
 * par plages d'identifiants ; ni texte ni identifiant de question modifié. Renvoie la structure du fichier.
 */
function question_groups(): array
{
    static $g = null;
    if ($g === null) {
        $g = json_decode((string) @file_get_contents(__DIR__ . '/data/question-groups.json'), true);
        if (!is_array($g) || !is_array($g['groups'] ?? null)) $g = ['v' => 0, 'groups' => [], 'sensitive_ids' => [], 'fallback' => ''];
    }
    return $g;
}

/** Clé du groupe d'une question (groupe de repli si elle est hors des plages, par exemple ajoutée par l'admin). */
function question_group_key(int $qid): string
{
    $g = question_groups();
    foreach ($g['groups'] as $grp) {
        foreach ($grp['ranges'] as [$a, $b]) if ($qid >= $a && $qid <= $b) return (string) $grp['key'];
    }
    return (string) ($g['fallback'] ?? '');
}

/** Question privée ou sensible : jamais proposée automatiquement dans un jeu ou un cercle social. */
function question_sensitive(int $qid): bool
{
    $g = question_groups();
    if (in_array($qid, array_map('intval', $g['sensitive_ids'] ?? []), true)) return true;
    $key = question_group_key($qid);
    foreach ($g['groups'] as $grp) if ($grp['key'] === $key) return !empty($grp['sensitive']);
    return false;
}

/** Version des questions : change à chaque modification depuis l'admin (cache navigateur). */
function questions_version(): string
{
    return meta_get('qv') ?? '1';
}
function questions_changed(): void
{
    meta_set('qv', (string) ((int) questions_version() + 1));
    meta_set('stats_cache', '');
}

/**
 * Anciens noms de fuseaux encore renvoyés par certains navigateurs (Chrome/ICU)
 * mais inconnus de PHP : sans cette table, l'Inde, l'Ukraine, le Vietnam…
 * disparaîtraient de l'impact mondial.
 */
const TZ_ALIASES = [
    'Asia/Calcutta' => 'IN', 'Asia/Saigon' => 'VN', 'Asia/Katmandu' => 'NP', 'Asia/Rangoon' => 'MM', 'Asia/Dacca' => 'BD',
    'Asia/Thimbu' => 'BT', 'Asia/Ulan_Bator' => 'MN', 'Asia/Ujung_Pandang' => 'ID', 'Asia/Macao' => 'MO', 'Asia/Istanbul' => 'TR',
    'Asia/Tel_Aviv' => 'IL', 'Asia/Chongqing' => 'CN', 'Asia/Chungking' => 'CN', 'Asia/Harbin' => 'CN', 'Asia/Kashgar' => 'CN',
    'Europe/Kiev' => 'UA', 'Europe/Uzhgorod' => 'UA', 'Europe/Zaporozhye' => 'UA', 'Europe/Belfast' => 'GB', 'Europe/Nicosia' => 'CY',
    'America/Buenos_Aires' => 'AR', 'America/Catamarca' => 'AR', 'America/Cordoba' => 'AR', 'America/Jujuy' => 'AR', 'America/Mendoza' => 'AR',
    'America/Indianapolis' => 'US', 'America/Louisville' => 'US', 'America/Fort_Wayne' => 'US', 'America/Knox_IN' => 'US',
    'America/Montreal' => 'CA', 'America/Coral_Harbour' => 'CA', 'America/Godthab' => 'GL', 'America/Ensenada' => 'MX',
    'America/Santa_Isabel' => 'MX', 'America/Porto_Acre' => 'BR', 'America/Virgin' => 'VI', 'Africa/Asmera' => 'ER',
    'Africa/Timbuktu' => 'ML', 'Atlantic/Faeroe' => 'FO', 'Atlantic/Jan_Mayen' => 'SJ', 'Pacific/Ponape' => 'FM', 'Pacific/Truk' => 'FM',
    'Pacific/Yap' => 'FM', 'Pacific/Samoa' => 'AS', 'Pacific/Enderbury' => 'KI',
];
const TZ_ALIAS_PREFIXES = ['US/' => 'US', 'Canada/' => 'CA', 'Brazil/' => 'BR', 'Mexico/' => 'MX', 'Chile/' => 'CL'];

/** Pays (code ISO) déduit du fuseau horaire du navigateur, sans IP ni géolocalisation. */
function tz_country($tz): string
{
    if (!is_string($tz) || strlen($tz) > 64 || !preg_match('~^[A-Za-z_]+(/[A-Za-z0-9_+\-]+){1,2}$~', $tz)) return '';
    if (isset(TZ_ALIASES[$tz])) return TZ_ALIASES[$tz];
    foreach (TZ_ALIAS_PREFIXES as $prefix => $cc) {
        if (strncmp($tz, $prefix, strlen($prefix)) === 0) return $cc;
    }
    try {
        $loc = (new DateTimeZone($tz))->getLocation();
    } catch (Exception $e) {
        return '';
    }
    $cc = is_array($loc) ? (string) ($loc['country_code'] ?? '') : '';
    return preg_match('/^[A-Z]{2}$/', $cc) ? $cc : '';
}

function str_clean(string $s, int $max): string
{
    $s = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '');
    $s = preg_replace("/\r\n?/", "\n", $s) ?? '';
    $s = preg_replace("/\n{3,}/", "\n\n", $s) ?? '';
    return mb_substr($s, 0, $max);
}

/**
 * v6 : compteurs d'affichage. Un total par jour (et non une ligne par affichage) : la base reste petite.
 * pro_seen / visitors servent à compter les personnes différentes (gardés 95 jours).
 */
function migrate_v6(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS pro_stats (
        pro_id INTEGER NOT NULL REFERENCES pros(id) ON DELETE CASCADE,
        day TEXT NOT NULL,
        kind TEXT NOT NULL,
        qid INTEGER NOT NULL DEFAULT 0,
        n INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY (pro_id, day, kind, qid)
    );
    CREATE TABLE IF NOT EXISTS pro_seen (
        pro_id INTEGER NOT NULL REFERENCES pros(id) ON DELETE CASCADE,
        pid TEXT NOT NULL,
        day TEXT NOT NULL,
        n INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY (pro_id, day, pid)
    );
    CREATE TABLE IF NOT EXISTS views_daily (
        day TEXT NOT NULL,
        view TEXT NOT NULL,
        n INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY (day, view)
    );
    CREATE TABLE IF NOT EXISTS visitors (
        day TEXT NOT NULL,
        pid TEXT NOT NULL,
        PRIMARY KEY (day, pid)
    );
    PRAGMA user_version = 6;
    SQL);
}

/**
 * v7 : emails automatiques et campagnes d'invitation.
 * - users.opt_tips (conseils, paliers, relances) et users.opt_pro (emails de la page pro, rapport mensuel) ;
 * - auto_log : ce qui a déjà été envoyé (un scénario ne part jamais deux fois pour la même raison) ;
 * - campaigns / campaign_rcpt : invitations à découvrir le défi, envoyées peu à peu par le cron ;
 * - email_optout : adresses qui ne veulent plus aucune invitation (jamais recontactées).
 */
function migrate_v7(PDO $pdo): void
{
    add_column($pdo, 'users', 'opt_tips', 'INTEGER NOT NULL DEFAULT 1');
    add_column($pdo, 'users', 'opt_pro', 'INTEGER NOT NULL DEFAULT 1');
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS auto_log (
        kind TEXT NOT NULL,
        uid INTEGER NOT NULL,
        ref TEXT NOT NULL DEFAULT '',
        sent INTEGER NOT NULL,
        mailed INTEGER NOT NULL DEFAULT 1,
        PRIMARY KEY (kind, uid, ref)
    );
    CREATE INDEX IF NOT EXISTS auto_log_sent ON auto_log(kind, sent);
    CREATE TABLE IF NOT EXISTS campaigns (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        audience TEXT NOT NULL,
        domain TEXT NOT NULL DEFAULT '',
        lang TEXT NOT NULL DEFAULT 'fr',
        subject TEXT NOT NULL,
        note TEXT NOT NULL DEFAULT '',
        sign TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'draft',
        created INTEGER NOT NULL,
        started INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS campaign_rcpt (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        cid INTEGER NOT NULL REFERENCES campaigns(id) ON DELETE CASCADE,
        email TEXT NOT NULL,
        name TEXT NOT NULL DEFAULT '',
        token TEXT NOT NULL UNIQUE,
        status TEXT NOT NULL DEFAULT 'queued',
        sent INTEGER NOT NULL DEFAULT 0,
        clicked INTEGER NOT NULL DEFAULT 0,
        error TEXT NOT NULL DEFAULT '',
        UNIQUE (cid, email)
    );
    CREATE INDEX IF NOT EXISTS campaign_rcpt_q ON campaign_rcpt(status, cid);
    CREATE INDEX IF NOT EXISTS campaign_rcpt_email ON campaign_rcpt(email);
    CREATE TABLE IF NOT EXISTS email_optout (
        email TEXT PRIMARY KEY,
        at INTEGER NOT NULL,
        source TEXT NOT NULL DEFAULT ''
    );
    PRAGMA user_version = 7;
    SQL);
}

/**
 * v8 : « Do You Know Me? » (défis en direct), cercles et profils sociaux (lib/play.php).
 * Tout est additif : aucune table existante n'est modifiée. Heures des jeux en millisecondes
 * (les phases durent quelques secondes), le reste en secondes comme ailleurs.
 * - profiles : pseudo, avatar (motif peint prédéfini, pas d'envoi de fichier), date de naissance
 *   (âge minimal des fonctions sociales, séparation mineurs / majeurs ; jamais affichée), consentements
 *   social_ok / match_ok (0 par défaut) ;
 * - follows / blocks / user_goals / social_reports ;
 * - circles (+ membres, messages) : cercles personnels et cercles Impact (parcours partagé,
 *   regards différents, nouveaux départs, connexions inattendues) ;
 * - games (+ questions, joueurs, réponses, discussion) : machine à états tenue par le serveur.
 */
function migrate_v8(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS profiles (
        uid INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
        handle TEXT UNIQUE,
        bio TEXT NOT NULL DEFAULT '',
        avatar TEXT NOT NULL DEFAULT '',
        birth_date TEXT NOT NULL DEFAULT '',
        social_ok INTEGER NOT NULL DEFAULT 0,
        match_ok INTEGER NOT NULL DEFAULT 0,
        updated INTEGER NOT NULL
    );
    CREATE TABLE IF NOT EXISTS follows (
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        target INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        created INTEGER NOT NULL,
        PRIMARY KEY (uid, target)
    );
    CREATE INDEX IF NOT EXISTS follows_target ON follows(target);
    CREATE TABLE IF NOT EXISTS blocks (
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        target INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        created INTEGER NOT NULL,
        PRIMARY KEY (uid, target)
    );
    CREATE TABLE IF NOT EXISTS user_goals (
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        goal TEXT NOT NULL,
        created INTEGER NOT NULL,
        PRIMARY KEY (uid, goal)
    );
    CREATE TABLE IF NOT EXISTS social_reports (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        kind TEXT NOT NULL,
        ref INTEGER NOT NULL,
        reason TEXT NOT NULL DEFAULT '',
        created INTEGER NOT NULL,
        status TEXT NOT NULL DEFAULT 'open'
    );
    CREATE TABLE IF NOT EXISTS circles (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        kind TEXT NOT NULL,
        owner INTEGER REFERENCES users(id) ON DELETE SET NULL,
        name TEXT NOT NULL DEFAULT '',
        about TEXT NOT NULL DEFAULT '',
        qid INTEGER NOT NULL DEFAULT 0,
        v INTEGER NOT NULL DEFAULT 0,
        goal TEXT NOT NULL DEFAULT '',
        band TEXT NOT NULL DEFAULT '',
        cap INTEGER NOT NULL DEFAULT 0,
        invite TEXT UNIQUE,
        chat INTEGER NOT NULL DEFAULT 1,
        voice INTEGER NOT NULL DEFAULT 0,
        status TEXT NOT NULL DEFAULT 'active',
        created INTEGER NOT NULL,
        archived INTEGER NOT NULL DEFAULT 0
    );
    CREATE INDEX IF NOT EXISTS circles_match ON circles(kind, qid, goal, band, status);
    CREATE INDEX IF NOT EXISTS circles_owner ON circles(owner, kind, status);
    CREATE TABLE IF NOT EXISTS circle_members (
        circle_id INTEGER NOT NULL REFERENCES circles(id) ON DELETE CASCADE,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        role TEXT NOT NULL DEFAULT 'member',
        v INTEGER NOT NULL DEFAULT 0,
        joined INTEGER NOT NULL,
        muted INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY (circle_id, uid)
    );
    CREATE INDEX IF NOT EXISTS circle_members_uid ON circle_members(uid);
    CREATE TABLE IF NOT EXISTS circle_msgs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        circle_id INTEGER NOT NULL REFERENCES circles(id) ON DELETE CASCADE,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        body TEXT NOT NULL,
        at INTEGER NOT NULL,
        hidden INTEGER NOT NULL DEFAULT 0
    );
    CREATE INDEX IF NOT EXISTS circle_msgs_c ON circle_msgs(circle_id, id);
    CREATE TABLE IF NOT EXISTS games (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL UNIQUE,
        host INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        circle_id INTEGER REFERENCES circles(id) ON DELETE SET NULL,
        title TEXT NOT NULL DEFAULT '',
        lang TEXT NOT NULL DEFAULT 'fr',
        visibility TEXT NOT NULL DEFAULT 'link',
        status TEXT NOT NULL DEFAULT 'DRAFT',
        draft TEXT NOT NULL DEFAULT '',
        starts_at INTEGER NOT NULL DEFAULT 0,
        lobby_ms INTEGER NOT NULL DEFAULT 600000,
        max_players INTEGER NOT NULL DEFAULT 50,
        places INTEGER NOT NULL DEFAULT 1,
        read_ms INTEGER NOT NULL DEFAULT 5000,
        answer_ms INTEGER NOT NULL DEFAULT 10000,
        reveal_ms INTEGER NOT NULL DEFAULT 5000,
        pause_ms INTEGER NOT NULL DEFAULT 8000,
        chat_text INTEGER NOT NULL DEFAULT 1,
        chat_voice INTEGER NOT NULL DEFAULT 0,
        ord INTEGER NOT NULL DEFAULT 0,
        phase_start INTEGER NOT NULL DEFAULT 0,
        phase_end INTEGER NOT NULL DEFAULT 0,
        outcome TEXT NOT NULL DEFAULT '',
        host_seen INTEGER NOT NULL DEFAULT 0,
        created INTEGER NOT NULL,
        updated INTEGER NOT NULL
    );
    CREATE INDEX IF NOT EXISTS games_host ON games(host, status);
    CREATE INDEX IF NOT EXISTS games_status ON games(status, starts_at);
    CREATE TABLE IF NOT EXISTS game_questions (
        game_id INTEGER NOT NULL REFERENCES games(id) ON DELETE CASCADE,
        ord INTEGER NOT NULL,
        tie INTEGER NOT NULL DEFAULT 0,
        prompt TEXT NOT NULL,
        options TEXT NOT NULL,
        correct INTEGER NOT NULL,
        PRIMARY KEY (game_id, ord)
    );
    CREATE TABLE IF NOT EXISTS game_players (
        game_id INTEGER NOT NULL REFERENCES games(id) ON DELETE CASCADE,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        status TEXT NOT NULL DEFAULT 'registered',
        out_ord INTEGER NOT NULL DEFAULT 0,
        good INTEGER NOT NULL DEFAULT 0,
        total_ms INTEGER NOT NULL DEFAULT 0,
        muted INTEGER NOT NULL DEFAULT 0,
        joined INTEGER NOT NULL,
        seen INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY (game_id, uid)
    );
    CREATE INDEX IF NOT EXISTS game_players_uid ON game_players(uid);
    CREATE TABLE IF NOT EXISTS game_answers (
        game_id INTEGER NOT NULL REFERENCES games(id) ON DELETE CASCADE,
        ord INTEGER NOT NULL,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        choice INTEGER NOT NULL,
        ms INTEGER NOT NULL,
        at INTEGER NOT NULL,
        PRIMARY KEY (game_id, ord, uid)
    );
    CREATE TABLE IF NOT EXISTS game_chat (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        game_id INTEGER NOT NULL REFERENCES games(id) ON DELETE CASCADE,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        body TEXT NOT NULL,
        at INTEGER NOT NULL,
        hidden INTEGER NOT NULL DEFAULT 0
    );
    CREATE INDEX IF NOT EXISTS game_chat_g ON game_chat(game_id, id);
    PRAGMA user_version = 8;
    SQL);
}

/**
 * v9 : bibliothèque de questions modèles « Between Us » / « Do You Know Me? » (docs/impact-2.2.0-spec.md
 * § 6). Un modèle (lib_templates, identifiant stable K01…G50) porte une ou plusieurs versions traduites
 * (lib_versions : une session figera plus tard l'identifiant de version qu'elle a servi, jamais modifié
 * après coup) et chaque version ses options (lib_options, identifiant stable 1..6/positive…, jamais la
 * chaîne traduite). lib_packs/lib_pack_items : compositions prêtes (5/10/20, dix thèmes du collectif).
 * `origin` distingue le contenu importé (« seed ») d'une modification admin, pour que le réimport ne
 * l'écrase jamais (impact_seed_library, appelée ci-dessous puis par l'action admin mod_lib_reimport).
 */
function migrate_v9(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS lib_templates (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        stable_id TEXT NOT NULL UNIQUE,
        mode TEXT NOT NULL,
        type TEXT NOT NULL,
        theme TEXT NOT NULL DEFAULT '',
        sensitivity TEXT NOT NULL DEFAULT 'low',
        min_age INTEGER NOT NULL DEFAULT 16,
        relations TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'published',
        origin TEXT NOT NULL DEFAULT 'seed',
        created INTEGER NOT NULL,
        updated INTEGER NOT NULL
    );
    CREATE INDEX IF NOT EXISTS lib_templates_mode ON lib_templates(mode, status);
    CREATE TABLE IF NOT EXISTS lib_versions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        template_id INTEGER NOT NULL REFERENCES lib_templates(id) ON DELETE CASCADE,
        version INTEGER NOT NULL,
        text_fr TEXT NOT NULL DEFAULT '',
        text_ar TEXT NOT NULL DEFAULT '',
        text_en TEXT NOT NULL DEFAULT '',
        origin TEXT NOT NULL DEFAULT 'seed',
        created INTEGER NOT NULL,
        UNIQUE (template_id, version)
    );
    CREATE INDEX IF NOT EXISTS lib_versions_template ON lib_versions(template_id, version);
    CREATE TABLE IF NOT EXISTS lib_options (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        version_id INTEGER NOT NULL REFERENCES lib_versions(id) ON DELETE CASCADE,
        option_key TEXT NOT NULL,
        ord INTEGER NOT NULL DEFAULT 0,
        text_fr TEXT NOT NULL DEFAULT '',
        text_ar TEXT NOT NULL DEFAULT '',
        text_en TEXT NOT NULL DEFAULT '',
        UNIQUE (version_id, option_key)
    );
    CREATE TABLE IF NOT EXISTS lib_packs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        mode TEXT NOT NULL,
        size INTEGER NOT NULL,
        name_fr TEXT NOT NULL DEFAULT '',
        name_ar TEXT NOT NULL DEFAULT '',
        name_en TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'published',
        origin TEXT NOT NULL DEFAULT 'seed',
        created INTEGER NOT NULL
    );
    CREATE TABLE IF NOT EXISTS lib_pack_items (
        pack_id INTEGER NOT NULL REFERENCES lib_packs(id) ON DELETE CASCADE,
        ord INTEGER NOT NULL,
        template_id INTEGER NOT NULL REFERENCES lib_templates(id) ON DELETE CASCADE,
        PRIMARY KEY (pack_id, ord)
    );
    CREATE INDEX IF NOT EXISTS lib_pack_items_template ON lib_pack_items(template_id);
    PRAGMA user_version = 9;
    SQL);
    impact_seed_library($pdo);
}

/**
 * v10 : moteur « Between Us » (docs/impact-2.2.0-spec.md § 2-3) — invitations, sessions à deux, réponses.
 * Un compte invité (users.guest = 1) est un compte users ordinaire sans mot de passe ni email réel (pseudonyme
 * du navigateur) : réutilise sessions, current_user(), start_session() tels quels (spec § 9 « réutiliser les
 * modules existants »). duo_participants fixe les deux comptes distincts (rôles A/B, UNIQUE sur le uid :
 * impossible de jouer contre soi-même). duo_questions fige templates/version au lancement (instantané
 * versionné, § 2) ; une édition ultérieure de la bibliothèque n'altère jamais une session commencée.
 * duo_answers n'a ni colonne « révélé » ni jointure dénormalisée : la révélation (les deux rôles ont verrouillé
 * une réponse pour ce rang) est toujours calculée à la lecture (duo_reveal_ready), jamais mémorisée, pour qu'il
 * ne soit pas possible de la faire fuiter par un état incohérent.
 */
function migrate_v10(PDO $pdo): void
{
    add_column($pdo, 'users', 'guest', 'INTEGER NOT NULL DEFAULT 0');
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS duo_sessions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL UNIQUE,
        host_uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        mode TEXT NOT NULL,
        play_mode TEXT NOT NULL,
        relation TEXT NOT NULL DEFAULT '',
        lang TEXT NOT NULL DEFAULT 'fr',
        status TEXT NOT NULL DEFAULT 'draft',
        created INTEGER NOT NULL,
        updated INTEGER NOT NULL,
        started_at INTEGER NOT NULL DEFAULT 0,
        ended_at INTEGER NOT NULL DEFAULT 0
    );
    CREATE INDEX IF NOT EXISTS duo_sessions_host ON duo_sessions(host_uid, status);
    CREATE TABLE IF NOT EXISTS duo_participants (
        session_id INTEGER NOT NULL REFERENCES duo_sessions(id) ON DELETE CASCADE,
        role TEXT NOT NULL,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        joined INTEGER NOT NULL,
        last_seen INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY (session_id, role),
        UNIQUE (session_id, uid)
    );
    CREATE INDEX IF NOT EXISTS duo_participants_uid ON duo_participants(uid);
    CREATE TABLE IF NOT EXISTS duo_invites (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        session_id INTEGER NOT NULL REFERENCES duo_sessions(id) ON DELETE CASCADE,
        kind TEXT NOT NULL,
        token_hash TEXT UNIQUE,
        target_uid INTEGER REFERENCES users(id) ON DELETE CASCADE,
        status TEXT NOT NULL DEFAULT 'pending',
        expires_at INTEGER NOT NULL,
        attempts INTEGER NOT NULL DEFAULT 0,
        created INTEGER NOT NULL,
        used_at INTEGER NOT NULL DEFAULT 0
    );
    CREATE INDEX IF NOT EXISTS duo_invites_session ON duo_invites(session_id, status);
    CREATE INDEX IF NOT EXISTS duo_invites_target ON duo_invites(target_uid, status);
    CREATE TABLE IF NOT EXISTS duo_questions (
        session_id INTEGER NOT NULL REFERENCES duo_sessions(id) ON DELETE CASCADE,
        ord INTEGER NOT NULL,
        template_id INTEGER NOT NULL REFERENCES lib_templates(id),
        version_id INTEGER NOT NULL REFERENCES lib_versions(id),
        PRIMARY KEY (session_id, ord)
    );
    CREATE TABLE IF NOT EXISTS duo_answers (
        session_id INTEGER NOT NULL REFERENCES duo_sessions(id) ON DELETE CASCADE,
        ord INTEGER NOT NULL,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        kind TEXT NOT NULL DEFAULT 'answer',
        option_key TEXT NOT NULL DEFAULT '',
        text TEXT NOT NULL DEFAULT '',
        share TEXT NOT NULL DEFAULT 'shared',
        locked INTEGER NOT NULL DEFAULT 0,
        created INTEGER NOT NULL,
        updated INTEGER NOT NULL,
        PRIMARY KEY (session_id, ord, uid, kind)
    );
    CREATE INDEX IF NOT EXISTS duo_answers_session ON duo_answers(session_id, ord);
    PRAGMA user_version = 10;
    SQL);
}

/**
 * « Our Impact » (docs/impact-2.2.0-spec.md § 4) : espace privé permanent pour deux comptes, créé
 * uniquement après accord distinct des deux (jamais automatique). member_lo/member_hi = les deux uid
 * triés (min/max) : une seule paire, pas de doublon de sens ; l'index unique partiel n'autorise qu'un
 * espace « proposed » ou « active » par paire à la fois (un nouveau peut être proposé après fermeture).
 */
function migrate_v11(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS ourimpact_spaces (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        member_lo INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        member_hi INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        proposed_by INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        source_session_id INTEGER REFERENCES duo_sessions(id),
        relation TEXT NOT NULL DEFAULT '',
        lang TEXT NOT NULL DEFAULT 'fr',
        status TEXT NOT NULL DEFAULT 'proposed',
        daily_question_a INTEGER NOT NULL DEFAULT 0,
        daily_question_b INTEGER NOT NULL DEFAULT 0,
        weekly_challenge_a INTEGER NOT NULL DEFAULT 0,
        weekly_challenge_b INTEGER NOT NULL DEFAULT 0,
        created INTEGER NOT NULL,
        updated INTEGER NOT NULL,
        accepted_at INTEGER NOT NULL DEFAULT 0,
        closed_at INTEGER NOT NULL DEFAULT 0,
        closed_by INTEGER NOT NULL DEFAULT 0,
        close_reason TEXT NOT NULL DEFAULT ''
    );
    CREATE UNIQUE INDEX IF NOT EXISTS ourimpact_spaces_pair_open ON ourimpact_spaces(member_lo, member_hi) WHERE status IN ('proposed', 'active');
    CREATE INDEX IF NOT EXISTS ourimpact_spaces_lo ON ourimpact_spaces(member_lo, status);
    CREATE INDEX IF NOT EXISTS ourimpact_spaces_hi ON ourimpact_spaces(member_hi, status);
    CREATE TABLE IF NOT EXISTS ourimpact_memories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        space_id INTEGER NOT NULL REFERENCES ourimpact_spaces(id) ON DELETE CASCADE,
        author_uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        title TEXT NOT NULL DEFAULT '',
        memory_date TEXT NOT NULL DEFAULT '',
        text TEXT NOT NULL DEFAULT '',
        created INTEGER NOT NULL,
        updated INTEGER NOT NULL
    );
    CREATE INDEX IF NOT EXISTS ourimpact_memories_space ON ourimpact_memories(space_id, created);
    CREATE TABLE IF NOT EXISTS ourimpact_goals (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        space_id INTEGER NOT NULL REFERENCES ourimpact_spaces(id) ON DELETE CASCADE,
        title TEXT NOT NULL DEFAULT '',
        target_date TEXT NOT NULL DEFAULT '',
        created_by INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        status TEXT NOT NULL DEFAULT 'active',
        done_lo INTEGER NOT NULL DEFAULT 0,
        done_hi INTEGER NOT NULL DEFAULT 0,
        created INTEGER NOT NULL,
        updated INTEGER NOT NULL
    );
    CREATE INDEX IF NOT EXISTS ourimpact_goals_space ON ourimpact_goals(space_id, status);
    CREATE TABLE IF NOT EXISTS ourimpact_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        space_id INTEGER NOT NULL REFERENCES ourimpact_spaces(id) ON DELETE CASCADE,
        sender_uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        text TEXT NOT NULL DEFAULT '',
        created INTEGER NOT NULL,
        deleted INTEGER NOT NULL DEFAULT 0,
        deleted_at INTEGER NOT NULL DEFAULT 0
    );
    CREATE INDEX IF NOT EXISTS ourimpact_messages_space ON ourimpact_messages(space_id, id);
    CREATE TABLE IF NOT EXISTS ourimpact_prompts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        space_id INTEGER NOT NULL REFERENCES ourimpact_spaces(id) ON DELETE CASCADE,
        kind TEXT NOT NULL,
        period_key TEXT NOT NULL,
        template_id INTEGER NOT NULL REFERENCES lib_templates(id),
        version_id INTEGER NOT NULL REFERENCES lib_versions(id),
        created INTEGER NOT NULL,
        UNIQUE (space_id, kind, period_key)
    );
    CREATE TABLE IF NOT EXISTS ourimpact_prompt_answers (
        prompt_id INTEGER NOT NULL REFERENCES ourimpact_prompts(id) ON DELETE CASCADE,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        option_key TEXT NOT NULL DEFAULT '',
        text TEXT NOT NULL DEFAULT '',
        locked INTEGER NOT NULL DEFAULT 0,
        created INTEGER NOT NULL,
        updated INTEGER NOT NULL,
        PRIMARY KEY (prompt_id, uid)
    );
    PRAGMA user_version = 11;
    SQL);
}

/**
 * v12 : centre de notifications (2.2.0, § 8 — lib/notify.php). « ref » ne stocke jamais de contenu privé
 * (réponse, message) : seulement des identifiants et un nom d'affichage déjà public, rendu en ar/fr/en à
 * la lecture. notify_mute (type coupé) et notify_prefs (horaires silencieux) par personne.
 */
function migrate_v12(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS notifications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        kind TEXT NOT NULL,
        ref TEXT NOT NULL DEFAULT '{}',
        dedupe_key TEXT NOT NULL,
        created INTEGER NOT NULL,
        read_at INTEGER NOT NULL DEFAULT 0
    );
    CREATE UNIQUE INDEX IF NOT EXISTS notifications_dedupe ON notifications(uid, dedupe_key);
    CREATE INDEX IF NOT EXISTS notifications_uid ON notifications(uid, created);
    CREATE TABLE IF NOT EXISTS notify_mute (
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        kind TEXT NOT NULL,
        PRIMARY KEY (uid, kind)
    );
    CREATE TABLE IF NOT EXISTS notify_prefs (
        uid INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
        quiet_start INTEGER NOT NULL DEFAULT -1,
        quiet_end INTEGER NOT NULL DEFAULT -1,
        updated INTEGER NOT NULL
    );
    PRAGMA user_version = 12;
    SQL);
}

/**
 * v13 : statut par version de bibliothèque (docs/impact-2.2.0-spec.md § 6 « statut draft/published/
 * archived »). `lib_templates`/`lib_packs` l'ont déjà ; `lib_versions` ne l'avait pas encore — chaque
 * version insérée (seed ou future édition admin) sera désormais `published` par défaut, pour ne rien
 * casser tant que l'admin ne crée pas de brouillon. `lib_latest_version()` (library.php) et les deux
 * mêmes requêtes dupliquées pour l'isolation (duo.php, ourimpact.php) ignorent désormais toute version qui
 * n'est pas `published` quand elles choisissent la dernière version à proposer pour une NOUVELLE session ;
 * une session déjà commencée continue de lire sa version figée par id, quel que soit son statut courant
 * (préservation des versions historiques, § 6 « versions et snapshots immuables en session »).
 */
function migrate_v13(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    ALTER TABLE lib_versions ADD COLUMN status TEXT NOT NULL DEFAULT 'published';
    PRAGMA user_version = 13;
    SQL);
}

/**
 * v14 : anti-rejeu de « Se connecter avec Google » (site et application Android). Chaque jeton
 * d'identité accepté est noté (empreinte SHA-256, jamais le jeton) jusqu'à son expiration : le même
 * jeton présenté une seconde fois est refusé. Table nouvelle, aucune donnée existante touchée.
 */
function migrate_v14(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS google_seen (
        h TEXT PRIMARY KEY,
        exp INTEGER NOT NULL
    );
    CREATE INDEX IF NOT EXISTS google_seen_exp ON google_seen(exp);
    PRAGMA user_version = 14;
    SQL);
}

/**
 * v15 (2.3.0) — Do You Know Me? simplifié, additif et réversible (aucune donnée existante modifiée) :
 *   circles.themes : thèmes de questions autorisés par le propriétaire du cercle (JSON, vide = tous) ;
 *   games.kind : 'live' (moteur actuel, valeur par défaut de toutes les parties existantes) ou 'quick' ;
 *   dykm_used : modèles déjà utilisés par un cercle (c:<id>) ou un hôte hors cercle (h:<uid>), jamais
 *     reproposés automatiquement ; quick_results : une participation par personne à un défi Quick.
 * Retour arrière : l'ancien code ignore ces colonnes et tables (voir docs/impact-2.3.0-deploiement.md).
 */
function migrate_v15(PDO $pdo): void
{
    add_column($pdo, 'circles', 'themes', "TEXT NOT NULL DEFAULT ''");
    add_column($pdo, 'games', 'kind', "TEXT NOT NULL DEFAULT 'live'");
    // Between Us : 1 = questions déjà jouées par les deux mêmes personnes remplacées à l'acceptation
    // (sessions créées depuis un pack à partir de 2.3.0 ; 0 pour toutes les sessions existantes, jamais modifiées).
    add_column($pdo, 'duo_sessions', 'no_repeat', 'INTEGER NOT NULL DEFAULT 0');
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS dykm_used (
        scope TEXT NOT NULL,
        stable_id TEXT NOT NULL,
        game_id INTEGER NOT NULL,
        used INTEGER NOT NULL,
        PRIMARY KEY (scope, stable_id)
    );
    CREATE TABLE IF NOT EXISTS quick_results (
        game_id INTEGER NOT NULL,
        uid INTEGER NOT NULL,
        choices TEXT NOT NULL,
        good INTEGER NOT NULL DEFAULT 0,
        total INTEGER NOT NULL DEFAULT 0,
        ms INTEGER NOT NULL DEFAULT 0,
        submitted INTEGER NOT NULL,
        PRIMARY KEY (game_id, uid)
    );
    CREATE INDEX IF NOT EXISTS quick_results_rank ON quick_results(game_id, good DESC, ms);
    PRAGMA user_version = 15;
    SQL);
}

/**
 * v16 (2.4.0) — Between Us « parcours synchronisé », additif et réversible (aucune donnée existante modifiée) :
 *   duo_sessions.flow : 0 = parcours historique (chacun avance à son rythme : toutes les sessions existantes) ;
 *     1 = parcours synchronisé (rang commun, révélation, puis « prêt » des deux avant le rang suivant) ;
 *   duo_sessions.cur_ord : rang courant commun, seule autorité pour le flow 1 (0 = pas encore commencé) ;
 *   duo_ready : « je suis prêt à continuer », par personne et par rang (flow 1) ;
 *   duo_reactions : une réaction facultative par personne et par rang révélé, visible du seul binôme ;
 *   duo_participants.typing_ord / typing_until : indicateur de saisie éphémère (jamais de texte ni de longueur) ;
 *     duo_participants.last_seen (colonne v10 jamais écrite jusqu'ici) : dernière présence au premier plan.
 * Retour arrière : l'ancien code ignore ces colonnes et tables ; une session flow 1 y redevient un parcours
 * historique (chacun à son rythme), sans perte de réponse ni révélation anticipée (duo_reveal_ready inchangée).
 */
function migrate_v16(PDO $pdo): void
{
    add_column($pdo, 'duo_sessions', 'flow', 'INTEGER NOT NULL DEFAULT 0');
    add_column($pdo, 'duo_sessions', 'cur_ord', 'INTEGER NOT NULL DEFAULT 0');
    add_column($pdo, 'duo_participants', 'typing_ord', 'INTEGER NOT NULL DEFAULT 0');
    add_column($pdo, 'duo_participants', 'typing_until', 'INTEGER NOT NULL DEFAULT 0');
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS duo_ready (
        session_id INTEGER NOT NULL REFERENCES duo_sessions(id) ON DELETE CASCADE,
        ord INTEGER NOT NULL,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        at INTEGER NOT NULL,
        PRIMARY KEY (session_id, ord, uid)
    );
    CREATE TABLE IF NOT EXISTS duo_reactions (
        session_id INTEGER NOT NULL REFERENCES duo_sessions(id) ON DELETE CASCADE,
        ord INTEGER NOT NULL,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        emoji TEXT NOT NULL,
        at INTEGER NOT NULL,
        PRIMARY KEY (session_id, ord, uid)
    );
    PRAGMA user_version = 16;
    SQL);
}

/** v17: bounded profile photos and private voice notes, additive; data cascades with its owner/scope. */
function migrate_v17(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS profile_photos (
        uid INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
        photo_key TEXT NOT NULL UNIQUE,
        jpeg BLOB NOT NULL,
        updated INTEGER NOT NULL
    );
    CREATE TABLE IF NOT EXISTS voice_notes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        circle_id INTEGER REFERENCES circles(id) ON DELETE CASCADE,
        duo_id INTEGER REFERENCES duo_sessions(id) ON DELETE CASCADE,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        nonce TEXT NOT NULL,
        wav BLOB NOT NULL,
        duration_ms INTEGER NOT NULL,
        created INTEGER NOT NULL,
        CHECK ((circle_id IS NULL) <> (duo_id IS NULL)),
        UNIQUE (uid, nonce)
    );
    CREATE INDEX IF NOT EXISTS voice_circle ON voice_notes(circle_id,id);
    CREATE INDEX IF NOT EXISTS voice_duo ON voice_notes(duo_id,id);
    PRAGMA user_version = 17;
    SQL);
}

/**
 * 2.5.1 — suppression douce (jamais de DELETE) : `deleted` = horodatage de la suppression « pour tout le
 * monde » décidée par le propriétaire (cercle personnel, défi, parcours Between Us) ; 0 = visible.
 * `user_hidden` : ce qu'un membre a retiré de SON historique seulement (défi ou parcours terminé).
 * `duo_msgs` : conversation texte d'un parcours Between Us, séparée des réponses (jamais une réponse) ;
 * `duo_participants.chat_seen` : dernier passage dans la conversation (ms), pour les non-lus.
 * Additif : l'ancien code (2.5.0) ignore ces colonnes ; en cas de retour arrière, les éléments supprimés
 * réapparaissent simplement (aucune donnée perdue).
 */
function migrate_v18(PDO $pdo): void
{
    add_column($pdo, 'circles', 'deleted', 'INTEGER NOT NULL DEFAULT 0');
    add_column($pdo, 'games', 'deleted', 'INTEGER NOT NULL DEFAULT 0');
    add_column($pdo, 'duo_sessions', 'deleted', 'INTEGER NOT NULL DEFAULT 0');
    add_column($pdo, 'duo_participants', 'chat_seen', 'INTEGER NOT NULL DEFAULT 0');
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS user_hidden (
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        kind TEXT NOT NULL CHECK (kind IN ('game', 'duo')),
        ref INTEGER NOT NULL,
        at INTEGER NOT NULL,
        PRIMARY KEY (uid, kind, ref)
    );
    CREATE TABLE IF NOT EXISTS duo_msgs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        session_id INTEGER NOT NULL REFERENCES duo_sessions(id) ON DELETE CASCADE,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        nonce TEXT NOT NULL,
        body TEXT NOT NULL,
        at INTEGER NOT NULL,
        UNIQUE (uid, nonce)
    );
    CREATE INDEX IF NOT EXISTS duo_msgs_session ON duo_msgs(session_id, id);
    PRAGMA user_version = 18;
    SQL);
}

function migrate_v20(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS bay_rooms (
        id INTEGER PRIMARY KEY AUTOINCREMENT, owner INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        code TEXT NOT NULL UNIQUE, mode TEXT NOT NULL, band TEXT NOT NULL, questions TEXT NOT NULL,
        expires INTEGER NOT NULL, phase TEXT NOT NULL DEFAULT 'lobby', ord INTEGER NOT NULL DEFAULT 0,
        target INTEGER NOT NULL DEFAULT 0, since INTEGER NOT NULL DEFAULT 0);
        CREATE INDEX IF NOT EXISTS bay_expiry ON bay_rooms(expires);
        CREATE TABLE IF NOT EXISTS bay_members (
        seq INTEGER PRIMARY KEY AUTOINCREMENT, room INTEGER NOT NULL REFERENCES bay_rooms(id) ON DELETE CASCADE,
        uid INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, choice TEXT, UNIQUE(room,uid));
        CREATE INDEX IF NOT EXISTS bay_by_user ON bay_members(uid);
        PRAGMA user_version = 20;");
}

/** v21: global user blocks for story conversations and device-scoped blocks for guests.
 * Allow a guest to report the author of public content without fabricating an account. */
function migrate_v21(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 21) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS story_guest_blocks (
                device_hash TEXT NOT NULL, target INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                created INTEGER NOT NULL, PRIMARY KEY(device_hash,target));
                CREATE INDEX IF NOT EXISTS story_guest_blocks_target ON story_guest_blocks(target);
                INSERT OR IGNORE INTO blocks(uid,target,created)
                    SELECT blocked, CASE WHEN blocked=owner THEN guest ELSE owner END, updated
                    FROM threads WHERE blocked IN (owner,guest) AND owner != guest;
                DELETE FROM follows WHERE EXISTS (
                    SELECT 1 FROM blocks b WHERE (b.uid=follows.uid AND b.target=follows.target)
                        OR (b.uid=follows.target AND b.target=follows.uid));
                UPDATE threads SET blocked=0 WHERE blocked != 0;
                ALTER TABLE social_reports RENAME TO social_reports_v20;
                CREATE TABLE social_reports (
                    id INTEGER PRIMARY KEY AUTOINCREMENT, uid INTEGER REFERENCES users(id) ON DELETE CASCADE,
                    kind TEXT NOT NULL, ref INTEGER NOT NULL, reason TEXT NOT NULL DEFAULT '',
                    created INTEGER NOT NULL, status TEXT NOT NULL DEFAULT 'open');
                INSERT INTO social_reports(id,uid,kind,ref,reason,created,status)
                    SELECT id,uid,kind,ref,reason,created,status FROM social_reports_v20;
                DROP TABLE social_reports_v20;
                PRAGMA user_version = 21;");
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
}

/** v19: explicit host opt-in for duo voice; existing conversations start disabled. */
function migrate_v19(PDO $pdo): void
{
    add_column($pdo, 'duo_sessions', 'voice_enabled', 'INTEGER NOT NULL DEFAULT 0');
    $pdo->exec('CREATE INDEX IF NOT EXISTS duo_msgs_receipts ON duo_msgs(session_id,uid,at)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS voice_duo_receipts ON voice_notes(duo_id,uid,created)');
    $pdo->exec('PRAGMA user_version = 19');
}

/** Plages d'identifiants des dix packs thématiques du collectif (cahier des charges, BANQUE 3/3). */
const LIB_GROUP_THEMES = [
    [1, 5, 'daily', 'Quotidien', 'اليوميات', 'Daily life'],
    [6, 10, 'creative', 'Créativité et loisirs', 'الإبداع والهوايات', 'Creativity & hobbies'],
    [11, 15, 'travel', 'Voyage', 'السفر', 'Travel'],
    [16, 20, 'projects', 'Projets', 'المشاريع', 'Projects'],
    [21, 25, 'close-ones', 'Proches', 'المقربون', 'Close ones'],
    [26, 30, 'aesthetics', 'Esthétique', 'الجمال', 'Aesthetics'],
    [31, 35, 'activities', 'Activités', 'الأنشطة', 'Activities'],
    [36, 40, 'culture', 'Culture', 'الثقافة', 'Culture'],
    [41, 45, 'community', 'Communauté', 'المجتمع', 'Community'],
    [46, 50, 'memories-future', 'Souvenirs et avenir', 'الذكريات والمستقبل', 'Memories & future'],
];

/** Thème des modèles collectifs par plage d'identifiant ; les modèles duo restent sans thème imposé (admin). */
function lib_seed_theme(string $stableId): string
{
    if ($stableId === '' || $stableId[0] !== 'G') return '';
    $n = (int) substr($stableId, 1);
    foreach (LIB_GROUP_THEMES as [$from, $to, $slug]) {
        if ($n >= $from && $n <= $to) return $slug;
    }
    return '';
}

/** Sensibilité par défaut par expérience (cahier des charges § 3, § 6) ; modifiable ensuite par l'admin. */
function lib_seed_sensitivity(string $mode): string
{
    return match ($mode) {
        'do_you_remember', 'things_i_never_told_you', 'our_impact_on_each_other' => 'medium',
        default => 'low', // how_well_do_you_know_me, what_connects_us, do_you_know_me_group
    };
}

/**
 * Importe la bibliothèque de 150 modèles (impact/lib/data/impact-2.2.0-questions.json, voir son README)
 * dans lib_templates/lib_versions/lib_options, puis compose les packs de départ (lib_seed_packs).
 * Idempotent et rappelable (action admin mod_lib_reimport) : un modèle, une version ou un pack déjà
 * présents (par identifiant stable) ne sont jamais réécrits — une version dont l'origine est « admin »
 * n'est donc jamais perdue par un réimport.
 */
function impact_seed_library(PDO $pdo): array
{
    $path = __DIR__ . '/data/impact-2.2.0-questions.json';
    if (!is_file($path)) {
        throw new RuntimeException('Bibliothèque de questions introuvable : ' . $path);
    }
    $data = json_decode((string) file_get_contents($path), true);
    if (!is_array($data) || empty($data['questions'])) {
        throw new RuntimeException('Bibliothèque de questions illisible : ' . $path);
    }

    $now = time();
    $stats = ['templates' => 0, 'versions' => 0, 'options' => 0, 'packs' => 0];
    $byMode = [];

    $findTemplate = $pdo->prepare('SELECT id FROM lib_templates WHERE stable_id = ?');
    $insTemplate  = $pdo->prepare('INSERT INTO lib_templates (stable_id, mode, type, theme, sensitivity, min_age, status, origin, created, updated) VALUES (?, ?, ?, ?, ?, 16, ?, ?, ?, ?)');
    $findVersion  = $pdo->prepare('SELECT id FROM lib_versions WHERE template_id = ? AND version = ?');
    $insVersion   = $pdo->prepare('INSERT INTO lib_versions (template_id, version, text_fr, text_ar, text_en, origin, created) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $insOption    = $pdo->prepare('INSERT INTO lib_options (version_id, option_key, ord, text_fr, text_ar, text_en) VALUES (?, ?, ?, ?, ?, ?)');

    foreach ($data['questions'] as $q) {
        $stableId = (string) $q['id'];
        $mode = (string) $q['mode'];
        $byMode[$mode][] = $stableId;

        $findTemplate->execute([$stableId]);
        $templateId = (int) $findTemplate->fetchColumn();
        if (!$templateId) {
            $insTemplate->execute([
                $stableId, $mode, (string) $q['type'], lib_seed_theme($stableId),
                lib_seed_sensitivity($mode), 'published', 'seed', $now, $now,
            ]);
            $templateId = (int) $pdo->lastInsertId();
            $stats['templates']++;
        }

        $version = (int) ($q['version'] ?? 1);
        $findVersion->execute([$templateId, $version]);
        $versionId = (int) $findVersion->fetchColumn();
        if ($versionId) continue; // modèle (et version) déjà importés, jamais réécrits

        $t = (array) $q['text'];
        $insVersion->execute([$templateId, $version, (string) ($t['fr'] ?? ''), (string) ($t['ar'] ?? ''), (string) ($t['en'] ?? ''), 'seed', $now]);
        $versionId = (int) $pdo->lastInsertId();
        $stats['versions']++;

        // « impact » (catégorie positive/négative/neutre/mixte, § 2) : les options sont un catalogue
        // partagé par toutes les questions de ce type (impactOptions), jamais répétées par question.
        $opts = (array) ($q['options'] ?? []);
        if ((string) $q['type'] === 'impact' && !$opts) $opts = (array) ($data['impactOptions'] ?? []);
        $ord = 0;
        foreach ($opts as $opt) {
            $ot = (array) $opt['text'];
            $insOption->execute([$versionId, (string) $opt['id'], $ord++, (string) ($ot['fr'] ?? ''), (string) ($ot['ar'] ?? ''), (string) ($ot['en'] ?? '')]);
            $stats['options']++;
        }
    }

    $stats['packs'] = lib_seed_packs($pdo, $byMode, $now);
    return $stats;
}

/** Packs de départ 5/10/20 par expérience à deux, et dix packs thématiques de 5 pour le collectif (§ 6). */
function lib_seed_packs(PDO $pdo, array $byMode, int $now): int
{
    $findPack = $pdo->prepare('SELECT id FROM lib_packs WHERE slug = ?');
    $insPack  = $pdo->prepare('INSERT INTO lib_packs (slug, mode, size, name_fr, name_ar, name_en, status, origin, created) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $insItem  = $pdo->prepare('INSERT INTO lib_pack_items (pack_id, ord, template_id) VALUES (?, ?, ?)');
    $findTpl  = $pdo->prepare('SELECT id FROM lib_templates WHERE stable_id = ?');
    $created  = 0;

    $makePack = function (string $slug, string $mode, array $stableIds, array $name) use ($pdo, $findPack, $insPack, $insItem, $findTpl, $now, &$created) {
        $findPack->execute([$slug]);
        if ($findPack->fetchColumn()) return;
        $insPack->execute([$slug, $mode, count($stableIds), $name['fr'], $name['ar'], $name['en'], 'published', 'seed', $now]);
        $packId = (int) $pdo->lastInsertId();
        $ord = 0;
        foreach ($stableIds as $sid) {
            $findTpl->execute([$sid]);
            $tid = (int) $findTpl->fetchColumn();
            if ($tid) $insItem->execute([$packId, $ord++, $tid]);
        }
        $created++;
    };

    $duoNames = [
        'how_well_do_you_know_me'  => ['fr' => 'À quel point me connais-tu ?', 'ar' => 'واش تعرفني مليح؟', 'en' => 'How Well Do You Know Me?'],
        'what_connects_us'         => ['fr' => 'Ce qui nous rapproche', 'ar' => 'واش يجمعنا؟', 'en' => 'What Connects Us?'],
        'do_you_remember'          => ['fr' => 'Tu te souviens ?', 'ar' => 'تتفكر؟', 'en' => 'Do You Remember?'],
        'things_i_never_told_you'  => ['fr' => "Ce que je ne t'ai jamais dit", 'ar' => 'حوايج ما قلتهمش ليك', 'en' => 'Things I Never Told You'],
        'our_impact_on_each_other' => ['fr' => "Notre impact l'un sur l'autre", 'ar' => 'أثرنا على بعضنا', 'en' => 'Our Impact on Each Other'],
    ];
    foreach ($duoNames as $mode => $name) {
        $ids = $byMode[$mode] ?? [];
        sort($ids);
        foreach ([5, 10, 20] as $size) {
            if (count($ids) < $size) continue;
            $makePack("$mode-$size", $mode, array_slice($ids, 0, $size), [
                'fr' => $name['fr'] . ' — ' . $size . ' questions', 'ar' => $name['ar'], 'en' => $name['en'] . ' — ' . $size . ' questions',
            ]);
        }
    }

    foreach (LIB_GROUP_THEMES as [$from, $to, $slug, $fr, $ar, $en]) {
        $ids = [];
        for ($n = $from; $n <= $to; $n++) $ids[] = 'G' . str_pad((string) $n, 2, '0', STR_PAD_LEFT);
        $makePack('do_you_know_me_group-' . $slug, 'do_you_know_me_group', $ids, ['fr' => $fr, 'ar' => $ar, 'en' => $en]);
    }
    return $created;
}
