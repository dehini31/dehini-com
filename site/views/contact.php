<?php
/**
 * Contact (modèle « Dehini — 6 pages ») : le formulaire serveur (demande enregistrée, alerte email), les moyens
 * plus rapides et la suite. ?besoin=<clé> et ?situation=<clé> pré-cochent les besoins (index.php).
 * @var array $errors @var array $values @var string $notice @var string $situation
 */
$booking = setting('booking_url');
$sit = ($situation ?? '') !== '' ? situations()[$situation] : null;
?>
<div class="wrap">
  <section class="m-head" aria-labelledby="contact-h">
    <p class="eyebrow">Me contacter</p>
    <h1 id="contact-h">Dites-moi <em>où vous en êtes</em>.</h1>
    <p class="lead">Pas besoin de savoir exactement ce qu'il vous faut : décrivez votre situation avec vos mots. Je vous réponds sous deux jours ouvrés avec une première lecture et, si nous pouvons travailler ensemble, une proposition d'échange.</p>
    <?php if ($sit): ?>
    <div class="sit-recap">
      <span class="sit-icon"><?= icon($sit['icon']) ?></span>
      <p><span class="sit-k">Vous vous êtes reconnu dans</span><b class="says"><?= e($sit['label']) ?></b><span class="sit-recap-note">J'ai présélectionné ce qui correspond dans le formulaire ; vous pouvez tout modifier.</span></p>
    </div>
    <?php endif ?>
  </section>

  <div class="contactgrid">
    <form class="lead-form panel" method="post" action="<?= e(url('contact')) ?>" data-lead novalidate aria-label="Formulaire de contact">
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
      <button type="submit" class="pill">Envoyer ma demande <span aria-hidden="true">→</span></button>
      <p class="f-hint">Les champs marqués <span class="req">*</span> sont obligatoires.</p>
    </form>

    <aside class="panel" aria-label="Autres moyens de contact">
      <h2 class="h3">Plus rapide ?</h2>
      <a href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener" data-track="whatsapp">WhatsApp · <?= e(phone_display(setting('whatsapp'))) ?> <span aria-hidden="true">↗</span></a>
      <a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?> <span aria-hidden="true">↗</span></a>
      <?php if ($booking !== ''): ?><a href="<?= e($booking) ?>" target="_blank" rel="noopener" data-track="schedule">Réserver un appel <span aria-hidden="true">↗</span></a><?php endif ?>
      <h2 class="h3">Pas encore sûr de vos priorités ?</h2>
      <p>Le diagnostic de maturité digitale vous donne un résultat indicatif en quelques minutes.</p>
      <a class="under" href="<?= e(url('diagnostic')) ?>" data-track="diagnostic_cta">Faire le diagnostic <span aria-hidden="true">↗</span></a>
      <h2 class="h3">Ce qui se passe ensuite</h2>
      <ol class="steps">
        <li>Je lis votre demande et j'examine votre présence en ligne.</li>
        <li>Je vous recontacte sous deux jours ouvrés par le moyen choisi.</li>
        <li>Nous échangeons 30 minutes sur vos enjeux, sans engagement.</li>
        <li>Si c'est pertinent, je vous adresse une proposition écrite et personnalisée.</li>
      </ol>
    </aside>
  </div>

  <?= strip('Vous hésitez encore ?', 'Prochaine étape', url('prochaine-etape')) ?>
</div>
