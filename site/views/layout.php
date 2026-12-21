<?php
/** @var array $p @var string $lang @var string $route @var string $canonical @var bool $noindex @var array $graph */
$title = (string) $p['title'];
$desc = (string) ($p['desc'] ?? '');
$og = (string) ($p['og_image'] ?? '');
$ogUrl = $og !== '' ? abs_url(preg_replace('/\?.*$/', '', $og) ?? $og) : abs_url('/site/assets/img/og-default.jpg');
$trackers = setting('gtm_id') !== '' || setting('ga4_id') !== '' || setting('meta_pixel_id') !== '';
$current = explode('/', $route)[0];
?><!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta name="robots" content="<?= $noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large' ?>">
<?php if (setting('gsc_verification') !== ''): ?><meta name="google-site-verification" content="<?= e(setting('gsc_verification')) ?>">
<?php endif ?>
<meta name="author" content="Mohammed Dehini">
<meta name="theme-color" content="#f6f2e9">
<meta property="og:type" content="<?= e($p['og_type'] ?? 'website') ?>">
<meta property="og:site_name" content="Mohammed Dehini">
<meta property="og:locale" content="<?= ['fr' => 'fr_DZ', 'en' => 'en_US', 'ar' => 'ar_DZ'][$lang] ?>">
<?php if (!$noindex && in_array($route, DH_I18N_ROUTES, true)): foreach (DH_LANGS as $hl): ?><link rel="alternate" hreflang="<?= e($hl) ?>" href="<?= e(abs_url(lang_url($hl, $route))) ?>">
<?php endforeach ?><link rel="alternate" hreflang="x-default" href="<?= e(abs_url(lang_url('fr', $route))) ?>">
<?php endif ?>
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($ogUrl) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($title) ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<meta name="twitter:image" content="<?= e($ogUrl) ?>">
<link rel="icon" href="/site/assets/img/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/site/assets/img/apple-touch-icon.png">
<link rel="stylesheet" href="<?= e(asset('site.css')) ?>">
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?= data_block('dh-cfg', client_config($p)) ?>
<script src="<?= e(asset('site.js')) ?>" defer></script>
<?php foreach ($p['scripts'] ?? [] as $s): ?><script src="<?= e(asset($s)) ?>" defer></script>
<?php endforeach ?>
</head>
<body class="<?= e($p['body_class'] ?? '') ?>">
<a class="skip" href="#main">Aller au contenu</a>
<header class="site-head" id="top">
  <a class="logo" href="<?= e(url()) ?>">dehini<span>.</span><span class="sr-only"> — Mohammed Dehini, accueil</span></a>
  <button class="menu-btn" type="button" aria-expanded="false" aria-controls="main-nav"><span class="menu-label ml-open">Menu</span><span class="menu-label ml-close">Fermer</span></button>
  <nav class="main-nav" id="main-nav" aria-label="Navigation principale">
    <?php foreach (nav_items() as [$r, $label]): ?><a href="<?= e(url($r)) ?>"<?= $current === $r ? ' aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach ?>
    <a class="pill nav-cta" href="<?= e(url('prochaine-etape')) ?>"<?= $current === 'prochaine-etape' ? ' aria-current="page"' : '' ?>>Prochaine étape <span aria-hidden="true">↗</span></a>
  </nav>
  <nav class="lang-sw" aria-label="Langue — Language — اللغة"><?php foreach (['fr' => 'FR', 'en' => 'EN', 'ar' => 'ع'] as $hl => $hn): ?><a href="<?= e(lang_url($hl, in_array($route, DH_I18N_ROUTES, true) ? $route : '')) ?>" hreflang="<?= $hl ?>" lang="<?= $hl ?>"<?= $hl === $lang ? ' aria-current="true"' : '' ?>><?= $hn ?></a><?php endforeach ?></nav>
</header>

<main id="main">
<?= $p['content'] ?>
</main>

<?php if (empty($p['no_foot_cta'])): ?>
<div class="wrap foot-strip"><?= strip('Vous avez un projet en tête ?', 'Choisir la suite', url('prochaine-etape'), 'Prochaine étape') ?></div>
<?php endif ?>

<footer class="site-foot">
  <div class="foot-main">
    <a class="logo" href="<?= e(url()) ?>">dehini<span>.</span><span class="sr-only"> — Mohammed Dehini, accueil</span></a>
    <a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?> <span aria-hidden="true">↗</span></a>
    <a href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener" data-track="whatsapp">WhatsApp <?= e(phone_display(setting('whatsapp'))) ?> <span aria-hidden="true">↗</span></a>
    <a class="to-top" href="#top">Haut de page <span aria-hidden="true">↑</span></a>
  </div>
  <div class="foot-links">
    <nav aria-labelledby="fh-sol"><p class="foot-h" id="fh-sol">Solutions</p><ul><?php foreach (services() as $k => $s): ?><li><a href="<?= e(url('services/' . $k)) ?>"><?= e($s['name']) ?></a></li><?php endforeach ?></ul></nav>
    <nav aria-labelledby="fh-sec"><p class="foot-h" id="fh-sec">Secteurs</p><ul><?php foreach (secteurs() as $k => $s): ?><li><a href="<?= e(url('secteurs/' . $k)) ?>"><?= e($s['name']) ?></a></li><?php endforeach ?></ul></nav>
    <nav aria-labelledby="fh-res"><p class="foot-h" id="fh-res">Ressources</p><ul>
      <li><a href="<?= e(url('a-propos')) ?>">À propos</a></li>
      <li><a href="<?= e(url('insights')) ?>">Insights</a></li>
      <li><a href="<?= e(url('diagnostic')) ?>">Diagnostic digital</a></li>
      <?php foreach (social_links() as $l): ?><li><a href="<?= e($l['href']) ?>" target="_blank" rel="noopener me"><?= e($l['label']) ?></a></li><?php endforeach ?>
    </ul></nav>
    <p class="foot-platforms"><span>Plateformes conçues sur dehini.com :</span> <a href="/impact/">Défi Impact</a> <a href="/studioma/">Studioma</a> <a href="/maillage/">Maillage</a> <a href="/metakpis/">Stats Meta KPIs</a> <a href="https://ecom.dehini.com/" target="_blank" rel="noopener">ecom.dehini.com</a></p>
  </div>
  <div class="foot-legal">
    <span>© <?= date('Y') ?> <span>Mohammed Dehini</span> · <span>Oran, Algérie</span></span>
    <a href="<?= e(url('confidentialite')) ?>">Confidentialité</a>
    <?php if ($trackers): ?><button type="button" class="linklike" data-consent-open>Gérer les cookies</button><?php endif ?>
  </div>
</footer>

<aside class="wa-dock" aria-label="Contact rapide"><a class="wa-float" href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener" data-track="whatsapp" aria-label="Écrire sur WhatsApp"><?= icon('message-circle') ?></a></aside>

<?php if ($trackers): ?>
<div class="consent" id="consent" role="dialog" aria-modal="false" aria-labelledby="consent-title" hidden>
  <p class="consent-title" id="consent-title">Mesure d'audience</p>
  <p>Avec votre accord, j'utilise des outils de mesure (Google) et de publicité (Meta) pour comprendre la fréquentation du site et l'efficacité des campagnes. Rien n'est chargé sans votre choix. <a href="<?= e(url('confidentialite')) ?>#cookies">En savoir plus</a></p>
  <div class="consent-opts" hidden>
    <label><input type="checkbox" data-consent="analytics"> Mesure d'audience (Google Analytics)</label>
    <label><input type="checkbox" data-consent="ads"> Publicité (Meta Pixel)</label>
  </div>
  <div class="consent-actions">
    <button type="button" class="btn btn-sm btn-dark" data-consent-all>Tout accepter</button>
    <button type="button" class="btn btn-sm btn-outline" data-consent-none>Tout refuser</button>
    <button type="button" class="linklike" data-consent-custom>Personnaliser</button>
    <button type="button" class="btn btn-sm btn-outline" data-consent-save hidden>Enregistrer mes choix</button>
  </div>
</div>
<?php endif ?>
</body>
</html>
