<?php
/** @var array $posts */
$steps = approche();
$cases = cases();
$pi = portrait_img();
$pf = profile();
// Réalisations mises en avant (grille de l'accueil) : vraies captures ou photos d'abord.
$work = array_values(array_filter(['yinvesti', 'maillage', 'studioma', 'elbahi-ferti', 'rotinia', 'build-prom'], fn($k) => isset($cases[$k])));
$online = array_filter(platforms(), fn($x) => isset($cases[$x['case']]));
?>
<section class="hero" aria-labelledby="hero-title">
  <div class="wrap hero-head">
    <p class="hero-badge"><span class="pulse" aria-hidden="true"></span><span>Consultant en stratégie marketing, développement digital et solutions innovantes</span></p>
    <h1 id="hero-title" class="hero-title"><span class="ln">Révéler votre <em>valeur.</em></span> <span class="ln">Construire votre <em>place</em></span> <span class="ln">sur le marché.</span></h1>
  </div>
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <p class="hero-lead">J'accompagne les entreprises dans la construction de leur positionnement, le développement de leur présence digitale et la création de nouvelles opportunités commerciales.</p>
      <div class="cta-row">
        <?= btn(url('diagnostic'), 'Demander un diagnostic', 'btn btn-accent btn-lg', ['data-track' => 'diagnostic_cta']) ?>
        <a class="btn btn-outline btn-lg" href="#approche"><span>Découvrir mon approche</span><?= icon('arrow-down', 'btn-arrow') ?></a>
      </div>
      <ul class="hero-proof" aria-label="En bref">
        <li><b><?= years_xp() ?>+ ans</b> entre marque, marketing et produits digitaux</li>
        <li><b>B2B &amp; B2C</b> industrie, immobilier, commerce, santé, fintech</li>
        <li><b>Oran</b> accompagnement partout en Algérie</li>
      </ul>
    </div>
    <div class="hero-visual">
      <div class="hero-field" aria-hidden="true"><?= art_field('art-field', false) ?></div>
      <figure class="hero-photo">
        <img src="<?= e($pi['src']) ?>"<?= $pi['srcset'] ? ' srcset="' . e($pi['srcset']) . '" sizes="(min-width: 1000px) 420px, 80vw"' : '' ?> width="<?= $pi['w'] ?>" height="<?= $pi['h'] ?>" alt="Mohammed Dehini présentant un projet à des visiteurs, sur un stand" fetchpriority="high">
        <?php if ($pf['job'] !== ''): ?><figcaption class="hero-tag"><span class="pulse" aria-hidden="true"></span><?= e($pf['job']) ?><?= $pf['employer'] !== '' ? ' · ' . e($pf['employer']) : '' ?></figcaption><?php endif ?>
      </figure>
      <?php if ($online): ?>
      <a class="hero-card" href="<?= e(url('realisations')) ?>">
        <span class="hc-k"><?= icon('globe') ?>Plateformes en ligne</span>
        <span class="hc-n"><?= count($online) ?></span>
        <span class="hc-list"><?php foreach ($online as $x): ?><span style="--c:<?= e($x['c']) ?>"><?= e($cases[$x['case']]['name']) ?></span><?php endforeach ?></span>
      </a>
      <?php endif ?>
    </div>
  </div>
</section>

<section class="logos" aria-labelledby="logos-t">
  <div class="wrap logos-row">
    <p id="logos-t" class="logos-t">Entreprises, marques et plateformes sur lesquelles j'ai travaillé</p>
    <div class="marquee">
      <?php for ($k = 0; $k < 2; $k++): ?>
      <ul class="marquee-track"<?= $k ? ' aria-hidden="true"' : '' ?>>
        <?php foreach ($cases as $c): ?><li><span class="mq-dot" style="--c:<?= e($c['color']) ?>"></span><?= e($c['name']) ?></li><?php endforeach ?>
      </ul>
      <?php endfor ?>
    </div>
  </div>
</section>

<section class="sec constat" id="constat" aria-labelledby="constat-t">
  <div class="wrap">
    <div class="sec-head-row">
      <?= section_head('Le constat', 'Beaucoup d\'entreprises ont de la valeur. *Peu la rendent visible.*', 'Ce n\'est presque jamais un problème de savoir-faire. C\'est un problème de lisibilité : sur un marché où tout commence par une recherche, ce qui n\'est pas expliqué n\'existe pas.', 'h2', 'constat-t') ?>
    </div>
    <ol class="problem-grid">
      <?php foreach (constats() as $i => [$ic, $t, $txt]): ?>
        <li class="problem reveal">
          <span class="pb-top"><span class="pb-icon"><?= icon($ic) ?></span><span class="pb-n" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></span></span>
          <h3><?= e($t) ?></h3>
          <p><?= e($txt) ?></p>
        </li>
      <?php endforeach ?>
    </ol>
  </div>
</section>

<section class="sec sec-dark levier" id="levier" aria-labelledby="levier-t">
  <div class="wrap levier-grid">
    <?= section_head('Le digital comme levier de compétitivité', 'Le digital ne gomme pas les différences de taille. Il *redistribue* la visibilité.', 'Une grande entreprise, une PME et un atelier spécialisé n\'ont pas les mêmes moyens. Dans un même espace digital pourtant, chacun peut être trouvé, compris et contacté. Essayez :', 'h2', 'levier-t') ?>
    <div class="lev reveal" data-mode="physique">
      <div class="lev-controls" role="group" aria-label="Terrain de comparaison">
        <button type="button" class="lev-tab" data-set="physique" aria-pressed="true"><?= icon('store') ?>Marché physique</button>
        <button type="button" class="lev-tab" data-set="digital" aria-pressed="false"><?= icon('globe') ?>Espace digital</button>
      </div>
      <div class="lev-stage">
        <?php foreach ([['Groupe industriel', 'factory', 100, 88, 78], ['PME régionale', 'building-2', 56, 42, 64], ['Atelier spécialisé', 'pen-tool', 22, 12, 0]] as $k => [$name, $ic, $cap, $visP, $visD]): ?>
          <div class="lev-co" data-co="<?= $k ?>" style="--cap:<?= $cap ?>;--vis:<?= $visP ?>" data-vis-p="<?= $visP ?>" data-vis-d="<?= $visD ?>">
            <p class="lev-name"><?= icon($ic) ?><?= e($name) ?></p>
            <div class="lev-row lev-cap"><span class="lev-label">Capacité opérationnelle</span><span class="lev-track"><span class="lev-bar"></span></span></div>
            <div class="lev-row lev-vis"><span class="lev-label">Visibilité &amp; accessibilité</span><span class="lev-track"><span class="lev-bar"></span></span></div>
          </div>
        <?php endforeach ?>
      </div>
      <div class="lev-effort">
        <label for="lev-effort">Stratégie digitale de l'atelier : <output for="lev-effort" id="lev-effort-out">structurée</output></label>
        <input type="range" id="lev-effort" min="0" max="100" step="1" value="70" aria-describedby="lev-note">
        <span class="lev-labels" hidden><span data-min="0">absente</span><span data-min="20">minimale</span><span data-min="45">en construction</span><span data-min="65">structurée</span><span data-min="88">avancée</span></span>
      </div>
      <div class="lev-explain" aria-live="polite">
        <p data-for="physique"><b>Sur le terrain</b>, la visibilité suit la taille : surface commerciale, force de vente, salons, réseau. L'atelier reste confidentiel, même quand son travail est excellent.</p>
        <p data-for="digital"><b>En ligne</b>, chaque entreprise dispose d'une vitrine comparable. Avec une stratégie structurée, l'atelier devient trouvable et compréhensible pour les clients qu'il vise — sa capacité de production, elle, ne change pas.</p>
      </div>
      <p class="lev-note" id="lev-note">Schéma illustratif et non une mesure : le digital réduit les écarts de visibilité et d'accessibilité commerciale, pas les différences de capacité opérationnelle.</p>
    </div>
  </div>
</section>

<section class="sec expertises" id="expertises" aria-labelledby="expertises-t">
  <div class="wrap">
    <div class="sec-head-row">
      <?= section_head('Mes domaines d\'intervention', 'Quatre expertises, *un seul fil conducteur* : vos objectifs commerciaux.', 'Je n\'empile pas des prestations : j\'assemble ce dont votre entreprise a besoin, dans le bon ordre.', 'h2', 'expertises-t') ?>
      <a class="link-arrow reveal" href="<?= e(url('services')) ?>">Toutes les expertises <?= icon('arrow-right') ?></a>
    </div>
    <div class="xp-bento">
      <?php foreach (services() as $k => $s): ?>
        <article class="xp-card reveal">
          <a class="xp-link" href="<?= e(url('services/' . $k)) ?>">
            <span class="xp-top"><span class="xp-icon"><?= icon($s['icon']) ?></span><span class="xp-n" aria-hidden="true"><?= e($s['n']) ?></span></span>
            <h3 class="xp-name"><?= e($s['name']) ?></h3>
            <span class="xp-short"><?= e($s['short']) ?></span>
            <span class="xp-items"><?php foreach ($s['items'] as [$it]): ?><span><?= e($it) ?></span><?php endforeach ?></span>
            <span class="xp-go"><span>Découvrir</span><?= icon('arrow-up-right') ?></span>
          </a>
        </article>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="sec sec-paper2 cases" id="cas" aria-labelledby="cas-t">
  <div class="wrap">
    <div class="sec-head-row">
      <?= section_head('Études de cas', 'Des marques lancées, des plateformes en ligne, *des missions menées.*', 'Expériences professionnelles, projets propres et prestations : chaque étude présente le contexte, la stratégie et les livrables — et des résultats seulement lorsqu\'ils sont vérifiables.', 'h2', 'cas-t') ?>
      <a class="link-arrow reveal" href="<?= e(url('realisations')) ?>">Toutes les réalisations <?= icon('arrow-right') ?></a>
    </div>
    <div class="work-grid">
      <?php foreach ($work as $i => $slug): ?><?= case_card($slug, $cases[$slug], $i === 1 ? '(min-width: 1000px) 760px, 92vw' : '(min-width: 1000px) 380px, 92vw', 'h3', false, 'w' . ($i + 1)) ?><?php endforeach ?>
      <a class="work-more reveal" href="<?= e(url('realisations')) ?>">
        <span class="wm-k"><?= count($cases) ?></span>
        <span class="wm-t">Toutes les réalisations</span>
        <span class="wm-s">Carrière, projets clients et projets personnels : problème, solution et résultat.</span>
        <span class="wm-go" aria-hidden="true"><?= icon('arrow-up-right') ?></span>
      </a>
    </div>
  </div>
</section>

<section class="sec approche" id="approche" aria-labelledby="approche-t">
  <div class="wrap">
    <div class="sec-head-row">
      <?= section_head('Mon approche', 'Six étapes pour passer de la valeur *cachée* à la valeur *choisie*.', 'Une méthode progressive : chaque étape s\'appuie sur la précédente. On ne construit pas de visibilité sur un positionnement flou, ni d\'acquisition sans mesure.', 'h2', 'approche-t') ?>
      <a class="link-arrow reveal" href="<?= e(url('approche')) ?>">Voir la méthode en détail <?= icon('arrow-right') ?></a>
    </div>
    <ol class="steps-grid">
      <?php foreach ($steps as $i => $s): ?>
        <li class="step reveal">
          <p class="step-n" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></p>
          <h3><span class="mstep-verb"><?= e($s['verb']) ?></span><span class="mstep-title"><?= e($s['title']) ?></span></h3>
          <p><?= e($s['text']) ?></p>
          <p class="mstep-deliv"><?= icon('file-text') ?><span>Livrable : <?= e($s['deliverable']) ?></span></p>
        </li>
      <?php endforeach ?>
    </ol>
  </div>
</section>

<section class="sec sec-tight about-teaser" aria-labelledby="about-t">
  <div class="wrap about-bento">
    <div class="ab-card ab-main reveal">
      <p class="eyebrow">À propos</p>
      <h2 id="about-t" class="sec-title sm">Un consultant qui a <em>construit</em> avant de conseiller.</h2>
      <p>Je m'appelle Mohammed Dehini. Graphiste à mes débuts, puis chargé de communication, responsable de marque et responsable marketing, j'ai aussi lancé mes propres marques e-commerce et conçu plusieurs plateformes digitales.</p>
      <p>Ce parcours me permet de relier ce qui est souvent séparé : la stratégie, la marque, la vente et la technologie. Je ne recommande que ce que je sais mettre en œuvre.</p>
      <?= btn(url('a-propos'), 'Mon parcours', 'btn btn-outline') ?>
    </div>
    <?php if ($pf['experiences']): ?>
    <div class="ab-card ab-path reveal">
      <p class="eyebrow">Parcours</p>
      <ol class="path">
        <?php foreach (array_slice($pf['experiences'], 0, 6) as $x): ?>
          <li<?= !empty($x['now']) ? ' class="is-now"' : '' ?>><span class="path-y"><?= e(one_line($x['year'] ?? '', 12)) ?></span><span class="path-r"><b><?= e(one_line($x['role'] ?? '', 100)) ?></b><?= e(one_line($x['org'] ?? '', 120)) ?></span></li>
        <?php endforeach ?>
      </ol>
    </div>
    <?php endif ?>
    <div class="ab-card ab-sectors reveal">
      <p class="eyebrow">Secteurs</p>
      <h2 id="sectors-t" class="sec-title xs">Des enjeux différents selon votre <em>marché</em>.</h2>
      <ul class="sector-links">
        <?php foreach (secteurs() as $k => $s): ?><li><a href="<?= e(url('secteurs/' . $k)) ?>"><?= icon($s['icon']) ?><span><?= e($s['name']) ?></span><?= icon('arrow-right') ?></a></li><?php endforeach ?>
      </ul>
    </div>
  </div>
</section>

<?php if ($posts): ?>
<section class="sec insights-teaser" aria-labelledby="insights-t">
  <div class="wrap">
    <div class="sec-head-row">
      <?= section_head('Insights', 'Comprendre avant d\'agir.', '', 'h2', 'insights-t') ?>
      <a class="link-arrow reveal" href="<?= e(url('insights')) ?>">Tous les articles <?= icon('arrow-right') ?></a>
    </div>
    <div class="post-grid"><?php foreach ($posts as $p): ?><?= post_card($p) ?><?php endforeach ?></div>
  </div>
</section>
<?php endif ?>

<?= diag_band() ?>
