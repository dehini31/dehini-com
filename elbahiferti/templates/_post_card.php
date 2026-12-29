<?php /** Carte d'article. Variables : $post, $i. */
$cover = post_cover_url($post);
$cat = (string) $post['category'];
$lang = current_lang();
?>
<article class="post-card" data-reveal style="--d:<?= number_format(($i ?? 0) * .08, 2, '.', '') ?>s">
  <a class="pc-media<?= $cover === '' ? ' pc-ph pc-' . e($cat ?: 'conseils') : '' ?>" href="<?= e(url('blog/' . $post['slug'])) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($cover !== ''): ?><img src="<?= e($cover) ?>" alt="" loading="lazy" decoding="async"><?php else: ?><?= icon(POST_CAT_ICONS[$cat] ?? 'book-open') ?><img class="pc-sym" src="<?= e(rel_url('assets/symbol.webp')) ?>" width="542" height="337" alt="" loading="lazy"><?php endif; ?>
  </a>
  <div class="pc-body">
    <p class="pc-meta"><?php if ($cat !== ''): ?><span class="pc-cat"><?= e(category_label($cat, $lang)) ?></span><?php endif; ?><span><?= e(date_human((int) $post['published'], $lang, false)) ?></span><span>· <?= reading_minutes((string) $post['body']) ?> <?= t('min', 'د') ?></span></p>
    <h3><a href="<?= e(url('blog/' . $post['slug'])) ?>"><?= e($post['title']) ?></a></h3>
    <?php if ($post['excerpt'] !== ''): ?><p><?= e($post['excerpt']) ?></p><?php endif; ?>
    <a class="more" href="<?= e(url('blog/' . $post['slug'])) ?>" aria-label="<?= e(t('Lire l\'article : ', 'اقرأ المقال: ') . $post['title']) ?>"><?= t('Lire l\'article', 'اقرأ المقال') ?><?= icon('arrow-right', 'flip-rtl') ?></a>
  </div>
</article>
