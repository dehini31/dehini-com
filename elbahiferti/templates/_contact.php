<?php /** Carte de contact + plan (accueil, page contact). */
$phones = lab_phones();
$email = setting('email');
$hours = setting(current_lang() === 'ar' ? 'hours_ar' : 'hours_fr');
?>
<section class="sec" id="contact">
  <div class="wrap contact-grid">
    <div class="c-card" data-reveal>
      <p class="kicker"><span class="sig"></span><span><?= t('Contactez-nous', 'اتصلوا بنا') ?></span></p>
      <h2><?= t('Prenez soin de votre fertilité.', 'اعتنوا بخصوبتكم.') ?></h2>
      <?php if (current_lang() === 'fr'): ?><span class="ar-line" lang="ar">اعتنوا بخصوبتكم</span><?php endif; ?>
      <p><?= t('Notre laboratoire est à votre écoute pour répondre à toutes vos questions.', 'مختبرنا في خدمتكم للإجابة على جميع استفساراتكم.') ?></p>
      <ul class="c-list">
        <li><span class="ci"><?= icon('map-pin') ?></span><div><small><?= t('Notre adresse', 'عنواننا') ?></small><span class="v"><?= e(lab_address()) ?></span></div></li>
        <?php if ($phones): ?><li><span class="ci"><?= icon('phone') ?></span><div><small><?= t('Téléphone', 'الهاتف') ?></small><span class="phones"><?php foreach ($phones as $ph): ?><a class="ltr" href="<?= e($ph['href']) ?>"><?= e($ph['label']) ?></a><?php endforeach; ?></span></div></li><?php endif; ?>
        <li><span class="ci ci-wa"><?= icon('whatsapp') ?></span><div><small>WhatsApp</small><a class="ltr" href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener"><?= e(phone_display(setting('whatsapp'))) ?></a></div></li>
        <?php if ($email !== ''): ?><li><span class="ci"><?= icon('mail') ?></span><div><small><?= t('E-mail', 'البريد الإلكتروني') ?></small><a class="ltr" href="mailto:<?= e($email) ?>"><?= e($email) ?></a></div></li><?php endif; ?>
        <?php if ($hours !== ''): ?><li><span class="ci"><?= icon('clock') ?></span><div><small><?= t('Horaires', 'أوقات العمل') ?></small><span class="v"><?= nl2br(e($hours)) ?></span></div></li><?php endif; ?>
      </ul>
      <div class="c-actions">
        <a class="btn btn-pink" href="<?= e(url('rendez-vous')) ?>"><?= icon('calendar-check') ?><span><?= t('Prendre rendez-vous', 'احجزوا موعدًا') ?></span></a>
        <a class="btn btn-wa" href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span>WhatsApp</span></a>
        <a class="btn btn-line" href="https://www.google.com/maps/search/?api=1&amp;query=11+Boulevard+Ahmed+Zabana+Sidi+Bel+Abb%C3%A8s" target="_blank" rel="noopener"><?= icon('navigation') ?><span><?= t('Itinéraire', 'الاتجاهات') ?></span></a>
      </div>
    </div>
    <div class="map" data-reveal style="--d:.1s">
      <iframe title="<?= e(t('Carte : ELBAHI FERTI, Sidi Bel Abbès', 'خريطة: ELBAHI FERTI، سيدي بلعباس')) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://maps.google.com/maps?q=11%20Boulevard%20Ahmed%20Zabana%2C%20Sidi%20Bel%20Abb%C3%A8s%2C%20Alg%C3%A9rie&amp;z=16&amp;output=embed"></iframe>
    </div>
  </div>
</section>
