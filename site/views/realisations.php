<?php
/** @var array $projects @var array $lancer */
// « Mes projets » (modèle « Dehini — 6 pages ») : une carte par étude de cas (projets() dans content.php), un
// filtre par type (avec JavaScript), l'aperçu en direct des plateformes et le lecteur PDF, puis les projets de
// l'admin (data.json) et le bloc « lancer ».
$cases = cases();
$types = case_types();
$plat = [];
foreach (platforms() as $pl) $plat[$pl['case']] = $pl;
// Projets de l'admin (data.json) : un PDF peut être feuilleté depuis une carte ou depuis la liste.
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
$filters = ['' => 'Tous les projets', 'experience' => 'En entreprise', 'client' => 'Pour un client', 'product' => 'Projets personnels'];
?>
<div class="wrap">
  <section class="m-head" aria-labelledby="projets-h">
    <p class="eyebrow">Mes projets</p>
    <h1 id="projets-h">Des idées mises <em>en pratique.</em></h1>
    <p class="lead">Mes missions en entreprise, les projets livrés à des clients et les produits que j'ai lancés.</p>
  </section>

  <div class="filters" role="group" aria-label="Filtrer les projets" data-filters hidden>
    <?php foreach ($filters as $k => $label): ?><button type="button" class="m-btn" data-filter="<?= e($k) ?>" aria-pressed="<?= $k === '' ? 'true' : 'false' ?>"><?= e($label) ?></button><?php endforeach ?>
  </div>

  <div class="pair projects">
    <?php foreach (projets() as $slug => [$name, $label, $text, $extra]): if (!isset($cases[$slug])) continue;
      $c = $cases[$slug]; $im = $c['image']; $pl = $plat[$slug] ?? null; $doc = $pl ? $pdfFor($pl['pdf']) : null; ?>
      <article class="project" id="pf-<?= e($slug) ?>" data-kind="<?= e($c['type']) ?>">
        <div class="shot<?= !empty($im['portrait']) ? ' is-portrait' : '' ?>"><b aria-hidden="true"><?= e($name) ?></b><?php if ($im): ?><?= picture($im['base'], $im['widths'], $im['alt'], $im['w'], $im['h'], '(min-width: 681px) 45vw, 90vw') ?><?php endif ?></div>
        <span class="num"><?= e($label) ?></span>
        <h2 class="h3"><?= e($name) ?></h2>
        <p><?= e($text) ?></p>
        <div class="actions">
          <a class="under" href="<?= e(url('realisations/' . $slug)) ?>">Lire l'étude de cas <span aria-hidden="true">↗</span></a>
          <?php if ($extra): ?><a class="under" href="<?= e($extra[0]) ?>"<?= str_starts_with($extra[0], 'https://') ? ' target="_blank" rel="noopener"' : '' ?>><?= e($extra[1]) ?> <span aria-hidden="true">↗</span></a><?php endif ?>
          <?php if ($pl): ?><button type="button" class="under linklike" data-live="<?= e($pl['url']) ?>" data-title="<?= e($c['name']) ?>" hidden>Aperçu en direct <span aria-hidden="true">▶</span></button><?php endif ?>
          <?php if ($doc): ?><button type="button" class="under linklike" data-read="<?= e($doc['pdf']) ?>" data-title="<?= e($doc['title']) ?>" hidden>Feuilleter le PDF</button><?php endif ?>
        </div>
      </article>
    <?php endforeach ?>
  </div>
</div>

<?php if ($projects): ?>
<div class="wrap">
<section class="m-sec" id="projets" aria-labelledby="projets-t">
    <div class="line"><h2 id="projets-t">Autres travaux : <em>projets, outils et documents.</em></h2></div>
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
</section>
</div>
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

<div class="wrap"><?= strip('Quel est votre enjeu ?', 'Explorer les solutions', url('services')) ?></div>
