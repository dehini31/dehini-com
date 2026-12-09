<?php
/** @var array $post @var array $related */
$cat = POST_CATEGORIES[$post['category']] ?? 'Insights';
$pi = portrait_img();
?>
<article class="article">
  <header class="page-hero article-hero">
    <div class="wrap narrow">
      <?= breadcrumbs_html([['Insights', 'insights'], [$post['title'], 'insights/' . $post['slug']]]) ?>
      <p class="pc-meta"><a href="<?= e(url('insights')) ?>?categorie=<?= e($post['category']) ?>"><?= e($cat) ?></a><time datetime="<?= e(date('Y-m-d', (int) $post['published'])) ?>"><?= e(date_fr((int) $post['published'])) ?></time><span><?= reading_minutes((string) $post['body']) ?> min de lecture</span></p>
      <h1 class="page-title article-title"><?= e($post['title']) ?></h1>
      <?php if ($post['excerpt'] !== ''): ?><p class="page-lead"><?= e($post['excerpt']) ?></p><?php endif ?>
      <p class="byline"><img src="<?= e($pi['src']) ?>" width="44" height="44" alt="" loading="lazy" decoding="async"><span>Par <a href="<?= e(url('a-propos')) ?>" rel="author">Mohammed Dehini</a></span></p>
    </div>
  </header>
  <?php if ($post['cover'] !== ''): ?>
    <figure class="wrap article-cover"><img src="<?= e($post['cover']) ?>" alt="<?= e($post['cover_alt']) ?>" width="1200" height="675" fetchpriority="high"></figure>
  <?php endif ?>
  <div class="wrap narrow prose">
    <?= markdown((string) $post['body']) ?>
  </div>
  <aside class="wrap narrow article-cta" aria-label="Pour aller plus loin">
    <p class="eyebrow">Pour aller plus loin</p>
    <p class="foot-title">Où en est <em>votre</em> entreprise ?</p>
    <p>Le diagnostic de maturité digitale vous donne un résultat indicatif et vos trois priorités en quelques minutes.</p>
    <div class="cta-row"><?= btn(url('diagnostic'), 'Faire le diagnostic', 'btn btn-accent', ['data-track' => 'diagnostic_cta']) ?><?= btn(url('contact'), 'Me contacter', 'btn btn-outline') ?></div>
  </aside>
</article>

<?php if ($related): ?>
<section class="sec sec-paper2" aria-labelledby="related-t">
  <div class="wrap">
    <h2 id="related-t" class="sec-title sm reveal">À lire aussi</h2>
    <div class="post-grid"><?php foreach ($related as $p): ?><?= post_card($p) ?><?php endforeach ?></div>
  </div>
</section>
<?php endif ?>
