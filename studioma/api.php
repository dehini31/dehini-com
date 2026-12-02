<?php
/**
 * API de Studioma — dehini.com/studioma/
 *
 * Réponses JSON : {ok:true,…} ou {error:"code", message:"texte affichable"}.
 * Toute écriture (POST) exige l'en-tête X-Requested-With: studioma ; les écritures d'un compte
 * connecté exigent en plus l'en-tête X-CSRF (reçu à la connexion). Chaque action est une fonction
 * api_<action>(données, compte) rangée dans lib/ ; la table ROUTES ci-dessous dit pour chacune
 * la méthode attendue et si un compte connecté est obligatoire.
 *
 * Les droits (rôles d'un projet ou d'un Studio) sont vérifiés dans chaque action, côté serveur :
 * voir lib/access.php.
 */
declare(strict_types=1);

require __DIR__ . '/lib/core.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/plans.php';
require __DIR__ . '/lib/billing.php';
require __DIR__ . '/lib/paypal.php';
require __DIR__ . '/lib/access.php';
require __DIR__ . '/lib/files.php';
require __DIR__ . '/lib/studio.php';
require __DIR__ . '/lib/views.php';
require __DIR__ . '/lib/cardflow.php';
require __DIR__ . '/lib/cards.php';
require __DIR__ . '/lib/templates.php';
require __DIR__ . '/lib/onboarding.php';
require __DIR__ . '/lib/collab.php';
require __DIR__ . '/lib/social.php';
require __DIR__ . '/lib/talent.php';
require __DIR__ . '/lib/google.php';
require __DIR__ . '/lib/oauth.php';
require __DIR__ . '/lib/share.php';
require __DIR__ . '/lib/pubs.php';
require __DIR__ . '/lib/promo.php';
require __DIR__ . '/lib/journey.php';
require __DIR__ . '/lib/meta.php';
require __DIR__ . '/lib/admin.php';

/**
 * action => [méthode, accès] — accès : public (compte facultatif) | user (compte obligatoire) | admin (session de
 * l'administration du site /admin, voir lib/admin.php).
 */
const ROUTES = [
    // Comptes
    'me' => ['GET', 'public'], 'pixel' => ['GET', 'public'], 'signup' => ['POST', 'public'], 'login' => ['POST', 'public'], 'logout' => ['POST', 'public'],
    'forgot' => ['POST', 'public'], 'reset' => ['POST', 'public'], 'password' => ['POST', 'user'], 'account_save' => ['POST', 'user'],
    'account_delete' => ['POST', 'user'], 'counts' => ['GET', 'user'], 'email_confirm_send' => ['POST', 'user'], 'email_confirm' => ['POST', 'user'],
    'terms_accept' => ['POST', 'user'], 'ping' => ['POST', 'public'],
    // Formules et abonnements (lib/billing.php, lib/paypal.php)
    'billing_plans' => ['GET', 'public'], 'billing' => ['GET', 'user'], 'billing_checkout' => ['POST', 'user'], 'billing_confirm' => ['POST', 'user'],
    'billing_change' => ['POST', 'user'], 'billing_cancel' => ['POST', 'user'],
    'google' => ['POST', 'public'], 'google_link' => ['POST', 'user'], 'google_unlink' => ['POST', 'user'],
    // Assistants IA (serveur MCP) : écran d'accord OAuth, applications connectées, jetons personnels
    'oauth_request' => ['GET', 'user'], 'oauth_decide' => ['POST', 'user'], 'ai_access' => ['GET', 'user'],
    'ai_token_create' => ['POST', 'user'], 'ai_revoke' => ['POST', 'user'],
    // Projets et Studios
    'workspace' => ['GET', 'user'], 'project_get' => ['GET', 'user'], 'project_save' => ['POST', 'user'], 'project_archive' => ['POST', 'user'],
    'project_delete' => ['POST', 'user'], 'studio_create' => ['POST', 'user'], 'studio_save' => ['POST', 'user'], 'studio_archive' => ['POST', 'user'],
    'studio_delete' => ['POST', 'user'], 'board' => ['GET', 'user'], 'studio_archived' => ['GET', 'user'], 'studio_activity' => ['GET', 'user'],
    'studio_stats' => ['GET', 'user'], 'mywork' => ['GET', 'user'],
    // Mode Simple / Mode Avancé (lib/views.php) : affichage choisi par la personne, étapes réglées par un responsable
    'studio_view_save' => ['POST', 'user'], 'studio_simple_save' => ['POST', 'user'],
    // Boîte à idées personnelle (capture rapide, lib/cardflow.php) : privée jusqu'à ce que l'idée soit rangée dans un Studio
    'ideas' => ['GET', 'user'], 'idea_save' => ['POST', 'user'], 'idea_delete' => ['POST', 'user'], 'idea_file' => ['POST', 'user'],
    // Modèles de Studio (lib/templates.php) : officiels et personnels, vérification, aperçu, création, Studio enregistré comme modèle
    'templates' => ['GET', 'user'], 'template_get' => ['GET', 'user'], 'template_validate' => ['POST', 'user'], 'template_preview' => ['POST', 'user'],
    'template_save' => ['POST', 'user'], 'template_approve' => ['POST', 'user'], 'template_delete' => ['POST', 'user'], 'template_apply' => ['POST', 'user'],
    'studio_template_save' => ['POST', 'user'],
    // Premiers pas guidés (lib/onboarding.php) : objectif, premier espace, première action ; reprise, passage, conseils
    'onboarding' => ['GET', 'user'], 'onboarding_save' => ['POST', 'user'], 'onboarding_create' => ['POST', 'user'], 'onboarding_finish' => ['POST', 'user'],
    'onboarding_tip' => ['POST', 'user'],
    // Niveaux et colonnes
    'level_save' => ['POST', 'user'], 'level_move' => ['POST', 'user'], 'level_duplicate' => ['POST', 'user'], 'level_archive' => ['POST', 'user'],
    'level_delete' => ['POST', 'user'], 'column_save' => ['POST', 'user'], 'column_move' => ['POST', 'user'], 'column_principal' => ['POST', 'user'],
    'column_final' => ['POST', 'user'], 'column_duplicate' => ['POST', 'user'], 'column_archive' => ['POST', 'user'], 'column_delete' => ['POST', 'user'],
    // Cartes
    'card_create' => ['POST', 'user'], 'card_get' => ['GET', 'user'], 'card_save' => ['POST', 'user'], 'card_move' => ['POST', 'user'],
    'card_handoff' => ['POST', 'user'], 'card_duplicate' => ['POST', 'user'], 'card_archive' => ['POST', 'user'], 'card_delete' => ['POST', 'user'],
    'cards_bulk' => ['POST', 'user'], 'check_save' => ['POST', 'user'], 'check_delete' => ['POST', 'user'], 'comment_add' => ['POST', 'user'],
    'comment_delete' => ['POST', 'user'], 'upload' => ['POST', 'user'], 'attach_delete' => ['POST', 'user'], 'file' => ['GET', 'public'],
    'approval_request' => ['POST', 'user'], 'approval_decide' => ['POST', 'user'], 'approval_cancel' => ['POST', 'user'],
    // Partage avec des invités sans compte (lib/share.php) : liens, invités, demandes, journal
    'share_list' => ['GET', 'user'], 'share_save' => ['POST', 'user'], 'share_regen' => ['POST', 'user'], 'share_guest' => ['POST', 'user'],
    // Équipe
    'members' => ['GET', 'user'], 'member_role' => ['POST', 'user'], 'member_remove' => ['POST', 'user'], 'invite_create' => ['POST', 'user'],
    'invite_revoke' => ['POST', 'user'], 'invite_info' => ['GET', 'public'], 'invite_accept' => ['POST', 'user'], 'invite_decline' => ['POST', 'user'],
    'notifications' => ['GET', 'user'], 'notifs_read' => ['POST', 'user'],
    // Réseau
    'profile_get' => ['GET', 'public'], 'profile_save' => ['POST', 'user'], 'feed' => ['GET', 'public'], 'post_create' => ['POST', 'user'],
    'post_delete' => ['POST', 'user'], 'post_like' => ['POST', 'user'], 'post_save' => ['POST', 'user'], 'post_comments' => ['GET', 'public'],
    'post_comment' => ['POST', 'user'], 'post_comment_delete' => ['POST', 'user'], 'follow' => ['POST', 'user'], 'connect' => ['POST', 'user'],
    'disconnect' => ['POST', 'user'], 'network' => ['GET', 'user'], 'search' => ['GET', 'public'],
    'portfolio_save' => ['POST', 'user'], 'portfolio_delete' => ['POST', 'user'], 'portfolio_from_studio' => ['POST', 'user'],
    'portfolio_authorize' => ['POST', 'user'], 'portfolio_confirm_ask' => ['POST', 'user'], 'portfolio_confirm' => ['POST', 'user'],
    'requests' => ['GET', 'user'], 'recommend' => ['POST', 'user'], 'recommend_set' => ['POST', 'user'],
    // Entreprises, opportunités, talents, messages
    'company_get' => ['GET', 'public'], 'company_save' => ['POST', 'user'], 'company_member' => ['POST', 'user'],
    'opps' => ['GET', 'public'], 'opp_get' => ['GET', 'public'], 'opp_save' => ['POST', 'user'], 'opp_delete' => ['POST', 'user'],
    'opp_apply' => ['POST', 'user'], 'opp_application' => ['POST', 'user'], 'talent' => ['GET', 'user'], 'talent_save' => ['POST', 'user'],
    // Communauté : cartes publiées en réalisations ou en opportunités, propositions des professionnels (lib/pubs.php)
    'community' => ['GET', 'public'], 'pub_get' => ['GET', 'public'], 'pub_save' => ['POST', 'user'], 'pub_status' => ['POST', 'user'],
    'pub_delete' => ['POST', 'user'], 'pub_invite' => ['POST', 'user'], 'proposal_save' => ['POST', 'user'], 'proposal_withdraw' => ['POST', 'user'],
    'proposal_decide' => ['POST', 'user'],
    // Offre de lancement : essai de 30 jours, parrainage, année offerte — sans carte ni paiement (lib/promo.php)
    'promo' => ['GET', 'user'], 'promo_claim' => ['POST', 'user'], 'ref_click' => ['POST', 'public'],
    // Parcours du créateur : XP, réalisations vérifiées, niveaux, passeport public, projet terminé (lib/journey.php)
    'journey' => ['GET', 'user'], 'journey_next' => ['GET', 'user'], 'journey_achievement' => ['GET', 'user'], 'journey_timeline' => ['GET', 'user'],
    'journey_visibility' => ['POST', 'user'], 'journey_shared' => ['POST', 'user'], 'journey_self_save' => ['POST', 'user'], 'journey_self_delete' => ['POST', 'user'],
    'journey_celebrations' => ['GET', 'user'], 'journey_seen' => ['POST', 'user'], 'journey_settings' => ['GET', 'user'], 'journey_passport_save' => ['POST', 'user'],
    'journey_consent' => ['POST', 'user'], 'project_complete' => ['POST', 'user'],
    'threads' => ['GET', 'user'], 'thread' => ['GET', 'user'], 'message_send' => ['POST', 'user'],
    // Administration de la plateforme (studioma/admin/) : statistiques en direct, comptes, modération, emails, système
    'admin_live' => ['GET', 'admin'], 'admin_users' => ['GET', 'admin'], 'admin_user' => ['GET', 'admin'], 'admin_user_action' => ['POST', 'admin'],
    'admin_users_csv' => ['GET', 'admin'], 'admin_content' => ['GET', 'admin'], 'admin_content_action' => ['POST', 'admin'],
    'admin_mail' => ['GET', 'admin'], 'admin_mail_log' => ['GET', 'admin'], 'admin_mail_test' => ['POST', 'admin'],
    'admin_campaign' => ['GET', 'admin'], 'admin_campaign_preview' => ['POST', 'admin'], 'admin_campaign_save' => ['POST', 'admin'],
    'admin_campaign_test' => ['POST', 'admin'], 'admin_campaign_send' => ['POST', 'admin'], 'admin_campaign_action' => ['POST', 'admin'],
    'admin_pump' => ['POST', 'admin'], 'admin_system' => ['GET', 'admin'], 'admin_studios' => ['GET', 'admin'], 'admin_studio' => ['GET', 'admin'],
    'admin_billing' => ['GET', 'admin'], 'admin_paypal_setup' => ['POST', 'admin'], 'admin_promo' => ['GET', 'admin'], 'admin_promo_review' => ['POST', 'admin'],
    'admin_journey' => ['GET', 'admin'], 'admin_journey_rules' => ['POST', 'admin'], 'admin_journey_user' => ['GET', 'admin'], 'admin_journey_revoke' => ['POST', 'admin'],
];

/**
 * Requêtes faites avec un lien de partage (en-tête X-Share, ou paramètre « share » pour un fichier) :
 * l'invité n'a accès qu'à ces actions, sur le seul Studio du lien et dans les limites de ses droits
 * (lib/share.php). Aucune autre action n'est atteignable, même avec un compte connecté.
 */
const GUEST_ROUTES = [
    'share_open' => 'GET', 'share_code' => 'POST', 'share_verify' => 'POST', 'share_request' => 'POST', 'share_leave' => 'POST',
    'board' => 'GET', 'card_get' => 'GET', 'card_save' => 'POST', 'card_create' => 'POST', 'card_move' => 'POST',
    'check_save' => 'POST', 'check_delete' => 'POST', 'comment_add' => 'POST', 'comment_delete' => 'POST', 'approval_decide' => 'POST', 'file' => 'GET',
];

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');

$action = (string) ($_GET['action'] ?? '');
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

try {
    db();
} catch (Throwable $e) {
    error_log('studioma db: ' . $e->getMessage());
    fail('The service is temporarily unavailable.', 500, 'server');
}

/* ----------------------------------------------------------------- comptes */

/** Listes de référence envoyées une fois à l'application. */
function reference(): array
{
    return [
        'platforms' => STM_PLATFORMS, 'content_types' => STM_CONTENT_TYPES, 'skills' => STM_SKILLS, 'industries' => STM_INDUSTRIES,
        'languages' => STM_LANGUAGES, 'contracts' => STM_CONTRACTS, 'modes' => STM_WORK_MODES, 'availability' => STM_AVAILABILITY,
        'colors' => STM_COLORS, 'priorities' => STM_PRIORITIES, 'roles' => ROLE_LABELS, 'relations' => RELATIONS,
        'sizes' => COMPANY_SIZES, 'app_statuses' => APP_STATUSES, 'metrics' => METRIC_KEYS, 'templates' => templates_view(),
        'launch_promo' => promo_enabled(), 'promo_trial_days' => STM_PROMO_TRIAL_DAYS, 'referral_goal' => STM_REFERRAL_GOAL,
        'opp_kinds' => OPP_KINDS, 'pub_categories' => PUB_CATEGORIES, 'currencies' => PUB_CURRENCIES, 'proposal_statuses' => PROPOSAL_STATUSES,
        'max_upload_mb' => upload_limit_mb(), 'name' => STM_NAME, 'google_client_id' => google_client_id(), 'meta_pixel' => meta_pixel_id(),
    ];
}
/** GET pixel : l'ensemble de données Meta, pour la page d'accueil (le pixel de l'application le reçoit avec « me »). */
function api_pixel(array $b, ?array $u): array
{
    return ['pixel' => meta_pixel_id()];
}
function api_me(array $b, ?array $u): array
{
    $out = $u ? me_view($u, (string) $u['s_csrf']) : ['user' => null];
    if (!empty($b['ref'])) $out['ref'] = reference();
    return $out;
}
function api_signup(array $b, ?array $u): array
{
    rate('signup', 8, 3600);
    $kind = ($b['kind'] ?? '') === 'company' ? 'company' : 'individual';
    $name = line_clean($b['name'] ?? '', 60);
    $email = strtolower(line_clean($b['email'] ?? '', 190));
    if (mb_strlen($name) < 2) fail('Enter your name.');
    if (!valid_email($email)) fail('Enter a valid email address.');
    $password = password_in($b['password'] ?? '');
    $company = line_clean($b['company'] ?? '', 80);
    if ($kind === 'company' && mb_strlen($company) < 2) fail('Enter the name of your company.');
    if (empty($b['accept'])) fail('Please accept the terms to create your account.');
    if (val('SELECT 1 FROM users WHERE email = ?', [$email])) fail('An account already exists with this email. Sign in instead.', 409, 'exists');
    $uid = tx(function () use ($email, $name, $password, $kind, $company): int {
        $uid = account_create($email, $name, $password, $kind, true);   // conditions acceptées en créant le compte
        if ($kind === 'company') company_create(['name' => $company], $uid);
        return $uid;
    });
    // Offre de lancement : essai de 30 jours et parrainage éventuel (lib/promo.php ; jamais de carte ni de paiement).
    $trial = promo_on_signup($uid, false, $u);
    $csrf = start_session($uid);
    // L'email de bienvenue porte le lien de confirmation de l'adresse.
    mail_later($email, 'Welcome to ' . STM_NAME, 'Welcome, ' . $name . '!', array_values(array_filter([
        'Your account is ready. ' . ($kind === 'company' ? 'Set up your company page, create your first Studio and invite your team.' : 'Complete your profile, create your first Studio and invite your collaborators.'),
        $trial ? 'Your ' . STM_PROMO_TRIAL_DAYS . '-day full-access trial is active: every Studioma feature, no credit card, no automatic billing.' : '',
        'Please confirm your email address: invitations to projects and Studios sent to it will then appear in your workspace. Open the link while signed in; it is valid for ' . EMAIL_CONFIRM_DAYS . ' days.',
        'If you didn\'t create this account, ignore this email: the address stays unconfirmed. To take back an account created with your address, use “Forgot your password?” on the sign-in page.',
    ])), 'Confirm my email', email_confirm_link($uid));
    return me_view(user_by_id($uid), $csrf);
}
function api_login(array $b, ?array $u): array
{
    rate('login', 12, 900);
    $email = strtolower(line_clean($b['email'] ?? '', 190));
    $t = row('SELECT * FROM users WHERE email = ?', [$email]);
    $pass = is_string($b['password'] ?? null) ? $b['password'] : '';
    if ($t && $t['pass'] === '' && (string) $t['google_sub'] !== '') fail('This account signs in with Google. Use “Continue with Google”, or “Forgot your password?” to choose a password.', 401, 'use_google');
    if (!$t || $t['pass'] === '' || !password_verify($pass, (string) $t['pass'])) fail('Wrong email or password.', 401, 'credentials');
    refuse_suspended($t);
    if (password_needs_rehash((string) $t['pass'], PASSWORD_DEFAULT)) q('UPDATE users SET pass = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $t['id']]);
    return me_view($t, start_session((int) $t['id']));
}
function api_logout(array $b, ?array $u): array
{
    end_session();
    return [];
}
function api_forgot(array $b, ?array $u): array
{
    rate('forgot', 5, 3600);
    $email = strtolower(line_clean($b['email'] ?? '', 190));
    $t = row('SELECT * FROM users WHERE email = ? AND suspended = 0', [$email]);
    if ($t) {
        $raw = token(24);
        q('UPDATE users SET rhash = ?, rexp = ? WHERE id = ?', [hash('sha256', $raw), time() + 3600, $t['id']]);
        mail_later($email, 'Reset your ' . STM_NAME . ' password', 'Reset your password', [
            'Someone asked to reset the password of your account. This link is valid for one hour.',
            'If it wasn\'t you, ignore this email: your password stays the same.',
        ], 'Choose a new password', app_url('reset/' . $raw));
    }
    // Même réponse que le compte existe ou non.
    return [];
}
function api_reset(array $b, ?array $u): array
{
    rate('reset', 10, 3600);
    $raw = (string) ($b['token'] ?? '');
    $t = preg_match('/^[a-f0-9]{48}$/', $raw) ? row('SELECT * FROM users WHERE rhash = ? AND rexp > ?', [hash('sha256', $raw), time()]) : null;
    if (!$t) fail('This link has expired. Ask for a new one.', 410, 'gone');
    refuse_suspended($t);
    $password = password_in($b['password'] ?? '');
    // Le lien a été reçu à cette adresse : elle est confirmée.
    q('UPDATE users SET pass = ?, rhash = NULL, rexp = 0, email_ok = 1 WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $t['id']]);
    q('DELETE FROM sessions WHERE uid = ?', [$t['id']]);   // les anciennes sessions sont fermées
    promo_on_verified((int) $t['id']);   // adresse vérifiée : parrainage en attente (lib/promo.php)
    return me_view($t, start_session((int) $t['id']));
}
function api_password(array $b, array $u): array
{
    rate('password', 8, 900, 'u' . $u['id']);
    // Un compte créé avec Google n'a pas encore de mot de passe : il en choisit un sans « ancien ».
    if ((string) $u['pass'] !== '' && !password_verify(is_string($b['current'] ?? null) ? $b['current'] : '', (string) $u['pass'])) fail('Your current password is not correct.');
    $password = password_in($b['password'] ?? '');
    q('UPDATE users SET pass = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    q('DELETE FROM sessions WHERE uid = ? AND hash <> ?', [$u['id'], hash('sha256', (string) ($_COOKIE[SID_COOKIE] ?? ''))]);
    return [];
}
function api_account_save(array $b, array $u): array
{
    $uid = (int) $u['id'];
    if (isset($b['email'])) {
        $email = strtolower(line_clean($b['email'], 190));
        if (!valid_email($email)) fail('Enter a valid email address.');
        if ($email !== $u['email']) {
            if ((string) $u['pass'] === '') fail('Choose a password first (below): it confirms changes to your account.');
            if (!password_verify(is_string($b['current'] ?? null) ? $b['current'] : '', (string) $u['pass'])) fail('Enter your current password to change your email.');
            if (val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $uid])) fail('Another account already uses this email.');
            rate('confirm_send', 5, 3600, 'u' . $uid);
            // Nouvelle adresse : pas encore confirmée. Un lien envoyé à l'ancienne (mot de passe oublié,
            // confirmation) ne vaut plus : il confirmerait la nouvelle sans qu'elle ait rien reçu. Un lien de
            // confirmation part à la nouvelle adresse.
            q('UPDATE users SET email = ?, email_ok = 0, rhash = NULL, rexp = 0 WHERE id = ?', [$email, $uid]);
            email_confirm_mail($email, email_confirm_link($uid));
        }
    }
    if (isset($b['settings']) && is_array($b['settings'])) {
        $s = user_settings($u);
        if (isset($b['settings']['theme'])) $s['theme'] = in_array($b['settings']['theme'], ['light', 'dark', 'auto'], true) ? $b['settings']['theme'] : 'auto';
        foreach (['email_notifs', 'email_news', 'show_activity'] as $k) {
            if (isset($b['settings'][$k])) $s[$k] = (bool) $b['settings'][$k];
        }
        // Affichage par défaut des Studios (lib/views.php) : '' = automatique. Le dernier choix l'emporte : un
        // nouveau défaut remplace les choix faits jusque-là Studio par Studio.
        if (array_key_exists('ui_mode', $b['settings'])) {
            $mode = in_array($b['settings']['ui_mode'], VIEW_MODES, true) ? (string) $b['settings']['ui_mode'] : '';
            if ($mode !== (string) $s['ui_mode']) q('DELETE FROM studio_views WHERE uid = ?', [$uid]);
            $s['ui_mode'] = $mode;
        }
        q('UPDATE users SET settings = ? WHERE id = ?', [jenc($s), $uid]);
    }
    return me_view(user_by_id($uid), (string) $u['s_csrf']);
}

/* ------------------------------------------------- visiteurs en temps réel */

/**
 * POST ping {p} : la page ou l'application signale qu'elle est ouverte (au chargement, à chaque écran, puis
 * toutes les 60 s tant que l'onglet est visible). Sert aux « visiteurs en ce moment » de l'administration.
 */
function api_ping(array $b, ?array $u): array
{
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor/i', $ua)) return [];
    $page = strtolower((string) ($b['p'] ?? ''));
    if (!preg_match('/^[a-z0-9-]{1,20}$/', $page)) $page = 'other';
    $now = time();
    $vid = $u ? 'u' . $u['id'] : 'a' . substr(hash('sha256', install_salt() . '|' . date('Y-m-d') . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $ua), 0, 24);
    $device = preg_match('/Mobi|Android|iPhone|iPad/i', $ua) ? 'mobile' : 'desktop';
    $uid = $u ? (int) $u['id'] : 0;
    q('INSERT OR IGNORE INTO visitors (vid, uid, page, device, first_seen, last_seen, hits) VALUES (?, ?, ?, ?, ?, ?, 0)', [$vid, $uid, $page, $device, $now, $now]);
    // Une visite reprend après 30 minutes d'absence : « depuis » repart de maintenant.
    q('UPDATE visitors SET uid = ?, page = ?, device = ?, first_seen = CASE WHEN last_seen < ? THEN ? ELSE first_seen END, last_seen = ?, hits = hits + 1 WHERE vid = ?',
        [$uid, $page, $device, $now - 1800, $now, $now, $vid]);
    q('INSERT OR IGNORE INTO visit_days (day, vid, uid) VALUES (?, ?, ?)', [date('Y-m-d'), $vid, $uid]);
    if (random_int(1, 200) === 1) {
        q('DELETE FROM visitors WHERE last_seen < ?', [$now - 2 * 86400]);
        q('DELETE FROM visit_days WHERE day < ?', [date('Y-m-d', $now - 400 * 86400)]);
    }
    return [];
}

/* ------------------------------------------------- conditions d'utilisation */

/** Écritures permises avant d'avoir accepté les conditions : les accepter, se déconnecter, supprimer son compte. */
const TERMS_FREE = ['terms_accept', 'logout', 'account_delete'];

/** Acceptation des conditions (compte créé avec Google : fenêtre à l'arrivée dans l'application). */
function api_terms_accept(array $b, array $u): array
{
    q('UPDATE users SET terms_at = ? WHERE id = ? AND terms_at = 0', [time(), $u['id']]);
    return me_view(user_by_id((int) $u['id']), (string) $u['s_csrf']);
}

/* -------------------------------------------------- confirmation de l'adresse */

const EMAIL_CONFIRM_DAYS = 2;

/**
 * Nouveau lien de confirmation de l'adresse du compte (le précédent ne vaut plus). Il ne sert qu'à
 * cela : ni connexion, ni changement de mot de passe. Changer d'adresse l'annule.
 */
function email_confirm_link(int $uid): string
{
    $raw = token(24);
    q('UPDATE users SET chash = ?, cexp = ? WHERE id = ?', [hash('sha256', $raw), time() + EMAIL_CONFIRM_DAYS * 86400, $uid]);
    return app_url('confirm/' . $raw);
}
function email_confirm_mail(string $email, string $link): void
{
    mail_later($email, 'Confirm your email for ' . STM_NAME, 'Confirm your email address', [
        'Confirm that this address is yours: invitations to projects and Studios sent to it will then appear in your ' . STM_NAME . ' workspace.',
        'Open the link while signed in to your account. It is valid for ' . EMAIL_CONFIRM_DAYS . ' days.',
        'If you don\'t have a ' . STM_NAME . ' account, ignore this email: the address stays unconfirmed. To take back an account created with your address, use “Forgot your password?” on the sign-in page.',
    ], 'Confirm my email', $link);
}
/** Envoie un lien de confirmation à l'adresse du compte connecté. */
function api_email_confirm_send(array $b, array $u): array
{
    if ((int) $u['email_ok']) fail('Your email address is already confirmed.');
    rate('confirm_send', 5, 3600, 'u' . $u['id']);
    email_confirm_mail((string) $u['email'], email_confirm_link((int) $u['id']));
    return ['email' => (string) $u['email']];
}
/**
 * Confirme l'adresse avec le lien reçu. Il faut être connecté au compte qui l'a demandé : le lien seul
 * ne suffit pas, sinon la personne dont on a pris l'adresse (ou un logiciel qui ouvre les liens de
 * ses emails) confirmerait, sans le savoir, le compte de quelqu'un d'autre.
 */
function api_email_confirm(array $b, array $u): array
{
    rate('confirm', 20, 3600, 'u' . $u['id']);
    $raw = (string) ($b['token'] ?? '');
    $valid = preg_match('/^[a-f0-9]{48}$/', $raw) && val('SELECT 1 FROM users WHERE id = ? AND chash = ? AND cexp > ?', [$u['id'], hash('sha256', $raw), time()]);
    if (!$valid) {
        // Lien déjà utilisé, ou ouvert une seconde fois : rien à faire.
        if ((int) $u['email_ok']) return me_view($u, (string) $u['s_csrf']) + ['already' => true];
        fail('This link has expired or was sent for another account. Send a new one from Settings.', 410, 'gone');
    }
    q('UPDATE users SET email_ok = 1, chash = NULL, cexp = 0 WHERE id = ?', [$u['id']]);
    promo_on_verified((int) $u['id']);   // adresse vérifiée : parrainage en attente (lib/promo.php)
    return me_view(user_by_id((int) $u['id']), (string) $u['s_csrf']);
}

/**
 * Suppression du compte. Refusée tant que la personne est la seule propriétaire d'un projet ou
 * d'une entreprise partagés avec d'autres : il faut d'abord nommer un autre propriétaire.
 */
function api_account_delete(array $b, array $u): array
{
    $uid = (int) $u['id'];
    if ((string) $u['pass'] === '') {
        // Compte Google sans mot de passe : la personne retape son adresse email.
        if (strtolower(trim(is_string($b['confirm'] ?? null) ? $b['confirm'] : '')) !== $u['email']) fail('Type your email address to confirm.');
    } elseif (!password_verify(is_string($b['password'] ?? null) ? $b['password'] : '', (string) $u['pass'])) {
        fail('Your password is not correct.');
    }
    account_destroy($uid);
    setcookie(SID_COOKIE, '', cookie_opts(time() - 3600));
    return [];
}
/**
 * Supprime un compte et ce qui n'appartient qu'à lui (projets dont il est le seul membre, entreprises dont il
 * est le seul membre, fichiers). Refusé s'il est le seul propriétaire d'un projet ou d'une entreprise partagés.
 * $self = false : suppression demandée par l'administration (messages formulés pour elle).
 */
function account_destroy(int $uid, bool $self = true): void
{
    $who = $self ? 'You are' : 'This account is';
    // Abonnement PayPal en cours : PayPal continuerait de prélever un compte supprimé. Il faut d'abord le résilier.
    if (function_exists('billing_active_sub') && billing_active_sub($uid)) {
        fail($self ? 'Cancel your subscription first (Settings › Plan & billing), then delete your account. Nothing more will be charged.'
            : 'This account has an active PayPal subscription: cancel it in PayPal (or ask the member to) before deleting the account.', 409, 'has_subscription');
    }
    $solo = [];
    $soloCompanies = [];
    foreach (rows("SELECT p.* FROM projects p JOIN project_members m ON m.project_id = p.id WHERE m.uid = ? AND m.role = 'owner'", [$uid]) as $p) {
        if (owners_count((int) $p['id']) > 1) continue;
        if ((int) val('SELECT COUNT(*) FROM project_members WHERE project_id = ?', [$p['id']]) > 1) fail($who . ' the only owner of “' . $p['name'] . '”. ' . ($self ? 'Name another owner or delete the project first.' : 'Another owner must be named first.'));
        $solo[] = (int) $p['id'];
    }
    foreach (rows("SELECT c.* FROM companies c JOIN company_members m ON m.company_id = c.id WHERE m.uid = ? AND m.role = 'owner'", [$uid]) as $c) {
        if ((int) val("SELECT COUNT(*) FROM company_members WHERE company_id = ? AND role = 'owner'", [$c['id']]) > 1) continue;
        if ((int) val('SELECT COUNT(*) FROM company_members WHERE company_id = ?', [$c['id']]) > 1) fail($who . ' the only owner of ' . $c['name'] . '. ' . ($self ? 'Name another owner first.' : 'Another owner must be named first.'));
        $soloCompanies[] = (int) $c['id'];
    }
    foreach ($soloCompanies as $cid) q('DELETE FROM companies WHERE id = ?', [$cid]);
    tx(function () use ($uid, $solo): void {
        foreach ($solo as $pid) {
            foreach (rows('SELECT id FROM studios WHERE project_id = ?', [$pid]) as $s) studio_destroy((int) $s['id']);
            q('DELETE FROM projects WHERE id = ?', [$pid]);
        }
        q('UPDATE cards SET assignee = 0 WHERE assignee = ?', [$uid]);
        q('DELETE FROM card_members WHERE uid = ?', [$uid]);
        q('DELETE FROM templates WHERE owner_uid = ?', [$uid]);   // modèles personnels (lib/templates.php)
        q('DELETE FROM template_runs WHERE uid = ?', [$uid]);
        foreach (rows("SELECT * FROM files WHERE uid = ? AND scope <> 'studio'", [$uid]) as $f) file_delete($f);
        // Projets partagés qui restent : un autre propriétaire en devient le compte titulaire (sa formule s'applique).
        q("UPDATE projects SET owner_uid = COALESCE((SELECT m.uid FROM project_members m WHERE m.project_id = projects.id AND m.role = 'owner' AND m.uid <> ? ORDER BY m.created LIMIT 1), owner_uid) WHERE owner_uid = ?", [$uid, $uid]);
        q('DELETE FROM users WHERE id = ?', [$uid]);
    });
}

/* ---------------------------------------------------------------- routeur */

$shareToken = (string) ($_SERVER['HTTP_X_SHARE'] ?? '');
if ($shareToken === '' && $action === 'file') $shareToken = (string) ($_GET['share'] ?? '');
if ($shareToken !== '') {
    $method = GUEST_ROUTES[$action] ?? null;
    if (!$method) fail('This action isn\'t available from a shared link.', 403, 'forbidden');
    if ($method === 'POST' && !$isPost) fail('Method not allowed.', 405, 'method');
    if ($isPost && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'studioma') fail('Request refused.', 403, 'forbidden');
    try {
        $guest = guest_principal($shareToken);
        if ($isPost) rate('guest_write', 300, 600, $guest['guest']['gid'] ? 'g' . $guest['guest']['gid'] : ip_hash());
        $fn = 'api_' . $action;
        $data = !$isPost ? $_GET : input_json();
        $res = $fn($data, $guest);
        meta_after($action, $data, $res, $guest);
        share_digests();
        ok($res);
    } catch (PDOException $e) {
        tx_rollback();
        error_log('studioma guest ' . $action . ': ' . $e->getMessage());
        $busy = stripos($e->getMessage(), 'locked') !== false || stripos($e->getMessage(), 'busy') !== false;
        out(['error' => $busy ? 'busy' : 'server', 'message' => $busy ? 'The service is busy. Please try again.' : 'Something went wrong. Please try again.'], $busy ? 503 : 500);
    } catch (Throwable $e) {
        tx_rollback();
        error_log('studioma guest ' . $action . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        out(['error' => 'server', 'message' => 'Something went wrong. Please try again.'], 500);
    }
}

$route = ROUTES[$action] ?? null;
if (!$route) fail('Unknown action.', 404, 'notfound');
if ($route[0] === 'POST' && !$isPost) fail('Method not allowed.', 405, 'method');
if ($isPost && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'studioma') fail('Request refused.', 403, 'forbidden');

try {
    if ($route[1] === 'admin') {
        $data = !$isPost ? $_GET : input_json();
        $fn = 'api_' . $action;
        ok($fn($data, require_admin()));
    }
    $user = $route[1] === 'user' ? require_user() : current_user();
    // Tant que les conditions ne sont pas acceptées, le compte peut tout lire mais rien enregistrer (l'application
    // affiche alors la fenêtre d'acceptation).
    if ($isPost && $route[1] === 'user' && (int) ($user['terms_at'] ?? 0) === 0 && !in_array($action, TERMS_FREE, true)) {
        fail('Please accept the terms of use to continue.', 403, 'terms');
    }
    // Campagne d'emails en cours : un petit lot part après la réponse (si le serveur le permet, lib/admin.php).
    if (campaign_waiting()) campaign_pump_later(3);
    // Les envois de fichier arrivent en multipart : leurs champs sont dans $_POST.
    $data = !$isPost ? $_GET : ($action === 'upload' ? $_POST : input_json());
    $fn = 'api_' . $action;
    $res = $fn($data, $user);
    meta_after($action, $data, $res, $user);   // événement Meta de l'action (lib/meta.php)
    // Parcours du créateur : recalcul si besoin, et célébrations en attente (« _journey », lib/journey.php).
    $res += journey_after($action, $isPost, $user);
    // Premiers pas : première carte, première action utile (horodatages d'activation, lib/onboarding.php).
    onboarding_after($action, $isPost, $user);
    // Modifications d'invités en attente d'email : envoyées dès que leur fenêtre de regroupement est passée.
    share_digests();
    ok($res);
} catch (PDOException $e) {
    tx_rollback();
    error_log('studioma ' . $action . ': ' . $e->getMessage());
    $busy = stripos($e->getMessage(), 'locked') !== false || stripos($e->getMessage(), 'busy') !== false;
    out(['error' => $busy ? 'busy' : 'server', 'message' => $busy ? 'The service is busy. Please try again.' : 'Something went wrong. Please try again.'], $busy ? 503 : 500);
} catch (Throwable $e) {
    tx_rollback();
    error_log('studioma ' . $action . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    out(['error' => 'server', 'message' => 'Something went wrong. Please try again.'], 500);
}
