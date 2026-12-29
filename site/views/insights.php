<?php /** @var array $posts @var string $cat @var bool $dbOk */ ?>
<section class="page-hero">
  <div class="wrap">
    <?= breadcrumbs_html([['Insights', 'insights']]) ?>
    <p class="eyebrow">Insights</p>
    <h1 class="page-title">Comprendre <em>avant</em> d'agir.</h1>
    <p class="page-lead">Des analyses et des contenus éducatifs sur la visibilité digitale, le positionnement des marques, la compétitivité des PME, le marketing B2B et B2C, l'acquisition de clients, l'intelligence artificielle et la transformation digitale.</p>
    <nav class="cat-nav" aria-label="Catégories">
      <a href="<?= e(url('insights')) ?>"<?= $cat === '' ? ' aria-current="page"' : '' ?>>Tous</a>
      <?php foreach (POST_CATEGORIES as $k => $label): ?><a href="<?= e(url('insights')) ?>?categorie=<?= e($k) ?>"<?= $cat === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach ?>
    </nav>
  </div>
</section>

<section class="sec insights-list" aria-label="Articles">
  <div class="wrap">
    <?php if ($posts): ?>
      <div class="post-grid"><?php foreach ($posts as $p): ?><?= post_card($p, 'h2') ?><?php endforeach ?></div>
    <?php else: ?>
      <div class="empty reveal">
        <?= art_field('art-empty', false) ?>
        <h2 class="sec-title sm"><?= $dbOk ? ($cat !== '' ? 'Aucun article dans cette catégorie pour le moment.' : 'Les premiers articles arrivent bientôt.') : 'Les articles sont momentanément indisponibles.' ?></h2>
        <p>En attendant, le diagnostic vous donne un premier regard sur votre présence digitale en quelques minutes.</p>
        <?= btn(url('diagnostic'), 'Faire le diagnostic', 'btn btn-accent', ['data-track' => 'diagnostic_cta']) ?>
      </div>
    <?php endif ?>
  </div>
</section>
