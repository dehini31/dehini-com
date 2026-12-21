<?php
/**
 * Solutions (modèle « Dehini — 6 pages ») : un bloc par besoin (services()), avec le contact pré-rempli
 * (/contact?besoin=<clé>) et l'étude de cas qui l'illustre. Les pages /services/<clé> restent le détail.
 */
$cases = cases();
?>
<div class="wrap">
  <section class="m-head" aria-labelledby="solutions-h">
    <p class="eyebrow">Solutions</p>
    <h1 id="solutions-h">Quel est votre <em>objectif ?</em></h1>
    <p class="lead">Choisissez le besoin le plus proche du vôtre. Chaque domaine présente les interventions possibles et un projet qui les illustre.</p>
  </section>

  <?php foreach (services() as $k => $s): $ex = $cases[$s['example']] ?? null; ?>
    <article class="m-svc" id="<?= e($k) ?>" aria-labelledby="svc-<?= e($k) ?>">
      <div>
        <span class="num"><?= e($s['n']) ?> / <?= e($s['name']) ?></span>
        <h2 id="svc-<?= e($k) ?>"><a href="<?= e(url('services/' . $k)) ?>"><?= e($s['need']) ?></a></h2>
        <p class="intro"><?= e($s['pitch']) ?></p>
        <div class="actions">
          <a class="pill" href="<?= e(url('contact') . '?besoin=' . $k) ?>" data-track="contact_cta">En discuter <span aria-hidden="true">→</span></a>
          <?php if ($ex): ?><a class="under" href="<?= e(url('realisations/' . $s['example'])) ?>"><span>Voir</span> <?= e(projets()[$s['example']][0] ?? $ex['name']) ?> <span aria-hidden="true">↗</span></a><?php endif ?>
        </div>
      </div>
      <ul aria-label="Interventions possibles"><?php foreach ($s['items'] as [$t]): ?><li><?= e($t) ?></li><?php endforeach ?></ul>
    </article>
  <?php endforeach ?>

  <p class="intro m-budget">Le budget dépend du périmètre, des outils existants et du niveau d'accompagnement. Après un premier échange, je vous adresse une proposition adaptée si le projet s'y prête.</p>

  <?= strip('Vous avez un projet en tête ?', 'Choisir la suite', url('prochaine-etape'), 'Prochaine étape') ?>
</div>
