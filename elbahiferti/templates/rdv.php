<?php
/** Demande de rendez-vous : analyses + coordonnées, envoi en ligne ou par WhatsApp. Variables : $pre. */
$lang = current_lang();
$mirror = is_mirror();
$phones = lab_phones();
?>
<section class="page-head slim">
  <div class="wrap">
    <p class="kicker"><span class="sig"></span><span><?= t('Rendez-vous', 'المواعيد') ?></span></p>
    <h1><?= t('Préparez votre visite, <em>prenez rendez-vous</em>.', 'حضّروا زيارتكم، <em>واحجزوا موعدكم</em>.') ?></h1>
    <p class="lead"><?= t('Cochez les analyses prescrites, laissez votre numéro : nous vous rappelons pour fixer le jour qui convient. Vous pouvez aussi envoyer la même demande par WhatsApp, le message est déjà prêt.', 'حدّدوا التحاليل الموصوفة واتركوا رقم هاتفكم: نتصل بكم لتحديد اليوم المناسب. يمكنكم أيضًا إرسال الطلب نفسه عبر واتساب، الرسالة جاهزة.') ?></p>
  </div>
</section>

<section class="sec rdv-sec">
  <div class="wrap rdv-grid">
    <form class="rdv-form" id="rdvForm" novalidate>
      <?php if ($mirror): ?>
      <p class="notice"><?= icon('info') ?><span><?= t('Cette page est une copie de présentation. Pour envoyer une demande, utilisez WhatsApp ci-dessous ou le site officiel', 'هذه نسخة للعرض فقط. لإرسال طلب، استعملوا واتساب أدناه أو الموقع الرسمي') ?> <a href="https://<?= EF_PRIMARY_HOST ?>/<?= $lang === 'ar' ? 'ar/' : '' ?>rendez-vous"><?= EF_PRIMARY_HOST ?></a>.</span></p>
      <?php endif; ?>

      <div class="fstep">
        <h2 class="fstep-h"><span class="fn">1</span><?= t('Vos analyses', 'تحاليلكم') ?> <span class="count" id="count" aria-live="polite">0</span></h2>
        <p class="hint-t"><?= t('Cochez ce qui figure sur votre ordonnance. Pour un bilan hormonal, cochez aussi les hormones demandées.', 'حدّدوا ما هو مكتوب في وصفتكم. للتحاليل الهرمونية، حدّدوا أيضًا الهرمونات المطلوبة.') ?></p>
        <?= render('_sheet', ['pre' => $pre, 'idp' => 'rdv']) ?>
        <p class="ferr" data-err="analyses" role="alert"></p>
      </div>

      <div class="fstep">
        <h2 class="fstep-h"><span class="fn">2</span><?= t('Vos coordonnées', 'معلوماتكم') ?></h2>
        <div class="fgrid">
          <div class="field">
            <label for="f-name"><?= t('Nom et prénom', 'الاسم واللقب') ?> <span class="req">*</span></label>
            <input id="f-name" name="name" type="text" autocomplete="name" maxlength="80" required>
            <p class="ferr" data-err="name" role="alert"></p>
          </div>
          <div class="field">
            <label for="f-phone"><?= t('Téléphone', 'رقم الهاتف') ?> <span class="req">*</span></label>
            <input id="f-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" placeholder="06 12 34 56 78" dir="ltr" required>
            <p class="ferr" data-err="phone" role="alert"></p>
          </div>
        </div>
        <div class="field">
          <span class="flabel" id="who-l"><?= t('Le rendez-vous est pour', 'الموعد لـ') ?></span>
          <div class="seg-radio" role="radiogroup" aria-labelledby="who-l">
            <?php foreach (WHO as $k => $w): ?><label><input type="radio" name="who" value="<?= $k ?>"><span><?= e($w[$lang]) ?></span></label><?php endforeach; ?>
          </div>
        </div>
        <div class="fgrid">
          <div class="field">
            <label for="f-date"><?= t('Date souhaitée', 'التاريخ المفضّل') ?> <small><?= t('(facultatif)', '(اختياري)') ?></small></label>
            <input id="f-date" name="pref_date" type="date" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+1 year')) ?>">
            <p class="ferr" data-err="pref_date" role="alert"></p>
          </div>
          <div class="field">
            <label for="f-slot"><?= t('Moment de la journée', 'الفترة') ?></label>
            <select id="f-slot" name="pref_slot">
              <option value=""><?= t('Peu importe', 'لا يهم') ?></option>
              <?php foreach (SLOTS as $k => $s): ?><option value="<?= $k ?>"><?= e($s[$lang]) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="field">
          <label for="f-msg"><?= t('Message', 'رسالة') ?> <small><?= t('(facultatif — obligatoire pour « Autre analyse »)', '(اختياري — إلزامي عند اختيار « تحليل آخر »)') ?></small></label>
          <textarea id="f-msg" name="message" rows="3" maxlength="800" placeholder="<?= e(t('Ex. : médecin prescripteur, jour du cycle, question…', 'مثال: الطبيب المعالج، يوم الدورة، سؤال…')) ?>"></textarea>
          <p class="ferr" data-err="message" role="alert"></p>
        </div>
        <div class="hp" aria-hidden="true"><label for="f-web">Site web</label><input id="f-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>
        <label class="consent" for="f-ok"><input id="f-ok" name="consent" type="checkbox" required><span><?= t('J\'accepte que le laboratoire enregistre ces informations pour me recontacter au sujet de mon rendez-vous.', 'أوافق على أن يحفظ المختبر هذه المعلومات للاتصال بي بخصوص موعدي.') ?> <a href="<?= e(url('confidentialite')) ?>" target="_blank"><?= t('En savoir plus', 'اعرفوا المزيد') ?></a></span></label>
        <p class="ferr" data-err="consent" role="alert"></p>
      </div>

      <div class="fstep send-step">
        <h2 class="fstep-h"><span class="fn">3</span><?= t('Envoyer la demande', 'إرسال الطلب') ?></h2>
        <div class="send-btns">
          <button class="btn btn-pink" type="submit" id="sendSite"<?= $mirror ? ' disabled' : '' ?>><?= icon('send') ?><span><?= t('Envoyer ma demande', 'إرسال طلبي') ?></span></button>
          <button class="btn btn-wa" type="button" id="sendWa"><?= icon('whatsapp') ?><span><?= t('Envoyer par WhatsApp', 'الإرسال عبر واتساب') ?></span></button>
        </div>
        <p class="send-note"><?= icon('shield-check') ?><span><?= t('Avec WhatsApp, votre demande est aussi enregistrée et WhatsApp s\'ouvre avec le message prêt : il vous suffit d\'appuyer sur « Envoyer ».', 'مع واتساب، يُسجَّل طلبكم أيضًا ويُفتح واتساب والرسالة جاهزة: يكفي أن تضغطوا على « إرسال ».') ?></span></p>
        <p class="form-msg" id="formMsg" role="alert"></p>
      </div>
    </form>

    <aside class="rdv-aside">
      <div class="aside-card" id="tipsCard">
        <h2 class="h4"><?= icon('clipboard-check') ?><span><?= t('Vos consignes de préparation', 'تعليمات التحضير') ?></span></h2>
        <div id="tipsWrap"><p class="empty-tip"><?= icon('hand-heart') ?><span><?= t('Cochez au moins une analyse pour afficher vos consignes de préparation.', 'حدّدوا تحليلًا واحدًا على الأقل لعرض تعليمات التحضير.') ?></span></p></div>
      </div>
      <div class="aside-card wa-preview">
        <h2 class="h4"><?= icon('whatsapp') ?><span><?= t('Aperçu du message WhatsApp', 'معاينة رسالة واتساب') ?></span></h2>
        <div class="bubble" id="waPreview" dir="auto"></div>
      </div>
      <div class="aside-card call-card">
        <p><?= t('Vous préférez appeler ?', 'تفضّلون الاتصال؟') ?></p>
        <?php foreach ($phones as $ph): ?><a class="btn btn-line btn-sm" href="<?= e($ph['href']) ?>"><?= icon('phone') ?><span class="ltr"><?= e($ph['label']) ?></span></a><?php endforeach; ?>
      </div>
    </aside>

    <div class="rdv-done" id="rdvDone" hidden tabindex="-1">
      <span class="done-ico"><?= icon('circle-check') ?></span>
      <h2><?= t('Demande bien reçue !', 'تم استلام طلبكم!') ?></h2>
      <p class="done-ref"><?= t('Votre référence', 'رقم المرجع') ?> : <b id="doneRef" dir="ltr"></b></p>
      <p id="doneText"><?= t('Nous vous rappelons au plus vite pour confirmer le jour et l\'heure. Gardez votre référence : elle vous sera demandée.', 'سنتصل بكم في أقرب وقت لتأكيد اليوم والساعة. احتفظوا برقم المرجع: سيُطلب منكم.') ?></p>
      <div id="doneTips"></div>
      <div class="done-btns">
        <a class="btn btn-wa" id="doneWa" href="#" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span id="doneWaLabel"><?= t('Envoyer aussi sur WhatsApp', 'أرسلوها أيضًا عبر واتساب') ?></span></a>
        <button class="btn btn-ghost" type="button" id="doneNew"><?= icon('plus') ?><span><?= t('Nouvelle demande', 'طلب جديد') ?></span></button>
        <a class="btn btn-line" href="<?= e(url('')) ?>"><?= icon('house') ?><span><?= t('Accueil', 'الرئيسية') ?></span></a>
      </div>
    </div>
  </div>
  <noscript><div class="wrap"><p class="notice"><?= t('Le formulaire a besoin de JavaScript. Appelez-nous ou écrivez-nous sur WhatsApp :', 'يحتاج النموذج إلى JavaScript. اتصلوا بنا أو راسلونا عبر واتساب:') ?> <a href="<?= e(wa_url(wa_hello())) ?>">WhatsApp</a></p></div></noscript>
</section>
<?= render('_steps') ?>
