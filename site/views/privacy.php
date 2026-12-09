<?php $trackers = setting('gtm_id') !== '' || setting('ga4_id') !== '' || setting('meta_pixel_id') !== ''; ?>
<section class="page-hero">
  <div class="wrap narrow">
    <?= breadcrumbs_html([['Confidentialité', 'confidentialite']]) ?>
    <p class="eyebrow">Données personnelles</p>
    <h1 class="page-title">Politique de <em>confidentialité</em></h1>
    <p class="page-lead">Ce site collecte le moins de données possible, uniquement pour répondre à vos demandes et comprendre la fréquentation, avec votre accord.</p>
  </div>
</section>

<section class="sec">
  <div class="wrap narrow prose">
    <h2>Responsable du traitement</h2>
    <p>Mohammed Dehini, consultant, Oran (Algérie). Contact : <a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a>.</p>

    <h2>Données collectées et finalités</h2>
    <ul>
      <li><strong>Demande de collaboration</strong> (page Contact) : nom, entreprise, fonction, email, téléphone facultatif, secteur, taille, besoins, objectifs, situation digitale, échéance et message. Finalité : répondre à votre demande et, le cas échéant, vous adresser une proposition.</li>
      <li><strong>Diagnostic digital</strong> : vos réponses et le profil facultatif de l'entreprise (secteur, taille, type de clientèle). Sans coordonnées, le diagnostic est <strong>anonyme</strong>. Si vous demandez une analyse approfondie, vos coordonnées y sont associées.</li>
      <li><strong>Provenance de la visite</strong> : paramètres de campagne (utm), page d'arrivée et site d'origine, pour savoir quels canaux amènent des demandes.</li>
      <li><strong>Sécurité</strong> : une empreinte de votre adresse IP, chiffrée et non réversible, sert à limiter les envois abusifs. L'adresse IP elle-même n'est pas enregistrée.</li>
    </ul>
    <p>Ces données ne sont ni vendues ni transmises à des tiers. Elles sont stockées sur le serveur d'hébergement du site, hors de l'espace public, et sauvegardées.</p>

    <h2>Durées de conservation</h2>
    <ul>
      <li>Demandes : le temps du suivi de la relation, puis au plus trois ans après le dernier échange.</li>
      <li>Diagnostics anonymes : deux ans au plus, à des fins statistiques (supprimés automatiquement ensuite).</li>
    </ul>

    <h2 id="cookies">Cookies et mesure d'audience</h2>
    <?php if ($trackers): ?>
      <p>Aucun outil de mesure ni de publicité n'est chargé sans votre accord. Avec votre accord :</p>
      <ul>
        <?php if (setting('gtm_id') !== '' || setting('ga4_id') !== ''): ?><li><strong>Mesure d'audience (Google Analytics / Google Tag Manager)</strong> : pages vues et actions (clic WhatsApp, diagnostic commencé ou terminé, demande envoyée), pour améliorer le site.</li><?php endif ?>
        <?php if (setting('meta_pixel_id') !== ''): ?><li><strong>Publicité (Meta Pixel et API Conversions)</strong> : mesurer l'efficacité des campagnes. Seuls le type d'événement, l'adresse de la page, l'adresse IP, le navigateur et les identifiants publicitaires Meta sont transmis — jamais votre nom, votre email, votre téléphone ni le contenu de vos formulaires.</li><?php endif ?>
      </ul>
      <p>Vous pouvez modifier votre choix à tout moment : <button type="button" class="linklike" data-consent-open>gérer les cookies</button>.</p>
    <?php else: ?>
      <p>Aucun outil de mesure d'audience ni de publicité n'est actif sur ce site actuellement. Si cela change, ils ne seront chargés qu'après votre accord, recueilli par un bandeau.</p>
    <?php endif ?>
    <p>Le site enregistre aussi, dans votre navigateur uniquement, votre choix de consentement et la provenance de votre première visite (pour l'associer à une éventuelle demande). Ces informations ne quittent votre navigateur que si vous envoyez un formulaire.</p>

    <h2>Vos droits</h2>
    <p>Conformément à la loi n° 18-07 du 10 juin 2018 relative à la protection des personnes physiques dans le traitement des données à caractère personnel, vous disposez d'un droit d'accès, de rectification, d'opposition et de suppression. Pour l'exercer, écrivez à <a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a> : je réponds dans les meilleurs délais.</p>

    <h2>Plateformes hébergées sur ce domaine</h2>
    <p>Les plateformes accessibles sur dehini.com (Studioma, Maillage, Défi Impact, Swanbida…) ont leurs propres conditions et politiques de confidentialité, présentées sur chacune d'elles.</p>
    <p class="muted">Dernière mise à jour : <?= e(date_fr(filemtime(__FILE__) ?: time())) ?>.</p>
  </div>
</section>
