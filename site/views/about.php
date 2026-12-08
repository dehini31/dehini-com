<?php
/** @var array $p */
$pi = portrait_img();
?>
<section class="page-hero about-hero">
  <div class="wrap about-hero-grid">
    <div>
      <?= breadcrumbs_html([['À propos', 'a-propos']]) ?>
      <p class="eyebrow">À propos</p>
      <h1 class="page-title"><?= e($p['name']) ?>, <em>consultant</em> en stratégie marketing et développement digital.</h1>
      <p class="page-lead">Plus de <?= years_xp() ?> ans entre design, communication, direction marketing, e-commerce et produits digitaux. Un parcours construit sur le terrain, qui me permet aujourd'hui de relier la stratégie, la marque, la vente et la technologie.</p>
      <?php if ($p['subtitle'] !== ''): ?><p class="muted"><?= e($p['subtitle']) ?></p><?php endif ?>
      <div class="cta-row"><?= btn(url('contact'), 'Travailler ensemble', 'btn btn-accent') ?><?php foreach (social_links() as $l): if (stripos($l['href'], 'linkedin') === false) continue; ?><?= btn($l['href'], 'LinkedIn', 'btn btn-outline') ?><?php endforeach ?></div>
    </div>
    <figure class="about-portrait">
      <img src="<?= e($pi['src']) ?>"<?= $pi['srcset'] ? ' srcset="' . e($pi['srcset']) . '" sizes="(min-width: 900px) 380px, 70vw"' : '' ?> width="<?= $pi['w'] ?>" height="<?= $pi['h'] ?>" alt="Portrait de <?= e($p['name']) ?>" fetchpriority="high">
      <?php if ($p['job'] !== ''): ?><figcaption><span class="pulse" aria-hidden="true"></span><?= e($p['job']) ?><?= $p['employer'] !== '' ? ' · ' . e($p['employer']) : '' ?></figcaption><?php endif ?>
    </figure>
  </div>
</section>

<section class="sec" aria-labelledby="conviction-t">
  <div class="wrap narrow reveal">
    <p class="eyebrow">Ma conviction</p>
    <h2 id="conviction-t" class="quote-like">Beaucoup d'entreprises ont une vraie valeur. Mon travail consiste à la rendre <em>visible</em>, <em>compréhensible</em> et <em>choisie</em>.</h2>
    <p>J'ai commencé comme graphiste : j'ai appris à rendre une idée lisible. Puis la communication et la direction de marque m'ont appris à construire une image dans la durée. En lançant mes propres marques e-commerce et une startup SaaS, j'ai appris ce que coûte réellement un client, et ce qui le fait acheter. Aujourd'hui, je mets cette expérience au service des entreprises qui veulent gagner leur place sur leur marché.</p>
  </div>
</section>

<?php if ($p['experiences']): ?>
<section class="sec sec-paper2" aria-labelledby="parcours-t">
  <div class="wrap">
    <?= section_head('Parcours', 'Du crayon du graphiste à la *direction marketing*.', '', 'h2', 'parcours-t') ?>
    <ol class="timeline">
      <?php foreach ($p['experiences'] as $x):
        $img = local_img($x['img'] ?? '');
        $points = array_filter(is_array($x['points'] ?? null) ? $x['points'] : [], 'is_string');
        $tags = array_filter(is_array($x['tags'] ?? null) ? $x['tags'] : [], 'is_string');
      ?>
        <li class="tl-item reveal<?= !empty($x['now']) ? ' is-now' : '' ?>">
          <p class="tl-year"><?= e(one_line($x['year'] ?? '', 12)) ?></p>
          <div class="tl-body">
            <p class="tl-when"><?= icon((string) ($x['icon'] ?? 'circle-dot')) ?><span><?= e(one_line($x['when'] ?? '', 60)) ?></span><?php if (!empty($x['now'])): ?><span class="tag tag-now">Aujourd'hui</span><?php endif ?></p>
            <h3><?= e(one_line($x['role'] ?? '', 100)) ?> <span class="tl-org"><?= e(one_line($x['org'] ?? '', 120)) ?></span></h3>
            <p><?= e(str_clean($x['text'] ?? '', 600)) ?></p>
            <?php if ($points): ?><ul class="mini-list"><?php foreach ($points as $pt): ?><li><?= e(one_line($pt, 200)) ?></li><?php endforeach ?></ul><?php endif ?>
            <?php if ($tags): ?><ul class="chips"><?php foreach ($tags as $t): ?><li><?= e(one_line($t, 40)) ?></li><?php endforeach ?></ul><?php endif ?>
          </div>
          <?php if ($img === '/img/mohammed-yinvesti.jpg'): ?>
            <figure class="tl-photo"><?= picture('yinvesti-stand', [420, 720], 'Mohammed Dehini sur le stand YINVESTI', 720, 1280, '(min-width: 900px) 220px, 50vw') ?></figure>
          <?php elseif ($img !== '' && strpos($img, '/uploads/') === 0): ?>
            <figure class="tl-photo"><img src="<?= e($img) ?>" alt="<?= e(one_line($x['org'] ?? '', 120)) ?>" loading="lazy" decoding="async" width="720" height="960"></figure>
          <?php endif ?>
        </li>
      <?php endforeach ?>
    </ol>
  </div>
</section>
<?php endif ?>

<section class="sec" aria-labelledby="skills-t">
  <div class="wrap">
    <?= section_head('Compétences', 'Une boîte à outils *360°*.', 'Des compétences pratiquées sur des projets réels — sans pourcentages auto-attribués.', 'h2', 'skills-t') ?>
    <div class="skill-grid">
      <?php foreach ($p['skills'] as $s): $items = array_filter(is_array($s['items'] ?? null) ? $s['items'] : [], 'is_array'); ?>
        <div class="skill reveal">
          <h3><?= icon((string) ($s['icon'] ?? 'circle-dot')) ?><?= e(one_line($s['title'] ?? '', 60)) ?></h3>
          <ul><?php foreach ($items as $it): ?><li><?= e(one_line($it[0] ?? '', 60)) ?></li><?php endforeach ?></ul>
        </div>
      <?php endforeach ?>
    </div>
    <?php if ($p['marquee']): ?>
      <ul class="chips tools-chips reveal" aria-label="Outils"><?php foreach ($p['marquee'] as $m): ?><li><?= icon((string) ($m[0] ?? 'circle-dot')) ?><?= e(one_line($m[1] ?? '', 40)) ?></li><?php endforeach ?></ul>
    <?php endif ?>
  </div>
</section>

<?php if ($p['education']): ?>
<section class="sec sec-paper2" aria-labelledby="edu-t">
  <div class="wrap">
    <h2 id="edu-t" class="sec-title sm reveal">Formation &amp; langues</h2>
    <ul class="edu-list">
      <?php foreach ($p['education'] as $ed): ?>
        <li class="reveal"><?= icon((string) ($ed['icon'] ?? 'graduation-cap')) ?><div><h3><?= e(one_line($ed['title'] ?? '', 140)) ?></h3><p><?= e(one_line($ed['subtitle'] ?? '', 160)) ?></p></div></li>
      <?php endforeach ?>
    </ul>
  </div>
</section>
<?php endif ?>

<?= diag_band('Parlons de votre *entreprise*.', 'Le diagnostic en ligne est le moyen le plus rapide de démarrer la conversation : huit dimensions, un résultat indicatif immédiat.') ?>
