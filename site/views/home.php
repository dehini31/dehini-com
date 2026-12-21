<?php
/**
 * Accueil (modèle « Dehini — 6 pages », décembre 2026) : présentation, trois expériences de terrain, parcours en
 * six étapes, puis la prochaine étape. Parcours : parcours() dans site/lib/content.php.
 */
$pi = portrait_img();
$jobs = parcours();
?>
<div class="wrap">
  <section class="cover" aria-labelledby="hero-title">
    <div>
      <p class="eyebrow">Mohammed Dehini · Oran, Algérie</p>
      <h1 id="hero-title">Graphiste à mes débuts.<br> Marketeur par expérience.<br> <em>Entrepreneur par conviction.</em></h1>
      <p>Depuis 2017, j'ai travaillé sur l'identité de marques, piloté des campagnes et lancé mes propres produits. Aujourd'hui, je partage mon temps entre le marketing chez Yinvesti et la conception de plateformes digitales.</p>
      <div class="actions">
        <a class="pill" href="<?= e(url('realisations')) ?>" data-track="projects_cta">Explorer mes projets <span aria-hidden="true">↓</span></a>
        <a class="under" href="<?= e(url('approche')) ?>">Découvrir mon approche <span aria-hidden="true">→</span></a>
      </div>
    </div>
    <figure class="photo">
      <b aria-hidden="true">md.</b>
      <img src="<?= e($pi['src']) ?>"<?= $pi['srcset'] ? ' srcset="' . e($pi['srcset']) . '" sizes="(min-width: 961px) 36vw, 90vw"' : '' ?> width="<?= $pi['w'] ?>" height="<?= $pi['h'] ?>" alt="Mohammed Dehini présentant un projet sur un stand" fetchpriority="high" decoding="async">
      <figcaption>Mohammed Dehini · Yinvesti</figcaption>
    </figure>
  </section>

  <section class="m-sec" aria-labelledby="terrain-t">
    <div class="line"><h2 id="terrain-t">Mon expérience <em>sur le terrain.</em></h2><a class="under" href="<?= e(url('services')) ?>">Voir les solutions <span aria-hidden="true">→</span></a></div>
    <div class="m-grid">
      <article><span class="num">01 / Marque</span><h3>Donner une identité à un promoteur</h3><p>Chez Build Prom, j'ai coordonné les équipes créatives pour donner une identité commune aux supports de communication.</p><a class="under" href="<?= e(url('realisations/build-prom')) ?>">Lire l'étude de cas <span aria-hidden="true">↗</span></a></article>
      <article><span class="num">02 / Acquisition</span><h3>Suivre la vente jusqu'à la livraison</h3><p>Avec Rotinia, je suivais le parcours entre une publicité et le paiement à la livraison. Une commande passée pouvait encore être annulée.</p><a class="under" href="<?= e(url('realisations/rotinia')) ?>">Lire l'étude de cas <span aria-hidden="true">↗</span></a></article>
      <article><span class="num">03 / Produit digital</span><h3>Simplifier la prise de rendez-vous</h3><p>Pour ELBAHI FERTI, j'ai conçu un site bilingue où les patients peuvent comprendre un examen avant de demander un rendez-vous.</p><a class="under" href="<?= e(url('realisations/elbahi-ferti')) ?>">Lire l'étude de cas <span aria-hidden="true">↗</span></a></article>
    </div>
  </section>

  <section class="m-sec" id="parcours" aria-labelledby="parcours-t">
    <div class="line"><h2 id="parcours-t">Mon <em>parcours</em></h2><span class="m-tag"><?= sprintf('%02d', count($jobs)) ?> étapes · <?= e((string) $jobs[count($jobs) - 1][0]) ?> — <?= e((string) $jobs[0][0]) ?></span></div>
    <p class="intro">J'ai commencé dans le graphisme en 2017. Depuis, j'ai travaillé dans la communication et la gestion de marque, cofondé Dowaya et lancé mes propres projets digitaux.</p>
    <div class="roles">
      <?php foreach ($jobs as $i => [$year, $role, $company, $desc]): ?>
        <details<?= $i === 0 ? ' open' : '' ?>><summary><span class="num"><?= e((string) $year) ?></span><span class="role"><?= e($role) ?></span><span class="company"><?= e($company) ?></span></summary><p><?= e($desc) ?></p></details>
      <?php endforeach ?>
    </div>
  </section>

  <?= strip('Vous avez un projet en tête ?', 'Choisir la suite', url('prochaine-etape'), 'Prochaine étape') ?>
</div>
