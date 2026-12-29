<?php
/**
 * API JSON de l'administration (équipe du laboratoire).
 * Droits vérifiés ici pour chaque action (ROLE_RIGHTS dans lib/auth.php) :
 *   appointments → admin et accueil ; pros, team, blog, settings → admin seulement.
 * Écritures : POST JSON de même origine + en-tête X-CSRF (l'envoi d'image est en multipart, avec X-CSRF).
 */
declare(strict_types=1);

require dirname(__DIR__) . '/lib/bootstrap.php';
require dirname(__DIR__) . '/lib/catalog.php';
require dirname(__DIR__) . '/lib/mail.php';
require dirname(__DIR__) . '/lib/auth.php';
require dirname(__DIR__) . '/lib/appointments.php';
require dirname(__DIR__) . '/lib/blog.php';

security_headers(true);

$action = (string) ($_GET['action'] ?? '');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

const OPEN_POST = ['setup', 'login'];
const ACTIONS = [
    // action => [méthode, droit]
    'logout' => ['POST', ''], 'me' => ['GET', ''], 'password' => ['POST', ''],
    'stats' => ['GET', 'appointments'], 'appts' => ['GET', 'appointments'], 'appt' => ['GET', 'appointments'],
    'appt_update' => ['POST', 'appointments'], 'appt_create' => ['POST', 'appointments'], 'appts_csv' => ['GET', 'appointments'],
    'appt_delete' => ['POST', 'settings'], 'pros_mini' => ['GET', 'appointments'],
    'pros' => ['GET', 'pros'], 'pro_update' => ['POST', 'pros'], 'pro_create' => ['POST', 'pros'],
    'team' => ['GET', 'team'], 'staff_save' => ['POST', 'team'], 'staff_reset' => ['POST', 'team'], 'staff_delete' => ['POST', 'team'],
    'posts' => ['GET', 'blog'], 'post' => ['GET', 'blog'], 'post_save' => ['POST', 'blog'], 'post_delete' => ['POST', 'blog'], 'upload' => ['POST', 'blog'],
    'settings' => ['GET', 'settings'], 'settings_save' => ['POST', 'settings'],
];
const SETTINGS_KEYS = ['whatsapp', 'phone1', 'phone2', 'email', 'notify_email', 'hours_fr', 'hours_ar'];

try {
    if (is_mirror()) json_out(['error' => 'L\'administration est disponible sur ' . EF_PRIMARY_HOST . '.', 'mirror' => true], 403);

    /* ------------------------------------------------------------ sans session */
    if (in_array($action, OPEN_POST, true)) {
        if ($method !== 'POST') json_out(['error' => 'Méthode non autorisée.'], 405);
        if (!same_origin_json()) json_out(['error' => 'Requête refusée.'], 403);
        $in = input_json();
        $r = $action === 'setup'
            ? staff_setup((string) ($in['code'] ?? ''), (string) ($in['name'] ?? ''), (string) ($in['email'] ?? ''), (string) ($in['password'] ?? ''))
            : staff_login((string) ($in['email'] ?? ''), (string) ($in['password'] ?? ''));
        if (isset($r['error'])) json_out($r, 400);
        json_out(['ok' => true, 'user' => staff_public($r['user'])]);
    }

    if (!isset(ACTIONS[$action])) json_out(['error' => 'Action inconnue.'], 404);
    [$verb, $right] = ACTIONS[$action];
    if ($method !== $verb) json_out(['error' => 'Méthode non autorisée.'], 405);

    staff_session_start();
    $me = staff_user();
    if (!$me) {
        session_write_close();
        json_out(['error' => 'Session expirée : reconnectez-vous.', 'login' => true], 401);
    }
    if ($verb === 'POST') {
        $isUpload = $action === 'upload';
        $originOk = $isUpload ? origin_ok() : same_origin_json();
        if (!$originOk || !hash_equals($me['csrf'], (string) ($_SERVER['HTTP_X_CSRF'] ?? ''))) {
            json_out(['error' => 'Session expirée : rechargez la page.', 'login' => true], 403);
        }
    }
    $_SESSION['staff']['seen'] = time();
    if ($action === 'logout') {
        staff_logout();
        json_out(['ok' => true]);
    }
    session_write_close();
    if ($right !== '' && !staff_can($me, $right)) json_out(['error' => 'Accès réservé à l\'administrateur.'], 403);
    $in = $verb === 'POST' && $action !== 'upload' ? input_json() : $_GET;
    $actor = $me['name'];

    switch ($action) {
        case 'me':
            json_out(['user' => staff_public($me)]);

        case 'password':
            if (!rate_ok('staff-pass:' . $me['id'], 8, 900)) json_out(['error' => 'Trop d\'essais. Réessayez dans 15 minutes.'], 429);
            $q = db()->prepare('SELECT pass FROM staff WHERE id = ?');
            $q->execute([$me['id']]);
            if (!password_verify((string) ($in['current'] ?? ''), (string) $q->fetchColumn())) json_out(['error' => 'Mot de passe actuel incorrect.'], 400);
            $new = (string) ($in['password'] ?? '');
            if (!password_ok($new)) json_out(['error' => 'Nouveau mot de passe : au moins ' . PASS_MIN . ' caractères.'], 400);
            db()->prepare('UPDATE staff SET pass = ?, sess_v = sess_v + 1 WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            $q = db()->prepare('SELECT * FROM staff WHERE id = ?');
            $q->execute([$me['id']]);
            $u = staff_open_session((array) $q->fetch());
            session_write_close();
            json_out(['ok' => true, 'csrf' => $u['csrf'] ?? '']);

        /* ================================================================ tableau de bord */
        case 'stats':
            $pdo = db();
            $by = [];
            foreach ($pdo->query('SELECT status, COUNT(*) n FROM appointments GROUP BY status') as $r) $by[$r['status']] = (int) $r['n'];
            $today = strtotime('today');
            $src = [];
            $q = $pdo->prepare('SELECT source, COUNT(*) n FROM appointments WHERE created >= ? GROUP BY source');
            $q->execute([time() - 30 * 86400]);
            foreach ($q as $r) $src[$r['source']] = (int) $r['n'];
            $q = $pdo->prepare("SELECT a.*, p.name AS pro_name, p.kind AS pro_kind, p.establishment AS pro_establishment, p.phone AS pro_phone
                FROM appointments a LEFT JOIN pros p ON p.id = a.pro_id
                WHERE a.status = 'confirmed' AND a.slot_at >= ? AND a.slot_at < ? ORDER BY a.slot_at LIMIT 60");
            $q->execute([date('Y-m-d', $today), date('Y-m-d', $today + 8 * 86400)]);
            $upcoming = array_map(fn($r) => appt_json($r), $q->fetchAll());
            $q = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE created >= ?');
            $q->execute([$today]);
            $newToday = (int) $q->fetchColumn();
            $q = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE created >= ?');
            $q->execute([time() - 7 * 86400]);
            $week = (int) $q->fetchColumn();
            $pending = staff_can($me, 'pros') ? (int) $pdo->query("SELECT COUNT(*) FROM pros WHERE status = 'pending'")->fetchColumn() : null;
            json_out(['by_status' => $by, 'by_source' => $src, 'today' => $newToday, 'week' => $week, 'pending_pros' => $pending, 'upcoming' => $upcoming]);

        /* ===================================================================== rendez-vous */
        case 'appts':
            [$sql, $args] = appt_filter_sql($in);
            $q = db()->prepare("SELECT a.*, p.name AS pro_name, p.kind AS pro_kind, p.establishment AS pro_establishment, p.phone AS pro_phone
                FROM appointments a LEFT JOIN pros p ON p.id = a.pro_id WHERE $sql
                ORDER BY CASE a.status WHEN 'new' THEN 0 WHEN 'confirmed' THEN 1 ELSE 2 END, a.urgent DESC, a.created DESC LIMIT 400");
            $q->execute($args);
            json_out(['appointments' => array_map(fn($r) => appt_json($r), $q->fetchAll())]);

        case 'appt':
            $r = appt_row((int) ($in['id'] ?? 0));
            if (!$r) json_out(['error' => 'Demande introuvable.'], 404);
            json_out(['appointment' => appt_json($r), 'history' => appt_history((int) $r['id'])]);

        case 'appt_update':
            $id = (int) ($in['id'] ?? 0);
            $r = appt_row($id);
            if (!$r) json_out(['error' => 'Demande introuvable.'], 404);
            $set = [];
            $logs = [];
            if (array_key_exists('fields', $in) && is_array($in['fields'])) {
                [$d, $err] = appt_input($in['fields'] + ['lang' => $r['lang']], 'fr');
                if ($err) json_out(['errors' => $err], 422);
                foreach (['name', 'phone', 'who', 'pref_date', 'pref_slot', 'message', 'urgent'] as $k) $set[$k] = $d[$k];
                $set['analyses'] = implode(',', $d['analyses']);
                $logs[] = ['edited', ''];
            }
            if (array_key_exists('slot_at', $in)) {
                $slot = slot_clean((string) $in['slot_at']);
                if ($slot === null) json_out(['errors' => ['slot_at' => 'Date et heure invalides.']], 422);
                if ($slot !== $r['slot_at']) { $set['slot_at'] = $slot; $logs[] = ['slot', $slot]; }
            }
            if (array_key_exists('status', $in)) {
                $st = (string) $in['status'];
                if (!in_array($st, APPT_STATUSES, true)) json_out(['error' => 'Statut inconnu.'], 422);
                if ($st !== $r['status']) { $set['status'] = $st; $logs[] = ['status', $st]; }
            }
            if (array_key_exists('staff_note', $in)) {
                $note = str_clean($in['staff_note'], 2000);
                if ($note !== $r['staff_note']) { $set['staff_note'] = $note; $logs[] = ['note', '']; }
            }
            if (array_key_exists('contacted', $in)) $logs[] = ['contacted', one_line($in['contacted'], 40)];
            if ($set) {
                $set['updated'] = time();
                $cols = implode(', ', array_map(fn($k) => "$k = ?", array_keys($set)));
                db()->prepare("UPDATE appointments SET $cols WHERE id = ?")->execute([...array_values($set), $id]);
            }
            foreach ($logs as [$a, $dt]) appt_log($id, $actor, $a, $dt);
            $r = appt_row($id);
            json_out(['ok' => true, 'appointment' => appt_json($r), 'history' => appt_history($id)]);

        case 'appt_create':
            [$d, $err] = appt_input($in, 'fr');
            $slot = slot_clean((string) ($in['slot_at'] ?? ''));
            if ($slot === null) $err['slot_at'] = 'Date et heure invalides.';
            $proId = (int) ($in['pro_id'] ?? 0) ?: null;
            if ($proId) {
                $q = db()->prepare('SELECT id FROM pros WHERE id = ?');
                $q->execute([$proId]);
                if (!$q->fetchColumn()) $err['pro_id'] = 'Médecin introuvable.';
            }
            if ($err) json_out(['errors' => $err], 422);
            $r = appt_create($d, 'admin', $proId, $actor);
            $id = (int) $r['id'];
            if ($slot) {
                db()->prepare("UPDATE appointments SET slot_at = ?, status = 'confirmed', updated = ? WHERE id = ?")->execute([$slot, time(), $id]);
                appt_log($id, $actor, 'slot', $slot);
                appt_log($id, $actor, 'status', 'confirmed');
            }
            $r = appt_row($id);
            json_out(['ok' => true, 'appointment' => appt_json($r), 'duplicate' => !empty($r['duplicate'])]);

        case 'appt_delete':
            $id = (int) ($in['id'] ?? 0);
            db()->prepare('DELETE FROM appointments WHERE id = ?')->execute([$id]);
            json_out(['ok' => true]);

        case 'appts_csv':
            [$sql, $args] = appt_filter_sql($in);
            $q = db()->prepare("SELECT a.*, p.name AS pro_name FROM appointments a LEFT JOIN pros p ON p.id = a.pro_id WHERE $sql ORDER BY a.created DESC");
            $q->execute($args);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="rendez-vous-' . date('Y-m-d') . '.csv"');
            header('Cache-Control: no-store');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Référence', 'Reçue le', 'Origine', 'Médecin / clinique', 'Nom', 'Téléphone', 'Pour', 'Analyses', 'Date souhaitée', 'Moment', 'Rendez-vous', 'Statut', 'Urgent', 'Message', 'Note interne'], ';');
            foreach ($q as $r) {
                $keys = $r['analyses'] === '' ? [] : explode(',', (string) $r['analyses']);
                fputcsv($out, [
                    $r['ref'], date('Y-m-d H:i', (int) $r['created']), $r['source'], (string) ($r['pro_name'] ?? ''), csv_safe($r['name']),
                    phone_display((string) $r['phone']), WHO[$r['who']]['fr'] ?? '', implode(' | ', analyses_lines($keys)), $r['pref_date'],
                    SLOTS[$r['pref_slot']]['fr'] ?? '', $r['slot_at'], APPT_STATUS_LABELS[$r['status']]['fr'] ?? $r['status'],
                    $r['urgent'] ? 'oui' : '', csv_safe($r['message']), csv_safe($r['staff_note']),
                ], ';');
            }
            fclose($out);
            exit;

        case 'pros_mini':
            $rows = db()->query("SELECT id, kind, name, establishment, city FROM pros WHERE status = 'active' ORDER BY name")->fetchAll();
            json_out(['pros' => array_map(fn($r) => ['id' => (int) $r['id'], 'label' => ($r['kind'] === 'medecin' ? 'Dr ' : '') . $r['name'] . ($r['establishment'] !== '' ? ' — ' . $r['establishment'] : '') . ' (' . $r['city'] . ')'], $rows)]);

        /* ======================================================== médecins et cliniques */
        case 'pros':
            $rows = db()->query("SELECT p.*, (SELECT COUNT(*) FROM appointments a WHERE a.pro_id = p.id) AS n_appts,
                (SELECT MAX(created) FROM appointments a WHERE a.pro_id = p.id) AS last_appt
                FROM pros p ORDER BY CASE p.status WHEN 'pending' THEN 0 WHEN 'active' THEN 1 ELSE 2 END, p.created DESC")->fetchAll();
            json_out(['pros' => array_map('pro_admin_json', $rows)]);

        case 'pro_create':
            [$d, $err] = pro_fields($in + ['password' => 'x-placeholder-x'], true);
            unset($err['password']);
            if ($err) json_out(['errors' => $err], 422);
            $q = db()->prepare('SELECT id FROM pros WHERE email = ? COLLATE NOCASE');
            $q->execute([$d['email']]);
            if ($q->fetchColumn()) json_out(['errors' => ['email' => 'Un compte existe déjà avec cet email.']], 422);
            $temp = temp_password();
            db()->prepare("INSERT INTO pros (kind, name, specialty, establishment, city, phone, email, pass, status, admin_note, created, approved)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, ?)")
                ->execute([$d['kind'], $d['name'], $d['specialty'], $d['establishment'], $d['city'], $d['phone'], $d['email'],
                    password_hash($temp, PASSWORD_DEFAULT), 'Compte créé par ' . $actor, time(), time()]);
            $id = (int) db()->lastInsertId();
            $mailed = !empty($in['send_mail']) && send_mail($d['email'], 'ELBAHI FERTI — votre espace professionnel',
                "Bonjour,\n\nLe laboratoire ELBAHI FERTI — DIAG PMA vous a ouvert un espace professionnel pour adresser vos patients en ligne.\n\n"
                . 'Adresse : ' . canonical_url('espace-pro') . "\nIdentifiant : " . $d['email'] . "\nMot de passe provisoire : " . $temp
                . "\n\nChangez-le dès votre première connexion (onglet « Mon profil »).\n\nELBAHI FERTI — DIAG PMA");
            json_out(['ok' => true, 'id' => $id, 'temp_password' => $temp, 'mailed' => $mailed]);

        case 'pro_update':
            $id = (int) ($in['id'] ?? 0);
            $q = db()->prepare('SELECT * FROM pros WHERE id = ?');
            $q->execute([$id]);
            $p = $q->fetch();
            if (!$p) json_out(['error' => 'Compte introuvable.'], 404);
            $op = (string) ($in['op'] ?? '');
            $extra = [];
            if ($op === 'approve' || $op === 'reactivate') {
                db()->prepare("UPDATE pros SET status = 'active', approved = COALESCE(approved, ?) WHERE id = ?")->execute([time(), $id]);
                if ($op === 'approve' || $p['status'] === 'pending') {
                    $extra['mailed'] = send_mail((string) $p['email'], 'ELBAHI FERTI — votre espace professionnel est activé',
                        "Bonjour,\n\nVotre compte professionnel ELBAHI FERTI est validé. Vous pouvez dès maintenant adresser vos patients en ligne :\n\n"
                        . canonical_url('espace-pro') . "\n\nIdentifiant : " . $p['email'] . "\n\nMerci de votre confiance.\nELBAHI FERTI — DIAG PMA");
                }
            } elseif ($op === 'reject' || $op === 'suspend') {
                db()->prepare('UPDATE pros SET status = ?, sess_v = sess_v + 1 WHERE id = ?')->execute([$op === 'reject' ? 'rejected' : 'suspended', $id]);
            } elseif ($op === 'note') {
                db()->prepare('UPDATE pros SET admin_note = ? WHERE id = ?')->execute([str_clean($in['note'] ?? '', 1000), $id]);
            } elseif ($op === 'edit') {
                [$d, $err] = pro_fields($in + ['kind' => $p['kind']], false);
                $email = mb_strtolower(trim((string) ($in['email'] ?? $p['email'])));
                if (!valid_email($email)) $err['email'] = 'Adresse email invalide.';
                $q = db()->prepare('SELECT id FROM pros WHERE email = ? COLLATE NOCASE AND id <> ?');
                $q->execute([$email, $id]);
                if ($q->fetchColumn()) $err['email'] = 'Cet email est déjà utilisé par un autre compte.';
                if ($err) json_out(['errors' => $err], 422);
                db()->prepare('UPDATE pros SET kind = ?, name = ?, specialty = ?, establishment = ?, city = ?, phone = ?, email = ? WHERE id = ?')
                    ->execute([$d['kind'], $d['name'], $d['specialty'], $d['establishment'], $d['city'], $d['phone'], $email, $id]);
            } elseif ($op === 'reset_password') {
                $temp = temp_password();
                db()->prepare('UPDATE pros SET pass = ?, sess_v = sess_v + 1, reset_hash = NULL, reset_exp = NULL WHERE id = ?')
                    ->execute([password_hash($temp, PASSWORD_DEFAULT), $id]);
                $extra['temp_password'] = $temp;
            } elseif ($op === 'delete') {
                // Les demandes déjà envoyées restent (pro_id → NULL) pour l'historique du laboratoire.
                db()->prepare('DELETE FROM pros WHERE id = ?')->execute([$id]);
                json_out(['ok' => true, 'deleted' => true]);
            } else {
                json_out(['error' => 'Opération inconnue.'], 422);
            }
            $q = db()->prepare('SELECT p.*, (SELECT COUNT(*) FROM appointments a WHERE a.pro_id = p.id) AS n_appts,
                (SELECT MAX(created) FROM appointments a WHERE a.pro_id = p.id) AS last_appt FROM pros p WHERE p.id = ?');
            $q->execute([$id]);
            json_out(['ok' => true, 'pro' => pro_admin_json((array) $q->fetch())] + $extra);

        /* ======================================================================= équipe */
        case 'team':
            $rows = db()->query('SELECT id, email, name, role, active, created, last_login FROM staff ORDER BY active DESC, name')->fetchAll();
            json_out(['team' => array_map(fn($r) => [
                'id' => (int) $r['id'], 'email' => $r['email'], 'name' => $r['name'], 'role' => $r['role'], 'active' => (bool) $r['active'],
                'created' => (int) $r['created'], 'last_login' => $r['last_login'] ? (int) $r['last_login'] : null, 'me' => (int) $r['id'] === $me['id'],
            ], $rows), 'roles' => ROLE_LABELS]);

        case 'staff_save':
            $id = (int) ($in['id'] ?? 0);
            $name = one_line($in['name'] ?? '', 80);
            $email = mb_strtolower(trim((string) ($in['email'] ?? '')));
            $role = isset(ROLE_RIGHTS[(string) ($in['role'] ?? '')]) ? (string) $in['role'] : 'reception';
            $active = !array_key_exists('active', $in) || !empty($in['active']);
            $err = [];
            if (mb_strlen($name) < 2) $err['name'] = 'Indiquez le nom.';
            if (!valid_email($email)) $err['email'] = 'Adresse email invalide.';
            $q = db()->prepare('SELECT id FROM staff WHERE email = ? COLLATE NOCASE AND id <> ?');
            $q->execute([$email, $id]);
            if ($q->fetchColumn()) $err['email'] = 'Cet email est déjà utilisé.';
            if ($id === $me['id'] && ($role !== 'admin' || !$active)) $err['role'] = 'Vous ne pouvez pas retirer vos propres droits d\'administrateur.';
            if ($err) json_out(['errors' => $err], 422);
            if ($id) {
                $q = db()->prepare('SELECT * FROM staff WHERE id = ?');
                $q->execute([$id]);
                $old = $q->fetch();
                if (!$old) json_out(['error' => 'Compte introuvable.'], 404);
                $bump = ($old['role'] !== $role || (int) $old['active'] !== (int) $active) ? 1 : 0;
                db()->prepare('UPDATE staff SET name = ?, email = ?, role = ?, active = ?, sess_v = sess_v + ? WHERE id = ?')
                    ->execute([$name, $email, $role, $active ? 1 : 0, $bump, $id]);
                json_out(['ok' => true]);
            }
            $temp = temp_password();
            db()->prepare('INSERT INTO staff (email, name, role, pass, active, created) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$email, $name, $role, password_hash($temp, PASSWORD_DEFAULT), $active ? 1 : 0, time()]);
            json_out(['ok' => true, 'id' => (int) db()->lastInsertId(), 'temp_password' => $temp]);

        case 'staff_reset':
            $id = (int) ($in['id'] ?? 0);
            if ($id === $me['id']) json_out(['error' => 'Changez votre propre mot de passe dans « Mon compte ».'], 422);
            $temp = temp_password();
            $q = db()->prepare('UPDATE staff SET pass = ?, sess_v = sess_v + 1 WHERE id = ?');
            $q->execute([password_hash($temp, PASSWORD_DEFAULT), $id]);
            if (!$q->rowCount()) json_out(['error' => 'Compte introuvable.'], 404);
            json_out(['ok' => true, 'temp_password' => $temp]);

        case 'staff_delete':
            $id = (int) ($in['id'] ?? 0);
            if ($id === $me['id']) json_out(['error' => 'Vous ne pouvez pas supprimer votre propre compte.'], 422);
            db()->prepare('DELETE FROM staff WHERE id = ?')->execute([$id]);
            json_out(['ok' => true]);

        /* ========================================================================= blog */
        case 'posts':
            $rows = db()->query('SELECT id, slug, lang, title, category, status, published, updated, cover FROM posts ORDER BY COALESCE(published, updated) DESC')->fetchAll();
            json_out(['posts' => array_map(fn($r) => [
                'id' => (int) $r['id'], 'slug' => $r['slug'], 'lang' => $r['lang'], 'title' => $r['title'], 'category' => $r['category'],
                'status' => $r['status'], 'published' => $r['published'] ? (int) $r['published'] : null, 'updated' => (int) $r['updated'],
                'cover_url' => post_cover_url($r) !== '' ? '../' . 'media.php?f=' . $r['cover'] : '',
                'url' => $r['status'] === 'published' ? canonical_url(($r['lang'] === 'ar' ? 'ar/' : '') . 'blog/' . $r['slug']) : '',
            ], $rows)]);

        case 'post':
            $q = db()->prepare('SELECT * FROM posts WHERE id = ?');
            $q->execute([(int) ($in['id'] ?? 0)]);
            $p = $q->fetch();
            if (!$p) json_out(['error' => 'Article introuvable.'], 404);
            $p['id'] = (int) $p['id'];
            $p['published'] = $p['published'] ? date('Y-m-d\TH:i', (int) $p['published']) : '';
            $p['cover_url'] = media_name_ok((string) $p['cover']) ? '../media.php?f=' . $p['cover'] : '';
            json_out(['post' => $p]);

        case 'post_save':
            $id = (int) ($in['id'] ?? 0);
            [$d, $err] = post_input($in);
            $q = db()->prepare('SELECT id FROM posts WHERE lang = ? AND slug = ? AND id <> ?');
            $q->execute([$d['lang'], $d['slug'], $id]);
            if ($q->fetchColumn()) $err['slug'] = 'Un autre article de cette langue a déjà cette adresse.';
            if ($err) json_out(['errors' => $err], 422);
            $now = time();
            if ($d['status'] === 'published' && !$d['published']) $d['published'] = $now;
            if ($id) {
                $q = db()->prepare('UPDATE posts SET slug = ?, lang = ?, title = ?, excerpt = ?, body = ?, category = ?, cover = ?, status = ?, published = ?, updated = ? WHERE id = ?');
                $q->execute([$d['slug'], $d['lang'], $d['title'], $d['excerpt'], $d['body'], $d['category'], $d['cover'], $d['status'], $d['published'], $now, $id]);
                if (!$q->rowCount()) json_out(['error' => 'Article introuvable.'], 404);
            } else {
                db()->prepare('INSERT INTO posts (slug, lang, title, excerpt, body, category, cover, status, published, author, created, updated) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$d['slug'], $d['lang'], $d['title'], $d['excerpt'], $d['body'], $d['category'], $d['cover'], $d['status'], $d['published'], 'ELBAHI FERTI', $now, $now]);
                $id = (int) db()->lastInsertId();
            }
            json_out(['ok' => true, 'id' => $id, 'slug' => $d['slug'],
                'url' => $d['status'] === 'published' ? canonical_url(($d['lang'] === 'ar' ? 'ar/' : '') . 'blog/' . $d['slug']) : '']);

        case 'post_delete':
            db()->prepare('DELETE FROM posts WHERE id = ?')->execute([(int) ($in['id'] ?? 0)]);
            json_out(['ok' => true]);

        case 'upload':
            $r = media_save_upload($_FILES['image'] ?? []);
            if (isset($r['error'])) json_out($r, 422);
            json_out(['ok' => true, 'name' => $r['name'], 'url' => '../media.php?f=' . $r['name']]);

        /* ===================================================================== réglages */
        case 'settings':
            json_out(['settings' => array_intersect_key(settings_all(), array_flip(SETTINGS_KEYS))]);

        case 'settings_save':
            $err = [];
            $vals = [];
            foreach (SETTINGS_KEYS as $k) {
                if (!array_key_exists($k, $in)) continue;
                $v = in_array($k, ['hours_fr', 'hours_ar'], true) ? str_clean($in[$k], 300) : one_line($in[$k], 190);
                if (in_array($k, ['whatsapp', 'phone1'], true) && normalize_phone($v) === '') $err[$k] = 'Numéro invalide.';
                if ($k === 'phone2' && $v !== '' && normalize_phone($v) === '') $err[$k] = 'Numéro invalide.';
                if (in_array($k, ['email', 'notify_email'], true) && $v !== '' && !valid_email($v)) $err[$k] = 'Adresse email invalide.';
                if (in_array($k, ['whatsapp', 'phone1', 'phone2'], true) && $v !== '') $v = normalize_phone($v);
                $vals[$k] = $v;
            }
            if ($err) json_out(['errors' => $err], 422);
            foreach ($vals as $k => $v) setting_set($k, $v);
            json_out(['ok' => true, 'settings' => array_intersect_key(settings_all(true), array_flip(SETTINGS_KEYS))]);
    }
    json_out(['error' => 'Action inconnue.'], 404);
} catch (Throwable $e) {
    error_log('[elbahiferti admin] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    // Le détail n'est montré qu'à un membre connecté de l'équipe (il peut contenir un chemin du serveur).
    json_out(['error' => 'Erreur du serveur' . (!empty($me) ? ' : ' . $e->getMessage() : '. Réessayez dans un instant.')], 500);
}

/* ========================================================================= outils */

function staff_public(array $u): array
{
    return ['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role'],
        'role_label' => ROLE_LABELS[$u['role']] ?? $u['role'], 'rights' => ROLE_RIGHTS[$u['role']] ?? [], 'csrf' => $u['csrf']];
}

/** Envoi d'image (multipart) : même origine vérifiée par l'en-tête Origin ou Referer. */
function origin_ok(): bool
{
    $o = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($o === '') $o = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    if ($o === '') return false;
    $host = strtolower((string) parse_url($o, PHP_URL_HOST));
    $port = parse_url($o, PHP_URL_PORT);
    return $host . ($port ? ':' . $port : '') === request_host();
}

/** « AAAA-MM-JJ HH:MM » (rendez-vous fixé), '' pour retirer, null si invalide. */
function slot_clean(string $s): ?string
{
    $s = trim(str_replace('T', ' ', $s));
    if ($s === '') return '';
    $t = DateTime::createFromFormat('!Y-m-d H:i', substr($s, 0, 16));
    if (!$t || $t->format('Y-m-d H:i') !== substr($s, 0, 16)) return null;
    $y = (int) $t->format('Y');
    return $y < 2024 || $y > 2100 ? null : $t->format('Y-m-d H:i');
}

/** Filtres de la liste des rendez-vous → [SQL, paramètres]. */
function appt_filter_sql(array $in): array
{
    $w = ['1 = 1'];
    $a = [];
    $st = (string) ($in['status'] ?? '');
    if ($st === 'open') $w[] = "a.status IN ('new', 'confirmed')";
    elseif (in_array($st, APPT_STATUSES, true)) { $w[] = 'a.status = ?'; $a[] = $st; }
    $src = (string) ($in['source'] ?? '');
    if (in_array($src, APPT_SOURCES, true)) { $w[] = 'a.source = ?'; $a[] = $src; }
    if (!empty($in['pro_id'])) { $w[] = 'a.pro_id = ?'; $a[] = (int) $in['pro_id']; }
    $day = (string) ($in['day'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) { $w[] = 'substr(a.slot_at, 1, 10) = ?'; $a[] = $day; }
    $qq = trim((string) ($in['q'] ?? ''));
    if ($qq !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($qq)) . '%';
        $digits = preg_replace('/\D/', '', $qq);
        $w[] = "(lower(a.name) LIKE ? ESCAPE '\\' OR lower(a.ref) LIKE ? ESCAPE '\\'" . ($digits !== '' ? ' OR a.phone LIKE ?' : '') . ')';
        $a[] = $like;
        $a[] = $like;
        if ($digits !== '') $a[] = '%' . $digits . '%';
    }
    return [implode(' AND ', $w), $a];
}

function pro_admin_json(array $r): array
{
    return pro_public($r) + [
        'status' => (string) $r['status'], 'admin_note' => (string) $r['admin_note'], 'created' => (int) $r['created'],
        'approved' => $r['approved'] ? (int) $r['approved'] : null, 'last_login' => $r['last_login'] ? (int) $r['last_login'] : null,
        'n_appts' => (int) ($r['n_appts'] ?? 0), 'last_appt' => !empty($r['last_appt']) ? (int) $r['last_appt'] : null,
        'phone_intl' => phone_intl((string) $r['phone']),
    ];
}

/** Cellule CSV sans formule (une valeur commençant par = + - @ serait exécutée par le tableur). */
function csv_safe($v): string
{
    $v = (string) $v;
    return $v !== '' && strpbrk($v[0], '=+-@') !== false ? "'" . $v : $v;
}
