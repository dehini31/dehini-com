<?php
/** Liste des articles. Variables : $posts, $cat. */
$lang = current_lang();
echo render('_page_head', [
    'kicker' => t('Le blog', 'المدونة'),
    'title' => t('Comprendre pour <em>mieux avancer</em>.', 'نفهم لكي <em>نتقدّم أفضل</em>.'),
    'sub' => t('Préparer une analyse, lire un résultat, savoir quand consulter : des articles simples, écrits par le laboratoire.', 'التحضير لتحليل، قراءة نتيجة، معرفة متى تستشيرون: مقالات بسيطة يكتبها المختبر.'),
    'icon' => 'book-open',
]);
?>
<section class="sec blog-sec">
  <div class="wrap">
    <nav class="chips" aria-label="<?= e(t('Catégories', 'الأقسام')) ?>">
      <a href="<?= e(url('blog')) ?>"<?= $cat === '' ? ' class="on" aria-current="page"' : '' ?>><?= t('Tous', 'الكل') ?></a>
      <?php foreach (array_keys(POST_CATEGORIES) as $c): ?>
      <a href="<?= e(url('blog') . '?cat=' . $c) ?>"<?= $cat === $c ? ' class="on" aria-current="page"' : '' ?>><?= icon(POST_CAT_ICONS[$c] ?? 'tag') ?><?= e(category_label($c, $lang)) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if ($posts): ?>
    <div class="post-grid">
      <?php foreach ($posts as $i => $post) echo render('_post_card', ['post' => $post, 'i' => $i % 6]); ?>
    </div>
    <?php else: ?>
    <div class="empty" data-reveal>
      <?= icon('newspaper') ?>
      <p><?= $cat !== '' ? t('Aucun article dans cette catégorie pour le moment.', 'لا توجد مقالات في هذا القسم حاليًا.') : t('Les premiers articles arrivent bientôt.', 'المقالات الأولى قريبًا.') ?></p>
      <?php if ($cat !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('blog')) ?>"><?= t('Voir tous les articles', 'عرض كل المقالات') ?></a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
