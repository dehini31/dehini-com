<?php
/**
 * Prochaine étape (modèle « Dehini — 6 pages ») : deux entrées selon que le besoin est défini ou non (contact ou
 * diagnostic), WhatsApp, puis ce qui se passe après le message.
 */
?>
<div class="wrap">
  <section class="m-head" aria-labelledby="next-h">
    <p class="eyebrow">Prochaine étape</p>
    <h1 id="next-h">Vous savez ce dont vous avez besoin ? <em>Ou pas encore ?</em></h1>
    <p class="lead">Dans les deux cas, écrivez-moi avec vos mots : je vous réponds sous deux jours ouvrés, sans engagement.</p>
  </section>

  <div class="pair">
    <div class="panel">
      <span class="num">01 / Projet défini</span>
      <h2 class="h3">Je sais ce que je veux lancer.</h2>
      <p>Indiquez votre objectif, ce que vous avez déjà et le délai envisagé. Vous pouvez commencer sans cahier des charges.</p>
      <a class="pill" href="<?= e(url('contact')) ?>" data-track="contact_cta">Décrire mon projet <span aria-hidden="true">→</span></a>
    </div>
    <div class="panel">
      <span class="num">02 / Priorités à définir</span>
      <h2 class="h3">Je cherche par où commencer.</h2>
      <p>Répondez à 16 questions en quatre minutes environ. Vous obtenez trois priorités indicatives sans laisser vos coordonnées.</p>
      <a class="pill" href="<?= e(url('diagnostic')) ?>" data-track="diagnostic_cta">Faire le diagnostic gratuit <span aria-hidden="true">↗</span></a>
      <div class="actions"><a class="under" href="<?= e(url('contact') . '?besoin=diagnostic') ?>">Demander un avis <span aria-hidden="true">→</span></a></div>
    </div>
  </div>

  <?= strip('Vous préférez un message ?', 'Écrire sur WhatsApp', wa_url(wa_hello()), '', 'whatsapp') ?>

  <section class="m-sec m-after" aria-labelledby="after-t">
    <h2 id="after-t">Après votre <em>message.</em></h2>
    <ol class="steps">
      <li>Je lis votre demande et j'examine votre présence en ligne.</li>
      <li>Je vous recontacte sous deux jours ouvrés par le moyen choisi.</li>
      <li>Nous échangeons 30 minutes sur vos enjeux, sans engagement.</li>
      <li>Si c'est pertinent, je vous adresse une proposition écrite et personnalisée.</li>
    </ol>
  </section>
</div>
