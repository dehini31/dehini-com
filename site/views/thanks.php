<?php /** @var string $type */ $booking = setting('booking_url'); ?>
<section class="page-hero thanks">
  <div class="wrap narrow center">
    <div class="thanks-art" aria-hidden="true"><?= art_field('art-thanks', true) ?></div>
    <p class="eyebrow">Demande bien reçue</p>
    <h1 class="page-title">Merci. <em>La suite</em> commence ici.</h1>
    <?php if ($type === 'diagnostic'): ?>
      <p class="page-lead">Votre diagnostic et vos coordonnées sont enregistrés. Je relis vos réponses et j'examine votre présence en ligne avant de vous recontacter, sous deux jours ouvrés.</p>
    <?php else: ?>
      <p class="page-lead">Votre demande est enregistrée. Je vous recontacte sous deux jours ouvrés, par le moyen que vous avez choisi, avec une première lecture de votre situation.</p>
    <?php endif ?>
    <div class="cta-row center">
      <a class="btn btn-accent" href="<?= e(wa_url('Bonjour Mohammed, je viens de vous envoyer une demande depuis dehini.com.')) ?>" target="_blank" rel="noopener" data-track="whatsapp"><?= icon('message-circle') ?><span>Une question urgente ? WhatsApp</span></a>
      <?php if ($booking !== ''): ?><a class="btn btn-outline" href="<?= e($booking) ?>" target="_blank" rel="noopener" data-track="schedule"><?= icon('calendar-check') ?><span>Réserver un créneau</span></a><?php endif ?>
    </div>
    <p class="muted">En attendant : <a href="<?= e(url('realisations')) ?>">les études de cas</a> · <a href="<?= e(url('approche')) ?>">la méthode</a> · <a href="<?= e(url('insights')) ?>">les articles</a></p>
  </div>
</section>
