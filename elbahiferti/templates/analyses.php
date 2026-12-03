<?php
/** Page « Nos analyses » : détail homme / femme, zoom spermogramme, cycle hormonal. */
$lang = current_lang();
$item = function (string $key, string $title, string $text, string $prepIcon, string $prep, bool $open = false, string $extra = ''): string {
    $ar = ANALYSES[$key]['ar'] ?? '';
    return '<div class="item' . ($open ? ' open' : '') . '"><button class="item-btn" type="button" aria-expanded="' . ($open ? 'true' : 'false') . '">'
        . '<span class="box">' . icon('check') . '</span><span class="item-title"><b>' . $title . '</b>'
        . (current_lang() === 'fr' ? '<small class="ar-name" lang="ar">' . e($ar) . '</small>' : '') . '</span>'
        . '<span class="chev">' . icon('chevron-down') . '</span></button>'
        . '<div class="item-body"><div><div class="inner"><p>' . $text . '</p>'
        . ($prep !== '' ? '<p class="prep">' . icon($prepIcon) . '<span>' . $prep . '</span></p>' : '') . $extra
        . '<a class="item-rdv" href="' . e(url('rendez-vous?a=' . $key)) . '">' . icon('calendar-check') . '<span>' . t('Demander un rendez-vous pour cette analyse', 'طلب موعد لهذا التحليل') . '</span></a>'
        . '</div></div></div></div>';
};
$swimmer = function (string $style, string $dur): string {
    return '<div class="swimmer" style="' . $style . '" aria-hidden="true"><svg viewBox="0 0 120 30"><ellipse cx="106" cy="15" rx="10" ry="7" fill="currentColor"/><path d="M96 15 C 86 4, 78 26, 66 15 S 46 4, 34 15 S 14 26, 2 15" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><animate attributeName="d" dur="' . $dur . '" repeatCount="indefinite" values="M96 15 C 86 4, 78 26, 66 15 S 46 4, 34 15 S 14 26, 2 15;M96 15 C 86 26, 78 4, 66 15 S 46 26, 34 15 S 14 4, 2 15;M96 15 C 86 4, 78 26, 66 15 S 46 4, 34 15 S 14 26, 2 15"/></path></svg></div>';
};
$abst = t('Abstinence sexuelle de 2 à 7 jours avant le prélèvement.', 'امتناع جنسي من 2 إلى 7 أيام قبل أخذ العينة.');
$hormones = [
    'fsh' => 'FSH', 'lh' => 'LH', 'e2' => t('Œstradiol', 'إستراديول'), 'amh' => 'AMH', 'prl' => t('Prolactine', 'البرولاكتين'), 'prog' => t('Progestérone', 'البروجسترون'), 'tsh' => 'TSH',
];
$chips = '<div class="horm" id="hormChips">';
foreach ($hormones as $k => $n) $chips .= '<button type="button" data-h="' . $k . '">' . e($n) . '</button>';
$chips .= '</div>';
echo render('_page_head', [
    'kicker' => t('Nos analyses', 'تحاليلنا'),
    'title' => t('Une exploration complète <em>du couple</em>.', 'استكشاف شامل <em>للزوجين</em>.'),
    'sub' => t('Deux bilans complémentaires pour comprendre votre fertilité dans sa globalité. Touchez une analyse pour savoir à quoi elle sert et comment vous y préparer.', 'فحصان متكاملان لفهم خصوبتكم بشكل شامل. اضغطوا على أي تحليل لمعرفة فائدته وطريقة التحضير له.'),
    'icon' => 'microscope',
    'actions' => '<a class="btn btn-pink" href="' . e(url('rendez-vous')) . '">' . icon('calendar-check') . '<span>' . t('Prendre rendez-vous', 'احجزوا موعدًا') . '</span></a>',
]);
?>
<section class="sec analyses" id="detail">
  <div class="wrap">
    <div class="panels">
      <div class="panel man" id="homme" data-reveal>
        <div class="panel-head">
          <span class="g-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="14" r="6"/><path d="M14.5 9.5 20 4M15 4h5v5"/></svg></span>
          <div><span class="tag"><?= t('Homme', 'الرجل') ?></span><h2 class="h3"><?= t('Pour l\'homme', 'للرجل') ?></h2><p><?= t('Nos analyses pour évaluer la fertilité masculine', 'تحاليل لتقييم الخصوبة الذكورية') ?></p></div>
        </div>
        <div class="items">
          <?= $item('sg', 'Spermogramme', t('Évalue la concentration, la mobilité et la morphologie des spermatozoïdes. C\'est la première étape essentielle du bilan masculin.', 'يقيّم عدد الحيوانات المنوية وحركتها وشكلها. وهو الخطوة الأساسية الأولى في الفحص الذكوري.'), 'calendar-days', $abst) ?>
          <?= $item('sc', 'Spermocytogramme', t('Étude détaillée de la forme des spermatozoïdes (morphologie), souvent réalisée en complément du spermogramme.', 'دراسة مفصّلة لشكل الحيوانات المنوية، وغالبًا ما تُجرى مكمّلةً لتحليل السائل المنوي.'), 'calendar-days', $abst) ?>
          <?= $item('cu', 'Spermoculture', t('Recherche d\'une éventuelle infection du sperme pouvant affecter la fertilité.', 'البحث عن عدوى محتملة في السائل المنوي قد تؤثر على الخصوبة.'), 'droplets', t('Prélèvement dans des conditions d\'hygiène strictes, selon les consignes du laboratoire.', 'تؤخذ العينة في ظروف نظافة صارمة وفق تعليمات المختبر.')) ?>
          <?= $item('tms', t('TMS — Test de Migration et de Survie', 'TMS — اختبار الهجرة والبقاء'), t('Sélectionne les spermatozoïdes les plus mobiles et évalue leur survie. Il aide à orienter vers la technique d\'assistance médicale à la procréation la plus adaptée.', 'يفرز الحيوانات المنوية الأكثر حركة ويقيّم قدرتها على البقاء، ويساعد على توجيهكم نحو تقنية المساعدة الطبية على الإنجاب الأنسب.'), 'calendar-days', t('Mêmes conditions de prélèvement que pour le spermogramme.', 'نفس شروط أخذ العينة الخاصة بتحليل السائل المنوي.')) ?>
        </div>
      </div>

      <div class="panel woman" id="femme" data-reveal style="--d:.1s">
        <div class="panel-head">
          <span class="g-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="9" r="6"/><path d="M12 15v7M9 19h6"/></svg></span>
          <div><span class="tag"><?= t('Femme', 'المرأة') ?></span><h2 class="h3"><?= t('Pour la femme', 'للمرأة') ?></h2><p><?= t('Un bilan complet pour évaluer votre fertilité', 'فحص شامل لتقييم خصوبتكِ') ?></p></div>
        </div>
        <div class="items">
          <?= $item('tpc', t('TPC — Test Post-Coïtal', 'TPC — اختبار ما بعد الجماع'), t('Évalue la rencontre entre la glaire cervicale et les spermatozoïdes, quelques heures après un rapport.', 'يقيّم التفاعل بين مخاط عنق الرحم والحيوانات المنوية بعد ساعات من العلاقة الزوجية.'), 'clock', t('En période pré-ovulatoire, quelques heures après un rapport (généralement 6 à 12 h). Votre médecin vous précise la date exacte.', 'في الفترة التي تسبق الإباضة، بعد ساعات من العلاقة (عادةً من 6 إلى 12 ساعة). يحدد طبيبكم التاريخ بدقة.')) ?>
          <?= $item('bh', t('Bilan hormonal', 'التحاليل الهرمونية'), t('Aide à comprendre le fonctionnement de votre système reproductif et à identifier d\'éventuelles causes de déséquilibre.', 'تساعد على فهم وظيفة الجهاز التناسلي وتحديد أي أسباب محتملة لاختلال التوازن.'), '', '', true, $chips) ?>
        </div>
      </div>
    </div>

    <div class="couple" data-reveal>
      <span class="g-ico"><?= icon('users') ?></span>
      <div><h2 class="h3"><?= t('Couple — Consultation spécialisée', 'الزوجان — استشارة متخصصة') ?></h2><p><?= t('Un temps d\'échange pour faire le point sur votre parcours et vous orienter vers les examens adaptés.', 'لقاء للحوار وتقييم مساركم وتوجيهكم نحو الفحوصات المناسبة.') ?></p></div>
      <a class="btn btn-navy btn-sm" href="<?= e(url('rendez-vous?a=cp')) ?>"><span><?= t('Prendre rendez-vous', 'احجزوا موعدًا') ?></span><?= icon('arrow-right', 'flip-rtl') ?></a>
    </div>

    <div class="focus">
      <article class="zoom" data-reveal>
        <?= $swimmer('top:14%;--t:15s;--sd:-3s', '.9s') ?>
        <?= $swimmer('top:52%;--t:19s;--sd:-11s;width:90px', '1.1s') ?>
        <?= $swimmer('top:84%;--t:13s;--sd:-6s;width:70px', '.8s') ?>
        <p class="kicker"><?= t('Zoom', 'عن قرب') ?></p>
        <h2 class="h3">Spermogramme</h2>
        <p class="lead2"><?= t('Une première étape essentielle', 'خطوة أساسية أولى') ?></p>
        <p class="desc"><?= t('Le spermogramme permet d\'évaluer trois critères clés de la fertilité masculine :', 'يسمح تحليل السائل المنوي بتقييم ثلاثة معايير أساسية للخصوبة الذكورية:') ?></p>
        <div class="crit">
          <div><span class="n"><?= icon('layers') ?></span><span><b><?= t('La concentration', 'العدد') ?></b><small><?= t('Le nombre de spermatozoïdes', 'تركيز الحيوانات المنوية') ?></small></span></div>
          <div><span class="n"><?= icon('activity') ?></span><span><b><?= t('La mobilité', 'الحركة') ?></b><small><?= t('Leur capacité à se déplacer', 'قدرتها على التنقل') ?></small></span></div>
          <div><span class="n"><?= icon('scan-search') ?></span><span><b><?= t('La morphologie', 'الشكل') ?></b><small><?= t('Leur forme et leur structure', 'شكلها وبنيتها') ?></small></span></div>
        </div>
        <span class="ok"><?= icon('circle-check') ?><span><?= t('Un bilan simple, rapide et fiable', 'تحليل بسيط، سريع وموثوق') ?></span></span>
      </article>

      <article class="cycle" id="cycle" data-reveal style="--d:.1s">
        <div class="top">
          <div>
            <p class="kicker" style="margin-bottom:6px"><span class="sig"></span><span><?= t('Bilan hormonal', 'التحاليل الهرمونية') ?></span></p>
            <h2 class="h3"><?= t('Un regard sur votre équilibre', 'نظرة على توازنكِ') ?></h2>
            <p class="lead2"><?= t('Quand réaliser chaque dosage ?', 'متى يُجرى كل تحليل؟') ?></p>
          </div>
        </div>
        <div class="hselect" id="hselect" role="group" aria-label="<?= e(t('Choisir une hormone', 'اختيار هرمون')) ?>">
          <?php $first = true; foreach ($hormones as $k => $n): ?><button type="button" data-h="<?= $k ?>" aria-pressed="<?= $first ? 'true' : 'false' ?>"><?= e($n) ?></button><?php $first = false; endforeach; ?>
        </div>
        <div class="cycle-body">
          <div class="ring">
            <svg viewBox="0 0 320 320" id="ringSvg" aria-hidden="true"></svg>
            <div class="ring-center" aria-hidden="true"><b id="ringName">FSH</b><span id="ringWhen"></span></div>
          </div>
          <div>
            <div class="hinfo" id="hinfo" aria-live="polite"></div>
            <div class="legend" id="legend"></div>
          </div>
        </div>
        <p class="note"><?= icon('info') ?><span><?= t('Repères indicatifs pour un cycle de 28 jours. Suivez toujours les indications de votre médecin.', 'معلومات إرشادية لدورة من 28 يومًا. اتبعوا دائمًا توجيهات طبيبكم.') ?></span></p>
      </article>
    </div>
  </div>
</section>

<section class="sec-tight">
  <div class="wrap">
    <div class="rdv-band" data-reveal>
      <div class="rdv-band-text">
        <p class="kicker"><span class="sig"></span><span><?= t('Préparez votre visite', 'حضّروا زيارتكم') ?></span></p>
        <h2><?= t('Vos consignes de préparation, <em>en quelques clics</em>.', 'تعليمات التحضير، <em>ببضع نقرات</em>.') ?></h2>
        <p><?= t('Cochez les analyses prescrites par votre médecin : les consignes s\'affichent aussitôt, puis envoyez votre demande de rendez-vous en ligne ou par WhatsApp.', 'حدّدوا التحاليل التي وصفها لكم طبيبكم: تظهر التعليمات فورًا، ثم أرسلوا طلب موعدكم عبر الموقع أو واتساب.') ?></p>
      </div>
      <div class="rdv-band-actions">
        <a class="btn btn-pink" href="<?= e(url('rendez-vous')) ?>"><?= icon('clipboard-list') ?><span><?= t('Préparer ma visite', 'تحضير زيارتي') ?></span></a>
        <a class="btn btn-wa" href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span>WhatsApp</span></a>
      </div>
    </div>
  </div>
</section>
