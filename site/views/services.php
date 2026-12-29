<section class="page-hero">
  <div class="wrap">
    <?= breadcrumbs_html([['Solutions', 'services']]) ?>
    <p class="eyebrow">Solutions</p>
    <h1 class="page-title">De quoi votre entreprise <em>a-t-elle besoin</em> ?</h1>
    <p class="page-lead">Chaque solution part d'un besoin concret. Lisez celle qui vous ressemble, ou partez de votre situation : je vous aiderai à choisir par où commencer.</p>
    <div class="cta-row"><?= btn(url() . '#situations', 'Partir de ma situation', 'btn btn-accent') ?><?= btn(url('contact'), 'Me contacter', 'btn btn-outline') ?></div>
  </div>
</section>

<section class="sec services-list" aria-label="Les solutions">
  <div class="wrap">
    <?php foreach (services() as $k => $s): ?>
      <article class="svc reveal" id="<?= e($k) ?>">
        <div class="svc-head">
          <span class="svc-n" aria-hidden="true"><?= e($s['n']) ?></span>
          <span class="svc-icon"><?= icon($s['icon']) ?></span>
          <p class="svc-label"><?= e($s['name']) ?></p>
          <h2 class="svc-name"><a href="<?= e(url('services/' . $k)) ?>"><?= e($s['need']) ?></a></h2>
          <p class="svc-short"><?= e($s['short']) ?></p>
          <p class="svc-for-t">Pour vous si…</p>
          <ul class="svc-for"><?php foreach ($s['for'] as $f): ?><li><?= icon('check') ?><span><?= e($f) ?></span></li><?php endforeach ?></ul>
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
