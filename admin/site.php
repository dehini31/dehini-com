<?php
/**
 * Actions de l'admin pour le site dehini.com 2027 (chargé par admin/api.php quand site/ est déployé).
 * Toutes exigent la session admin ; toutes les écritures exigent aussi le jeton CSRF.
 *
 *   GET  site_overview                      -> chiffres clés (demandes, diagnostics), état de la configuration
 *   GET  leads     ?status=&kind=&q=         -> demandes (500 plus récentes au plus)
 *   GET  lead      ?id=                      -> une demande, son historique et son diagnostic
 *   POST lead_update {id, status?, notes?, csrf}
 *   POST lead_delete {id, csrf}              -> suppression définitive (droit à l'effacement)
 *   GET  leads_csv                           -> export CSV (tableur)
 *   GET  diagnostics                         -> statistiques des diagnostics (anonymes)
 *   GET  posts / post ?id=                   -> articles (Insights)
 *   POST post_save {id?, title, slug, category, excerpt, body, cover, cover_alt, status, published, csrf}
 *   POST post_delete {id, csrf}
 *   GET  settings                            -> réglages du site (jamais de secret : le jeton Meta est seulement signalé)
 *   POST settings_save {values: {k: v}, csrf}
 */
declare(strict_types=1);

/** Traite une action du site ; renvoie false si l'action n'existe pas ici. */
function site_admin_action(string $action): bool
{
    $get = ['site_overview', 'leads', 'lead', 'leads_csv', 'diagnostics', 'posts', 'post', 'settings', 'i18n'];
    $post = ['lead_update', 'lead_delete', 'post_save', 'post_delete', 'settings_save', 'i18n_save'];
    if (!in_array($action, $get, true) && !in_array($action, $post, true)) return false;
    require_auth();
    $body = [];
    if (in_array($action, $post, true)) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Méthode non autorisée.', 405);
        $body = adm_input();
        require_csrf_token((string) ($body['csrf'] ?? ''));
    }
    try {
        $fn = 'sa_' . $action;
        $fn($body);
    } catch (Throwable $e) {
        error_log('[dehini admin] ' . $action . ' : ' . $e->getMessage());
        fail('Erreur serveur : ' . $e->getMessage(), 500);
    }
    return true;
}

function sa_int($v): int { return max(0, (int) $v); }

function sa_site_overview(array $b): void
{
    $pdo = db();
    $since = time() - 30 * 86400;
    $count = fn(string $sql, array $p = []) => (function () use ($pdo, $sql, $p) { $s = $pdo->prepare($sql); $s->execute($p); return (int) $s->fetchColumn(); })();
    ok([
        'version' => DH_VERSION,
        'leads_new' => $count("SELECT COUNT(*) FROM leads WHERE status = 'new'"),
        'leads_30' => $count('SELECT COUNT(*) FROM leads WHERE created >= ? AND status <> \'spam\'', [$since]),
        'diag_30' => $count('SELECT COUNT(*) FROM diagnostics WHERE created >= ?', [$since]),
        'diag_30_leads' => $count('SELECT COUNT(*) FROM diagnostics WHERE created >= ? AND lead_id IS NOT NULL', [$since]),
        'posts_published' => $count("SELECT COUNT(*) FROM posts WHERE status = 'published'"),
        'tracking' => [
            'gtm' => setting('gtm_id') !== '', 'ga4' => setting('ga4_id') !== '', 'pixel' => setting('meta_pixel_id') !== '',
            'capi' => meta_token() !== '', 'gsc' => setting('gsc_verification') !== '',
        ],
        'mail' => setting('notify_email') !== '' ? setting('notify_email') : contact_email(),
    ]);
}

function sa_leads(array $b): void
{
    $where = [];
    $p = [];
    $st = (string) ($_GET['status'] ?? '');
    if ($st === 'open') $where[] = "status IN ('new', 'contacted', 'qualified', 'proposal')";
    elseif (isset(lead_statuses()[$st])) { $where[] = 'status = ?'; $p[] = $st; }
    else $where[] = "status <> 'spam'";
    $kind = (string) ($_GET['kind'] ?? '');
    if (in_array($kind, ['contact', 'diagnostic'], true)) { $where[] = 'kind = ?'; $p[] = $kind; }
    $q = one_line($_GET['q'] ?? '', 80);
    if ($q !== '') {
        $where[] = '(name LIKE ? OR company LIKE ? OR email LIKE ? OR phone LIKE ? OR ref LIKE ? OR message LIKE ?)';
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
        array_push($p, $like, $like, $like, $like, $like, $like);
    }
    $sql = 'SELECT * FROM leads WHERE ' . implode(' AND ', $where) . ' ORDER BY created DESC LIMIT 500';
    $sql = str_replace('LIKE ?', "LIKE ? ESCAPE '\\'", $sql);
    $s = db()->prepare($sql);
    $s->execute($p);
    $rows = array_map('lead_public', $s->fetchAll());
    ok(['leads' => $rows, 'statuses' => lead_statuses()]);
}

function sa_lead(array $b): void
{
    $l = lead_row(sa_int($_GET['id'] ?? 0));
    if (!$l) fail('Demande introuvable.', 404);
    $log = db()->prepare('SELECT at, action, detail FROM lead_log WHERE lead_id = ? ORDER BY at DESC, id DESC');
    $log->execute([(int) $l['id']]);
    $diag = null;
    if ($l['diag_id']) {
        $s = db()->prepare('SELECT * FROM diagnostics WHERE id = ?');
        $s->execute([(int) $l['diag_id']]);
        if ($r = $s->fetch()) {
            $scores = json_decode((string) $r['scores'], true) ?: [];
            $dims = [];
            foreach (diag_dimensions() as $k => [$label]) $dims[] = ['label' => $label, 'score' => (int) ($scores[$k] ?? 0)];
            $diag = ['score' => (int) $r['score'], 'level' => diag_level((int) $r['score'])[1], 'dims' => $dims,
                'priorities' => array_map(fn($k) => diag_dimensions()[$k][0] ?? $k, diag_priorities($scores))];
        }
    }
    ok(['lead' => lead_public($l), 'log' => $log->fetchAll(), 'diag' => $diag, 'statuses' => lead_statuses()]);
}

function sa_lead_update(array $b): void
{
    $id = sa_int($b['id'] ?? 0);
    $l = lead_row($id);
    if (!$l) fail('Demande introuvable.', 404);
    $sets = [];
    $p = [];
    if (array_key_exists('status', $b)) {
        $st = (string) $b['status'];
        if (!isset(lead_statuses()[$st])) fail('Statut inconnu.');
        if ($st !== $l['status']) {
            $sets[] = 'status = ?'; $p[] = $st;
            lead_log($id, 'status', lead_statuses()[$l['status']] . ' → ' . lead_statuses()[$st]);
        }
    }
    if (array_key_exists('notes', $b)) {
        $notes = str_clean($b['notes'], 5000);
        if ($notes !== $l['notes']) { $sets[] = 'notes = ?'; $p[] = $notes; lead_log($id, 'notes', 'Notes modifiées'); }
    }
    if ($sets) {
        $sets[] = 'updated = ?'; $p[] = time(); $p[] = $id;
        db()->prepare('UPDATE leads SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($p);
    }
    ok(['lead' => lead_public(lead_row($id))]);
}

function sa_lead_delete(array $b): void
{
    $id = sa_int($b['id'] ?? 0);
    $pdo = db();
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM lead_log WHERE lead_id = ?')->execute([$id]);
    // Le diagnostic lié redevient anonyme (il est supprimé avec les autres au bout de deux ans).
    $pdo->prepare('UPDATE diagnostics SET lead_id = NULL WHERE lead_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM leads WHERE id = ?')->execute([$id]);
    $pdo->commit();
    ok();
}

function sa_leads_csv(array $b): void
{
    $rows = db()->query('SELECT * FROM leads ORDER BY created DESC')->fetchAll();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="demandes-dehini-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM : accents corrects dans Excel
    $cols = ['ref', 'created', 'kind', 'status', 'name', 'company', 'role', 'email', 'phone', 'sector', 'size', 'target', 'needs', 'goals',
        'digital', 'timeline', 'contact_pref', 'message', 'score', 'source', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term',
        'utm_content', 'landing', 'referrer', 'page', 'notes'];
    fputcsv($out, $cols, ';');
    foreach ($rows as $r) {
        $pub = lead_public($r);
        $line = [];
        foreach ($cols as $c) {
            $v = $c === 'created' ? date('Y-m-d H:i', (int) $r['created'])
                : ($c === 'status' ? $pub['labels']['status'] : (string) ($r[$c] ?? ''));
            // Injection de formules dans un tableur : une cellule ne commence jamais par = + - @.
            if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) $v = "'" . $v;
            $line[] = $v;
        }
        fputcsv($out, $line, ';');
    }
    fclose($out);
    exit;
}

function sa_diagnostics(array $b): void
{
    $pdo = db();
    $rows = $pdo->query('SELECT score, scores, sector, size, source, lead_id, created FROM diagnostics ORDER BY created DESC LIMIT 5000')->fetchAll();
    $dims = diag_dimensions();
    $sum = array_fill_keys(array_keys($dims), 0);
    $bySector = $bySource = $byLevel = [];
    $total = 0;
    $withLead = 0;
    foreach ($rows as $r) {
        $total += (int) $r['score'];
        if ($r['lead_id']) $withLead++;
        $sc = json_decode((string) $r['scores'], true) ?: [];
        foreach ($sum as $k => $_) $sum[$k] += (int) ($sc[$k] ?? 0);
        $sec = diag_profile_fields()['sector'][1][$r['sector']] ?? 'Non précisé';
        $bySector[$sec] = ($bySector[$sec] ?? 0) + 1;
        $src = $r['source'] !== '' ? $r['source'] : 'Direct';
        $bySource[$src] = ($bySource[$src] ?? 0) + 1;
        $lv = diag_level((int) $r['score'])[1];
        $byLevel[$lv] = ($byLevel[$lv] ?? 0) + 1;
    }
    $n = count($rows);
    $avgDims = [];
    foreach ($dims as $k => [$label]) $avgDims[] = ['label' => $label, 'avg' => $n ? (int) round($sum[$k] / $n) : 0];
    arsort($bySector);
    arsort($bySource);
    $recent = array_map(fn($r) => ['created' => (int) $r['created'], 'score' => (int) $r['score'], 'sector' => diag_profile_fields()['sector'][1][$r['sector']] ?? '', 'lead' => (bool) $r['lead_id'], 'source' => $r['source']], array_slice($rows, 0, 50));
    ok(['count' => $n, 'avg' => $n ? (int) round($total / $n) : 0, 'with_lead' => $withLead, 'dims' => $avgDims,
        'by_sector' => $bySector, 'by_source' => array_slice($bySource, 0, 12, true), 'by_level' => $byLevel, 'recent' => $recent]);
}

function sa_posts(array $b): void
{
    $rows = db()->query("SELECT id, slug, title, category, status, published, updated FROM posts WHERE lang = 'fr' ORDER BY COALESCE(published, updated) DESC")->fetchAll();
    ok(['posts' => $rows, 'categories' => POST_CATEGORIES]);
}

function sa_post(array $b): void
{
    $s = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $s->execute([sa_int($_GET['id'] ?? 0)]);
    $p = $s->fetch();
    if (!$p) fail('Article introuvable.', 404);
    $p['published_date'] = $p['published'] ? date('Y-m-d', (int) $p['published']) : '';
    ok(['post' => $p, 'url' => url('insights/' . $p['slug'])]);
}

function sa_post_save(array $b): void
{
    $id = sa_int($b['id'] ?? 0) ?: null;
    [$p, $err] = post_save($id, $b);
    if ($err) { http_response_code(422); echo json_encode(['error' => reset($err), 'errors' => $err]); exit; }
    ok(['post' => $p, 'url' => url('insights/' . $p['slug'])]);
}

function sa_post_delete(array $b): void
{
    db()->prepare('DELETE FROM posts WHERE id = ?')->execute([sa_int($b['id'] ?? 0)]);
    ok();
}

function sa_settings(array $b): void
{
    ok(['values' => settings_all(true), 'capi_token' => meta_token() !== '', 'data_dir' => DH_DATA_DIR]);
}

function sa_settings_save(array $b): void
{
    $vals = is_array($b['values'] ?? null) ? $b['values'] : [];
    $errors = [];
    $clean = [];
    foreach (SITE_SETTINGS as $k => $_) {
        if (!array_key_exists($k, $vals)) continue;
        [$v, $msg] = setting_clean($k, (string) $vals[$k]);
        if ($msg !== '') $errors[$k] = $msg; else $clean[$k] = $v;
    }
    if ($errors) { http_response_code(422); echo json_encode(['error' => reset($errors), 'errors' => $errors]); exit; }
    foreach ($clean as $k => $v) setting_set($k, $v);
    ok(['values' => settings_all(true)]);
}

/* --------------------------------------------------------------- traductions (/en, /ar) */

/** Textes traduits : français (clé), traduction livrée et correction éventuelle, par langue. */
function sa_i18n(array $b): void
{
    $out = [];
    foreach (['en', 'ar'] as $l) {
        $base = i18n_base($l);
        $over = i18n_overrides($l);
        foreach ($base as $fr => $t) {
            $out[$fr][$l] = (string) ($over[$fr] ?? $t);
            if (isset($over[$fr])) $out[$fr][$l . '_edited'] = true;
        }
    }
    $rows = [];
    foreach ($out as $fr => $r) $rows[] = ['fr' => (string) $fr] + $r;
    ok(['rows' => $rows, 'pages' => array_map(fn($r) => '/' . $r, DH_I18N_ROUTES)]);
}

/** Enregistre les traductions modifiées : seules les phrases connues ; vide = traduction livrée. */
function sa_i18n_save(array $b): void
{
    $n = 0;
    foreach (['en', 'ar'] as $l) {
        $vals = is_array($b[$l] ?? null) ? $b[$l] : [];
        if (!$vals) continue;
        $base = i18n_base($l);
        $over = i18n_overrides($l);
        foreach ($vals as $fr => $t) {
            $fr = (string) $fr;
            if (!isset($base[$fr]) || !is_string($t)) continue;
            $t = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $t) ?? '');
            if (mb_strlen($t) > 2000) fail('Texte trop long (2000 caractères au plus).', 422);
            if ($t === '' || $t === $base[$fr]) unset($over[$fr]); else $over[$fr] = $t;
            $n++;
        }
        $f = i18n_overrides_path($l);
        if (@file_put_contents($f, json_encode($over, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) fail('Écriture impossible dans le dossier des données.', 500);
        @chmod($f, 0600);
    }
    ok(['saved' => $n]);
}
