<?php
/**
 * API JSON du site public : demandes de rendez-vous (formulaire et bouton WhatsApp) et espace
 * professionnel (médecins et cliniques). L'administration a sa propre API : admin/api.php.
 *
 * Toute écriture : POST en application/json, même origine ; les actions d'un compte pro connecté
 * exigent en plus l'en-tête X-CSRF. Sur une copie de présentation (is_mirror()), rien ne s'écrit.
 */
declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/catalog.php';
require __DIR__ . '/lib/mail.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/appointments.php';

security_headers(true);

$action = (string) ($_GET['action'] ?? '');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

const PUBLIC_POST = ['appointment', 'pro_register', 'pro_login', 'pro_forgot', 'pro_reset'];
const PRO_POST = ['pro_logout', 'pro_profile', 'pro_password', 'pro_create'];
const PRO_GET = ['pro_me', 'pro_appts', 'pro_appt'];

try {
    if (in_array($action, PUBLIC_POST, true) || in_array($action, PRO_POST, true)) {
        if ($method !== 'POST') json_out(['error' => 'Méthode non autorisée.'], 405);
        if (!same_origin_json()) json_out(['error' => 'Requête refusée.'], 403);
        if (is_mirror()) json_out(['error' => 'Cette copie du site est en lecture seule : utilisez ' . EF_PRIMARY_HOST . '.', 'mirror' => true], 403);
    } elseif (!in_array($action, PRO_GET, true)) {
        json_out(['error' => 'Action inconnue.'], 404);
    }
    if (is_mirror()) json_out(['error' => 'Espace indisponible sur cette copie du site.', 'mirror' => true], 403);

    $in = $method === 'POST' ? input_json() : $_GET;

    if ($action === 'appointment') api_appointment($in);
    if ($action === 'pro_register') api_pro_register($in);
    if ($action === 'pro_login') {
        $r = pro_login((string) ($in['email'] ?? ''), (string) ($in['password'] ?? ''));
        json_out($r, isset($r['ok']) ? 200 : ($r['code'] === 'rate' ? 429 : 401));
    }
    if ($action === 'pro_forgot') {
        pro_reset_request((string) ($in['email'] ?? ''));
        json_out(['ok' => true]);
    }
    if ($action === 'pro_reset') {
        $r = pro_reset_apply((string) ($in['token'] ?? ''), (string) ($in['password'] ?? ''));
        json_out($r, isset($r['ok']) ? 200 : 400);
    }

    /* --------------------------------------------- actions d'un compte pro connecté */
    pro_session_start();
    $pro = pro_user();
    if (!$pro) {
        session_write_close();
        json_out(['error' => 'Session expirée : reconnectez-vous.', 'login' => true], 401);
    }
    if ($method === 'POST' && !hash_equals($pro['csrf'], (string) ($_SERVER['HTTP_X_CSRF'] ?? ''))) {
        json_out(['error' => 'Session expirée : rechargez la page.', 'login' => true], 403);
    }
    $_SESSION['pro']['seen'] = time();
    if ($action === 'pro_logout') {
        pro_logout();
        json_out(['ok' => true]);
    }
    session_write_close();
    $proId = (int) $pro['id'];

    if ($action === 'pro_me') json_out(['pro' => pro_public($pro)]);

    if ($action === 'pro_profile') {
        [$d, $err] = pro_fields($in + ['kind' => $pro['kind']], false);
        if ($err) json_out(['errors' => $err], 422);
        db()->prepare('UPDATE pros SET name = ?, specialty = ?, establishment = ?, city = ?, phone = ? WHERE id = ?')
            ->execute([$d['name'], $d['specialty'], $d['establishment'], $d['city'], $d['phone'], $proId]);
        $q = db()->prepare('SELECT * FROM pros WHERE id = ?');
        $q->execute([$proId]);
        json_out(['ok' => true, 'pro' => pro_public((array) $q->fetch())]);
    }

    if ($action === 'pro_password') {
        if (!rate_ok('pro-pass:' . $proId, 8, 900)) json_out(['error' => 'Trop d\'essais. Réessayez dans 15 minutes.'], 429);
        if (!password_verify((string) ($in['current'] ?? ''), (string) $pro['pass'])) json_out(['error' => 'Mot de passe actuel incorrect.'], 400);
        $new = (string) ($in['password'] ?? '');
        if (!password_ok($new)) json_out(['error' => 'Nouveau mot de passe : au moins ' . PASS_MIN . ' caractères.'], 400);
        // Les autres sessions de ce compte sont fermées ; celle-ci reste ouverte avec la nouvelle version.
        db()->prepare('UPDATE pros SET pass = ?, sess_v = sess_v + 1 WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $proId]);
        $q = db()->prepare('SELECT * FROM pros WHERE id = ?');
        $q->execute([$proId]);
        pro_open_session((array) $q->fetch());
        $csrf = (string) $_SESSION['pro']['csrf'];
        session_write_close();
        json_out(['ok' => true, 'csrf' => $csrf]);
    }

    if ($action === 'pro_create') {
        if (empty($in['consent'])) json_out(['errors' => ['consent' => 'Confirmez que le patient est informé.']], 422);
        if (!rate_ok('pro-create:' . $proId, 60, 3600)) json_out(['error' => 'Trop de demandes en une heure. Réessayez plus tard.'], 429);
        [$d, $err] = appt_input($in, 'fr');
        if ($err) json_out(['errors' => $err], 422);
        $label = ($pro['kind'] === 'medecin' ? 'Dr ' : '') . $pro['name'];
        $r = appt_create($d, 'pro', $proId, $label);
        json_out(['ok' => true, 'appointment' => appt_json($r, 'pro'), 'duplicate' => !empty($r['duplicate'])]);
    }

    if ($action === 'pro_appts') {
        $q = db()->prepare('SELECT * FROM appointments WHERE pro_id = ? ORDER BY created DESC LIMIT 500');
        $q->execute([$proId]);
        json_out(['appointments' => array_map(fn($r) => appt_json($r, 'pro'), $q->fetchAll())]);
    }

    if ($action === 'pro_appt') {
        $q = db()->prepare('SELECT * FROM appointments WHERE id = ? AND pro_id = ?');
        $q->execute([(int) ($in['id'] ?? 0), $proId]);
        $r = $q->fetch();
        if (!$r) json_out(['error' => 'Demande introuvable.'], 404);
        // Historique visible par le médecin : étapes du parcours, sans les notes internes ni les noms de l'équipe.
        $hist = array_values(array_filter(appt_history((int) $r['id']), fn($h) => in_array($h['action'], ['created', 'status', 'slot'], true)));
        $hist = array_map(fn($h) => ['at' => $h['at'], 'action' => $h['action'], 'detail' => $h['detail']], $hist);
        json_out(['appointment' => appt_json($r, 'pro'), 'history' => $hist]);
    }

    json_out(['error' => 'Action inconnue.'], 404);
} catch (Throwable $e) {
    error_log('[elbahiferti api] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    json_out(['error' => 'Erreur du serveur. Réessayez dans un instant ou appelez le laboratoire.'], 500);
}

/** Demande de rendez-vous du site (formulaire, ou bouton WhatsApp : la demande est aussi enregistrée). */
function api_appointment(array $in): void
{
    $lang = in_array($in['lang'] ?? '', EF_LANGS, true) ? (string) $in['lang'] : 'fr';
    $ar = $lang === 'ar';
    // Champ piège rempli = robot : on répond comme si tout allait bien, sans rien enregistrer.
    if (trim((string) ($in['website'] ?? '')) !== '') json_out(['ok' => true, 'ref' => 'EF-' . strtoupper(substr(token(4), 0, 6))]);
    if (empty($in['consent'])) {
        json_out(['errors' => ['consent' => $ar ? 'يُرجى الموافقة لإرسال الطلب.' : 'Merci d\'accepter pour envoyer la demande.']], 422);
    }
    [$d, $err] = appt_input($in, $lang);
    if ($err) json_out(['errors' => $err], 422);
    $ipKey = 'appt:' . ip_hash();
    if (!rate_ok($ipKey, 8, 3600) || !rate_ok('appt-day:' . ip_hash(), 20, 86400)) {
        json_out(['error' => $ar ? 'طلبات كثيرة من هذا الجهاز. اتصلوا بنا أو راسلونا عبر واتساب.' : 'Trop de demandes depuis cet appareil. Appelez-nous ou écrivez-nous sur WhatsApp.'], 429);
    }
    $source = ($in['via'] ?? '') === 'whatsapp' ? 'whatsapp' : 'site';
    $r = appt_create($d, $source, null, 'site');
    json_out(['ok' => true, 'ref' => (string) $r['ref'], 'duplicate' => !empty($r['duplicate'])]);
}

function api_pro_register(array $in): void
{
    if (trim((string) ($in['website'] ?? '')) !== '') json_out(['ok' => true]);
    if (!rate_ok('pro-register:' . ip_hash(), 5, 3600)) json_out(['error' => 'Trop d\'inscriptions depuis cet appareil. Réessayez plus tard.'], 429);
    $r = pro_register($in);
    if (isset($r['errors'])) json_out($r, 422);
    json_out(['ok' => true]);
}
