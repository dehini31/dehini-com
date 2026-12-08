<?php
/**
 * Insights : articles rédigés dans l'admin (mise en forme simple, voir markdown.php), une adresse par
 * article (/insights/<slug>), image de couverture facultative envoyée depuis l'admin (uploads/).
 */
declare(strict_types=1);

const POST_CATEGORIES = [
    'visibilite'     => 'Visibilité digitale',
    'positionnement' => 'Positionnement de marque',
    'pme'            => 'Compétitivité des PME',
    'b2b-b2c'        => 'Marketing B2B et B2C',
    'acquisition'    => 'Acquisition de clients',
    'ia'             => 'Intelligence artificielle',
    'transformation' => 'Transformation digitale',
];

/** Articles publiés (les plus récents d'abord). */
function posts_published(string $cat = '', int $limit = 60): array
{
    $sql = "SELECT * FROM posts WHERE lang = ? AND status = 'published' AND published <= ?";
    $args = [current_lang(), time()];
    if ($cat !== '' && isset(POST_CATEGORIES[$cat])) { $sql .= ' AND category = ?'; $args[] = $cat; }
    $q = db()->prepare($sql . ' ORDER BY published DESC, id DESC LIMIT ' . max(1, $limit));
    $q->execute($args);
    return $q->fetchAll();
}

/** Articles publiés, sans jamais faire échouer la page si la base est indisponible. */
function posts_safe(int $limit): array
{
    try {
        return posts_published('', $limit);
    } catch (Throwable $e) {
        error_log('[dehini] articles : ' . $e->getMessage());
        return [];
    }
}

function post_by_slug(string $slug): ?array
{
    $q = db()->prepare("SELECT * FROM posts WHERE lang = ? AND slug = ? AND status = 'published' AND published <= ?");
    $q->execute([current_lang(), $slug, time()]);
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

/** Champs d'un article (admin) → [données, erreurs]. */
function post_input(array $in): array
{
    $d = [
        'title' => one_line($in['title'] ?? '', 160),
        'category' => isset(POST_CATEGORIES[(string) ($in['category'] ?? '')]) ? (string) $in['category'] : '',
        'excerpt' => one_line($in['excerpt'] ?? '', 300),
        'body' => str_clean($in['body'] ?? '', 60000),
        'cover' => local_img($in['cover'] ?? ''),
        'cover_alt' => one_line($in['cover_alt'] ?? '', 200),
        'status' => ($in['status'] ?? '') === 'published' ? 'published' : 'draft',
        'published' => (string) ($in['published'] ?? ''),
    ];
    $slug = slugify((string) ($in['slug'] ?? ''));
    if ($slug === '') $slug = slugify($d['title']);
    if ($slug === '') $slug = 'article-' . date('Ymd-His');
    $d['slug'] = $slug;
    $err = [];
    if (mb_strlen($d['title']) < 3) $err['title'] = 'Indiquez un titre.';
    if (mb_strlen(trim($d['body'])) < 20) $err['body'] = 'Le texte de l\'article est trop court.';
    if ($d['cover'] !== '' && mb_strlen($d['cover_alt']) < 3) $err['cover_alt'] = 'Décrivez l\'image de couverture (texte alternatif).';
    $t = $d['published'] !== '' ? strtotime($d['published']) : false;
    $d['published'] = $t ?: null;
    return [$d, $err];
}

/** Crée ou met à jour un article ; renvoie [article, erreurs]. */
function post_save(?int $id, array $in): array
{
    [$d, $err] = post_input($in);
    if ($err) return [null, $err];
    $pdo = db();
    $q = $pdo->prepare('SELECT id FROM posts WHERE lang = ? AND slug = ? AND id <> ?');
    $q->execute(['fr', $d['slug'], (int) $id]);
    if ($q->fetchColumn()) return [null, ['slug' => 'Cette adresse est déjà utilisée par un autre article.']];
    $now = time();
    $pub = $d['status'] === 'published' ? ($d['published'] ?? $now) : $d['published'];
    if ($id) {
        $pdo->prepare('UPDATE posts SET slug = ?, title = ?, excerpt = ?, body = ?, category = ?, cover = ?, cover_alt = ?, status = ?, published = ?, updated = ? WHERE id = ?')
            ->execute([$d['slug'], $d['title'], $d['excerpt'], $d['body'], $d['category'], $d['cover'], $d['cover_alt'], $d['status'], $pub, $now, $id]);
    } else {
        $pdo->prepare('INSERT INTO posts (slug, lang, title, excerpt, body, category, cover, cover_alt, status, published, created, updated) VALUES (?, \'fr\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$d['slug'], $d['title'], $d['excerpt'], $d['body'], $d['category'], $d['cover'], $d['cover_alt'], $d['status'], $pub, $now, $now]);
        $id = (int) $pdo->lastInsertId();
    }
    $s = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
    $s->execute([$id]);
    return [$s->fetch() ?: null, []];
}

function post_excerpt(array $p, int $max = 180): string
{
    return $p['excerpt'] !== '' ? (string) $p['excerpt'] : md_plain((string) $p['body'], $max);
}

/**
 * Trois premiers articles proposés, créés en **brouillon** à l'installation : à relire, modifier et publier
 * (ou supprimer) dans l'admin. Contenu éducatif sans chiffre ni étude cités.
 */
function seed_posts(PDO $pdo): void
{
    $now = time();
    $posts = [
        ['visibilite-digitale-pme-concurrent-plus-visible', 'visibilite',
         'Visibilité digitale : pourquoi une PME solide peut perdre face à un concurrent plus visible',
         'Quand un client découvre ses fournisseurs en ligne, la qualité qu\'il ne voit pas ne compte pas. Comprendre l\'écart de visibilité pour commencer à le réduire.',
         <<<MD
Beaucoup de dirigeants le constatent : un concurrent plus petit, parfois moins expérimenté, remporte des marchés qu'ils pensaient acquis. La raison est souvent simple : **il est plus visible**, et il explique mieux ce qu'il fait.

## Le client compare ce qu'il voit

Avant d'appeler un fournisseur, un acheteur cherche. Il tape un nom, un produit, une question. Il regarde un site, une page, des publications. À ce moment-là, il ne connaît ni votre savoir-faire, ni la qualité de votre service, ni vos années d'expérience : il ne connaît que ce que vous avez rendu visible.

Une entreprise peu présente en ligne laisse donc la place à celle qui l'est, même quand son offre est meilleure.

## Visibilité ne veut pas dire « être partout »

Réduire l'écart de visibilité ne consiste pas à publier tous les jours sur tous les réseaux. Il s'agit d'être présent **là où vos clients cherchent**, avec un message clair :

- un site qui explique votre offre et donne envie de vous contacter ;
- une présence sur les réseaux utiles à vos clients (pas forcément tous) ;
- des contenus qui répondent aux questions qu'ils se posent avant d'acheter ;
- une fiche d'entreprise à jour sur les moteurs de recherche et les cartes.

## Le digital réduit l'écart de visibilité, pas l'écart de capacité

Le digital ne transforme pas un atelier en grand groupe : la capacité de production, l'équipe et la logistique restent ce qu'elles sont. Mais il permet à une entreprise de taille modeste d'**occuper un espace comparable** dans les résultats de recherche, les fils d'actualité ou les messageries — et d'être prise en considération.

## Par où commencer

1. Cherchez-vous comme le ferait un client : que trouve-t-il ? Que trouve-t-il chez vos concurrents ?
2. Écrivez en une phrase ce qui vous distingue. Si c'est difficile, c'est le premier chantier.
3. Choisissez un ou deux canaux prioritaires et tenez-les dans la durée.
4. Mesurez : combien de demandes arrivent par le digital, et d'où ?

Pour savoir où vous en êtes, vous pouvez commencer par le [diagnostic de maturité digitale](/diagnostic) : quelques minutes pour repérer vos principaux axes d'amélioration.
MD],
        ['proposition-de-valeur-clarifier-positionnement', 'positionnement',
         'Proposition de valeur : cinq questions pour clarifier votre positionnement',
         'Un positionnement clair simplifie tout : vos messages, votre site, vos campagnes et le travail de vos commerciaux. Cinq questions pour le formuler.',
         <<<MD
Le positionnement, c'est la place que vous voulez occuper dans l'esprit de vos clients. Quand il est flou, chaque support raconte une histoire différente et la discussion commerciale glisse vers le prix. Quand il est clair, **tout devient plus simple**.

## 1. Pour qui êtes-vous la meilleure option ?

Pas « pour tout le monde ». Quels clients tirent le plus de valeur de votre offre ? Dans quel secteur, quelle taille d'entreprise, quelle situation ? En B2B, qui décide, qui utilise, qui paie ?

## 2. Quel problème résolvez-vous vraiment ?

Formulez-le avec les mots du client, pas avec les vôtres. Un client n'achète pas « une solution intégrée » : il veut livrer à temps, réduire ses pertes, rassurer ses propres clients.

## 3. Qu'est-ce qui vous distingue — et pouvez-vous le prouver ?

Qualité, délai, accompagnement, spécialisation, proximité… Une différence ne vaut que si elle est **démontrable** : références, réalisations, garanties, méthode, certifications réelles.

## 4. Que dit-on de vous aujourd'hui ?

Demandez à quelques clients pourquoi ils vous ont choisi. Leurs réponses sont souvent plus justes que les slogans.

## 5. Comment le dire en une phrase ?

Assemblez les réponses : *pour [cible], qui veut [résultat], nous proposons [offre] qui se distingue par [différence prouvée].* Cette phrase n'est pas forcément un slogan, c'est une boussole pour tous vos messages.

## Et ensuite ?

Une fois la proposition de valeur posée, elle se décline : page d'accueil, présentations commerciales, publications, campagnes. C'est la deuxième étape de [mon approche](/approche), juste après l'analyse du marché et des concurrents.
MD],
        ['marketing-b2b-reduire-dependance-reseau-commercial', 'b2b-b2c',
         'Marketing B2B : réduire la dépendance au seul réseau commercial',
         'Le réseau et les relations restent la force de nombreuses entreprises B2B. Le digital ne les remplace pas : il élargit le cercle et prépare la rencontre.',
         <<<MD
Dans beaucoup d'entreprises B2B, la croissance repose sur quelques relations historiques, les salons et le travail de terrain des commerciaux. Cela fonctionne — jusqu'à ce que le carnet d'adresses atteigne ses limites, ou qu'un commercial clé s'en aille.

## Le parcours d'achat B2B a changé

Avant de rencontrer un fournisseur, l'acheteur s'informe : il compare des catalogues, consulte des sites, regarde qui publie des contenus sérieux sur son métier. Quand le commercial arrive, une partie de l'opinion est déjà faite.

## Quatre leviers pour élargir le cercle

- **Un positionnement lisible** : en quelques secondes, un acheteur doit comprendre pour qui vous travaillez et pourquoi vous choisir.
- **Des supports utiles à l'acheteur** : catalogue digital, fiches techniques, réponses aux questions fréquentes, conditions claires.
- **Des contenus d'expertise** : expliquer un procédé, un choix technique, un cas d'usage. C'est le marketing éducatif : il installe la confiance avant le premier rendez-vous.
- **Un suivi des demandes** : chaque demande de devis ou de contact doit être enregistrée, suivie et relancée.

## Le digital prépare la rencontre

L'objectif n'est pas de vendre un équipement industriel en un clic, mais d'obtenir plus de conversations qualifiées et de mieux les préparer. Le commercial garde son rôle, avec des prospects mieux informés.

## Mesurer pour progresser

Combien de demandes arrivent par le site ? Par quel canal ? Combien deviennent des clients ? Ces quelques indicateurs suffisent souvent à orienter les efforts.

Pour aller plus loin, découvrez l'expertise [Marketing & Acquisition](/services/marketing-acquisition) ou la page dédiée à [l'industrie et au B2B](/secteurs/industrie-b2b).
MD],
    ];
    $ins = $pdo->prepare('INSERT OR IGNORE INTO posts (slug, lang, title, excerpt, body, category, status, published, created, updated) VALUES (?, \'fr\', ?, ?, ?, ?, \'draft\', NULL, ?, ?)');
    foreach ($posts as [$slug, $cat, $title, $excerpt, $body]) {
        $ins->execute([$slug, $title, $excerpt, $body, $cat, $now, $now]);
    }
}
