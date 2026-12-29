<?php
/**
 * Blog : articles en français ou en arabe (une langue par article), rédigés dans l'admin avec une
 * mise en forme simple (lib/markdown.php), image de couverture facultative (dossier des données).
 */
declare(strict_types=1);

const POST_CATEGORIES = [
    'homme'    => ['fr' => 'Homme', 'ar' => 'الرجل'],
    'femme'    => ['fr' => 'Femme', 'ar' => 'المرأة'],
    'couple'   => ['fr' => 'Couple', 'ar' => 'الزوجان'],
    'conseils' => ['fr' => 'Conseils', 'ar' => 'نصائح'],
];
const POST_CAT_ICONS = ['homme' => 'microscope', 'femme' => 'heart-pulse', 'couple' => 'users', 'conseils' => 'leaf'];

function category_label(string $c, string $lang): string
{
    return POST_CATEGORIES[$c][$lang === 'ar' ? 'ar' : 'fr'] ?? '';
}

/** Articles publiés d'une langue (les plus récents d'abord). */
function posts_published(string $lang, string $cat = '', int $limit = 60): array
{
    $sql = "SELECT * FROM posts WHERE lang = ? AND status = 'published' AND published <= ?";
    $args = [$lang, time()];
    if ($cat !== '' && isset(POST_CATEGORIES[$cat])) { $sql .= ' AND category = ?'; $args[] = $cat; }
    $q = db()->prepare($sql . ' ORDER BY published DESC, id DESC LIMIT ' . max(1, $limit));
    $q->execute($args);
    return $q->fetchAll();
}

function post_by_slug(string $lang, string $slug): ?array
{
    $q = db()->prepare("SELECT * FROM posts WHERE lang = ? AND slug = ? AND status = 'published' AND published <= ?");
    $q->execute([$lang, $slug, time()]);
    $r = $q->fetch();
    return $r ?: null;
}

function posts_related(array $p, int $n = 3): array
{
    $q = db()->prepare("SELECT * FROM posts WHERE lang = ? AND status = 'published' AND published <= ? AND id <> ?
        ORDER BY (category = ?) DESC, published DESC LIMIT " . $n);
    $q->execute([$p['lang'], time(), (int) $p['id'], $p['category']]);
    return $q->fetchAll();
}

function post_cover_url(array $p): string
{
    return media_name_ok((string) $p['cover']) ? rel_url('media.php?f=' . $p['cover']) : '';
}

/** Champs d'un article (admin) → [données, erreurs]. */
function post_input(array $in): array
{
    $d = [
        'title' => one_line($in['title'] ?? '', 160),
        'lang' => in_array($in['lang'] ?? '', EF_LANGS, true) ? (string) $in['lang'] : 'fr',
        'category' => isset(POST_CATEGORIES[(string) ($in['category'] ?? '')]) ? (string) $in['category'] : '',
        'excerpt' => one_line($in['excerpt'] ?? '', 300),
        'body' => str_clean($in['body'] ?? '', 40000),
        'cover' => media_name_ok((string) ($in['cover'] ?? '')) ? (string) $in['cover'] : '',
        'status' => ($in['status'] ?? '') === 'published' ? 'published' : 'draft',
        'published' => (string) ($in['published'] ?? ''),
    ];
    $slug = slugify((string) ($in['slug'] ?? ''));
    if ($slug === '') $slug = slugify($d['title']);
    if ($slug === '') $slug = 'article-' . date('Ymd-His'); // titre entièrement en arabe
    $d['slug'] = $slug;
    $err = [];
    if (mb_strlen($d['title']) < 3) $err['title'] = 'Indiquez un titre.';
    if (mb_strlen(trim($d['body'])) < 20) $err['body'] = 'Le texte de l\'article est trop court.';
    $t = $d['published'] !== '' ? strtotime($d['published']) : false;
    $d['published'] = $t ?: null;
    return [$d, $err];
}

/* ================================================================== images */

function media_name_ok(string $f): bool
{
    return (bool) preg_match('/^[a-f0-9]{32}\.(webp|jpg|png)$/', $f);
}

/**
 * Image envoyée depuis l'admin → fichier ré-encodé (WebP, 1600 px de large au plus) dans le dossier
 * des données. Sans l'extension GD, l'image d'origine est gardée après vérification de son type.
 */
function media_save_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
        return ['error' => 'Envoi de l\'image impossible.'];
    }
    if ((int) $file['size'] > 8 * 1024 * 1024) return ['error' => 'Image trop lourde (8 Mo au plus).'];
    $info = @getimagesize((string) $file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) return ['error' => 'Format accepté : JPEG, PNG ou WebP.'];
    if (!is_dir(EF_MEDIA_DIR) && !@mkdir(EF_MEDIA_DIR, 0750, true) && !is_dir(EF_MEDIA_DIR)) return ['error' => 'Dossier des images introuvable.'];
    $base = bin2hex(random_bytes(16));
    $src = null;
    if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
        $src = @imagecreatefromstring((string) file_get_contents((string) $file['tmp_name']));
    }
    if ($src) {
        $w = imagesx($src);
        $h = imagesy($src);
        $nw = min($w, 1600);
        $nh = (int) round($h * $nw / max(1, $w));
        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $name = $base . '.webp';
        imagewebp($dst, EF_MEDIA_DIR . '/' . $name, 82);
        imagedestroy($src);
        imagedestroy($dst);
    } else {
        $name = $base . '.' . $types[$info[2]];
        if (!@move_uploaded_file((string) $file['tmp_name'], EF_MEDIA_DIR . '/' . $name)) return ['error' => 'Enregistrement de l\'image impossible.'];
    }
    @chmod(EF_MEDIA_DIR . '/' . $name, 0640);
    return ['name' => $name, 'url' => rel_url('media.php?f=' . $name)];
}
