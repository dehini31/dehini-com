<?php
/**
 * Pages publiques lisibles par les moteurs de recherche (rendues par le serveur) :
 *   ?q=12&lang=fr|ar|en      une question : chiffres, récits publiés, réponse en un clic, partage
 *   ?hub=1&lang=fr|ar|en     toutes les questions, par univers
 *   ?pro=slug&lang=…         la page d'un professionnel (présentation, contact, expériences, questions)
 *   ?pros=1&lang=…           l'annuaire des professionnels
 * Les adresses lisibles (/impact/q/12-…, /impact/ar/questions, /impact/pro/…, /impact/pros) sont réécrites ici par .htaccess.
 */
declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/mailer.php'; // h()
require __DIR__ . '/lib/seo.php';
require __DIR__ . '/lib/pros.php';

header('X-Content-Type-Options: nosniff');
header('Content-Type: text/html; charset=utf-8');

$lang = impact_lang($_GET['lang'] ?? 'fr');
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$viaRewrite = strpos((string) ($_SERVER['REQUEST_URI'] ?? ''), 'page.php') === false;

function nf(int $n, string $lang): string
{
    return $lang === 'fr' ? number_format($n, 0, ',', "\u{202F}") : number_format($n, 0, '.', $lang === 'en' ? ',' : '');
}
function pct(int $part, int $total): int
{
    return $total ? (int) round($part / $total * 100) : 0;
}
/** Pourcentage écrit à la façon de la langue (« 42 % » en français, « 42% » sinon). */
function pc(int $part, int $total, string $lang): string
{
    return pct($part, $total) . ($lang === 'fr' ? "\u{00A0}%" : '%');
}
/** Logo d'une page pro, ou son initiale sur un galet sauge (comme dans l'application). */
function pro_avatar(array $p, int $size = 44): string
{
    if ($p['logo'] !== '') {
        return '<img class="pav" src="' . h(seo_base() . pro_logo_url((string) $p['logo'])) . '" alt="' . h($p['name']) . '" width="' . $size . '" height="' . $size . '" loading="lazy" style="width:' . $size . 'px;height:' . $size . 'px">';
    }
    $ini = mb_strtoupper(mb_substr(trim((string) $p['name']), 0, 1));
    return '<span class="pav" aria-hidden="true" style="width:' . $size . 'px;height:' . $size . 'px">' . h($ini) . '</span>';
}
/** Lien vers le site d'un pro : « sponsored » s'il est mis en avant (payant), « ugc nofollow » s'il n'est pas vérifié. */
function pro_rel(array $p): string
{
    return $p['featured'] ? 'sponsored noopener' : ($p['verified'] ? 'noopener' : 'ugc nofollow noopener');
}
/** Petites icônes (traits de 2 px, style du défi), sans bibliothèque externe. */
function icon(string $name): string
{
    $d = [
        'pin' => '<path d="M20 10c0 5-5.5 10.2-7.4 11.8a1 1 0 0 1-1.2 0C9.5 20.2 4 15 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.9.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'chat' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
        'mail' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-9 5.7a2 2 0 0 1-2 0L2 7"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20M2 12h20"/>',
        'calendar' => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'check' => '<path d="M3.9 8.6a4 4 0 0 1 4.7-4.7 4 4 0 0 1 6.8 0 4 4 0 0 1 4.7 4.7 4 4 0 0 1 0 6.8 4 4 0 0 1-4.7 4.7 4 4 0 0 1-6.8 0 4 4 0 0 1-4.7-4.7 4 4 0 0 1 0-6.8Z"/><path d="m9 12 2 2 4-4"/>',
        'like' => '<path d="M7 10v12M15 5.9 14 10h5.8a2 2 0 0 1 1.9 2.6l-2.3 8a2 2 0 0 1-1.9 1.4H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.8a2 2 0 0 0 1.8-1.1L12 2a3.1 3.1 0 0 1 3 3.9Z"/>',
        'arrow' => '<path d="M7 7h10v10M7 17 17 7"/>',
        'quote' => '<path d="M16 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/><path d="M5 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.8 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
        // Icônes de l'application, à deux tons (ui/art/BoldIcons.kt) : univers et réponses.
        'perso' => '<path fill="currentColor" stroke="none" d="M12 20.6S3.2 15.4 3.2 9.3A4.7 4.7 0 0 1 12 7a4.7 4.7 0 0 1 8.8 2.3c0 6.1-8.8 11.3-8.8 11.3z"/>',
        'social' => '<path fill="currentColor" stroke="none" fill-opacity=".4" d="M13.1 7.4a3.3 3.3 0 1 0 6.6 0a3.3 3.3 0 1 0-6.6 0zM12.4 13.6c1-.9 2.4-1.4 4-1.4 3 0 5.1 2 5.6 5.6h-6.2z"/><path fill="currentColor" stroke="none" d="M5 8.4a3.8 3.8 0 1 0 7.6 0a3.8 3.8 0 1 0-7.6 0zM2.2 20.4c.6-3.9 3.2-6.1 6.6-6.1s6 2.2 6.6 6.1z"/>',
        'pro' => '<path stroke-width="2.2" stroke-opacity=".45" d="M8.8 7V5.6a1.8 1.8 0 0 1 1.8-1.8h2.8a1.8 1.8 0 0 1 1.8 1.8V7"/><rect fill="currentColor" stroke="none" x="3" y="7" width="18" height="13.4" rx="3.4"/>',
        'neg' => '<path fill="currentColor" stroke="none" d="M7 16.2a4.3 4.3 0 0 1-.6-8.6 5.6 5.6 0 0 1 10.7 1.2 3.7 3.7 0 0 1 .2 7.4z"/><path stroke-width="2.2" stroke-opacity=".5" d="M8.6 19.3l-.9 2M12.6 19.3l-.9 2M16.6 19.3l-.9 2"/>',
        'none' => '<path fill="currentColor" stroke="none" fill-opacity=".4" d="M2.8 14.4c0-3.5 4-5.8 9.2-5.8s9.2 2.3 9.2 5.8-4 5-9.2 5-9.2-1.5-9.2-5z"/><path stroke-width="2.4" d="M7.4 13.8h9.2"/>',
        'pos' => '<path fill="currentColor" stroke="none" d="M6.7 11.6a5.3 5.3 0 1 0 10.6 0a5.3 5.3 0 1 0-10.6 0z"/><path fill="currentColor" stroke="none" fill-opacity=".4" d="M2.4 19.4c2.9-2.7 5.8-3.8 9.6-3.8s6.7 1.1 9.6 3.8v1.4H2.4z"/><path stroke-width="2.2" d="M12 2.4v1.7M4.6 5.3l1.2 1.2M19.4 5.3l-1.2 1.2"/>',
    ][$name] ?? '';
    return '<svg class="ic" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}
/** « novembre 2026 », « نوفمبر 2026 », « November 2026 ». */
function month_year(int $t, string $lang): string
{
    $m = [
        'fr' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
        'ar' => ['جانفي', 'فيفري', 'مارس', 'أفريل', 'ماي', 'جوان', 'جويلية', 'أوت', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    ];
    return ($m[$lang] ?? $m['fr'])[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}
/** Numéro WhatsApp au format international (0550… → 213550…). */
function wa_number(string $phone): string
{
    $d = (string) preg_replace('/\D+/', '', $phone);
    if (strlen($d) === 10 && $d[0] === '0') return '213' . substr($d, 1);
    return ltrim($d, '0');
}
/** Carte d'un pro (annuaire, page de question). */
function pro_card(array $p, string $lang): string
{
    $city = $p['city'] !== '' ? ' · ' . h($p['city']) : '';
    return '<li><a class="pcard" data-pi="' . (int) $p['id'] . '" href="' . h(pro_url($p, $lang)) . '">' . pro_avatar($p) . '<span><b dir="auto">' . h($p['name'])
        . ($p['verified'] ? ' <em class="vb" title="' . h(seo_t($lang, 'pro_verified')) . '">✓</em>' : '')
        . '</b><small>' . h(pro_label('domain', (string) $p['domain'], $lang)) . $city . '</small>'
        . ($p['featured'] ? '<small class="sp">' . h(seo_t($lang, 'pro_featured')) . '</small>' : '') . '</span></a></li>';
}

/** Texte écrit par un participant : échappé, retours à la ligne gardés, sens d'écriture automatique. */
function ugc_html(string $s): string
{
    return nl2br(h($s), false);
}

/* ------------------------------------------------------------ données */

$qs = questions();
$id = (int) ($_GET['q'] ?? 0);
$isHub = !$id && !empty($_GET['hub']);
$isPros = !$id && !empty($_GET['pros']);
$q = $id ? ($qs[$id] ?? null) : null;
$pro = null;
if (isset($_GET['pro'])) {
    foreach (pros_active() as $x) if ($x['slug'] === (string) $_GET['pro']) $pro = $x;
}
$crumb = function (array $items) use ($lang): array {
    $list = [['@type' => 'ListItem', 'position' => 1, 'name' => seo_t($lang, 'brand'), 'item' => home_url($lang)]];
    foreach ($items as $i => [$name, $url]) $list[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $name, 'item' => $url];
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
};

if ($isPros) {
    $all = array_values(pros_active());
    $alts = [];
    foreach (IMPACT_LANGS as $l) $alts[$l] = pros_url($l);
    $page = [
        'title' => seo_t($lang, 'pros_title') . ' · dehini.com', 'desc' => seo_t($lang, 'pros_desc'), 'canonical' => pros_url($lang),
        'robots' => $all ? 'index,follow' : 'noindex,follow', 'alts' => $alts, 'ld' => [$crumb([[seo_t($lang, 'pros'), pros_url($lang)]])],
    ];
} elseif (isset($_GET['pro'])) {
    if (!$pro) {
        http_response_code(404);
        $page = ['title' => seo_t($lang, 'pros'), 'desc' => '', 'canonical' => '', 'robots' => 'noindex,follow', 'alts' => [], 'ld' => []];
    } else {
        $s = db()->prepare('SELECT qid FROM pro_questions WHERE pro_id = ?');
        $s->execute([$pro['id']]);
        $proQs = array_values(array_filter(array_map(function ($i) use ($qs) { return $qs[(int) $i] ?? null; }, $s->fetchAll(PDO::FETCH_COLUMN))));
        $s = db()->prepare("SELECT qid, exp, imp, lang, likes, published FROM stories WHERE status = 'published' AND pro_id = ? ORDER BY published DESC");
        $s->execute([$pro['id']]);
        $proStories = $s->fetchAll();
        $proLikes = array_sum(array_map(function ($r) { return (int) $r['likes']; }, $proStories));
        // Spécialités : les mots-clés saisis par le pro (« déménagement, location… »).
        $proTags = array_slice(array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\n]+/u', (string) $pro['keywords'])), function ($k) { return $k !== '' && mb_strlen($k) <= 40; }))), 0, 12);
        $proHost = $pro['website'] !== '' ? preg_replace('~^www\.~i', '', (string) parse_url((string) $pro['website'], PHP_URL_HOST)) : '';
        $domain = pro_label('domain', (string) $pro['domain'], $lang);
        $alts = [];
        foreach (IMPACT_LANGS as $l) $alts[$l] = pro_url($pro, $l);
        $org = array_filter([
            '@context' => 'https://schema.org',
            '@type' => in_array($pro['kind'], ['freelance', 'liberal'], true) ? 'ProfessionalService' : 'Organization',
            'name' => $pro['name'], 'url' => pro_url($pro, $lang), 'description' => $pro['bio'] !== '' ? $pro['bio'] : null,
            'logo' => $pro['logo'] !== '' ? seo_base() . pro_logo_url((string) $pro['logo']) : null,
            'image' => $pro['logo'] !== '' ? seo_base() . pro_logo_url((string) $pro['logo']) : null,
            'telephone' => $pro['phone'] !== '' ? $pro['phone'] : null, 'email' => $pro['email'] !== '' ? $pro['email'] : null,
            'areaServed' => $pro['city'] !== '' ? $pro['city'] : null, 'sameAs' => $pro['website'] !== '' ? [$pro['website']] : null,
            'knowsAbout' => $domain,
        ]);
        $page = [
            'title' => seo_t($lang, 'pro_title', ['name' => $pro['name'], 'domain' => $domain]),
            'desc' => mb_strimwidth($pro['bio'] !== '' ? (string) $pro['bio'] : seo_t($lang, 'pro_desc', ['name' => $pro['name'], 'domain' => $domain, 'city' => $pro['city'] !== '' ? ', ' . $pro['city'] : '']), 0, 300, '…'),
            'canonical' => pro_url($pro, $lang),
            // Une page vide (ni présentation, ni expérience, ni question) n'est pas proposée à l'indexation.
            'robots' => (mb_strlen((string) $pro['bio']) >= 80 || $proStories || count($proQs) >= 3) ? 'index,follow,max-image-preview:large' : 'noindex,follow',
            'alts' => $alts,
            'ld' => [$crumb([[seo_t($lang, 'pros'), pros_url($lang)], [$pro['name'], pro_url($pro, $lang)]]), $org],
        ];
    }
} elseif (!$isHub && !$q) {
    http_response_code(404);
    $page = ['title' => seo_t($lang, 'brand'), 'desc' => '', 'canonical' => '', 'robots' => 'noindex,follow', 'alts' => [], 'ld' => []];
} elseif ($isHub) {
    $storyCount = [];
    foreach (db()->query("SELECT qid, COUNT(*) AS n FROM stories WHERE status = 'published' GROUP BY qid") as $r) $storyCount[(int) $r['qid']] = (int) $r['n'];
    $total = count($qs);
    $alts = [];
    foreach (IMPACT_LANGS as $l) $alts[$l] = hub_url($l);
    $page = [
        'title' => seo_t($lang, 'hub_title') . ' · dehini.com', 'desc' => seo_t($lang, 'hub_desc', ['n' => nf($total, $lang)]),
        'canonical' => hub_url($lang), 'robots' => 'index,follow', 'alts' => $alts,
        'ld' => [['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => seo_t($lang, 'brand'), 'item' => home_url($lang)],
            ['@type' => 'ListItem', 'position' => 2, 'name' => seo_t($lang, 'all'), 'item' => hub_url($lang)],
        ]]],
    ];
} else {
    // Adresse non canonique (ancien libellé, sans libellé…) : redirection permanente vers la bonne.
    if ($viaRewrite && (string) ($_GET['s'] ?? '') !== q_slug($q, $lang)) {
        header('Location: ' . q_url($q, $lang), true, 301);
        exit;
    }
    $n = [-1 => 0, 0 => 0, 1 => 0];
    $s = db()->prepare('SELECT v, COUNT(*) AS c FROM answers WHERE qid = ? GROUP BY v');
    $s->execute([$id]);
    foreach ($s as $r) $n[(int) $r['v']] = (int) $r['c'];
    $answers = $n[-1] + $n[0] + $n[1];
    $s = db()->prepare("SELECT author, exp, imp, lang, likes, pro_id FROM stories WHERE status = 'published' AND qid = ? ORDER BY (lang = ?) DESC, (pro_id IS NOT NULL) DESC, likes DESC, created DESC LIMIT 30");
    $s->execute([$id, $lang]);
    $stories = $s->fetchAll();
    $s = db()->prepare("SELECT COUNT(*) FROM stories WHERE status = 'published' AND qid = ?");
    $s->execute([$id]);
    $storyTotal = (int) $s->fetchColumn();
    // Questions proches : les suivantes du même univers, dans l'ordre du défi.
    $same = array_values(array_filter($qs, function ($x) use ($q) { return $x['cat'] === $q['cat']; }));
    $at = (int) array_search($id, array_column($same, 'id'), true);
    $related = [];
    for ($i = 1; $i <= min(8, count($same) - 1); $i++) $related[] = $same[($at + $i) % count($same)];
    $proMap = pros_by_question();
    $qPros = array_map(function ($i) { return pros_active()[$i]; }, array_slice($proMap[$id] ?? [], 0, 6));
    $title = qtext($q, $lang);
    $alts = [];
    foreach (IMPACT_LANGS as $l) $alts[$l] = q_url($q, $l);
    $page = [
        'title' => seo_t($lang, 'q_title', ['q' => $title]),
        'desc' => $answers >= 5 ? seo_t($lang, 'q_desc_n', ['n' => nf($answers, $lang), 'p' => pct($n[1], $answers)]) : seo_t($lang, 'q_desc_0'),
        'canonical' => q_url($q, $lang),
        // Sans récit publié, la page reste accessible mais n'est pas proposée à l'indexation (contenu trop mince).
        'robots' => $storyTotal ? 'index,follow,max-image-preview:large' : 'noindex,follow',
        'alts' => $alts,
        'ld' => [['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => seo_t($lang, 'brand'), 'item' => home_url($lang)],
            ['@type' => 'ListItem', 'position' => 2, 'name' => seo_t($lang, 'all'), 'item' => hub_url($lang)],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => q_url($q, $lang)],
        ]]],
    ];
}

if (http_response_code() === 200) header('Cache-Control: public, max-age=600');
if (extension_loaded('zlib') && !ini_get('zlib.output_compression')) ob_start('ob_gzhandler');

/* ------------------------------------------------------------ rendu */

$answerUrl = function (int $v) use ($q, $lang): string {
    return home_url($lang) . '&q=' . $q['id'] . '&a=' . $v . '#resultat/' . $q['id'];
};
$catName = function (string $cat) use ($lang): string { return SEO_CATS[$lang][$cat] ?? $cat; };
?><!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page['title']) ?></title>
<?php if ($page['desc'] !== ''): ?><meta name="description" content="<?= h($page['desc']) ?>">
<?php endif ?>
<meta name="robots" content="<?= $page['robots'] ?>">
<?php if ($page['canonical'] !== ''): ?>
<link rel="canonical" href="<?= h($page['canonical']) ?>">
<?php foreach ($page['alts'] as $l => $u): ?><link rel="alternate" hreflang="<?= $l ?>" href="<?= h($u) ?>">
<?php endforeach ?>
<link rel="alternate" hreflang="x-default" href="<?= h($page['alts']['fr']) ?>">
<meta property="og:type" content="article">
<meta property="og:site_name" content="<?= h(seo_t($lang, 'brand')) ?> · dehini.com">
<meta property="og:title" content="<?= h($page['title']) ?>">
<meta property="og:description" content="<?= h($page['desc']) ?>">
<meta property="og:url" content="<?= h($page['canonical']) ?>">
<meta property="og:locale" content="<?= ['fr' => 'fr_DZ', 'ar' => 'ar_DZ', 'en' => 'en_US'][$lang] ?>">
<meta property="og:image" content="<?= h(seo_base()) ?>assets/og-image.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<?php endif ?>
<link rel="icon" type="image/svg+xml" href="<?= h(seo_base()) ?>assets/favicon.svg">
<?= theme_head() ?><?php foreach ($page['ld'] as $ld): ?><script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endforeach ?>
<style>
  /* Thème de l'application : couleurs, police, formes et collines viennent de assets/gouache.css. */
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:var(--f);background:var(--cream);color:var(--ink);line-height:1.6;-webkit-font-smoothing:antialiased;overflow-x:hidden}
  a{color:inherit}
  :focus-visible{outline:3px solid var(--forest-btn);outline-offset:3px;border-radius:8px}
  header :focus-visible,.pp-cover :focus-visible,.pp-join :focus-visible{outline-color:var(--mustard)}
  .wrap{max-width:820px;margin:0 auto;padding:0 18px}
  header{position:relative;background:var(--forest);color:var(--paper)}
  header .wrap{position:relative;z-index:2;display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:66px;flex-wrap:wrap;padding-top:8px;padding-bottom:8px}
  .brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:1.06rem;text-decoration:none}
  .brand img{width:40px;height:40px;display:block}
  .langs{display:flex;padding:3px;border-radius:var(--r-btn-sm);background:var(--forest-deep);font-size:.84rem;font-weight:700}
  .langs a{padding:6px 11px;border-radius:var(--r-sm);text-decoration:none;color:var(--on-forest-muted)}
  .langs a[aria-current]{background:var(--plate);color:var(--ink)}
  body:not(.is-pp) header{padding-bottom:74px}
  header .hills{position:absolute;inset:auto 0 0;height:92px;--hills-h:92px;--sun:46px;--sun-x:min(88%,calc(100% - 64px));--sun-y:4px}
  html[dir=rtl] header .hills{--sun-x:8%}
  main{padding:10px 0 60px}
  .crumbs{font-size:.84rem;color:var(--muted);margin-bottom:14px}
  .crumbs a{color:var(--muted)}
  .chip{display:inline-flex;align-items:center;gap:7px;padding:5px 13px;border-radius:999px;font-size:.82rem;font-weight:700;background:var(--daub);color:var(--forest);margin-bottom:12px;text-decoration:none}
  .chip .ic{width:15px;height:15px}
  .cats .chip{margin:0;padding:9px 15px;border-radius:var(--r-btn-sm);background:var(--plate)}
  .cats .chip:hover{background:var(--sage-bright)}
  h1{font-size:clamp(1.65rem,4.5vw,2.4rem);line-height:1.25;font-weight:700;margin-bottom:16px;text-wrap:balance}
  html[lang=ar] h1{line-height:1.45}
  h2{font-size:1.3rem;line-height:1.35;margin:38px 0 14px}
  .card{background:var(--paper);border:1px solid var(--hairline);border-radius:var(--r-xl);padding:24px}
  .answers{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:14px 0 12px}
  .answers a{display:flex;flex-direction:column;justify-content:space-between;gap:12px;min-height:92px;padding:13px 14px;border-radius:var(--r-btn);background:var(--forest);color:var(--paper);font-weight:700;line-height:1.35;text-decoration:none;transition:background .2s}
  .answers a:hover{background:var(--forest-btn)}
  .answers .ic{width:28px;height:28px}
  .a-neg .ic{color:var(--neg)}.a-none .ic{color:var(--sage-bright)}.a-pos .ic{color:var(--pos)}
  .hint{font-size:.86rem;color:var(--muted)}
  .bar{display:flex;gap:2px;height:14px;border-radius:999px;overflow:hidden;background:var(--empty);margin:16px 0 8px}
  .bar i{display:block;height:100%}
  .stats{display:flex;flex-wrap:wrap;gap:6px 18px;font-size:.9rem;color:var(--ink-soft)}
  .stats .k::before{content:"";display:inline-block;width:11px;height:11px;border-radius:50%;background:var(--c);margin-inline-end:7px}
  .story{background:var(--paper);border:1px solid var(--hairline);border-radius:var(--r-lg);padding:20px 22px;margin-bottom:12px}
  .story blockquote{font-size:1.02rem;line-height:1.7;margin-bottom:12px}
  .imp{background:var(--daub);border-radius:var(--r-sm);padding:12px 14px;font-size:.95rem}
  .imp b{display:block;font-size:.82rem}
  .story .who{margin-top:12px;font-size:.86rem;color:var(--muted)}
  .btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:50px;padding:12px 20px;border-radius:var(--r-btn);text-decoration:none;background:var(--forest);color:var(--paper);border:1.5px solid transparent;font:inherit;font-weight:700;line-height:1.3;cursor:pointer;transition:background .2s,border-color .2s,transform .2s var(--ease)}
  .btn:hover{background:var(--forest-btn)}
  .btn:active{transform:scale(.975)}
  .btn.line{background:var(--paper);color:var(--ink);border-color:var(--sand-deep)}
  .btn.line:hover{border-color:var(--forest)}
  .btn.sm{min-height:42px;padding:8px 14px;font-size:.86rem;border-radius:var(--r-btn-sm)}
  .pp-join .btn{background:var(--mustard);color:var(--forest-deep)}
  .share{display:flex;flex-wrap:wrap;gap:8px}
  .list{list-style:none;display:grid;gap:8px}
  .list a{display:flex;align-items:center;justify-content:space-between;gap:12px;background:var(--paper);border:1px solid var(--hairline);border-radius:var(--r);padding:13px 16px;text-decoration:none;transition:border-color .2s}
  .list a:hover,.pcard:hover{border-color:var(--forest)}
  .list .n{font-size:.8rem;color:var(--forest);background:var(--daub);border-radius:999px;padding:3px 10px;white-space:nowrap;font-weight:700}
  .cats{display:flex;flex-wrap:wrap;gap:8px;margin:22px 0}
  .lead{font-size:1.05rem;color:var(--ink-soft);max-width:680px}
  .foot{position:relative;background:var(--forest);color:#E9E0C6;padding:26px 0;font-size:.88rem;margin-top:calc(clamp(84px,10vw,130px) + 36px)}
  .foot::before{content:"";position:absolute;inset:auto 0 calc(100% - 1px);height:clamp(84px,10vw,130px);background:url(<?= h(asset_url('art/crete.svg')) ?>) center/100% 100% no-repeat;pointer-events:none}
  .foot .wrap{display:flex;flex-wrap:wrap;gap:8px 18px;justify-content:space-between}
  .foot a:hover{color:var(--paper)}
  .pav{display:inline-grid;place-items:center;border-radius:var(--pebble);object-fit:cover;background:var(--plate);color:var(--forest);font-weight:700;flex-shrink:0}
  .pcards{list-style:none;display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px}
  .pcard{display:flex;gap:13px;align-items:center;background:var(--paper);border:1px solid var(--hairline);border-radius:var(--r-lg);padding:14px 16px;text-decoration:none;transition:border-color .2s}
  .pcard span{min-width:0}
  .pcard > span:not(.pav){display:grid}
  .pcard b{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .pcard small{color:var(--muted);font-size:.8rem}
  .pcard .sp{color:var(--forest);font-weight:700}
  .vb{font-style:normal;color:var(--paper);background:var(--forest-btn);border-radius:50%;font-size:.65rem;padding:1px 5px;vertical-align:2px}
  .story .pby{display:inline-flex;align-items:center;gap:8px;text-decoration:none;font-weight:700;color:var(--ink)}
  .story .pby .pav{font-size:.8rem}
  .ic{flex-shrink:0;width:18px;height:18px}
  .sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
  @media(max-width:480px){.card{padding:20px}.answers{gap:8px}.answers a{padding:12px 11px;font-size:.84rem}}
  /* ---------- Page d'un professionnel ---------- */
  main.pp{padding:0 0 30px}
  .pp-wrap{position:relative;z-index:2;max-width:1080px;margin:0 auto;padding:0 18px}
  .pp-cover{position:relative;height:210px;background:var(--forest)}
  .pp-cover .hills{position:absolute;inset:auto 0 0;height:150px;--hills-h:150px;--sun:74px;--sun-x:80%;--sun-y:-6px}
  .pp-cover .crumbs{padding-top:14px;margin:0;color:var(--on-forest-muted)}
  .pp-cover .crumbs a{color:var(--paper)}
  .pp-id{position:relative;margin-top:-78px;background:var(--paper);border:1px solid var(--hairline);border-radius:var(--r-xl);padding:24px 26px;display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:18px 22px;align-items:center}
  .pp-id .pav{font-size:2.4rem;border:4px solid var(--paper);margin-top:-52px;align-self:start}
  .pp-id h1{font-size:clamp(1.5rem,3.6vw,2.1rem);margin:0;display:flex;align-items:center;gap:8px;flex-wrap:wrap;overflow-wrap:anywhere}
  .pp-vf{display:inline-grid;place-items:center;color:var(--forest-btn)}
  .pp-vf .ic{width:24px;height:24px}
  .pp-sub{color:var(--ink-soft);font-weight:500;margin-top:2px}
  .pp-meta{list-style:none;display:flex;flex-wrap:wrap;gap:6px 18px;margin-top:10px;font-size:.88rem;color:var(--muted)}
  .pp-meta li{display:flex;align-items:center;gap:6px}
  .pp-meta .ic{width:16px;height:16px}
  .pp-cta{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end}
  .pp-cta .btn .ic,.pp-bar .btn .ic{width:17px;height:17px}
  .pp-grid{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:22px;margin-top:22px;align-items:start}
  .pp-card{background:var(--paper);border:1px solid var(--hairline);border-radius:var(--r-lg);padding:22px 24px}
  .pp-card + .pp-card,.pp-card + .pp-join{margin-top:16px}
  .pp-card h2,.pp-exps h2{font-size:1.15rem;margin:0 0 12px}
  .pp-card h3{font-size:.92rem;margin:18px 0 10px}
  .pp-bio{color:var(--ink-soft);font-size:1rem;white-space:pre-line;line-height:1.7}
  .pp-tags{list-style:none;display:flex;flex-wrap:wrap;gap:8px}
  .pp-tags li{padding:6px 13px;border-radius:999px;background:var(--daub);font-size:.85rem;font-weight:500}
  .pp-exps{margin-top:26px}
  .pp-main > .pp-exps:first-child{margin-top:0}
  .pp-n{display:inline-grid;place-items:center;min-width:28px;height:28px;padding:0 8px;border-radius:999px;background:var(--plate);font-size:.82rem;vertical-align:2px}
  .pp-exp{background:var(--paper);border:1px solid var(--hairline);border-radius:var(--r-lg);padding:20px 22px;margin-bottom:14px}
  .pp-q{display:block;text-decoration:none;padding-bottom:12px;margin-bottom:14px;border-bottom:1px solid var(--hairline)}
  .pp-q small{display:block;font-size:.82rem;color:var(--muted)}
  .pp-q span{font-weight:700}
  .pp-q:hover span{text-decoration:underline}
  .pp-exp blockquote{font-size:1.02rem;line-height:1.7;margin-bottom:14px}
  .pp-exp footer{display:flex;gap:16px;margin-top:12px;font-size:.84rem;color:var(--muted)}
  .pp-exp footer:empty{display:none}
  .is-pp header .wrap,.is-pp .foot .wrap{max-width:1080px}
  .pp-exp footer span{display:inline-flex;align-items:center;gap:6px}
  .pp-exp footer .ic{width:15px;height:15px}
  .pp-empty{background:var(--paper);border:2px dashed var(--sand-deep);border-radius:var(--r-lg);padding:26px;text-align:center;color:var(--muted)}
  .pp-side{position:sticky;top:18px}
  .pp-contact{list-style:none;display:grid;gap:4px}
  .pp-contact a,.pp-row{display:flex;align-items:center;gap:12px;padding:9px 10px;margin:0 -10px;border-radius:var(--r);text-decoration:none}
  .pp-contact a:hover{background:var(--daub)}
  .pp-contact small{display:block;font-size:.76rem;color:var(--muted);line-height:1.3}
  .pp-contact b{display:block;font-size:.92rem;font-weight:700;overflow-wrap:anywhere;line-height:1.35}
  .pp-ic{width:42px;height:42px;border-radius:var(--pebble);display:grid;place-items:center;background:var(--plate);flex-shrink:0}
  .pp-join{margin-top:16px;border-radius:var(--r-lg);padding:22px 24px;background:var(--forest);color:#E9E0C6}
  .pp-join h2{color:var(--paper);font-size:1.1rem;margin:0 0 6px}
  .pp-join p{font-size:.9rem;margin-bottom:14px}
  .pp-all{display:inline-flex;align-items:center;gap:4px;margin-top:14px;font-size:.86rem;color:var(--paper);font-weight:700;text-decoration:none}
  .pp-all .ic{width:15px;height:15px}
  html[dir=rtl] .pp-all .ic{transform:scaleX(-1)}
  .pp-bar{display:none}
  @media(max-width:900px){
    .pp-grid{grid-template-columns:minmax(0,1fr)}
    .pp-side{position:static}
    .pp-id{grid-template-columns:auto minmax(0,1fr)}
    .pp-cta{grid-column:1 / -1;justify-content:flex-start}
  }
  @media(max-width:600px){
    .pp-cover{height:170px}
    .pp-cover .hills{height:110px;--hills-h:110px;--sun:52px}
    .pp-id{grid-template-columns:minmax(0,1fr);padding:20px;margin-top:-50px}
    .pp-id .pav{width:88px!important;height:88px!important;margin-top:-60px}
    .pp-cta{display:none}
    .pp-bar{display:flex;gap:8px;position:fixed;inset:auto 0 0 0;z-index:5;padding:10px 14px calc(10px + env(safe-area-inset-bottom));background:var(--paper);border-top:1px solid var(--hairline)}
    .pp-bar .btn{flex:1}
    .is-pp .foot{padding-bottom:calc(96px + env(safe-area-inset-bottom))}
  }
</style>
</head>
<body<?= isset($_GET['pro']) && $pro ? ' class="is-pp"' : '' ?>>
<header>
  <div class="wrap">
    <a class="brand" href="<?= h(home_url($lang)) ?>"><img src="<?= h(asset_url('art/symbole-fond-fonce.svg')) ?>" alt="" width="40" height="40"><?= h(seo_t($lang, 'brand')) ?></a>
    <?php if ($page['alts']): ?>
    <nav class="langs" aria-label="Langue">
      <?php foreach ($page['alts'] as $l => $u): ?><a href="<?= h($u) ?>" hreflang="<?= $l ?>" lang="<?= $l ?>"<?= $l === $lang ? ' aria-current="page"' : '' ?>><?= h(seo_t($l, 'lang_name')) ?></a><?php endforeach ?>
    </nav>
    <?php endif ?>
  </div>
  <?php if (!(isset($_GET['pro']) && $pro)): ?><div class="hills" aria-hidden="true"></div><?php endif ?>
</header>

<main class="<?= isset($_GET['pro']) && $pro ? 'pp' : 'wrap' ?>">
<?php if ($isPros): ?>
  <p class="crumbs"><a href="<?= h(home_url($lang)) ?>"><?= h(seo_t($lang, 'brand')) ?></a> › <?= h(seo_t($lang, 'pros')) ?></p>
  <h1><?= h(seo_t($lang, 'pros_h1')) ?></h1>
  <p class="lead"><?= h(seo_t($lang, 'pros_intro')) ?></p>
  <p style="margin:18px 0 24px"><a class="btn" href="<?= h(home_url($lang)) ?>#pro"><?= h(seo_t($lang, 'pros_cta')) ?></a></p>
  <?php if ($all): ?>
  <ul class="pcards"><?php foreach ($all as $x) echo pro_card($x, $lang); ?></ul>
  <?php else: ?><p class="hint"><?= h(seo_t($lang, 'pros_empty')) ?></p><?php endif ?>

<?php elseif (isset($_GET['pro']) && $pro):
    $wa = $pro['phone'] !== '' ? 'https://wa.me/' . wa_number((string) $pro['phone']) : '';
    $tel = $pro['phone'] !== '' ? 'tel:' . preg_replace('/[^0-9+]/', '', (string) $pro['phone']) : '';
    $nExp = count($proStories); ?>
  <div class="pp-cover"><div class="hills" aria-hidden="true"></div><div class="pp-wrap">
    <p class="crumbs"><a href="<?= h(home_url($lang)) ?>"><?= h(seo_t($lang, 'brand')) ?></a> › <a href="<?= h(pros_url($lang)) ?>"><?= h(seo_t($lang, 'pros')) ?></a></p>
  </div></div>
  <div class="pp-wrap">
    <section class="pp-id">
      <?= pro_avatar($pro, 112) ?>
      <div class="pp-who">
        <h1 dir="auto"><?= h($pro['name']) ?><?php if ($pro['verified']): ?><span class="pp-vf" title="<?= h(seo_t($lang, 'pro_verified')) ?>"><?= icon('check') ?><span class="sr"><?= h(seo_t($lang, 'pro_verified')) ?></span></span><?php endif ?></h1>
        <p class="pp-sub"><?= h(pro_label('kind', (string) $pro['kind'], $lang)) ?> · <?= h($domain) ?></p>
        <ul class="pp-meta">
          <?php if ($pro['city'] !== ''): ?><li><?= icon('pin') ?><span dir="auto"><?= h($pro['city']) ?></span></li><?php endif ?>
          <li><?= icon('calendar') ?><?= h(seo_t($lang, 'pro_since', ['d' => month_year((int) $pro['created'], $lang)])) ?></li>
          <?php if ($nExp): ?><li><?= icon('quote') ?><?= nf($nExp, $lang) ?> <?= h(seo_t($lang, $nExp > 1 ? 'pro_n_exps' : 'pro_n_exp')) ?></li><?php endif ?>
          <?php if ($proLikes): ?><li><?= icon('like') ?><?= nf($proLikes, $lang) ?> <?= h(seo_t($lang, 'pro_n_likes')) ?></li><?php endif ?>
        </ul>
      </div>
      <div class="pp-cta">
        <?php if ($wa): ?><a class="btn" data-pc="wa" href="<?= h($wa) ?>" target="_blank" rel="noopener nofollow"><?= icon('chat') ?><?= h(seo_t($lang, 'pro_wa')) ?></a><?php endif ?>
        <?php if ($tel): ?><a class="btn line" data-pc="call" href="<?= h($tel) ?>"><?= icon('phone') ?><?= h(seo_t($lang, 'pro_call')) ?></a><?php endif ?>
        <?php if ($pro['website'] !== ''): ?><a class="btn<?= $wa ? ' line' : '' ?>" data-pc="web" href="<?= h($pro['website']) ?>" target="_blank" rel="<?= pro_rel($pro) ?>"><?= icon('globe') ?><?= h(seo_t($lang, 'pro_site')) ?></a><?php endif ?>
        <?php if ($pro['email'] !== '' && !$wa): ?><a class="btn line" data-pc="mail" href="mailto:<?= h($pro['email']) ?>"><?= icon('mail') ?><?= h(seo_t($lang, 'pro_mail')) ?></a><?php endif ?>
      </div>
    </section>

    <div class="pp-grid">
      <div class="pp-main">
        <?php if ($pro['bio'] !== '' || $proTags): ?>
        <section class="pp-card">
          <h2><?= h(seo_t($lang, 'pro_about')) ?></h2>
          <?php if ($pro['bio'] !== ''): ?><p class="pp-bio" dir="auto"><?= h($pro['bio']) ?></p><?php endif ?>
          <?php if ($proTags): ?>
          <h3><?= h(seo_t($lang, 'pro_spec')) ?></h3>
          <ul class="pp-tags"><?php foreach ($proTags as $tag): ?><li dir="auto"><?= h($tag) ?></li><?php endforeach ?></ul>
          <?php endif ?>
        </section>
        <?php endif ?>

        <section class="pp-exps">
          <h2><?= h(seo_t($lang, 'pro_exps')) ?><?php if ($nExp): ?> <span class="pp-n"><?= nf($nExp, $lang) ?></span><?php endif ?></h2>
          <?php foreach ($proStories as $st): $sq = $qs[(int) $st['qid']] ?? null; if (!$sq) continue; ?>
          <article class="pp-exp" lang="<?= h($st['lang']) ?>">
            <a class="pp-q" href="<?= h(q_url($sq, $lang)) ?>"><small><?= h(seo_t($lang, 'pro_on')) ?></small><span dir="auto"><?= h(qtext($sq, $lang)) ?></span></a>
            <blockquote dir="auto"><?= ugc_html((string) $st['exp']) ?></blockquote>
            <div class="imp"><b><?= h(seo_t($lang, 'impact')) ?></b><p dir="auto"><?= ugc_html((string) $st['imp']) ?></p></div>
            <footer><?php if ((int) $st['likes']): ?><span><?= icon('like') ?><?= nf((int) $st['likes'], $lang) ?></span><?php endif ?><?php if ((int) $st['published']): ?><span><?= h(month_year((int) $st['published'], $lang)) ?></span><?php endif ?></footer>
          </article>
          <?php endforeach ?>
          <?php if (!$nExp): ?><p class="pp-empty"><?= h(seo_t($lang, 'pro_none')) ?></p><?php endif ?>
        </section>
      </div>

      <aside class="pp-side">
        <?php if ($wa || $pro['email'] !== '' || $pro['website'] !== '' || $pro['city'] !== ''): ?>
        <section class="pp-card">
          <h2><?= h(seo_t($lang, 'pro_contact')) ?></h2>
          <ul class="pp-contact">
            <?php if ($tel): ?><li><a data-pc="call" href="<?= h($tel) ?>"><span class="pp-ic"><?= icon('phone') ?></span><span><small><?= h(seo_t($lang, 'pro_phone')) ?></small><b dir="ltr"><?= h($pro['phone']) ?></b></span></a></li>
            <li><a data-pc="wa" href="<?= h($wa) ?>" target="_blank" rel="noopener nofollow"><span class="pp-ic wa"><?= icon('chat') ?></span><span><small><?= h(seo_t($lang, 'pro_wa')) ?></small><b><?= h(seo_t($lang, 'pro_wa_send')) ?></b></span></a></li><?php endif ?>
            <?php if ($pro['email'] !== ''): ?><li><a data-pc="mail" href="mailto:<?= h($pro['email']) ?>"><span class="pp-ic"><?= icon('mail') ?></span><span><small><?= h(seo_t($lang, 'pro_mail')) ?></small><b dir="ltr"><?= h($pro['email']) ?></b></span></a></li><?php endif ?>
            <?php if ($pro['website'] !== ''): ?><li><a data-pc="web" href="<?= h($pro['website']) ?>" target="_blank" rel="<?= pro_rel($pro) ?>"><span class="pp-ic"><?= icon('globe') ?></span><span><small><?= h(seo_t($lang, 'pro_site')) ?></small><b dir="ltr"><?= h($proHost ?: $pro['website']) ?></b></span></a></li><?php endif ?>
            <?php if ($pro['city'] !== ''): ?><li><span class="pp-row"><span class="pp-ic"><?= icon('pin') ?></span><span><small><?= h(seo_t($lang, 'pro_city')) ?></small><b dir="auto"><?= h($pro['city']) ?></b></span></span></li><?php endif ?>
          </ul>
        </section>
        <?php endif ?>
        <section class="pp-card">
          <h2><?= h(seo_t($lang, 'pro_share')) ?></h2>
          <?php $u = rawurlencode($page['canonical']); $txt = rawurlencode((string) $pro['name']); ?>
          <div class="share">
            <a class="btn line sm" href="https://wa.me/?text=<?= $txt ?>%20<?= $u ?>" target="_blank" rel="noopener nofollow">WhatsApp</a>
            <a class="btn line sm" href="https://www.facebook.com/sharer/sharer.php?u=<?= $u ?>" target="_blank" rel="noopener nofollow">Facebook</a>
            <a class="btn line sm" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $u ?>" target="_blank" rel="noopener nofollow">LinkedIn</a>
            <button class="btn line sm" type="button" id="copy" data-url="<?= h($page['canonical']) ?>" data-ok="<?= h(seo_t($lang, 'copied')) ?>"><?= icon('link') ?><?= h(seo_t($lang, 'copy')) ?></button>
          </div>
        </section>
        <section class="pp-join">
          <h2><?= h(seo_t($lang, 'pro_cta_t')) ?></h2>
          <p><?= h(seo_t($lang, 'pro_cta_p')) ?></p>
          <a class="btn" href="<?= h(home_url($lang)) ?>#pro"><?= h(seo_t($lang, 'pro_cta')) ?></a>
          <a class="pp-all" href="<?= h(pros_url($lang)) ?>"><?= h(seo_t($lang, 'all_pros')) ?> <?= icon('arrow') ?></a>
        </section>
      </aside>
    </div>
  </div>
  <?php if ($wa || $pro['website'] !== '' || $pro['email'] !== ''): ?>
  <nav class="pp-bar" aria-label="<?= h(seo_t($lang, 'pro_contact')) ?>">
    <?php if ($wa): ?><a class="btn" data-pc="wa" href="<?= h($wa) ?>" target="_blank" rel="noopener nofollow"><?= icon('chat') ?><?= h(seo_t($lang, 'pro_wa')) ?></a>
    <a class="btn line" data-pc="call" href="<?= h($tel) ?>"><?= icon('phone') ?><?= h(seo_t($lang, 'pro_call')) ?></a>
    <?php elseif ($pro['website'] !== ''): ?><a class="btn" data-pc="web" href="<?= h($pro['website']) ?>" target="_blank" rel="<?= pro_rel($pro) ?>"><?= icon('globe') ?><?= h(seo_t($lang, 'pro_site')) ?></a>
    <?php else: ?><a class="btn" data-pc="mail" href="mailto:<?= h($pro['email']) ?>"><?= icon('mail') ?><?= h(seo_t($lang, 'pro_mail')) ?></a><?php endif ?>
  </nav>
  <?php endif ?>

<?php elseif (isset($_GET['pro'])): ?>
  <h1><?= h(seo_t($lang, 'pro_nf')) ?></h1>
  <p style="margin-top:18px"><a class="btn" href="<?= h(pros_url($lang)) ?>"><?= h(seo_t($lang, 'all_pros')) ?></a></p>

<?php elseif (!$isHub && !$q): ?>
  <h1><?= h(seo_t($lang, 'nf')) ?></h1>
  <p style="margin-top:18px"><a class="btn" href="<?= h(hub_url($lang)) ?>"><?= h(seo_t($lang, 'all')) ?></a></p>

<?php elseif ($isHub): ?>
  <p class="crumbs"><a href="<?= h(home_url($lang)) ?>"><?= h(seo_t($lang, 'brand')) ?></a> › <?= h(seo_t($lang, 'all')) ?></p>
  <h1><?= h(seo_t($lang, 'hub_h1', ['n' => nf($total, $lang)])) ?></h1>
  <p class="lead"><?= h(seo_t($lang, 'hub_intro')) ?></p>
  <p style="margin-top:18px"><a class="btn" href="<?= h(home_url($lang)) ?>"><?= h(seo_t($lang, 'start')) ?></a></p>
  <nav class="cats">
    <?php foreach (IMPACT_CATS as $c): ?><a class="chip" href="#<?= $c ?>"><?= icon($c) ?><?= h($catName($c)) ?></a><?php endforeach ?>
  </nav>
  <?php foreach (IMPACT_CATS as $c): ?>
  <h2 id="<?= $c ?>"><?= h($catName($c)) ?></h2>
  <ul class="list">
    <?php foreach ($qs as $x): if ($x['cat'] !== $c) continue; ?>
    <li><a href="<?= h(q_url($x, $lang)) ?>"><span dir="auto"><?= h(qtext($x, $lang)) ?></span><?php if (!empty($storyCount[$x['id']])): ?><span class="n"><?= h(seo_t($lang, 'with_stories', ['n' => $storyCount[$x['id']]])) ?></span><?php endif ?></a></li>
    <?php endforeach ?>
  </ul>
  <?php endforeach ?>

<?php else: ?>
  <p class="crumbs"><a href="<?= h(home_url($lang)) ?>"><?= h(seo_t($lang, 'brand')) ?></a> › <a href="<?= h(hub_url($lang)) ?>"><?= h(seo_t($lang, 'all')) ?></a></p>
  <span class="chip"><?= icon((string) $q['cat']) ?><?= h($catName($q['cat'])) ?></span>
  <h1><?= h($title) ?></h1>

  <section class="card">
    <h2 style="margin-top:0"><?= h(seo_t($lang, 'your')) ?></h2>
    <div class="answers">
      <a class="a-neg" href="<?= h($answerUrl(-1)) ?>" rel="nofollow"><?= icon('neg') ?><span><?= h(seo_t($lang, 'neg')) ?></span></a>
      <a class="a-none" href="<?= h($answerUrl(0)) ?>" rel="nofollow"><?= icon('none') ?><span><?= h(seo_t($lang, 'none')) ?></span></a>
      <a class="a-pos" href="<?= h($answerUrl(1)) ?>" rel="nofollow"><?= icon('pos') ?><span><?= h(seo_t($lang, 'pos')) ?></span></a>
    </div>
    <p class="hint"><?= h(seo_t($lang, 'answer_hint')) ?></p>
    <?php if ($answers >= 5): ?>
    <div class="bar" role="img" aria-label="<?= h(seo_t($lang, 'pos_share', ['p' => pct($n[1], $answers)])) ?>">
      <i style="width:<?= pct($n[1], $answers) ?>%;background:var(--pos)"></i><i style="width:<?= pct($n[0], $answers) ?>%;background:var(--none)"></i><i style="width:<?= pct($n[-1], $answers) ?>%;background:var(--neg)"></i>
    </div>
    <p class="stats"><span><?= h(seo_t($lang, 'stats', ['n' => nf($answers, $lang)])) ?></span><span class="k" style="--c:var(--pos)"><?= h(seo_t($lang, 'pos')) ?> <?= pc($n[1], $answers, $lang) ?></span><span class="k" style="--c:var(--none)"><?= h(seo_t($lang, 'none')) ?> <?= pc($n[0], $answers, $lang) ?></span><span class="k" style="--c:var(--neg)"><?= h(seo_t($lang, 'neg')) ?> <?= pc($n[-1], $answers, $lang) ?></span></p>
    <?php else: ?>
    <p class="stats" style="margin-top:10px"><?= h(seo_t($lang, 'stats_few')) ?></p>
    <?php endif ?>
  </section>

  <h2><?= h(seo_t($lang, 'stories')) ?><?= $storyTotal ? ' (' . nf($storyTotal, $lang) . ')' : '' ?></h2>
  <?php if ($stories): ?>
    <?php foreach ($stories as $st): ?>
    <article class="story" lang="<?= h($st['lang']) ?>">
      <blockquote dir="auto"><?= ugc_html((string) $st['exp']) ?></blockquote>
      <div class="imp"><b><?= h(seo_t($lang, 'impact')) ?></b><p dir="auto"><?= ugc_html((string) $st['imp']) ?></p></div>
      <?php $sp = !empty($st['pro_id']) ? (pros_active()[(int) $st['pro_id']] ?? null) : null; ?>
      <p class="who"><?php if ($sp): ?><a class="pby" data-pi="<?= (int) $sp['id'] ?>" href="<?= h(pro_url($sp, $lang)) ?>"><?= pro_avatar($sp, 26) ?><span dir="auto"><?= h($sp['name']) ?></span></a> · <?= h(seo_t($lang, 'pro_by')) ?><?php else: ?><span dir="auto"><?= h($st['author'] !== '' ? (string) $st['author'] : seo_t($lang, 'anon')) ?></span><?php endif ?><?= (int) $st['likes'] ? ' · ' . h(seo_t($lang, 'likes', ['n' => nf((int) $st['likes'], $lang)])) : '' ?></p>
    </article>
    <?php endforeach ?>
    <?php if ($storyTotal > count($stories)): ?><p><a class="btn line" href="<?= h(home_url($lang)) ?>"><?= h(seo_t($lang, 'more')) ?></a></p><?php endif ?>
  <?php else: ?>
    <p class="hint" style="margin-bottom:12px"><?= h(seo_t($lang, 'none_yet')) ?></p>
  <?php endif ?>
  <p style="margin-top:14px"><a class="btn" href="<?= h($answerUrl(1)) ?>" rel="nofollow"><?= h(seo_t($lang, 'tell')) ?></a></p>

  <h2><?= h(seo_t($lang, 'pro_related')) ?></h2>
  <?php if ($qPros): ?><ul class="pcards"><?php foreach ($qPros as $x) echo pro_card($x, $lang); ?></ul><?php endif ?>
  <p style="margin-top:12px"><a class="btn line" href="<?= h(home_url($lang)) ?>#pro"><?= h(seo_t($lang, 'pro_join')) ?></a></p>

  <h2><?= h(seo_t($lang, 'share')) ?></h2>
  <?php $u = rawurlencode($page['canonical']); $txt = rawurlencode($title); ?>
  <div class="share">
    <a class="btn line" href="https://wa.me/?text=<?= $txt ?>%20<?= $u ?>" target="_blank" rel="noopener nofollow">WhatsApp</a>
    <a class="btn line" href="https://www.facebook.com/sharer/sharer.php?u=<?= $u ?>" target="_blank" rel="noopener nofollow">Facebook</a>
    <a class="btn line" href="https://x.com/intent/post?text=<?= $txt ?>&amp;url=<?= $u ?>" target="_blank" rel="noopener nofollow">X</a>
    <a class="btn line" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $u ?>" target="_blank" rel="noopener nofollow">LinkedIn</a>
    <button class="btn line" type="button" id="copy" data-url="<?= h($page['canonical']) ?>" data-ok="<?= h(seo_t($lang, 'copied')) ?>"><?= h(seo_t($lang, 'copy')) ?></button>
  </div>

  <h2><?= h(seo_t($lang, 'related')) ?></h2>
  <ul class="list">
    <?php foreach ($related as $x): ?><li><a href="<?= h(q_url($x, $lang)) ?>"><span dir="auto"><?= h(qtext($x, $lang)) ?></span></a></li><?php endforeach ?>
  </ul>
  <p style="margin-top:16px"><a class="btn line" href="<?= h(hub_url($lang)) ?>"><?= h(seo_t($lang, 'all')) ?></a></p>
<?php endif ?>
</main>

<footer class="foot">
  <div class="wrap">
    <span><?= h(seo_t($lang, 'foot')) ?></span>
    <span><a href="<?= h(home_url($lang)) ?>"><?= h(seo_t($lang, 'home')) ?></a> · <a href="<?= h(hub_url($lang)) ?>"><?= h(seo_t($lang, 'all')) ?></a> · <a href="<?= h(pros_url($lang)) ?>"><?= h(seo_t($lang, 'pros')) ?></a> · <a href="https://dehini.com/">dehini.com</a></span>
  </div>
</footer>
<?php
// Compteurs d'affichage (voir lib/views.php) : page vue, visite d'une page pro, pros vus à l'écran, clics sur leurs contacts.
$trackView = $isPros ? 'page_pros' : (isset($_GET['pro']) ? ($pro ? 'page_pro' : '') : ($isHub ? 'page_hub' : ($q ? 'page_q' : '')));
$trackCfg = ['api' => rtrim(str_replace('\\', '/', dirname((string) $_SERVER['SCRIPT_NAME'])), '/') . '/api.php?action=track',
    'pv' => $trackView, 'pro' => $pro ? (int) $pro['id'] : 0, 'q' => $q ? (int) $q['id'] : 0];
?>
<?php if ($trackView !== ''): ?>
<script>
(function (C) {
  var dev = "", S = {};
  try {
    S = JSON.parse(localStorage.getItem("impact-v1") || "{}") || {};
    dev = S.device || "";
    if (!/^[a-f0-9]{32}$/.test(dev)) {
      dev = Array.prototype.map.call(crypto.getRandomValues(new Uint8Array(16)), function (b) { return (b < 16 ? "0" : "") + b.toString(16); }).join("");
      S.device = dev;
      localStorage.setItem("impact-v1", JSON.stringify(S));
    }
  } catch (e) { return; }
  var queue = [], timer, seen = {};
  function send() {
    clearTimeout(timer);
    if (!queue.length || !window.fetch) return;
    fetch(C.api, { method: "POST", keepalive: true, credentials: "same-origin",
      headers: { "Content-Type": "application/json", "X-Requested-With": "impact" },
      body: JSON.stringify({ device: dev, ev: queue.splice(0, 80) }) }).catch(function () {});
  }
  function push(e) { queue.push(e); clearTimeout(timer); timer = setTimeout(send, 1500); }
  push(["pv", C.pv]);
  if (C.pro) push(["view", C.pro]);
  if ("IntersectionObserver" in window) {
    var io = new IntersectionObserver(function (list) {
      list.forEach(function (e) {
        if (!e.isIntersecting) return;
        io.unobserve(e.target);
        var id = +e.target.getAttribute("data-pi");
        if (seen[id]) return;
        seen[id] = 1;
        push(["imp", id, C.q]);
      });
    }, { threshold: 0.5 });
    Array.prototype.forEach.call(document.querySelectorAll("[data-pi]"), function (n) { io.observe(n); });
  }
  document.addEventListener("click", function (e) {
    var a = e.target.closest && e.target.closest("[data-pc]");
    if (a) { push([a.getAttribute("data-pc"), C.pro]); send(); }
  });
  addEventListener("pagehide", send);
})(<?= json_encode($trackCfg, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>);
</script>
<?php endif ?>
<script>
  var c = document.getElementById("copy");
  if (c) c.addEventListener("click", function () {
    navigator.clipboard && navigator.clipboard.writeText(c.dataset.url).then(function () { c.textContent = c.dataset.ok; });
  });
</script>
</body>
</html>
