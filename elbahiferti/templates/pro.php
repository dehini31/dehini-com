<?php
/** Espace professionnel. Variables : $state (auth|reset|dash|down), $pro, $resetTok, $resetOk. */
$lang = current_lang();
$mirror = is_mirror();
$kinds = ['medecin' => t('Médecin', 'طبيب'), 'clinique' => t('Clinique / centre', 'عيادة / مركز')];
?>
<section class="page-head slim pro-head">
  <div class="wrap">
    <p class="kicker"><span class="sig"></span><span><?= t('Espace professionnel', 'فضاء المهنيين') ?></span></p>
    <?php if ($state === 'dash'): ?>
    <h1><?= t('Bonjour', 'مرحبًا') ?>, <em><?= e($pro['name']) ?></em></h1>
    <p class="lead"><?= t('Adressez vos patients au laboratoire et suivez leurs demandes.', 'وجّهوا مرضاكم إلى المختبر وتابعوا طلباتهم.') ?></p>
    <?php else: ?>
    <h1><?= t('Médecins et cliniques, <em>travaillons ensemble</em>.', 'الأطباء والعيادات، <em>لنعمل معًا</em>.') ?></h1>
    <p class="lead"><?= t('Créez votre compte, adressez vos patients en ligne et suivez l\'avancement de chaque demande : confirmée, réalisée, résultats disponibles au laboratoire.', 'أنشئوا حسابكم، وجّهوا مرضاكم عبر الإنترنت وتابعوا كل طلب: مؤكَّد، منجَز، النتائج متوفرة في المختبر.') ?></p>
    <?php endif; ?>
  </div>
</section>

<section class="sec pro-sec">
  <div class="wrap">
<?php if ($mirror): ?>
    <div class="notice big"><?= icon('info') ?><span><?= t('L\'espace professionnel est disponible sur le site officiel du laboratoire :', 'فضاء المهنيين متوفر على الموقع الرسمي للمختبر:') ?> <a href="https://<?= EF_PRIMARY_HOST ?>/<?= $lang === 'ar' ? 'ar/' : '' ?>espace-pro"><?= EF_PRIMARY_HOST ?>/espace-pro</a></span></div>

<?php elseif ($state === 'down'): ?>
    <div class="notice big warn"><?= icon('circle-alert') ?><span><?= t('L\'espace professionnel est momentanément indisponible. Réessayez dans quelques minutes ou appelez le laboratoire.', 'فضاء المهنيين غير متاح مؤقتًا. أعيدوا المحاولة بعد دقائق أو اتصلوا بالمختبر.') ?></span></div>

<?php elseif ($state === 'reset'): ?>
    <div class="auth-one">
      <?php if ($resetOk): ?>
      <form class="card-form" id="resetForm" novalidate>
        <h2 class="h3"><?= icon('key-round') ?><span><?= t('Nouveau mot de passe', 'كلمة مرور جديدة') ?></span></h2>
        <div class="field">
          <label for="r-pass"><?= t('Mot de passe (8 caractères minimum)', 'كلمة المرور (8 أحرف على الأقل)') ?></label>
          <div class="pass-wrap"><input id="r-pass" name="password" type="password" autocomplete="new-password" minlength="8" required dir="ltr"><button class="eye" type="button" aria-label="<?= e(t('Afficher', 'إظهار')) ?>"><?= icon('eye') ?></button></div>
        </div>
        <p class="form-msg" role="alert"></p>
        <button class="btn btn-navy" type="submit"><?= icon('save') ?><span><?= t('Enregistrer', 'حفظ') ?></span></button>
      </form>
      <?php else: ?>
      <div class="notice big warn"><?= icon('circle-alert') ?><span><?= t('Ce lien n\'est plus valable (il expire au bout d\'une heure).', 'هذا الرابط لم يعد صالحًا (تنتهي صلاحيته بعد ساعة).') ?> <a href="<?= e(url('espace-pro')) ?>#forgot"><?= t('Refaire une demande', 'إعادة الطلب') ?></a></span></div>
      <?php endif; ?>
    </div>

<?php elseif ($state === 'auth'): ?>
    <div class="auth-grid">
      <div class="auth-card">
        <div class="tabs" role="tablist">
          <button type="button" role="tab" id="tab-login" aria-controls="loginForm" aria-selected="true"><?= t('Se connecter', 'تسجيل الدخول') ?></button>
          <button type="button" role="tab" id="tab-register" aria-controls="registerForm" aria-selected="false"><?= t('Créer un compte', 'إنشاء حساب') ?></button>
        </div>

        <form class="card-form" id="loginForm" role="tabpanel" aria-labelledby="tab-login" novalidate>
          <div class="field"><label for="l-email"><?= t('E-mail', 'البريد الإلكتروني') ?></label><input id="l-email" name="email" type="email" autocomplete="username" required dir="ltr"></div>
          <div class="field">
            <label for="l-pass"><?= t('Mot de passe', 'كلمة المرور') ?></label>
            <div class="pass-wrap"><input id="l-pass" name="password" type="password" autocomplete="current-password" required dir="ltr"><button class="eye" type="button" aria-label="<?= e(t('Afficher', 'إظهار')) ?>"><?= icon('eye') ?></button></div>
          </div>
          <p class="form-msg" role="alert"></p>
          <button class="btn btn-navy" type="submit"><?= icon('log-in') ?><span><?= t('Se connecter', 'تسجيل الدخول') ?></span></button>
          <button class="linkbtn" type="button" data-show="forgotForm"><?= t('Mot de passe oublié ?', 'نسيتم كلمة المرور؟') ?></button>
        </form>

        <form class="card-form" id="forgotForm" hidden novalidate>
          <h2 class="h4"><?= t('Mot de passe oublié', 'نسيان كلمة المرور') ?></h2>
          <p class="hint-t"><?= t('Indiquez l\'e-mail de votre compte : vous recevrez un lien pour choisir un nouveau mot de passe.', 'أدخلوا البريد الإلكتروني لحسابكم: ستتلقون رابطًا لاختيار كلمة مرور جديدة.') ?></p>
          <div class="field"><label for="fg-email"><?= t('E-mail', 'البريد الإلكتروني') ?></label><input id="fg-email" name="email" type="email" autocomplete="email" required dir="ltr"></div>
          <p class="form-msg" role="alert"></p>
          <button class="btn btn-navy" type="submit"><?= icon('send') ?><span><?= t('Recevoir le lien', 'استلام الرابط') ?></span></button>
          <button class="linkbtn" type="button" data-show="loginForm"><?= t('Retour à la connexion', 'العودة لتسجيل الدخول') ?></button>
        </form>

        <form class="card-form" id="registerForm" role="tabpanel" aria-labelledby="tab-register" hidden novalidate>
          <div class="field">
            <span class="flabel" id="k-l"><?= t('Vous êtes', 'أنتم') ?></span>
            <div class="seg-radio" role="radiogroup" aria-labelledby="k-l">
              <?php foreach ($kinds as $k => $label): ?><label><input type="radio" name="kind" value="<?= $k ?>"<?= $k === 'medecin' ? ' checked' : '' ?>><span><?= icon($k === 'medecin' ? 'stethoscope' : 'building-2') ?><?= e($label) ?></span></label><?php endforeach; ?>
            </div>
            <p class="ferr" data-err="kind"></p>
          </div>
          <div class="fgrid">
            <div class="field"><label for="g-name" data-l-medecin="<?= e(t('Nom et prénom (Dr)', 'الاسم واللقب (د.)')) ?>" data-l-clinique="<?= e(t('Nom de la clinique / du centre', 'اسم العيادة / المركز')) ?>"><?= t('Nom et prénom (Dr)', 'الاسم واللقب (د.)') ?></label><input id="g-name" name="name" type="text" maxlength="100" autocomplete="name" required><p class="ferr" data-err="name"></p></div>
            <div class="field">
              <label for="g-spec"><?= t('Spécialité', 'التخصص') ?></label>
              <select id="g-spec" name="specialty">
                <option value=""><?= t('Choisir…', 'اختيار…') ?></option>
                <?php foreach (PRO_SPECIALTIES as $s): ?><option><?= e($s) ?></option><?php endforeach; ?>
              </select>
              <p class="ferr" data-err="specialty"></p>
            </div>
          </div>
          <div class="fgrid">
            <div class="field"><label for="g-est"><?= t('Cabinet / établissement', 'العيادة / المؤسسة') ?> <small><?= t('(facultatif)', '(اختياري)') ?></small></label><input id="g-est" name="establishment" type="text" maxlength="120" autocomplete="organization"></div>
            <div class="field"><label for="g-city"><?= t('Ville / wilaya', 'المدينة / الولاية') ?></label><input id="g-city" name="city" type="text" maxlength="80" autocomplete="address-level2" required><p class="ferr" data-err="city"></p></div>
          </div>
          <div class="fgrid">
            <div class="field"><label for="g-phone"><?= t('Téléphone', 'الهاتف') ?></label><input id="g-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" required dir="ltr"><p class="ferr" data-err="phone"></p></div>
            <div class="field"><label for="g-email"><?= t('E-mail (identifiant)', 'البريد الإلكتروني (اسم المستخدم)') ?></label><input id="g-email" name="email" type="email" autocomplete="email" required dir="ltr"><p class="ferr" data-err="email"></p></div>
          </div>
          <div class="field">
            <label for="g-pass"><?= t('Mot de passe (8 caractères minimum)', 'كلمة المرور (8 أحرف على الأقل)') ?></label>
            <div class="pass-wrap"><input id="g-pass" name="password" type="password" autocomplete="new-password" minlength="8" required dir="ltr"><button class="eye" type="button" aria-label="<?= e(t('Afficher', 'إظهار')) ?>"><?= icon('eye') ?></button></div>
            <p class="ferr" data-err="password"></p>
          </div>
          <div class="hp" aria-hidden="true"><label for="g-web">Site web</label><input id="g-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>
          <label class="consent" for="g-ok"><input id="g-ok" name="accept" type="checkbox" required><span><?= t('Je certifie être un professionnel de santé et j\'accepte que mes informations soient vérifiées par le laboratoire.', 'أشهد أنني مهني صحة وأوافق على أن يتحقق المختبر من معلوماتي.') ?> <a href="<?= e(url('confidentialite')) ?>" target="_blank"><?= t('Confidentialité', 'الخصوصية') ?></a></span></label>
          <p class="ferr" data-err="accept"></p>
          <p class="form-msg" role="alert"></p>
          <button class="btn btn-pink" type="submit"><?= icon('user-plus') ?><span><?= t('Créer mon compte', 'إنشاء حسابي') ?></span></button>
        </form>

        <div class="reg-done" id="regDone" hidden tabindex="-1">
          <span class="done-ico"><?= icon('clock') ?></span>
          <h2 class="h3"><?= t('Compte créé, en attente de validation', 'تم إنشاء الحساب، في انتظار التفعيل') ?></h2>
          <p><?= t('Le laboratoire vérifie vos informations et active votre compte, en général sous 24 heures ouvrées. Vous recevrez un e-mail de confirmation.', 'يتحقق المختبر من معلوماتكم ويفعّل حسابكم، عادةً خلال 24 ساعة عمل. ستتلقون رسالة تأكيد بالبريد الإلكتروني.') ?></p>
          <a class="btn btn-wa btn-sm" href="<?= e(wa_url(t('Bonjour ELBAHI FERTI, je viens de créer mon compte professionnel sur le site. Merci de le valider.', 'السلام عليكم ELBAHI FERTI، أنشأت حسابي المهني على الموقع. أرجو تفعيله.'))) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span><?= t('Prévenir le laboratoire', 'إعلام المختبر') ?></span></a>
        </div>
      </div>

      <div class="pro-benefits">
        <h2 class="h3"><?= t('Ce que vous permet votre espace', 'ما يتيحه لكم فضاؤكم') ?></h2>
        <ul class="ben">
          <li><span class="wi"><?= icon('send') ?></span><div><b><?= t('Adresser un patient en 1 minute', 'توجيه مريض في دقيقة') ?></b><p><?= t('Cochez les analyses, indiquez le patient : le laboratoire l\'appelle pour fixer le rendez-vous.', 'حدّدوا التحاليل وبيانات المريض: يتصل المختبر به لتحديد الموعد.') ?></p></div></li>
          <li><span class="wi"><?= icon('whatsapp') ?></span><div><b><?= t('Consignes envoyées au patient', 'تعليمات تُرسل للمريض') ?></b><p><?= t('Un message WhatsApp prêt à envoyer à votre patient, avec la liste des analyses et la préparation.', 'رسالة واتساب جاهزة لإرسالها لمريضكم، مع قائمة التحاليل وطريقة التحضير.') ?></p></div></li>
          <li><span class="wi"><?= icon('activity') ?></span><div><b><?= t('Suivi en temps réel', 'متابعة مباشرة') ?></b><p><?= t('Nouvelle, confirmée, réalisée : voyez où en est chaque demande, avec la date du rendez-vous.', 'جديد، مؤكَّد، منجَز: تابعوا حالة كل طلب مع تاريخ الموعد.') ?></p></div></li>
          <li><span class="wi"><?= icon('shield-check') ?></span><div><b><?= t('Comptes vérifiés', 'حسابات موثّقة') ?></b><p><?= t('Chaque compte est validé par le laboratoire. Vous ne voyez que vos propres demandes.', 'كل حساب يُفعَّل من طرف المختبر. لا ترون إلا طلباتكم.') ?></p></div></li>
        </ul>
      </div>
    </div>

<?php else: /* dash */ ?>
    <div class="dash" id="dash">
      <div class="dash-bar">
        <div class="tabs" role="tablist">
          <button type="button" role="tab" data-tab="new" aria-selected="true"><?= icon('plus') ?><span><?= t('Adresser un patient', 'توجيه مريض') ?></span></button>
          <button type="button" role="tab" data-tab="list" aria-selected="false"><?= icon('list') ?><span><?= t('Mes demandes', 'طلباتي') ?></span> <span class="badge" id="listCount"></span></button>
          <button type="button" role="tab" data-tab="profile" aria-selected="false"><?= icon('user') ?><span><?= t('Mon profil', 'ملفي') ?></span></button>
        </div>
        <button class="btn btn-line btn-sm" type="button" id="logout"><?= icon('log-out') ?><span><?= t('Déconnexion', 'تسجيل الخروج') ?></span></button>
      </div>

      <section class="dash-panel" data-panel="new">
        <div class="rdv-grid">
          <form class="rdv-form" id="proForm" novalidate>
            <div class="fstep">
              <h2 class="fstep-h"><span class="fn">1</span><?= t('Analyses demandées', 'التحاليل المطلوبة') ?> <span class="count" id="count">0</span></h2>
              <?= render('_sheet', ['pre' => [], 'idp' => 'pro']) ?>
              <p class="ferr" data-err="analyses" role="alert"></p>
            </div>
            <div class="fstep">
              <h2 class="fstep-h"><span class="fn">2</span><?= t('Patient', 'المريض') ?></h2>
              <div class="fgrid">
                <div class="field"><label for="p-name"><?= t('Nom et prénom du patient', 'اسم ولقب المريض') ?></label><input id="p-name" name="name" type="text" maxlength="80" required autocomplete="off"><p class="ferr" data-err="name"></p></div>
                <div class="field"><label for="p-phone"><?= t('Téléphone du patient', 'هاتف المريض') ?></label><input id="p-phone" name="phone" type="tel" inputmode="tel" maxlength="20" required dir="ltr" autocomplete="off"><p class="ferr" data-err="phone"></p></div>
              </div>
              <div class="field">
                <span class="flabel" id="pw-l"><?= t('Pour', 'لـ') ?></span>
                <div class="seg-radio" role="radiogroup" aria-labelledby="pw-l">
                  <?php foreach (WHO as $k => $w): ?><label><input type="radio" name="who" value="<?= $k ?>"><span><?= e($w[$lang]) ?></span></label><?php endforeach; ?>
                </div>
              </div>
              <div class="fgrid">
                <div class="field"><label for="p-date"><?= t('Date souhaitée', 'التاريخ المفضّل') ?></label><input id="p-date" name="pref_date" type="date" min="<?= date('Y-m-d') ?>"><p class="ferr" data-err="pref_date"></p></div>
                <div class="field"><label for="p-slot"><?= t('Moment', 'الفترة') ?></label><select id="p-slot" name="pref_slot"><option value=""><?= t('Peu importe', 'لا يهم') ?></option><?php foreach (SLOTS as $k => $s): ?><option value="<?= $k ?>"><?= e($s[$lang]) ?></option><?php endforeach; ?></select></div>
              </div>
              <div class="field"><label for="p-msg"><?= t('Note pour le laboratoire', 'ملاحظة للمختبر') ?> <small><?= t('(contexte clinique utile, jour du cycle…)', '(معلومات سريرية مفيدة، يوم الدورة…)') ?></small></label><textarea id="p-msg" name="message" rows="3" maxlength="800"></textarea><p class="ferr" data-err="message"></p></div>
              <label class="consent" for="p-urg"><input id="p-urg" name="urgent" type="checkbox"><span><b><?= t('Urgent', 'مستعجل') ?></b> — <?= t('à traiter en priorité', 'يُعالج بالأولوية') ?></span></label>
              <label class="consent" for="p-ok"><input id="p-ok" name="consent" type="checkbox" required><span><?= t('Le patient est informé que ses coordonnées sont transmises au laboratoire pour organiser son rendez-vous.', 'المريض على علم بأن معلوماته تُرسل إلى المختبر لتنظيم موعده.') ?></span></label>
              <p class="ferr" data-err="consent"></p>
            </div>
            <div class="fstep send-step">
              <p class="form-msg" role="alert"></p>
              <button class="btn btn-pink" type="submit"><?= icon('send') ?><span><?= t('Envoyer au laboratoire', 'إرسال إلى المختبر') ?></span></button>
            </div>
          </form>
          <aside class="rdv-aside">
            <div class="aside-card">
              <h2 class="h4"><?= icon('clipboard-check') ?><span><?= t('Consignes pour le patient', 'تعليمات للمريض') ?></span></h2>
              <div id="tipsWrap"><p class="empty-tip"><?= icon('hand-heart') ?><span><?= t('Cochez les analyses pour afficher les consignes.', 'حدّدوا التحاليل لعرض التعليمات.') ?></span></p></div>
            </div>
          </aside>
          <div class="rdv-done" id="proDone" hidden tabindex="-1">
            <span class="done-ico"><?= icon('circle-check') ?></span>
            <h2><?= t('Demande transmise au laboratoire', 'تم إرسال الطلب إلى المختبر') ?></h2>
            <p class="done-ref"><?= t('Référence', 'المرجع') ?> : <b id="doneRef" dir="ltr"></b></p>
            <p><?= t('Le laboratoire contacte votre patient pour fixer le rendez-vous. Vous pouvez aussi lui envoyer ses consignes maintenant :', 'سيتصل المختبر بمريضكم لتحديد الموعد. يمكنكم أيضًا إرسال التعليمات له الآن:') ?></p>
            <div class="done-btns">
              <a class="btn btn-wa" id="donePatient" href="#" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span><?= t('Consignes au patient (WhatsApp)', 'التعليمات للمريض (واتساب)') ?></span></a>
              <button class="btn btn-ghost" type="button" id="doneNew"><?= icon('plus') ?><span><?= t('Adresser un autre patient', 'توجيه مريض آخر') ?></span></button>
            </div>
          </div>
        </div>
      </section>

      <section class="dash-panel" data-panel="list" hidden>
        <div class="list-tools">
          <label class="search"><?= icon('search') ?><input type="search" id="q" placeholder="<?= e(t('Rechercher un patient, une référence…', 'البحث عن مريض، مرجع…')) ?>"></label>
          <select id="fStatus" aria-label="<?= e(t('Statut', 'الحالة')) ?>">
            <option value=""><?= t('Tous les statuts', 'كل الحالات') ?></option>
            <?php foreach (APPT_STATUS_LABELS as $k => $l): ?><option value="<?= $k ?>"><?= e($l[$lang]) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div id="apptList" class="appt-list" aria-live="polite"></div>
      </section>

      <section class="dash-panel" data-panel="profile" hidden>
        <div class="profile-grid">
          <form class="card-form" id="profileForm" novalidate>
            <h2 class="h4"><?= t('Mes informations', 'معلوماتي') ?></h2>
            <input type="hidden" name="kind" value="<?= e($pro['kind']) ?>">
            <div class="field"><label for="m-name"><?= t('Nom', 'الاسم') ?></label><input id="m-name" name="name" type="text" maxlength="100" value="<?= e($pro['name']) ?>"><p class="ferr" data-err="name"></p></div>
            <div class="field"><label for="m-spec"><?= t('Spécialité', 'التخصص') ?></label><input id="m-spec" name="specialty" type="text" maxlength="80" value="<?= e($pro['specialty']) ?>" list="specs"><datalist id="specs"><?php foreach (PRO_SPECIALTIES as $s): ?><option value="<?= e($s) ?>"><?php endforeach; ?></datalist><p class="ferr" data-err="specialty"></p></div>
            <div class="field"><label for="m-est"><?= t('Cabinet / établissement', 'العيادة / المؤسسة') ?></label><input id="m-est" name="establishment" type="text" maxlength="120" value="<?= e($pro['establishment']) ?>"></div>
            <div class="fgrid">
              <div class="field"><label for="m-city"><?= t('Ville', 'المدينة') ?></label><input id="m-city" name="city" type="text" maxlength="80" value="<?= e($pro['city']) ?>"><p class="ferr" data-err="city"></p></div>
              <div class="field"><label for="m-phone"><?= t('Téléphone', 'الهاتف') ?></label><input id="m-phone" name="phone" type="tel" maxlength="20" dir="ltr" value="<?= e(phone_display((string) $pro['phone'])) ?>"><p class="ferr" data-err="phone"></p></div>
            </div>
            <p class="hint-t"><?= t('E-mail du compte', 'البريد الإلكتروني للحساب') ?> : <b dir="ltr"><?= e($pro['email']) ?></b></p>
            <p class="form-msg" role="alert"></p>
            <button class="btn btn-navy" type="submit"><?= icon('save') ?><span><?= t('Enregistrer', 'حفظ') ?></span></button>
          </form>
          <form class="card-form" id="passForm" novalidate>
            <h2 class="h4"><?= t('Changer de mot de passe', 'تغيير كلمة المرور') ?></h2>
            <div class="field"><label for="m-cur"><?= t('Mot de passe actuel', 'كلمة المرور الحالية') ?></label><input id="m-cur" name="current" type="password" autocomplete="current-password" dir="ltr"></div>
            <div class="field"><label for="m-new"><?= t('Nouveau mot de passe (8 caractères minimum)', 'كلمة المرور الجديدة (8 أحرف على الأقل)') ?></label><input id="m-new" name="password" type="password" autocomplete="new-password" minlength="8" dir="ltr"></div>
            <p class="form-msg" role="alert"></p>
            <button class="btn btn-navy" type="submit"><?= icon('key-round') ?><span><?= t('Changer', 'تغيير') ?></span></button>
          </form>
        </div>
      </section>
    </div>

    <dialog class="modal" id="apptModal" aria-labelledby="apptModalTitle">
      <div class="modal-in">
        <button class="modal-x" type="button" data-close aria-label="<?= e(t('Fermer', 'إغلاق')) ?>"><?= icon('x') ?></button>
        <div id="apptModalBody"></div>
      </div>
    </dialog>
<?php endif; ?>
  </div>
</section>
