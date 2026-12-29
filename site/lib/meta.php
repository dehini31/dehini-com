<?php
/**
 * Meta API Conversions (côté serveur) pour les demandes du site — en complément du Pixel chargé par le
 * navigateur après consentement, avec le même event_id (Meta déduplique).
 *
 * Confidentialité : un événement n'est envoyé que si le visiteur a accepté la mesure publicitaire
 * (consentement transmis avec le formulaire) ; on n'envoie ni nom, ni email, ni téléphone, ni contenu du
 * formulaire : seulement l'IP, le navigateur et les cookies Meta (_fbp, _fbc), plus la catégorie de demande.
 *
 * Réglages : identifiant du Pixel et code de test dans l'admin (Réglages du site) ; le jeton d'accès dans
 * le fichier ~/dehini-data/meta-token.txt (jamais dans le dépôt, jamais dans une page). Tests : DH_META_LOG.
 */
declare(strict_types=1);

const META_GRAPH_VERSION = 'v24.0';

function meta_token(): string
{
    static $t = null;
    if ($t !== null) return $t;
    $f = DH_DATA_DIR . '/meta-token.txt';
    $t = is_file($f) ? trim((string) @file_get_contents($f)) : '';
    return $t = preg_match('/^[A-Za-z0-9_-]{20,600}$/', $t) ? $t : '';
}

/** Identifiant d'événement partagé par le Pixel et l'API Conversions. */
function meta_event_id(string $name): string
{
    return 'dh.' . strtolower($name) . '.' . bin2hex(random_bytes(8));
}

/**
 * Envoie un événement si le Pixel est configuré, le jeton présent et le consentement donné.
 * $page : adresse de la page (sans paramètres) ; $custom : catégories uniquement.
 */
function meta_capi(string $name, string $eventId, string $page, array $custom, bool $consent): void
{
    if (!$consent || setting('meta_pixel_id') === '' || (meta_token() === '' && DH_META_LOG === '')) return;
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '') return;
    $user = ['client_user_agent' => mb_substr($ua, 0, 500)];
    $ip = client_ip();
    if ($ip !== '') $user['client_ip_address'] = $ip;
    $fbp = (string) ($_COOKIE['_fbp'] ?? '');
    if (preg_match('/^fb\.\d\.\d+\.\d+$/', $fbp)) $user['fbp'] = $fbp;
    $fbc = (string) ($_COOKIE['_fbc'] ?? '');
    if (preg_match('/^fb\.\d\.\d+\.[A-Za-z0-9_-]{1,500}$/', $fbc)) $user['fbc'] = $fbc;
    $src = preg_replace('/[?#].*$/s', '', $page) ?? '';
    $event = [
        'event_name' => $name, 'event_time' => time(), 'event_id' => preg_match('/^dh\.[a-z_]+\.[a-f0-9]{16}$/', $eventId) ? $eventId : meta_event_id($name),
        'action_source' => 'website', 'event_source_url' => preg_match('~^/~', $src) ? abs_url($src) : abs_url('/'), 'user_data' => $user,
    ];
    $custom = array_filter($custom, fn($v) => $v !== '' && $v !== null && $v !== []);
    if ($custom) $event['custom_data'] = $custom;
    register_shutdown_function(function () use ($event): void {
        if (function_exists('litespeed_finish_request')) @litespeed_finish_request();
        elseif (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        try {
            meta_send([$event]);
        } catch (Throwable $e) {
            error_log('[dehini] meta : ' . $e->getMessage());
        }
    });
}

/** Envoie des événements à l'API Conversions. Retourne [ok, message]. */
function meta_send(array $events): array
{
    $body = ['data' => array_values($events)];
    if (setting('meta_test_code') !== '') $body['test_event_code'] = setting('meta_test_code');
    $json = (string) json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (DH_META_LOG !== '') {
        file_put_contents((string) DH_META_LOG, $json . "\n", FILE_APPEND | LOCK_EX);
        return [true, ''];
    }
    $url = 'https://graph.facebook.com/' . META_GRAPH_VERSION . '/' . setting('meta_pixel_id') . '/events?access_token=' . rawurlencode(meta_token());
    $code = 0;
    $res = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $json, CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4]);
        $res = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
    }
    $j = json_decode($res, true);
    if ($code >= 200 && $code < 300 && is_array($j) && isset($j['events_received'])) {
        meta_set('meta_capi_ok', date('Y-m-d H:i:s'));
        return [true, ''];
    }
    $msg = is_array($j) && isset($j['error']['message']) ? (string) $j['error']['message'] : 'HTTP ' . $code;
    meta_set('meta_capi_error', date('Y-m-d H:i:s') . ' — ' . mb_substr($msg, 0, 300));
    return [false, $msg];
}
