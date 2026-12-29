<?php
/**
 * Administration du laboratoire : rendez-vous, médecins et cliniques, équipe, blog, réglages.
 * La page n'est qu'une coquille : tout est affiché par assets/admin.js à partir de admin/api.php.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/lib/bootstrap.php';
require dirname(__DIR__) . '/lib/icons.php';
require dirname(__DIR__) . '/lib/catalog.php';
require dirname(__DIR__) . '/lib/auth.php';
require dirname(__DIR__) . '/lib/blog.php';

security_headers(true);
header('Content-Type: text/html; charset=utf-8');

$state = 'login';
$user = null;
$error = '';
if (is_mirror()) {
    $state = 'mirror';
} else {
    try {
        if (setup_needed()) {
            $state = 'setup';
            setup_code(); // crée le fichier setup-code.txt dans le dossier des données s'il n'existe pas
        } elseif (!empty($_COOKIE[STAFF_SESSION])) {
            staff_session_start();
            $u = staff_user();
            if ($u) {
                $state = 'app';
                $_SESSION['staff']['seen'] = time();
                $user = [
                    'id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role'],
                    'role_label' => ROLE_LABELS[$u['role']] ?? $u['role'], 'rights' => ROLE_RIGHTS[$u['role']] ?? [], 'csrf' => $u['csrf'],
                ];
            }
            session_write_close();
        }
    } catch (Throwable $e) {
        error_log('[elbahiferti admin] ' . $e->getMessage());
        $state = 'down';
        $error = $e->getMessage();
    }
}

$labels = [];
foreach (APPT_STATUS_LABELS as $k => $l) $labels[$k] = $l['fr'];
$data = [
    'lang' => 'fr', 'api' => 'api.php', 'state' => $state, 'user' => $user, 'csrf' => $user['csrf'] ?? '',
    'site' => rel_url(''), 'official' => canonical_url(''),
    'catalog' => catalog_for_js(), 'statuses' => $labels,
    'sources' => ['site' => 'Formulaire du site', 'whatsapp' => 'Site + WhatsApp', 'pro' => 'Espace pro', 'admin' => 'Saisie accueil'],
    'who' => array_map(fn($w) => $w['fr'], WHO), 'slots' => array_map(fn($s) => $s['fr'], SLOTS),
    'pro_kinds' => PRO_KINDS, 'specialties' => PRO_SPECIALTIES, 'roles' => ROLE_LABELS,
    'categories' => array_map(fn($c) => $c['fr'], POST_CATEGORIES),
    'wa' => phone_intl(setting('whatsapp')),
    'address' => ['fr' => '11, Bd Ahmed Zabana (Rue Mascara), Sidi Yacine — 22000 Sidi Bel Abbès', 'ar' => '11، شارع أحمد زبانة (طريق معسكر)، سيدي ياسين — 22000 سيدي بلعباس'],
    'icons' => icons_for_js([
        'layout-dashboard', 'calendar-check', 'stethoscope', 'users', 'newspaper', 'settings', 'user', 'log-out', 'menu', 'x',
        'plus', 'search', 'download', 'refresh-cw', 'whatsapp', 'phone', 'pencil', 'trash-2', 'check', 'ban', 'rotate-ccw',
        'key-round', 'external-link', 'image', 'save', 'eye', 'circle-alert', 'clock', 'calendar', 'calendar-days', 'circle-check',
        'circle-x', 'user-check', 'user-x', 'user-plus', 'file-text', 'droplets', 'moon-star', 'sunrise', 'info', 'hand-heart',
        'circle-help', 'building-2', 'copy', 'filter', 'message-circle', 'bell', 'arrow-left', 'house',
    ]),
];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#173775">
<title>Administration — ELBAHI FERTI</title>
<link rel="icon" type="image/png" sizes="64x64" href="<?= e(rel_url('assets/favicon-64.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&amp;family=Montserrat:wght@500;600;700;800&amp;family=Noto+Sans+Arabic:wght@400;600&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/admin.css')) ?>">
<script src="<?= e(asset('assets/shared.js')) ?>" defer></script>
<script src="<?= e(asset('assets/admin.js')) ?>" defer></script>
</head>
<body class="adm adm-<?= e($state) ?>">
<?php if ($state === 'mirror'): ?>
<main class="gate"><div class="gate-card">
  <img src="<?= e(rel_url('assets/symbol.webp')) ?>" width="542" height="337" alt="">
  <h1>Administration</h1>
  <p>L'administration du laboratoire se trouve sur le site officiel :</p>
  <p><a class="btn" href="https://<?= EF_PRIMARY_HOST ?>/admin/">https://<?= EF_PRIMARY_HOST ?>/admin/</a></p>
</div></main>
<?php elseif ($state === 'down'): ?>
<main class="gate"><div class="gate-card">
  <h1>Administration indisponible</h1>
  <p class="err"><?= e($error) ?></p>
  <p>Vérifiez dans cPanel → « Sélectionner la version de PHP » que PHP 8 et l'extension <b>pdo_sqlite</b> sont actifs.</p>
</div></main>
<?php elseif ($state === 'setup'): ?>
<main class="gate"><div class="gate-card">
  <img src="<?= e(rel_url('assets/symbol.webp')) ?>" width="542" height="337" alt="">
  <h1>Installation de l'administration</h1>
  <p>Créez le premier compte administrateur. Le <b>code d'installation</b> se trouve dans le fichier
     <code>setup-code.txt</code> du dossier <code>elbahiferti-data</code>, à côté de <code>public_html</code>
     (cPanel → Gestionnaire de fichiers). Ce fichier est supprimé une fois le compte créé.</p>
  <form id="setupForm" class="stack" novalidate>
    <label>Code d'installation<input name="code" required autocomplete="off" placeholder="XXXX-XXXX-XXXX" dir="ltr"></label>
    <label>Votre nom<input name="name" required autocomplete="name"></label>
    <label>E-mail<input name="email" type="email" required autocomplete="username" dir="ltr"></label>
    <label>Mot de passe (8 caractères minimum)<input name="password" type="password" minlength="8" required autocomplete="new-password" dir="ltr"></label>
    <p class="form-msg" role="alert"></p>
    <button class="btn" type="submit">Créer le compte administrateur</button>
  </form>
</div></main>
<?php elseif ($state === 'login'): ?>
<main class="gate"><div class="gate-card">
  <img src="<?= e(rel_url('assets/symbol.webp')) ?>" width="542" height="337" alt="">
  <h1>Administration</h1>
  <p class="muted">ELBAHI FERTI — DIAG PMA</p>
  <form id="loginForm" class="stack" novalidate>
    <label>E-mail<input name="email" type="email" required autocomplete="username" dir="ltr"></label>
    <label>Mot de passe<input name="password" type="password" required autocomplete="current-password" dir="ltr"></label>
    <p class="form-msg" role="alert"></p>
    <button class="btn" type="submit">Se connecter</button>
  </form>
  <p class="muted small">Mot de passe oublié ? Demandez à l'administrateur de le réinitialiser (Équipe).</p>
</div></main>
<?php else: ?>
<div class="shell">
  <aside class="side" id="side">
    <a class="side-brand" href="<?= e(rel_url('')) ?>" target="_blank" rel="noopener">
      <img src="<?= e(rel_url('assets/symbol.webp')) ?>" width="542" height="337" alt=""><span><b>ELBAHI FERTI</b><small>Administration</small></span>
    </a>
    <nav class="side-nav" id="sideNav"></nav>
    <div class="side-user">
      <span class="who"><b><?= e($user['name']) ?></b><small><?= e($user['role_label']) ?></small></span>
      <button class="icon-btn" type="button" id="logoutBtn" title="Déconnexion" aria-label="Déconnexion"><?= icon('log-out') ?></button>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="icon-btn burger" type="button" id="burger" aria-label="Menu" aria-controls="side" aria-expanded="false"><?= icon('menu') ?></button>
      <h1 id="viewTitle">Tableau de bord</h1>
      <div class="top-actions" id="topActions"></div>
    </header>
    <main class="view" id="view" tabindex="-1"></main>
  </div>
</div>
<dialog class="modal" id="modal"><div class="modal-in"><button class="icon-btn modal-x" type="button" data-close aria-label="Fermer"><?= icon('x') ?></button><div id="modalBody"></div></div></dialog>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<?php endif; ?>
<?= '<script type="application/json" id="ef-data">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>' ?>
</body>
</html>
