<?php
/** @var string $slug @var array $s */
$cases = cases();
?>
<section class="page-hero sector-hero">
  <div class="wrap">
    <?= breadcrumbs_html([['Secteurs', 'secteurs'], [$s['name'], 'secteurs/' . $slug]]) ?>
    <p class="eyebrow"><?= icon($s['icon']) ?> <?= e($s['name']) ?></p>
    <h1 class="page-title"><?= accent($s['h1']) ?></h1>
    <p class="page-lead"><?= e($s['intro']) ?></p>
    <div class="cta-row">
      <?= btn(url('diagnostic'), 'Demander un diagnostic', 'btn btn-accent', ['data-track' => 'diagnostic_cta']) ?>
      <a class="btn btn-outline" href="<?= e(wa_url('Bonjour Mohammed, je travaille dans le secteur « ' . $s['name'] . ' » et je souhaite échanger sur notre stratégie digitale.')) ?>" target="_blank" rel="noopener" data-track="whatsapp"><?= icon('message-circle') ?><span>Échanger sur WhatsApp</span></a>
    </div>
  </div>
</section>

<section class="sec" aria-label="Enjeux et réponses">
  <div class="wrap two-col versus">
    <div class="reveal">
      <h2 class="sec-title sm">Les enjeux que je rencontre</h2>
      <ul class="vs-list is-problem"><?php foreach ($s['challenges'] as $c): ?><li><?= icon('circle-alert') ?><span><?= e($c) ?></span></li><?php endforeach ?></ul>
    </div>
    <div class="reveal">
      <h2 class="sec-title sm">Ce que nous pouvons <em>construire</em></h2>
      <ul class="vs-list is-answer"><?php foreach ($s['answers'] as $a): ?><li><?= icon('circle-check') ?><span><?= e($a) ?></span></li><?php endforeach ?></ul>
    </div>
  </div>
</section>

<section class="sec sec-paper2" aria-labelledby="xp-t">
  <?php $one = count($s['cases']) === 1; ?>
  <div class="wrap<?= $one ? ' xp-split' : '' ?>">
    <div class="reveal">
      <p class="eyebrow">Expérience dans ce secteur</p>
      <h2 id="xp-t" class="quote-like"><?= e($s['experience']) ?></h2>
    </div>
    <?php if ($s['cases']): ?>
    <div class="case-grid<?= $one ? ' is-one' : '' ?>">
      <?php foreach ($s['cases'] as $c): if (isset($cases[$c])): ?><?= case_card($c, $cases[$c], $one ? '(min-width: 900px) 420px, 90vw' : '(min-width: 900px) 30vw, 90vw') ?><?php endif; endforeach ?>
    </div>
    <?php endif ?>
  </div>
</section>

<section class="sec" aria-labelledby="sec-svc-t">
  <div class="wrap narrow">
    <h2 id="sec-svc-t" class="sec-title sm">Expertises mobilisées</h2>
    <?= service_links($s['services']) ?>
  </div>
</section>

<?= diag_band('Où en est votre entreprise dans *son marché* ?') ?>
