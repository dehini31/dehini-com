<?php
/**
 * Comptes et sessions.
 *  - Équipe du laboratoire (/admin) : rôles « admin » (tout) et « reception » (rendez-vous).
 *    Le tout premier compte admin se crée avec le code d'installation écrit dans le dossier des
 *    données (setup-code.txt, lisible seulement dans le gestionnaire de fichiers du cPanel).
 *  - Médecins et cliniques (/espace-pro) : inscription, puis validation par le laboratoire.
 * Les droits sont toujours vérifiés ici, côté serveur ; l'interface ne fait que masquer.
 */
declare(strict_types=1);

const STAFF_SESSION = 'ef_staff';
const PRO_SESSION = 'ef_pro';
const SESSION_MAX_AGE = 24 * 3600;   // durée maximale d'une session
const SESSION_IDLE = 8 * 3600;       // déconnexion après 8 h sans activité
const PASS_MIN = 8;

const ROLE_RIGHTS = [
    'admin'     => ['appointments', 'pros', 'team', 'blog', 'settings'],
    'reception' => ['appointments'],
];
const ROLE_LABELS = ['admin' => 'Administrateur', 'reception' => 'Accueil / secrétariat'];

/** Hash factice : garde un temps de réponse constant quand le compte n'existe pas. */
const DUMMY_HASH = '$2y$10$0s2STciRPWyWxWDV2zUA.eMq9h6E0/9xwZsJt4IRmblZMKLr.QRAq';

/** Ouvre la session nommée ; les fichiers de session vivent dans le dossier des données (hors public_html). */
function ef_session(string $name, string $samesite): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (session_name() === $name) return;
        session_write_close();
    }
    $dir = EF_DATA_DIR . '/sessions';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    if (is_dir($dir) && is_writable($dir)) {
        session_save_path($dir);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        ini_set('session.gc_maxlifetime', (string) SESSION_MAX_AGE);
    }
    session_name($name);
    session_set_cookie_params([
        'lifetime' => 0, 'path' => base_path() . '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => $samesite,
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function session_destroy_named(string $name, string $samesite): void
{
    ef_session($name, $samesite);
    $_SESSION = [];
    setcookie($name, '', ['expires' => time() - 3600, 'path' => base_path() . '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => $samesite]);
    session_destroy();
}

function password_ok(string $p): bool
{
    return mb_strlen($p) >= PASS_MIN && strlen($p) <= 200;
}

/** Mot de passe temporaire lisible (remis par l'admin). */
function temp_password(): string
{
    $alpha = 'abcdefghjkmnpqrstuvwxyz23456789';
    $s = '';
    for ($i = 0; $i < 12; $i++) $s .= $alpha[random_int(0, strlen($alpha) - 1)];
    return substr($s, 0, 4) . '-' . substr($s, 4, 4) . '-' . substr($s, 8, 4);
}

/* =============================================================== équipe (admin) */

function staff_count(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM staff')->fetchColumn();
}

/** Aucun compte admin : l'installation est ouverte (avec le code du fichier setup-code.txt). */
function setup_needed(): bool
{
    return staff_count() === 0;
}

function setup_code_file(): string
{
    return EF_DATA_DIR . '/setup-code.txt';
}

/** Crée (une fois) le code d'installation dans le dossier des données et le retourne. */
function setup_code(): string
{
    $f = setup_code_file();
    $c = is_file($f) ? trim((string) @file_get_contents($f)) : '';
    if (!preg_match('/^[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $c)) {
        $alpha = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $c = '';
        for ($i = 0; $i < 12; $i++) $c .= $alpha[random_int(0, strlen($alpha) - 1)];
        $c = substr($c, 0, 4) . '-' . substr($c, 4, 4) . '-' . substr($c, 8, 4);
        if (@file_put_contents($f, $c . "\n", LOCK_EX) === false) throw new RuntimeException('Impossible d\'écrire ' . $f);
        @chmod($f, 0600);
    }
    return $c;
}

function staff_session_start(): void
{
    ef_session(STAFF_SESSION, 'Strict');
}

/** Membre de l'équipe connecté (session valide, compte actif, mot de passe inchangé) ou null. */
function staff_user(): ?array
{
    $s = $_SESSION['staff'] ?? null;
    if (!is_array($s)) return null;
    $now = time();
    if ($now - (int) $s['t'] > SESSION_MAX_AGE || $now - (int) $s['seen'] > SESSION_IDLE) return null;
    $q = db()->prepare('SELECT id, email, name, role, active, sess_v FROM staff WHERE id = ?');
    $q->execute([(int) $s['id']]);
    $r = $q->fetch();
    if (!$r || !(int) $r['active'] || (int) $r['sess_v'] !== (int) $s['v'] || !isset(ROLE_RIGHTS[$r['role']])) return null;
    return ['id' => (int) $r['id'], 'email' => (string) $r['email'], 'name' => (string) $r['name'], 'role' => (string) $r['role'], 'csrf' => (string) $s['csrf']];
}

function staff_can(?array $u, string $right): bool
{
    return $u !== null && in_array($right, ROLE_RIGHTS[$u['role']] ?? [], true);
}

function staff_open_session(array $r): array
{
    staff_session_start();
    session_regenerate_id(true);
    $_SESSION['staff'] = ['id' => (int) $r['id'], 'v' => (int) $r['sess_v'], 't' => time(), 'seen' => time(), 'csrf' => token(24)];
    return staff_user() ?? [];
}

/** Connexion de l'équipe : ['user' => …] ou ['error' => …]. */
function staff_login(string $email, string $pass): array
{
    $key = 'staff-login:' . ip_hash();
    if (!rate_ok($key, 8, 900)) return ['error' => 'Trop d\'essais. Réessayez dans 15 minutes.'];
    usleep(200000);
    $q = db()->prepare('SELECT * FROM staff WHERE email = ? COLLATE NOCASE');
    $q->execute([mb_strtolower(trim($email))]);
    $r = $q->fetch();
    if (!$r || !password_verify($pass, (string) $r['pass'])) {
        if (!$r) password_verify($pass, DUMMY_HASH);
        return ['error' => 'Email ou mot de passe incorrect.'];
    }
    if (!(int) $r['active']) return ['error' => 'Ce compte est désactivé. Contactez l\'administrateur.'];
    rate_clear($key);
    $upd = ['last_login' => time()];
    db()->prepare('UPDATE staff SET last_login = ? WHERE id = ?')->execute([$upd['last_login'], (int) $r['id']]);
    if (password_needs_rehash((string) $r['pass'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE staff SET pass = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), (int) $r['id']]);
    }
    return ['user' => staff_open_session($r)];
}

/** Premier compte administrateur, protégé par le code d'installation. */
function staff_setup(string $code, string $name, string $email, string $pass): array
{
    if (!setup_needed()) return ['error' => 'L\'installation est déjà faite : connectez-vous.'];
    $key = 'setup:' . ip_hash();
    if (!rate_ok($key, 8, 900)) return ['error' => 'Trop d\'essais. Réessayez dans 15 minutes.'];
    if (!hash_equals(setup_code(), strtoupper(trim($code)))) return ['error' => 'Code d\'installation incorrect.'];
    $name = one_line($name, 80);
    $email = mb_strtolower(trim($email));
    if (mb_strlen($name) < 2) return ['error' => 'Indiquez votre nom.'];
    if (!valid_email($email)) return ['error' => 'Adresse email invalide.'];
    if (!password_ok($pass)) return ['error' => 'Mot de passe : au moins ' . PASS_MIN . ' caractères.'];
    db()->prepare('INSERT INTO staff (email, name, role, pass, created) VALUES (?, ?, ?, ?, ?)')
        ->execute([$email, $name, 'admin', password_hash($pass, PASSWORD_DEFAULT), time()]);
    @unlink(setup_code_file());
    rate_clear($key);
    $q = db()->prepare('SELECT * FROM staff WHERE email = ?');
    $q->execute([$email]);
    return ['user' => staff_open_session((array) $q->fetch())];
}

function staff_logout(): void
{
    session_destroy_named(STAFF_SESSION, 'Strict');
}

/* ======================================================== médecins et cliniques */

function pro_session_start(): void
{
    ef_session(PRO_SESSION, 'Lax');
}

/** Compte pro connecté et actif, ou null. */
function pro_user(): ?array
{
    $s = $_SESSION['pro'] ?? null;
    if (!is_array($s)) return null;
    $now = time();
    if ($now - (int) $s['t'] > SESSION_MAX_AGE || $now - (int) $s['seen'] > SESSION_IDLE) return null;
    $q = db()->prepare('SELECT * FROM pros WHERE id = ?');
    $q->execute([(int) $s['id']]);
    $r = $q->fetch();
    if (!$r || $r['status'] !== 'active' || (int) $r['sess_v'] !== (int) $s['v']) return null;
    $r['csrf'] = (string) $s['csrf'];
    return $r;
}

function pro_public(array $r): array
{
    return [
        'id' => (int) $r['id'], 'kind' => (string) $r['kind'], 'name' => (string) $r['name'],
        'specialty' => (string) $r['specialty'], 'establishment' => (string) $r['establishment'],
        'city' => (string) $r['city'], 'phone' => phone_display((string) $r['phone']), 'email' => (string) $r['email'],
    ];
}

function pro_open_session(array $r): void
{
    pro_session_start();
    session_regenerate_id(true);
    $_SESSION['pro'] = ['id' => (int) $r['id'], 'v' => (int) $r['sess_v'], 't' => time(), 'seen' => time(), 'csrf' => token(24)];
}

/** Connexion pro : ['ok' => true] ou ['error' => …, 'code' => bad|pending|suspended|rejected|rate]. */
function pro_login(string $email, string $pass): array
{
    $key = 'pro-login:' . ip_hash();
    if (!rate_ok($key, 8, 900)) return ['error' => 'Trop d\'essais. Réessayez dans 15 minutes.', 'code' => 'rate'];
    usleep(200000);
    $q = db()->prepare('SELECT * FROM pros WHERE email = ? COLLATE NOCASE');
    $q->execute([mb_strtolower(trim($email))]);
    $r = $q->fetch();
    if (!$r || !password_verify($pass, (string) $r['pass'])) {
        if (!$r) password_verify($pass, DUMMY_HASH);
        return ['error' => 'Email ou mot de passe incorrect.', 'code' => 'bad'];
    }
    rate_clear($key);
    if ($r['status'] === 'pending') return ['error' => 'Votre compte est en attente de validation par le laboratoire. Vous serez prévenu par email.', 'code' => 'pending'];
    if ($r['status'] === 'suspended') return ['error' => 'Votre compte est suspendu. Contactez le laboratoire.', 'code' => 'suspended'];
    if ($r['status'] !== 'active') return ['error' => 'Votre demande de compte n\'a pas été acceptée. Contactez le laboratoire.', 'code' => 'rejected'];
    db()->prepare('UPDATE pros SET last_login = ? WHERE id = ?')->execute([time(), (int) $r['id']]);
    if (password_needs_rehash((string) $r['pass'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE pros SET pass = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), (int) $r['id']]);
    }
    pro_open_session($r);
    return ['ok' => true];
}

/** Champs du profil pro (inscription et modification) → [données, erreurs par champ]. */
function pro_fields(array $in, bool $withAccount): array
{
    $d = [
        'kind' => (string) ($in['kind'] ?? ''),
        'name' => one_line($in['name'] ?? '', 100),
        'specialty' => one_line($in['specialty'] ?? '', 80),
        'establishment' => one_line($in['establishment'] ?? '', 120),
        'city' => one_line($in['city'] ?? '', 80),
        'phone' => normalize_phone((string) ($in['phone'] ?? '')),
    ];
    $err = [];
    if (!isset(PRO_KINDS[$d['kind']])) $err['kind'] = 'Choisissez : médecin ou clinique.';
    if (mb_strlen($d['name']) < 3) $err['name'] = 'Indiquez le nom complet.';
    if ($d['kind'] === 'medecin' && $d['specialty'] === '') $err['specialty'] = 'Indiquez la spécialité.';
    if ($d['city'] === '') $err['city'] = 'Indiquez la ville ou la wilaya.';
    if ($d['phone'] === '') $err['phone'] = 'Numéro de téléphone invalide.';
    if ($withAccount) {
        $d['email'] = mb_strtolower(trim((string) ($in['email'] ?? '')));
        $pass = (string) ($in['password'] ?? '');
        if (!valid_email($d['email'])) $err['email'] = 'Adresse email invalide.';
        if (!password_ok($pass)) $err['password'] = 'Au moins ' . PASS_MIN . ' caractères.';
        $d['pass'] = $pass;
    }
    return [$d, $err];
}

/** Inscription d'un médecin ou d'une clinique (compte « en attente »). */
function pro_register(array $in): array
{
    [$d, $err] = pro_fields($in, true);
    if (empty($in['accept'])) $err['accept'] = 'Acceptez les conditions pour continuer.';
    if ($err) return ['errors' => $err];
    $q = db()->prepare('SELECT id FROM pros WHERE email = ? COLLATE NOCASE');
    $q->execute([$d['email']]);
    if ($q->fetchColumn()) return ['errors' => ['email' => 'Un compte existe déjà avec cet email : connectez-vous.']];
    db()->prepare('INSERT INTO pros (kind, name, specialty, establishment, city, phone, email, pass, status, created)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$d['kind'], $d['name'], $d['specialty'], $d['establishment'], $d['city'], $d['phone'], $d['email'],
            password_hash($d['pass'], PASSWORD_DEFAULT), 'pending', time()]);
    $id = (int) db()->lastInsertId();
    notify_lab('Nouveau compte professionnel à valider',
        "Un nouveau compte professionnel attend votre validation :\n\n"
        . PRO_KINDS[$d['kind']] . ' — ' . $d['name'] . ($d['specialty'] !== '' ? ' (' . $d['specialty'] . ')' : '') . "\n"
        . ($d['establishment'] !== '' ? $d['establishment'] . ', ' : '') . $d['city'] . "\n\n"
        . 'Valider ou refuser : ' . canonical_url('admin/#pros') . "\n");
    return ['ok' => true, 'id' => $id];
}

/** « Mot de passe oublié » : envoie un lien valable 1 heure (réponse identique que le compte existe ou non). */
function pro_reset_request(string $email): void
{
    $email = mb_strtolower(trim($email));
    if (!valid_email($email) || !rate_ok('pro-reset:' . ip_hash(), 5, 3600) || !rate_ok('pro-reset-mail:' . $email, 3, 3600)) return;
    $q = db()->prepare('SELECT id, name, status FROM pros WHERE email = ? COLLATE NOCASE');
    $q->execute([$email]);
    $r = $q->fetch();
    if (!$r || !in_array($r['status'], ['active', 'pending'], true)) return;
    $tok = token(24);
    db()->prepare('UPDATE pros SET reset_hash = ?, reset_exp = ? WHERE id = ?')->execute([hash('sha256', $tok), time() + 3600, (int) $r['id']]);
    send_mail($email, 'ELBAHI FERTI — nouveau mot de passe',
        "Bonjour,\n\nPour choisir un nouveau mot de passe pour votre espace professionnel ELBAHI FERTI, ouvrez ce lien (valable 1 heure) :\n\n"
        . canonical_url('espace-pro?reset=' . $tok) . "\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message.\n\nELBAHI FERTI — DIAG PMA");
}

/** Compte correspondant à un jeton de réinitialisation encore valable, ou null. */
function pro_by_reset(string $tok): ?array
{
    if (!preg_match('/^[a-f0-9]{48}$/', $tok)) return null;
    $q = db()->prepare('SELECT * FROM pros WHERE reset_hash = ? AND reset_exp > ?');
    $q->execute([hash('sha256', $tok), time()]);
    $r = $q->fetch();
    return $r ?: null;
}

function pro_reset_apply(string $tok, string $pass): array
{
    if (!rate_ok('pro-reset-apply:' . ip_hash(), 10, 3600)) return ['error' => 'Trop d\'essais. Réessayez plus tard.'];
    $r = pro_by_reset($tok);
    if (!$r) return ['error' => 'Ce lien n\'est plus valable. Refaites une demande de nouveau mot de passe.'];
    if (!password_ok($pass)) return ['error' => 'Mot de passe : au moins ' . PASS_MIN . ' caractères.'];
    db()->prepare('UPDATE pros SET pass = ?, reset_hash = NULL, reset_exp = NULL, sess_v = sess_v + 1 WHERE id = ?')
        ->execute([password_hash($pass, PASSWORD_DEFAULT), (int) $r['id']]);
    return ['ok' => true, 'status' => (string) $r['status']];
}

function pro_logout(): void
{
    session_destroy_named(PRO_SESSION, 'Lax');
}
