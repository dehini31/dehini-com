<?php
/** @var string $slug @var array $s */
$cases = cases();
$others = array_diff_key(services(), [$slug => 1]);
?>
<section class="page-hero svc-hero">
  <div class="wrap">
    <?= breadcrumbs_html([['Expertises', 'services'], [$s['name'], 'services/' . $slug]]) ?>
    <p class="eyebrow"><span class="svc-n-inline"><?= e($s['n']) ?></span> <?= e($s['name']) ?></p>
    <h1 class="page-title"><?= accent($s['h1']) ?></h1>
    <p class="page-lead"><?= e($s['intro']) ?></p>
    <div class="cta-row">
      <?= btn(url('contact') . '?besoin=' . $slug, 'Parler de mon projet', 'btn btn-accent', ['data-track' => 'service_contact']) ?>
      <?= btn(url('diagnostic'), 'Faire le diagnostic', 'btn btn-outline', ['data-track' => 'diagnostic_cta']) ?>
    </div>
  </div>
</section>

<section class="sec" aria-labelledby="svc-items-t">
  <div class="wrap">
    <?= section_head('Ce que je fais', 'Le périmètre de *l\'intervention*.', '', 'h2', 'svc-items-t') ?>
    <div class="item-grid">
      <?php foreach ($s['items'] as $i => [$t, $d]): ?>
        <article class="item reveal"><span class="item-n" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="sec sec-paper2" aria-labelledby="svc-for-t">
  <div class="wrap two-col">
    <div class="reveal">
      <h2 id="svc-for-t" class="sec-title sm">Pour qui ?</h2>
      <ul class="check-list big"><?php foreach ($s['for'] as $f): ?><li><?= icon('arrow-right') ?><span><?= e($f) ?></span></li><?php endforeach ?></ul>
    </div>
    <div class="reveal">
      <h2 class="sec-title sm">Livrables possibles</h2>
      <ul class="deliv-list"><?php foreach ($s['deliverables'] as $d): ?><li><?= icon('file-check') ?><span><?= e($d) ?></span></li><?php endforeach ?></ul>
      <p class="muted small">Le périmètre exact est défini ensemble après un premier échange.</p>
    </div>
  </div>
</section>

<section class="sec" aria-labelledby="svc-method-t">
  <div class="wrap">
    <?= section_head('Méthode', 'Une intervention qui *s\'inscrit* dans une méthode.', 'Quel que soit le point d\'entrée, je relie le travail aux six étapes de mon approche : comprendre, positionner, sensibiliser, construire, développer, optimiser.', 'h2', 'svc-method-t') ?>
    <ol class="mini-steps reveal"><?php foreach (approche() as $i => $st): ?><li><span><?= sprintf('%02d', $i + 1) ?></span><?= e($st['verb']) ?></li><?php endforeach ?></ol>
    <p class="reveal"><a class="link-arrow" href="<?= e(url('approche')) ?>">Voir la méthode en détail <?= icon('arrow-right') ?></a></p>
  </div>
</section>

<?php if ($s['cases']): ?>
<section class="sec sec-paper2 cases" aria-labelledby="svc-cases-t">
  <div class="wrap">
    <?= section_head('Études de cas', 'Exemples *concrets*.', '', 'h2', 'svc-cases-t') ?>
    <div class="case-grid">
      <?php foreach ($s['cases'] as $c): if (isset($cases[$c])): ?><?= case_card($c, $cases[$c], '(min-width: 900px) 30vw, 90vw') ?><?php endif; endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>

<section class="sec" aria-labelledby="svc-other-t">
  <div class="wrap narrow">
    <h2 id="svc-other-t" class="sec-title sm">Expertises complémentaires</h2>
    <?= service_links(array_keys($others)) ?>
  </div>
</section>

<?= diag_band() ?>
