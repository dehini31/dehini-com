<?php /** En-tête des pages intérieures. Variables : $kicker, $title (HTML), $sub, $icon, $actions (HTML facultatif). */ ?>
<section class="page-head">
  <div class="wrap page-head-grid">
    <div>
      <p class="kicker"><span class="sig"></span><span><?= $kicker ?></span></p>
      <h1><?= $title ?></h1>
      <?php if (!empty($sub)): ?><p class="lead"><?= $sub ?></p><?php endif; ?>
      <?php if (!empty($actions)): ?><div class="hero-ctas"><?= $actions ?></div><?php endif; ?>
    </div>
    <div class="ph-art" aria-hidden="true">
      <span class="ph-ring"></span><span class="ph-ring r2"></span>
      <img src="<?= e(rel_url('assets/symbol.webp')) ?>" width="542" height="337" alt="">
      <?php if (!empty($icon)): ?><span class="ph-badge"><?= icon($icon) ?></span><?php endif; ?>
    </div>
  </div>
</section>
