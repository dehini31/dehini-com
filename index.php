<?php
/**
 * dehini.com — toutes les pages du site (rendu serveur) et l'API publique des formulaires.
 * Les autres plateformes du domaine (/impact/, /studioma/, /maillage/…) ne passent jamais par ici :
 * le .htaccess racine n'envoie vers ce fichier que les adresses du site lui-même.
 *
 * Contenu : site/lib/content.php (stratégie, expertises, secteurs, études de cas), data.json (parcours,
 * liens, photo — modifié depuis /admin), base SQLite ~/dehini-data/site.sqlite (demandes, diagnostics,
 * articles, réglages).
 */
declare(strict_types=1);

if (!headers_sent() && !ini_get('zlib.output_compression')) @ini_set('zlib.output_compression', '1');
require __DIR__ . '/site/lib/app.php';

$path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = rawurldecode($path);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// HTTPS obligatoire pour les pages du site (les autres plateformes gèrent leur propre accès).
if (DH_FORCE_HTTPS && !is_https() && in_array($method, ['GET', 'HEAD'], true) && preg_match('~^https://~', DH_SITE_URL)) {
    header('Location: ' . rtrim(DH_SITE_URL, '/') . (string) ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

// Adresses canoniques : sans barre finale, sans index.html / index.php.
if (preg_match('~^/index\.(html?|php)$~', $path)) redirect301('/');
if ($path !== '/' && substr($path, -1) === '/' && $method === 'GET') redirect301(rtrim($path, '/'));

$route = trim($path, '/');
$seg = $route === '' ? [] : explode('/', $route);

// Langue : le français n'a pas de préfixe ; /en/ et /ar/ n'existent que si la langue est publiée.
if ($seg && in_array($seg[0], ['en', 'ar'], true)) {
    if (!in_array($seg[0], DH_LANGS, true)) { page_not_found(); exit; }
    current_lang(array_shift($seg));
    // Page pas encore traduite : version française (302, la traduction pourra venir plus tard).
    if (!in_array(implode('/', $seg), DH_I18N_ROUTES, true) && $method === 'GET') {
        header('Location: /' . implode('/', $seg), true, 302);
        exit;
    }
}

try {
    route($seg, $method);
} catch (Throwable $e) {
    error_log('[dehini] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        if (($seg[0] ?? '') === 'api') json_out(['error' => 'Une erreur est survenue. Réessayez dans un instant ou écrivez-moi sur WhatsApp.'], 500);
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Erreur — dehini.com</title>'
        . '<body style="font-family:system-ui;padding:40px;max-width:640px;margin:auto"><h1>Un problème est survenu</h1><p>La page n\'a pas pu s\'afficher. Réessayez dans un instant, ou contactez-moi : '
        . '<a href="mailto:' . e(contact_email()) . '">' . e(contact_email()) . '</a>.</p><p><a href="/">Retour à l\'accueil</a></p></body></html>';
}

function redirect301(string $to): void
{
    $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
    header('Location: ' . $to . ($qs !== '' ? '?' . $qs : ''), true, 301);
    exit;
}

function route(array $seg, string $method): void
{
    $a = $seg[0] ?? '';
    $b = $seg[1] ?? null;
    if (count($seg) > 2) { page_not_found(); return; }

    switch ($a) {
        case '':
            if ($b === null) { page_home(); return; }
            break;
        case 'approche':
            if ($b === null) { page_static('approche'); return; }
            break;
        case 'services':
            if ($b === null) { page_services(); return; }
            if (isset(services()[$b])) { page_service($b); return; }
            break;
        case 'secteurs':
            if ($b === null) { page_secteurs(); return; }
            if (isset(secteurs()[$b])) { page_secteur($b); return; }
            break;
        case 'realisations':
            if ($b === null) { page_realisations(); return; }
            if (isset(cases()[$b])) { page_case($b); return; }
            break;
        case 'a-propos':
            if ($b === null) { page_about(); return; }
            break;
        case 'insights':
            if ($b === null) { page_insights(); return; }
            if (preg_match('/^[a-z0-9-]{1,90}$/', $b)) { page_article($b); return; }
            break;
        case 'diagnostic':
            if ($b === null) { page_diagnostic($method); return; }
            break;
        case 'contact':
            if ($b === null) { page_contact($method); return; }
            break;
        case 'prochaine-etape':
            if ($b === null) { page_next(); return; }
            break;
        case 'merci':
            if ($b === null) { page_thanks(); return; }
            break;
        case 'confidentialite':
            if ($b === null) { page_static('privacy'); return; }
            break;
        case 'sitemap.xml':
            if ($b === null) {
                header('Content-Type: application/xml; charset=utf-8');
                header('Cache-Control: public, max-age=3600');
                echo sitemap_xml();
                return;
            }
            break;
        case 'api':
            api($b ?? '', $method);
            return;
    }
    page_not_found();
}

/* ========================================================================= pages */

function page_home(): void
{
    page([
        'title' => 'Mohammed Dehini — Marketing, projets et approche',
        'desc' => 'Graphiste à mes débuts, marketeur par expérience, entrepreneur par conviction : depuis 2017, identité de marques, campagnes et plateformes digitales, depuis Oran.',
        'route' => '', 'body_class' => 'home', 'track' => 'home', 'no_foot_cta' => true,
        'content' => view('home'),
    ]);
}

/** Pages sans données variables : approche, confidentialité. */
function page_static(string $tpl): void
{
    $meta = [
        'approche' => ['Mon approche en six étapes — de l\'analyse à l\'optimisation', 'Comprendre, positionner, sensibiliser, construire, développer, optimiser : une méthode de conseil en stratégie marketing et transformation digitale pour les entreprises.', 'approche', [['Approche', 'approche']]],
        'privacy' => ['Politique de confidentialité — dehini.com', 'Données collectées par les formulaires et le diagnostic de dehini.com, finalités, durées de conservation, mesure d\'audience et vos droits.', 'confidentialite', [['Confidentialité', 'confidentialite']]],
    ][$tpl];
    $mock = $tpl === 'approche';   // la page Approche a sa propre « prochaine étape » et sa démonstration
    page(['title' => $meta[0], 'desc' => $meta[1], 'route' => $meta[2], 'crumbs' => $meta[3], 'content' => view($tpl), 'scripts' => $mock ? ['approche.js'] : [], 'no_foot_cta' => $mock]);
}

function page_services(): void
{
    $nodes = [];
    foreach (services() as $slug => $s) $nodes[] = service_jsonld($slug, $s);
    page([
        'title' => 'Solutions — stratégie, écosystème digital, acquisition, IA',
        'desc' => 'Quatre domaines d\'intervention selon votre objectif : clarifier ce qui vous distingue, être trouvé, attirer de nouveaux clients, réduire les tâches répétitives.',
        'route' => 'services', 'crumbs' => [['Solutions', 'services']], 'jsonld' => $nodes, 'no_foot_cta' => true,
        'content' => view('services'),
    ]);
}

function service_jsonld(string $slug, array $s): array
{
    return [
        '@type' => 'Service', '@id' => abs_url('/services/' . $slug . '#service'), 'name' => $s['name'], 'serviceType' => strip_tags(str_replace('*', '', $s['h1'])),
        'description' => $s['desc'], 'url' => abs_url('/services/' . $slug), 'provider' => ['@id' => abs_url('/#service')],
        'areaServed' => ['@type' => 'Country', 'name' => 'Algérie'],
        'hasOfferCatalog' => ['@type' => 'OfferCatalog', 'name' => $s['name'], 'itemListElement' => array_map(fn($i) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $i[0]]], $s['items'])],
    ];
}

function page_service(string $slug): void
{
    $s = services()[$slug];
    page([
        'title' => $s['seo_title'] . ' | Mohammed Dehini',
        'desc' => $s['desc'], 'route' => 'services/' . $slug, 'track' => 'service:' . $slug,
        'crumbs' => [['Solutions', 'services'], [$s['name'], 'services/' . $slug]],
        'jsonld' => [service_jsonld($slug, $s)],
        'content' => view('service', ['slug' => $slug, 's' => $s]),
    ]);
}

function page_secteurs(): void
{
    page([
        'title' => 'Secteurs accompagnés — immobilier, industrie, commerce, santé',
        'desc' => 'Stratégie marketing et digitale adaptée à votre secteur : promotion immobilière, industrie et B2B, commerce et distribution, santé et laboratoires.',
        'route' => 'secteurs', 'crumbs' => [['Secteurs', 'secteurs']],
        'content' => view('secteurs'),
    ]);
}

function page_secteur(string $slug): void
{
    $s = secteurs()[$slug];
    page([
        'title' => $s['seo_title'] . ' | Mohammed Dehini',
        'desc' => $s['desc'], 'route' => 'secteurs/' . $slug, 'track' => 'sector:' . $slug,
        'crumbs' => [['Secteurs', 'secteurs'], [$s['name'], 'secteurs/' . $slug]],
        'content' => view('secteur', ['slug' => $slug, 's' => $s]),
    ]);
}

function page_realisations(): void
{
    $p = profile();
    page([
        'title' => 'Mes projets et études de cas — marques, plateformes, missions',
        'desc' => 'Études de cas : YINVESTI, Rotinia, Swanbida, BUILD PROM, TWO-B Textile, Dowaya Manager et plateformes en ligne (Studioma, Maillage, Défi Impact, ELBAHI FERTI).',
        'route' => 'realisations', 'crumbs' => [['Mes projets', 'realisations']], 'no_foot_cta' => true,
        'content' => view('realisations', ['projects' => $p['projects'], 'lancer' => $p['lancer']]),
        'scripts' => ['realisations.js'],
        'csp' => ['script' => ['https://cdn.jsdelivr.net'], 'connect' => ['https://cdn.jsdelivr.net'], 'worker' => ['https://cdn.jsdelivr.net'], 'font' => ['data:', 'blob:', 'https://cdn.jsdelivr.net']],
    ]);
}

function page_case(string $slug): void
{
    $c = cases()[$slug];
    $type = case_types()[$c['type']][0];
    page([
        'title' => $c['name'] . ' — ' . $c['title'],
        'desc' => $c['summary'], 'route' => 'realisations/' . $slug, 'track' => 'case:' . $slug,
        'crumbs' => [['Mes projets', 'realisations'], [$c['name'], 'realisations/' . $slug]],
        'og_image' => $c['image'] && empty($c['image']['portrait']) ? asset('img/' . $c['image']['base'] . '-1200.webp') : '',
        'jsonld' => [[
            '@type' => 'CreativeWork', '@id' => abs_url('/realisations/' . $slug . '#case'), 'name' => $c['name'] . ' — ' . $c['title'],
            'description' => $c['summary'], 'genre' => $type, 'author' => ['@id' => abs_url('/#person')], 'inLanguage' => 'fr',
        ]],
        'content' => view('case', ['slug' => $slug, 'c' => $c, 'type' => $type]),
    ]);
}

function page_about(): void
{
    page([
        'title' => 'À propos — Mohammed Dehini, consultant marketing et digital',
        'desc' => 'Parcours de Mohammed Dehini : design, communication, direction marketing, marques e-commerce et plateformes SaaS. Plus de ' . years_xp() . ' ans au service de la croissance des entreprises.',
        'route' => 'a-propos', 'crumbs' => [['À propos', 'a-propos']], 'page_type' => 'AboutPage',
        'content' => view('about', ['p' => profile()]),
    ]);
}

function page_insights(): void
{
    $cat = (string) ($_GET['categorie'] ?? '');
    $cat = isset(POST_CATEGORIES[$cat]) ? $cat : '';
    $posts = [];
    $dbOk = true;
    try {
        $posts = posts_published($cat);
    } catch (Throwable $e) {
        $dbOk = false;
        error_log('[dehini] insights : ' . $e->getMessage());
    }
    page([
        'title' => 'Insights — visibilité digitale, positionnement, marketing B2B et B2C',
        'desc' => 'Analyses et contenus éducatifs sur la visibilité digitale, le positionnement des marques, la compétitivité des PME, l\'acquisition de clients, l\'IA et la transformation digitale.',
        'route' => 'insights', 'crumbs' => [['Insights', 'insights']], 'page_type' => 'CollectionPage',
        'noindex' => $cat !== '',
        'content' => view('insights', ['posts' => $posts, 'cat' => $cat, 'dbOk' => $dbOk]),
    ]);
}

function page_article(string $slug): void
{
    $p = post_by_slug($slug);
    if (!$p) { page_not_found(); return; }
    $desc = post_excerpt($p, 160);
    $img = $p['cover'] !== '' ? abs_url($p['cover']) : abs_url('/site/assets/img/og-default.jpg');
    page([
        'title' => $p['title'] . ' — Insights',
        'desc' => $desc, 'route' => 'insights/' . $p['slug'], 'og_type' => 'article',
        'og_image' => $p['cover'],
        'crumbs' => [['Insights', 'insights'], [$p['title'], 'insights/' . $p['slug']]],
        'jsonld' => [[
            '@type' => 'Article', '@id' => abs_url('/insights/' . $p['slug'] . '#article'), 'headline' => mb_substr($p['title'], 0, 110),
            'description' => $desc, 'image' => $img, 'datePublished' => date('c', (int) $p['published']), 'dateModified' => date('c', (int) $p['updated']),
            'author' => ['@id' => abs_url('/#person')], 'publisher' => ['@id' => abs_url('/#service')], 'inLanguage' => 'fr',
            'mainEntityOfPage' => abs_url('/insights/' . $p['slug']),
            'articleSection' => POST_CATEGORIES[$p['category']] ?? 'Insights',
        ]],
        'content' => view('article', ['post' => $p, 'related' => posts_related($p)]),
    ]);
}

/**
 * Diagnostic : parcours interactif (JS) ou formulaire classique (sans JS). POST step=answers → résultat ;
 * POST step=lead → coordonnées → /merci.
 */
function page_diagnostic(string $method): void
{
    $vars = ['result' => null, 'errors' => [], 'values' => [], 'lead_errors' => [], 'notice' => ''];
    if ($method === 'POST') {
        $in = $_POST;
        if (!empty($in['website'])) { header('Location: /merci?type=diagnostic', true, 303); exit; } // piège à robots
        if (!same_origin()) { $vars['notice'] = 'Envoi refusé. Rechargez la page et réessayez.'; }
        elseif (($in['step'] ?? '') === 'lead') {
            $diag = diag_by_token((string) ($in['diag'] ?? ''));
            if (!$diag) {
                $vars['notice'] = 'Votre diagnostic a expiré : refaites-le en quelques minutes.';
            } else {
                $res = lead_submit('diagnostic', $in, $diag);
                if ($res['ok']) { header('Location: /merci?type=diagnostic', true, 303); exit; }
                $vars['lead_errors'] = $res['errors'];
                $vars['notice'] = $res['message'];
                $vars['values'] = $in;
                $vars['result'] = diag_result_from_row($diag);
            }
        } else {
            $res = diag_submit($in);
            if ($res['ok']) $vars['result'] = $res['result'];
            else { $vars['notice'] = $res['message']; $vars['values'] = $in; }
        }
        if ($vars['notice'] !== '' || $vars['lead_errors']) http_response_code(422);
    }
    page([
        'title' => 'Diagnostic de maturité digitale gratuit — 8 dimensions, résultat immédiat',
        'desc' => 'Évaluez en quelques minutes la maturité digitale de votre entreprise : positionnement, notoriété, site web, réseaux sociaux, contenu, acquisition, mesure et automatisation.',
        'route' => 'diagnostic', 'crumbs' => [['Diagnostic', 'diagnostic']],
        // Résultat affiché : événement « diagnostic terminé » (même identifiant que l'événement serveur Meta).
        'track' => $vars['result'] && ($_POST['step'] ?? '') !== 'lead' ? 'diagnostic_complete' : 'diagnostic',
        'event_id' => preg_match('/^[A-Za-z0-9._-]{8,64}$/', (string) ($_POST['event_id'] ?? '')) ? (string) $_POST['event_id'] : '',
        'noindex' => $method === 'POST', 'body_class' => 'is-diagnostic',
        'content' => view('diagnostic', $vars),
        'scripts' => ['diagnostic.js', 'forms.js'],
    ]);
}

function page_contact(string $method): void
{
    $vars = ['errors' => [], 'values' => [], 'notice' => ''];
    if ($method === 'POST') {
        $in = $_POST;
        if (!empty($in['website'])) { header('Location: /merci?type=contact', true, 303); exit; }
        if (!same_origin()) $res = ['ok' => false, 'errors' => [], 'message' => 'Envoi refusé. Rechargez la page et réessayez.'];
        else $res = lead_submit('contact', $in, null);
        if ($res['ok']) { header('Location: /merci?type=contact', true, 303); exit; }
        http_response_code(422);
        $vars = ['errors' => $res['errors'], 'values' => $in, 'notice' => $res['message']];
    }
    $need = (string) ($_GET['besoin'] ?? '');
    if (!$vars['values'] && isset(lead_needs()[$need])) $vars['values'] = ['needs' => [$need]];
    // Situation choisie sur l'accueil (« Par où commencer ? ») : rappel en tête de page et besoins présélectionnés.
    $sit = (string) ($_GET['situation'] ?? '');
    $vars['situation'] = isset(situations()[$sit]) ? $sit : '';
    if (!$vars['values'] && $vars['situation'] !== '') {
        $s = situations()[$sit];
        $vars['values'] = ['needs' => [$s['need']], 'goals' => $s['goal'] !== '' ? [$s['goal']] : []];
    }
    page([
        'title' => 'Demande de collaboration — parlons de votre projet',
        'desc' => 'Présentez votre entreprise, vos besoins et vos objectifs : je vous réponds avec une première analyse et une proposition personnalisée. WhatsApp et rendez-vous disponibles.',
        'route' => 'contact', 'crumbs' => [['Contact', 'contact']], 'track' => 'contact', 'noindex' => $method === 'POST',
        'page_type' => 'ContactPage', 'no_foot_cta' => true,
        'content' => view('contact', $vars),
        'scripts' => ['forms.js'],
    ]);
}

/** Prochaine étape : projet défini (contact) ou priorités à définir (diagnostic). */
function page_next(): void
{
    page([
        'title' => 'Prochaine étape — décrire votre projet ou faire le diagnostic',
        'desc' => 'Vous savez ce dont vous avez besoin, ou pas encore : décrivez votre projet, faites le diagnostic gratuit ou écrivez sur WhatsApp. Réponse sous deux jours ouvrés.',
        'route' => 'prochaine-etape', 'crumbs' => [['Prochaine étape', 'prochaine-etape']], 'track' => 'next_step', 'no_foot_cta' => true,
        'content' => view('next'),
    ]);
}

function page_thanks(): void
{
    $type = ($_GET['type'] ?? '') === 'diagnostic' ? 'diagnostic' : 'contact';
    page([
        'title' => 'Merci, votre demande est bien reçue',
        'desc' => 'Confirmation de votre demande.', 'route' => 'merci', 'noindex' => true, 'private' => true,
        'track' => 'thanks:' . $type, 'no_foot_cta' => true,
        'content' => view('thanks', ['type' => $type]),
    ]);
}

/* ===================================================================== traitements */

/** Calcule et enregistre un diagnostic. */
function diag_submit(array $in): array
{
    if (!form_token_ok((string) ($in['t'] ?? ''), 5)) {
        return ['ok' => false, 'message' => 'Le formulaire a expiré ou a été envoyé trop vite : rechargez la page et réessayez.'];
    }
    [$answers, $scores, $global, $missing] = diag_score(is_array($in['answers'] ?? null) ? $in['answers'] : $in);
    if ($missing > 0) return ['ok' => false, 'message' => 'Répondez à toutes les questions pour obtenir votre résultat (' . $missing . ' sans réponse).'];
    if (!rate_ok('diag:' . ip_hash(), 30, 3600)) return ['ok' => false, 'message' => 'Trop de diagnostics envoyés depuis cette connexion. Réessayez dans une heure.'];
    $profile = diag_profile_clean(is_array($in['profile'] ?? null) ? $in['profile'] : $in);
    $attr = lead_attribution(is_array($in['attr'] ?? null) ? $in['attr'] : $in);
    [$id, $tok] = diag_save($profile, $answers, $scores, $global, $attr);
    meta_capi('DiagnosticComplete', (string) ($in['event_id'] ?? ''), $attr['page'] ?: '/diagnostic', ['content_category' => 'diagnostic', 'value_score' => $global], !empty($in['consent_ads']));
    return ['ok' => true, 'result' => ['token' => $tok, 'scores' => $scores, 'score' => $global, 'profile' => $profile]];
}

function diag_result_from_row(array $row): array
{
    return ['token' => $row['token'], 'scores' => json_decode((string) $row['scores'], true) ?: [], 'score' => (int) $row['score'],
        'profile' => ['sector' => $row['sector'], 'size' => $row['size'], 'target' => $row['target']]];
}

/** Valide et enregistre une demande (contact ou diagnostic). */
function lead_submit(string $kind, array $in, ?array $diag): array
{
    if (!form_token_ok((string) ($in['t'] ?? ''), 3)) {
        return ['ok' => false, 'errors' => [], 'message' => 'Le formulaire a expiré ou a été envoyé trop vite : patientez quelques secondes et renvoyez-le.'];
    }
    if ($diag) {
        // Le profil du diagnostic complète la demande.
        foreach (['sector', 'size', 'target'] as $k) if (empty($in[$k])) $in[$k] = $diag[$k];
    }
    [$d, $err] = lead_input($in, $kind);
    if ($err) return ['ok' => false, 'errors' => $err, 'message' => 'Merci de corriger les champs signalés.'];
    if (!rate_ok('lead:' . ip_hash(), 6, 3600)) {
        return ['ok' => false, 'errors' => [], 'message' => 'Plusieurs demandes ont déjà été envoyées depuis cette connexion. Réessayez plus tard ou écrivez-moi sur WhatsApp.'];
    }
    $attr = lead_attribution(is_array($in['attr'] ?? null) ? $in['attr'] : $in);
    $lead = lead_create($kind, $d, $attr, $diag);
    if (empty($lead['duplicate'])) {
        meta_capi('Lead', (string) ($in['event_id'] ?? ''), $attr['page'] ?: '/' . $kind, ['content_category' => $kind], !empty($in['consent_ads']));
    }
    return ['ok' => true, 'ref' => $lead['ref'], 'errors' => []];
}

/* =========================================================================== API */

function api(string $action, string $method): void
{
    if ($method !== 'POST') json_out(['error' => 'Méthode non autorisée.'], 405);
    if (!same_origin_json()) json_out(['error' => 'Requête refusée.'], 403);
    $in = input_json();
    switch ($action) {
        case 'diagnostic': {
            $res = diag_submit($in);
            if (!$res['ok']) json_out(['error' => $res['message']], 422);
            $r = $res['result'];
            json_out(['ok' => true, 'token' => $r['token'], 'score' => $r['score'], 'scores' => $r['scores'],
                'level' => diag_level($r['score'])[1], 'priorities' => diag_priorities($r['scores'])]);
        }
        case 'lead': {
            $kind = ($in['kind'] ?? '') === 'diagnostic' ? 'diagnostic' : 'contact';
            if (!empty($in['website'])) json_out(['ok' => true, 'ref' => 'MD-' . strtoupper(substr(token(4), 0, 6))]); // piège à robots : rien n'est enregistré
            $diag = null;
            if ($kind === 'diagnostic') {
                $diag = diag_by_token((string) ($in['diag'] ?? ''));
                if (!$diag) json_out(['error' => 'Votre diagnostic a expiré : refaites-le en quelques minutes.'], 422);
            }
            $res = lead_submit($kind, $in, $diag);
            if (!$res['ok']) json_out(['error' => $res['message'], 'fields' => (object) $res['errors']], 422);
            json_out(['ok' => true, 'ref' => $res['ref']]);
        }
    }
    json_out(['error' => 'Action inconnue.'], 404);
}
