<?php
/** @var array $projects @var array $lancer */
$cases = cases();
$types = case_types();
$byType = [];
$inShowcase = array_column(platforms(), 'case');
foreach ($cases as $slug => $c) $byType[$c['type']][$slug] = $c;
// Projets de l'admin (data.json) : un PDF peut être feuilleté dans la vitrine ou dans la grille.
$docs = [];
foreach ($projects as $i => $pr) {
    $pdf = local_pdf($pr['pdf'] ?? '');
    if ($pdf !== '') $docs[] = ['title' => one_line($pr['title'] ?? '', 120), 'pdf' => $pdf];
}
$pdfFor = function (string $re) use ($docs): ?array {
    if ($re === '') return null;
    foreach ($docs as $d) if (preg_match($re, $d['title'])) return $d;
    return null;
};
$bold = fn(string $s): string => preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', e($s)) ?? e($s);
?>
<section class="page-hero">
  <div class="wrap">
    <?= breadcrumbs_html([['Réalisations', 'realisations']]) ?>
    <p class="eyebrow">Réalisations</p>
    <h1 class="page-title">Des marques lancées, des plateformes en ligne, <em>des missions menées.</em></h1>
    <p class="page-lead">Trois natures de travaux, présentées séparément : les missions menées en poste, les projets que j'ai fondés ou conçus, et les réalisations pour des clients. Aucun résultat n'est affiché s'il n'est pas vérifiable.</p>
    <ul class="type-legend">
      <?php foreach ($types as $k => [$label, $txt]): ?><li><a href="#type-<?= e($k) ?>"><span class="tag tag-<?= e($k) ?>"><?= e($label) ?></span><span><?= e($txt) ?></span></a></li><?php endforeach ?>
    </ul>
  </div>
</section>

<section class="sec sec-dark showcase" id="plateformes" aria-labelledby="sc-t" data-showcase>
  <div class="wrap">
    <div class="sec-head reveal">
      <p class="eyebrow"><span class="pulse" aria-hidden="true"></span><?= count(platforms()) ?> plateformes en ligne</p>
      <h2 id="sc-t" class="sec-title">Conçues, développées et lancées <em>sur dehini.com</em>.</h2>
      <p class="sec-lead">De vraies plateformes, utilisables aujourd'hui. Ouvrez l'aperçu en direct pour les parcourir sans quitter la page.</p>
    </div>
    <div class="sc-list">
      <?php $n = 0; foreach (platforms() as $key => $pl): $c = $cases[$pl['case']]; $doc = $pdfFor($pl['pdf']); $n++; ?>
        <article class="sc-item reveal" id="pf-<?= e($pl['case']) ?>" style="--c:<?= e($pl['c']) ?>">
          <div class="sc-info">
            <p class="sc-cat"><span class="sc-n" aria-hidden="true"><?= sprintf('%02d', $n) ?></span><?= e($pl['type']) ?></p>
            <h3 class="sc-name"><?= e($c['name']) ?></h3>
            <p class="sc-type"><span class="tag tag-<?= e($c['type']) ?>"><?= e($types[$c['type']][0]) ?></span></p>
            <p class="sc-tagline"><?= e($pl['tagline']) ?></p>
            <p><?= e($c['summary']) ?></p>
            <dl class="sc-kpis"><?php foreach ($pl['kpis'] as [$v, $l]): ?><div><dt><?= e($v) ?></dt><dd><?= e($l) ?></dd></div><?php endforeach ?></dl>
            <div class="sc-actions">
              <a class="btn btn-light btn-sm" href="<?= e($pl['url']) ?>" target="_blank" rel="noopener"><span>Visiter</span><?= icon('arrow-up-right', 'btn-arrow') ?></a>
              <button type="button" class="btn btn-ghost-light btn-sm" data-live="<?= e($pl['url']) ?>" data-title="<?= e($c['name']) ?>" hidden><?= icon('play') ?><span>Aperçu en direct</span></button>
              <?php if ($doc): ?><button type="button" class="btn btn-ghost-light btn-sm" data-read="<?= e($doc['pdf']) ?>" data-title="<?= e($doc['title']) ?>" hidden><?= icon('book-open') ?><span>Feuilleter le PDF</span></button><?php endif ?>
              <a class="link-arrow light" href="<?= e(url('realisations/' . $pl['case'])) ?>">Étude de cas <?= icon('arrow-right') ?></a>
            </div>
          </div>
          <div class="sc-devices" aria-hidden="true">
            <div class="sc-browser"><div class="sc-bar"><span class="sc-dots"><i></i><i></i><i></i></span><span class="sc-url">dehini.com<?= e($pl['url']) ?></span></div>
              <div class="sc-screen"><?= picture($pl['img'], [640, 1200], '', 1200, 750, '(min-width: 900px) 560px, 92vw') ?></div></div>
            <div class="sc-phone"><div class="sc-screen"><img src="<?= e(asset('img/' . $pl['img'] . '-mobile-300.webp')) ?>" width="300" height="600" alt="" loading="lazy" decoding="async"></div></div>
          </div>
        </article>
      <?php endforeach ?>
    </div>
  </div>
</section>

<?php foreach ($types as $k => [$label, $txt]): if (empty($byType[$k])) continue;
  $grid = array_diff_key($byType[$k], array_flip($inShowcase));   // les plateformes de la vitrine ne sont pas répétées
  $online = array_intersect_key($byType[$k], array_flip($inShowcase)); ?>
<section class="sec cases<?= $k === 'product' ? ' sec-paper2' : '' ?>" id="type-<?= e($k) ?>" aria-labelledby="type-<?= e($k) ?>-t">
  <div class="wrap">
    <div class="sec-head reveal"><p class="eyebrow"><span class="tag tag-<?= e($k) ?>"><?= e($label) ?></span></p><h2 id="type-<?= e($k) ?>-t" class="sec-title sm"><?= e($txt) ?></h2></div>
    <?php if ($grid): ?>
    <div class="case-grid">
      <?php foreach ($grid as $slug => $c): ?><?= case_card($slug, $c, '(min-width: 900px) 30vw, 90vw') ?><?php endforeach ?>
    </div>
    <?php endif ?>
    <?php if ($online): ?>
    <div class="online-list<?= $grid ? '' : ' is-alone' ?>">
      <p class="ol-h"><?= icon('globe') ?><span><?= $grid ? 'Également dans cette catégorie, en ligne (présentées plus haut) :' : 'En ligne, présentée plus haut :' ?></span></p>
      <ul>
        <?php foreach ($online as $slug => $c): ?><li><a href="#pf-<?= e($slug) ?>"><strong><?= e($c['name']) ?></strong> — <?= e($c['title']) ?></a> <a class="link-arrow" href="<?= e(url('realisations/' . $slug)) ?>">Étude de cas <?= icon('arrow-right') ?></a></li><?php endforeach ?>
      </ul>
    </div>
    <?php endif ?>
  </div>
</section>
<?php endforeach ?>

<?php if ($projects): ?>
<section class="sec" id="projets" aria-labelledby="projets-t">
  <div class="wrap">
    <div class="sec-head reveal"><p class="eyebrow">Autres travaux</p><h2 id="projets-t" class="sec-title sm">Projets, outils et documents.</h2></div>
    <div class="proj-grid">
      <?php foreach ($projects as $pr):
        $title = one_line($pr['title'] ?? '', 120); if ($title === '') continue;
        $href = trim((string) ($pr['url'] ?? ''));
        $href = preg_match('~^(https://|/)~', $href) ? $href : '';
        $pdf = local_pdf($pr['pdf'] ?? '');
        $img = local_img($pr['img'] ?? '');
        $stack = array_filter(array_map(fn($x) => one_line($x, 40), is_array($pr['stack'] ?? null) ? $pr['stack'] : []));
      ?>
        <article class="proj reveal">
          <?php if ($img !== ''): ?><div class="proj-media"><img src="<?= e($img) ?>" alt="<?= e($title) ?>" loading="lazy" decoding="async" width="640" height="400"></div><?php endif ?>
          <p class="proj-cat"><?= icon((string) ($pr['icon'] ?? 'circle-dot')) ?><span><?= e(one_line($pr['cat'] ?? '', 40)) ?></span></p>
          <h3><?= e($title) ?></h3>
          <p><?= e(str_clean($pr['text'] ?? '', 600)) ?></p>
          <?php if ($stack): ?><ul class="chips"><?php foreach ($stack as $s): ?><li><?= e($s) ?></li><?php endforeach ?></ul><?php endif ?>
          <?php if ($pdf !== '' || $href !== ''): ?>
          <p class="proj-actions">
            <?php if ($pdf !== ''): ?><button type="button" class="btn btn-sm btn-dark" data-read="<?= e($pdf) ?>" data-title="<?= e($title) ?>" hidden><?= icon('book-open') ?><span>Feuilleter</span></button><a class="link-arrow" href="<?= e($pdf) ?>" target="_blank" rel="noopener">PDF <?= icon('download') ?></a><?php endif ?>
            <?php if ($href !== ''): ?><a class="link-arrow" href="<?= e($href) ?>"<?= $href[0] !== '/' ? ' target="_blank" rel="noopener"' : '' ?>>Voir le projet <?= icon('arrow-up-right') ?></a><?php endif ?>
          </p>
          <?php endif ?>
        </article>
      <?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>

<?php if (!empty($lancer['title'])): $cta = is_array($lancer['cta'] ?? null) ? $lancer['cta'] : []; $ctaHref = (string) ($cta['href'] ?? ''); ?>
<section class="sec lancer" id="lancer" aria-labelledby="lancer-t">
  <div class="wrap lancer-box reveal">
    <div>
      <?php if (!empty($lancer['kicker'])): ?><p class="eyebrow"><?= e(one_line($lancer['kicker'], 80)) ?></p><?php endif ?>
      <h2 id="lancer-t" class="sec-title sm"><?= $bold(one_line($lancer['title'], 160)) ?></h2>
      <?php if (!empty($lancer['text'])): ?><p><?= $bold(str_clean($lancer['text'], 600)) ?></p><?php endif ?>
      <?php if (preg_match('~^https://~', $ctaHref)): ?><?= btn($ctaHref, one_line($cta['label'] ?? 'Découvrir', 60), 'btn btn-dark') ?><?php endif ?>
    </div>
    <?php if (!empty($lancer['features']) && is_array($lancer['features'])): ?>
      <ul class="lancer-feat"><?php foreach ($lancer['features'] as $f): if (!is_array($f)) continue; ?><li><?= icon((string) ($f['icon'] ?? 'check')) ?><span><?= e(one_line($f['label'] ?? '', 60)) ?></span></li><?php endforeach ?></ul>
    <?php endif ?>
  </div>
</section>
<?php endif ?>

<dialog id="live" class="live" aria-labelledby="lv-title">
  <div class="lv-shell">
    <div class="lv-bar">
      <p class="lv-title"><span class="pulse" aria-hidden="true"></span><b id="lv-title"></b><span class="lv-url" id="lv-url"></span></p>
      <div class="lv-dev" role="group" aria-label="Taille d'écran">
        <button type="button" data-dev="desktop" aria-pressed="true" aria-label="Ordinateur"><?= icon('monitor') ?></button>
        <button type="button" data-dev="tablet" aria-pressed="false" aria-label="Tablette"><?= icon('tablet') ?></button>
        <button type="button" data-dev="mobile" aria-pressed="false" aria-label="Téléphone"><?= icon('smartphone') ?></button>
      </div>
      <div class="tools">
        <button type="button" data-lv-reload aria-label="Recharger"><?= icon('rotate-cw') ?></button>
        <a id="lv-open" href="/" target="_blank" rel="noopener" aria-label="Ouvrir dans un nouvel onglet"><?= icon('external-link') ?></a>
        <button type="button" data-close aria-label="Fermer"><?= icon('x') ?></button>
      </div>
    </div>
    <div class="lv-stage"><div class="lv-frame" id="lv-frame" data-dev="desktop"><iframe id="lv-iframe" title="Aperçu en direct du site"></iframe><p class="lv-wait"><?= icon('loader-circle', 'spin') ?>Chargement du site…</p></div></div>
  </div>
</dialog>

<dialog id="reader" class="reader" aria-labelledby="rd-title">
  <div class="rd-shell" id="rd-shell" tabindex="-1">
    <div class="rd-bar">
      <p class="rd-title"><?= icon('book-open') ?><span id="rd-title">Document</span></p>
      <div class="tools">
        <button type="button" id="rd-zoom" aria-label="Zoomer sur la page"><?= icon('zoom-in') ?></button>
        <button type="button" id="rd-full" aria-label="Plein écran"><?= icon('maximize') ?></button>
        <a id="rd-dl" href="#" download aria-label="Télécharger le PDF"><?= icon('download') ?></a>
        <button type="button" data-close aria-label="Fermer"><?= icon('x') ?></button>
      </div>
    </div>
    <div class="rd-stage" id="rd-stage"><div class="rd-msg" id="rd-msg"></div><div class="rd-zoom" id="rd-zoomview" hidden></div></div>
    <div class="rd-foot"><span class="rd-count" id="rd-count"></span><input type="range" id="rd-range" min="1" max="1" value="1" aria-label="Aller à la page"></div>
    <button type="button" class="rd-nav prev" id="rd-prev" aria-label="Page précédente"><?= icon('chevron-left') ?></button>
    <button type="button" class="rd-nav next" id="rd-next" aria-label="Page suivante"><?= icon('chevron-right') ?></button>
  </div>
</dialog>

<?= diag_band('Et si votre entreprise était *la prochaine* étude de cas ?', 'Commencez par le diagnostic : huit dimensions, un résultat indicatif immédiat et vos priorités.') ?>
