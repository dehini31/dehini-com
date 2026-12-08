<?php
/** @var string $slug @var array $c @var string $type */
$all = cases();
$keys = array_keys($all);
$pos = array_search($slug, $keys, true);
$next = $keys[($pos + 1) % count($keys)];
$i = $c['image'];
?>
<article class="case" style="--cc:<?= e($c['color']) ?>">
  <header class="page-hero case-hero">
    <div class="wrap">
      <?= breadcrumbs_html([['Réalisations', 'realisations'], [$c['name'], 'realisations/' . $slug]]) ?>
      <p class="cc-meta"><span class="tag tag-<?= e($c['type']) ?>"><?= e($type) ?></span><span><?= e($c['sector']) ?></span></p>
      <h1 class="page-title"><span class="case-name"><?= e($c['name']) ?></span> <?= e($c['title']) ?></h1>
      <p class="page-lead"><?= e($c['summary']) ?></p>
      <dl class="case-facts">
        <div><dt>Rôle</dt><dd><?= e($c['role']) ?></dd></div>
        <div><dt>Période</dt><dd><?= e($c['period']) ?></dd></div>
        <div><dt>Nature</dt><dd><?= e($type) ?></dd></div>
      </dl>
    </div>
  </header>

  <?php if ($i): ?>
  <figure class="wrap case-media<?= !empty($i['portrait']) ? ' is-portrait' : '' ?>">
    <?= picture($i['base'], $i['widths'], $i['alt'], $i['w'], $i['h'], !empty($i['portrait']) ? '(min-width: 900px) 360px, 80vw' : '(min-width: 1200px) 1100px, 94vw', false) ?>
    <?php if (empty($i['portrait'])): ?><figcaption>Capture réelle de la plateforme.</figcaption><?php else: ?><figcaption>Photo réelle.</figcaption><?php endif ?>
  </figure>
  <?php endif ?>

  <div class="wrap case-body">
    <nav class="case-toc" aria-label="Sommaire de l'étude de cas">
      <ol><li><a href="#contexte">Contexte</a></li><li><a href="#probleme">Problématique</a></li><li><a href="#strategie">Stratégie</a></li><li><a href="#solutions">Solutions</a></li><li><a href="#livrables">Livrables</a></li><li><a href="#resultats">Résultats</a></li></ol>
    </nav>
    <div class="case-text">
      <section id="contexte" class="reveal"><h2><span>01</span>Contexte</h2><p><?= e($c['context']) ?></p></section>
      <section id="probleme" class="reveal"><h2><span>02</span>Problématique</h2><p><?= e($c['problem']) ?></p></section>
      <section id="strategie" class="reveal"><h2><span>03</span>Stratégie</h2><p class="case-strat"><?= e($c['strategy']) ?></p></section>
      <section id="solutions" class="reveal"><h2><span>04</span>Solutions mises en place</h2><ul class="check-list"><?php foreach ($c['solutions'] as $s): ?><li><?= icon('check') ?><span><?= e($s) ?></span></li><?php endforeach ?></ul></section>
      <section id="livrables" class="reveal"><h2><span>05</span>Livrables</h2><ul class="chips big"><?php foreach ($c['deliverables'] as $d): ?><li><?= e($d) ?></li><?php endforeach ?></ul></section>
      <section id="resultats" class="reveal"><h2><span>06</span>Résultats</h2>
        <?php if ($c['results']): ?><ul class="check-list"><?php foreach ($c['results'] as $r): ?><li><?= icon('circle-check') ?><span><?= e($r) ?></span></li><?php endforeach ?></ul><?php endif ?>
        <?php if ($c['results_note'] !== ''): ?><p class="note"><?= icon('info') ?><span><?= e($c['results_note']) ?></span></p><?php endif ?>
        <?php if (!$c['results'] && $c['results_note'] === ''): ?><p class="note"><?= icon('info') ?><span>Aucun résultat chiffré n'est publié pour ce projet.</span></p><?php endif ?>
      </section>
      <?php if ($c['links']): ?>
        <p class="case-links"><?php foreach ($c['links'] as [$href, $label]): ?><?= btn($href, $label, 'btn btn-dark') ?><?php endforeach ?></p>
      <?php endif ?>
    </div>
  </div>
</article>

<section class="sec sec-paper2" aria-labelledby="case-svc-t">
  <div class="wrap two-col">
    <div class="reveal">
      <h2 id="case-svc-t" class="sec-title sm">Expertises mobilisées</h2>
      <?= service_links($c['services']) ?>
    </div>
    <div class="reveal next-case">
      <p class="eyebrow">Étude suivante</p>
      <a class="next-link" href="<?= e(url('realisations/' . $next)) ?>"><span class="cc-name"><?= e($all[$next]['name']) ?></span><span><?= e($all[$next]['title']) ?></span><?= icon('arrow-right') ?></a>
    </div>
  </div>
</section>

<?= diag_band('Un enjeu *comparable* dans votre entreprise ?', 'Faites le point en quelques minutes avec le diagnostic, ou présentez-moi directement votre projet.') ?>
