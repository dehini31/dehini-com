<?php
/** Confidentialité. */
$email = setting('email');
?>
<section class="page-head slim">
  <div class="wrap narrow">
    <p class="kicker"><span class="sig"></span><span><?= t('Données personnelles', 'البيانات الشخصية') ?></span></p>
    <h1><?= t('Confidentialité', 'سياسة الخصوصية') ?></h1>
    <p class="lead"><?= t('Ce que le site enregistre, pourquoi, et vos droits. En bref : le strict nécessaire pour organiser votre rendez-vous, rien d\'autre.', 'ما الذي يحفظه الموقع، ولماذا، وما هي حقوقكم. باختصار: الضروري فقط لتنظيم موعدكم، لا أكثر.') ?></p>
  </div>
</section>
<section class="sec">
  <div class="wrap narrow prose">
    <?php if (current_lang() === 'ar'): ?>
    <h2>من نحن</h2>
    <p>مختبر ELBAHI FERTI — DIAG PMA، 11 شارع أحمد زبانة (طريق معسكر)، سيدي ياسين، 22000 سيدي بلعباس، الجزائر. نحن المسؤولون عن المعلومات التي ترسلونها عبر هذا الموقع.</p>
    <h2>ما الذي نحفظه</h2>
    <ul>
      <li><strong>طلب الموعد:</strong> الاسم، رقم الهاتف، لمن الموعد (الزوج، الزوجة، الزوجان)، التحاليل المختارة، التاريخ والفترة المفضّلة، ورسالتكم إن وُجدت.</li>
      <li><strong>حسابات المهنيين:</strong> الاسم، التخصص، المؤسسة، المدينة، الهاتف، البريد الإلكتروني وكلمة مرور مشفّرة.</li>
      <li><strong>الأمان:</strong> بصمة مشفّرة لعنوان IP (وليس العنوان نفسه) للحدّ من الطلبات المزعجة.</li>
    </ul>
    <p>لا نطلب أي نتيجة تحليل ولا أي وثيقة طبية عبر الموقع. لا نستعمل أدوات تتبّع إعلانية ولا نبيع بياناتكم.</p>
    <h2>لماذا</h2>
    <p>فقط للاتصال بكم، تأكيد موعدكم، إعطائكم تعليمات التحضير، والسماح للطبيب الذي وجّهكم بمتابعة طلبه.</p>
    <h2>من يطّلع عليها</h2>
    <p>فريق الاستقبال والإدارة في المختبر فقط، والطبيب أو العيادة التي أرسلت الطلب عند الاقتضاء. البيانات مخزّنة على خادم الموقع خارج المجلد العام.</p>
    <h2>واتساب</h2>
    <p>عند اختياركم «الإرسال عبر واتساب»، تُرسل الرسالة من هاتفكم عبر تطبيق واتساب، وتخضع لشروط وسياسة خصوصية واتساب.</p>
    <h2>المدة</h2>
    <p>تُحفظ طلبات المواعيد مدة لا تتجاوز سنتين بعد آخر تحديث، ثم تُحذف. يمكن حذف حسابات المهنيين بطلب منهم.</p>
    <h2>ملفات تعريف الارتباط</h2>
    <p>ملف <code>ef_lang</code> لتذكّر اللغة، وملفات الجلسة لتسجيل الدخول في الفضاء المهني والإدارة فقط.</p>
    <h2>حقوقكم</h2>
    <p>يمكنكم طلب الاطلاع على بياناتكم أو تصحيحها أو حذفها في أي وقت<?php if ($email !== ''): ?> عبر البريد <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a> أو<?php endif; ?> بالاتصال بالمختبر.</p>
    <?php else: ?>
    <h2>Qui sommes-nous</h2>
    <p>Laboratoire ELBAHI FERTI — DIAG PMA, 11, Bd Ahmed Zabana (Rue Mascara), Sidi Yacine, 22000 Sidi Bel Abbès, Algérie. Nous sommes responsables des informations que vous envoyez par ce site.</p>
    <h2>Ce que nous enregistrons</h2>
    <ul>
      <li><strong>Demande de rendez-vous</strong> : nom, téléphone, pour qui (homme, femme, couple), analyses cochées, date et moment souhaités, et votre message éventuel.</li>
      <li><strong>Comptes professionnels</strong> : nom, spécialité, établissement, ville, téléphone, e-mail et mot de passe chiffré.</li>
      <li><strong>Sécurité</strong> : une empreinte chiffrée de l'adresse IP (pas l'adresse elle-même) pour limiter les envois abusifs.</li>
    </ul>
    <p>Nous ne demandons aucun résultat d'analyse ni document médical sur le site. Pas de traceur publicitaire, aucune revente de données.</p>
    <h2>Pourquoi</h2>
    <p>Uniquement pour vous rappeler, confirmer votre rendez-vous, vous donner les consignes de préparation et permettre au médecin qui vous adresse de suivre sa demande.</p>
    <h2>Qui y a accès</h2>
    <p>Seulement l'équipe d'accueil et la direction du laboratoire, et le médecin ou la clinique qui a envoyé la demande le cas échéant. Les données sont stockées sur le serveur du site, hors du dossier public.</p>
    <h2>WhatsApp</h2>
    <p>Si vous choisissez « Envoyer par WhatsApp », le message part de votre téléphone par l'application WhatsApp, soumise à ses propres conditions et à sa politique de confidentialité.</p>
    <h2>Durée</h2>
    <p>Les demandes de rendez-vous sont conservées au plus deux ans après leur dernière mise à jour, puis supprimées. Les comptes professionnels sont supprimés sur simple demande.</p>
    <h2>Cookies</h2>
    <p>Un cookie <code>ef_lang</code> retient la langue ; des cookies de session servent uniquement à la connexion à l'espace professionnel et à l'administration.</p>
    <h2>Vos droits</h2>
    <p>Vous pouvez demander à consulter, corriger ou supprimer vos données à tout moment<?php if ($email !== ''): ?> par e-mail à <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a> ou<?php endif; ?> en appelant le laboratoire.</p>
    <?php endif; ?>
  </div>
</section>
