<?php /** Page introuvable. */ ?>
<section class="page-head slim nf">
  <div class="wrap narrow center">
    <img class="nf-sym" src="<?= e(rel_url('assets/symbol.webp')) ?>" width="542" height="337" alt="">
    <p class="kicker"><span class="sig"></span><span>404</span></p>
    <h1><?= t('Cette page est introuvable.', 'هذه الصفحة غير موجودة.') ?></h1>
    <p class="lead"><?= t('Le lien est peut-être ancien ou mal copié. Voici où aller :', 'ربما الرابط قديم أو منسوخ بشكل خاطئ. إليكم أين تذهبون:') ?></p>
    <div class="hero-ctas center-ctas">
      <a class="btn btn-pink" href="<?= e(url('')) ?>"><?= icon('house') ?><span><?= t('Accueil', 'الرئيسية') ?></span></a>
      <a class="btn btn-ghost" href="<?= e(url('analyses')) ?>"><span><?= t('Nos analyses', 'تحاليلنا') ?></span></a>
      <a class="btn btn-ghost" href="<?= e(url('rendez-vous')) ?>"><span><?= t('Rendez-vous', 'المواعيد') ?></span></a>
    </div>
  </div>
</section>
