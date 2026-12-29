<?php
/** @var array $errors @var array $values @var string $notice @var string $situation */
$booking = setting('booking_url');
$sit = ($situation ?? '') !== '' ? situations()[$situation] : null;
?>
<section class="page-hero contact-hero">
  <div class="wrap">
    <?= breadcrumbs_html([['Contact', 'contact']]) ?>
    <p class="eyebrow">Me contacter</p>
    <h1 class="page-title">Dites-moi <em>où vous en êtes</em>.</h1>
    <p class="page-lead">Pas besoin de savoir exactement ce qu'il vous faut : décrivez votre situation avec vos mots. Je vous réponds sous deux jours ouvrés avec une première lecture et, si nous pouvons travailler ensemble, une proposition d'échange.</p>
    <?php if ($sit): ?>
    <div class="sit-recap">
      <span class="sit-icon"><?= icon($sit['icon']) ?></span>
      <p><span class="sit-k">Vous vous êtes reconnu dans</span><b class="says"><?= e($sit['label']) ?></b><span class="sit-recap-note">J'ai présélectionné ce qui correspond dans le formulaire ; vous pouvez tout modifier.</span></p>
      <a class="link-arrow" href="<?= e(url()) ?>#situations">Choisir une autre situation <?= icon('arrow-right') ?></a>
    </div>
    <?php endif ?>
  </div>
</section>

<section class="sec contact-sec" aria-label="Formulaire et moyens de contact">
  <div class="wrap contact-grid">
    <form class="lead-form card" method="post" action="<?= e(url('contact')) ?>" data-lead novalidate>
      <?= f_notice($notice) ?>
      <?= form_hidden() ?>
      <input type="hidden" name="kind" value="contact">
      <h2 class="f-section"><span>1</span>Vous et votre entreprise</h2>
      <div class="f-row">
        <?= f_input('name', 'Nom et prénom', $values, $errors, ['required' => true, 'autocomplete' => 'name', 'max' => 80]) ?>
        <?= f_input('company', 'Entreprise', $values, $errors, ['required' => true, 'autocomplete' => 'organization']) ?>
      </div>
      <div class="f-row">
        <?= f_input('role', 'Fonction', $values, $errors, ['autocomplete' => 'organization-title', 'max' => 80]) ?>
        <?= f_select('sector', 'Secteur d\'activité', lead_sectors(), $values, $errors, true) ?>
      </div>
      <?= f_choices('size', 'Taille de l\'entreprise', lead_sizes(), $values, $errors, 'radio') ?>

      <h2 class="f-section"><span>2</span>Votre besoin</h2>
      <?= f_choices('needs', 'De quoi avez-vous besoin ?', lead_needs(), $values, $errors, 'checkbox', true) ?>
      <?= f_choices('goals', 'Vos objectifs', lead_goals(), $values, $errors) ?>
      <?= f_choices('digital', 'Votre situation digitale actuelle : vous avez…', lead_digital(), $values, $errors) ?>
      <?= f_choices('timeline', 'Échéance souhaitée', lead_timelines(), $values, $errors, 'radio') ?>
      <?= f_textarea('message', 'Votre projet en quelques mots', $values, $errors, ['placeholder' => 'Contexte, enjeux, ce que vous avez déjà essayé…']) ?>

      <h2 class="f-section"><span>3</span>Vous joindre</h2>
      <div class="f-row">
        <?= f_input('email', 'Email professionnel', $values, $errors, ['required' => true, 'type' => 'email', 'autocomplete' => 'email', 'max' => 190]) ?>
        <?= f_input('phone', 'Téléphone', $values, $errors, ['type' => 'tel', 'autocomplete' => 'tel', 'inputmode' => 'tel', 'max' => 30]) ?>
      </div>
      <?= f_choices('contact_pref', 'Je préfère être contacté par', lead_contact_prefs(), $values, $errors, 'radio') ?>
      <?= f_consent($values, $errors) ?>
      <button type="submit" class="btn btn-accent btn-block"><span>Envoyer ma demande</span><?= icon('arrow-right', 'btn-arrow') ?></button>
      <p class="f-hint center">Les champs marqués <span class="req">*</span> sont obligatoires.</p>
    </form>

    <aside class="contact-aside">
      <div class="card quick reveal">
        <h2 class="quick-t">Plus rapide ?</h2>
        <a class="quick-link" href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener" data-track="whatsapp"><?= icon('message-circle') ?><span><b>WhatsApp</b><?= e(phone_display(setting('whatsapp'))) ?></span><?= icon('arrow-up-right') ?></a>
        <?php if ($booking !== ''): ?><a class="quick-link" href="<?= e($booking) ?>" target="_blank" rel="noopener" data-track="schedule"><?= icon('calendar-check') ?><span><b>Réserver un appel</b>Choisissez un créneau</span><?= icon('arrow-up-right') ?></a><?php endif ?>
        <a class="quick-link" href="mailto:<?= e(contact_email()) ?>"><?= icon('mail') ?><span><b>Email</b><?= e(contact_email()) ?></span><?= icon('arrow-up-right') ?></a>
      </div>
      <div class="card diag-mini reveal">
        <p class="eyebrow">Pas encore sûr de vos priorités ?</p>
        <p>Le diagnostic de maturité digitale vous donne un résultat indicatif en quelques minutes.</p>
        <?= btn(url('diagnostic'), 'Faire le diagnostic', 'link-arrow', ['data-track' => 'diagnostic_cta']) ?>
      </div>
      <div class="card reveal">
        <p class="eyebrow">Ce qui se passe ensuite</p>
        <ol class="next-steps">
          <li>Je lis votre demande et j'examine votre présence en ligne.</li>
          <li>Je vous recontacte sous deux jours ouvrés par le moyen choisi.</li>
          <li>Nous échangeons 30 minutes sur vos enjeux, sans engagement.</li>
          <li>Si c'est pertinent, je vous adresse une proposition écrite et personnalisée.</li>
        </ol>
      </div>
    </aside>
  </div>
</section>
