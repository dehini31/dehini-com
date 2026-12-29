<?php
/** Cases à cocher des analyses (rendez-vous, espace pro, admin). Variables : $pre (clés cochées), $idp (préfixe d'id). */
$pre = $pre ?? [];
$idp = $idp ?? 'a';
$lang = current_lang();
$box = function (string $k, string $extra = '') use ($pre, $idp, $lang): string {
    $id = $idp . '-' . $k;
    return '<label class="ck" for="' . $id . '"><input type="checkbox" id="' . $id . '" name="analyses" value="' . $k . '"' . (in_array($k, $pre, true) ? ' checked' : '') . $extra . '>'
        . '<span class="box">' . icon('check') . '</span><span class="ck-t">' . e(analysis_name($k, $lang)) . '</span></label>';
};
?>
<div class="sheet" data-sheet>
  <fieldset class="sheet-g man">
    <legend><span class="g-dot"></span><?= t('Homme', 'الرجل') ?></legend>
    <?php foreach (['sg', 'sc', 'cu', 'tms'] as $k) echo $box($k); ?>
  </fieldset>
  <fieldset class="sheet-g woman">
    <legend><span class="g-dot"></span><?= t('Femme', 'المرأة') ?></legend>
    <?= $box('tpc') ?>
    <?= $box('bh', ' data-bh') ?>
    <div class="subs" role="group" aria-label="<?= e(t('Hormones prescrites', 'الهرمونات الموصوفة')) ?>">
      <?php foreach (HORMONE_KEYS as $h): $id = $idp . '-' . $h; ?>
      <label class="sub" for="<?= $id ?>"><input type="checkbox" id="<?= $id ?>" name="analyses" value="<?= $h ?>" data-sub<?= in_array($h, $pre, true) ? ' checked' : '' ?>><span><?= e(analysis_name($h, $lang)) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <fieldset class="sheet-g couple-g">
    <legend><span class="g-dot"></span><?= t('Couple et autres', 'الزوجان وغيرها') ?></legend>
    <?= $box('cp') ?>
    <?= $box('autre') ?>
  </fieldset>
</div>
