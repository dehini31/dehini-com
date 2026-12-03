<?php
/** Page dédiée aux couples mariés. Variables : $posts (articles récents). */
$fr = current_lang() === 'fr';
echo render('_page_head', [
    'kicker' => t('Pour les couples', 'للأزواج'),
    'title' => t('Votre projet bébé, <em>pas à pas</em>.', 'مشروع طفلكم، <em>خطوة بخطوة</em>.'),
    'sub' => t('Vous êtes mariés et vous souhaitez un enfant ? La fertilité se comprend à deux. Nous vous aidons à savoir quand consulter, quelles analyses faire et comment vous y préparer, en toute discrétion.', 'أنتم متزوجون وترغبون في الإنجاب؟ الخصوبة تُفهم بين الزوجين معًا. نساعدكم على معرفة متى تستشيرون، أي التحاليل تُجرى وكيف تحضّرون لها، بكل سرية.'),
    'icon' => 'users',
    'actions' => '<a class="btn btn-pink" href="' . e(url('rendez-vous?a=cp')) . '">' . icon('calendar-check') . '<span>' . t('Rendez-vous du couple', 'موعد الزوجين') . '</span></a>'
        . '<a class="btn btn-wa" href="' . e(wa_url(t('Bonjour ELBAHI FERTI, nous sommes un couple et nous souhaitons faire un bilan de fertilité. Pouvez-vous nous conseiller ?', 'السلام عليكم ELBAHI FERTI، نحن زوجان ونرغب في إجراء فحص الخصوبة. هل يمكنكم توجيهنا؟'))) . '" target="_blank" rel="noopener">' . icon('whatsapp') . '<span>' . t('Poser une question', 'اطرحوا سؤالكم') . '</span></a>',
]);
?>
<section class="sec">
  <div class="wrap">
    <div class="head center" data-reveal>
      <p class="kicker"><span class="sig"></span><span><?= t('Quand consulter ?', 'متى تستشيرون؟') ?></span></p>
      <h2><?= t('Les repères <em>à connaître</em>.', 'معالم <em>يجب معرفتها</em>.') ?></h2>
      <p class="sub"><?= t('Un bilan n\'est pas un aveu d\'échec : c\'est souvent le moyen le plus rapide d\'être rassurés ou bien orientés.', 'الفحص ليس اعترافًا بالفشل: بل هو غالبًا أسرع طريق للاطمئنان أو للتوجيه الصحيح.') ?></p>
    </div>
    <div class="when-grid">
      <article class="when" data-reveal><span class="when-n">12</span><h3><?= t('mois d\'essais', 'شهرًا من المحاولة') ?></h3><p><?= t('Après un an de rapports réguliers sans contraception et sans grossesse, un bilan du couple est recommandé.', 'بعد سنة من العلاقات المنتظمة دون وسيلة منع ودون حمل، يُنصح بإجراء فحص للزوجين.') ?></p></article>
      <article class="when" data-reveal style="--d:.1s"><span class="when-n">6</span><h3><?= t('mois après 35 ans', 'أشهر بعد سن 35') ?></h3><p><?= t('Si la femme a 35 ans ou plus, n\'attendez pas : consultez après six mois d\'essais.', 'إذا كان عمر الزوجة 35 سنة أو أكثر، لا تنتظروا: استشيروا بعد ستة أشهر من المحاولة.') ?></p></article>
      <article class="when" data-reveal style="--d:.2s"><span class="when-n"><?= icon('circle-alert') ?></span><h3><?= t('sans attendre', 'دون انتظار') ?></h3><p><?= t('Cycles très irréguliers, antécédent médical ou chirurgical, infection, douleur : parlez-en tout de suite à votre médecin.', 'دورات غير منتظمة جدًا، سوابق طبية أو جراحية، عدوى، ألم: تحدّثوا مع طبيبكم فورًا.') ?></p></article>
    </div>
  </div>
</section>

<section class="sec soft">
  <div class="wrap two-col">
    <div data-reveal>
      <p class="kicker"><span class="sig"></span><span><?= t('Le bilan du couple', 'فحص الزوجين') ?></span></p>
      <h2><?= t('À deux, <em>dès le début</em>.', 'معًا، <em>منذ البداية</em>.') ?></h2>
      <p class="lead2"><?= t('Dans près d\'un cas sur deux, un facteur masculin est en cause. C\'est pourquoi le bilan regarde toujours les deux partenaires, en même temps.', 'في حوالي نصف الحالات يكون هناك عامل ذكوري. لذلك يشمل الفحص دائمًا الزوجين معًا وفي الوقت نفسه.') ?></p>
      <ul class="check-list">
        <li><?= icon('circle-check') ?><span><b><?= t('Pour monsieur', 'للزوج') ?></b> — <?= t('spermogramme, souvent complété par le spermocytogramme, la spermoculture ou le TMS.', 'تحليل السائل المنوي، وغالبًا مع تحليل الخلايا أو الزرع أو اختبار TMS.') ?></span></li>
        <li><?= icon('circle-check') ?><span><b><?= t('Pour madame', 'للزوجة') ?></b> — <?= t('bilan hormonal (FSH, LH, œstradiol, AMH, prolactine, progestérone, TSH) à des jours précis du cycle.', 'تحاليل هرمونية (FSH، LH، الإستراديول، AMH، البرولاكتين، البروجسترون، TSH) في أيام محددة من الدورة.') ?></span></li>
        <li><?= icon('circle-check') ?><span><b><?= t('Pour le couple', 'للزوجين') ?></b> — <?= t('test post-coïtal si votre médecin le demande, et une consultation pour faire le point ensemble.', 'اختبار ما بعد الجماع إذا طلبه طبيبكم، واستشارة لتقييم الوضع معًا.') ?></span></li>
      </ul>
      <div class="hero-ctas">
        <a class="btn btn-navy" href="<?= e(url('rendez-vous?a=sg,bh,cp')) ?>"><?= icon('clipboard-list') ?><span><?= t('Préparer le bilan du couple', 'تحضير فحص الزوجين') ?></span></a>
        <a class="btn btn-ghost" href="<?= e(url('analyses')) ?>"><span><?= t('Détail des analyses', 'تفاصيل التحاليل') ?></span><?= icon('arrow-right', 'flip-rtl') ?></a>
      </div>
    </div>
    <div class="timeline" data-reveal style="--d:.1s">
      <div class="tl"><span class="tl-n">1</span><div><h3><?= t('La demande', 'الطلب') ?></h3><p><?= t('Cochez les analyses prescrites et envoyez la demande en ligne ou par WhatsApp. Nous vous rappelons.', 'حدّدوا التحاليل الموصوفة وأرسلوا الطلب عبر الموقع أو واتساب. نتصل بكم.') ?></p></div></div>
      <div class="tl"><span class="tl-n">2</span><div><h3><?= t('Le bon jour', 'اليوم المناسب') ?></h3><p><?= t('Nous fixons ensemble une date compatible avec l\'abstinence de monsieur et le jour du cycle de madame.', 'نحدّد معًا تاريخًا يناسب مدة امتناع الزوج ويوم الدورة عند الزوجة.') ?></p></div></div>
      <div class="tl"><span class="tl-n">3</span><div><h3><?= t('Au laboratoire', 'في المختبر') ?></h3><p><?= t('Accueil discret, salle de prélèvement dédiée, une équipe qui prend le temps d\'expliquer.', 'استقبال بكل سرية، غرفة مخصصة لأخذ العينات، وفريق يأخذ وقته في الشرح.') ?></p></div></div>
      <div class="tl"><span class="tl-n">4</span><div><h3><?= t('Les résultats', 'النتائج') ?></h3><p><?= t('Remis en main propre ou à votre médecin, pour décider ensemble de la suite.', 'تُسلَّم لكم شخصيًا أو لطبيبكم، لتقرّروا معًا الخطوة التالية.') ?></p></div></div>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <div class="head center" data-reveal>
      <p class="kicker"><span class="sig"></span><span><?= t('Au quotidien', 'في حياتكم اليومية') ?></span></p>
      <h2><?= t('Les bons réflexes <em>pour votre fertilité</em>.', 'عادات جيدة <em>من أجل خصوبتكم</em>.') ?></h2>
    </div>
    <div class="tips-grid">
      <article class="tipc" data-reveal><span class="wi"><?= icon('cigarette-off') ?></span><h3><?= t('Sans tabac', 'بدون تدخين') ?></h3><p><?= t('Le tabac réduit la qualité des spermatozoïdes et la réserve ovarienne. Arrêter, même tard, aide toujours.', 'يُضعف التدخين جودة الحيوانات المنوية والمخزون المبيضي. التوقف، ولو متأخرًا، مفيد دائمًا.') ?></p></article>
      <article class="tipc" data-reveal style="--d:.08s"><span class="wi"><?= icon('apple') ?></span><h3><?= t('Bien manger', 'تغذية متوازنة') ?></h3><p><?= t('Fruits, légumes, poissons, peu de sucres rapides : un poids stable favorise l\'ovulation et la spermatogenèse.', 'فواكه، خضروات، أسماك، وقليل من السكريات السريعة: الوزن المستقر يساعد على الإباضة وإنتاج الحيوانات المنوية.') ?></p></article>
      <article class="tipc" data-reveal style="--d:.16s"><span class="wi"><?= icon('thermometer') ?></span><h3><?= t('Éviter la chaleur', 'تجنّب الحرارة') ?></h3><p><?= t('Pour monsieur : pas d\'ordinateur sur les genoux, pas de bains trop chauds ni de vêtements trop serrés.', 'للزوج: لا حاسوب على الركبتين، لا حمّامات ساخنة جدًا ولا ملابس ضيقة جدًا.') ?></p></article>
      <article class="tipc" data-reveal style="--d:.24s"><span class="wi"><?= icon('brain') ?></span><h3><?= t('Moins de stress', 'تقليل التوتر') ?></h3><p><?= t('Le désir d\'enfant peut peser. Parlez-en à deux, marchez, dormez : et n\'hésitez pas à poser vos questions.', 'الرغبة في الإنجاب قد تكون ثقيلة. تحدّثوا معًا، امشوا، ناموا جيدًا: ولا تترددوا في طرح أسئلتكم.') ?></p></article>
    </div>
    <p class="note center-note"><?= icon('info') ?><span><?= t('Ces conseils généraux ne remplacent pas l\'avis de votre médecin.', 'هذه نصائح عامة لا تعوّض رأي طبيبكم.') ?></span></p>
  </div>
</section>

<section class="sec-tight">
  <div class="wrap">
    <div class="rdv-band" data-reveal>
      <div class="rdv-band-text">
        <p class="kicker"><span class="sig"></span><span><?= t('Discrétion', 'السرية') ?></span></p>
        <h2><?= t('Vos questions restent <em>entre nous</em>.', 'أسئلتكم تبقى <em>بيننا</em>.') ?></h2>
        <p><?= t('Écrivez-nous sur WhatsApp ou appelez-nous : nous répondons à chacun avec respect et confidentialité, en français ou en arabe.', 'راسلونا عبر واتساب أو اتصلوا بنا: نجيب الجميع باحترام وسرية، بالعربية أو بالفرنسية.') ?></p>
      </div>
      <div class="rdv-band-actions">
        <a class="btn btn-pink" href="<?= e(url('rendez-vous?a=cp')) ?>"><?= icon('calendar-check') ?><span><?= t('Prendre rendez-vous', 'احجزوا موعدًا') ?></span></a>
        <a class="btn btn-wa" href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span>WhatsApp</span></a>
      </div>
    </div>
  </div>
</section>

<?php if ($posts): ?>
<section class="sec">
  <div class="wrap">
    <div class="head-row" data-reveal>
      <div class="head">
        <p class="kicker"><span class="sig"></span><span><?= t('À lire', 'للقراءة') ?></span></p>
        <h2><?= t('Nos articles <em>pour vous</em>.', 'مقالاتنا <em>لكم</em>.') ?></h2>
      </div>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('blog')) ?>"><span><?= t('Tous les articles', 'كل المقالات') ?></span><?= icon('arrow-right', 'flip-rtl') ?></a>
    </div>
    <div class="post-grid">
      <?php foreach ($posts as $i => $post) echo render('_post_card', ['post' => $post, 'i' => $i]); ?>
    </div>
  </div>
</section>
<?php endif; ?>
