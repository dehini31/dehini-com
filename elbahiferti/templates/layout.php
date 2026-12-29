<?php
/** Gabarit commun des pages publiques. Variables : $p, $lang, $alt, $other, $canonical, $title, $desc, $noindex. */
$nav = $p['nav'] ?? '';
$links = [
    'home' => [url(''), t('Accueil', 'الرئيسية')],
    'analyses' => [url('analyses'), t('Nos analyses', 'تحاليلنا')],
    'couples' => [url('couples'), t('Couples', 'الأزواج')],
    'blog' => [url('blog'), t('Blog', 'المدونة')],
    'contact' => [url('contact'), t('Contact', 'اتصلوا بنا')],
];
$ogImage = $p['og_image'] ?? abs_url('assets/og-image.jpg');
$phones = lab_phones();
?><!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="theme-color" content="#173775">
<title><?= e($title) ?></title>
<?php if ($desc !== ''): ?><meta name="description" content="<?= e($desc) ?>">
<?php endif; ?>
<?php if ($noindex): ?><meta name="robots" content="noindex, follow">
<?php endif; ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<?php if (empty($p['no_alternates'])): ?>
<link rel="alternate" hreflang="fr" href="<?= e(canonical_url(substr((string) $alt['fr'], strlen(base_path()) + 1))) ?>">
<link rel="alternate" hreflang="ar" href="<?= e(canonical_url(substr((string) $alt['ar'], strlen(base_path()) + 1))) ?>">
<link rel="alternate" hreflang="x-default" href="<?= e(canonical_url(substr((string) $alt['fr'], strlen(base_path()) + 1))) ?>">
<?php endif; ?>
<meta property="og:title" content="<?= e($p['og_title'] ?? $title) ?>">
<?php if ($desc !== ''): ?><meta property="og:description" content="<?= e($desc) ?>">
<?php endif; ?>
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:type" content="<?= e($p['og_type'] ?? 'website') ?>">
<meta property="og:site_name" content="ELBAHI FERTI — DIAG PMA">
<meta property="og:locale" content="<?= $lang === 'ar' ? 'ar_DZ' : 'fr_DZ' ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" type="image/png" sizes="64x64" href="<?= e(rel_url('assets/favicon-64.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(rel_url('assets/apple-touch-icon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&amp;family=Montserrat:wght@500;600;700;800&amp;family=Noto+Sans+Arabic:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/site.css')) ?>">
<noscript><style>[data-reveal]{opacity:1;transform:none}</style></noscript>
<?php foreach ($p['preload'] ?? [] as $pre): ?><link rel="preload" as="image" href="<?= e(rel_url($pre)) ?>">
<?php endforeach; ?>
<script src="<?= e(asset('assets/site.js')) ?>" defer></script>
<?php foreach ($p['scripts'] ?? [] as $s): ?><script src="<?= e(asset('assets/' . $s . '.js')) ?>" defer></script>
<?php endforeach; ?>
<?php if (!empty($p['jsonld'])): ?><script type="application/ld+json"><?= json_encode($p['jsonld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif; ?>
</head>
<body class="<?= e($p['body_class'] ?? '') ?>" id="top">
<a class="skip" href="#main"><?= t('Aller au contenu', 'انتقل إلى المحتوى') ?></a>
<div id="progress" aria-hidden="true"></div>

<header class="site-head<?= !empty($p['solid_head']) ? ' scrolled solid' : '' ?>" id="siteHead">
  <div class="wrap">
    <a class="brand" href="<?= e(url('')) ?>" aria-label="ELBAHI FERTI — DIAG PMA, <?= e(t('accueil', 'الرئيسية')) ?>">
      <img src="<?= e(rel_url('assets/symbol.webp')) ?>" width="542" height="337" alt="">
      <span class="brand-txt"><b>ELBAHI FERTI</b><small>DIAG PMA</small></span>
    </a>
    <nav class="nav" id="nav" aria-label="<?= e(t('Navigation principale', 'القائمة الرئيسية')) ?>">
      <?php foreach ($links as $k => [$href, $label]): ?>
      <a href="<?= e($href) ?>"<?= $nav === $k ? ' class="on" aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a class="nav-pro" href="<?= e(url('espace-pro')) ?>"<?= $nav === 'pro' ? ' aria-current="page"' : '' ?>><?= icon('stethoscope') ?><?= t('Espace professionnel', 'فضاء المهنيين') ?></a>
    </nav>
    <div class="head-actions">
      <a class="lang" href="<?= e($alt[$other]) ?>" hreflang="<?= $other ?>" lang="<?= $other ?>" aria-label="<?= e(t('Afficher le site en arabe', 'عرض الموقع بالفرنسية')) ?>"><?= icon('languages') ?><span class="lang-label<?= $other === 'ar' ? ' ar-label' : '' ?>"><?= $other === 'ar' ? 'العربية' : 'Français' ?></span></a>
      <a class="pro-link<?= $nav === 'pro' ? ' on' : '' ?>" href="<?= e(url('espace-pro')) ?>" title="<?= e(t('Espace professionnel : médecins et cliniques', 'فضاء المهنيين: الأطباء والعيادات')) ?>"><?= icon('stethoscope') ?><span><?= t('Espace pro', 'المهنيون') ?></span></a>
      <a class="btn btn-pink btn-sm head-cta" href="<?= e(url('rendez-vous')) ?>"><?= icon('calendar-check') ?><span><?= t('Rendez-vous', 'احجزوا موعدًا') ?></span></a>
      <button class="burger" id="burger" type="button" aria-expanded="false" aria-controls="nav" aria-label="<?= e(t('Menu', 'القائمة')) ?>"><?= icon('menu') ?></button>
    </div>
  </div>
</header>

<main id="main">
<?= $p['content'] ?>
</main>

<footer class="site-foot">
  <div class="wrap">
    <div class="f-grid">
      <div>
        <img class="f-logo" src="<?= e(rel_url('assets/logo-white.webp')) ?>" width="760" height="488" alt="ELBAHI FERTI — DIAG PMA" loading="lazy">
        <p class="f-tag"><span><?= t('Votre fertilité, notre expertise.', 'خصوبتكم، خبرتنا.') ?></span><?php if ($lang === 'fr'): ?><span class="ar" lang="ar">خصوبتكم، خبرتنا</span><?php endif; ?></p>
        <a class="btn btn-wa btn-sm f-wa" href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span><?= t('Écrire sur WhatsApp', 'راسلونا عبر واتساب') ?></span></a>
      </div>
      <div>
        <h2 class="f-h"><?= t('Navigation', 'تصفّح') ?></h2>
        <ul>
          <?php foreach ($links as [$href, $label]): ?><li><a href="<?= e($href) ?>"><?= e($label) ?></a></li><?php endforeach; ?>
          <li><a href="<?= e(url('rendez-vous')) ?>"><?= t('Prendre rendez-vous', 'حجز موعد') ?></a></li>
          <li><a href="<?= e(url('espace-pro')) ?>"><?= t('Espace professionnel', 'فضاء المهنيين') ?></a></li>
        </ul>
      </div>
      <div>
        <h2 class="f-h"><?= t('Contact', 'اتصال') ?></h2>
        <ul>
          <li><?= e(lab_address()) ?></li>
          <?php if ($phones): ?><li><?php foreach ($phones as $i => $ph): ?><?= $i ? ' · ' : '' ?><a class="ltr" href="<?= e($ph['href']) ?>"><?= e($ph['label']) ?></a><?php endforeach; ?></li><?php endif; ?>
          <?php if (setting('email') !== ''): ?><li><a class="ltr" href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li><?php endif; ?>
          <?php $hours = setting($lang === 'ar' ? 'hours_ar' : 'hours_fr'); if ($hours !== ''): ?><li><?= nl2br(e($hours)) ?></li><?php endif; ?>
        </ul>
      </div>
    </div>
    <div class="f-bottom">
      <span>© <?= date('Y') ?> ELBAHI FERTI — DIAG PMA · <a href="<?= e(url('confidentialite')) ?>"><?= t('Confidentialité', 'سياسة الخصوصية') ?></a></span>
      <span><?= t('Identité visuelle &amp; site :', 'الهوية البصرية والموقع:') ?> <a href="https://dehini.com/">DEHINI Mohammed</a></span>
    </div>
  </div>
</footer>

<?php if (empty($p['nofab'])): ?>
<a class="fab" id="fab" href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('Écrire sur WhatsApp', 'راسلونا عبر واتساب')) ?>"><?= icon('whatsapp') ?><span><?= t('WhatsApp', 'واتساب') ?></span></a>
<?php endif; ?>
<?= isset($p['data']) ? data_block($p['data']) : '' ?>
</body>
</html>
