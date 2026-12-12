<?php
declare(strict_types=1);

/**
 * Vidéo d'introduction de l'application (2.3.0), gérée dans /impact/admin.html (onglet « Vidéo d'introduction »).
 *
 * - Fichier rangé à côté de la base, HORS public_html (dirname(IMPACT_DB_PATH)/intro/<sha256>.mp4) : le déploiement
 *   (cron, copie du dépôt) n'y touche jamais et rien n'y est exécutable. Jamais le nom de fichier envoyé.
 * - Métadonnées dans meta 'intro_video' : {sha256, size, enabled, updated}.
 * - Servie par api.php?action=intro_video&v=<sha256> (sha courant seulement, cache immuable).
 * - Exposée à l'application par `config` → intro {id, url, size, sha256} seulement quand elle est active ;
 *   l'application la télécharge en arrière-plan et la montre une fois par appareil et par version (sha).
 */

/** Taille maximale effective en octets : la plus petite de notre limite et des limites PHP de l'hébergeur. */
function intro_limit(): int
{
    $ini = function (string $k): int {
        $v = trim((string) ini_get($k));
        if ($v === '' || $v === '0' || $v === '-1') return PHP_INT_MAX;
        $n = (int) $v;
        switch (strtolower(substr($v, -1))) {
            case 'g': $n *= 1024; // no break
            case 'm': $n *= 1024; // no break
            case 'k': $n *= 1024;
        }
        return $n;
    };
    return min(max(1, (int) IMPACT_INTRO_MAX_MB) * 1024 * 1024, $ini('upload_max_filesize'), $ini('post_max_size'));
}

function intro_dir(): string
{
    return dirname(IMPACT_DB_PATH) . '/intro';
}

/** Métadonnées courantes, ou null s'il n'y a pas de vidéo (ou si son fichier a disparu). */
function intro_meta(): ?array
{
    $m = json_decode((string) meta_get('intro_video'), true);
    if (!is_array($m) || !preg_match('/^[a-f0-9]{64}$/', (string) ($m['sha256'] ?? ''))) return null;
    if (!is_file(intro_dir() . '/' . $m['sha256'] . '.mp4')) return null;
    return ['sha256' => (string) $m['sha256'], 'size' => (int) ($m['size'] ?? 0), 'enabled' => !empty($m['enabled']), 'updated' => (int) ($m['updated'] ?? 0)];
}

function intro_url(string $sha): string
{
    return site_url() . 'api.php?action=intro_video&v=' . $sha;
}

/** Champ `intro` de `config` : null si aucune vidéo active (l'application entre alors normalement). */
function intro_public(): ?array
{
    $m = intro_meta();
    if (!$m || !$m['enabled']) return null;
    return ['id' => substr($m['sha256'], 0, 16), 'sha256' => $m['sha256'], 'size' => $m['size'], 'url' => intro_url($m['sha256'])];
}

/** Vue de l'administration : la vidéo (active ou non), son adresse d'aperçu et la limite effective. */
function intro_admin_view(): array
{
    $m = intro_meta();
    return ['video' => $m ? $m + ['url' => intro_url($m['sha256'])] : null, 'limit' => intro_limit(), 'limit_mb' => round(intro_limit() / 1048576, 1)];
}

/**
 * Remplace la vidéo par le fichier envoyé (champ « video »). Contrôles côté serveur : taille, boîte « ftyp » d'un
 * MP4 aux octets 4 à 8 ET type détecté video/mp4 ; écriture dans un fichier temporaire puis rename() atomique.
 * L'état actif/inactif est conservé (une première vidéo est inactive : l'admin la prévisualise puis l'active).
 */
function intro_store(array $file): array
{
    // post_max_size dépassé : PHP vide $_FILES et $_POST ; le dire au lieu de « aucun fichier ».
    $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($len > intro_limit() + 65536 || in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) fail('too_big', 413);
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) fail('no_file', 400);
    $tmp = (string) $file['tmp_name'];
    $size = (int) filesize($tmp);
    if ($size <= 0) fail('no_file', 400);
    if ($size > intro_limit()) fail('too_big', 413);
    $fh = fopen($tmp, 'rb');
    $head = $fh ? (string) fread($fh, 12) : '';
    if ($fh) fclose($fh);
    $mime = class_exists('finfo') ? (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp) : '';
    if (substr($head, 4, 4) !== 'ftyp' || !in_array($mime, ['video/mp4', 'application/mp4'], true)) fail('bad_video', 415);

    $dir = intro_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) fail('generic', 500);
    $sha = hash_file('sha256', $tmp);
    $part = $dir . '/.upload-' . bin2hex(random_bytes(6));
    if (!move_uploaded_file($tmp, $part)) fail('generic', 500);
    @chmod($part, 0640);
    if (!@rename($part, "$dir/$sha.mp4")) { @unlink($part); fail('generic', 500); }

    $old = intro_meta();
    meta_set('intro_video', json_encode(['sha256' => $sha, 'size' => $size, 'enabled' => $old ? $old['enabled'] : false, 'updated' => time()]));
    if ($old && $old['sha256'] !== $sha) @unlink("$dir/{$old['sha256']}.mp4");
    return intro_admin_view();
}

function intro_set_enabled(bool $on): array
{
    $m = intro_meta();
    if (!$m) fail('not_found', 404);
    meta_set('intro_video', json_encode(['sha256' => $m['sha256'], 'size' => $m['size'], 'enabled' => $on, 'updated' => time()]));
    return intro_admin_view();
}

function intro_delete(): array
{
    $m = intro_meta();
    meta_set('intro_video', '');
    if ($m) @unlink(intro_dir() . '/' . $m['sha256'] . '.mp4');
    return intro_admin_view();
}

/** Sert la vidéo courante (sha exact, sinon 404). Sans « Range » : l'application télécharge le fichier entier. */
function intro_serve(): void
{
    $v = (string) ($_GET['v'] ?? '');
    $m = intro_meta();
    if (!$m || !preg_match('/^[a-f0-9]{64}$/', $v) || !hash_equals($m['sha256'], $v)) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(404);
        echo '{"error":"not_found"}';
        exit;
    }
    $path = intro_dir() . '/' . $m['sha256'] . '.mp4';
    @set_time_limit(0);
    header('Content-Type: video/mp4');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: public, max-age=31536000, immutable');
    header('Content-Disposition: inline; filename="intro.mp4"');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') readfile($path);
    exit;
}
