<?php
/** @var array $posts */
// Accueil « découverte » : le visiteur part de sa situation, voit ce qu'elle révèle et ce qui peut aider,
// puis prend contact avec ses besoins présélectionnés (/contact?situation=…).
$cases = cases();
$svc = services();
$sits = situations();
$keys = array_keys($sits);
$pi = portrait_img();
$pf = profile();
// Réalisations mises en avant (grille) : vraies captures ou photos d'abord.
$work = array_values(array_filter(['yinvesti', 'maillage', 'studioma', 'elbahi-ferti', 'rotinia', 'build-prom'], fn($k) => isset($cases[$k])));
$q = current_lang() === 'en' ? ['“', '”'] : ['« ', ' »'];
?>
<section class="hero hero-find" id="situations" aria-labelledby="hero-title">
  <div class="wrap">
    <p class="hero-badge"><span class="pulse" aria-hidden="true"></span><span>Choisissez, découvrez, puis parlons-en si vous le souhaitez</span></p>
    <h1 id="hero-title" class="hero-title"><span class="ln">Qu'est-ce qui empêche</span> <span class="ln">vos clients <em>de vous choisir ?</em></span></h1>
    <p class="hero-lead">Votre entreprise a de la valeur. Choisissez ce qui ressemble à votre situation : vous verrez ce que cela révèle souvent, ce qui peut aider et un exemple réel. Ensuite, si vous le souhaitez, on en parle.</p>
    <nav class="sit-picker" aria-label="Choisir votre situation">
      <ul>
        <?php foreach ($sits as $k => $s): ?>
          <li><a class="sp-chip" href="#s-<?= e($k) ?>" data-sit="<?= e($k) ?>"><span class="sp-icon"><?= icon($s['icon']) ?></span><span class="sp-t says"><?= e($s['label']) ?></span><?= icon('arrow-down', 'sp-go') ?></a></li>
        <?php endforeach ?>
      </ul>
    </nav>
  </div>
</section>

<section class="sec finder" id="trouver" aria-labelledby="trouver-t" data-finder>
  <div class="wrap">
    <h2 id="trouver-t" class="sr-only">Ce que votre situation révèle</h2>
    <?php foreach ($keys as $i => $k): $s = $sits[$k]; $next = $keys[($i + 1) % count($keys)]; $help = situation_help($s); ?>
    <article class="sit" id="s-<?= e($k) ?>" data-sit="<?= e($k) ?>" tabindex="-1" aria-labelledby="s-<?= e($k) ?>-t">
      <header class="sit-head">
        <span class="sit-icon"><?= icon($s['icon']) ?></span>
        <div><p class="sit-k">Votre situation</p><h3 id="s-<?= e($k) ?>-t" class="sit-title says"><?= e($s['label']) ?></h3></div>
      </header>
      <div class="sit-grid">
        <div class="sit-main">
          <h4 class="sit-h">Ce que cela révèle souvent</h4>
          <p class="sit-reveal"><?= e($s['reveal']) ?></p>
          <?php if ($help): ?>
          <h4 class="sit-h">Ce qui peut aider</h4>
          <ul class="sit-help">
            <?php foreach ($help as [$t, $d]): ?><li><?= icon('check') ?><span><b><?= e($t) ?></b><span><?= e($d) ?></span></span></li><?php endforeach ?>
          </ul>
          <p class="sit-more"><span>Solution liée :</span> <a class="link-arrow" href="<?= e(url('services/' . $s['need'])) ?>"><?= e($svc[$s['need']]['name']) ?> <?= icon('arrow-right') ?></a></p>
          <?php endif ?>
        </div>
        <?php if ($s['case'] !== '' && isset($cases[$s['case']])): $c = $cases[$s['case']]; $im = $c['image']; ?>
        <aside class="sit-ex" style="--cc:<?= e($c['color']) ?>" aria-label="Un exemple réel">
          <p class="sit-h">Un exemple réel</p>
          <a class="sit-ex-link" href="<?= e(url('realisations/' . $s['case'])) ?>">
            <?php if ($im): ?><span class="sit-ex-media"><?= picture($im['base'], $im['widths'], $im['alt'], $im['w'], $im['h'], '(min-width: 1000px) 360px, 90vw') ?></span>
            <?php else: ?><span class="sit-ex-media is-type" aria-hidden="true"><span><?= e($c['name']) ?></span></span><?php endif ?>
            <span class="sit-ex-name"><?= e($c['name']) ?></span>
            <span class="sit-ex-t"><?= e($c['title']) ?></span>
            <span class="sit-ex-go">Lire l'étude de cas <?= icon('arrow-right') ?></span>
          </a>
        </aside>
        <?php else: ?>
        <aside class="sit-ex sit-diag" aria-label="Diagnostic">
          <p class="sit-h">Pour y voir plus clair</p>
          <ul class="diag-facts">
            <li><?= icon('clock') ?>Environ 4 minutes</li>
            <li><?= icon('lock') ?>Aucune coordonnée demandée pour le résultat</li>
            <li><?= icon('info') ?>Auto-évaluation indicative, pas une certification</li>
          </ul>
        </aside>
        <?php endif ?>
      </div>
      <footer class="sit-cta">
        <p class="sit-q">Vous vous reconnaissez ?</p>
        <div class="cta-row">
          <?php if ($s['need'] === 'diagnostic'): ?>
            <?= btn(url('diagnostic'), 'Faire le diagnostic', 'btn btn-accent', ['data-track' => 'diagnostic_cta']) ?>
            <?= btn(url('contact') . '?situation=' . $k, 'Décrire ma situation', 'btn btn-outline', ['data-track' => 'situation_contact']) ?>
          <?php else: ?>
            <?= btn(url('contact') . '?situation=' . $k, 'Parlons de cette situation', 'btn btn-accent', ['data-track' => 'situation_contact']) ?>
          <?php endif ?>
          <a class="btn btn-outline" href="<?= e(wa_url(tr('Bonjour Mohammed, je me reconnais dans cette situation :') . ' ' . $q[0] . tr($s['label']) . $q[1] . '. ' . tr('Pouvons-nous en parler ?'))) ?>" target="_blank" rel="noopener"><?= icon('message-circle') ?><span>En parler sur WhatsApp</span></a>
        </div>
        <p class="sit-nav"><a href="#situations"><?= icon('arrow-up-right', 'sit-up') ?><span>Choisir une autre situation</span></a><a href="#s-<?= e($next) ?>" data-sit-go="<?= e($next) ?>"><span>Situation suivante</span><?= icon('arrow-right') ?></a></p>
      </footer>
    </article>
    <?php endforeach ?>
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

<section class="sec expertises" id="solutions" aria-labelledby="solutions-t">
  <div class="wrap">
    <div class="sec-head-row">
      <?= section_head('Ce qui peut être construit', 'Quatre façons d\'avancer, *selon votre besoin*.', 'Parfois un seul chantier suffit ; parfois ils se suivent. L\'important est de commencer par le bon.', 'h2', 'solutions-t') ?>
      <a class="link-arrow reveal" href="<?= e(url('services')) ?>">Toutes les solutions <?= icon('arrow-right') ?></a>
    </div>
    <div class="xp-bento">
      <?php foreach ($svc as $k => $s): ?>
        <article class="xp-card reveal">
          <a class="xp-link" href="<?= e(url('services/' . $k)) ?>">
            <span class="xp-top"><span class="xp-icon"><?= icon($s['icon']) ?></span><span class="xp-label"><?= e($s['name']) ?></span></span>
            <h3 class="xp-name"><?= e($s['need']) ?></h3>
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
      <?= section_head('Exemples réels', 'Des situations réelles, *et ce qui a été fait*.', 'Chaque étude part d\'un problème concret, explique la solution et ne montre des résultats que lorsqu\'ils sont vérifiables.', 'h2', 'cas-t') ?>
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

<section class="sec next-sec" id="ensuite" aria-labelledby="ensuite-t">
  <div class="wrap">
    <div class="sec-head-row">
      <?= section_head('Et ensuite ?', 'Me contacter ne vous engage *à rien*.', 'Pas besoin d\'arriver avec un cahier des charges : votre situation, décrite avec vos mots, suffit pour commencer.', 'h2', 'ensuite-t') ?>
      <a class="link-arrow reveal" href="<?= e(url('approche')) ?>">Voir la méthode complète <?= icon('arrow-right') ?></a>
    </div>
    <ol class="next-grid">
      <?php foreach (['Vous décrivez votre situation, avec vos mots : formulaire, WhatsApp ou email.', 'Je lis votre demande et j\'examine votre présence en ligne.', 'Je vous recontacte sous deux jours ouvrés par le moyen choisi.', 'Nous échangeons 30 minutes sur vos enjeux, sans engagement.', 'Si c\'est pertinent, je vous adresse une proposition écrite et personnalisée.'] as $i => $t): ?>
        <li class="next-step reveal"><span class="ns-n" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></span><p><?= e($t) ?></p></li>
      <?php endforeach ?>
    </ol>
    <div class="cta-row next-cta reveal">
      <?= btn(url('contact'), 'Décrire ma situation', 'btn btn-accent btn-lg', ['data-track' => 'contact_cta']) ?>
      <a class="btn btn-outline btn-lg" href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener"><?= icon('message-circle') ?><span>WhatsApp</span></a>
    </div>
  </div>
</section>

<section class="sec sec-tight about-teaser" aria-labelledby="about-t">
  <div class="wrap about-bento">
    <div class="ab-card ab-main reveal">
      <p class="eyebrow">Qui vous répond</p>
      <h2 id="about-t" class="sec-title sm">C'est moi qui lis <em>chaque demande</em>.</h2>
      <p>Je m'appelle Mohammed Dehini. Graphiste à mes débuts, puis chargé de communication, responsable de marque et responsable marketing, j'ai aussi lancé mes propres marques e-commerce et conçu plusieurs plateformes digitales.</p>
      <p>Mon rôle n'est pas de vous vendre une prestation : c'est de vous aider à voir ce dont votre entreprise a besoin, puis de le construire avec vous si c'est pertinent. Je ne recommande que ce que je sais mettre en œuvre.</p>
      <?= btn(url('a-propos'), 'Mon parcours', 'btn btn-outline') ?>
    </div>
    <figure class="ab-card ab-photo reveal">
      <img src="<?= e($pi['src']) ?>"<?= $pi['srcset'] ? ' srcset="' . e($pi['srcset']) . '" sizes="(min-width: 1000px) 40vw, (min-width: 700px) 46vw, 92vw"' : '' ?> width="<?= $pi['w'] ?>" height="<?= $pi['h'] ?>" alt="Mohammed Dehini présentant un projet à des visiteurs, sur un stand" loading="lazy" decoding="async">
      <?php if ($pf['job'] !== ''): ?><figcaption class="ab-tag"><span class="pulse" aria-hidden="true"></span><?= e($pf['job']) ?><?= $pf['employer'] !== '' ? ' · ' . e($pf['employer']) : '' ?></figcaption><?php endif ?>
    </figure>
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

<?= contact_band() ?>
