<?php $steps = approche(); ?>
<section class="page-hero">
  <div class="wrap">
    <?= breadcrumbs_html([['Approche', 'approche']]) ?>
    <p class="eyebrow">Mon approche</p>
    <h1 class="page-title">De la valeur <em>cachée</em> à la valeur <em>choisie</em>, en six étapes.</h1>
    <p class="page-lead">Le digital n'est pas un point de départ : c'est un amplificateur. Il rend visible ce qui est clair, et il amplifie aussi la confusion. Ma méthode commence donc par comprendre et positionner, avant de construire et d'acquérir — puis elle mesure, pour améliorer.</p>
    <ol class="step-index" aria-label="Les six étapes">
      <?php foreach ($steps as $i => $s): ?><li><a href="#<?= e($s['slug']) ?>"><span><?= sprintf('%02d', $i + 1) ?></span><?= e($s['verb']) ?></a></li><?php endforeach ?>
    </ol>
  </div>
</section>

<section class="sec approche-detail" aria-label="Détail de la méthode">
  <div class="wrap">
    <div class="method" data-step="all">
      <div class="method-art"><div class="sticky"><?= art_method() ?><p class="method-cap" aria-hidden="true"><span class="mc-n">01</span> <span class="mc-t"><?= e($steps[0]['verb']) ?></span></p></div></div>
      <ol class="method-steps is-detail">
        <?php foreach ($steps as $i => $s): ?>
          <li class="mstep" data-n="<?= $i + 1 ?>" id="<?= e($s['slug']) ?>">
            <p class="mstep-n" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></p>
            <h2><span class="mstep-verb"><?= e($s['verb']) ?></span><span class="mstep-title"><?= e($s['title']) ?></span></h2>
            <p><?= e($s['text']) ?></p>
            <ul class="check-list"><?php foreach ($s['points'] as $pt): ?><li><?= icon('check') ?><span><?= e($pt) ?></span></li><?php endforeach ?></ul>
            <p class="mstep-deliv"><?= icon('file-text') ?><span>Livrable : <?= e($s['deliverable']) ?></span></p>
          </li>
        <?php endforeach ?>
      </ol>
    </div>
  </div>
</section>

<section class="sec sec-paper2 principles" aria-labelledby="principles-t">
  <div class="wrap">
    <?= section_head('Mes principes', 'Ce que vous pouvez *attendre* de cet accompagnement.', '', 'h2', 'principles-t') ?>
    <div class="principle-grid">
      <div class="principle reveal"><?= icon('target') ?><h3>Des objectifs commerciaux, pas des livrables pour eux-mêmes</h3><p>Chaque action est reliée à un objectif : être trouvé, être compris, être contacté, être choisi.</p></div>
      <div class="principle reveal"><?= icon('scale') ?><h3>Le bon ordre et la bonne taille</h3><p>Je recommande ce qui est utile à votre stade et à vos moyens. Une PME n'a pas besoin de la même chose qu'un grand groupe.</p></div>
      <div class="principle reveal"><?= icon('eye') ?><h3>De la transparence</h3><p>Des indicateurs simples, partagés, et des résultats présentés tels qu'ils sont : aucun chiffre embelli.</p></div>
      <div class="principle reveal"><?= icon('wrench') ?><h3>Du conseil qui se met en œuvre</h3><p>J'ai construit des marques, des boutiques et des plateformes : je conseille ce que je sais réaliser, et je peux le réaliser.</p></div>
    </div>
  </div>
</section>

<section class="sec formats" aria-labelledby="formats-t">
  <div class="wrap">
    <?= section_head('Formats d\'accompagnement', 'Trois façons de *travailler ensemble*.', 'Le périmètre et le budget sont définis après un premier échange : chaque proposition est personnalisée.', 'h2', 'formats-t') ?>
    <div class="format-grid">
      <article class="format reveal"><p class="format-k">Pour commencer</p><h3>Diagnostic stratégique</h3><p>Un état des lieux de votre positionnement et de votre présence digitale, avec les priorités à traiter et une feuille de route.</p><?= btn(url('diagnostic'), 'Faire le diagnostic en ligne', 'link-arrow') ?></article>
      <article class="format reveal"><p class="format-k">Pour construire</p><h3>Mission de conseil et de mise en œuvre</h3><p>Positionnement, écosystème digital, campagnes ou automatisation : une mission au périmètre défini, avec des livrables clairs.</p><?= btn(url('contact'), 'Présenter votre projet', 'link-arrow') ?></article>
      <article class="format reveal"><p class="format-k">Pour durer</p><h3>Accompagnement dans la durée</h3><p>Un regard externe régulier sur votre marketing : pilotage des actions, analyse des résultats et ajustements.</p><?= btn(url('contact') . '?besoin=marketing-acquisition', 'En parler', 'link-arrow') ?></article>
    </div>
  </div>
</section>

<?= diag_band() ?>
