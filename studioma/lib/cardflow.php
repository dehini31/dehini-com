<?php
/**
 * Carte intelligente (module 02 du programme d'évolution, docs/studioma-evolution.md) :
 *   - les PROCHAINES ACTIONS d'une carte, calculées par une seule règle partagée par le panneau de la carte (Mode Simple
 *     et Mode Avancé), le bouton « étape suivante » du tableau en Mode Simple et le serveur MCP ;
 *   - l'endroit où arrive une nouvelle idée (ajout rapide, boîte à idées, MCP).
 *
 * Les actions sont des CONSEILS : elles s'exécutent par les actions existantes (card_move, card_handoff,
 * approval_request, portfolio_from_studio, card_save), qui gardent toutes leurs vérifications côté serveur. On ne
 * propose que ce que le serveur accepterait pour cette personne (droits, formule, validateurs possibles).
 *
 * Elles suivent le flux réel du Studio : la colonne suivante du niveau, le relais (automatique ou manuel) du niveau,
 * l'étape simple de la colonne (lib/views.php) quand le Studio est « correspondant » — sinon le nom de la colonne.
 * Rien n'est jamais marqué « publié » sans que la personne le confirme ; une tâche (type Task) n'est jamais « publiée ».
 */
declare(strict_types=1);

/** Contexte d'un Studio, chargé une fois (tableau entier ou panneau d'une carte) : aucune requête par carte ensuite. */
function cardflow_ctx(array $s, array $u): array
{
    $sid = (int) $s['id'];
    $levels = [];
    foreach (studio_levels($sid) as $l) $levels[(int) $l['id']] = $l;
    $cols = [];
    $byLevel = [];
    foreach (workflow_cols($sid) as $c) {
        $cols[(int) $c['id']] = $c;
        $byLevel[(int) $c['level_id']][] = $c;
    }
    $uid = (int) $u['id'];
    $guest = !empty($u['guest']) ? $u['guest'] : null;
    $approvers = false;
    $client = false;
    $guestAll = false;
    $guestCards = [];
    if (!$guest) {
        foreach (studio_people($s, $s['project']) as $pid => $m) {
            if ((int) $pid === $uid || !can($m['role'], 'approve')) continue;
            $approvers = true;
            if ($m['role'] === 'client') $client = true;
        }
        // Invités d'un lien qui peuvent valider : tout le Studio, ou une seule carte (lib/share.php).
        foreach (guest_approvers($sid) as $g) {
            if ($g['card'] > 0) $guestCards[$g['card']] = true; else $guestAll = true;
        }
    }
    return [
        'sid' => $sid, 'levels' => $levels, 'cols' => $cols, 'by_level' => $byLevel, 'mapped' => cols_mapped(array_values($cols)),
        'role' => (string) $s['role'], 'uid' => $uid, 'guest' => $guest,
        'approvals' => !$guest && plan_has(project_account($s['project']), 'approvals'),
        'approvers' => $approvers, 'client' => $client, 'guest_all' => $guestAll, 'guest_cards' => $guestCards,
    ];
}

/** Niveau qui reçoit les cartes d'un niveau (même règle que lib/studio.php › level_target, sans requête). */
function cardflow_target(array $ctx, array $level): ?array
{
    $chosen = (int) $level['handoff_level'];
    if ($chosen > 0 && $chosen !== (int) $level['id'] && isset($ctx['levels'][$chosen])) return $ctx['levels'][$chosen];
    $ids = array_keys($ctx['levels']);
    $i = array_search((int) $level['id'], $ids, true);
    return $i === false ? null : ($ctx['levels'][$ids[$i + 1] ?? -1] ?? null);
}

/** La carte se publie-t-elle ? Type connu : tout sauf Task ; type inconnu : seulement si plateformes ou date de publication. */
function cardflow_publishes(array $c): bool
{
    $t = (string) ($c['ctype'] ?? '');
    if ($t !== '') return !in_array($t, STM_UNPUBLISHED_TYPES, true);
    return jarr($c['platforms'] ?? '[]') !== [] || (string) ($c['publish_at'] ?? '') !== '';
}

/**
 * Prochaines actions d'une carte, la plus utile d'abord. $c : la ligne de la carte (cards.*). $extra :
 *   members  ids des collaborateurs (sinon lus en base) ;  pending  la demande de validation en cours (ligne) ;
 *   portfolio  id d'une étude de cas de la personne tirée de cette carte (0 : aucune) ;  board  calcul léger du tableau.
 * Chaque action : key, label, kind (move | handoff | complete | approval | decide | edit | results | portfolio | wait),
 * et selon le cas col (colonne visée), section et field (où aller dans le panneau), confirm, hint, url.
 */
function card_actions(array $c, array $ctx, array $extra = []): array
{
    $col = $ctx['cols'][(int) $c['col_id']] ?? null;
    if (!$col || (int) ($c['archived'] ?? 0)) return [];
    $level = $ctx['levels'][(int) $col['level_id']] ?? null;
    if (!$level) return [];
    $uid = $ctx['uid'];
    $g = $ctx['guest'];
    $members = $extra['members'] ?? null;
    $involved = $uid > 0 && ((int) $c['assignee'] === $uid || (int) $c['created_by'] === $uid
        || ($members !== null ? in_array($uid, array_map('intval', $members), true) : card_involves($c, $uid)));
    $canEdit = !$g && (can($ctx['role'], 'edit') || (can($ctx['role'], 'work') && $involved));
    $out = [];
    $pending = $extra['pending'] ?? null;

    // Validation en attente : la personne désignée (ou un propriétaire à sa place) décide ; les autres attendent.
    if ((string) $c['approval'] === 'pending') {
        $decider = $pending && ($g ? (int) $g['gid'] > 0 && (int) $pending['approver_guest'] === (int) $g['gid']
            : ((int) $pending['approver_uid'] === $uid && $uid > 0) || can($ctx['role'], 'own'));
        if ($decider) $out[] = ['key' => 'decide', 'label' => 'Review and decide', 'kind' => 'decide', 'section' => 'collaboration'];
        elseif (empty($extra['board'])) $out[] = ['key' => 'waiting', 'label' => 'Waiting for approval', 'kind' => 'wait', 'section' => 'collaboration'];
    }
    // Les invités n'ont que la décision : le reste passe par les colonnes de leur lien (tableau habituel).
    if ($g || !$canEdit) return $out;

    $stage = col_stage($col);
    $publishes = cardflow_publishes($c);
    $hasBrief = trim(rich_text((string) ($c['body'] ?? ''), 40) . rich_text((string) ($c['script'] ?? ''), 40)) !== '';
    $canRequest = $ctx['approvals'] && ($ctx['approvers'] || $ctx['guest_all'] || isset($ctx['guest_cards'][(int) $c['id']]))
        && in_array((string) $c['approval'], ['', 'changes', 'approved'], true) && $col['kind'] === '';
    $request = $canRequest ? ['key' => 'request_approval', 'kind' => 'approval', 'section' => 'collaboration',
        'label' => (string) $c['approval'] === 'changes' ? 'Ask for approval again' : ($ctx['client'] ? 'Request client approval' : 'Request approval')] : null;

    if ((string) $c['approval'] === 'changes') {
        $out[] = ['key' => 'revise', 'label' => 'Address the requested changes', 'kind' => 'edit', 'section' => 'collaboration'];
    }

    // Terminée : résultats de publication, puis étude de cas (portfolio) — jamais pour une tâche.
    if ($col['kind'] === 'done') {
        if (empty($extra['board']) && $publishes) {
            if ((string) $c['publish_url'] === '') {
                $out[] = ['key' => 'add_results', 'label' => 'Add publication results', 'kind' => 'results', 'section' => 'results', 'field' => 'publish_url'];
            } else {
                if (jarr($c['metrics'] ?? '{}') === []) $out[] = ['key' => 'add_results', 'label' => 'Add performance results', 'kind' => 'results', 'section' => 'results', 'field' => 'metrics'];
                $pf = (int) ($extra['portfolio'] ?? 0);
                $out[] = $pf ? ['key' => 'portfolio_open', 'label' => 'Open the portfolio draft', 'kind' => 'portfolio', 'url' => 'profile?case=' . $pf]
                    : ['key' => 'portfolio_draft', 'label' => 'Create a portfolio draft', 'kind' => 'portfolio'];
            }
        }
        return $out;
    }
    if ($col['kind'] === 'cancelled') return $out;

    // Idée encore vide : la développer (brief ou script) avant de la faire avancer.
    $isIdea = $stage === 'ideas' || (!$ctx['mapped'] && (int) $col['principal'] && (int) array_key_first($ctx['levels']) === (int) $level['id']);
    if ($isIdea && !$hasBrief && empty($extra['board'])) {
        $out[] = ['key' => 'develop_idea', 'label' => 'Develop idea', 'kind' => 'edit', 'section' => 'overview', 'field' => 'body'];
    }
    if ($stage === 'review' && $request && (string) $c['approval'] !== 'approved') { $out[] = $request; $request = null; }

    // L'étape suivante du flux réel : relais manuel du niveau, sinon la colonne qui suit dans le niveau.
    $target = cardflow_target($ctx, $level);
    $step = null;
    if ($level['handoff'] === 'manual' && (int) $level['handoff_col'] === (int) $col['id'] && $target) {
        $step = ['key' => 'handoff', 'label' => 'Send to ' . $target['name'], 'kind' => 'handoff'];
    } else {
        $next = null;
        $seen = false;
        foreach ($ctx['by_level'][(int) $level['id']] ?? [] as $n) {
            if ($seen && $n['kind'] !== 'cancelled') { $next = $n; break; }
            if ((int) $n['id'] === (int) $col['id']) $seen = true;
        }
        if ($next && $next['kind'] === 'done') {
            // Jamais « publiée » sans que la personne le confirme (et sans lien, elle le confirme expressément).
            $step = ['key' => 'complete', 'kind' => 'complete', 'col' => (int) $next['id'], 'label' => $publishes ? 'Mark as published' : 'Mark as completed',
                'confirm' => $publishes ? ((string) $c['publish_url'] === '' ? 'Confirm that this content is published. You can add its link in Results afterwards.' : 'Confirm that this content is published.') : 'Mark this card as completed?'];
        } elseif ($next) {
            $ns = col_stage($next);
            $label = 'Next: ' . $next['name'];
            $key = 'next';
            if ($ctx['mapped']) {
                if ($stage === 'ideas' && $ns === 'progress') { $label = 'Start production'; $key = 'start_production'; }
                elseif ($ns === 'review' && $stage !== 'review') { $label = 'Request review'; $key = 'request_review'; }
                elseif ($ns === 'ready' && $stage !== 'ready' && $publishes) { $label = 'Prepare publication'; $key = 'prepare_publication'; }
            }
            $step = ['key' => $key, 'label' => $label, 'kind' => 'move', 'col' => (int) $next['id']];
            // Colonne finale à relais automatique : la carte passera au niveau suivant (le serveur s'en charge).
            if ((int) $level['handoff_col'] === (int) $next['id'] && $level['handoff'] === 'auto' && $target) $step['hint'] = 'Then handed off to ' . $target['name'];
        }
    }
    if ($step) {
        $step['name'] = isset($step['col']) ? (string) $ctx['cols'][$step['col']]['name'] : ($target ? (string) $target['name'] : '');
        $out[] = $step;
    }
    if ($request && (string) $c['approval'] !== 'approved') $out[] = $request;
    // Prête à publier mais sans date : la planifier (date de publication, distincte de l'échéance).
    if ($stage === 'ready' && $publishes && (string) $c['publish_at'] === '' && empty($extra['board'])) {
        $out[] = ['key' => 'plan_publication', 'label' => 'Set the publication date', 'kind' => 'edit', 'section' => 'planning', 'field' => 'publish_at'];
    }
    return $out;
}

/** L'étape du flux proposée sur une carte du tableau (Mode Simple) : déplacement, relais ou fin — rien d'autre. */
function card_board_next(array $c, array $ctx, array $members): ?array
{
    foreach (card_actions($c, $ctx, ['members' => $members, 'board' => true]) as $a) {
        if (in_array($a['kind'], ['move', 'handoff', 'complete'], true)) return $a;
    }
    return null;
}

/**
 * Colonne où arrive une nouvelle idée : la première colonne « Ideas » d'un Studio correspondant, sinon la colonne
 * principale du premier niveau (ajout rapide, boîte à idées, serveur MCP : une seule règle).
 */
function studio_idea_col(int $sid): ?array
{
    $cols = workflow_cols($sid);
    if (cols_mapped($cols)) {
        foreach ($cols as $c) if (col_stage($c) === 'ideas') return $c;
    }
    $first = studio_levels($sid)[0] ?? null;
    return $first ? level_principal((int) $first['id']) : null;
}

/* ------------------------------------------------ boîte à idées personnelle (capture rapide) */

/**
 * Idées notées en vitesse, PRIVÉES à leur auteur (aucun membre d'un projet ne les voit) jusqu'à ce qu'il les range dans
 * un Studio : elles deviennent alors une carte ordinaire, créée par api_card_create (mêmes droits, même limite de la
 * formule, même historique). Pas de second gestionnaire de tâches : ni échéance, ni responsable, ni colonne ici.
 */
const IDEAS_MAX = 500;

function idea_view(array $i): array
{
    return ['id' => (int) $i['id'], 'title' => (string) $i['title'], 'note' => (string) $i['note'], 'ctype' => (string) $i['ctype'],
        'created' => (int) $i['created'], 'updated' => (int) $i['updated']];
}
/** L'idée d'un compte, ou « introuvable » (celle d'un autre compte n'existe pas pour lui). */
function own_idea(int $id, array $u): array
{
    $i = row('SELECT * FROM ideas WHERE id = ? AND uid = ?', [$id, (int) $u['id']]);
    if (!$i) not_found('This idea');
    return $i;
}
/** GET ideas : les idées de la personne, les plus récentes d'abord. */
function api_ideas(array $b, array $u): array
{
    return ['ideas' => array_map('idea_view', rows('SELECT * FROM ideas WHERE uid = ? ORDER BY id DESC LIMIT ?', [(int) $u['id'], IDEAS_MAX]))];
}
/** POST idea_save {id?, title, note?, ctype?} : note une idée (ou la corrige). */
function api_idea_save(array $b, array $u): array
{
    $uid = (int) $u['id'];
    $title = line_clean($b['title'] ?? '', 200);
    if ($title === '') fail('Write your idea in a few words.');
    $data = ['title' => $title, 'note' => str_clean($b['note'] ?? '', 4000),
        'ctype' => isset($b['ctype']) && isset(STM_CONTENT_TYPES[$b['ctype']]) ? (string) $b['ctype'] : '', 'updated' => time()];
    $id = int_in($b, 'id');
    if ($id) {
        own_idea($id, $u);
        $sets = implode(', ', array_map(function (string $k): string { return "$k = ?"; }, array_keys($data)));
        q("UPDATE ideas SET $sets WHERE id = ?", array_merge(array_values($data), [$id]));
    } else {
        rate('idea_save', 120, 3600, 'u' . $uid);
        if ((int) val('SELECT COUNT(*) FROM ideas WHERE uid = ?', [$uid]) >= IDEAS_MAX) fail('Your idea inbox is full. Add some ideas to a Studio or delete them first.');
        $id = insert('ideas', $data + ['uid' => $uid, 'created' => time()]);
    }
    return ['idea' => idea_view(own_idea($id, $u))];
}
function api_idea_delete(array $b, array $u): array
{
    $i = own_idea(int_in($b, 'id'), $u);
    q('DELETE FROM ideas WHERE id = ?', [$i['id']]);
    return [];
}
/**
 * POST idea_file {id, studio} : range l'idée dans un Studio, là où arrivent les nouvelles idées (studio_idea_col).
 * La carte est créée par api_card_create (droits « work », limite mensuelle de la formule) et l'idée disparaît de la
 * boîte, dans la même transaction.
 */
function api_idea_file(array $b, array $u): array
{
    $i = own_idea(int_in($b, 'id'), $u);
    $s = load_studio(int_in($b, 'studio'), $u, 'work');
    $col = studio_idea_col((int) $s['id']);
    if (!$col) fail('This Studio has no column yet. Add a level first.');
    $note = trim((string) $i['note']);
    $card = tx(function () use ($i, $col, $note, $u): array {
        $r = api_card_create(['col_id' => (int) $col['id'], 'title' => (string) $i['title'], 'ctype' => (string) $i['ctype'],
            'body' => $note === '' ? '' : '<p>' . nl2br(htmlspecialchars($note, ENT_QUOTES)) . '</p>'], $u);
        q('DELETE FROM ideas WHERE id = ?', [$i['id']]);
        return $r['card'];
    });
    return ['card' => $card, 'studio_id' => (int) $s['id'], 'col' => (string) $col['name']];
}
