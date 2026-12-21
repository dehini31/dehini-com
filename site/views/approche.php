<?php
/**
 * Approche (modèle « Dehini — 6 pages ») : la démonstration « Qui voit-on en premier ? » (approche.js ; sans
 * JavaScript, le scénario « sur le terrain » reste lisible), puis la méthode en six étapes (approche()).
 */
$steps = approche();
?>
<div class="wrap">
  <section class="m-head" aria-labelledby="approche-h">
    <p class="eyebrow">Mon approche</p>
    <h1 id="approche-h">Le digital ne gomme pas les différences de taille. Il <em>redistribue</em> la visibilité.</h1>
    <p class="intro">Un atelier peut fabriquer une pièce sur mesure que ses concurrents ne proposent pas. Encore faut-il qu'un acheteur puisse trouver l'atelier, voir la pièce et demander un devis.</p>
    <div class="demo" data-demo>
      <div>
        <h2 class="h3">Qui voit-on en premier ?</h2>
        <div class="choices" role="group" aria-label="Terrain de comparaison">
          <button type="button" class="m-btn" data-mode="physical" aria-pressed="true">Sur le terrain</button>
          <button type="button" class="m-btn" data-mode="digital" aria-pressed="false">En ligne</button>
        </div>
        <p class="demo-explain" aria-live="polite" data-explain>Dans cet exemple, le groupe dispose d'un réseau commercial étendu. L'atelier, lui, se fait surtout connaître par recommandation.</p>
        <ul class="demo-texts" hidden>
          <li data-text="physical">Dans cet exemple, le groupe dispose d'un réseau commercial étendu. L'atelier, lui, se fait surtout connaître par recommandation.</li>
          <li data-text="0">Sans présence en ligne, l'atelier reste difficile à découvrir pour un acheteur qui ne connaît pas son nom.</li>
          <li data-text="1">Une fiche avec ses coordonnées permet de le joindre, mais ses spécialités restent difficiles à identifier.</li>
          <li data-text="2">Un catalogue détaillé peut faire apparaître l'atelier dans la recherche d'une pièce précise.</li>
          <li data-text="3">Des cas clients et des fiches techniques détaillées peuvent placer l'atelier en tête des choix pour cette pièce. Sa capacité de production reste identique.</li>
          <li data-level="0">absente</li><li data-level="1">minimale</li><li data-level="2">structurée</li><li data-level="3">avancée</li>
        </ul>
      </div>
      <div>
        <?php foreach ([['Groupe industriel', 91], ['PME régionale', 57], ['Atelier spécialisé', 21]] as $i => [$name, $w]): ?>
          <p class="bar-name"><?= e($name) ?></p>
          <div class="bar<?= $i === 2 ? ' is-me' : '' ?>" aria-hidden="true"><i style="width:<?= $w ?>%"></i></div>
        <?php endforeach ?>
        <div class="demo-range">
          <label for="effort">Présence en ligne de l'atelier · <b class="demo-level" data-level-out>structurée</b></label>
          <input type="range" min="0" max="3" step="1" id="effort" value="2" aria-valuetext="structurée">
        </div>
        <small>Déplacez le curseur pour explorer le scénario en ligne. Les barres illustrent la visibilité, sans données mesurées.</small>
      </div>
    </div>
  </section>

  <section class="m-sec" aria-labelledby="methode-t">
    <h2 id="methode-t">Ma méthode en <em>six étapes.</em></h2>
    <div class="m-grid m-method">
      <?php foreach ($steps as $i => $s): ?>
        <article id="<?= e($s['slug']) ?>"><span class="num"><?= sprintf('%02d', $i + 1) ?></span><h3><?= e($s['verb']) ?></h3><p><?= e($s['short']) ?></p></article>
      <?php endforeach ?>
    </div>
    <a class="under" href="<?= e(url('services')) ?>">Découvrir les domaines d'intervention <span aria-hidden="true">→</span></a>
  </section>

  <?= strip('Vous avez un projet en tête ?', 'Choisir la suite', url('prochaine-etape'), 'Prochaine étape') ?>
</div>
