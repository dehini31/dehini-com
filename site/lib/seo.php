<?php
/**
 * Plan du site XML (dynamique : pages, expertises, secteurs, études de cas, articles publiés) et adresses
 * des autres plateformes hébergées sur dehini.com (qui gardent leur propre plan quand elles en ont un).
 */
declare(strict_types=1);

/** Adresses publiques du site [route, date de modification (timestamp) ou null, fréquence]. */
function sitemap_routes(): array
{
    $code = (int) @filemtime(DH_SITE . '/lib/content.php');
    $r = [['', $code, 'weekly'], ['approche', $code, 'monthly'], ['services', $code, 'monthly']];
    foreach (array_keys(services()) as $s) $r[] = ['services/' . $s, $code, 'monthly'];
    $r[] = ['secteurs', $code, 'monthly'];
    foreach (array_keys(secteurs()) as $s) $r[] = ['secteurs/' . $s, $code, 'monthly'];
    $r[] = ['realisations', $code, 'monthly'];
    foreach (array_keys(cases()) as $s) $r[] = ['realisations/' . $s, $code, 'monthly'];
    $r[] = ['a-propos', max($code, (int) @filemtime(DH_ROOT . '/data.json')), 'monthly'];
    $posts = posts_safe(500);
    $r[] = ['insights', $posts ? (int) max(array_map(fn($p) => (int) $p['updated'], $posts)) : $code, 'weekly'];
    foreach ($posts as $p) $r[] = ['insights/' . $p['slug'], (int) $p['updated'], 'yearly'];
    $r[] = ['diagnostic', $code, 'monthly'];
    $r[] = ['contact', $code, 'yearly'];
    $r[] = ['prochaine-etape', $code, 'yearly'];
    $r[] = ['confidentialite', (int) @filemtime(DH_SITE . '/views/privacy.php'), 'yearly'];
    return $r;
}

/** Plateformes hébergées sur le domaine (pages d'accueil ; leurs pages internes sont dans leurs plans). */
const OTHER_PLATFORMS = ['impact/', 'studioma/', 'maillage/', 'maillage/explorer/', 'metakpis/'];

function sitemap_xml(): string
{
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (sitemap_routes() as [$route, $mod, $freq]) {
        $x .= '  <url><loc>' . e(abs_url(url($route))) . '</loc>' . ($mod ? '<lastmod>' . date('Y-m-d', $mod) . '</lastmod>' : '')
            . '<changefreq>' . $freq . '</changefreq></url>' . "\n";
    }
    foreach (['en', 'ar'] as $l) foreach (array_diff(DH_I18N_ROUTES, ['merci']) as $route) {
        $x .= '  <url><loc>' . e(abs_url(lang_url($l, $route))) . '</loc><changefreq>monthly</changefreq></url>' . "\n";
    }
    foreach (OTHER_PLATFORMS as $p) $x .= '  <url><loc>' . e(abs_url($p)) . '</loc><changefreq>monthly</changefreq></url>' . "\n";
    return $x . "</urlset>\n";
}
