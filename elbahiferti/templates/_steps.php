<?php /** Parcours patient en 4 étapes (accueil, analyses). */ ?>
<section class="sec" id="parcours">
  <div class="wrap">
    <div class="head center" data-reveal>
      <p class="kicker"><span class="sig"></span><span><?= t('Comment ça se passe ?', 'كيف تتم العملية؟') ?></span></p>
      <h2><?= t('Un parcours simple, <em>en 4 étapes</em>.', 'مسار بسيط <em>في 4 مراحل</em>.') ?></h2>
    </div>
    <div class="steps" id="steps">
      <div class="step"><div class="ico"><?= icon('calendar-check') ?><span class="num">1</span></div><div><h3><?= t('Prise de rendez-vous', 'حجز موعد') ?></h3><p><?= t('En ligne, par WhatsApp ou par téléphone : nous vous indiquons les conditions de préparation adaptées à votre analyse.', 'عبر الموقع أو واتساب أو الهاتف: نوضّح لكم شروط التحضير المناسبة لتحليلكم.') ?></p></div></div>
      <div class="step"><div class="ico"><?= icon('test-tube') ?><span class="num">2</span></div><div><h3><?= t('Prélèvement', 'أخذ العينة') ?></h3><p><?= t('Réalisé au laboratoire, dans un cadre discret, calme et respectueux.', 'تتم في المختبر، في إطار هادئ يحترم خصوصيتكم.') ?></p></div></div>
      <div class="step"><div class="ico"><?= icon('microscope') ?><span class="num">3</span></div><div><h3><?= t('Analyse en laboratoire', 'التحليل في المختبر') ?></h3><p><?= t('Vos échantillons sont analysés avec rigueur, selon des protocoles exigeants.', 'تُحلَّل عيناتكم بدقة وفق بروتوكولات صارمة.') ?></p></div></div>
      <div class="step"><div class="ico"><?= icon('file-text') ?><span class="num">4</span></div><div><h3><?= t('Remise des résultats', 'تسليم النتائج') ?></h3><p><?= t('Des résultats fiables, pour un meilleur suivi avec votre médecin.', 'نتائج موثوقة لمتابعة أفضل مع طبيبكم.') ?></p></div></div>
    </div>
    <p class="secure" data-reveal><span class="lk"><?= icon('lock') ?></span><span><?= t('Un processus sécurisé et confidentiel', 'عملية آمنة وسرية') ?></span></p>
  </div>
</section>
