<?php
/** @var ?array $result @var array $errors @var array $values @var array $lead_errors @var string $notice */
$dims = diag_dimensions();
$nQ = 0;
foreach ($dims as [, , $qs]) $nQ += count($qs);
?>
<section class="page-hero diag-hero">
  <div class="wrap">
    <?= breadcrumbs_html([['Diagnostic', 'diagnostic']]) ?>
    <p class="eyebrow">Diagnostic de maturité digitale</p>
    <h1 class="page-title">Où en est votre <em>présence digitale</em> ?</h1>
    <p class="page-lead">Huit dimensions, <?= $nQ ?> questions, environ quatre minutes. Vous obtenez immédiatement un résultat indicatif et vos trois axes d'amélioration prioritaires — sans laisser vos coordonnées.</p>
    <ul class="diag-facts">
      <li><?= icon('clock') ?>Environ 4 minutes</li>
      <li><?= icon('lock') ?>Aucune coordonnée demandée pour le résultat</li>
      <li><?= icon('info') ?>Auto-évaluation indicative, pas une certification</li>
    </ul>
  </div>
</section>

<?php if (!$result): ?>
<section class="sec diag-sec" aria-label="Questionnaire">
  <div class="wrap diag-wrap">
    <?= f_notice($notice) ?>
    <form class="diag-form" method="post" action="<?= e(url('diagnostic')) ?>#resultat" data-diag novalidate>
      <?= form_hidden() ?>
      <input type="hidden" name="step" value="answers">
      <div class="diag-progress" aria-hidden="true" hidden><span class="dp-bar"><span></span></span><span class="dp-txt"></span></div>
      <p class="sr-only" aria-live="polite" data-diag-live></p>

      <fieldset class="dq-step" data-step="0">
        <legend class="dq-legend">Votre entreprise <span class="opt">(facultatif)</span></legend>
        <p class="dq-intro">Ces informations situent votre résultat ; elles ne sont pas notées.</p>
        <?php foreach (diag_profile_fields() as $k => [$label, $opts]): ?>
          <?= $k === 'sector' ? f_select($k, $label, $opts, $values, []) : f_choices($k, $label, $opts, $values, [], 'radio') ?>
        <?php endforeach ?>
      </fieldset>

      <?php $s = 0; foreach ($dims as $dk => [$label, $ic, $qs]): $s++; ?>
        <fieldset class="dq-step" data-step="<?= $s ?>" data-dim="<?= e($dk) ?>">
          <legend class="dq-legend"><span class="dq-n"><?= sprintf('%02d', $s) ?></span><?= icon($ic) ?><?= e($label) ?></legend>
          <?php foreach ($qs as [$qid, $q, $opts]): $cur = (string) ($values[$qid] ?? ''); ?>
            <fieldset class="dq">
              <legend class="dq-q"><?= e($q) ?></legend>
              <div class="dq-opts">
                <?php foreach ($opts as $v => $o): ?>
                  <label class="dq-opt"><input type="radio" name="<?= e($qid) ?>" value="<?= $v ?>" required<?= $cur === (string) $v ? ' checked' : '' ?>><span class="dq-dot" aria-hidden="true"></span><span><?= e($o) ?></span></label>
                <?php endforeach ?>
              </div>
            </fieldset>
          <?php endforeach ?>
        </fieldset>
      <?php endforeach ?>

      <div class="diag-nav">
        <button type="button" class="btn btn-outline" data-prev hidden><?= icon('arrow-left') ?><span>Précédent</span></button>
        <button type="button" class="btn btn-dark" data-next hidden><span>Suivant</span><?= icon('arrow-right', 'btn-arrow') ?></button>
        <button type="submit" class="btn btn-accent" data-submit><span>Voir mon résultat</span><?= icon('arrow-right', 'btn-arrow') ?></button>
      </div>
      <p class="f-hint center">Le résultat est calculé à partir de vos réponses déclaratives : il donne une indication, pas une mesure.</p>
    </form>
  </div>
</section>

<?php else:
  $score = (int) $result['score'];
  [, $lvlName, $lvlText] = diag_level($score);
  $prio = diag_priorities($result['scores']);
  $recos = diag_recos();
  $r = 52; $circ = 2 * M_PI * $r;
?>
<section class="sec diag-result" aria-labelledby="res-t" id="resultat">
  <div class="wrap">
    <div class="res-head reveal">
      <div class="res-gauge" style="--p:<?= $score ?>">
        <svg viewBox="0 0 120 120" aria-hidden="true" focusable="false"><circle class="g-bg" cx="60" cy="60" r="<?= $r ?>"/><circle class="g-val" cx="60" cy="60" r="<?= $r ?>" stroke-dasharray="<?= round($circ, 2) ?>" stroke-dashoffset="<?= round($circ * (1 - $score / 100), 2) ?>"/></svg>
        <p class="g-num"><span><?= $score ?></span><small>/100</small></p>
      </div>
      <div>
        <p class="eyebrow">Votre résultat indicatif</p>
        <h2 id="res-t" class="sec-title"><?= e($lvlName) ?></h2>
        <p class="sec-lead"><?= e($lvlText) ?></p>
        <p class="note"><?= icon('info') ?><span>Ce score résume vos réponses à <?= $nQ ?> questions d'auto-évaluation. Ce n'est ni une mesure de performance ni une certification : il sert à repérer les priorités, à confirmer lors d'une analyse approfondie.</span></p>
      </div>
    </div>

    <div class="res-grid">
      <div class="res-dims reveal">
        <h3>Vos huit dimensions</h3>
        <ul class="bars">
          <?php foreach ($dims as $dk => [$label, $ic]): $v = (int) ($result['scores'][$dk] ?? 0); ?>
            <li class="<?= in_array($dk, $prio, true) ? 'is-prio' : '' ?>"><span class="bar-l"><?= icon($ic) ?><?= e($label) ?></span><span class="bar-t"><span style="width:<?= $v ?>%"></span></span><span class="bar-v"><?= $v ?></span></li>
          <?php endforeach ?>
        </ul>
      </div>
      <div class="res-prio reveal">
        <h3>Vos trois axes prioritaires</h3>
        <ol class="prio-list">
          <?php foreach ($prio as $i => $dk): ?><li><span class="prio-n"><?= $i + 1 ?></span><div><p class="prio-t"><?= e($dims[$dk][0]) ?></p><p><?= e($recos[$dk]) ?></p></div></li><?php endforeach ?>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="sec sec-paper2 diag-lead" id="analyse" aria-labelledby="lead-t">
  <div class="wrap lead-grid">
    <div class="reveal">
      <p class="eyebrow">Étape suivante, si vous le souhaitez</p>
      <h2 id="lead-t" class="sec-title sm">Recevoir une <em>analyse approfondie</em>.</h2>
      <p>Je relis vos réponses, j'examine votre présence en ligne (site, réseaux, recherche) et je vous propose un échange pour préciser vos priorités. Sans engagement.</p>
      <ul class="check-list">
        <li><?= icon('check') ?><span>Une lecture personnalisée de votre résultat</span></li>
        <li><?= icon('check') ?><span>Les actions à mener en premier, dans le bon ordre</span></li>
        <li><?= icon('check') ?><span>Un échange de 30 minutes, en visio, par téléphone ou sur WhatsApp</span></li>
      </ul>
      <p class="muted small">Laisser vos coordonnées est facultatif : votre résultat reste affiché ci-dessus.</p>
    </div>
    <form class="lead-form card" method="post" action="<?= e(url('diagnostic')) ?>#analyse" data-lead novalidate>
      <?= f_notice($notice) ?>
      <?= form_hidden() ?>
      <input type="hidden" name="step" value="lead">
      <input type="hidden" name="kind" value="diagnostic">
      <input type="hidden" name="diag" value="<?= e($result['token']) ?>">
      <div class="f-row">
        <?= f_input('name', 'Nom et prénom', $values, $lead_errors, ['required' => true, 'autocomplete' => 'name', 'max' => 80]) ?>
        <?= f_input('company', 'Entreprise', $values, $lead_errors, ['required' => true, 'autocomplete' => 'organization']) ?>
      </div>
      <div class="f-row">
        <?= f_input('email', 'Email professionnel', $values, $lead_errors, ['required' => true, 'type' => 'email', 'autocomplete' => 'email', 'max' => 190]) ?>
        <?= f_input('phone', 'Téléphone', $values, $lead_errors, ['type' => 'tel', 'autocomplete' => 'tel', 'inputmode' => 'tel', 'max' => 30, 'hint' => 'Utile pour un rappel ou un échange WhatsApp.']) ?>
      </div>
      <?= f_input('role', 'Fonction', $values, $lead_errors, ['autocomplete' => 'organization-title', 'max' => 80]) ?>
      <?= f_choices('contact_pref', 'Je préfère être contacté par', lead_contact_prefs(), $values, $lead_errors, 'radio') ?>
      <?= f_textarea('message', 'Un mot sur votre contexte', $values, $lead_errors, ['rows' => 3, 'placeholder' => 'Votre projet, une échéance, une question…']) ?>
      <?= f_consent($values, $lead_errors) ?>
      <button type="submit" class="btn btn-accent btn-block"><span>Demander l'analyse approfondie</span><?= icon('arrow-right', 'btn-arrow') ?></button>
    </form>
  </div>
</section>

<section class="sec diag-after" aria-label="Autres options">
  <div class="wrap center reveal">
    <p>Vous préférez en parler directement ?</p>
    <div class="cta-row center">
      <a class="btn btn-outline" href="<?= e(wa_url('Bonjour Mohammed, je viens de faire le diagnostic digital (score indicatif ' . $score . '/100) et je souhaite en parler.')) ?>" target="_blank" rel="noopener" data-track="whatsapp"><?= icon('message-circle') ?><span>Échanger sur WhatsApp</span></a>
      <a class="btn btn-outline" href="<?= e(url('diagnostic')) ?>"><?= icon('rotate-cw') ?><span>Refaire le diagnostic</span></a>
    </div>
  </div>
</section>
<?php endif ?>
