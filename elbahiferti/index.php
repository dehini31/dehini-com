<?php
/**
 * ELBAHI FERTI — pages publiques. Toutes les adresses qui ne sont pas des fichiers réels arrivent ici
 * (voir .htaccess). Français sans préfixe, arabe sous /ar/.
 */
declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/icons.php';
require __DIR__ . '/lib/catalog.php';
require __DIR__ . '/lib/view.php';
require __DIR__ . '/lib/markdown.php';
require __DIR__ . '/lib/blog.php';
require __DIR__ . '/lib/mail.php';
require __DIR__ . '/lib/auth.php';

security_headers();

/* ------------------------------------------------------------------ adresse */

$uri = rawurldecode((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'));
$base = base_path();
$query = $_GET;
$redirect = function (string $to, int $code = 301, ?array $q = null) use ($query) {
    $q = $q ?? $query;
    header('Location: ' . $to . ($q ? '?' . http_build_query($q) : ''), true, $code);
    exit;
};
if ($uri === $base) $redirect($base . '/');
$path = strpos($uri, $base . '/') === 0 ? substr($uri, strlen($base) + 1) : ltrim($uri, '/');
$lang = 'fr';
if ($path === 'ar') $redirect($base . '/ar/');
if (strpos($path, 'ar/') === 0) {
    $lang = 'ar';
    $path = substr($path, 3);
}
if ($path === 'index.php' || $path === 'index.html') $redirect($base . '/' . ($lang === 'ar' ? 'ar/' : ''));
if ($path !== '' && substr($path, -1) === '/') $redirect($base . '/' . ($lang === 'ar' ? 'ar/' : '') . rtrim($path, '/'));
// Anciens liens de la page unique (« ?lang=ar ») → adresse de la langue.
if (isset($query['lang']) && in_array($query['lang'], EF_LANGS, true)) {
    $to = (string) $query['lang'];
    unset($query['lang']);
    $redirect($base . '/' . ($to === 'ar' ? 'ar/' : '') . $path, 301, $query);
}
// Première visite de l'accueil avec un téléphone réglé en arabe → version arabe (une seule fois).
if ($path === '' && $lang === 'fr' && !isset($_COOKIE['ef_lang'])) {
    header('Vary: Accept-Language, Cookie');
    if (preg_match('/^\s*ar\b/i', (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''))) $redirect($base . '/ar/', 302);
}
current_lang($lang);
if (($_COOKIE['ef_lang'] ?? '') !== $lang) {
    setcookie('ef_lang', $lang, ['expires' => time() + 365 * 86400, 'path' => $base . '/', 'secure' => is_https(), 'httponly' => false, 'samesite' => 'Lax']);
}

/* ------------------------------------------------------------------- routes */

try {
    $seg = $path === '' ? [] : explode('/', $path);
    $a = $seg[0] ?? '';
    $n = count($seg);
    if ($n === 0) page_home();
    elseif ($n === 1 && $a === 'analyses') page_analyses();
    elseif ($n === 1 && $a === 'couples') page_couples();
    elseif ($n === 1 && $a === 'blog') page_blog((string) ($_GET['cat'] ?? ''));
    elseif ($n === 2 && $a === 'blog' && preg_match('/^[a-z0-9-]{1,90}$/', $seg[1])) page_article($seg[1]);
    elseif ($n === 1 && $a === 'rendez-vous') page_rdv();
    elseif ($n === 1 && $a === 'contact') page_contact();
    elseif ($n === 1 && $a === 'confidentialite') page_privacy();
    elseif ($n === 1 && $a === 'espace-pro') page_pro();
    elseif ($n === 1 && $a === 'sitemap.xml' && $lang === 'fr') sitemap();
    else page_not_found();
} catch (Throwable $e) {
    error_log('[elbahiferti] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><meta charset="utf-8"><title>ELBAHI FERTI</title><p style="font-family:sans-serif;padding:2rem">'
        . 'Le site est momentanément indisponible. Réessayez dans un instant ou appelez le 06 55 28 48 68.</p>';
}

/* ------------------------------------------------------------------- pages */

/** Articles récents (le site reste affiché même si la base est indisponible). */
function safe_posts(string $lang, string $cat = '', int $limit = 60): array
{
    try {
        return posts_published($lang, $cat, $limit);
    } catch (Throwable $e) {
        error_log('[elbahiferti] blog : ' . $e->getMessage());
        return [];
    }
}

function lab_jsonld(): array
{
    $tel = array_values(array_filter(array_map(fn($k) => phone_intl(setting($k)) !== '' ? '+' . phone_intl(setting($k)) : '', ['phone1', 'phone2'])));
    return [
        '@context' => 'https://schema.org', '@type' => 'DiagnosticLab',
        'name' => 'ELBAHI FERTI — DIAG PMA', 'alternateName' => 'Laboratoire de fertilité ELBAHI FERTI',
        'description' => 'Laboratoire de fertilité — exploration du couple : spermogramme, spermocytogramme, spermoculture, TMS, test post-coïtal, bilan hormonal et consultation spécialisée.',
        'url' => canonical_url(''), 'logo' => canonical_url('assets/icon-512.png'), 'image' => canonical_url('assets/og-image.jpg'),
        'telephone' => $tel, 'email' => setting('email'),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => '11, Bd Ahmed Zabana (Rue Mascara), Sidi Yacine', 'postalCode' => '22000', 'addressLocality' => 'Sidi Bel Abbès', 'addressCountry' => 'DZ'],
        'availableTest' => array_map(fn($n) => ['@type' => 'MedicalTest', 'name' => $n], [
            'Spermogramme', 'Spermocytogramme', 'Spermoculture', 'Test de Migration et de Survie des spermatozoïdes (TMS)', 'Test Post-Coïtal (TPC)',
            'Bilan hormonal : FSH, LH, Œstradiol, AMH, Prolactine, Progestérone, TSH',
        ]),
    ];
}

function page_home(): void
{
    page([
        'title' => t('ELBAHI FERTI — DIAG PMA · Laboratoire de fertilité à Sidi Bel Abbès', 'ELBAHI FERTI — DIAG PMA · مختبر الخصوبة في سيدي بلعباس'),
        'desc' => t('Laboratoire d\'exploration de la fertilité du couple à Sidi Bel Abbès : spermogramme, spermocytogramme, spermoculture, TMS, test post-coïtal et bilan hormonal. Rendez-vous en ligne ou par WhatsApp.',
            'مختبر استكشاف خصوبة الزوجين في سيدي بلعباس: تحليل السائل المنوي، زرع السائل المنوي، TMS، اختبار ما بعد الجماع والتحاليل الهرمونية. احجزوا موعدكم عبر الموقع أو واتساب.'),
        'route' => '', 'nav' => 'home', 'jsonld' => lab_jsonld(),
        'preload' => ['assets/sym-bowl.webp', 'assets/sym-baby.webp'],
        'content' => render('home', ['posts' => safe_posts(current_lang(), '', 3)]),
    ]);
}

function page_analyses(): void
{
    page([
        'title' => t('Nos analyses de fertilité — ELBAHI FERTI', 'تحاليل الخصوبة — ELBAHI FERTI'),
        'desc' => t('Spermogramme, spermocytogramme, spermoculture, TMS, test post-coïtal, bilan hormonal (FSH, LH, AMH…) et consultation du couple : à quoi sert chaque analyse et comment s\'y préparer.',
            'تحليل السائل المنوي، تحليل الخلايا، الزرع، TMS، اختبار ما بعد الجماع، التحاليل الهرمونية واستشارة الزوجين: فائدة كل تحليل وطريقة التحضير له.'),
        'route' => 'analyses', 'nav' => 'analyses', 'scripts' => ['analyses'],
        'content' => render('analyses'),
        'data' => ['lang' => current_lang(), 'icons' => icons_for_js(['calendar-days', 'sunrise'])],
    ]);
}

function page_couples(): void
{
    page([
        'title' => t('Pour les couples : votre projet bébé, pas à pas — ELBAHI FERTI', 'للأزواج: مشروع طفلكم خطوة بخطوة — ELBAHI FERTI'),
        'desc' => t('Couples mariés qui souhaitent un enfant : quand consulter, le bilan du couple, les bons réflexes et notre accompagnement à Sidi Bel Abbès.',
            'للأزواج الراغبين في الإنجاب: متى تستشيرون، فحص الزوجين، العادات الصحية الجيدة ومرافقتنا في سيدي بلعباس.'),
        'route' => 'couples', 'nav' => 'couples',
        'content' => render('couples', ['posts' => safe_posts(current_lang(), '', 3)]),
    ]);
}

function page_blog(string $cat): void
{
    $cat = isset(POST_CATEGORIES[$cat]) ? $cat : '';
    $posts = safe_posts(current_lang(), $cat);
    page([
        'title' => t('Blog fertilité : conseils et explications — ELBAHI FERTI', 'مدونة الخصوبة: نصائح وشروحات — ELBAHI FERTI'),
        'desc' => t('Préparer un spermogramme, comprendre le bilan hormonal, savoir quand consulter : les articles du laboratoire ELBAHI FERTI.',
            'التحضير لتحليل السائل المنوي، فهم التحاليل الهرمونية، معرفة متى تستشيرون: مقالات مختبر ELBAHI FERTI.'),
        'route' => 'blog', 'nav' => 'blog', 'noindex' => $cat !== '',
        'content' => render('blog', ['posts' => $posts, 'cat' => $cat]),
    ]);
}

function page_article(string $slug): void
{
    $lang = current_lang();
    $p = null;
    try {
        $p = post_by_slug($lang, $slug);
    } catch (Throwable $e) {
        error_log('[elbahiferti] article : ' . $e->getMessage());
    }
    if (!$p) { page_not_found(); return; }
    $other = $lang === 'ar' ? 'fr' : 'ar';
    $twin = null;
    try { $twin = post_by_slug($other, $slug); } catch (Throwable $e) { $twin = null; }
    $cover = post_cover_url($p);
    $route = 'blog/' . $p['slug'];
    page([
        'title' => $p['title'] . ' — ELBAHI FERTI',
        'desc' => $p['excerpt'] !== '' ? $p['excerpt'] : md_plain($p['body'], 160),
        'route' => $route, 'nav' => 'blog', 'og_type' => 'article', 'og_title' => $p['title'],
        'og_image' => $cover !== '' ? site_origin() . $cover : null,
        'alt' => [$lang => url($route), $other => $twin ? url($route, $other) : url('blog', $other)],
        'no_alternates' => !$twin,
        'jsonld' => [
            '@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $p['title'], 'inLanguage' => $lang,
            'datePublished' => date('c', (int) $p['published']), 'dateModified' => date('c', (int) $p['updated']),
            'author' => ['@type' => 'Organization', 'name' => 'ELBAHI FERTI — DIAG PMA'],
            'publisher' => ['@type' => 'Organization', 'name' => 'ELBAHI FERTI — DIAG PMA', 'logo' => ['@type' => 'ImageObject', 'url' => canonical_url('assets/icon-512.png')]],
            'mainEntityOfPage' => canonical_url(($lang === 'ar' ? 'ar/' : '') . $route),
        ] + ($cover !== '' ? ['image' => site_origin() . $cover] : []),
        'scripts' => ['article'],
        'content' => render('article', ['post' => $p, 'cover' => $cover, 'related' => posts_related($p)]),
    ]);
}

function page_rdv(): void
{
    $pre = analyses_clean((string) ($_GET['a'] ?? ''));
    page([
        'title' => t('Prendre rendez-vous en ligne ou par WhatsApp — ELBAHI FERTI', 'حجز موعد عبر الموقع أو واتساب — ELBAHI FERTI'),
        'desc' => t('Choisissez vos analyses, recevez les consignes de préparation et envoyez votre demande de rendez-vous en ligne ou par WhatsApp.',
            'اختاروا تحاليلكم، اطّلعوا على تعليمات التحضير وأرسلوا طلب موعدكم عبر الموقع أو واتساب.'),
        'route' => 'rendez-vous', 'nav' => 'rdv', 'scripts' => ['shared', 'rdv'], 'nofab' => true,
        'content' => render('rdv', ['pre' => $pre]),
        'data' => [
            'lang' => current_lang(), 'api' => rel_url('api.php'), 'mirror' => is_mirror(), 'official' => 'https://' . EF_PRIMARY_HOST . '/',
            'wa' => phone_intl(setting('whatsapp')), 'catalog' => catalog_for_js(), 'home' => url(''),
            'icons' => icons_for_js(['file-text', 'calendar-days', 'droplets', 'clock', 'calendar-check', 'moon-star', 'sunrise', 'calendar', 'info', 'users', 'hand-heart', 'circle-help']),
        ],
    ]);
}

function page_contact(): void
{
    page([
        'title' => t('Contact et accès — ELBAHI FERTI, Sidi Bel Abbès', 'الاتصال والعنوان — ELBAHI FERTI، سيدي بلعباس'),
        'desc' => t('Adresse, téléphones, WhatsApp et plan d\'accès du laboratoire ELBAHI FERTI — DIAG PMA à Sidi Bel Abbès.',
            'عنوان مختبر ELBAHI FERTI — DIAG PMA في سيدي بلعباس، أرقام الهاتف، واتساب وخريطة الوصول.'),
        'route' => 'contact', 'nav' => 'contact',
        'content' => render('contact'),
    ]);
}

function page_privacy(): void
{
    page([
        'title' => t('Confidentialité et données personnelles — ELBAHI FERTI', 'الخصوصية والبيانات الشخصية — ELBAHI FERTI'),
        'desc' => t('Quelles informations le site ELBAHI FERTI enregistre, pourquoi, pendant combien de temps, et vos droits.',
            'ما هي المعلومات التي يحفظها موقع ELBAHI FERTI، ولماذا، ولأي مدة، وما هي حقوقكم.'),
        'route' => 'confidentialite', 'nav' => '',
        'content' => render('privacy'),
    ]);
}

/** Espace professionnel : connexion / inscription, nouveau mot de passe, ou tableau de bord. */
function page_pro(): void
{
    $state = 'auth';
    $pro = null;
    $resetTok = (string) ($_GET['reset'] ?? '');
    $resetOk = false;
    if (!is_mirror()) {
        try {
            if ($resetTok !== '') {
                $state = 'reset';
                $resetOk = pro_by_reset($resetTok) !== null;
            } elseif (!empty($_COOKIE[PRO_SESSION])) {
                pro_session_start();
                $pro = pro_user();
                if ($pro) {
                    $state = 'dash';
                    $_SESSION['pro']['seen'] = time();
                }
                session_write_close();
            }
        } catch (Throwable $e) {
            error_log('[elbahiferti] espace pro : ' . $e->getMessage());
            $state = 'down';
        }
    }
    header('Cache-Control: no-store');
    page([
        'title' => t('Espace professionnel — médecins et cliniques — ELBAHI FERTI', 'فضاء المهنيين — الأطباء والعيادات — ELBAHI FERTI'),
        'desc' => t('Médecins et cliniques : créez votre compte, adressez vos patients au laboratoire ELBAHI FERTI et suivez vos demandes en ligne.',
            'الأطباء والعيادات: أنشئوا حسابكم، وجّهوا مرضاكم إلى مختبر ELBAHI FERTI وتابعوا طلباتكم عبر الإنترنت.'),
        'route' => 'espace-pro', 'nav' => 'pro', 'nofab' => true, 'private' => true, 'noindex' => $state !== 'auth',
        'scripts' => $state === 'dash' ? ['shared', 'pro'] : ['pro'],
        'body_class' => 'page-pro',
        'content' => render('pro', ['state' => $state, 'pro' => $pro, 'resetTok' => $resetTok, 'resetOk' => $resetOk]),
        'data' => [
            'lang' => current_lang(), 'api' => rel_url('api.php'), 'state' => $state, 'mirror' => is_mirror(),
            'csrf' => $pro['csrf'] ?? '', 'reset' => $resetOk ? $resetTok : '', 'self' => url('espace-pro'),
            'pro' => $pro ? pro_public($pro) : null,
            'wa' => phone_intl(setting('whatsapp')), 'catalog' => catalog_for_js(),
            'address' => ['fr' => '11, Bd Ahmed Zabana (Rue Mascara), Sidi Yacine — 22000 Sidi Bel Abbès', 'ar' => '11، شارع أحمد زبانة (طريق معسكر)، سيدي ياسين — 22000 سيدي بلعباس'],
            'icons' => icons_for_js(['whatsapp', 'calendar-check', 'calendar', 'users', 'hand-heart', 'circle-help', 'file-text', 'calendar-days', 'droplets', 'clock', 'moon-star', 'sunrise', 'info']),
        ],
    ]);
}

function sitemap(): void
{
    $urls = [];
    foreach (EF_LANGS as $l) {
        foreach (['', 'analyses', 'couples', 'rendez-vous', 'blog', 'contact', 'espace-pro', 'confidentialite'] as $r) {
            $urls[] = canonical_url(($l === 'ar' ? 'ar/' : '') . $r);
        }
        foreach (safe_posts($l, '', 500) as $p) $urls[] = canonical_url(($l === 'ar' ? 'ar/' : '') . 'blog/' . $p['slug']);
    }
    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) echo '  <url><loc>' . e($u) . "</loc></url>\n";
    echo "</urlset>\n";
}
