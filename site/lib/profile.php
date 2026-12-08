<?php
/**
 * Contenu personnel lu dans data.json (modifié depuis /admin) : parcours, compétences, formation, liens,
 * projets de l'admin, photo. Le fichier est lu côté serveur : la page s'affiche complète même sans
 * JavaScript, et une absence ou une erreur de data.json ne laisse jamais une page vide (valeurs de secours).
 */
declare(strict_types=1);

/** data.json décodé (mis en cache pour la requête), complété par les valeurs de secours. */
function profile(): array
{
    static $p = null;
    if ($p !== null) return $p;
    $d = [];
    $f = DH_ROOT . '/data.json';
    if (is_file($f)) {
        $j = json_decode((string) @file_get_contents($f), true);
        if (is_array($j)) $d = $j;
        else error_log('[dehini] data.json illisible : valeurs de secours utilisées');
    }
    $hero = is_array($d['hero'] ?? null) ? $d['hero'] : [];
    $p = [
        'name'       => one_line($hero['portraitName'] ?? '', 80) ?: 'Mohammed Dehini',
        'subtitle'   => one_line($hero['portraitSubtitle'] ?? '', 140),
        'lead'       => str_clean($hero['lead'] ?? '', 600),
        'job'        => one_line($hero['badgeText'] ?? '', 80),
        'employer'   => one_line($hero['badgeTag'] ?? '', 80),
        'portrait'   => local_img($hero['portraitImg'] ?? ''),
        'stats'      => array_values(array_filter(is_array($hero['stats'] ?? null) ? $hero['stats'] : [], 'is_array')),
        'experiences'=> array_values(array_filter(is_array($d['experiences'] ?? null) ? $d['experiences'] : [], 'is_array')),
        'projects'   => array_values(array_filter(is_array($d['projects'] ?? null) ? $d['projects'] : [], 'is_array')),
        'skills'     => array_values(array_filter(is_array($d['skills'] ?? null) ? $d['skills'] : [], 'is_array')),
        'education'  => array_values(array_filter(is_array($d['education'] ?? null) ? $d['education'] : [], 'is_array')),
        'marquee'    => array_values(array_filter(is_array($d['marquee'] ?? null) ? $d['marquee'] : [], 'is_array')),
        'links'      => array_values(array_filter(is_array($d['contact']['links'] ?? null) ? $d['contact']['links'] : [], 'is_array')),
        'lancer'     => is_array($d['lancer'] ?? null) ? $d['lancer'] : [],
    ];
    return $p;
}

/**
 * Image réelle uniquement : fichier envoyé depuis l'admin (uploads/) ou image du dépôt (img/). Les
 * identifiants de photos d'illustration (Unsplash) de l'ancienne page ne sont plus affichés : le site
 * ne montre que de vraies photos et de vraies captures.
 */
function local_img($v): string
{
    $v = trim((string) $v);
    if ($v === '' || strpos($v, '..') !== false) return '';
    if (preg_match('~^/?(uploads|img)/[A-Za-z0-9_\-/.]+\.(jpe?g|png|webp|gif)$~i', $v)) return '/' . ltrim($v, '/');
    return '';
}

/** PDF envoyé depuis l'admin (uploads/…pdf), sinon chaîne vide. */
function local_pdf($v): string
{
    $v = trim((string) $v);
    return preg_match('~^/?uploads/[A-Za-z0-9_\-]+\.pdf$~i', $v) ? '/' . ltrim($v, '/') : '';
}

/** Email de contact public (premier lien mailto: de data.json). */
function contact_email(): string
{
    foreach (profile()['links'] as $l) {
        if (preg_match('/^mailto:(.+)$/i', (string) ($l['href'] ?? ''), $m) && valid_email(trim($m[1]))) return trim($m[1]);
    }
    return 'dehinimohammed@gmail.com';
}

/** Profils publics (LinkedIn, GitHub…) : liens https de data.json, hors WhatsApp. */
function social_links(): array
{
    $out = [];
    foreach (profile()['links'] as $l) {
        $h = (string) ($l['href'] ?? '');
        if (!preg_match('~^https://~', $h) || preg_match('~wa\.me|whatsapp~i', $h)) continue;
        $out[] = ['href' => $h, 'label' => one_line($l['label'] ?? '', 40) ?: parse_url($h, PHP_URL_HOST), 'icon' => (string) ($l['icon'] ?? 'external-link')];
    }
    return $out;
}

/** Photo de portrait : celle de l'admin si elle existe, sinon la photo du dépôt (versions WebP). */
function portrait_img(): array
{
    $p = profile()['portrait'];
    if ($p !== '' && !preg_match('~^/img/mohammed-portrait\.jpg$~', $p) && is_file(DH_ROOT . $p)) {
        return ['src' => $p, 'srcset' => '', 'w' => 720, 'h' => 1280];
    }
    return ['src' => asset('img/portrait-720.webp'), 'srcset' => asset('img/portrait-420.webp') . ' 420w, ' . asset('img/portrait-720.webp') . ' 720w', 'w' => 720, 'h' => 1280];
}

/** Nombre d'années d'expérience annoncé dans data.json (statistique « années »), sinon 8. */
function years_xp(): int
{
    foreach (profile()['stats'] as $s) {
        if (isset($s['to']) && preg_match('/ann[ée]e/u', (string) ($s['label'] ?? ''))) return max(1, (int) $s['to']);
    }
    return 8;
}
