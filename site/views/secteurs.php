<section class="page-hero">
  <div class="wrap">
    <?= breadcrumbs_html([['Secteurs', 'secteurs']]) ?>
    <p class="eyebrow">Secteurs</p>
    <h1 class="page-title">Chaque marché a ses <em>règles</em>. Votre stratégie aussi.</h1>
    <p class="page-lead">J'ai travaillé dans l'immobilier, l'industrie textile, le commerce en ligne, la fintech et la santé. Ces pages résument les enjeux que je rencontre le plus souvent et la manière dont je les aborde.</p>
  </div>
</section>

<section class="sec" aria-label="Secteurs accompagnés">
  <div class="wrap sector-cards">
    <?php foreach (secteurs() as $k => $s): ?>
      <article class="sector-card reveal">
        <span class="sc-icon"><?= icon($s['icon']) ?></span>
        <h2><a href="<?= e(url('secteurs/' . $k)) ?>"><?= e($s['name']) ?></a></h2>
        <p><?= e($s['intro']) ?></p>
        <ul class="mini-list"><?php foreach (array_slice($s['challenges'], 0, 3) as $c): ?><li><?= e($c) ?></li><?php endforeach ?></ul>
        <span class="cc-more" aria-hidden="true">Voir l'approche <?= icon('arrow-right') ?></span>
      </article>
    <?php endforeach ?>
  </div>
</section>

<section class="sec sec-paper2" aria-labelledby="other-sector-t">
  <div class="wrap narrow reveal">
    <h2 id="other-sector-t" class="sec-title sm">Votre secteur n'est pas dans la liste ?</h2>
    <p>La méthode reste la même : comprendre votre marché, clarifier votre valeur, puis construire la présence et l'acquisition adaptées. Présentez-moi votre activité.</p>
    <div class="cta-row"><?= btn(url('contact'), 'Présenter mon entreprise', 'btn btn-accent') ?><?= btn(url('diagnostic'), 'Faire le diagnostic', 'btn btn-outline', ['data-track' => 'diagnostic_cta']) ?></div>
  </div>
</section>
