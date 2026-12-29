<?php
/**
 * Langue des pages publiques et gabarit commun (en-tête, pied de page, balises de partage).
 * Français sans préfixe (el-bahi.com/analyses), arabe sous /ar/ (el-bahi.com/ar/analyses).
 * Les textes sont écrits dans les deux langues directement dans les gabarits : t('français', 'عربي').
 */
declare(strict_types=1);

function current_lang(?string $set = null): string
{
    static $l = 'fr';
    if ($set !== null && in_array($set, EF_LANGS, true)) $l = $set;
    return $l;
}

/** Texte dans la langue de la page (les deux versions sont écrites côte à côte dans les gabarits). */
function t(string $fr, string $ar): string
{
    return current_lang() === 'ar' ? $ar : $fr;
}

/** Adresse interne d'une page publique dans une langue. */
function url(string $route = '', ?string $lang = null): string
{
    $lang = $lang ?? current_lang();
    return rel_url(($lang === 'ar' ? 'ar/' : '') . ltrim($route, '/'));
}

/** Lien WhatsApp vers le laboratoire avec un message déjà écrit. */
function wa_url(string $text = ''): string
{
    $n = phone_intl(setting('whatsapp'));
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function tel_href(string $phone): string
{
    $i = phone_intl($phone);
    return $i === '' ? '#' : 'tel:+' . $i;
}

/** Bloc de données lu par le JavaScript de la page (pas de script en ligne : CSP). */
function data_block(array $data): string
{
    return '<script type="application/json" id="ef-data">'
        . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        . '</script>';
}

/** Rend un gabarit de templates/ avec ses variables. */
function render(string $tpl, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require EF_ROOT . '/templates/' . $tpl . '.php';
    return (string) ob_get_clean();
}

/** Liens des téléphones du laboratoire (texte lisible + lien tel:). */
function lab_phones(): array
{
    $out = [];
    foreach (['phone1', 'phone2'] as $k) {
        $p = setting($k);
        if (normalize_phone($p) !== '') $out[] = ['href' => tel_href($p), 'label' => phone_display($p)];
    }
    return $out;
}

function lab_address(): string
{
    return t('11, Bd Ahmed Zabana (Rue Mascara), Sidi Yacine — 22000 Sidi Bel Abbès', '11، شارع أحمد زبانة (طريق معسكر)، سيدي ياسين — 22000 سيدي بلعباس');
}

/** Message WhatsApp générique (bouton flottant, page contact). */
function wa_hello(): string
{
    return t('Bonjour ELBAHI FERTI, je souhaite avoir des informations et prendre rendez-vous.', 'السلام عليكم ELBAHI FERTI، أرغب في الحصول على معلومات وحجز موعد.');
}

/**
 * Page complète. $p : title, desc, route (adresse sans langue), content, nav (lien actif), scripts,
 * data (bloc JSON), alt (adresses des deux langues), noindex, jsonld, og_image, body_class, nofab.
 */
function page(array $p): void
{
    $lang = current_lang();
    $route = (string) ($p['route'] ?? '');
    $alt = $p['alt'] ?? ['fr' => url($route, 'fr'), 'ar' => url($route, 'ar')];
    $other = $lang === 'ar' ? 'fr' : 'ar';
    $canonical = canonical_url(ltrim((string) $alt[$lang], '/') === '' ? '' : substr((string) $alt[$lang], strlen(base_path()) + 1));
    $title = (string) $p['title'];
    $desc = (string) ($p['desc'] ?? '');
    $noindex = !empty($p['noindex']) || is_mirror();
    header('Content-Type: text/html; charset=utf-8');
    if (!headers_sent() && empty($p['private'])) header('Cache-Control: no-cache');
    echo render('layout', compact('p', 'lang', 'route', 'alt', 'other', 'canonical', 'title', 'desc', 'noindex'));
}

/** Page 404. */
function page_not_found(): void
{
    http_response_code(404);
    page([
        'title' => t('Page introuvable', 'الصفحة غير موجودة') . ' — ELBAHI FERTI',
        'route' => '', 'noindex' => true,
        'content' => render('notfound'),
    ]);
}
