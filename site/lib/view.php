<?php
/**
 * Gabarit commun des pages publiques : langue, adresses, balises SEO (title, description, canonical,
 * Open Graph, données structurées), navigation, pied de page, bandeau de consentement.
 *
 * Langues : le français est publié sans préfixe (/approche). L'architecture accepte /en/… et /ar/… :
 * ajouter la langue à DH_LANGS et ses textes ; les balises hreflang ne sont écrites que pour les langues
 * réellement publiées (aucune aujourd'hui en dehors du français).
 */
declare(strict_types=1);

function current_lang(?string $set = null): string
{
    static $l = 'fr';
    if ($set !== null && in_array($set, DH_LANGS, true)) $l = $set;
    return $l;
}

/** Adresse interne d'une page dans la langue courante (« / » + route). */
function url(string $route = ''): string
{
    return lang_url(current_lang(), $route);
}

/** Lien WhatsApp avec un message déjà écrit. */
function wa_url(string $text = ''): string
{
    $n = phone_intl(setting('whatsapp')) ?: '213540722838';
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function wa_hello(): string
{
    return tr('Bonjour Mohammed, je souhaite échanger sur la stratégie digitale de mon entreprise.');
}

/** Bloc de données lu par le JavaScript de la page (pas de script en ligne : CSP). */
function data_block(string $id, array $data): string
{
    return '<script type="application/json" id="' . e($id) . '">'
        . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        . '</script>';
}

/** Rend une vue de site/views avec ses variables. */
function view(string $tpl, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require DH_SITE . '/views/' . $tpl . '.php';
    return (string) ob_get_clean();
}

/** Navigation principale : [route, libellé]. */
function nav_items(): array
{
    return [
        ['approche', 'Approche'],
        ['services', 'Expertises'],
        ['realisations', 'Réalisations'],
        ['insights', 'Insights'],
        ['a-propos', 'À propos'],
    ];
}

/** Données structurées communes : la personne, le cabinet de conseil et le site. */
function jsonld_base(): array
{
    $person = [
        '@type' => 'Person',
        '@id' => abs_url('/#person'),
        'name' => profile()['name'],
        'url' => abs_url('/a-propos'),
        'image' => abs_url('/site/assets/img/portrait-720.webp'),
        'jobTitle' => 'Consultant en stratégie marketing et développement digital',
        'knowsAbout' => ['Stratégie marketing', 'Brand positioning', 'Marketing digital', 'Marketing B2B', 'Transformation digitale', 'Automatisation', 'Intelligence artificielle', 'E-commerce'],
        'nationality' => ['@type' => 'Country', 'name' => 'Algérie'],
    ];
    if ($s = array_column(social_links(), 'href')) $person['sameAs'] = $s;
    $business = [
        '@type' => 'ProfessionalService',
        '@id' => abs_url('/#service'),
        'name' => 'Mohammed Dehini — Conseil en stratégie marketing et développement digital',
        'url' => abs_url('/'),
        'image' => abs_url('/site/assets/img/og-default.jpg'),
        'description' => 'Accompagnement des entreprises : positionnement, présence digitale, marketing et acquisition B2B/B2C, intelligence artificielle et automatisation.',
        'founder' => ['@id' => abs_url('/#person')],
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Oran', 'addressCountry' => 'DZ'],
        'areaServed' => ['@type' => 'Country', 'name' => 'Algérie'],
        'email' => contact_email(),
        'knowsLanguage' => ['fr', 'ar', 'en'],
    ];
    if ($w = phone_intl(setting('whatsapp'))) $business['telephone'] = '+' . $w;
    return [
        $person,
        $business,
        ['@type' => 'WebSite', '@id' => abs_url('/#website'), 'url' => abs_url('/'), 'name' => 'Mohammed Dehini', 'inLanguage' => DH_LANGS, 'publisher' => ['@id' => abs_url('/#service')]],
    ];
}

/** Fil d'Ariane : [[libellé, route], …] (l'accueil est ajouté) → BreadcrumbList. */
function jsonld_breadcrumbs(array $crumbs): array
{
    $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => abs_url('/')]];
    foreach ($crumbs as $i => [$name, $route]) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $name, 'item' => abs_url(url($route))];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

/** Fil d'Ariane visible. */
function breadcrumbs_html(array $crumbs): string
{
    if (!$crumbs) return '';
    $h = '<nav class="crumbs" aria-label="Fil d\'Ariane"><ol><li><a href="' . e(url()) . '">Accueil</a></li>';
    $last = count($crumbs) - 1;
    foreach ($crumbs as $i => [$name, $route]) {
        $h .= $i === $last ? '<li aria-current="page">' . e($name) . '</li>' : '<li><a href="' . e(url($route)) . '">' . e($name) . '</a></li>';
    }
    return $h . '</ol></nav>';
}

/** Configuration publique lue par site.js (identifiants de mesure : jamais de secret). */
function client_config(array $p): array
{
    return [
        'gtm' => setting('gtm_id'),
        'ga4' => setting('ga4_id'),
        'pixel' => setting('meta_pixel_id'),
        'page' => (string) ($p['track'] ?? ''),
        'eventId' => (string) ($p['event_id'] ?? ''),
    ];
}

/**
 * Page complète. $p : title, desc, route, content, crumbs, jsonld (nœuds ajoutés), noindex, scripts,
 * body_class, og_image, og_type, csp (origines supplémentaires), track (événement de page), private,
 * preload (images prioritaires).
 */
function page(array $p): void
{
    $lang = current_lang();
    $route = (string) ($p['route'] ?? '');
    $canonical = abs_url(url($route));
    $noindex = !empty($p['noindex']);
    $graph = array_merge(jsonld_base(), [[
        '@type' => (string) ($p['page_type'] ?? 'WebPage'),
        '@id' => $canonical . '#page',
        'url' => $canonical,
        'name' => (string) $p['title'],
        'description' => (string) ($p['desc'] ?? ''),
        'isPartOf' => ['@id' => abs_url('/#website')],
        'inLanguage' => $lang,
    ]], $p['jsonld'] ?? []);
    if (!empty($p['crumbs'])) $graph[] = jsonld_breadcrumbs($p['crumbs']);
    security_headers(!empty($p['private']), $p['csp'] ?? []);
    header('Content-Type: text/html; charset=utf-8');
    if (empty($p['private'])) header('Cache-Control: no-cache');
    $html = view('layout', compact('p', 'lang', 'route', 'canonical', 'noindex', 'graph'));
    echo $lang === 'fr' ? $html : i18n_apply($html, $lang);
}

function page_not_found(): void
{
    http_response_code(404);
    page([
        'title' => 'Page introuvable — Mohammed Dehini',
        'desc' => 'Cette adresse n\'existe pas ou a changé.',
        'route' => '404', 'noindex' => true,
        'content' => view('notfound'),
    ]);
}

/** Bouton/lien principal avec sa flèche animée. */
function btn(string $href, string $label, string $class = 'btn', array $attrs = []): string
{
    $a = '';
    foreach ($attrs as $k => $v) $a .= ' ' . e($k) . '="' . e($v) . '"';
    $ext = preg_match('~^https?://~', $href) ? ' target="_blank" rel="noopener"' : '';
    return '<a class="' . e($class) . '" href="' . e($href) . '"' . $ext . $a . '><span>' . e($label) . '</span>' . icon($ext ? 'arrow-up-right' : 'arrow-right', 'btn-arrow') . '</a>';
}

/** Titre avec mots en accent : *mot* → <em>mot</em> (le reste est échappé). */
function accent(string $s): string
{
    return preg_replace('/\*(.+?)\*/u', '<em>$1</em>', e($s)) ?? e($s);
}

/** Image responsive (WebP) de site/assets/img : $base = nom sans largeur, $widths = largeurs disponibles. */
function picture(string $base, array $widths, string $alt, int $w, int $h, string $sizes, bool $lazy = true, string $class = ''): string
{
    $srcset = implode(', ', array_map(fn($x) => asset("img/$base-$x.webp") . " {$x}w", $widths));
    $src = asset("img/$base-" . end($widths) . '.webp');
    return '<img' . ($class ? ' class="' . e($class) . '"' : '') . ' src="' . e($src) . '" srcset="' . e($srcset) . '" sizes="' . e($sizes) . '" width="' . $w . '" height="' . $h . '" alt="' . e($alt) . '"'
        . ($lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high"') . '>';
}
