<section class="page-hero">
  <div class="wrap">
    <?= breadcrumbs_html([['Expertises', 'services']]) ?>
    <p class="eyebrow">Expertises</p>
    <h1 class="page-title">Quatre expertises, <em>un seul fil conducteur</em> : vos objectifs commerciaux.</h1>
    <p class="page-lead">Stratégie, outils, acquisition et automatisation se renforcent quand ils sont pensés ensemble. Selon votre situation, j'interviens sur un domaine précis ou sur l'ensemble du parcours.</p>
  </div>
</section>

<section class="sec services-list" aria-label="Les expertises">
  <div class="wrap">
    <?php foreach (services() as $k => $s): ?>
      <article class="svc reveal" id="<?= e($k) ?>">
        <div class="svc-head">
          <span class="svc-n" aria-hidden="true"><?= e($s['n']) ?></span>
          <span class="svc-icon"><?= icon($s['icon']) ?></span>
          <h2 class="svc-name"><a href="<?= e(url('services/' . $k)) ?>"><?= e($s['name']) ?></a></h2>
          <p class="svc-short"><?= e($s['short']) ?></p>
        </div>
        <ul class="svc-items">
          <?php foreach ($s['items'] as [$t, $d]): ?><li><h3><?= e($t) ?></h3><p><?= e($d) ?></p></li><?php endforeach ?>
        </ul>
        <p class="svc-go"><?= btn(url('services/' . $k), 'Découvrir « ' . $s['name'] . ' »', 'btn btn-outline') ?></p>
      </article>
    <?php endforeach ?>
  </div>
</section>

<section class="sec sec-paper2" aria-labelledby="no-grid-t">
  <div class="wrap narrow reveal">
    <h2 id="no-grid-t" class="sec-title sm">Pourquoi pas de <em>grille tarifaire</em> ?</h2>
    <p>Parce qu'un même besoin — « être plus visible » — ne demande pas la même réponse pour un industriel, un laboratoire ou une boutique en ligne. Je préfère comprendre votre situation, puis vous proposer un périmètre et un budget adaptés, par écrit.</p>
    <div class="cta-row"><?= btn(url('diagnostic'), 'Commencer par le diagnostic', 'btn btn-accent', ['data-track' => 'diagnostic_cta']) ?><?= btn(url('contact'), 'Décrire mon besoin', 'btn btn-outline') ?></div>
  </div>
</section>
