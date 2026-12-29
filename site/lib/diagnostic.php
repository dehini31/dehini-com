<?php
/**
 * Diagnostic de maturité digitale : 8 dimensions × 2 questions, 4 réponses notées de 0 à 3.
 * Le score est indicatif (auto-évaluation déclarative) : ce n'est ni une mesure ni une certification.
 * Le calcul fait foi côté serveur ; le navigateur le reproduit seulement pour afficher le résultat
 * sans attendre (les questions et les poids lui sont envoyés par diag_client_data()).
 */
declare(strict_types=1);

/** Profil de l'entreprise (non noté). */
function diag_profile_fields(): array
{
    return [
        'sector' => ['Secteur d\'activité', lead_sectors()],
        'size'   => ['Taille de l\'entreprise', lead_sizes()],
        'target' => ['Vos clients sont surtout…', ['b2b' => 'Des entreprises (B2B)', 'b2c' => 'Des particuliers (B2C)', 'both' => 'Les deux']],
    ];
}

/** Dimensions et questions. Chaque réponse vaut son rang (0 à 3). */
function diag_dimensions(): array
{
    return [
        'positionnement' => ['Positionnement', 'compass', [
            ['p1', 'Pouvez-vous expliquer en une phrase ce qui vous distingue de vos concurrents ?', ['Pas vraiment', 'Oui, mais chacun l\'explique à sa façon', 'Oui, c\'est clair en interne', 'Oui, et c\'est visible dans tous nos supports']],
            ['p2', 'Vos clients cibles sont-ils clairement définis (segments, besoins, décideurs) ?', ['Non, nous vendons à tous ceux qui se présentent', 'Dans les grandes lignes', 'Oui, nous connaissons nos segments', 'Oui, avec des messages adaptés à chacun']],
        ]],
        'notoriete' => ['Notoriété', 'radio', [
            ['n1', 'Quand un client potentiel cherche votre type d\'offre, vous trouve-t-il en ligne ?', ['Non, ou je ne sais pas', 'Seulement s\'il connaît déjà notre nom', 'Parfois, sur certaines recherches', 'Oui, nous apparaissons régulièrement']],
            ['n2', 'Votre entreprise est-elle connue au-delà de votre réseau habituel ?', ['Très peu', 'Localement', 'Dans notre région ou notre filière', 'Largement, sur notre marché']],
        ]],
        'site' => ['Site web', 'monitor', [
            ['s1', 'Que vous apporte votre site web aujourd\'hui ?', ['Nous n\'avons pas de site', 'Un site ancien ou rarement mis à jour', 'Un site correct mais qui génère peu de demandes', 'Un site à jour qui génère des demandes']],
            ['s2', 'Votre site est-il rapide et agréable sur téléphone ?', ['Je ne sais pas', 'Non', 'Moyennement', 'Oui, et nous l\'avons vérifié']],
        ]],
        'reseaux' => ['Réseaux sociaux', 'users', [
            ['r1', 'Votre présence sur les réseaux sociaux est…', ['Absente', 'Irrégulière', 'Régulière, sans objectif précis', 'Régulière, avec une ligne éditoriale et des objectifs']],
            ['r2', 'Les réseaux sociaux vous apportent-ils des contacts commerciaux ?', ['Jamais', 'Rarement', 'De temps en temps', 'Régulièrement']],
        ]],
        'contenu' => ['Stratégie de contenu', 'file-text', [
            ['c1', 'Publiez-vous des contenus qui expliquent la valeur de vos produits ou services (guides, démonstrations, cas clients) ?', ['Non', 'Rarement', 'Parfois', 'Régulièrement']],
            ['c2', 'Disposez-vous d\'un calendrier éditorial ?', ['Non', 'Une liste d\'idées', 'Un calendrier, peu suivi', 'Un calendrier suivi et partagé']],
        ]],
        'acquisition' => ['Acquisition de clients', 'target', [
            ['a1', 'D\'où viennent la plupart de vos nouveaux clients ?', ['Uniquement du bouche-à-oreille et des relations', 'Des salons, visites et démarchage', 'Quelques demandes arrivent en ligne', 'De plusieurs canaux digitaux que nous maîtrisons']],
            ['a2', 'Avez-vous mené des campagnes publicitaires en ligne ?', ['Jamais', 'Ponctuellement, sans suivi des résultats', 'Régulièrement, avec un suivi des coûts', 'Régulièrement, optimisées selon le coût par demande']],
        ]],
        'mesure' => ['Mesure des performances', 'gauge', [
            ['m1', 'Suivez-vous des indicateurs (visites, demandes, coût par contact, conversions) ?', ['Aucun', 'Quelques chiffres, de temps en temps', 'Oui, chaque mois', 'Oui, dans un tableau de bord partagé']],
            ['m2', 'Savez-vous combien vous coûte l\'acquisition d\'un nouveau client ?', ['Non', 'Une idée approximative', 'Oui, pour certains canaux', 'Oui, pour chaque canal']],
        ]],
        'organisation' => ['Organisation & automatisation', 'workflow', [
            ['o1', 'Comment sont suivies les demandes de vos prospects ?', ['Pas de suivi particulier', 'Carnet ou tableur personnel', 'Un outil partagé par l\'équipe', 'Un CRM avec des relances organisées']],
            ['o2', 'Automatisez-vous des tâches répétitives (réponses, relances, rapports) ?', ['Non', 'Très peu', 'Quelques-unes', 'Oui, plusieurs processus sont automatisés']],
        ]],
    ];
}

/** Paliers du score global [minimum, nom, phrase]. */
function diag_levels(): array
{
    return [
        [0, 'Fondations à poser', 'Votre présence digitale reste à construire : c\'est aussi la marge de progression la plus forte.'],
        [35, 'Présence à structurer', 'Des bases existent, mais elles ne travaillent pas encore ensemble au service de vos ventes.'],
        [60, 'Croissance à accélérer', 'Votre présence est solide : l\'enjeu est maintenant d\'en tirer plus d\'opportunités, de façon mesurable.'],
        [80, 'Maturité avancée', 'Vous êtes bien outillé : l\'optimisation fine et l\'automatisation feront la différence.'],
    ];
}

/** Recommandation principale par dimension (affichée pour les axes les plus faibles). */
function diag_recos(): array
{
    return [
        'positionnement' => 'Formuler votre proposition de valeur et vos cibles prioritaires : c\'est la base de tous vos messages.',
        'notoriete' => 'Construire un plan de notoriété progressif, d\'abord là où vos clients cherchent déjà.',
        'site' => 'Faire de votre site un outil commercial : offre claire, preuves, appels à l\'action et formulaires qualifiants.',
        'reseaux' => 'Donner un objectif et une ligne éditoriale à vos réseaux sociaux, reliés à vos offres.',
        'contenu' => 'Expliquer votre valeur par des contenus éducatifs réguliers : guides, démonstrations, cas concrets.',
        'acquisition' => 'Ouvrir un canal d\'acquisition digital mesurable, en complément de votre réseau.',
        'mesure' => 'Mettre en place quelques indicateurs simples et un tableau de bord pour décider sur des faits.',
        'organisation' => 'Centraliser le suivi des prospects et automatiser les relances et les rapports.',
    ];
}

/**
 * Nettoie les réponses reçues et calcule les scores. Renvoie [réponses, scores par dimension (0–100), score
 * global (0–100), nombre de réponses manquantes].
 */
function diag_score(array $in): array
{
    $answers = [];
    $scores = [];
    $missing = 0;
    foreach (diag_dimensions() as $dim => [, , $qs]) {
        $sum = 0;
        foreach ($qs as [$id, , $opts]) {
            $v = $in[$id] ?? null;
            if (is_string($v) && preg_match('/^[0-3]$/', $v)) $v = (int) $v;
            if (is_int($v) && $v >= 0 && $v < count($opts)) {
                $answers[$id] = $v;
                $sum += $v;
            } else {
                $missing++;
            }
        }
        $scores[$dim] = (int) round($sum / (3 * count($qs)) * 100);
    }
    $global = (int) round(array_sum($scores) / max(1, count($scores)));
    return [$answers, $scores, $global, $missing];
}

function diag_level(int $score): array
{
    $lvl = diag_levels()[0];
    foreach (diag_levels() as $l) if ($score >= $l[0]) $lvl = $l;
    return $lvl;
}

/** Les axes d'amélioration : les trois dimensions les plus faibles (ordre des dimensions à égalité). */
function diag_priorities(array $scores, int $n = 3): array
{
    $order = array_flip(array_keys(diag_dimensions()));
    $keys = array_keys($scores);
    usort($keys, fn($a, $b) => [$scores[$a], $order[$a]] <=> [$scores[$b], $order[$b]]);
    return array_slice($keys, 0, $n);
}

/** Données transmises au navigateur pour le parcours interactif. */
function diag_client_data(): array
{
    $dims = [];
    foreach (diag_dimensions() as $k => [$label, $icon, $qs]) {
        $dims[] = ['key' => $k, 'label' => $label, 'q' => array_map(fn($q) => $q[0], $qs)];
    }
    return ['dims' => $dims, 'levels' => diag_levels(), 'recos' => diag_recos()];
}

/** Profil nettoyé (valeurs hors liste ignorées). */
function diag_profile_clean(array $in): array
{
    $out = [];
    foreach (diag_profile_fields() as $k => [, $opts]) {
        $v = (string) ($in[$k] ?? '');
        $out[$k] = isset($opts[$v]) ? $v : '';
    }
    return $out;
}

/** Enregistre un diagnostic terminé (anonyme) et renvoie [id, jeton]. */
function diag_save(array $profile, array $answers, array $scores, int $global, array $attr): array
{
    $tok = token(12);
    // Diagnostics anonymes (sans demande associée) : conservés deux ans au plus (politique de confidentialité).
    db()->prepare('DELETE FROM diagnostics WHERE lead_id IS NULL AND created < ?')->execute([time() - 730 * 86400]);
    db()->prepare('INSERT INTO diagnostics (token, sector, size, target, answers, scores, score, source, utm, created) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$tok, $profile['sector'], $profile['size'], $profile['target'], json_encode($answers), json_encode($scores), $global,
            $attr['source'], json_encode(array_filter([
                'utm_source' => $attr['utm_source'], 'utm_medium' => $attr['utm_medium'], 'utm_campaign' => $attr['utm_campaign'],
                'utm_term' => $attr['utm_term'], 'utm_content' => $attr['utm_content'], 'landing' => $attr['landing'], 'referrer' => $attr['referrer'],
            ])), time()]);
    return [(int) db()->lastInsertId(), $tok];
}

function diag_by_token(string $tok): ?array
{
    if (!preg_match('/^[a-f0-9]{24}$/', $tok)) return null;
    $s = db()->prepare('SELECT * FROM diagnostics WHERE token = ?');
    $s->execute([$tok]);
    $r = $s->fetch();
    return $r ?: null;
}

/** Résumé lisible d'un diagnostic (alerte email, admin). */
function diag_summary(array $scores, int $global): string
{
    $dims = diag_dimensions();
    $lines = ['Score global indicatif : ' . $global . '/100 (' . diag_level($global)[1] . ')'];
    foreach ($scores as $k => $v) $lines[] = '- ' . ($dims[$k][0] ?? $k) . ' : ' . $v . '/100';
    return implode("\n", $lines);
}
