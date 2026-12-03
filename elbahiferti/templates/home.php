<?php
/** Accueil. Variables : $posts (3 derniers articles). */
$marquee = [
    t('Spermogramme', 'تحليل السائل المنوي'), t('Spermocytogramme', 'تحليل خلايا السائل المنوي'), t('Spermoculture', 'زرع السائل المنوي'),
    'TMS', t('Test post-coïtal', 'اختبار ما بعد الجماع'), 'FSH', 'LH', t('Œstradiol', 'إستراديول'), 'AMH', t('Prolactine', 'البرولاكتين'),
    t('Progestérone', 'البروجسترون'), 'TSH', t('Consultation couple', 'استشارة الزوجين'),
];
$wordmark = '';
foreach (str_split('ELBAHI FERTI') as $i => $ch) $wordmark .= '<span style="--i:' . $i . '">' . ($ch === ' ' ? '&nbsp;' : $ch) . '</span>';
?>
<!-- ============ Hero ============ -->
<section class="hero" id="hero">
  <div class="wrap hero-grid">
    <div class="hero-text">
      <span class="pill"><span class="dot"><?= icon('heart') ?></span><span><?= t('Votre fertilité, notre expertise', 'خصوبتكم، خبرتنا') ?></span></span>
      <h1><?= t('Nous vous accompagnons jusqu\'à la <em>venue de votre bébé</em>.', 'نرافقكم حتى <em>اللقاء بمولودكم</em>.') ?></h1>
      <p class="lead"><?= t('Des analyses fiables pour mieux comprendre votre fertilité. Une prise en charge médicale rigoureuse, avec chaleur et humanité, à chaque étape.', 'تحاليل دقيقة لفهم أفضل لخصوبتكم. رعاية طبية دقيقة بروح إنسانية دافئة، في كل مرحلة.') ?></p>
      <div class="hero-ctas">
        <a class="btn btn-pink" href="<?= e(url('rendez-vous')) ?>"><?= icon('calendar-check') ?><span><?= t('Prendre rendez-vous', 'احجزوا موعدًا') ?></span></a>
        <a class="btn btn-ghost" href="<?= e(url('analyses')) ?>"><span><?= t('Découvrir nos analyses', 'اكتشفوا تحاليلنا') ?></span><?= icon('arrow-right', 'flip-rtl') ?></a>
      </div>
      <div class="values">
        <span class="value"><?= icon('badge-check') ?><span><?= t('Fiabilité', 'الدقة') ?></span></span>
        <span class="value"><?= icon('award') ?><span><?= t('Expertise', 'الخبرة') ?></span></span>
        <span class="value"><?= icon('hand-heart') ?><span><?= t('Accompagnement', 'المرافقة') ?></span></span>
      </div>
    </div>

    <div class="stage" id="stage">
      <div class="halo"></div>
      <div class="orbit"></div>
      <div class="orbit o2"></div>
      <div class="mark" id="mark" role="img" aria-label="<?= e(t('Le symbole ELBAHI FERTI : un « H » qui berce un bébé endormi', 'رمز ELBAHI FERTI: حرف « H » يهدهد رضيعًا نائمًا')) ?>">
        <div class="symbol">
          <img class="l-hand-l" src="<?= e(rel_url('assets/sym-hand-l.webp')) ?>" width="542" height="337" alt="">
          <img class="l-hand-r" src="<?= e(rel_url('assets/sym-hand-r.webp')) ?>" width="542" height="337" alt="">
          <div class="cradle">
            <img class="l-bowl" src="<?= e(rel_url('assets/sym-bowl.webp')) ?>" width="542" height="337" alt="">
            <img class="l-baby" src="<?= e(rel_url('assets/sym-baby.webp')) ?>" width="542" height="337" alt="">
          </div>
        </div>
        <div class="wordmark" aria-hidden="true">
          <span class="wm-name"><?= $wordmark ?></span>
          <span class="wm-sub"><span>DIAG PMA</span></span>
        </div>
      </div>
      <div class="chip c1" aria-hidden="true"><span style="--fd:0s">Spermogramme</span></div>
      <div class="chip c2" aria-hidden="true"><span style="--fd:1.2s">AMH</span></div>
      <div class="chip c3" aria-hidden="true"><span style="--fd:.6s">TMS</span></div>
      <div class="chip c4" aria-hidden="true"><span style="--fd:2s">FSH · LH</span></div>
      <div class="chip c5" aria-hidden="true"><span style="--fd:1.6s"><?= t('Bilan hormonal', 'التحاليل الهرمونية') ?></span></div>
      <div class="chip c6" aria-hidden="true"><span style="--fd:.9s">TPC</span></div>
      <p class="hint" aria-hidden="true"><?= icon('sparkles') ?><span><?= t('Touchez le bébé', 'المسوا الرضيع') ?></span></p>
    </div>
  </div>
  <div class="wave" aria-hidden="true">
    <svg viewBox="0 0 1440 140" preserveAspectRatio="none">
      <path d="M0 96 C 260 40 520 30 760 70 S 1200 132 1440 60 L1440 140 L0 140 Z" fill="#173775"/>
      <path d="M0 84 C 260 28 520 18 760 58 S 1200 120 1440 48" fill="none" stroke="#E72F78" stroke-width="5"/>
    </svg>
  </div>
</section>

<div class="marquee" aria-hidden="true"><div class="marquee-track"><?php for ($k = 0; $k < 2; $k++) foreach ($marquee as $m) echo '<span>' . e($m) . '</span>'; ?></div></div>

<!-- ============ Valeurs : les trois H ============ -->
<section class="sec values-sec" id="valeurs">
  <div class="wrap">
    <div class="head center" data-reveal>
      <p class="kicker"><span class="sig"></span><span><?= t('Nos valeurs', 'قيمنا') ?></span></p>
      <h2><?= t('Trois « H » au cœur <em>de notre symbole</em>.', 'ثلاثة « H » في قلب <em>رمزنا</em>.') ?></h2>
    </div>
    <div class="h-cards">
      <article class="h-card" data-reveal>
        <span class="big-h" aria-hidden="true">H</span>
        <h3 class="brand-font">Human</h3>
        <span class="means"><?= t('Le soin humain', 'الرعاية الإنسانية') ?></span>
        <p><?= t('Une écoute attentive et un accompagnement bienveillant, de la première question jusqu\'aux résultats.', 'إصغاء واهتمام ومرافقة لطيفة، من أول سؤال حتى النتائج.') ?></p>
      </article>
      <article class="h-card" data-reveal style="--d:.1s">
        <span class="big-h" aria-hidden="true">H</span>
        <h3 class="brand-font">Health</h3>
        <span class="means"><?= t('La santé', 'الصحة') ?></span>
        <p><?= t('Des analyses précises, réalisées avec l\'exigence des standards diagnostiques.', 'تحاليل دقيقة تُنجز وفق أعلى معايير التشخيص.') ?></p>
      </article>
      <article class="h-card" data-reveal style="--d:.2s">
        <span class="big-h" aria-hidden="true">H</span>
        <h3 class="brand-font">Home</h3>
        <span class="means"><?= t('Le foyer, la famille', 'البيت والأسرة') ?></span>
        <p><?= t('Un seul but nous unit à nos patients : vous aider à fonder votre famille.', 'هدف واحد يجمعنا بمرضانا: مساعدتكم على تكوين أسرتكم.') ?></p>
      </article>
    </div>
  </div>
</section>

<!-- ============ Analyses en bref ============ -->
<section class="sec analyses" id="analyses">
  <div class="wrap">
    <div class="head center" data-reveal>
      <p class="kicker"><span class="sig"></span><span><?= t('Nos analyses', 'تحاليلنا') ?></span></p>
      <h2><?= t('Une exploration complète <em>du couple</em>.', 'استكشاف شامل <em>للزوجين</em>.') ?></h2>
      <p class="sub"><?= t('Deux bilans complémentaires pour comprendre votre fertilité dans sa globalité.', 'فحصان متكاملان لفهم خصوبتكم بشكل شامل.') ?></p>
    </div>
    <div class="panels">
      <div class="panel man" data-reveal>
        <div class="panel-head">
          <span class="g-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="14" r="6"/><path d="M14.5 9.5 20 4M15 4h5v5"/></svg></span>
          <div><span class="tag"><?= t('Homme', 'الرجل') ?></span><h3><?= t('Pour l\'homme', 'للرجل') ?></h3><p><?= t('Évaluer la fertilité masculine', 'تقييم الخصوبة الذكورية') ?></p></div>
        </div>
        <ul class="alist">
          <?php foreach (['sg', 'sc', 'cu', 'tms'] as $k): ?><li><?= icon('check') ?><span><?= e(analysis_name($k, current_lang())) ?></span></li><?php endforeach; ?>
        </ul>
        <a class="more" href="<?= e(url('analyses')) ?>#homme"><?= t('En savoir plus', 'اعرفوا المزيد') ?><?= icon('arrow-right', 'flip-rtl') ?></a>
      </div>
      <div class="panel woman" data-reveal style="--d:.1s">
        <div class="panel-head">
          <span class="g-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="9" r="6"/><path d="M12 15v7M9 19h6"/></svg></span>
          <div><span class="tag"><?= t('Femme', 'المرأة') ?></span><h3><?= t('Pour la femme', 'للمرأة') ?></h3><p><?= t('Un bilan complet de votre fertilité', 'فحص شامل لخصوبتكِ') ?></p></div>
        </div>
        <ul class="alist">
          <li><?= icon('check') ?><span><?= e(analysis_name('tpc', current_lang())) ?></span></li>
          <li><?= icon('check') ?><span><?= e(analysis_name('bh', current_lang())) ?> <small>FSH · LH · <?= t('Œstradiol', 'إستراديول') ?> · AMH · <?= t('Prolactine', 'البرولاكتين') ?> · <?= t('Progestérone', 'البروجسترون') ?> · TSH</small></span></li>
        </ul>
        <a class="more" href="<?= e(url('analyses')) ?>#femme"><?= t('En savoir plus', 'اعرفوا المزيد') ?><?= icon('arrow-right', 'flip-rtl') ?></a>
      </div>
    </div>
    <div class="couple" data-reveal>
      <span class="g-ico"><?= icon('users') ?></span>
      <div><h3><?= t('Couple — Consultation spécialisée', 'الزوجان — استشارة متخصصة') ?></h3><p><?= t('Un temps d\'échange pour faire le point sur votre parcours et vous orienter vers les examens adaptés.', 'لقاء للحوار وتقييم مساركم وتوجيهكم نحو الفحوصات المناسبة.') ?></p></div>
      <a class="btn btn-navy btn-sm" href="<?= e(url('rendez-vous?a=cp')) ?>"><span><?= t('Prendre rendez-vous', 'احجزوا موعدًا') ?></span><?= icon('arrow-right', 'flip-rtl') ?></a>
    </div>
  </div>
</section>

<?= render('_steps') ?>

<!-- ============ Rendez-vous ============ -->
<section class="sec-tight" id="rdv">
  <div class="wrap">
    <div class="rdv-band" data-reveal>
      <div class="rdv-band-text">
        <p class="kicker"><span class="sig"></span><span><?= t('Rendez-vous', 'المواعيد') ?></span></p>
        <h2><?= t('Votre rendez-vous <em>en 1 minute</em>.', 'موعدكم <em>في دقيقة واحدة</em>.') ?></h2>
        <p><?= t('Cochez vos analyses, laissez votre numéro : nous vous rappelons pour confirmer le créneau et les consignes de préparation. Vous préférez WhatsApp ? Le message est déjà écrit pour vous.', 'حدّدوا تحاليلكم واتركوا رقم هاتفكم: نتصل بكم لتأكيد الموعد وتعليمات التحضير. تفضّلون واتساب؟ الرسالة جاهزة لكم.') ?></p>
      </div>
      <div class="rdv-band-actions">
        <a class="btn btn-pink" href="<?= e(url('rendez-vous')) ?>"><?= icon('calendar-check') ?><span><?= t('Demande en ligne', 'طلب عبر الموقع') ?></span></a>
        <a class="btn btn-wa" href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span>WhatsApp</span></a>
        <?php $ph = lab_phones(); if ($ph): ?><a class="btn btn-white" href="<?= e($ph[0]['href']) ?>"><?= icon('phone') ?><span class="ltr"><?= e($ph[0]['label']) ?></span></a><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- ============ Pourquoi nous ============ -->
<section class="sec" id="pourquoi">
  <div class="wrap">
    <div class="head center" data-reveal>
      <p class="kicker"><span class="sig"></span><span><?= t('Pourquoi nous choisir', 'لماذا تختاروننا') ?></span></p>
      <h2><?= t('Ensemble pour votre <em>projet parental</em>.', 'معًا من أجل <em>مشروعكم الأسري</em>.') ?></h2>
    </div>
    <div class="why-grid">
      <article class="why" data-reveal><span class="wi"><?= icon('badge-check') ?></span><h3><?= t('Analyses de qualité', 'تحاليل عالية الجودة') ?></h3><?php if (current_lang() === 'fr'): ?><span class="ar-sub" lang="ar">تحاليل عالية الجودة</span><?php endif; ?><p><?= t('Des résultats fiables, obtenus selon des protocoles rigoureux et contrôlés.', 'نتائج موثوقة وفق بروتوكولات دقيقة ومراقبة.') ?></p></article>
      <article class="why" data-reveal style="--d:.1s"><span class="wi"><?= icon('users') ?></span><h3><?= t('Équipe qualifiée', 'فريق مؤهل') ?></h3><?php if (current_lang() === 'fr'): ?><span class="ar-sub" lang="ar">فريق مؤهل</span><?php endif; ?><p><?= t('Une équipe dédiée à l\'exploration de la fertilité du couple, à votre écoute.', 'فريق متخصص في استكشاف خصوبة الزوجين، في خدمتكم.') ?></p></article>
      <article class="why" data-reveal style="--d:.2s"><span class="wi"><?= icon('heart-handshake') ?></span><h3><?= t('Accompagnement', 'مرافقة طبية') ?></h3><?php if (current_lang() === 'fr'): ?><span class="ar-sub" lang="ar">مرافقة طبية</span><?php endif; ?><p><?= t('Un suivi bienveillant, de la prise de rendez-vous jusqu\'à la remise des résultats.', 'متابعة لطيفة، من حجز الموعد حتى تسليم النتائج.') ?></p></article>
    </div>
    <div class="band" data-reveal>
      <img class="wm" src="<?= e(rel_url('assets/symbol.webp')) ?>" width="542" height="337" alt="" loading="lazy">
      <h2><?= t('Parce que chaque projet de vie compte…', 'لأن كل مشروع حياة مهم…') ?></h2>
      <?php if (current_lang() === 'fr'): ?><span class="ar-line" lang="ar" dir="rtl">لأن كل مشروع حياة مهم…</span><?php endif; ?>
      <div class="vpills">
        <span><?= icon('shield-check') ?><span><?= t('Qualité', 'الجودة') ?></span></span>
        <span><?= icon('heart') ?><span><?= t('Confiance', 'الثقة') ?></span></span>
        <span><?= icon('house') ?><span><?= t('Proximité', 'القرب') ?></span></span>
      </div>
    </div>
  </div>
</section>

<!-- ============ Couples & professionnels ============ -->
<section class="sec-tight" id="espaces">
  <div class="wrap duo">
    <a class="duo-card couples-card" href="<?= e(url('couples')) ?>" data-reveal>
      <span class="duo-ico"><?= icon('users') ?></span>
      <span class="duo-tag"><?= t('Pour les couples', 'للأزواج') ?></span>
      <h3><?= t('Votre projet bébé, pas à pas', 'مشروع طفلكم خطوة بخطوة') ?></h3>
      <p><?= t('Quand consulter, comment se déroule le bilan du couple, les bons réflexes au quotidien : tout ce qu\'il faut savoir, ensemble.', 'متى تستشيرون، كيف يجري فحص الزوجين، والعادات الصحية الجيدة: كل ما تحتاجون معرفته، معًا.') ?></p>
      <span class="duo-go"><?= t('Découvrir', 'اكتشفوا') ?><?= icon('arrow-right', 'flip-rtl') ?></span>
    </a>
    <a class="duo-card pro-card" href="<?= e(url('espace-pro')) ?>" data-reveal style="--d:.1s">
      <span class="duo-ico"><?= icon('stethoscope') ?></span>
      <span class="duo-tag"><?= t('Médecins et cliniques', 'الأطباء والعيادات') ?></span>
      <h3><?= t('Adressez vos patients en ligne', 'وجّهوا مرضاكم عبر الإنترنت') ?></h3>
      <p><?= t('Créez votre espace professionnel : envoyez les demandes d\'analyses de vos patients et suivez leur rendez-vous en temps réel.', 'أنشئوا فضاءكم المهني: أرسلوا طلبات تحاليل مرضاكم وتابعوا مواعيدهم مباشرة.') ?></p>
      <span class="duo-go"><?= t('Espace professionnel', 'فضاء المهنيين') ?><?= icon('arrow-right', 'flip-rtl') ?></span>
    </a>
  </div>
</section>

<?php if ($posts): ?>
<!-- ============ Blog ============ -->
<section class="sec" id="blog">
  <div class="wrap">
    <div class="head-row" data-reveal>
      <div class="head">
        <p class="kicker"><span class="sig"></span><span><?= t('Le blog', 'المدونة') ?></span></p>
        <h2><?= t('Comprendre pour <em>mieux avancer</em>.', 'نفهم لكي <em>نتقدّم أفضل</em>.') ?></h2>
      </div>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('blog')) ?>"><span><?= t('Tous les articles', 'كل المقالات') ?></span><?= icon('arrow-right', 'flip-rtl') ?></a>
    </div>
    <div class="post-grid">
      <?php foreach ($posts as $i => $post) echo render('_post_card', ['post' => $post, 'i' => $i]); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?= render('_faq') ?>
<?= render('_contact') ?>
