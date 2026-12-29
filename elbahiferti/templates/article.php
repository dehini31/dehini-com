<?php
/** Article du blog. Variables : $post, $cover (adresse ou ''), $related. */
$lang = current_lang();
$cat = (string) $post['category'];
$link = canonical_url(($lang === 'ar' ? 'ar/' : '') . 'blog/' . $post['slug']);
$shareText = $post['title'] . ' — ' . $link;
?>
<article class="article">
  <header class="art-head">
    <div class="wrap narrow">
      <nav class="crumbs" aria-label="<?= e(t('Fil d\'Ariane', 'مسار التصفح')) ?>">
        <a href="<?= e(url('')) ?>"><?= t('Accueil', 'الرئيسية') ?></a><?= icon('chevron-right', 'flip-rtl') ?>
        <a href="<?= e(url('blog')) ?>"><?= t('Blog', 'المدونة') ?></a>
        <?php if ($cat !== ''): ?><?= icon('chevron-right', 'flip-rtl') ?><a href="<?= e(url('blog') . '?cat=' . $cat) ?>"><?= e(category_label($cat, $lang)) ?></a><?php endif; ?>
      </nav>
      <h1><?= e($post['title']) ?></h1>
      <?php if ($post['excerpt'] !== ''): ?><p class="lead"><?= e($post['excerpt']) ?></p><?php endif; ?>
      <p class="art-meta">
        <span><?= icon('calendar') ?><time datetime="<?= e(date('Y-m-d', (int) $post['published'])) ?>"><?= e(date_human((int) $post['published'], $lang, false)) ?></time></span>
        <span><?= icon('clock') ?><?= reading_minutes((string) $post['body']) ?> <?= t('min de lecture', 'دقائق قراءة') ?></span>
        <span><?= icon('microscope') ?><?= e($post['author'] !== '' ? $post['author'] : 'ELBAHI FERTI') ?></span>
      </p>
    </div>
  </header>
  <?php if ($cover !== ''): ?>
  <div class="wrap narrow"><figure class="art-cover"><img src="<?= e($cover) ?>" alt="" decoding="async"></figure></div>
  <?php endif; ?>
  <div class="wrap narrow art-layout">
    <div class="prose"><?= markdown((string) $post['body']) ?></div>
    <div class="art-share">
      <span><?= t('Partager', 'مشاركة') ?></span>
      <a class="share wa" href="https://wa.me/?text=<?= rawurlencode($shareText) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('Partager sur WhatsApp', 'مشاركة عبر واتساب')) ?>"><?= icon('whatsapp') ?></a>
      <a class="share fb" href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($link) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('Partager sur Facebook', 'مشاركة عبر فيسبوك')) ?>"><?= icon('share-2') ?></a>
      <button class="share cp" type="button" data-copy="<?= e($link) ?>" data-done="<?= e(t('Lien copié', 'تم نسخ الرابط')) ?>" aria-label="<?= e(t('Copier le lien', 'نسخ الرابط')) ?>"><?= icon('link') ?></button>
    </div>
    <aside class="art-cta">
      <span class="duo-ico"><?= icon('calendar-check') ?></span>
      <div>
        <h2 class="h3"><?= t('Une analyse à prévoir ?', 'هل لديكم تحليل مبرمج؟') ?></h2>
        <p><?= t('Cochez vos analyses, recevez les consignes de préparation et envoyez votre demande en une minute.', 'حدّدوا تحاليلكم، اطّلعوا على تعليمات التحضير وأرسلوا طلبكم في دقيقة.') ?></p>
      </div>
      <div class="art-cta-btns">
        <a class="btn btn-pink btn-sm" href="<?= e(url('rendez-vous')) ?>"><span><?= t('Prendre rendez-vous', 'احجزوا موعدًا') ?></span></a>
        <a class="btn btn-wa btn-sm" href="<?= e(wa_url(wa_hello())) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span>WhatsApp</span></a>
      </div>
    </aside>
    <p class="note"><?= icon('info') ?><span><?= t('Cet article donne des informations générales et ne remplace pas une consultation médicale.', 'يقدّم هذا المقال معلومات عامة ولا يعوّض الاستشارة الطبية.') ?></span></p>
  </div>
</article>
<?php if ($related): ?>
<section class="sec">
  <div class="wrap">
    <div class="head-row" data-reveal>
      <div class="head"><p class="kicker"><span class="sig"></span><span><?= t('À lire aussi', 'اقرأ أيضًا') ?></span></p></div>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('blog')) ?>"><span><?= t('Tous les articles', 'كل المقالات') ?></span><?= icon('arrow-right', 'flip-rtl') ?></a>
    </div>
    <div class="post-grid">
      <?php foreach ($related as $i => $r) echo render('_post_card', ['post' => $r, 'i' => $i]); ?>
    </div>
  </div>
</section>
<?php endif; ?>
