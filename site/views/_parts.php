<?php
/** Petits éléments réutilisés par plusieurs pages (cartes d'études de cas, d'articles, bandeau diagnostic). */
declare(strict_types=1);

/** En-tête de section : sur-titre, titre (h2 par défaut), chapô. */
function section_head(string $eyebrow, string $title, string $lead = '', string $tag = 'h2', string $id = ''): string
{
    return '<div class="sec-head reveal">' . ($eyebrow !== '' ? '<p class="eyebrow">' . e($eyebrow) . '</p>' : '')
        . '<' . $tag . ($id !== '' ? ' id="' . e($id) . '"' : '') . ' class="sec-title">' . accent($title) . '</' . $tag . '>'
        . ($lead !== '' ? '<p class="sec-lead">' . e($lead) . '</p>' : '') . '</div>';
}

/** Carte d'étude de cas : vraie capture/photo si elle existe, sinon carte typographique. */
/** Problème, solution et résultat d'une étude de cas, en trois lignes (résultat : seulement s'il est publié). */
function case_psr(array $c, string $class = 'cc-psr'): string
{
    $first = fn(string $s): string => one_line(preg_split('/(?<=[.!?])\s+/u', $s)[0] ?? $s, 400);
    $res = $c['results'][0] ?? ($c['results_note'] !== '' ? $c['results_note'] : 'Résultats chiffrés non publiés.');
    return '<dl class="' . e($class) . '"><div><dt>Problème</dt><dd>' . e($first($c['problem'])) . '</dd></div>'
        . '<div><dt>Solution</dt><dd>' . e(one_line($c['solutions'][0] ?? '', 220)) . '</dd></div>'
        . '<div><dt>Résultat</dt><dd>' . e($first($res)) . '</dd></div></dl>';
}

function case_card(string $slug, array $c, string $sizes = '(min-width: 900px) 40vw, 90vw', string $h = 'h3', bool $psr = false, string $extra = ''): string
{
    $type = case_types()[$c['type']][0];
    $img = '';
    if ($c['image']) {
        $i = $c['image'];
        $img = '<div class="cc-media' . (!empty($i['portrait']) ? ' is-portrait' : '') . '">' . picture($i['base'], $i['widths'], $i['alt'], $i['w'], $i['h'], $sizes) . '</div>';
    } else {
        $img = '<div class="cc-media is-type" style="--cc:' . e($c['color']) . '" aria-hidden="true"><span>' . e($c['name']) . '</span></div>';
    }
    return '<article class="case-card reveal' . ($extra !== '' ? ' ' . e($extra) : '') . '" style="--cc:' . e($c['color']) . '">' . $img
        . '<div class="cc-body"><p class="cc-meta"><span class="tag tag-' . e($c['type']) . '">' . e($type) . '</span><span>' . e($c['sector']) . '</span></p>'
        . '<' . $h . ' class="cc-title"><a href="' . e(url('realisations/' . $slug)) . '"><span class="cc-name">' . e($c['name']) . '</span> ' . e($c['title']) . '</a></' . $h . '>'
        . '<p class="cc-sum">' . e($c['summary']) . '</p>' . ($psr ? case_psr($c) : '') . '<span class="cc-more" aria-hidden="true">Lire l\'étude de cas ' . icon('arrow-right') . '</span></div></article>';
}

function post_card(array $p, string $h = 'h3'): string
{
    $cat = POST_CATEGORIES[$p['category']] ?? 'Insights';
    return '<article class="post-card reveal">'
        . ($p['cover'] !== '' ? '<div class="pc-media"><img src="' . e($p['cover']) . '" alt="' . e($p['cover_alt']) . '" loading="lazy" decoding="async" width="800" height="500"></div>' : '')
        . '<p class="pc-meta"><span>' . e($cat) . '</span><time datetime="' . e(date('Y-m-d', (int) $p['published'])) . '">' . e(date_fr((int) $p['published'])) . '</time></p>'
        . '<' . $h . ' class="pc-title"><a href="' . e(url('insights/' . $p['slug'])) . '">' . e($p['title']) . '</a></' . $h . '>'
        . '<p class="pc-sum">' . e(post_excerpt($p)) . '</p><p class="pc-read">' . reading_minutes((string) $p['body']) . ' min de lecture</p></article>';
}

/** Bandeau d'appel au diagnostic (sombre, avec le motif du champ de points). */
function diag_band(string $title = 'Où en est votre *présence digitale* ?', string $text = 'Huit dimensions, seize questions, un résultat indicatif immédiat et vos trois priorités. Gratuit, sans engagement.'): string
{
    return '<section class="band band-diag" aria-labelledby="band-diag-t"><div class="wrap band-grid"><div class="band-copy reveal">'
        . '<p class="eyebrow">Diagnostic de maturité digitale</p><h2 id="band-diag-t" class="band-title">' . accent($title) . '</h2><p>' . e($text) . '</p>'
        . '<div class="cta-row">' . btn(url('diagnostic'), 'Commencer le diagnostic', 'btn btn-accent', ['data-track' => 'diagnostic_cta']) . '<a class="btn btn-ghost-light" href="' . e(url('contact')) . '"><span>Ou écrivez-moi directement</span></a></div>'
        . '</div><div class="band-art" aria-hidden="true">' . art_field('art-band', false) . '</div></div></section>';
}

/** Bandeau final de l'accueil : passer de la découverte au contact (sombre, champ de points). */
function contact_band(): string
{
    return '<section class="band band-contact" aria-labelledby="band-contact-t"><div class="wrap band-grid"><div class="band-copy reveal">'
        . '<p class="eyebrow">Prochaine étape</p><h2 id="band-contact-t" class="band-title">' . accent('Vous vous êtes reconnu ? *Parlons-en.*') . '</h2>'
        . '<p>Décrivez votre situation avec vos mots : je vous réponds sous deux jours ouvrés, sans engagement. Pas encore sûr ? Le diagnostic vous aide à y voir plus clair.</p>'
        . '<div class="cta-row">' . btn(url('contact'), 'Décrire ma situation', 'btn btn-accent', ['data-track' => 'contact_cta'])
        . '<a class="btn btn-ghost-light" href="' . e(wa_url(wa_hello())) . '" target="_blank" rel="noopener">' . icon('message-circle') . '<span>WhatsApp</span></a>'
        . '<a class="btn btn-ghost-light" href="' . e(url('diagnostic')) . '" data-track="diagnostic_cta"><span>Faire le diagnostic</span></a></div>'
        . '</div><div class="band-art" aria-hidden="true">' . art_field('art-band', false) . '</div></div></section>';
}

/**
 * Bandeau sombre de fin de page (« strip » du modèle) : sur-titre facultatif, titre et un bouton.
 * Un lien externe (https://) s'ouvre dans un nouvel onglet.
 */
function strip(string $title, string $label, string $href, string $kicker = '', string $track = 'next_step'): string
{
    $ext = str_starts_with($href, 'https://');
    return '<div class="strip"><div>' . ($kicker !== '' ? '<span class="num">' . e($kicker) . '</span>' : '') . '<h2>' . e($title) . '</h2></div>'
        . '<a class="pill" href="' . e($href) . '"' . ($ext ? ' target="_blank" rel="noopener"' : '') . ' data-track="' . e($track) . '">' . e($label) . ' <span aria-hidden="true">' . ($ext ? '↗' : '→') . '</span></a></div>';
}

/** Liste de liens vers les expertises liées. */
function service_links(array $keys): string
{
    // Toujours dans l'ordre des expertises (01 → 04), quel que soit l'ordre de $keys.
    $h = '<ul class="link-list">';
    foreach (services() as $k => $sv) if (in_array($k, $keys, true)) $h .= '<li><a href="' . e(url('services/' . $k)) . '"><span class="ll-n">' . e($sv['n']) . '</span>' . e($sv['name']) . icon('arrow-right') . '</a></li>';
    return $h . '</ul>';
}

/* ===================================================================== formulaires */

/** Champs cachés communs : jeton anti-robot horodaté, piège à robots, provenance (remplie par forms.js). */
function form_hidden(): string
{
    $h = '<input type="hidden" name="t" value="' . e(form_token()) . '">'
        . '<div class="hp" aria-hidden="true"><label>Ne pas remplir <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
    foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'landing', 'referrer', 'page', 'event_id', 'consent_ads'] as $k) {
        $h .= '<input type="hidden" name="' . $k . '" value="" data-attr="' . $k . '">';
    }
    return $h;
}

function f_err(array $err, string $k): string
{
    return isset($err[$k]) ? '<p class="f-err" id="err-' . e($k) . '">' . icon('circle-alert') . e($err[$k]) . '</p>' : '';
}

/** Attributs ARIA d'un champ en erreur. */
function f_aria(array $err, string $k): string
{
    return isset($err[$k]) ? ' aria-invalid="true" aria-describedby="err-' . e($k) . '"' : '';
}

/** Champ texte. $o : type, required, autocomplete, hint, inputmode, max, placeholder. */
function f_input(string $name, string $label, array $v, array $err, array $o = []): string
{
    $req = !empty($o['required']);
    $val = is_string($v[$name] ?? null) ? $v[$name] : '';
    return '<div class="field' . (isset($err[$name]) ? ' has-err' : '') . '"><label for="f-' . e($name) . '">' . e($label) . ($req ? ' <span class="req" aria-hidden="true">*</span>' : ' <span class="opt">(facultatif)</span>') . '</label>'
        . '<input id="f-' . e($name) . '" name="' . e($name) . '" type="' . e($o['type'] ?? 'text') . '" value="' . e($val) . '"'
        . ($req ? ' required' : '') . (isset($o['autocomplete']) ? ' autocomplete="' . e($o['autocomplete']) . '"' : '')
        . (isset($o['inputmode']) ? ' inputmode="' . e($o['inputmode']) . '"' : '') . ' maxlength="' . (int) ($o['max'] ?? 120) . '"'
        . (isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '') . f_aria($err, $name) . '>'
        . (isset($o['hint']) ? '<p class="f-hint">' . e($o['hint']) . '</p>' : '') . f_err($err, $name) . '</div>';
}

function f_textarea(string $name, string $label, array $v, array $err, array $o = []): string
{
    $val = is_string($v[$name] ?? null) ? $v[$name] : '';
    return '<div class="field"><label for="f-' . e($name) . '">' . e($label) . ' <span class="opt">(facultatif)</span></label>'
        . '<textarea id="f-' . e($name) . '" name="' . e($name) . '" rows="' . (int) ($o['rows'] ?? 5) . '" maxlength="3000"'
        . (isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '') . f_aria($err, $name) . '>' . e($val) . '</textarea>' . f_err($err, $name) . '</div>';
}

function f_select(string $name, string $label, array $opts, array $v, array $err, bool $req = false): string
{
    $cur = is_string($v[$name] ?? null) ? $v[$name] : '';
    $h = '<div class="field' . (isset($err[$name]) ? ' has-err' : '') . '"><label for="f-' . e($name) . '">' . e($label) . ($req ? ' <span class="req" aria-hidden="true">*</span>' : ' <span class="opt">(facultatif)</span>') . '</label>'
        . '<select id="f-' . e($name) . '" name="' . e($name) . '"' . ($req ? ' required' : '') . f_aria($err, $name) . '><option value="">Choisir…</option>';
    foreach ($opts as $k => $l) $h .= '<option value="' . e($k) . '"' . ($cur === (string) $k ? ' selected' : '') . '>' . e($l) . '</option>';
    return $h . '</select>' . f_err($err, $name) . '</div>';
}

/** Choix en pastilles : radio (un seul) ou checkbox (plusieurs, name[]). */
function f_choices(string $name, string $label, array $opts, array $v, array $err, string $type = 'checkbox', bool $req = false): string
{
    $cur = $v[$name] ?? [];
    $cur = is_array($cur) ? array_map('strval', $cur) : [(string) $cur];
    $h = '<fieldset class="field choices' . (isset($err[$name]) ? ' has-err' : '') . '"' . f_aria($err, $name) . '><legend>' . e($label) . ($req ? ' <span class="req" aria-hidden="true">*</span>' : ' <span class="opt">(facultatif)</span>') . '</legend><div class="chip-opts">';
    foreach ($opts as $k => $l) {
        $h .= '<label class="chip-opt"><input type="' . $type . '" name="' . e($name) . ($type === 'checkbox' ? '[]' : '') . '" value="' . e($k) . '"' . (in_array((string) $k, $cur, true) ? ' checked' : '') . '><span>' . e($l) . '</span></label>';
    }
    return $h . '</div>' . f_err($err, $name) . '</fieldset>';
}

/** Case d'accord (obligatoire) pour être recontacté. */
function f_consent(array $v, array $err): string
{
    return '<div class="field consent-field' . (isset($err['consent']) ? ' has-err' : '') . '"><label class="check"><input type="checkbox" name="consent" value="1" required' . (!empty($v['consent']) ? ' checked' : '') . f_aria($err, 'consent') . '>'
        . '<span>J\'accepte que mes informations soient utilisées pour me recontacter au sujet de ma demande. Elles ne sont ni vendues ni transmises à des tiers. <a href="' . e(url('confidentialite')) . '">Politique de confidentialité</a>.</span></label>' . f_err($err, 'consent') . '</div>';
}

/** Message d'alerte en tête de formulaire. */
function f_notice(string $msg): string
{
    return $msg !== '' ? '<div class="f-notice" role="alert">' . icon('triangle-alert') . '<p>' . e($msg) . '</p></div>' : '';
}
