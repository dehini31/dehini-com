<?php
/**
 * Premiers pas guidés (module « Goal-based onboarding », programme M8, docs/studioma-evolution.md).
 *
 * Trois étapes courtes pour un nouveau compte : 1. l'objectif (« What would you like to achieve? »), 2. le premier espace
 * (nom du projet ou de la marque, catégorie facultative, modèle recommandé avec son aperçu), 3. création et première
 * action utile. Tout passe par les services existants : le Studio est créé par api_template_apply (lib/templates.php :
 * studio_create, mêmes droits, mêmes limites de formule, une transaction), le projet par api_project_save, et le Mode
 * Simple est le choix d'affichage habituel de la personne pour ce Studio (studio_views, lib/views.php).
 *
 * L'avancement est enregistré (table onboarding, une ligne par compte) : on peut quitter et reprendre là où on s'était
 * arrêté, passer les premiers pas, et rejouer une demande sans créer de doublon (identifiant de création tiré une fois,
 * avec la ligne). Les comptes créés avant la mise en service (meta « onboarding_since ») ne sont jamais renvoyés vers
 * les premiers pas ; tout le monde peut utiliser l'assistant (#/setup) pour un nouveau projet, sans que rien de ses
 * préférences ne change. Mesures d'activation : seulement des clés (objectif, modèle, catégorie, action) et des dates.
 */
declare(strict_types=1);

/** Objectifs proposés : modèles recommandés (bibliothèque partagée, lib/templates.php) et premières actions. */
const ONBOARDING_GOALS = [
    'content' => ['label' => 'Manage my content', 'hint' => 'Plan, create and publish posts, reels and stories.', 'icon' => 'calendar',
        'templates' => ['social', 'calendar', 'content'], 'actions' => ['idea', 'plan']],
    'clients' => ['label' => 'Manage my clients', 'hint' => 'Produce content for your clients and get their approval.', 'icon' => 'briefcase',
        'templates' => ['approval', 'social', 'campaign'], 'actions' => ['approval', 'idea']],
    'team' => ['label' => 'Manage my team', 'hint' => 'Share the work, hand it off between stages, follow progress.', 'icon' => 'users',
        'templates' => ['content', 'campaign', 'tasks'], 'actions' => ['idea', 'plan']],
    'career' => ['label' => 'Build my professional career', 'hint' => 'Turn your work into case studies clients can trust.', 'icon' => 'award',
        'templates' => ['portfolio', 'video', 'social'], 'actions' => ['portfolio', 'idea']],
    'projects' => ['label' => 'Organize my projects', 'hint' => 'A clear board for any kind of work.', 'icon' => 'layers',
        'templates' => ['tasks', 'kanban', 'campaign'], 'actions' => ['idea']],
];
/** Sans objectif choisi (premiers pas passés, lien direct vers l'étape 2) : le flux de contenu historique d'abord. */
const ONBOARDING_DEFAULT_TEMPLATES = ['content', 'social', 'tasks'];
/** Catégorie d'activité facultative : elle peut seulement avancer un modèle plus adapté. */
const ONBOARDING_CATEGORIES = [
    'ecommerce' => 'E-commerce & retail', 'food' => 'Restaurant & food', 'beauty' => 'Beauty & fashion', 'agency' => 'Agency or freelance',
    'creator' => 'Creator or influencer', 'education' => 'Education & training', 'health' => 'Health & fitness', 'tech' => 'Tech & software',
    'nonprofit' => 'Non-profit', 'other' => 'Other',
];
/** Catégorie → modèle mis en premier, pour les objectifs où il a du sens. */
const ONBOARDING_CATEGORY_TEMPLATE = [
    'ecommerce' => ['template' => 'ecommerce', 'goals' => ['', 'content', 'clients', 'team']],
    'creator' => ['template' => 'video', 'goals' => ['content', 'career']],
    'agency' => ['template' => 'approval', 'goals' => ['content', 'team']],
];
const ONBOARDING_ACTIONS = [
    'idea' => ['label' => 'Create an idea', 'hint' => 'Write your first idea in the Ideas stage.', 'icon' => 'sparkles'],
    'plan' => ['label' => 'Plan content', 'hint' => 'See your content on the calendar and set publication dates.', 'icon' => 'calendar'],
    'approval' => ['label' => 'Request an approval', 'hint' => 'Invite your client to the Studio, then send them a card to approve.', 'icon' => 'shield'],
    'portfolio' => ['label' => 'Start your portfolio project', 'hint' => 'Choose the project you want to showcase first.', 'icon' => 'award'],
];
/** Quelques cartes d'exemple seulement, jamais une liste à trier. */
const ONBOARDING_EXAMPLES = 4;
/** Après une création réussie : ce qui compte comme « première action utile » (une fois, horodatée). */
const ONBOARDING_MEANINGFUL = ['card_move', 'card_handoff', 'cards_bulk', 'card_save', 'check_save', 'comment_add', 'upload', 'approval_request',
    'invite_create', 'share_save', 'portfolio_save', 'portfolio_from_studio', 'pub_save'];

/* ------------------------------------------------------------------- état */

function onboarding_row(int $uid): ?array
{
    return row('SELECT * FROM onboarding WHERE uid = ?', [$uid]);
}
/** Compte créé après la mise en service des premiers pas : seuls ceux-là y sont conduits (et voient la reprise). */
function onboarding_eligible(array $u): bool
{
    return (int) ($u['created'] ?? 0) >= (int) (meta_get('onboarding_since') ?? 0);
}
/**
 * La ligne du compte, créée au premier appel avec son identifiant de création (tiré une seule fois : deux demandes
 * simultanées lisent le même, donc un seul projet).
 */
function onboarding_ensure(int $uid): array
{
    $now = time();
    q("INSERT OR IGNORE INTO onboarding (uid, status, step, request_id, started, updated) VALUES (?, 'active', 1, ?, ?, ?)", [$uid, 'ob-' . bin2hex(random_bytes(12)), $now, $now]);
    return onboarding_row($uid);
}
/** Le Studio créé aux premiers pas, s'il existe encore et que la personne y a toujours accès. */
function onboarding_studio(array $row, array $u): ?array
{
    if ((int) $row['studio_id'] <= 0) return null;
    $s = row('SELECT s.*, p.name AS project_name FROM studios s JOIN projects p ON p.id = s.project_id WHERE s.id = ? AND s.archived = 0 AND p.archived = 0', [$row['studio_id']]);
    if (!$s) return null;
    // Accès vérifié sans interrompre la requête (load_studio répondrait 404).
    $p = row('SELECT * FROM projects WHERE id = ?', [$s['project_id']]);
    if (!$p || !can(studio_role((int) $u['id'], $s, $p), 'view')) return null;
    return $s;
}
/** Modèles proposés pour un objectif (et une catégorie) : trois au plus, tous de la bibliothèque officielle. */
function onboarding_recommend(string $goal, string $category): array
{
    $list = isset(ONBOARDING_GOALS[$goal]) ? ONBOARDING_GOALS[$goal]['templates'] : ONBOARDING_DEFAULT_TEMPLATES;
    $tweak = ONBOARDING_CATEGORY_TEMPLATE[$category] ?? null;
    if ($tweak && in_array($goal, $tweak['goals'], true)) $list = array_merge([$tweak['template']], $list);
    $official = template_official();
    return array_slice(array_values(array_filter(array_unique($list), function (string $k) use ($official): bool { return isset($official[$k]); })), 0, 3);
}
/** Résumés des modèles proposés (le premier est la recommandation). */
function onboarding_choices(string $goal, string $category): array
{
    $official = template_official();
    $out = [];
    foreach (onboarding_recommend($goal, $category) as $i => $k) {
        $s = template_summary($official[$k], $k, ['official' => true]);
        $s['cards'] = min($s['cards'], ONBOARDING_EXAMPLES);
        $s['recommended'] = $i === 0;
        $out[] = $s;
    }
    return $out;
}
/**
 * Premières actions utiles, seulement celles que le serveur accepterait : la validation demande la fonction
 * « approvals » de la formule (Solo, Team) et une carte à envoyer ; le portfolio, le modèle de portfolio.
 */
function onboarding_actions(string $goal, array $studio, string $template, int $uid): array
{
    $sid = (int) $studio['id'];
    $keys = isset(ONBOARDING_GOALS[$goal]) ? ONBOARDING_GOALS[$goal]['actions'] : ['idea'];
    $first = (int) (val('SELECT c.id FROM cards c JOIN cols co ON co.id = c.col_id WHERE c.studio_id = ? AND c.archived = 0 ORDER BY c.sample DESC, co.pos, c.pos, c.id LIMIT 1', [$sid]) ?? 0);
    $out = [];
    foreach (array_unique(array_merge($keys, ['idea'])) as $k) {
        $url = null;
        if ($k === 'idea') $url = 'studio/' . $sid . '?first=idea';
        elseif ($k === 'plan') $url = 'studio/' . $sid . '/calendar';
        elseif ($k === 'approval' && $first && plan_has(studio_account($sid), 'approvals')) {
            // Personne d'autre ne peut encore approuver : inviter le client d'abord (fenêtre Share du Studio).
            $p = row('SELECT * FROM projects WHERE id = ?', [$studio['project_id']]);
            $approvers = array_filter(studio_people($studio, $p), function (array $m, int $id) use ($uid): bool { return $id !== $uid && can((string) $m['role'], 'approve'); }, ARRAY_FILTER_USE_BOTH);
            $url = $approvers ? 'studio/' . $sid . '/card/' . $first . '?part=collab' : 'studio/' . $sid . '?share=team';
        }
        elseif ($k === 'portfolio' && $template === 'portfolio' && $first) $url = 'studio/' . $sid . '/card/' . $first;
        if ($url) $out[] = ['key' => $k, 'url' => $url] + ONBOARDING_ACTIONS[$k];
    }
    return $out;
}
/** Ce que l'application montre : état, étape où reprendre, brouillon tapé, Studio créé et premières actions. */
function onboarding_view(array $u, ?array $row): array
{
    $st = $row ? onboarding_studio($row, $u) : null;
    $status = $row ? (string) $row['status'] : 'none';
    $eligible = onboarding_eligible($u);
    return [
        'status' => $status, 'eligible' => $eligible, 'step' => $st ? 3 : max(1, min(2, (int) ($row['step'] ?? 1))),
        'goal' => (string) ($row['goal'] ?? ''), 'category' => (string) ($row['category'] ?? ''), 'template' => (string) ($row['template'] ?? ''),
        'draft' => $row ? jarr($row['draft']) : [],
        'studio' => $st ? ['id' => (int) $st['id'], 'name' => (string) $st['name'], 'project_id' => (int) $st['project_id'], 'project_name' => (string) $st['project_name']] : null,
        'actions' => $st ? onboarding_actions((string) $row['goal'], $st, (string) $row['template'], (int) $u['id']) : [],
        // Reprise proposée (bannière de l'accueil) : premiers pas commencés, ni terminés ni passés.
        'resume' => $eligible && $status === 'active',
    ];
}
/** Résumé pour « me » (décider d'une bannière sans requête de plus). */
function onboarding_brief(array $u): array
{
    $row = onboarding_row((int) $u['id']);
    $tips = $row ? jarr($row['tips']) : [];
    return ['status' => $row ? (string) $row['status'] : 'none', 'eligible' => onboarding_eligible($u), 'step' => $row ? ((int) $row['studio_id'] > 0 ? 3 : (int) $row['step']) : 0,
        // Conseils possibles (premiers pas terminés, pas masqués) : sinon l'application ne les demande même pas.
        'tips' => $row && $row['status'] === 'done' && empty($tips['off'])];
}

/* -------------------------------------------------------------------- API */

/** GET onboarding {where?, studio?} : état, objectifs, catégories, modèles proposés et, si utile, un conseil. */
function api_onboarding(array $b, array $u): array
{
    $row = onboarding_row((int) $u['id']);
    // Un conseil seulement (accueil, Studio) : rien d'autre à calculer.
    if (isset($b['where'])) return ['tip' => $row ? onboarding_tip($u, $row, (string) $b['where'], int_in($b, 'studio')) : null];
    $view = onboarding_view($u, $row);
    $goals = [];
    foreach (ONBOARDING_GOALS as $k => $g) $goals[] = ['key' => $k, 'label' => $g['label'], 'hint' => $g['hint'], 'icon' => $g['icon']];
    $goal = is_string($b['goal'] ?? null) && isset(ONBOARDING_GOALS[$b['goal']]) ? (string) $b['goal'] : $view['goal'];
    $category = is_string($b['category'] ?? null) && isset(ONBOARDING_CATEGORIES[$b['category']]) ? (string) $b['category'] : $view['category'];
    return ['onboarding' => $view, 'goals' => $goals, 'categories' => ONBOARDING_CATEGORIES, 'choices' => onboarding_choices($goal, $category)];
}
/**
 * POST onboarding_save {start?, step?, goal?, category?, template?, draft?} : enregistre l'avancement (reprise). Passer
 * les premiers pas puis y revenir les reprend. Une fois le Studio créé, l'étape 2 ne se rouvre plus.
 */
function api_onboarding_save(array $b, array $u): array
{
    $uid = (int) $u['id'];
    $row = onboarding_ensure($uid);
    $now = time();
    $set = ['updated' => $now];
    if ($row['status'] === 'skipped') $set['status'] = 'active';
    $done = $row['status'] === 'done';
    if (!$done) {
        if (array_key_exists('goal', $b)) {
            $g = is_string($b['goal']) && isset(ONBOARDING_GOALS[$b['goal']]) ? (string) $b['goal'] : '';
            if ($b['goal'] !== '' && $g === '') fail('Choose one of the goals.');
            $set['goal'] = $g;
            if ($g !== '' && !(int) $row['goal_at']) $set['goal_at'] = $now;
        }
        if (array_key_exists('category', $b)) {
            $c = is_string($b['category']) && isset(ONBOARDING_CATEGORIES[$b['category']]) ? (string) $b['category'] : '';
            if ($b['category'] !== '' && $c === '') fail('Choose a category from the list, or none.');
            $set['category'] = $c;
        }
        if (array_key_exists('template', $b)) {
            $t = is_string($b['template']) && isset(template_official()[$b['template']]) ? (string) $b['template'] : '';
            if ($b['template'] !== '' && $t === '') fail('Choose one of the templates.');
            $set['template'] = $t;
            if ($t !== '' && !(int) $row['template_at']) $set['template_at'] = $now;
        }
        if (isset($b['draft']) && is_array($b['draft']) && !(int) $row['studio_id']) {
            $set['draft'] = jenc(['name' => line_clean($b['draft']['name'] ?? '', 80), 'studio_name' => line_clean($b['draft']['studio_name'] ?? '', 80),
                'examples' => !array_key_exists('examples', $b['draft']) || !empty($b['draft']['examples'])]);
        }
        if (isset($b['step']) && !(int) $row['studio_id']) $set['step'] = max(1, min(2, int_in($b, 'step')));
    }
    $sets = implode(', ', array_map(function (string $k): string { return "$k = ?"; }, array_keys($set)));
    q("UPDATE onboarding SET $sets WHERE uid = ?", array_merge(array_values($set), [$uid]));
    $row = onboarding_row($uid);
    return ['onboarding' => onboarding_view($u, $row), 'choices' => onboarding_choices((string) $row['goal'], (string) $row['category'])];
}
/**
 * POST onboarding_create {goal?, category?, template, name, studio_name?, examples?, start?, timezone?, company_id?,
 * wizard?, request_id?} : crée le premier projet et son Studio depuis le modèle choisi, par api_template_apply (une
 * transaction : rien n'est créé si la formule ou les droits le refusent).
 *   - premiers pas : l'identifiant de création est celui de la ligne (tiré une fois) ; une demande rejouée, même en
 *     parallèle, renvoie le même Studio ; ensuite l'étape 3 reste affichée. Le Studio s'ouvre en Mode Simple pour la
 *     personne (son choix d'affichage pour ce Studio), sauf si le Mode Simple par défaut est coupé (STM_SIMPLE_MODE_DEFAULT).
 *   - assistant (wizard, comptes existants ou nouveau projet) : identifiant fourni par l'application pour cette
 *     création ; aucune préférence ni état des premiers pas n'est modifié.
 */
function api_onboarding_create(array $b, array $u): array
{
    $uid = (int) $u['id'];
    $wizard = !empty($b['wizard']);
    $goal = is_string($b['goal'] ?? null) && isset(ONBOARDING_GOALS[$b['goal']]) ? (string) $b['goal'] : '';
    $category = is_string($b['category'] ?? null) && isset(ONBOARDING_CATEGORIES[$b['category']]) ? (string) $b['category'] : '';
    $ref = is_string($b['template'] ?? null) ? (string) $b['template'] : '';
    $official = template_official();
    if (!isset($official[$ref])) fail('Choose one of the templates.');
    $name = line_clean($b['name'] ?? '', 80);
    if ($name === '') fail('Give your project or brand a name.');
    if ($wizard) {
        $req = is_string($b['request_id'] ?? null) && preg_match('/^[A-Za-z0-9_-]{8,64}$/', $b['request_id']) ? (string) $b['request_id'] : '';
        if ($req === '') fail('This request is missing its identifier. Reload the page and try again.');
    } else {
        onboarding_ensure($uid);
        $req = '';   // lu dans la transaction (voir plus bas)
    }
    // Paramètres du modèle ({{brand}}, {{client}}…) : tous remplis avec le nom du projet.
    $params = [];
    foreach ($official[$ref]['params'] as $p) $params[$p['key']] = mb_substr($name, 0, 60);
    $res = tx(function () use ($uid, $wizard, $ref, $name, $params, $b, $req, $goal, $category, $u): array {
        if (!$wizard) {
            $row = onboarding_row($uid);
            if ($row && ($st = onboarding_studio($row, $u))) return ['studio_id' => (int) $st['id'], 'project_id' => (int) $st['project_id'], 'reused' => true, 'template' => (string) $row['template']];
            // Studio créé puis archivé, supprimé ou plus accessible : une nouvelle création, avec un nouvel identifiant.
            if ((int) $row['studio_id'] > 0) {
                $row['request_id'] = 'ob-' . bin2hex(random_bytes(12));
                q('UPDATE onboarding SET request_id = ?, studio_id = 0, project_id = 0 WHERE uid = ?', [$row['request_id'], $uid]);
            }
            $req = (string) $row['request_id'];
        }
        $r = api_template_apply(['template' => $ref, 'project_name' => $name, 'company_id' => int_in($b, 'company_id'), 'name' => $b['studio_name'] ?? '',
            'start' => $b['start'] ?? null, 'timezone' => $b['timezone'] ?? null, 'examples' => !array_key_exists('examples', $b) || !empty($b['examples']),
            'examples_max' => ONBOARDING_EXAMPLES, 'params' => $params, 'request_id' => $req], $u);
        if (!$wizard) {
            if (STM_SIMPLE_MODE_DEFAULT) {
                q('INSERT INTO studio_views (uid, studio_id, mode, updated) VALUES (?, ?, ?, ?) ON CONFLICT(uid, studio_id) DO UPDATE SET mode = excluded.mode, updated = excluded.updated',
                    [$uid, $r['studio_id'], 'simple', time()]);
            }
            $now = time();
            // Le brouillon tapé est effacé : il ne servait qu'à reprendre.
            q("UPDATE onboarding SET status = CASE WHEN status = 'skipped' THEN 'active' ELSE status END, step = 3, goal = ?, category = ?, template = ?,
                draft = '{}', project_id = ?, studio_id = ?, goal_at = CASE WHEN goal_at = 0 AND ? <> '' THEN ? ELSE goal_at END,
                template_at = CASE WHEN template_at = 0 THEN ? ELSE template_at END, project_at = CASE WHEN project_at = 0 THEN ? ELSE project_at END, updated = ? WHERE uid = ?",
                [$goal, $category, $ref, $r['project_id'], $r['studio_id'], $goal, $now, $now, $now, $now, $uid]);
        }
        return ['studio_id' => (int) $r['studio_id'], 'project_id' => (int) $r['project_id'], 'reused' => (bool) $r['reused'], 'template' => $ref];
    });
    $st = row('SELECT s.*, p.name AS project_name FROM studios s JOIN projects p ON p.id = s.project_id WHERE s.id = ?', [$res['studio_id']]);
    $out = $res + ['studio' => ['id' => (int) $st['id'], 'name' => (string) $st['name'], 'project_id' => (int) $st['project_id'], 'project_name' => (string) $st['project_name']],
        'actions' => onboarding_actions($wizard ? $goal : (string) (onboarding_row($uid)['goal'] ?? $goal), $st, $res['template'], $uid)];
    if (!$wizard) $out['onboarding'] = onboarding_view($u, onboarding_row($uid));
    return $out;
}
/**
 * POST onboarding_finish {action? | skip?} : termine les premiers pas (avec la première action choisie, ou « studio »
 * pour simplement ouvrir le Studio) ou les passe. Renvoie l'écran où aller.
 */
function api_onboarding_finish(array $b, array $u): array
{
    $uid = (int) $u['id'];
    $row = onboarding_ensure($uid);
    $now = time();
    $st = onboarding_studio($row, $u);
    if (!empty($b['skip']) && !$st) {
        if ($row['status'] !== 'done') q("UPDATE onboarding SET status = 'skipped', skipped_at = CASE WHEN skipped_at = 0 THEN ? ELSE skipped_at END, updated = ? WHERE uid = ?", [$now, $now, $uid]);
        return ['go' => '/projects', 'onboarding' => onboarding_view($u, onboarding_row($uid))];
    }
    if (!$st) fail('Create your workspace first, or skip this step.', 409, 'stale');
    $key = (string) ($b['action'] ?? 'studio');
    $go = 'studio/' . $st['id'];
    if ($key !== 'studio') {
        $found = null;
        foreach (onboarding_actions((string) $row['goal'], $st, (string) $row['template'], $uid) as $a) if ($a['key'] === $key) $found = $a;
        if (!$found) fail('This first action is not available for your workspace.');
        $go = $found['url'];
    }
    q("UPDATE onboarding SET status = 'done', first_action = CASE WHEN first_action = '' THEN ? ELSE first_action END, done_at = CASE WHEN done_at = 0 THEN ? ELSE done_at END, updated = ? WHERE uid = ?",
        [$key, $now, $now, $uid]);
    return ['go' => '/' . $go, 'onboarding' => onboarding_view($u, onboarding_row($uid))];
}

/* ------------------------------------------------------- conseils au fil de l'eau */

/**
 * Un seul conseil à la fois, à l'endroit où il sert (« home » ou le Studio des premiers pas), seulement après des
 * premiers pas terminés, jamais pour ce qui est déjà fait ni ce que la personne a écarté. Rien d'obligatoire : ni
 * profil complet, ni invitation, ni assistant IA. « Complete your profile » et le prochain jalon du parcours ont déjà
 * leur place sur l'accueil : ils ne sont pas répétés ici.
 */
function onboarding_tip(array $u, array $row, string $where, int $studioId): ?array
{
    if ($row['status'] !== 'done') return null;
    $tips = jarr($row['tips']);
    if (!empty($tips['off'])) return null;
    $st = onboarding_studio($row, $u);
    if (!$st) return null;
    if ($where === 'studio' && $studioId !== (int) $st['id']) return null;
    $gone = array_flip(is_array($tips['dismissed'] ?? null) ? $tips['dismissed'] : []);
    $uid = (int) $u['id'];
    $sid = (int) $st['id'];
    $pid = (int) $st['project_id'];
    $goal = (string) $row['goal'];
    $cand = [];
    if ((int) $row['card_at'] === 0) $cand[] = ['first_card', ['studio'], 'Add your first idea: type it in the box at the top of Ideas.', 'Add an idea', 'studio/' . $sid . '?first=idea'];
    elseif ((int) $row['action_at'] === 0) $cand[] = ['next_step', ['studio'], 'Move a card forward with its Next step button — the card keeps its history.', '', ''];
    if (in_array($goal, ['clients', 'team'], true) && (int) val('SELECT COUNT(*) FROM project_members WHERE project_id = ?', [$pid]) <= 1
        && !val("SELECT 1 FROM invites WHERE project_id = ? AND status = 'pending'", [$pid])) {
        $cand[] = ['invite', ['studio', 'home'], $goal === 'clients' ? 'Invite your client so they can follow and approve the work.' : 'Invite your team: everyone sees the same cards.', 'Invite', 'project/' . $pid];
    }
    if ($goal === 'career' && val('SELECT 1 FROM cards WHERE studio_id = ? AND done_at > 0', [$sid]) && !val('SELECT 1 FROM portfolio WHERE uid = ?', [$uid])) {
        $cand[] = ['case', ['home', 'studio'], 'You finished a card: turn it into a case study for your profile (Studio menu › Create a case study).', 'Open the Studio', 'studio/' . $sid];
    }
    if ((int) $row['action_at'] > 0) $cand[] = ['advanced', ['studio'], 'Need levels, handoffs or bulk actions? Switch to Advanced above the board — same cards, nothing is lost.', '', ''];
    if ((int) $row['action_at'] > 0 && !val('SELECT 1 FROM ai_grants WHERE uid = ?', [$uid])) {   // jetons et applications : ai_grants
        $cand[] = ['ai', ['home'], 'Optional: connect your own AI assistant (Claude, ChatGPT…) to work in Studioma from a chat.', 'See how', 'settings/ai'];
    }
    foreach ($cand as $c) {
        if (isset($gone[$c[0]]) || !in_array($where, $c[1], true)) continue;
        return ['key' => $c[0], 'text' => $c[2], 'label' => $c[3], 'url' => $c[4]];
    }
    return null;
}
/** POST onboarding_tip {dismiss: clé | off: true} : écarter un conseil, ou ne plus en voir. */
function api_onboarding_tip(array $b, array $u): array
{
    $uid = (int) $u['id'];
    $row = onboarding_row($uid);
    if (!$row) return [];
    $tips = jarr($row['tips']);
    if (!empty($b['off'])) $tips['off'] = true;
    $k = is_string($b['dismiss'] ?? null) ? preg_replace('/[^a-z_]/', '', $b['dismiss']) : '';
    if ($k !== '') $tips['dismissed'] = array_values(array_unique(array_merge(is_array($tips['dismissed'] ?? null) ? $tips['dismissed'] : [], [mb_substr($k, 0, 20)])));
    q('UPDATE onboarding SET tips = ?, updated = ? WHERE uid = ?', [jenc((object) $tips), time(), $uid]);
    return [];
}

/* ----------------------------------------------------------- mesures d'activation */

/**
 * Après une action réussie (api.php) : première carte créée par la personne, puis première action utile — une fois
 * chacune, seulement après la création de l'espace des premiers pas. Une requête UPDATE, sans lecture.
 */
function onboarding_after(string $action, bool $post, ?array $u): void
{
    if (!$post || !$u || empty($u['id']) || !empty($u['guest'])) return;
    $card = in_array($action, ['card_create', 'idea_file'], true);
    if (!$card && !in_array($action, ONBOARDING_MEANINGFUL, true)) return;
    try {
        $col = $card ? 'card_at' : 'action_at';
        $now = time();
        q("UPDATE onboarding SET $col = ? WHERE uid = ? AND $col = 0 AND project_at > 0", [$now, (int) $u['id']]);
        // La personne travaille déjà dans son espace (sans passer par l'étape 3) : les premiers pas sont terminés.
        q("UPDATE onboarding SET status = 'done', first_action = CASE WHEN first_action = '' THEN 'own' ELSE first_action END, done_at = ?, updated = ? WHERE uid = ? AND status = 'active' AND project_at > 0",
            [$now, $now, (int) $u['id']]);
    } catch (Throwable $e) {
        error_log('studioma onboarding: ' . $e->getMessage());
    }
}
/** Entonnoir des premiers pas (administration) : comptes, jamais de contenu. */
function onboarding_funnel(int $days): array
{
    $since = time() - $days * 86400;
    $n = function (string $where) use ($since): int { return (int) val("SELECT COUNT(*) FROM onboarding WHERE started >= ? AND $where", [$since]); };
    $goals = [];
    foreach (rows('SELECT goal, COUNT(*) AS n FROM onboarding WHERE started >= ? AND goal <> \'\' GROUP BY goal', [$since]) as $r) $goals[(string) $r['goal']] = (int) $r['n'];
    $templates = [];
    foreach (rows('SELECT template, COUNT(*) AS n FROM onboarding WHERE started >= ? AND project_at > 0 GROUP BY template', [$since]) as $r) $templates[(string) $r['template']] = (int) $r['n'];
    return [
        'days' => $days, 'started' => $n('1 = 1'), 'goal' => $n('goal_at > 0'), 'template' => $n('template_at > 0'), 'project' => $n('project_at > 0'),
        'card' => $n('card_at > 0'), 'action' => $n('action_at > 0'), 'done' => $n("status = 'done'"), 'skipped' => $n("status = 'skipped'"),
        'goals' => $goals, 'templates' => $templates,
    ];
}
