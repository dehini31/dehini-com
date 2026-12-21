<?php
/**
 * Contenus stratégiques du site (versionnés avec le code) : constat, levier digital, méthode, expertises,
 * secteurs et études de cas. Règle éditoriale : aucun chiffre, résultat ou témoignage qui ne soit pas
 * vérifiable. Les études de cas ne reprennent que des faits connus (missions décrites dans data.json et
 * plateformes en ligne de ce dépôt) ; les résultats chiffrés non publiés ne sont pas évoqués.
 */
declare(strict_types=1);

/** Les six constats de la page d'accueil. */
function constats(): array
{
    return [
        ['eye-off', 'Une visibilité insuffisante', 'Vos clients cherchent d\'abord en ligne : un nom, un produit, un avis. Quand vous n\'y êtes pas, l\'opportunité va à celui qui apparaît.'],
        ['compass', 'Un positionnement flou', 'Si votre offre ressemble à toutes les autres, la discussion se résume vite au prix — même quand votre savoir-faire vaut plus.'],
        ['handshake', 'La croissance repose sur le carnet d\'adresses', 'Le réseau et le bouche-à-oreille restent précieux, mais ils plafonnent : ils n\'amènent pas de nouveaux clients au rythme dont l\'entreprise a besoin.'],
        ['users', 'Des concurrents plus visibles', 'Parfois moins solides, souvent mieux présentés : ils occupent l\'espace digital et deviennent la référence par défaut.'],
        ['puzzle', 'Une valeur mal comprise', 'Qualité, expertise, service : ce qui n\'est pas expliqué n\'est pas perçu. Le client compare ce qu\'il voit, pas ce que vous savez faire.'],
        ['layers', 'Une présence sans stratégie', 'Un site, une page, quelques publications… mais pas d\'objectif clair, pas de mesure et pas de suite commerciale.'],
    ];
}

/**
 * Situations de départ (accueil, « Par où commencer ? ») : le visiteur choisit ce qui lui ressemble, voit ce que
 * cela révèle souvent, ce qui peut aider (prestations existantes de services()), un exemple réel (cases()),
 * puis peut écrire avec ses besoins présélectionnés (/contact?situation=…). Aucun chiffre ni promesse.
 * 'help' : [clé d'expertise, titre exact d'une prestation de cette expertise].
 */
function situations(): array
{
    $c = constats();
    return [
        'invisible' => ['icon' => 'eye-off', 'label' => 'On ne nous trouve pas en ligne', 'reveal' => $c[0][2],
            'help' => [['ecosysteme-digital', 'Sites web et plateformes'], ['ecosysteme-digital', 'Réseaux sociaux'], ['strategie-branding', 'Notoriété']],
            'need' => 'ecosysteme-digital', 'goal' => 'visibilite', 'case' => 'elbahi-ferti'],
        'ressemble' => ['icon' => 'compass', 'label' => 'Notre offre ressemble à celle des concurrents', 'reveal' => $c[1][2],
            'help' => [['strategie-branding', 'Benchmark concurrentiel'], ['strategie-branding', 'Positionnement de marque'], ['strategie-branding', 'Identité digitale']],
            'need' => 'strategie-branding', 'goal' => 'positionnement', 'case' => 'build-prom'],
        'bouche-a-oreille' => ['icon' => 'handshake', 'label' => 'Nos clients viennent surtout du bouche-à-oreille', 'reveal' => $c[2][2],
            'help' => [['marketing-acquisition', 'Génération de prospects'], ['marketing-acquisition', 'Campagnes publicitaires'], ['ecosysteme-digital', 'Outils de suivi commercial']],
            'need' => 'marketing-acquisition', 'goal' => 'prospects', 'case' => 'rotinia'],
        'concurrents' => ['icon' => 'users', 'label' => 'Nos concurrents sont plus visibles que nous', 'reveal' => $c[3][2],
            'help' => [['strategie-branding', 'Benchmark concurrentiel'], ['marketing-acquisition', 'Stratégie de contenu'], ['marketing-acquisition', 'Community management']],
            'need' => 'marketing-acquisition', 'goal' => 'visibilite', 'case' => 'two-b-textile'],
        'incompris' => ['icon' => 'puzzle', 'label' => 'Nos clients ne comprennent pas ce que nous valons', 'reveal' => $c[4][2],
            'help' => [['marketing-acquisition', 'Marketing éducatif'], ['strategie-branding', 'Stratégies B2B et B2C'], ['marketing-acquisition', 'Stratégie de contenu']],
            'need' => 'strategie-branding', 'goal' => 'positionnement', 'case' => 'yinvesti'],
        'sans-demandes' => ['icon' => 'layers', 'label' => 'Nous avons un site et des réseaux, mais peu de demandes', 'reveal' => $c[5][2],
            'help' => [['ecosysteme-digital', 'Infrastructure marketing'], ['marketing-acquisition', 'Analyse des performances'], ['ia-automatisation', 'Tableaux de bord']],
            'need' => 'marketing-acquisition', 'goal' => 'structurer', 'case' => 'swanbida'],
        'temps' => ['icon' => 'clock', 'label' => 'Nous perdons du temps en saisies et en relances',
            'reveal' => 'Quand les demandes, les commandes et les chiffres passent par des copier-coller, le temps part dans la saisie plutôt que dans le client, et les erreurs suivent.',
            'help' => [['ia-automatisation', 'Automatisation des processus'], ['ia-automatisation', 'Intégration des outils'], ['ia-automatisation', 'Tableaux de bord']],
            'need' => 'ia-automatisation', 'goal' => 'automatiser', 'case' => 'dowaya-manager'],
        'lancement' => ['icon' => 'rocket', 'label' => 'Nous avons une marque ou une plateforme à lancer',
            'reveal' => 'Un lancement se prépare avant la mise en ligne : à qui il s\'adresse, ce qui le distingue, comment il sera trouvé et comment les demandes seront suivies.',
            'help' => [['strategie-branding', 'Positionnement de marque'], ['ecosysteme-digital', 'Sites web et plateformes'], ['ecosysteme-digital', 'Applications métiers']],
            'need' => 'ecosysteme-digital', 'goal' => 'lancement', 'case' => 'maillage'],
        'pas-encore' => ['icon' => 'lightbulb', 'label' => 'Je ne sais pas encore par où commencer',
            'reveal' => 'C\'est normal : visibilité, offre, outils et suivi se mélangent souvent. Le diagnostic en ligne pose 16 questions sur huit dimensions et vous donne vos trois priorités, sans demander vos coordonnées.',
            'help' => [], 'need' => 'diagnostic', 'goal' => '', 'case' => ''],
    ];
}

/** Prestations « ce qui peut aider » d'une situation : [titre, description, clé d'expertise]. */
function situation_help(array $sit): array
{
    $svc = services();
    $out = [];
    foreach ($sit['help'] as [$k, $title]) {
        foreach ($svc[$k]['items'] ?? [] as [$t, $d]) if ($t === $title) $out[] = [$t, $d, $k];
    }
    return $out;
}

/** La méthode en six étapes (page d'accueil : résumé ; page Approche : détail). */
function approche(): array
{
    return [
        ['slug' => 'comprendre', 'short' => 'J\'examine les demandes reçues, les recherches des acheteurs et les offres concurrentes.',
         'verb' => 'Comprendre', 'title' => 'Analyse de l\'entreprise, du marché et des concurrents',
         'text' => 'Tout commence par l\'écoute : votre offre, vos clients, vos équipes commerciales, votre marché et la façon dont vos concurrents se présentent.',
         'points' => ['Entretiens avec la direction et les équipes commerciales', 'Étude de marché et benchmark concurrentiel (messages, canaux, présence en ligne)', 'Audit de votre présence digitale actuelle', 'Identification des clients et des segments les plus rentables'],
         'deliverable' => 'Diagnostic stratégique et cartographie concurrentielle'],
        ['slug' => 'positionner', 'short' => 'Je précise pour qui l\'offre est pertinente et ce qui peut faire pencher la décision.',
         'verb' => 'Positionner', 'title' => 'Brand positioning et proposition de valeur',
         'text' => 'Nous définissons la place que vous voulez occuper : pour qui, contre quoi, avec quelle promesse et quelles preuves.',
         'points' => ['Cibles prioritaires, B2B et/ou B2C', 'Proposition de valeur et éléments de différenciation', 'Architecture des messages et ton de la marque', 'Preuves à mettre en avant : savoir-faire, références, garanties'],
         'deliverable' => 'Plateforme de marque et proposition de valeur'],
        ['slug' => 'sensibiliser', 'short' => 'Je transforme les questions fréquentes en explications, démonstrations ou comparatifs.',
         'verb' => 'Sensibiliser', 'title' => 'Brand awareness et éducation du client',
         'text' => 'Avant de vendre, il faut faire comprendre. Le marketing éducatif rend votre valeur lisible pour ceux qui ne la connaissent pas encore.',
         'points' => ['Ligne éditoriale et sujets qui répondent aux questions des clients', 'Contenus pédagogiques : guides, démonstrations, cas d\'usage', 'Présence là où vos décideurs s\'informent', 'Plan de notoriété progressif'],
         'deliverable' => 'Plan de notoriété et ligne éditoriale'],
        ['slug' => 'construire', 'short' => 'Je relie les pages, formulaires et outils nécessaires pour traiter une demande.',
         'verb' => 'Construire', 'title' => 'Création de l\'écosystème digital',
         'text' => 'Nous mettons en place les outils qui portent votre stratégie, reliés entre eux et pensés pour générer des demandes.',
         'points' => ['Site web ou plateforme, pages de services', 'Messagerie professionnelle et réseaux sociaux', 'Mesure d\'audience et suivi des conversions', 'Outils de suivi commercial (demandes, relances, tableau de bord)'],
         'deliverable' => 'Écosystème digital opérationnel'],
        ['slug' => 'developper', 'short' => 'Je choisis les canaux où les prospects cherchent déjà des réponses et je lance les campagnes.',
         'verb' => 'Développer', 'title' => 'Marketing, communication et acquisition B2B/B2C',
         'text' => 'Une fois les bases posées, nous allons chercher les clients : contenus, campagnes et prospection, avec un objectif mesurable.',
         'points' => ['Campagnes publicitaires (Meta, TikTok, Google)', 'Stratégie de contenu et community management', 'Génération et qualification de prospects', 'Coordination avec vos équipes commerciales'],
         'deliverable' => 'Plan d\'acquisition et campagnes'],
        ['slug' => 'optimiser', 'short' => 'Je compare les demandes qualifiées et les ventes obtenues par canal pour ajuster les actions.',
         'verb' => 'Optimiser', 'title' => 'Analyse des performances et amélioration continue',
         'text' => 'Ce qui se mesure s\'améliore. Nous suivons les bons indicateurs et ajustons ce qui ne fonctionne pas.',
         'points' => ['Indicateurs utiles : demandes, coût par contact, conversions', 'Rapports réguliers et lisibles', 'Tests et ajustements des messages, des pages et des campagnes', 'Automatisation des tâches répétitives'],
         'deliverable' => 'Tableau de bord et feuille de route d\'amélioration'],
    ];
}

/** Parcours affiché sur l'accueil (« Mon parcours ») : [année, poste, entreprise, ce que j'y ai fait]. */
function parcours(): array
{
    return [
        [2026, 'Responsable marketing', 'SPA Yinvesti', 'Je travaille sur la stratégie de contenu, les campagnes d\'acquisition et les événements autour du financement participatif en Algérie.'],
        [2024, 'Responsable des ventes en ligne', 'Rotinia', 'J\'ai géré la boutique Shopify, les campagnes Meta et TikTok et le suivi des commandes jusqu\'à la livraison.'],
        [2023, 'Responsable de marque', 'Build Prom', 'Dans la promotion immobilière, j\'ai travaillé sur l\'identité visuelle et les campagnes de notoriété, en coordination avec les équipes créatives.'],
        [2022, 'Cofondateur et gérant', 'SARL Dowaya', 'J\'ai cofondé une entreprise de santé numérique autour d\'une plateforme qui relie patients, médecins et pharmacies pour faciliter la recherche de médicaments disponibles.'],
        [2019, 'Chargé de communication', 'TWO-B Textile', 'J\'ai travaillé sur la présentation d\'un fabricant de linge de bain auprès de ses clients professionnels.'],
        [2017, 'Graphiste', 'Futur Print · NewCom', 'J\'ai commencé ma carrière en concevant des supports de communication visuelle pour l\'impression.'],
    ];
}

/**
 * Cartes de la page « Mes projets », dans l'ordre affiché : étude de cas => [nom affiché, rubrique, texte,
 * lien supplémentaire [adresse, libellé] ou null]. Le filtre (en entreprise, pour un client, projets
 * personnels) suit le type de l'étude de cas.
 */
function projets(): array
{
    return [
        'elbahi-ferti' => ['ELBAHI FERTI', 'Santé · Site bilingue', 'J\'ai conçu les parcours des patients, des médecins et du laboratoire. Les demandes de rendez-vous passent par un formulaire ou WhatsApp.', ['https://el-bahi.com/', 'Visiter el-bahi.com']],
        'yinvesti' => ['Yinvesti', 'Financement participatif', 'J\'ai adapté les contenus et les campagnes aux questions distinctes des investisseurs et des entrepreneurs à la recherche de financement.', null],
        'maillage' => ['Maillage', 'Distribution', 'J\'ai réuni points de vente, catalogue et disponibilité des produits pour que les acheteurs puissent trouver un article près de chez eux.', null],
        'studioma' => ['Studioma', 'Plateforme collaborative', 'J\'ai conçu un espace où les équipes de contenu organisent la production et recueillent les validations des clients.', null],
        'build-prom' => ['Build Prom', 'Immobilier', 'J\'ai travaillé sur l\'identité visuelle et coordonné les équipes créatives autour des campagnes de notoriété.', null],
        'two-b-textile' => ['TWO-B Textile', 'Industrie · B2B', 'J\'ai travaillé sur la communication d\'un fabricant de linge de bain auprès des acheteurs professionnels.', null],
        'rotinia' => ['Rotinia', 'Commerce en ligne', 'J\'ai piloté la boutique Shopify, les campagnes publicitaires et le suivi des commandes avec paiement à la livraison.', null],
        'swanbida' => ['Swanbida', 'Commerce mobile', 'J\'ai conçu une boutique bilingue adaptée aux visiteurs qui découvrent le produit sur les réseaux sociaux depuis leur téléphone.', null],
        'defi-impact' => ['Défi Impact', 'Application interactive', 'J\'ai imaginé un parcours de mille expériences à explorer seul ou à plusieurs, pour découvrir ce qui nous a marqués.', ['/impact/', 'Ouvrir le projet']],
        'dowaya-manager' => ['Dowaya Manager', 'Logiciel de gestion', 'J\'ai transformé les besoins rencontrés dans la vente en ligne en outils de suivi des commandes et de l\'activité commerciale.', null],
    ];
}

/** Les quatre expertises (pages /services/<slug>). */
function services(): array
{
    return [
        'strategie-branding' => [
            'n' => '01', 'icon' => 'compass', 'name' => 'Stratégie & Branding',
            'need' => 'Clarifier ce qui vous distingue',
            'pitch' => 'Quand les clients comparent uniquement les prix, je cherche avec vous ce qui mérite d\'être mieux expliqué.',
            'example' => 'build-prom',
            'h1' => 'Stratégie marketing et *branding* pour entreprises',
            'seo_title' => 'Stratégie marketing et branding pour entreprises en Algérie',
            'desc' => 'Études de marché, benchmark concurrentiel, brand positioning et brand awareness : clarifier votre place sur le marché avant d\'investir dans la visibilité.',
            'short' => 'Clarifier votre marché, votre différence et la manière d\'en parler.',
            'intro' => 'Avant d\'investir dans la visibilité, il faut savoir quoi rendre visible. Je vous aide à comprendre votre marché, à définir ce qui vous distingue et à le formuler pour vos clients B2B comme B2C.',
            'items' => [
                ['Études de marché', 'Comprendre la demande, les attentes et les comportements d\'achat de vos clients.'],
                ['Benchmark concurrentiel', 'Analyser comment vos concurrents se présentent, où ils sont visibles et ce qu\'ils laissent de côté.'],
                ['Positionnement de marque', 'Définir la place que vous voulez occuper et la promesse qui la porte.'],
                ['Notoriété', 'Planifier la façon de vous faire connaître, étape par étape, auprès des bonnes cibles.'],
                ['Identité digitale', 'Traduire votre marque en ligne : ton, visuels, cohérence entre les canaux.'],
                ['Stratégies B2B et B2C', 'Adapter les messages et les parcours à chaque type de client et de décideur.'],
            ],
            'deliverables' => ['Diagnostic stratégique', 'Cartographie concurrentielle', 'Plateforme de marque', 'Proposition de valeur', 'Plan de notoriété', 'Charte de l\'identité digitale'],
            'for' => ['Une PME solide mais peu visible face à des concurrents plus présents', 'Une entreprise qui se lance sur un nouveau marché ou une nouvelle cible', 'Une offre technique ou B2B difficile à expliquer simplement'],
            'cases' => ['build-prom', 'two-b-textile', 'yinvesti'],
        ],
        'ecosysteme-digital' => [
            'n' => '02', 'icon' => 'network', 'name' => 'Écosystème digital',
            'need' => 'Être trouvé et recevoir des demandes',
            'pitch' => 'Je construis le parcours entre la découverte de votre offre et la première réponse de votre équipe.',
            'example' => 'elbahi-ferti',
            'h1' => 'Sites, plateformes et *outils digitaux* professionnels',
            'seo_title' => 'Création de sites web, plateformes et outils digitaux professionnels',
            'desc' => 'Sites web, plateformes, applications métiers, messagerie professionnelle, réseaux sociaux et outils de suivi commercial : un écosystème digital relié à vos objectifs.',
            'short' => 'Construire les outils qui portent votre stratégie et génèrent des demandes.',
            'intro' => 'Un site isolé ne suffit pas. Je conçois des écosystèmes digitaux cohérents — site, plateformes, outils internes et suivi — pensés pour transformer les visites en demandes et les demandes en clients.',
            'items' => [
                ['Sites web et plateformes', 'Sites vitrines, pages de services, plateformes en ligne : rapides, référencés et faciles à faire évoluer.'],
                ['Applications métiers', 'Outils sur mesure pour vos équipes : gestion des demandes, des commandes, des points de vente.'],
                ['Messagerie professionnelle', 'Adresses à votre nom de domaine, WhatsApp Business et réponses organisées.'],
                ['Réseaux sociaux', 'Pages professionnelles cohérentes avec votre positionnement et reliées à votre site.'],
                ['Infrastructure marketing', 'Mesure d\'audience, pixels et API de conversion installés proprement, dans le respect du consentement.'],
                ['Outils de suivi commercial', 'Tableaux de suivi des prospects, relances et indicateurs partagés avec l\'équipe.'],
            ],
            'deliverables' => ['Site ou plateforme en ligne', 'Pages de services et de conversion', 'Formulaires reliés à un suivi des demandes', 'Plan de marquage (événements mesurés)', 'Documentation et prise en main'],
            'for' => ['Une entreprise dont le site ne génère aucune demande', 'Une organisation qui gère encore ses demandes à la main', 'Un projet de plateforme ou d\'outil métier à lancer'],
            'cases' => ['maillage', 'studioma', 'elbahi-ferti', 'swanbida'],
        ],
        'marketing-acquisition' => [
            'n' => '03', 'icon' => 'megaphone', 'name' => 'Marketing & Acquisition',
            'need' => 'Attirer de nouveaux clients',
            'pitch' => 'Je relie les contenus et les campagnes aux demandes reçues pour identifier les canaux qui amènent des prospects qualifiés.',
            'example' => 'rotinia',
            'h1' => 'Marketing digital et *acquisition* de clients B2B et B2C',
            'seo_title' => 'Marketing digital et acquisition de clients B2B et B2C',
            'desc' => 'Marketing éducatif, stratégie de contenu, community management, campagnes publicitaires et génération de prospects, pilotés par des indicateurs utiles.',
            'short' => 'Attirer, convaincre et convertir les bons clients, de façon mesurable.',
            'intro' => 'La visibilité n\'a de valeur que si elle crée des opportunités. Je construis des dispositifs d\'acquisition qui expliquent votre valeur, attirent des prospects qualifiés et se pilotent avec des indicateurs clairs.',
            'items' => [
                ['Marketing éducatif', 'Faire comprendre votre offre avant de la vendre : guides, démonstrations, réponses aux objections.'],
                ['Stratégie de contenu', 'Sujets, formats et calendrier alignés sur les questions de vos clients.'],
                ['Community management', 'Une présence régulière, professionnelle et cohérente sur les réseaux utiles.'],
                ['Campagnes publicitaires', 'Meta Ads, TikTok Ads et Google Ads, ciblées et suivies jusqu\'à la demande.'],
                ['Génération de prospects', 'Pages dédiées, formulaires qualifiants et suivi des contacts B2B et B2C.'],
                ['Analyse des performances', 'Coût par contact, taux de conversion, canaux qui rapportent : décider sur des faits.'],
            ],
            'deliverables' => ['Plan d\'acquisition', 'Calendrier éditorial', 'Campagnes et visuels', 'Pages de campagne', 'Rapports de performance'],
            'for' => ['Une entreprise qui dépend uniquement de son réseau commercial', 'Une marque qui publie sans résultats commerciaux', 'Un lancement de produit ou d\'offre à faire connaître'],
            'cases' => ['rotinia', 'yinvesti', 'swanbida'],
        ],
        'ia-automatisation' => [
            'n' => '04', 'icon' => 'bot', 'name' => 'IA & Automatisation',
            'need' => 'Réduire les tâches répétitives',
            'pitch' => 'Je repère les ressaisies et les relances manuelles, puis je relie les outils utilisés par vos équipes.',
            'example' => 'dowaya-manager',
            'h1' => 'Intelligence artificielle et *automatisation* pour les entreprises',
            'seo_title' => 'Intelligence artificielle et automatisation des entreprises',
            'desc' => 'Automatisation des processus, assistants intelligents, tableaux de bord et solutions métiers sur mesure : gagner du temps et décider plus vite.',
            'short' => 'Gagner du temps, fiabiliser les processus et mieux décider.',
            'intro' => 'L\'IA et l\'automatisation ne remplacent pas votre savoir-faire : elles libèrent du temps pour l\'exercer. J\'identifie les tâches répétitives, je relie vos outils et je construis des tableaux de bord qui éclairent les décisions.',
            'items' => [
                ['Automatisation des processus', 'Relances, confirmations, rapports, synchronisations : ce qui se répète peut s\'automatiser.'],
                ['Assistants intelligents', 'Assistants conversationnels et outils d\'IA générative adaptés à vos usages.'],
                ['Tableaux de bord', 'Vos indicateurs commerciaux et marketing réunis, à jour, lisibles.'],
                ['Solutions métiers personnalisées', 'Des outils conçus autour de vos processus, pas l\'inverse.'],
                ['Intégration des outils', 'Relier site, CRM, messagerie, publicité et logistique pour éviter les doubles saisies.'],
            ],
            'deliverables' => ['Cartographie des processus', 'Automatisations en production', 'Tableau de bord', 'Assistant ou outil sur mesure', 'Formation des équipes'],
            'for' => ['Une équipe qui perd du temps en saisies et relances manuelles', 'Une direction qui manque d\'indicateurs fiables', 'Une entreprise qui veut tirer parti de l\'IA concrètement'],
            'cases' => ['dowaya-manager', 'studioma', 'yinvesti'],
        ],
    ];
}

/** Pages sectorielles (destinées aussi aux campagnes publicitaires). */
function secteurs(): array
{
    return [
        'immobilier' => [
            'icon' => 'building-2', 'name' => 'Promotion immobilière',
            'h1' => 'Marketing digital pour la *promotion immobilière*',
            'seo_title' => 'Marketing digital pour promoteurs immobiliers en Algérie',
            'desc' => 'Notoriété du promoteur, mise en valeur des programmes, campagnes ciblées et suivi des acquéreurs : une stratégie digitale pour la promotion immobilière.',
            'intro' => 'Un logement s\'achète sur la confiance. Quand le programme n\'est pas encore construit, c\'est la marque du promoteur, la clarté de l\'information et la qualité du suivi qui font la différence.',
            'challenges' => ['Des cycles de décision longs et des acheteurs qui comparent beaucoup', 'Un projet parfois vendu sur plan, difficile à rendre concret', 'Des demandes nombreuses mais peu qualifiées', 'Une concurrence locale qui communique de plus en plus'],
            'answers' => ['Une marque de promoteur cohérente et rassurante sur tous les supports', 'Des pages par programme : plans, avancement, conditions, questions fréquentes', 'Des campagnes géolocalisées et des formulaires qui qualifient le projet de l\'acheteur', 'Un suivi des demandes et des relances (WhatsApp, appels, rendez-vous)'],
            'experience' => 'J\'ai été responsable de marque d\'un promoteur immobilier (BUILD PROM) : identité visuelle, plans marketing pour accroître la notoriété et coordination des équipes créatives.',
            'cases' => ['build-prom'], 'services' => ['strategie-branding', 'marketing-acquisition', 'ecosysteme-digital'],
        ],
        'industrie-b2b' => [
            'icon' => 'factory', 'name' => 'Industrie & B2B',
            'h1' => 'Marketing *B2B* pour industriels et entreprises de services',
            'seo_title' => 'Marketing B2B en Algérie pour industriels et entreprises de services',
            'desc' => 'Positionnement, catalogues et fiches produits, contenus experts, LinkedIn et génération de prospects : réduire la dépendance aux seules relations commerciales.',
            'intro' => 'Beaucoup d\'industriels ont un vrai savoir-faire et une croissance qui repose sur quelques relations historiques. Le digital permet d\'élargir le cercle sans renoncer à la relation.',
            'challenges' => ['Une dépendance aux salons, aux visites et au carnet d\'adresses', 'Des offres techniques difficiles à expliquer', 'Plusieurs décideurs à convaincre dans chaque entreprise cliente', 'Des catalogues et fiches produits dispersés ou dépassés'],
            'answers' => ['Un positionnement clair et des preuves : savoir-faire, capacités, références', 'Un catalogue digital et des fiches produits utiles aux acheteurs', 'Des contenus experts et une présence LinkedIn régulière', 'Des pages de demande de devis et un suivi des prospects'],
            'experience' => 'Chez TWO-B Textile, j\'ai mené avec la direction commerciale la communication B2B de la marque : photos, fiches produits, catalogues et campagnes.',
            'cases' => ['two-b-textile'], 'services' => ['strategie-branding', 'marketing-acquisition', 'ia-automatisation'],
        ],
        'commerce-distribution' => [
            'icon' => 'store', 'name' => 'Commerce & distribution',
            'h1' => 'Stratégie digitale pour le *commerce*, l\'e-commerce et la distribution',
            'seo_title' => 'Stratégie digitale pour le commerce, l\'e-commerce et la distribution',
            'desc' => 'Boutique en ligne, paiement à la livraison, campagnes Meta et TikTok, réseaux de points de vente et outils de gestion : vendre mieux, en ligne et en magasin.',
            'intro' => 'Vendre en ligne en Algérie a ses règles : paiement à la livraison, confirmation des commandes, logistique, coût de la publicité. Je les connais pour avoir lancé mes propres marques.',
            'challenges' => ['Un coût d\'acquisition publicitaire à maîtriser', 'Des commandes à confirmer et à livrer partout dans le pays', 'Des points de vente peu visibles pour les clients qui cherchent un produit', 'Des données dispersées entre boutique, publicité et logistique'],
            'answers' => ['Une boutique pensée pour le mobile et la conversion', 'Des campagnes Meta et TikTok pilotées par les indicateurs', 'Des outils de commande, de confirmation et de suivi logistique', 'La mise en avant des points de vente et de leur disponibilité'],
            'experience' => 'J\'ai lancé trois marques e-commerce (dont Rotinia et Swanbida), fondé Dowaya Manager pour les e-commerçants et conçu Maillage pour les réseaux de distribution.',
            'cases' => ['rotinia', 'swanbida', 'dowaya-manager', 'maillage'], 'services' => ['marketing-acquisition', 'ecosysteme-digital', 'ia-automatisation'],
        ],
        'sante' => [
            'icon' => 'stethoscope', 'name' => 'Santé & laboratoires',
            'h1' => 'Présence digitale pour *cliniques*, laboratoires et professionnels de santé',
            'seo_title' => 'Présence digitale pour cliniques et laboratoires',
            'desc' => 'Sites informatifs, explication des actes et analyses, demandes de rendez-vous par formulaire ou WhatsApp, espace professionnels : une présence digitale utile aux patients.',
            'intro' => 'En santé, la communication doit informer, rassurer et faciliter l\'accès, dans le respect des règles de la profession. Le digital y est d\'abord un service rendu aux patients.',
            'challenges' => ['Des actes et analyses mal compris par les patients', 'Des demandes de rendez-vous dispersées entre téléphone et messages', 'Des relations avec les médecins prescripteurs à entretenir', 'Des contenus à rendre accessibles en français et en arabe'],
            'answers' => ['Des pages qui expliquent clairement les examens et leur préparation', 'Des demandes de rendez-vous par formulaire ou WhatsApp, centralisées', 'Un espace dédié aux médecins et aux cliniques partenaires', 'Un site bilingue, sobre et rapide sur téléphone'],
            'experience' => 'J\'ai conçu le site bilingue du laboratoire ELBAHI FERTI : analyses expliquées, rendez-vous par formulaire ou WhatsApp, espace des médecins et administration.',
            'cases' => ['elbahi-ferti'], 'services' => ['ecosysteme-digital', 'strategie-branding'],
        ],
    ];
}

/** Types de réalisations : distinction demandée entre expériences, produits et prestations. */
function case_types(): array
{
    return [
        'experience' => ['Carrière', 'Missions menées en poste, au sein d\'entreprises.'],
        'client'     => ['Projets — Cas réels', 'Réalisations livrées à des clients : problème, solution et résultats.'],
        'product'    => ['Projets personnels', 'Marques, plateformes et SaaS que j\'ai fondés ou conçus.'],
    ];
}

/**
 * Études de cas. image : ['base' => nom dans site/assets/img, 'widths' => [...], 'w','h', 'alt'] — uniquement de
 * vraies photos ou de vraies captures. Sans image, la carte est typographique (aucun visuel d'illustration).
 * results : uniquement des faits vérifiables ; sinon results_note.
 */
function cases(): array
{
    return [
        'yinvesti' => [
            'type' => 'experience', 'name' => 'YINVESTI', 'sector' => 'Fintech · Financement participatif', 'period' => '2026 — aujourd\'hui',
            'role' => 'Responsable Marketing (SPA YINVESTI)', 'color' => '#2b4bd8',
            'title' => 'Faire connaître l\'investissement participatif à deux publics à la fois',
            'summary' => 'Acquisition des investisseurs et des porteurs de projets, événementiel et outil de diagnostic pour une plateforme de financement participatif en capital.',
            'context' => 'YINVESTI se présente comme la première plateforme algérienne de financement participatif en capital, conforme aux principes de la finance islamique et agréée par la COSOB. J\'y pilote le marketing depuis 2026.',
            'problem' => 'Le financement participatif en capital est encore un modèle nouveau pour beaucoup. Il faut s\'adresser à deux publics aux attentes différentes — les investisseurs et les porteurs de projets —, expliquer le fonctionnement, rassurer et transformer l\'intérêt en inscriptions.',
            'strategy' => 'Une approche fondée sur l\'éducation et la qualification : expliquer avant de convaincre, utiliser l\'événementiel pour créer la rencontre, et outiller la sélection des porteurs de projets.',
            'solutions' => ['Landing page de rencontre investisseurs / porteurs de projets pour ECSEL EXPO 2026, avec formulaires d\'inscription', 'Outil d\'auto-évaluation (diagnostic) des porteurs de projets, avec back-office', 'Tableau de bord marketing interne : demandes, questions, projets, réseaux sociaux, publicité, emails et funnels, avec rapports automatiques quotidiens, hebdomadaires et mensuels'],
            'deliverables' => ['Landing page événementielle', 'Formulaires d\'inscription', 'Outil de diagnostic en ligne', 'Tableau de bord et rapports automatiques'],
            'results' => [], 'results_note' => 'Les indicateurs de cette mission appartiennent à YINVESTI et ne sont pas publiés ici.',
            'links' => [['https://yinvesti-diagnostic.vercel.app', 'Voir l\'outil de diagnostic']],
            'image' => ['base' => 'yinvesti-stand', 'widths' => [420, 720], 'w' => 720, 'h' => 1280, 'alt' => 'Mohammed Dehini en échange avec des visiteurs sur le stand YINVESTI', 'portrait' => true],
            'services' => ['marketing-acquisition', 'strategie-branding', 'ia-automatisation'],
        ],
        'rotinia' => [
            'type' => 'product', 'name' => 'Rotinia', 'sector' => 'E-commerce · Paiement à la livraison', 'period' => 'Janv. 2024 — Avr. 2026',
            'role' => 'Fondateur, responsable des ventes en ligne', 'color' => '#c2410c',
            'title' => 'Créer une marque e-commerce de zéro et la faire vendre partout en Algérie',
            'summary' => 'Boutique Shopify, campagnes Meta et TikTok pilotées par les indicateurs et logistique en paiement à la livraison — une expérience qui a donné naissance à un SaaS.',
            'context' => 'Rotinia est une marque e-commerce que j\'ai créée et pilotée : vente en ligne avec paiement à la livraison (COD) et livraison dans tout le pays.',
            'problem' => 'Partir sans notoriété, acquérir des clients en ligne avec un budget publicitaire maîtrisé, puis confirmer et livrer chaque commande dans un modèle où le client paie à la réception.',
            'strategy' => 'Une boutique pensée pour la conversion, une publicité pilotée par les indicateurs plutôt que par l\'intuition, et une logistique organisée avec des transporteurs nationaux.',
            'solutions' => ['Boutique Shopify : catalogue, prix et parcours de commande', 'Campagnes Meta Ads et TikTok Ads pilotées par les KPI', 'Logistique en paiement à la livraison avec Yalidine et Guepex', 'Outils internes : tableau de bord de gestion et de synchronisation des commandes de plusieurs boutiques, application Shopify de prise de commande en COD'],
            'deliverables' => ['Boutique en ligne', 'Campagnes publicitaires', 'Processus de confirmation et de livraison', 'Outils de gestion des commandes'],
            'results' => ['Les besoins rencontrés sur le terrain ont donné naissance à un SaaS d\'automatisation pour les e-commerçants : Dowaya Manager.'],
            'results_note' => '',
            'links' => [], 'image' => null,
            'services' => ['marketing-acquisition', 'ecosysteme-digital'],
        ],
        'swanbida' => [
            'type' => 'product', 'name' => 'Swanbida', 'sector' => 'E-commerce · Linge de bain', 'period' => 'Troisième marque lancée',
            'role' => 'Fondateur — marque, boutique et acquisition', 'color' => '#0f766e',
            'title' => 'Une boutique bilingue conçue pour le téléphone et la publicité sociale',
            'summary' => 'Troisième marque e-commerce : boutique sur mesure en arabe et en français, commande en paiement à la livraison, Meta Pixel et API Conversions, référencement.',
            'context' => 'Swanbida est la troisième marque e-commerce que j\'ai lancée : du linge de bain vendu en ligne, en paiement à la livraison, pensée pour une clientèle qui arrive de Facebook et d\'Instagram, sur téléphone.',
            'problem' => 'Offrir une expérience d\'achat rapide et rassurante sur mobile, en arabe d\'abord, mesurer précisément l\'efficacité des publicités et garder la main sur les commandes, le stock et la livraison.',
            'strategy' => 'Plutôt qu\'un modèle de boutique générique, une boutique sur mesure : pensée pour le téléphone, bilingue, reliée à la mesure publicitaire côté serveur et à une administration complète.',
            'solutions' => ['Boutique en arabe (de droite à gauche) et en français : catalogue, collections, fiches produits avec galerie, commande en paiement à la livraison', 'Suivi de commande, guides d\'achat et pages de la marque', 'Meta Pixel et API Conversions (mesure côté serveur)', 'Administration : commandes, produits, stock, contenus, livraison et statistiques', 'Référencement : pages rendues côté serveur, données structurées, plan du site'],
            'deliverables' => ['Boutique en ligne bilingue', 'Administration de la boutique', 'Mesure publicitaire côté serveur', 'Guides et pages de marque'],
            'results' => ['Boutique en ligne : dehini.com/swanbida'], 'results_note' => '',
            'links' => [['/swanbida/', 'Voir la boutique']], 'image' => null,
            'services' => ['ecosysteme-digital', 'marketing-acquisition'],
        ],
        'build-prom' => [
            'type' => 'experience', 'name' => 'BUILD PROM', 'sector' => 'Promotion immobilière', 'period' => 'Janv. 2023 — Déc. 2023',
            'role' => 'Responsable de marque', 'color' => '#7c5c2e',
            'title' => 'Donner à un promoteur immobilier une marque cohérente et plus visible',
            'summary' => 'Identité visuelle, plans marketing de notoriété et coordination des équipes créatives pour un promoteur immobilier.',
            'context' => 'BUILD PROM est une entreprise de promotion immobilière. J\'y ai occupé le poste de responsable de marque pendant l\'année 2023.',
            'problem' => 'Dans l\'immobilier, la confiance précède l\'achat. L\'enjeu était de donner à la marque une image cohérente sur tous ses supports et d\'accroître sa notoriété.',
            'strategy' => 'Commencer par l\'identité — une image claire et constante —, puis organiser la notoriété dans des plans marketing, en coordonnant les équipes qui produisent les contenus.',
            'solutions' => ['Définition et déploiement de l\'identité visuelle', 'Plans marketing pour accroître la notoriété de la marque', 'Coordination des équipes créatives', 'Supports de communication et campagnes'],
            'deliverables' => ['Identité visuelle et charte', 'Plans marketing', 'Supports de communication'],
            'results' => [], 'results_note' => 'Aucun chiffre n\'est publié pour cette mission.',
            'links' => [], 'image' => null,
            'services' => ['strategie-branding', 'marketing-acquisition'],
        ],
        'two-b-textile' => [
            'type' => 'experience', 'name' => 'TWO-B Textile', 'sector' => 'Industrie textile · B2B', 'period' => 'Août 2019 — Déc. 2021',
            'role' => 'Chargé de communication', 'color' => '#4338ca',
            'title' => 'Construire l\'image B2B d\'un fabricant de linge de bain',
            'summary' => 'Stratégie de communication menée avec la direction commerciale : photos, fiches produits, catalogues et campagnes.',
            'context' => 'TWO-B Textile est une entreprise de linge de bain. J\'y ai été chargé de communication de 2019 à 2021, en lien direct avec la direction commerciale.',
            'problem' => 'En B2B, l\'acheteur juge sur pièces : il lui faut des supports précis, homogènes et professionnels pour comparer, choisir et commander.',
            'strategy' => 'Aligner la communication sur les besoins de la force de vente : des supports qui servent la vente, une image de marque professionnelle et constante.',
            'solutions' => ['Stratégie de communication construite avec la direction commerciale', 'Photographies des produits', 'Fiches produits et catalogues', 'Campagnes et image de marque B2B'],
            'deliverables' => ['Catalogues', 'Fiches produits', 'Visuels produits', 'Campagnes'],
            'results' => [], 'results_note' => 'Aucun chiffre n\'est publié pour cette mission.',
            'links' => [], 'image' => null,
            'services' => ['strategie-branding', 'marketing-acquisition'],
        ],
        'dowaya-manager' => [
            'type' => 'product', 'name' => 'Dowaya Manager', 'sector' => 'SaaS · E-commerce', 'period' => 'Août 2022 — Déc. 2025',
            'role' => 'Fondateur & CEO (SARL DOWAYA)', 'color' => '#1d4ed8',
            'title' => 'Un SaaS pour faire grandir l\'e-commerce algérien',
            'summary' => 'Commandes, confirmation, transporteurs, WhatsApp, publicité Meta, caisse et rentabilité : une plateforme pour les e-commerçants qui vendent en paiement à la livraison.',
            'context' => 'Dowaya Manager est né de mes propres marques : gérer des commandes en paiement à la livraison demande de nombreuses tâches répétitives. J\'ai dirigé la startup SARL DOWAYA et le développement de la plateforme.',
            'problem' => 'Les e-commerçants jonglent entre leur boutique, les appels de confirmation, plusieurs transporteurs, WhatsApp et la publicité, sans vision claire de leur rentabilité.',
            'strategy' => 'Réunir dans un seul outil ce qui était dispersé, automatiser ce qui se répète et donner à chaque vendeur ses chiffres de rentabilité.',
            'solutions' => ['Gestion et confirmation des commandes', 'Connexion aux transporteurs (Yalidine, ZR Express…) et à WhatsApp', 'Suivi des publicités Meta (API Conversions), caisse et rentabilité', 'Landing pages générées par IA, application Android compagnon, outil de recherche de produits'],
            'deliverables' => ['Plateforme SaaS', 'Application Android', 'Stratégie publicitaire et relation client'],
            'results' => ['Plateforme en ligne : ecom.dehini.com'], 'results_note' => '',
            'links' => [['https://ecom.dehini.com/', 'Voir ecom.dehini.com']], 'image' => null,
            'services' => ['ia-automatisation', 'ecosysteme-digital'],
        ],
        'studioma' => [
            'type' => 'product', 'name' => 'Studioma', 'sector' => 'Plateforme · Réseau social professionnel', 'period' => 'Projet en ligne',
            'role' => 'Conception, développement et lancement', 'color' => '#5b4bff',
            'title' => 'Le studio collaboratif et le réseau social des community managers',
            'summary' => 'De l\'idée à la publication : studios de travail en équipe, validations client, portfolio vérifié, opportunités — et un serveur MCP pour piloter la plateforme avec une IA.',
            'context' => 'Studioma est une plateforme que j\'ai conçue pour les community managers, les créateurs, les agences et les entreprises : un même outil pour produire du contenu en équipe et valoriser son travail.',
            'problem' => 'Le travail des équipes de contenu est éclaté entre messageries, documents et tableurs ; et la valeur d\'un professionnel du contenu est difficile à prouver.',
            'strategy' => 'Relier la production et la reconnaissance : le travail réalisé dans l\'outil alimente un portfolio vérifié et ouvre des opportunités.',
            'solutions' => ['Projets, Studios, niveaux et cartes en glisser-déposer, passage de relais Création → Production → Publication', 'Équipe, rôles, invitations, validations client et partage sécurisé', 'Profils publics, portfolio, opportunités, annuaire des talents et messagerie', 'Serveur MCP : une IA peut agir dans la plateforme avec les droits de l\'utilisateur', 'Formules et abonnements, administration de la plateforme'],
            'deliverables' => ['Plateforme web', 'Serveur MCP', 'Pages publiques référencées'],
            'results' => ['Plateforme en ligne : dehini.com/studioma'], 'results_note' => '',
            'links' => [['/studioma/', 'Voir Studioma']],
            'image' => ['base' => 'studioma', 'widths' => [640, 1200], 'w' => 1200, 'h' => 750, 'alt' => 'Capture de la page d\'accueil de Studioma'],
            'services' => ['ecosysteme-digital', 'ia-automatisation'],
        ],
        'maillage' => [
            'type' => 'product', 'name' => 'Maillage', 'sector' => 'Plateforme · Distribution', 'period' => 'Projet en ligne',
            'role' => 'Conception, développement et lancement', 'color' => '#ea580c',
            'title' => 'Rendre les réseaux de points de vente visibles et mesurables',
            'summary' => 'Carte des points de vente, catalogue, disponibilité magasin par magasin, commandes et analyses de la demande pour les marques et les distributeurs.',
            'context' => 'Maillage est une plateforme que j\'ai conçue pour les marques, les distributeurs et les points de vente.',
            'problem' => 'Un client qui cherche un produit ne sait pas quel magasin l\'a en stock ; une marque ne sait pas où la demande n\'est pas servie.',
            'strategy' => 'Relier la marque, le magasin et le client autour d\'une information simple : où trouver quoi, et où la demande existe.',
            'solutions' => ['Carte interactive des points de vente et recherche « autour de moi »', 'Catalogue des marques et stock par taille et couleur, magasin par magasin', 'Commandes et réservations orientées vers le point de vente le plus proche qui a le stock', 'Analyses : recherches sans réponse et zones où ouvrir'],
            'deliverables' => ['Plateforme web', 'Espaces marque et magasin', 'Tableaux d\'analyse'],
            'results' => ['Plateforme en ligne : dehini.com/maillage', '1 541 communes référencées dans la plateforme'], 'results_note' => '',
            'links' => [['/maillage/', 'Voir Maillage']],
            'image' => ['base' => 'maillage', 'widths' => [640, 1200], 'w' => 1200, 'h' => 750, 'alt' => 'Capture de la page d\'accueil de Maillage'],
            'services' => ['ecosysteme-digital', 'ia-automatisation'],
        ],
        'defi-impact' => [
            'type' => 'product', 'name' => 'Défi Impact', 'sector' => 'Plateforme communautaire', 'period' => 'Projet en ligne',
            'role' => 'Conception, développement et lancement', 'color' => '#15803d',
            'title' => '1 000 questions pour mesurer son impact, en trois langues',
            'summary' => 'Une plateforme communautaire en arabe, français et anglais : un parcours de 1 000 questions, des récits partagés, des comptes et un référencement page par page.',
            'context' => 'Le Défi Impact est un projet personnel : un défi de 1 000 questions sur la vie personnelle, sociale et professionnelle, pour que chacun découvre son empreinte.',
            'problem' => 'Faire vivre un parcours long et engageant, accessible dans trois langues, et le rendre trouvable question par question sur les moteurs de recherche.',
            'strategy' => 'Un parcours simple à reprendre à tout moment, une communauté qui partage ses expériences, et une page indexable pour chaque question.',
            'solutions' => ['Parcours de 1 000 questions en arabe, français et anglais', 'Comptes (dont connexion Google), récits, « j\'aime » et messages privés', 'Emails automatiques, espace professionnel et soutiens', 'Une page par question pour le référencement'],
            'deliverables' => ['Plateforme web trilingue', 'Automatisations d\'emails', 'Pages référencées'],
            'results' => ['Plateforme en ligne : dehini.com/impact'], 'results_note' => '',
            'links' => [['/impact/', 'Voir le Défi Impact']],
            'image' => ['base' => 'impact', 'widths' => [640, 1200], 'w' => 1200, 'h' => 750, 'alt' => 'Capture de la page d\'accueil du Défi Impact'],
            'services' => ['ecosysteme-digital'],
        ],
        'elbahi-ferti' => [
            'type' => 'client', 'name' => 'ELBAHI FERTI', 'sector' => 'Santé · Laboratoire', 'period' => 'Site en ligne',
            'role' => 'Conception et réalisation du site', 'color' => '#be185d',
            'title' => 'Un site bilingue qui explique les analyses et simplifie les rendez-vous',
            'summary' => 'Site d\'un laboratoire d\'exploration de la fertilité : analyses expliquées, demandes de rendez-vous par formulaire ou WhatsApp, espace des médecins et administration.',
            'context' => 'ELBAHI FERTI — DIAG PMA est un laboratoire d\'exploration de la fertilité du couple, à Sidi Bel Abbès.',
            'problem' => 'Les patients doivent comprendre des examens techniques et prendre rendez-vous facilement ; le laboratoire doit centraliser des demandes qui arrivaient par plusieurs canaux et entretenir le lien avec les médecins prescripteurs.',
            'strategy' => 'Informer d\'abord, en français et en arabe, puis rendre la demande de rendez-vous immédiate — par formulaire ou par WhatsApp —, tout en gardant chaque demande dans un seul outil.',
            'solutions' => ['Site à pages en français et en arabe : accueil, analyses, page dédiée aux couples, blog, contact', 'Demande de rendez-vous par formulaire ou WhatsApp, avec message préparé et référence', 'Espace des médecins et cliniques, comptes validés par le laboratoire', 'Administration des rendez-vous, des comptes, de l\'équipe et du blog'],
            'deliverables' => ['Site bilingue', 'Parcours de rendez-vous', 'Espace professionnel', 'Administration'],
            'results' => ['Site en ligne : el-bahi.com'], 'results_note' => '',
            'links' => [['https://el-bahi.com/', 'Voir el-bahi.com']],
            'image' => ['base' => 'elbahiferti', 'widths' => [640, 1200], 'w' => 1200, 'h' => 750, 'alt' => 'Capture de la page d\'accueil du site ELBAHI FERTI'],
            'services' => ['ecosysteme-digital', 'strategie-branding'],
        ],
    ];
}

/** Études de cas mises en avant sur l'accueil (ordre d'affichage). */
const FEATURED_CASES = ['yinvesti', 'rotinia', 'maillage', 'build-prom', 'studioma', 'two-b-textile', 'swanbida', 'elbahi-ferti'];

/**
 * Plateformes en ligne sur dehini.com (vitrine de la page Réalisations, reprise de l'ancienne page) :
 * captures réelles (site/assets/img/<img>-640|1200.webp et <img>-mobile-300.webp), aperçu en direct
 * (même domaine) et, si un projet de l'admin a un titre qui correspond et un PDF, le document à feuilleter.
 * kpis : uniquement des faits vérifiables dans le code de la plateforme.
 */
function platforms(): array
{
    return [
        'studioma' => ['case' => 'studioma', 'url' => '/studioma/', 'img' => 'studioma', 'type' => 'Réseau social & SaaS', 'c' => '#5b4bff',
            'tagline' => 'Create together. Grow professionally. Get discovered.',
            'kpis' => [['6', 'rôles d\'équipe'], ['3', 'vues de travail'], ['MCP', 'pilotable par une IA']], 'pdf' => ''],
        'maillage' => ['case' => 'maillage', 'url' => '/maillage/', 'img' => 'maillage', 'type' => 'Plateforme de distribution', 'c' => '#ea580c',
            'tagline' => 'Vos points de vente, connectés et mesurables.',
            'kpis' => [['1 541', 'communes référencées'], ['3', 'espaces : public, marque, magasin']], 'pdf' => ''],
        'impact' => ['case' => 'defi-impact', 'url' => '/impact/', 'img' => 'impact', 'type' => 'Plateforme communautaire', 'c' => '#15803d',
            'tagline' => 'Votre vie en 1 000 impacts.',
            'kpis' => [['1 000', 'questions'], ['3', 'langues']], 'pdf' => ''],
        'elbahiferti' => ['case' => 'elbahi-ferti', 'url' => '/elbahiferti/', 'img' => 'elbahiferti', 'type' => 'Site santé + rendez-vous', 'c' => '#be185d',
            'tagline' => 'Votre fertilité, notre expertise.',
            'kpis' => [['2', 'langues : français, arabe'], ['3', 'espaces : patients, médecins, laboratoire']], 'pdf' => '/elbahi/i'],
    ];
}
