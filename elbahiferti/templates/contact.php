<?php
/** Page contact. */
echo render('_page_head', [
    'kicker' => t('Contact et accès', 'الاتصال والعنوان'),
    'title' => t('Nous sommes <em>à votre écoute</em>.', 'نحن <em>في خدمتكم</em>.'),
    'sub' => t('Une question sur une analyse, sa préparation ou un rendez-vous ? Appelez-nous, écrivez-nous sur WhatsApp ou passez nous voir à Sidi Bel Abbès.', 'سؤال عن تحليل، طريقة التحضير له أو موعد؟ اتصلوا بنا، راسلونا عبر واتساب أو زورونا في سيدي بلعباس.'),
    'icon' => 'map-pin',
]);
echo render('_contact');
?>
<section class="sec-tight">
  <div class="wrap duo">
    <a class="duo-card couples-card" href="<?= e(url('rendez-vous')) ?>" data-reveal>
      <span class="duo-ico"><?= icon('calendar-check') ?></span>
      <span class="duo-tag"><?= t('Patients', 'المرضى') ?></span>
      <h3><?= t('Demander un rendez-vous', 'طلب موعد') ?></h3>
      <p><?= t('Choisissez vos analyses, lisez les consignes et envoyez la demande en ligne ou par WhatsApp.', 'اختاروا تحاليلكم، اقرؤوا التعليمات وأرسلوا الطلب عبر الموقع أو واتساب.') ?></p>
      <span class="duo-go"><?= t('Rendez-vous', 'المواعيد') ?><?= icon('arrow-right', 'flip-rtl') ?></span>
    </a>
    <a class="duo-card pro-card" href="<?= e(url('espace-pro')) ?>" data-reveal style="--d:.1s">
      <span class="duo-ico"><?= icon('stethoscope') ?></span>
      <span class="duo-tag"><?= t('Médecins et cliniques', 'الأطباء والعيادات') ?></span>
      <h3><?= t('Espace professionnel', 'فضاء المهنيين') ?></h3>
      <p><?= t('Adressez vos patients au laboratoire et suivez leurs demandes depuis votre compte.', 'وجّهوا مرضاكم إلى المختبر وتابعوا طلباتهم من حسابكم.') ?></p>
      <span class="duo-go"><?= t('Se connecter', 'تسجيل الدخول') ?><?= icon('arrow-right', 'flip-rtl') ?></span>
    </a>
  </div>
</section>
<?= render('_faq') ?>
