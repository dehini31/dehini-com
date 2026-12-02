<?php
/**
 * Modèles de Studio (module « Smart Template System », docs/studioma-evolution.md).
 *
 * Un modèle est une DÉFINITION versionnée (schéma 1, JSON) : nom, description, catégorie, usage, réglages du Studio,
 * niveaux et colonnes, relais entre niveaux, étapes du Mode Simple, cartes d'exemple avec leurs check-lists, dates
 * relatives (« dans 3 jours »), répétitions et paramètres ({{brand}}…). Quatre origines :
 *   - officiels : écrits ici, relus avec le code (les trois modèles historiques de STUDIO_TEMPLATES + huit nouveaux) ;
 *   - personnels : enregistrés par un compte (table templates), jamais publics ;
 *   - générés par un assistant IA (serveur MCP) : toujours des brouillons, à approuver dans l'application ;
 *   - communauté : prévu (scope « community »), rien n'est partagé automatiquement.
 *
 * Une seule chaîne : template_validate (types d'abord, tailles plafonnées) → définition normalisée → template_build, qui
 * crée le Studio avec studio_create (inchangé) puis ses niveaux et colonnes, et les cartes d'exemple avec les actions
 * habituelles (api_card_create, api_card_save, api_check_save : mêmes droits, même limite mensuelle de la formule).
 * Tout se fait dans une transaction ; une demande (request_id) rejouée renvoie le Studio déjà créé. Appliquer un modèle
 * ne le modifie jamais. Enregistrer un Studio comme modèle ne copie que sa structure (et, si on le demande, le titre,
 * le type et la check-list des cartes) : ni texte, ni commentaire, ni pièce jointe, ni responsable, ni date, ni validation.
 */
declare(strict_types=1);

const TEMPLATE_SCHEMA = 1;
const TEMPLATE_CATEGORIES = [
    'social' => 'Social media', 'calendar' => 'Content calendar', 'ecommerce' => 'E-commerce', 'approval' => 'Client approval',
    'campaign' => 'Campaigns', 'video' => 'Video', 'portfolio' => 'Portfolio', 'tasks' => 'Tasks', 'other' => 'Other',
];
/** Plafonds d'une définition (taille, structure, contenu d'exemple). */
const TEMPLATE_MAX = ['bytes' => 65536, 'levels' => 8, 'columns' => 12, 'cards' => 30, 'expanded' => 40, 'checklist' => 20, 'params' => 6, 'days' => 366, 'repeat' => 12, 'personal' => 50];
const TEMPLATE_ROLES = ['', 'principal', 'final', 'done', 'cancelled'];
const TEMPLATE_PRIORITIES = ['none' => 0, 'low' => 1, 'medium' => 2, 'high' => 3, 'urgent' => 4];

/** Liste JSON (clés 0, 1, 2…) — comme array_is_list, qui n'existe qu'à partir de PHP 8.1. */
function tpl_is_list(array $a): bool
{
    return $a === [] || array_keys($a) === range(0, count($a) - 1);
}

/* ---------------------------------------------------------- modèles officiels */

/** Les trois modèles historiques (STUDIO_TEMPLATES, lib/studio.php) dans le format des définitions. */
function template_from_legacy(string $key): array
{
    $t = STUDIO_TEMPLATES[$key];
    $levels = [];
    foreach ($t['levels'] as $i => $l) {
        $cols = [];
        foreach ($l[3] as $j => $c) $cols[] = ['key' => 'l' . $i . 'c' . $j, 'name' => $c[0], 'role' => $c[1], 'stage' => (string) ($c[2] ?? '')];
        $levels[] = ['key' => 'l' . $i, 'name' => $l[0], 'icon' => $l[1], 'color' => $l[2], 'handoff' => 'auto', 'columns' => $cols];
    }
    $cat = ['content' => 'social', 'kanban' => 'tasks', 'blank' => 'other'][$key] ?? 'other';
    return ['schema' => TEMPLATE_SCHEMA, 'name' => $t['label'], 'description' => $t['about'], 'category' => $cat, 'use' => $t['about'],
        'studio' => ['name' => '', 'description' => '', 'view' => (string) ($t['view'] ?? '')], 'levels' => $levels, 'cards' => [], 'params' => []];
}

/** Colonne d'une définition officielle : [clé, nom, rôle, étape]. */
function tpl_col(string $key, string $name, string $role, string $stage): array
{
    return ['key' => $key, 'name' => $name, 'role' => $role, 'stage' => $stage];
}

/**
 * Huit modèles officiels : des flux complets, peu de cartes d'exemple (jamais d'échéance ni de responsable réels).
 * Règle des relais : la colonne FINALE d'un niveau est le passage validé (« Approved », « Ready »…) ; une carte qui y
 * arrive part aussitôt au niveau suivant si le relais est automatique. La relecture est donc toujours une colonne
 * AVANT la finale. « Étape suivante » suit l'ordre des colonnes (lib/cardflow.php) : l'ordre est choisi pour elle.
 */
function template_library(): array
{
    $publish3 = function (string $done = '✔️ Published'): array {
        return [tpl_col('scheduled', '📅 Scheduled', 'principal', 'ready'), tpl_col('published', $done, 'done', ''), tpl_col('cancelled', '🚫 Cancelled', 'cancelled', '')];
    };
    return [
        'social' => ['name' => 'Social Media Content Management', 'category' => 'social',
            'description' => 'Plan, create, review and publish posts, reels and stories across your platforms.',
            'use' => 'Community managers and brands running several social accounts.',
            'studio' => ['name' => 'Social media — {{brand}}', 'view' => 'simple'],
            'params' => [['key' => 'brand', 'label' => 'Brand name', 'default' => 'our brand']],
            'levels' => [
                ['key' => 'plan', 'name' => 'Plan', 'icon' => '💡', 'color' => 'iris', 'handoff' => 'auto', 'columns' => [
                    tpl_col('ideas', '💡 Ideas', 'principal', 'ideas'), tpl_col('drafting', '✍️ Drafting', '', 'progress'),
                    tpl_col('plan_review', '👀 Review', '', 'review'), tpl_col('approved', '✅ Approved', 'final', 'progress')]],
                ['key' => 'create', 'name' => 'Create', 'icon' => '🎨', 'color' => 'coral', 'handoff' => 'auto', 'columns' => [
                    tpl_col('creating', '🎨 Creating', 'principal', 'progress'), tpl_col('final_check', '👀 Final check', '', 'review'), tpl_col('ready', '✅ Ready', 'final', 'ready')]],
                ['key' => 'publish', 'name' => 'Publish', 'icon' => '📣', 'color' => 'green', 'handoff' => 'off', 'columns' => $publish3()],
            ],
            'cards' => [
                ['title' => 'Post: introduce {{brand}}', 'column' => 'ideas', 'type' => 'post', 'brief' => 'Who we are, in one sentence and one strong visual.', 'checklist' => ['Write the caption', 'Choose the visual'], 'publish_in_days' => 3, 'publish_time' => '18:00', 'platforms' => ['instagram', 'facebook']],
                ['title' => 'Reel: behind the scenes', 'column' => 'ideas', 'type' => 'reel', 'publish_in_days' => 7, 'publish_time' => '19:00', 'platforms' => ['instagram', 'tiktok']],
                ['title' => 'Carousel: 5 tips from {{brand}}', 'column' => 'drafting', 'type' => 'carousel', 'due_in_days' => 2, 'publish_in_days' => 5, 'publish_time' => '12:00'],
                ['title' => 'Story: weekly poll', 'column' => 'ideas', 'type' => 'story', 'publish_in_days' => 4],
            ]],
        'calendar' => ['name' => '30-Day Content Calendar', 'category' => 'calendar',
            'description' => 'A month of content, planned week by week, with publication dates set from your start date.',
            'use' => 'Planning a month of posts and reels in one go.',
            'studio' => ['name' => 'Content calendar', 'view' => 'simple'],
            'levels' => [
                ['key' => 'calendar', 'name' => 'Calendar', 'icon' => '📅', 'color' => 'blue', 'handoff' => 'off', 'columns' => [
                    tpl_col('backlog', '💡 Backlog', 'principal', 'ideas'), tpl_col('production', '✍️ In production', '', 'progress'),
                    tpl_col('review', '👀 Review', '', 'review'), tpl_col('scheduled', '📅 Scheduled', '', 'ready'), tpl_col('published', '✔️ Published', 'done', '')]],
            ],
            'cards' => [
                ['title' => 'Post — week {{n}}', 'column' => 'backlog', 'type' => 'post', 'publish_in_days' => 1, 'publish_time' => '18:00', 'repeat' => ['every_days' => 7, 'times' => 4]],
                ['title' => 'Reel — week {{n}}', 'column' => 'backlog', 'type' => 'reel', 'publish_in_days' => 4, 'publish_time' => '19:00', 'repeat' => ['every_days' => 7, 'times' => 4]],
                ['title' => 'Monthly review', 'column' => 'backlog', 'type' => 'task', 'due_in_days' => 29, 'checklist' => ['Collect the results', 'Note what worked', 'Plan next month']],
            ]],
        'ecommerce' => ['name' => 'E-commerce Marketing', 'category' => 'ecommerce',
            'description' => 'From product brief to shoot, edit and launch: product posts, promotions and UGC.',
            'use' => 'Online shops launching products and promotions.',
            'studio' => ['name' => 'E-commerce — {{product}}', 'view' => 'simple'],
            'params' => [['key' => 'product', 'label' => 'Product or collection', 'default' => 'new collection']],
            'levels' => [
                ['key' => 'plan', 'name' => 'Plan', 'icon' => '🛍️', 'color' => 'amber', 'handoff' => 'auto', 'columns' => [
                    tpl_col('ideas', '💡 Ideas', 'principal', 'ideas'), tpl_col('briefs', '📝 Product brief', '', 'progress'), tpl_col('brief_ok', '✅ Brief approved', 'final', 'progress')]],
                ['key' => 'produce', 'name' => 'Produce', 'icon' => '📸', 'color' => 'coral', 'handoff' => 'auto', 'columns' => [
                    tpl_col('shooting', '📸 Shooting', 'principal', 'progress'), tpl_col('editing', '✂️ Editing', '', 'progress'),
                    tpl_col('review', '👀 Review', '', 'review'), tpl_col('ready', '✅ Ready', 'final', 'ready')]],
                ['key' => 'sell', 'name' => 'Sell', 'icon' => '🚀', 'color' => 'green', 'handoff' => 'off', 'columns' => $publish3('✔️ Live')],
            ],
            'cards' => [
                ['title' => 'Launch post — {{product}}', 'column' => 'ideas', 'type' => 'post', 'publish_in_days' => 7, 'publish_time' => '18:00', 'checklist' => ['Product photos', 'Price and link', 'Caption']],
                ['title' => 'Promo story: limited offer', 'column' => 'ideas', 'type' => 'story', 'publish_in_days' => 10],
                ['title' => 'UGC reel with a customer', 'column' => 'ideas', 'type' => 'reel'],
                ['title' => 'Newsletter: {{product}}', 'column' => 'briefs', 'type' => 'article', 'due_in_days' => 5],
            ]],
        'approval' => ['name' => 'Client Content Approval', 'category' => 'approval',
            'description' => 'Produce content, send it for client approval, handle changes, then schedule it.',
            'use' => 'Agencies and freelancers who need a client sign-off before publishing.',
            'studio' => ['name' => 'Content for {{client}}', 'view' => 'simple'],
            'params' => [['key' => 'client', 'label' => 'Client name', 'default' => 'the client']],
            'levels' => [
                // Relais manuel : l'équipe envoie elle-même au client (bouton « Send to Client approval »).
                ['key' => 'production', 'name' => 'Production', 'icon' => '✍️', 'color' => 'iris', 'handoff' => 'manual', 'columns' => [
                    tpl_col('ideas', '💡 Ideas', 'principal', 'ideas'), tpl_col('drafting', '✍️ Drafting', '', 'progress'),
                    tpl_col('internal', '👀 Internal review', '', 'review'), tpl_col('to_client', '📨 Ready for the client', 'final', 'review')]],
                // « Changes requested » avant « Waiting » : depuis l'attente, l'étape suivante est « Approved » ; après
                // les corrections, c'est de nouveau l'attente du client.
                ['key' => 'client', 'name' => 'Client approval', 'icon' => '🤝', 'color' => 'teal', 'handoff' => 'auto', 'columns' => [
                    tpl_col('changes', '🔁 Changes requested', '', 'progress'), tpl_col('waiting', '⏳ Waiting for client', 'principal', 'review'),
                    tpl_col('approved', '✅ Approved', 'final', 'ready')]],
                ['key' => 'publication', 'name' => 'Publication', 'icon' => '📣', 'color' => 'green', 'handoff' => 'off', 'columns' => $publish3()],
            ],
            'cards' => [
                ['title' => 'Post for {{client}}: product highlight', 'column' => 'drafting', 'type' => 'post', 'checklist' => ['Draft the caption', 'Prepare the visual', 'Request client approval']],
                ['title' => 'Reel for {{client}}: tutorial', 'column' => 'ideas', 'type' => 'reel'],
            ]],
        'campaign' => ['name' => 'Marketing Campaign Management', 'category' => 'campaign',
            'description' => 'Brief, plan, execute and report on a campaign, with an approval step before launch.',
            'use' => 'Teams running a campaign with several deliverables and a launch date.',
            'studio' => ['name' => 'Campaign — {{campaign}}', 'view' => 'advanced'],
            'params' => [['key' => 'campaign', 'label' => 'Campaign name', 'default' => 'spring campaign']],
            'levels' => [
                ['key' => 'strategy', 'name' => 'Strategy', 'icon' => '🎯', 'color' => 'iris', 'handoff' => 'auto', 'columns' => [
                    tpl_col('brief', '📝 Brief', 'principal', 'ideas'), tpl_col('planning', '🗺️ Planning', '', 'progress'),
                    tpl_col('plan_review', '👀 Plan review', '', 'review'), tpl_col('plan_ok', '✅ Plan approved', 'final', 'progress')]],
                ['key' => 'execution', 'name' => 'Execution', 'icon' => '⚙️', 'color' => 'coral', 'handoff' => 'auto', 'columns' => [
                    tpl_col('todo', '📥 To do', 'principal', 'progress'), tpl_col('doing', '🛠️ In progress', '', 'progress'),
                    tpl_col('review', '👀 Review', '', 'review'), tpl_col('launch_ready', '✅ Ready to launch', 'final', 'ready')]],
                ['key' => 'launch', 'name' => 'Launch & results', 'icon' => '🚀', 'color' => 'green', 'handoff' => 'off', 'columns' => [
                    tpl_col('live', '📣 Live', 'principal', 'ready'), tpl_col('done', '✔️ Done & reported', 'done', ''), tpl_col('cancelled', '🚫 Cancelled', 'cancelled', '')]],
            ],
            'cards' => [
                ['title' => 'Campaign brief: {{campaign}}', 'column' => 'brief', 'type' => 'task', 'due_in_days' => 2, 'checklist' => ['Objective', 'Audience', 'Budget', 'Key results']],
                ['title' => 'Key visual', 'column' => 'todo', 'type' => 'image', 'due_in_days' => 7],
                ['title' => 'Launch post', 'column' => 'todo', 'type' => 'post', 'publish_in_days' => 14, 'publish_time' => '10:00'],
                ['title' => 'Results report', 'column' => 'todo', 'type' => 'task', 'due_in_days' => 30],
            ]],
        'video' => ['name' => 'Video Production', 'category' => 'video',
            'description' => 'Pre-production, shooting, editing and distribution, with a script approval and a final review.',
            'use' => 'Video creators and teams producing YouTube videos, reels and shorts.',
            'studio' => ['name' => 'Video — {{topic}}', 'view' => 'advanced'],
            'params' => [['key' => 'topic', 'label' => 'Video topic', 'default' => 'how it is made']],
            'levels' => [
                ['key' => 'pre', 'name' => 'Pre-production', 'icon' => '📝', 'color' => 'iris', 'handoff' => 'auto', 'columns' => [
                    tpl_col('ideas', '💡 Ideas', 'principal', 'ideas'), tpl_col('script', '✍️ Script', '', 'progress'), tpl_col('storyboard', '🎞️ Storyboard', '', 'progress'),
                    tpl_col('script_review', '👀 Script review', '', 'review'), tpl_col('script_ok', '✅ Script approved', 'final', 'progress')]],
                ['key' => 'prod', 'name' => 'Production', 'icon' => '🎬', 'color' => 'coral', 'handoff' => 'auto', 'columns' => [
                    tpl_col('shooting', '🎥 Shooting', 'principal', 'progress'), tpl_col('editing', '✂️ Editing', '', 'progress'),
                    tpl_col('review', '👀 Review', '', 'review'), tpl_col('final_cut', '✅ Final cut', 'final', 'ready')]],
                ['key' => 'dist', 'name' => 'Distribution', 'icon' => '📣', 'color' => 'green', 'handoff' => 'off', 'columns' => [
                    tpl_col('to_publish', '🚀 Ready to publish', 'principal', 'ready'), tpl_col('published', '✔️ Published', 'done', ''), tpl_col('cancelled', '🚫 Cancelled', 'cancelled', '')]],
            ],
            'cards' => [
                ['title' => 'Video: {{topic}}', 'column' => 'ideas', 'type' => 'video', 'checklist' => ['Write the script', 'Plan the shots', 'Record the voice-over'], 'publish_in_days' => 14, 'platforms' => ['youtube']],
                ['title' => 'Short: teaser', 'column' => 'ideas', 'type' => 'short', 'publish_in_days' => 10, 'platforms' => ['youtube', 'tiktok']],
            ]],
        'portfolio' => ['name' => 'Personal Portfolio Project', 'category' => 'portfolio',
            'description' => 'Turn a finished project into a case study: choose it, gather the results, write it, publish it.',
            'use' => 'Freelancers and creators building their portfolio.',
            'studio' => ['name' => 'Portfolio project', 'view' => 'simple'],
            'levels' => [
                ['key' => 'portfolio', 'name' => 'Portfolio', 'icon' => '⭐', 'color' => 'amber', 'handoff' => 'off', 'columns' => [
                    tpl_col('ideas', '💡 Ideas', 'principal', 'ideas'), tpl_col('doing', '🛠️ In progress', '', 'progress'), tpl_col('feedback', '👀 Feedback', '', 'review'), tpl_col('done', '✔️ Published', 'done', '')]],
            ],
            'cards' => [
                ['title' => 'Choose the project to showcase', 'column' => 'ideas', 'type' => 'task'],
                ['title' => 'Gather results and metrics', 'column' => 'ideas', 'type' => 'task', 'checklist' => ['Before / after numbers', 'Client quote', 'Best visuals']],
                ['title' => 'Write the case study', 'column' => 'ideas', 'type' => 'article', 'due_in_days' => 7],
            ]],
        'tasks' => ['name' => 'General Task Management', 'category' => 'tasks',
            'description' => 'A simple to do, doing, review, done board for any kind of work.',
            'use' => 'Anything that is not content: admin, errands, small projects.',
            'studio' => ['name' => 'Tasks', 'view' => 'simple'],
            'levels' => [
                ['key' => 'tasks', 'name' => 'Tasks', 'icon' => '⚡', 'color' => 'blue', 'handoff' => 'off', 'columns' => [
                    tpl_col('todo', '📥 To do', 'principal', 'ideas'), tpl_col('doing', '🛠️ Doing', '', 'progress'), tpl_col('review', '👀 Review', '', 'review'), tpl_col('done', '✔️ Done', 'done', '')]],
            ],
            'cards' => [
                ['title' => 'Example task — rename me', 'column' => 'todo', 'type' => 'task', 'checklist' => ['First step', 'Second step']],
            ]],
    ];
}

/** Tous les modèles officiels (normalisés), par clé. Les trois historiques gardent leurs clés (content, kanban, blank). */
function template_official(): array
{
    static $all = null;
    if ($all !== null) return $all;
    $all = [];
    foreach (array_keys(STUDIO_TEMPLATES) as $k) $all[$k] = template_validate(template_from_legacy($k))['definition'] + ['builtin' => $k];
    foreach (template_library() as $k => $d) {
        $v = template_validate($d + ['schema' => TEMPLATE_SCHEMA]);
        if (!$v['ok']) throw new RuntimeException('Official template « ' . $k . ' » is invalid: ' . implode(' ', $v['errors']));
        $all[$k] = $v['definition'];
    }
    return $all;
}

/* ---------------------------------------------------------------- validation */

/**
 * Vérifie une définition (tableau ou JSON) et la normalise. Les TYPES sont vérifiés avant tout nettoyage : une valeur
 * inattendue donne une erreur lisible (« levels[1].columns[0].stage: … »), jamais une erreur du serveur. Les clés
 * inconnues sont ignorées (avertissement). Retourne ['ok', 'errors', 'warnings', 'definition' (null si erreurs)].
 */
function template_validate($input): array
{
    $err = [];
    $warn = [];
    if (is_string($input)) {
        if (strlen($input) > TEMPLATE_MAX['bytes']) return ['ok' => false, 'errors' => ['The definition is too large (64 KB at most).'], 'warnings' => [], 'definition' => null];
        $input = json_decode($input, true);
        if (!is_array($input)) return ['ok' => false, 'errors' => ['The definition is not valid JSON.'], 'warnings' => [], 'definition' => null];
    }
    if (!is_array($input) || tpl_is_list($input)) return ['ok' => false, 'errors' => ['The definition must be a JSON object.'], 'warnings' => [], 'definition' => null];
    if (strlen((string) json_encode($input)) > TEMPLATE_MAX['bytes']) return ['ok' => false, 'errors' => ['The definition is too large (64 KB at most).'], 'warnings' => [], 'definition' => null];

    $str = function ($v, string $path, int $max, bool $required, bool $multi = false) use (&$err): string {
        if ($v === null || $v === '') { if ($required) $err[] = "$path: required."; return ''; }
        if (!is_string($v)) { $err[] = "$path: must be text."; return ''; }
        $s = $multi ? str_clean($v, $max) : line_clean($v, $max);
        if ($required && $s === '') $err[] = "$path: required.";
        if (mb_strlen(trim($v)) > $max) $err[] = "$path: $max characters at most.";
        return $s;
    };
    $int = function ($v, string $path, int $min, int $max) use (&$err): ?int {
        if ($v === null) return null;
        if (!is_int($v) && !(is_string($v) && preg_match('/^-?\d{1,4}$/', $v))) { $err[] = "$path: must be a whole number."; return null; }
        $n = (int) $v;
        if ($n < $min || $n > $max) { $err[] = "$path: between $min and $max."; return null; }
        return $n;
    };
    $enum = function ($v, string $path, array $allowed, string $default) use (&$err): string {
        if ($v === null || $v === '') return $default;
        if (!is_string($v) || !in_array($v, $allowed, true)) { $err[] = "$path: one of " . implode(', ', array_map(function ($x) { return $x === '' ? '(empty)' : $x; }, $allowed)) . '.'; return $default; }
        return $v;
    };
    $key = function ($v, string $path, string $fallback) use (&$err): string {
        if ($v === null || $v === '') return $fallback;
        if (!is_string($v) || !preg_match('/^[a-z0-9][a-z0-9_-]{0,29}$/', $v)) { $err[] = "$path: lowercase letters, digits, - or _ (30 at most)."; return $fallback; }
        return $v;
    };
    $list = function ($v, string $path) use (&$err): array {
        if ($v === null) return [];
        if (!is_array($v) || !tpl_is_list($v)) { $err[] = "$path: must be a list."; return []; }
        return $v;
    };
    $obj = function ($v, string $path) use (&$err): array {
        if ($v === null) return [];
        if (!is_array($v) || ($v !== [] && tpl_is_list($v))) { $err[] = "$path: must be an object."; return []; }
        return $v;
    };
    $known = function (array $o, array $keys, string $path) use (&$warn): void {
        foreach (array_diff(array_keys($o), $keys) as $k) $warn[] = ($path === '' ? '' : $path . '.') . $k . ': unknown field, ignored.';
    };

    $schema = $input['schema'] ?? TEMPLATE_SCHEMA;
    if ($schema !== TEMPLATE_SCHEMA && $schema !== (string) TEMPLATE_SCHEMA) $err[] = 'schema: only version ' . TEMPLATE_SCHEMA . ' is supported.';
    $known($input, ['schema', 'name', 'description', 'category', 'use', 'studio', 'params', 'levels', 'cards'], '');
    $def = ['schema' => TEMPLATE_SCHEMA];
    $def['name'] = $str($input['name'] ?? null, 'name', 80, true);
    $def['description'] = $str($input['description'] ?? null, 'description', 600, false, true);
    $def['category'] = $enum($input['category'] ?? null, 'category', array_keys(TEMPLATE_CATEGORIES), 'other');
    $def['use'] = $str($input['use'] ?? null, 'use', 300, false, true);
    $st = $obj($input['studio'] ?? null, 'studio');
    $known($st, ['name', 'description', 'view'], 'studio');
    $def['studio'] = ['name' => $str($st['name'] ?? null, 'studio.name', 80, false), 'description' => $str($st['description'] ?? null, 'studio.description', 600, false, true),
        'view' => $enum($st['view'] ?? null, 'studio.view', ['', 'simple', 'advanced'], '')];

    // Paramètres : textes remplacés dans le nom du Studio et les cartes ({{clé}}).
    $def['params'] = [];
    $params = $list($input['params'] ?? null, 'params');
    if (count($params) > TEMPLATE_MAX['params']) $err[] = 'params: ' . TEMPLATE_MAX['params'] . ' at most.';
    foreach (array_slice($params, 0, TEMPLATE_MAX['params']) as $i => $p) {
        $p = $obj($p, "params[$i]");
        $k = $key($p['key'] ?? null, "params[$i].key", '');
        if ($k === '') { $err[] = "params[$i].key: required."; continue; }
        if ($k === 'n') { $err[] = "params[$i].key: « n » is reserved for repeated cards."; continue; }
        $def['params'][] = ['key' => $k, 'label' => $str($p['label'] ?? null, "params[$i].label", 60, true), 'default' => $str($p['default'] ?? null, "params[$i].default", 60, false)];
    }

    // Niveaux et colonnes.
    $def['levels'] = [];
    $levels = $list($input['levels'] ?? null, 'levels');
    if (count($levels) > TEMPLATE_MAX['levels']) $err[] = 'levels: ' . TEMPLATE_MAX['levels'] . ' at most.';
    $levelKeys = [];
    $colKeys = [];
    foreach (array_slice($levels, 0, TEMPLATE_MAX['levels']) as $i => $l) {
        $path = "levels[$i]";
        $l = $obj($l, $path);
        $known($l, ['key', 'name', 'icon', 'color', 'handoff', 'handoff_to', 'columns'], $path);
        $lk = $key($l['key'] ?? null, "$path.key", 'l' . ($i + 1));
        if (isset($levelKeys[$lk])) $err[] = "$path.key: « $lk » is used twice.";
        $levelKeys[$lk] = true;
        $icon = $str($l['icon'] ?? null, "$path.icon", 8, false);
        $color = $l['color'] ?? null;
        if ($color !== null && (!is_string($color) || !in_array($color, STM_COLORS, true))) { $warn[] = "$path.color: unknown colour, replaced."; $color = null; }
        $level = ['key' => $lk, 'name' => $str($l['name'] ?? null, "$path.name", 60, true), 'icon' => mb_substr($icon, 0, 4),
            'color' => $color ?? STM_COLORS[$i % count(STM_COLORS)], 'handoff' => $enum($l['handoff'] ?? null, "$path.handoff", ['auto', 'manual', 'off'], 'auto'),
            'handoff_to' => $key($l['handoff_to'] ?? null, "$path.handoff_to", ''), 'columns' => []];
        $cols = $list($l['columns'] ?? null, "$path.columns");
        if (!$cols) $err[] = "$path.columns: at least one column.";
        if (count($cols) > TEMPLATE_MAX['columns']) $err[] = "$path.columns: " . TEMPLATE_MAX['columns'] . ' at most.';
        $principal = 0;
        $final = 0;
        foreach (array_slice($cols, 0, TEMPLATE_MAX['columns']) as $j => $c) {
            $cp = "$path.columns[$j]";
            $c = $obj($c, $cp);
            $known($c, ['key', 'name', 'role', 'stage'], $cp);
            $ck = $key($c['key'] ?? null, "$cp.key", $lk . '-c' . ($j + 1));
            if (isset($colKeys[$ck])) $err[] = "$cp.key: « $ck » is used twice.";
            $colKeys[$ck] = $lk;
            $role = $enum($c['role'] ?? null, "$cp.role", TEMPLATE_ROLES, '');
            if ($role === 'principal') $principal++;
            if ($role === 'final') $final++;
            $stage = $enum($c['stage'] ?? null, "$cp.stage", array_merge([''], SIMPLE_SETTABLE), '');
            if (in_array($role, ['done', 'cancelled'], true)) $stage = '';
            $level['columns'][] = ['key' => $ck, 'name' => $str($c['name'] ?? null, "$cp.name", 60, true), 'role' => $role, 'stage' => $stage];
        }
        // Relais : la colonne finale est le passage validé ; une carte qui y arrive quitte le niveau (relais automatique).
        $roles = array_column($level['columns'], 'role');
        $fi = array_search('final', $roles, true);
        if ($fi !== false && $level['handoff'] === 'auto' && $level['columns'][$fi]['stage'] === 'review') $warn[] = "$path: with an automatic handoff, a card reaching the final column leaves the level at once — put the review column before the final one.";
        if ($fi !== false) foreach (array_slice($level['columns'], $fi + 1) as $after) if (!in_array($after['role'], ['done', 'cancelled'], true)) { $warn[] = "$path: columns after the final column are skipped by the handoff."; break; }
        if ($principal > 1) $err[] = "$path.columns: one principal column at most.";
        if ($final > 1) $err[] = "$path.columns: one final column at most.";
        // Sans colonne principale : la première colonne active le devient (comme level_fix_principal).
        if (!$principal && $level['columns']) {
            foreach ($level['columns'] as $j => $c) { if (!in_array($c['role'], ['done', 'cancelled', 'final'], true)) { $level['columns'][$j]['role'] = 'principal'; break; } }
        }
        $def['levels'][] = $level;
    }
    foreach ($def['levels'] as $i => $l) {
        if ($l['handoff_to'] !== '' && (!isset($levelKeys[$l['handoff_to']]) || $l['handoff_to'] === $l['key'])) $err[] = "levels[$i].handoff_to: another level's key.";
    }
    $mapped = true;
    foreach ($def['levels'] as $l) foreach ($l['columns'] as $c) if (!in_array($c['role'], ['done', 'cancelled'], true) && $c['stage'] === '') $mapped = false;
    if ($def['levels'] && !$mapped) $warn[] = 'Some columns have no Simple Mode stage: Simple Mode will show the real columns until a manager matches them.';

    // Cartes d'exemple (facultatives) : dates relatives, check-lists, répétitions.
    $def['cards'] = [];
    $cards = $list($input['cards'] ?? null, 'cards');
    if (count($cards) > TEMPLATE_MAX['cards']) $err[] = 'cards: ' . TEMPLATE_MAX['cards'] . ' at most.';
    $expanded = 0;
    foreach (array_slice($cards, 0, TEMPLATE_MAX['cards']) as $i => $c) {
        $cp = "cards[$i]";
        $c = $obj($c, $cp);
        $known($c, ['title', 'column', 'type', 'brief', 'checklist', 'due_in_days', 'publish_in_days', 'publish_time', 'priority', 'platforms', 'tags', 'repeat'], $cp);
        $col = $key($c['column'] ?? null, "$cp.column", '');
        if ($col === '' || !isset($colKeys[$col])) $err[] = "$cp.column: the key of one of the template's columns.";
        $type = $enum($c['type'] ?? null, "$cp.type", array_merge([''], array_keys(STM_CONTENT_TYPES)), '');
        $checks = [];
        $cl = $list($c['checklist'] ?? null, "$cp.checklist");
        if (count($cl) > TEMPLATE_MAX['checklist']) $err[] = "$cp.checklist: " . TEMPLATE_MAX['checklist'] . ' items at most.';
        foreach (array_slice($cl, 0, TEMPLATE_MAX['checklist']) as $k => $t) { $t = $str($t, "$cp.checklist[$k]", 300, true); if ($t !== '') $checks[] = $t; }
        $pt = $c['publish_time'] ?? null;
        if ($pt === '') $pt = null;
        if ($pt !== null && (!is_string($pt) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $pt))) { $err[] = "$cp.publish_time: HH:MM (24 h)."; $pt = null; }
        $pf = [];
        foreach ($list($c['platforms'] ?? null, "$cp.platforms") as $k => $p) {
            if (!is_string($p) || !isset(STM_PLATFORMS[$p])) { $err[] = "$cp.platforms[$k]: one of " . implode(', ', array_keys(STM_PLATFORMS)) . '.'; continue; }
            $pf[] = $p;
        }
        $tags = [];
        foreach (array_slice($list($c['tags'] ?? null, "$cp.tags"), 0, 12) as $k => $t) { $t = $str($t, "$cp.tags[$k]", 30, true); if ($t !== '') $tags[] = $t; }
        $rep = null;
        if (isset($c['repeat'])) {
            $r = $obj($c['repeat'], "$cp.repeat");
            $every = $int($r['every_days'] ?? null, "$cp.repeat.every_days", 1, 90);
            $times = $int($r['times'] ?? null, "$cp.repeat.times", 1, TEMPLATE_MAX['repeat']);
            if ($every === null || $times === null) $err[] = "$cp.repeat: every_days (1–90) and times (1–" . TEMPLATE_MAX['repeat'] . ').';
            else $rep = ['every_days' => $every, 'times' => $times];
        }
        $expanded += $rep ? $rep['times'] : 1;
        $card = ['title' => $str($c['title'] ?? null, "$cp.title", 200, true), 'column' => $col, 'type' => $type,
            'brief' => $str($c['brief'] ?? null, "$cp.brief", 2000, false, true), 'checklist' => $checks,
            'due_in_days' => $int($c['due_in_days'] ?? null, "$cp.due_in_days", 0, TEMPLATE_MAX['days']),
            'publish_in_days' => $int($c['publish_in_days'] ?? null, "$cp.publish_in_days", 0, TEMPLATE_MAX['days']),
            'publish_time' => $pt ?? '', 'priority' => $enum($c['priority'] ?? null, "$cp.priority", array_keys(TEMPLATE_PRIORITIES), 'none'),
            'platforms' => $pf, 'tags' => $tags];
        if ($rep) $card['repeat'] = $rep;
        $def['cards'][] = $card;
    }
    if ($expanded > TEMPLATE_MAX['expanded']) $err[] = 'cards: ' . TEMPLATE_MAX['expanded'] . ' example cards at most once repeats are counted (' . $expanded . ').';
    if ($def['cards'] && !$def['levels']) $err[] = 'cards: a template without levels cannot have example cards.';
    // Paramètres utilisés mais non déclarés : laissés tels quels.
    $declared = array_column($def['params'], 'key');
    $texts = $def['studio']['name'] . ' ' . implode(' ', array_map(function (array $c): string { return $c['title'] . ' ' . $c['brief'] . ' ' . implode(' ', $c['checklist']); }, $def['cards']));
    if (preg_match_all('/\{\{([a-z0-9_-]+)\}\}/', $texts, $m)) {
        foreach (array_unique($m[1]) as $p) if ($p !== 'n' && !in_array($p, $declared, true)) $warn[] = "{{" . $p . "}} is not a declared parameter: it stays as written.";
    }
    return ['ok' => !$err, 'errors' => array_values(array_unique($err)), 'warnings' => array_values(array_unique($warn)), 'definition' => $err ? null : $def];
}

/* ---------------------------------------------------- dates, paramètres, aperçu */

/** Options d'application : date de départ (AAAA-MM-JJ, aujourd'hui par défaut), fuseau, cartes d'exemple, paramètres. */
function template_opts(array $b, array $def): array
{
    $tz = is_string($b['timezone'] ?? null) && in_array($b['timezone'], DateTimeZone::listIdentifiers(), true) ? (string) $b['timezone'] : STM_TIMEZONE;
    $start = is_string($b['start'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $b['start']) && checkdate((int) substr($b['start'], 5, 2), (int) substr($b['start'], 8, 2), (int) substr($b['start'], 0, 4))
        ? (string) $b['start'] : (new DateTimeImmutable('now', new DateTimeZone($tz)))->format('Y-m-d');
    $values = [];
    $given = is_array($b['params'] ?? null) ? $b['params'] : [];
    foreach ($def['params'] as $p) {
        $v = is_string($given[$p['key']] ?? null) ? line_clean($given[$p['key']], 60) : '';
        $values[$p['key']] = $v !== '' ? $v : ($p['default'] !== '' ? $p['default'] : $p['label']);
    }
    // examples_max : seulement les premières cartes d'exemple (premiers pas : quelques-unes, jamais une liste à trier).
    return ['timezone' => $tz, 'start' => $start, 'examples' => !array_key_exists('examples', $b) || !empty($b['examples']), 'params' => $values,
        'max' => max(0, min(TEMPLATE_MAX['expanded'], int_in($b, 'examples_max')))];
}
function template_fill(string $s, array $values, int $n = 0): string
{
    $s = preg_replace_callback('/\{\{([a-z0-9_-]+)\}\}/', function (array $m) use ($values, $n): string {
        if ($m[1] === 'n') return $n ? (string) $n : $m[0];
        return $values[$m[1]] ?? $m[0];
    }, $s);
    return (string) $s;
}
/** Cartes d'exemple concrètes : répétitions dépliées, paramètres remplacés, dates calculées depuis la date de départ. */
function template_cards(array $def, array $opts): array
{
    $out = [];
    $start = new DateTimeImmutable($opts['start'] . ' 00:00', new DateTimeZone($opts['timezone']));
    foreach ($def['cards'] as $c) {
        $times = $c['repeat']['times'] ?? 1;
        for ($k = 0; $k < $times; $k++) {
            $shift = $k * ($c['repeat']['every_days'] ?? 0);
            $due = $c['due_in_days'] !== null ? $start->modify('+' . ($c['due_in_days'] + $shift) . ' days')->format('Y-m-d') : '';
            $pub = $c['publish_in_days'] !== null ? $start->modify('+' . ($c['publish_in_days'] + $shift) . ' days')->format('Y-m-d') . 'T' . ($c['publish_time'] !== '' ? $c['publish_time'] : '09:00') : '';
            $n = $times > 1 ? $k + 1 : 0;
            $out[] = ['title' => mb_substr(template_fill($c['title'], $opts['params'], $n), 0, 200), 'column' => $c['column'], 'type' => $c['type'],
                'brief' => template_fill($c['brief'], $opts['params'], $n), 'checklist' => array_map(function (string $t) use ($opts, $n): string { return template_fill($t, $opts['params'], $n); }, $c['checklist']),
                'due' => $due, 'publish_at' => $pub, 'priority' => TEMPLATE_PRIORITIES[$c['priority']], 'platforms' => $c['platforms'], 'tags' => $c['tags']];
        }
    }
    return !empty($opts['max']) ? array_slice($out, 0, (int) $opts['max']) : $out;
}
/**
 * Ce que la formule du compte permet, SANS interrompre la requête (contrairement à need_*) : messages à afficher avant
 * que la personne ne valide. $account : le compte qui paie (propriétaire du projet, ou la personne pour un nouveau projet).
 */
function template_plan_check(int $account, int $cards, bool $newProject): array
{
    if (!billing_enforced() || $account <= 0) return [];
    $e = account_entitlements($account);
    $use = account_usage($account);
    $out = [];
    if ($newProject && $e['limits']['projects'] !== null && $use['projects'] >= $e['limits']['projects']) $out[] = 'Your plan cannot add another project.';
    if ($e['limits']['studios'] !== null && $use['studios'] >= $e['limits']['studios']) $out[] = 'This plan cannot add another Studio.';
    $max = $e['limits']['cards_month'];
    if ($cards > 0 && $max !== null && usage_get($account, 'cards') + $cards > $max) $out[] = 'The ' . $cards . ' example cards would go over this month\'s card allowance: create the Studio without example cards.';
    return $out;
}
/** Aperçu du Studio que le modèle créera (rien n'est écrit). */
function template_preview(array $def, array $opts, array $u, ?array $project = null): array
{
    $cols = [];
    foreach ($def['levels'] as $l) foreach ($l['columns'] as $c) $cols[$c['key']] = $c['name'];
    $levelNames = array_column($def['levels'], 'name', 'key');
    $cards = $opts['examples'] ? template_cards($def, $opts) : [];
    $levels = [];
    foreach ($def['levels'] as $i => $l) {
        $final = null;
        foreach ($l['columns'] as $c) if ($c['role'] === 'final') $final = $c['name'];
        $to = $l['handoff_to'] !== '' ? $levelNames[$l['handoff_to']] : (isset($def['levels'][$i + 1]) ? $def['levels'][$i + 1]['name'] : '');
        $levels[] = ['name' => $l['name'], 'icon' => $l['icon'], 'color' => $l['color'], 'handoff' => $final && $to !== '' ? $l['handoff'] : 'off',
            'final' => $final, 'to' => $final ? $to : '', 'columns' => array_map(function (array $c): array { return ['name' => $c['name'], 'role' => $c['role'], 'stage' => $c['stage']]; }, $l['columns'])];
    }
    $mapped = (bool) $def['levels'];
    foreach ($def['levels'] as $l) foreach ($l['columns'] as $c) if (!in_array($c['role'], ['done', 'cancelled'], true) && $c['stage'] === '') $mapped = false;
    $account = $project ? project_account($project) : (int) $u['id'];
    return [
        'name' => template_fill($def['studio']['name'] !== '' ? $def['studio']['name'] : $def['name'], $opts['params']),
        'view' => $def['studio']['view'], 'mapped' => $mapped, 'levels' => $levels, 'start' => $opts['start'], 'timezone' => $opts['timezone'],
        'cards' => array_map(function (array $c) use ($cols): array {
            return ['title' => $c['title'], 'column' => $cols[$c['column']] ?? '', 'type' => $c['type'], 'due' => $c['due'], 'publish_at' => $c['publish_at'], 'checklist' => count($c['checklist'])];
        }, $cards),
        'counts' => ['levels' => count($def['levels']), 'columns' => array_sum(array_map(function (array $l): int { return count($l['columns']); }, $def['levels'])), 'cards' => count($cards),
            'examples' => count(template_cards($def, $opts))],
        'plan' => template_plan_check($account, count($cards), $project === null),
    ];
}

/* ------------------------------------------------------------------ création */

/**
 * Crée un Studio depuis une définition normalisée, dans la transaction en cours : studio_create (le service existant,
 * inchangé) crée le Studio — directement avec un modèle historique, sinon vide —, puis les niveaux, colonnes, relais et
 * étapes ; les cartes d'exemple passent par les actions habituelles des cartes (droits, limite mensuelle de la formule)
 * et sont marquées « exemple » (aucun XP du parcours tant que personne ne les modifie). Identifiants tous nouveaux.
 */
function template_build(array $def, int $projectId, string $name, array $u, array $opts, string $label): int
{
    $uid = (int) $u['id'];
    // Modèles historiques : exactement la création habituelle (même service, même résultat qu'avant ce module).
    if (is_string($def['builtin'] ?? null) && isset(STUDIO_TEMPLATES[$def['builtin']])) {
        $sid = studio_create($projectId, $name, $def['builtin'], $uid);
        log_event($sid, 0, $uid, 'studio', 'created this Studio from the template “' . $label . '”');
        return $sid;
    }
    $sid = studio_create($projectId, $name, 'blank', $uid);
    $view = $def['studio']['view'];
    q('UPDATE studios SET view_mode = ?, description = ? WHERE id = ?', [$view, template_fill($def['studio']['description'], $opts['params']), $sid]);
    $levelIds = [];
    $colIds = [];
    foreach ($def['levels'] as $i => $l) {
        $lid = insert('levels', ['studio_id' => $sid, 'name' => $l['name'], 'icon' => $l['icon'], 'color' => $l['color'], 'pos' => $i, 'handoff' => $l['handoff']]);
        $levelIds[$l['key']] = $lid;
        foreach ($l['columns'] as $j => $c) {
            $cid = insert('cols', ['studio_id' => $sid, 'level_id' => $lid, 'name' => $c['name'], 'pos' => $j, 'principal' => $c['role'] === 'principal' ? 1 : 0,
                'kind' => in_array($c['role'], ['done', 'cancelled'], true) ? $c['role'] : '', 'stage' => $c['stage']]);
            $colIds[$c['key']] = $cid;
            if ($c['role'] === 'final') q('UPDATE levels SET handoff_col = ? WHERE id = ?', [$cid, $lid]);
        }
        level_fix_principal($lid);   // niveau d'une seule colonne (finale) : elle reçoit aussi les cartes
    }
    // Relais vers un niveau choisi : les clés de la définition deviennent les nouveaux identifiants.
    foreach ($def['levels'] as $l) if ($l['handoff_to'] !== '') q('UPDATE levels SET handoff_level = ? WHERE id = ?', [$levelIds[$l['handoff_to']], $levelIds[$l['key']]]);
    if ($opts['examples'] && $def['cards']) {
        $made = [];
        foreach (template_cards($def, $opts) as $c) {
            $brief = $c['brief'] === '' ? '' : '<p>' . nl2br(htmlspecialchars($c['brief'], ENT_QUOTES)) . '</p>';
            $card = api_card_create(['col_id' => $colIds[$c['column']], 'title' => $c['title'], 'ctype' => $c['type'], 'body' => $brief], $u)['card'];
            $fields = array_filter(['due' => $c['due'], 'publish_at' => $c['publish_at'], 'priority' => $c['priority'] ?: null,
                'platforms' => $c['platforms'] ?: null, 'tags' => $c['tags'] ?: null], function ($v) { return $v !== '' && $v !== null; });
            if ($fields) api_card_save(['id' => $card['id']] + $fields, $u);
            foreach ($c['checklist'] as $t) api_check_save(['card_id' => $card['id'], 'text' => $t], $u);
            $made[] = (int) $card['id'];
        }
        if ($made) q('UPDATE cards SET sample = 1 WHERE id IN (' . marks($made) . ')', $made);
    }
    log_event($sid, 0, $uid, 'studio', 'created this Studio from the template “' . $label . '”');
    studio_touch($sid);
    return $sid;
}

/* --------------------------------------------------------- modèles personnels */

function template_summary(array $def, string $ref, array $extra = []): array
{
    $cards = 0;
    foreach ($def['cards'] as $c) $cards += $c['repeat']['times'] ?? 1;
    return ['ref' => $ref, 'name' => $def['name'], 'description' => $def['description'], 'category' => $def['category'], 'use' => $def['use'],
        'levels' => array_map(function (array $l): array { return ['name' => $l['name'], 'icon' => $l['icon'], 'color' => $l['color'], 'cols' => array_column($l['columns'], 'name')]; }, $def['levels']),
        'cards' => $cards, 'params' => $def['params'], 'view' => $def['studio']['view'], 'studio_name' => $def['studio']['name'] !== '' ? $def['studio']['name'] : $def['name']] + $extra;
}
function template_row_view(array $t): array
{
    $def = jarr($t['definition']);
    $ready = $t['status'] === 'ready' && (int) $t['approved_version'] === (int) $t['version'];
    return template_summary($def, 'p' . $t['id'], ['id' => (int) $t['id'], 'source' => (string) $t['source'], 'status' => $ready ? 'ready' : 'draft',
        'version' => (int) $t['version'], 'official' => false, 'updated' => (int) $t['updated']]);
}
/** Modèle personnel du compte, ou « introuvable » (celui d'un autre compte n'existe pas pour lui). */
function own_template(int $id, array $u): array
{
    $t = row("SELECT * FROM templates WHERE id = ? AND owner_uid = ? AND scope = 'personal'", [$id, (int) $u['id']]);
    if (!$t) not_found('This template');
    return $t;
}
/**
 * Modèle désigné par une référence : clé d'un modèle officiel (« social », « content »…) ou « p<id> » (personnel, à soi).
 * Retourne [définition normalisée, libellé, référence, ligne personnelle|null].
 */
function template_resolve(array $b, array $u): array
{
    $ref = is_string($b['template'] ?? null) ? (string) $b['template'] : (isset($b['template_id']) ? 'p' . int_in($b, 'template_id') : '');
    if (preg_match('/^p(\d+)$/', $ref, $m)) {
        $t = own_template((int) $m[1], $u);
        // Une seule chaîne : la définition enregistrée repasse par la validation avant tout usage.
        $v = template_validate(jarr($t['definition']));
        if (!$v['ok']) fail('This template needs to be fixed before it can be used: ' . implode(' ', array_slice($v['errors'], 0, 3)), 409, 'invalid');
        return [$v['definition'], (string) $t['name'], $ref, $t];
    }
    $all = template_official();
    if (!isset($all[$ref])) not_found('This template');
    return [$all[$ref], $all[$ref]['name'], $ref, null];
}

/** GET templates : les modèles officiels et ceux du compte (jamais ceux des autres). */
function api_templates(array $b, array $u): array
{
    $official = [];
    foreach (template_official() as $k => $d) $official[] = template_summary($d, $k, ['official' => true, 'builtin' => !empty($d['builtin']), 'source' => 'official', 'status' => 'ready']);
    $mine = array_map('template_row_view', rows("SELECT * FROM templates WHERE owner_uid = ? AND scope = 'personal' ORDER BY updated DESC, id DESC LIMIT ?", [(int) $u['id'], TEMPLATE_MAX['personal']]));
    return ['official' => $official, 'mine' => $mine, 'categories' => TEMPLATE_CATEGORIES];
}
/** GET template_get {template} : la définition complète (officielle, ou à soi). */
function api_template_get(array $b, array $u): array
{
    [$def, , $ref, $row] = template_resolve($b, $u);
    unset($def['builtin']);
    return ['template' => ($row ? template_row_view($row) : template_summary($def, $ref, ['official' => true, 'source' => 'official', 'status' => 'ready'])) + ['definition' => $def]];
}
/** Refus d'une définition invalide : HTTP 400, la liste des erreurs, et les premières dans le message (lu aussi par MCP). */
function template_invalid(array $v): void
{
    $n = count($v['errors']);
    out(['error' => 'invalid', 'message' => 'This template definition is not valid: ' . implode(' ', array_slice($v['errors'], 0, 5)) . ($n > 5 ? ' (+' . ($n - 5) . ' more)' : ''),
        'errors' => $v['errors'], 'warnings' => $v['warnings']], 400);
}
/** POST template_validate {definition} : vérifie une définition (par exemple écrite par un assistant IA) sans rien enregistrer. */
function api_template_validate(array $b, array $u): array
{
    $v = template_validate($b['definition'] ?? null);
    return ['valid' => $v['ok'], 'errors' => $v['errors'], 'warnings' => $v['warnings'], 'definition' => $v['definition']];
}
/** POST template_preview {template | definition, project_id?, start?, timezone?, examples?, params?} : rien n'est écrit. */
function api_template_preview(array $b, array $u): array
{
    if (isset($b['definition'])) {
        $v = template_validate($b['definition']);
        if (!$v['ok']) template_invalid($v);
        $def = $v['definition'];
        $warn = $v['warnings'];
    } else {
        [$def] = template_resolve($b, $u);
        $warn = [];
    }
    $project = int_in($b, 'project_id') ? load_project(int_in($b, 'project_id'), $u, 'manage') : null;
    return ['preview' => template_preview($def, template_opts($b, $def), $u, $project), 'warnings' => $warn];
}
/**
 * POST template_save {id?, definition, approve?, source?} : enregistre un modèle personnel. Chaque modification crée une
 * nouvelle version ; seule la version approuvée (dans l'application) peut être appliquée depuis le serveur MCP.
 */
function api_template_save(array $b, array $u): array
{
    $uid = (int) $u['id'];
    $v = template_validate($b['definition'] ?? null);
    if (!$v['ok']) template_invalid($v);
    $def = $v['definition'];
    $source = in_array($b['source'] ?? '', ['user', 'ai', 'studio'], true) ? (string) $b['source'] : 'user';
    $approve = !empty($b['approve']);
    $id = int_in($b, 'id');
    $now = time();
    $data = ['name' => $def['name'], 'description' => $def['description'], 'category' => $def['category'], 'definition' => jenc($def), 'schema' => TEMPLATE_SCHEMA, 'updated' => $now];
    if ($id) {
        $t = own_template($id, $u);
        $version = (int) $t['version'] + 1;
        $data += ['version' => $version, 'status' => $approve ? 'ready' : 'draft', 'approved_version' => $approve ? $version : (int) $t['approved_version']];
        if ($source === 'ai') $data['source'] = 'ai';   // la relecture dira qu'un assistant a écrit cette version
        $sets = implode(', ', array_map(function (string $k): string { return "$k = ?"; }, array_keys($data)));
        q("UPDATE templates SET $sets WHERE id = ?", array_merge(array_values($data), [$id]));
    } else {
        rate('template_save', 60, 3600, 'u' . $uid);
        if ((int) val("SELECT COUNT(*) FROM templates WHERE owner_uid = ? AND scope = 'personal'", [$uid]) >= TEMPLATE_MAX['personal']) fail('You have ' . TEMPLATE_MAX['personal'] . ' templates already. Delete one to save a new template.');
        $id = insert('templates', $data + ['owner_uid' => $uid, 'scope' => 'personal', 'source' => $source, 'status' => $approve ? 'ready' : 'draft',
            'version' => 1, 'approved_version' => $approve ? 1 : 0, 'created' => $now]);
    }
    return ['template' => template_row_view(own_template($id, $u)), 'warnings' => $v['warnings']];
}
/** POST template_approve {id} : la personne approuve la version actuelle (par exemple un brouillon écrit par un assistant IA). */
function api_template_approve(array $b, array $u): array
{
    $t = own_template(int_in($b, 'id'), $u);
    q("UPDATE templates SET status = 'ready', approved_version = version, updated = ? WHERE id = ?", [time(), $t['id']]);
    return ['template' => template_row_view(own_template((int) $t['id'], $u))];
}
function api_template_delete(array $b, array $u): array
{
    $t = own_template(int_in($b, 'id'), $u);
    q('DELETE FROM templates WHERE id = ?', [$t['id']]);
    return [];
}
/**
 * POST template_apply {template | template_id, project_id | project_name, name?, start?, timezone?, examples?, params?,
 * request_id} : crée un Studio (et, si demandé, un nouveau projet) depuis un modèle, en une transaction. La même demande
 * (request_id) rejouée — un nouvel essai après une erreur réseau — renvoie le Studio déjà créé, sans rien recréer.
 * $mcp : appel d'un assistant IA → seuls les modèles officiels et les versions approuvées dans l'application.
 */
function api_template_apply(array $b, array $u, bool $mcp = false): array
{
    $uid = (int) $u['id'];
    [$def, $label, $ref, $row] = template_resolve($b, $u);
    if ($row && !($row['status'] === 'ready' && (int) $row['approved_version'] === (int) $row['version'])) {
        forbidden($mcp ? 'This template is a draft: the person must review and approve it in Studioma before it can be applied.'
            : 'Approve this template first: open it in your templates and review it.');
    }
    $req = is_string($b['request_id'] ?? null) && preg_match('/^[A-Za-z0-9_-]{8,64}$/', $b['request_id']) ? (string) $b['request_id'] : '';
    if ($req === '') { if ($mcp) fail('Give a request_id (8 to 64 letters, digits, - or _): it prevents a duplicate Studio if you retry.'); $req = bin2hex(random_bytes(12)); }
    $opts = template_opts($b, $def);
    $newProject = !int_in($b, 'project_id');
    $project = $newProject ? null : load_project(int_in($b, 'project_id'), $u, 'manage');
    $projectName = $newProject ? line_clean($b['project_name'] ?? '', 80) : '';
    if ($newProject && $projectName === '') fail('Choose a project, or name a new one.');
    rate('template_apply', 30, 3600, 'u' . $uid);
    $name = line_clean($b['name'] ?? '', 80);
    if ($name === '') $name = mb_substr(template_fill($def['studio']['name'] !== '' ? $def['studio']['name'] : $def['name'], $opts['params']), 0, 80);
    $res = tx(function () use ($req, $uid, $def, $label, $ref, $opts, $project, $newProject, $projectName, $name, $u, $b): array {
        $done = row('SELECT studio_id FROM template_runs WHERE uid = ? AND request_id = ?', [$uid, $req]);
        if ($done && val('SELECT 1 FROM studios WHERE id = ?', [$done['studio_id']])) {
            return ['studio_id' => (int) $done['studio_id'], 'project_id' => (int) val('SELECT project_id FROM studios WHERE id = ?', [$done['studio_id']]), 'reused' => true];
        }
        // Nouveau projet : celui d'une entreprise si elle est donnée (api_project_save vérifie qu'on en est admin).
        $pid = $project ? (int) $project['id'] : (int) api_project_save(['name' => $projectName, 'color' => $b['color'] ?? '', 'company_id' => int_in($b, 'company_id')], $u)['id'];
        $sid = template_build($def, $pid, $name, $u, $opts, $label);
        q('INSERT OR REPLACE INTO template_runs (uid, request_id, studio_id, template, created) VALUES (?, ?, ?, ?, ?)', [$uid, $req, $sid, $ref, time()]);
        return ['studio_id' => $sid, 'project_id' => $pid, 'reused' => false];
    });
    return $res + ['request_id' => $req, 'template' => $ref];
}
/**
 * POST studio_template_save {studio, name, description?, category?, examples?} : enregistre la STRUCTURE d'un Studio
 * (niveaux, colonnes, relais, étapes, affichage) comme modèle personnel — responsables du Studio seulement. Jamais son
 * nom, sa description, les textes, commentaires, pièces jointes, responsables, dates ou validations des cartes ; avec
 * examples, seulement le titre, le type et la check-list de quelques cartes (choix explicite de la personne).
 * $approve : depuis l'application (la personne agit) ; depuis le serveur MCP, un brouillon à approuver.
 */
function api_studio_template_save(array $b, array $u, bool $approve = true): array
{
    $s = load_studio(int_in($b, 'studio'), $u, 'manage');
    $sid = (int) $s['id'];
    $name = line_clean($b['name'] ?? '', 80);
    if ($name === '') fail('Give your template a name.');
    $levels = [];
    $keys = [];
    foreach (studio_levels($sid) as $i => $l) {
        $cols = [];
        foreach (rows('SELECT * FROM cols WHERE level_id = ? AND archived = 0 ORDER BY pos, id', [$l['id']]) as $j => $c) {
            $role = in_array($c['kind'], ['done', 'cancelled'], true) ? $c['kind'] : ((int) $l['handoff_col'] === (int) $c['id'] ? 'final' : ((int) $c['principal'] ? 'principal' : ''));
            $keys[(int) $c['id']] = 'c' . $c['id'];
            $cols[] = ['key' => 'c' . $c['id'], 'name' => (string) $c['name'], 'role' => $role, 'stage' => col_stage($c) === 'done' || col_stage($c) === 'cancelled' ? '' : col_stage($c)];
        }
        if (!$cols) continue;
        $levels[] = ['key' => 'l' . $l['id'], 'lid' => (int) $l['id'], 'name' => (string) $l['name'], 'icon' => (string) $l['icon'], 'color' => (string) $l['color'], 'handoff' => (string) $l['handoff'], 'handoff_level' => (int) $l['handoff_level'], 'columns' => $cols];
    }
    $present = array_column($levels, 'lid');
    foreach ($levels as $i => $l) {
        $levels[$i]['handoff_to'] = $l['handoff_level'] && in_array($l['handoff_level'], $present, true) && $l['handoff_level'] !== $l['lid'] ? 'l' . $l['handoff_level'] : '';
        unset($levels[$i]['lid'], $levels[$i]['handoff_level']);
    }
    $cards = [];
    // Titres et check-lists de cartes : contenu du projet. Seul son propriétaire peut les emporter dans ses modèles
    // (un responsable ou son assistant enregistre la structure seulement).
    if (!empty($b['examples']) && !can((string) $s['role'], 'own')) forbidden('Only the project owner can include example cards. Save the structure only.');
    if (!empty($b['examples'])) {
        foreach (rows('SELECT c.id, c.title, c.ctype, c.col_id FROM cards c JOIN cols co ON co.id = c.col_id WHERE c.studio_id = ? AND c.archived = 0 AND co.archived = 0 ORDER BY co.pos, c.pos, c.id LIMIT 12', [$sid]) as $c) {
            if (!isset($keys[(int) $c['col_id']])) continue;
            $cards[] = ['title' => (string) $c['title'], 'column' => $keys[(int) $c['col_id']], 'type' => (string) $c['ctype'],
                'checklist' => array_slice(array_column(rows('SELECT text FROM card_checks WHERE card_id = ? ORDER BY pos, id', [$c['id']]), 'text'), 0, TEMPLATE_MAX['checklist'])];
        }
    }
    $def = ['schema' => TEMPLATE_SCHEMA, 'name' => $name, 'description' => $b['description'] ?? '', 'category' => is_string($b['category'] ?? null) && isset(TEMPLATE_CATEGORIES[$b['category']]) ? $b['category'] : 'other',
        'use' => '', 'studio' => ['name' => '', 'description' => '', 'view' => (string) $s['view_mode']], 'levels' => $levels, 'cards' => $cards, 'params' => []];
    $r = api_template_save(['definition' => $def, 'approve' => $approve, 'source' => 'studio'], $u);
    return $r;
}
