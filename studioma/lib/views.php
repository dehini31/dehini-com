<?php
/**
 * Mode Simple et Mode Avancé d'un Studio (module 01 du programme d'évolution, docs/studioma-evolution.md).
 *
 * Le Mode Simple est une PRÉSENTATION des mêmes niveaux, colonnes et cartes : aucune donnée en double, aucun
 * Studio séparé. Il regroupe les colonnes en cinq étapes simples (Ideas, In Progress, Review, Ready,
 * Published / Completed) et déplace les cartes avec les mêmes fonctions que le Mode Avancé (card_move,
 * card_handoff) : droits, passages de relais et validations s'appliquent à l'identique.
 *
 * Correspondance colonne → étape :
 *   - colonnes « done » / « cancelled » (cols.kind) : Published / Completed, ou Cancelled — toujours ;
 *   - autres colonnes : cols.stage, ENREGISTRÉE (modèle du Studio à sa création, ou choix d'un responsable) ;
 *     jamais devinée d'après le nom d'une colonne. Si une colonne n'a pas d'étape, le Studio n'est pas
 *     « correspondant » : le Mode Simple montre alors ses vraies colonnes, dans une mise en page simplifiée,
 *     et propose aux responsables de les faire correspondre (suggestions à confirmer).
 *
 * Choisir un affichage ne modifie aucune carte ni aucun réglage du Studio, et ne change rien pour les autres membres.
 */
declare(strict_types=1);

const SIMPLE_STAGES = ['ideas' => 'Ideas', 'progress' => 'In Progress', 'review' => 'Review', 'ready' => 'Ready', 'done' => 'Published / Completed'];
/** Étapes qu'un responsable peut attribuer à une colonne ordinaire (« done » vient de cols.kind). */
const SIMPLE_SETTABLE = ['ideas', 'progress', 'review', 'ready'];
const VIEW_MODES = ['simple', 'advanced'];

/**
 * Affichage d'un Studio pour une personne (une seule règle, testée échelon par échelon) :
 *   1. son choix pour ce Studio (bouton Simple / Advanced) ;
 *   2. son affichage par défaut, s'il l'a choisi dans Settings ;
 *   3. interrupteur STM_SIMPLE_MODE_DEFAULT coupé : Mode Avancé ;
 *   4. compte créé avant la mise en service (meta « views_since ») : Mode Avancé — l'expérience actuelle est gardée ;
 *   5. affichage par défaut du Studio (simple pour un Studio créé d'un modèle standard, advanced pour un Studio vide) ;
 *   6. sinon Mode Simple (nouveaux comptes).
 * Retourne ['mode' => simple|advanced, 'source' => …].
 */
function view_resolve(array $u, array $studio): array
{
    $uid = (int) $u['id'];
    $chosen = (string) (val('SELECT mode FROM studio_views WHERE uid = ? AND studio_id = ?', [$uid, $studio['id']]) ?? '');
    if (in_array($chosen, VIEW_MODES, true)) return ['mode' => $chosen, 'source' => 'studio_choice'];
    $default = (string) (user_settings($u)['ui_mode'] ?? '');
    if (in_array($default, VIEW_MODES, true)) return ['mode' => $default, 'source' => 'user_default'];
    if (!STM_SIMPLE_MODE_DEFAULT) return ['mode' => 'advanced', 'source' => 'switched_off'];
    $since = (int) (meta_get('views_since') ?? 0);
    if ((int) ($u['created'] ?? 0) < $since) return ['mode' => 'advanced', 'source' => 'existing_account'];
    $studioDefault = (string) ($studio['view_mode'] ?? '');
    if (in_array($studioDefault, VIEW_MODES, true)) return ['mode' => $studioDefault, 'source' => 'studio_default'];
    return ['mode' => 'simple', 'source' => 'new_account'];
}

/** Étape simple effective d'une colonne ('' = non attribuée). */
function col_stage(array $c): string
{
    if ($c['kind'] === 'done') return 'done';
    if ($c['kind'] === 'cancelled') return 'cancelled';
    return in_array((string) ($c['stage'] ?? ''), SIMPLE_SETTABLE, true) ? (string) $c['stage'] : '';
}
/** Colonnes actives d'un Studio dans l'ordre du flux (niveaux puis colonnes). */
function workflow_cols(int $sid): array
{
    return rows('SELECT co.* FROM cols co JOIN levels l ON l.id = co.level_id WHERE co.studio_id = ? AND co.archived = 0 AND l.archived = 0
        ORDER BY l.pos, l.id, co.pos, co.id', [$sid]);
}
/** Toutes les colonnes ordinaires ont une étape (et le Studio a au moins une colonne). */
function cols_mapped(array $cols): bool
{
    $any = false;
    foreach ($cols as $c) {
        if ($c['kind'] !== '') continue;
        $any = true;
        if (col_stage($c) === '') return false;
    }
    return $any || (bool) $cols;
}

/**
 * Étape d'une colonne qui vient d'être créée, restaurée ou de redevenir ordinaire : si le reste du Studio est
 * déjà correspondant, celle de la colonne ordinaire qui la précède dans son niveau (à défaut la suivante, puis la
 * dernière des niveaux précédents, sinon « In Progress ») ; sinon '' (le Studio reste à faire correspondre).
 * Déduction par la position seulement, jamais par le nom. $pending : colonnes du même lot, pas encore traitées.
 */
function col_default_stage(int $sid, int $colId, array $pending = []): string
{
    $cols = workflow_cols($sid);
    $skip = array_merge([$colId], $pending);
    $others = array_values(array_filter($cols, function (array $c) use ($skip): bool { return !in_array((int) $c['id'], $skip, true); }));
    if (!$others || !cols_mapped($others)) return '';
    $idx = array_search($colId, array_map('intval', array_column($cols, 'id')), true);
    if ($idx === false) return 'progress';
    $level = (int) $cols[$idx]['level_id'];
    $staged = function (array $c): bool { return $c['kind'] === '' && col_stage($c) !== ''; };
    for ($i = $idx - 1; $i >= 0; $i--) {
        if ((int) $cols[$i]['level_id'] === $level && $staged($cols[$i])) return col_stage($cols[$i]);
    }
    for ($i = $idx + 1, $n = count($cols); $i < $n; $i++) {
        if ((int) $cols[$i]['level_id'] === $level && $staged($cols[$i])) return col_stage($cols[$i]);
    }
    for ($i = $idx - 1; $i >= 0; $i--) {
        if ($staged($cols[$i])) return col_stage($cols[$i]);
    }
    return 'progress';
}
/** Donne son étape par défaut à une colonne sans étape (voir col_default_stage). */
function col_assign_default_stage(int $sid, int $colId): void
{
    $stage = col_default_stage($sid, $colId);
    if ($stage !== '') q("UPDATE cols SET stage = ? WHERE id = ? AND kind = '' AND stage = ''", [$stage, $colId]);
}
/** Niveau restauré des archives : ses colonnes ordinaires sans étape en reçoivent une, dans l'ordre (Studio correspondant seulement). */
function level_assign_default_stages(int $sid, int $levelId): void
{
    $pending = array_map('intval', array_column(rows("SELECT id FROM cols WHERE level_id = ? AND archived = 0 AND kind = '' AND stage = '' ORDER BY pos, id", [$levelId]), 'id'));
    while ($pending) {
        $id = array_shift($pending);
        $stage = col_default_stage($sid, $id, $pending);
        if ($stage === '') return;
        q('UPDATE cols SET stage = ? WHERE id = ?', [$stage, $id]);
    }
}

/**
 * Suggestions pour un responsable dont le Studio n'est pas correspondant : l'étape du modèle quand la colonne
 * est restée celle du modèle (même niveau, même nom, même rôle), sinon Ideas pour la toute première colonne et
 * In Progress pour les autres. Ce ne sont que des propositions : rien n'est enregistré sans sa confirmation.
 */
function view_stage_hints(array $levels, array $cols): array
{
    $levelIndex = [];
    foreach (array_values($levels) as $i => $l) $levelIndex[(int) $l['id']] = $i;
    $finals = [];
    foreach ($levels as $l) if ((int) $l['handoff_col']) $finals[(int) $l['handoff_col']] = true;
    $known = [];
    foreach (STUDIO_TEMPLATES as $tpl) {
        foreach ($tpl['levels'] as $li => $l) {
            foreach ($l[3] as $c) {
                if (($c[2] ?? '') === '' || !in_array($c[2], SIMPLE_SETTABLE, true)) continue;
                $known[$li . '|' . $c[0] . '|' . ($c[1] === 'principal' ? 1 : 0) . '|' . ($c[1] === 'final' ? 1 : 0)][] = $c[2];
            }
        }
    }
    $out = [];
    $first = true;
    foreach ($cols as $c) {
        if ($c['kind'] !== '') continue;
        if (col_stage($c) !== '') { $out[(int) $c['id']] = col_stage($c); $first = false; continue; }
        $key = ($levelIndex[(int) $c['level_id']] ?? -1) . '|' . $c['name'] . '|' . ((int) $c['principal'] ? 1 : 0) . '|' . (isset($finals[(int) $c['id']]) ? 1 : 0);
        $match = array_values(array_unique($known[$key] ?? []));
        $out[(int) $c['id']] = count($match) === 1 ? $match[0] : ($first ? 'ideas' : 'progress');
        $first = false;
    }
    return $out;
}

/** Données du Mode Simple jointes au tableau d'un membre (lib/studio.php › board_data). */
function board_view_data(array $s, array $u): array
{
    $ordered = workflow_cols((int) $s['id']);
    $mapped = cols_mapped($ordered);
    $idea = studio_idea_col((int) $s['id']);   // où arrivent les nouvelles idées (lib/cardflow.php)
    $out = ['view' => view_resolve($u, $s) + ['studio_default' => (string) ($s['view_mode'] ?? '')], 'simple' => ['mapped' => $mapped, 'idea_col' => $idea ? (int) $idea['id'] : 0]];
    if (!$mapped && can((string) $s['role'], 'manage')) $out['simple']['hints'] = (object) view_stage_hints(studio_levels((int) $s['id']), $ordered);
    return $out;
}

/** POST studio_view_save {studio, mode} : l'affichage choisi par la personne pour ce Studio (personne d'autre). */
function api_studio_view_save(array $b, array $u): array
{
    if (!empty($u['guest'])) forbidden('Guests see the shared view of this Studio.');
    $s = load_studio(int_in($b, 'studio'), $u, 'view');
    $mode = (string) ($b['mode'] ?? '');
    if (!in_array($mode, VIEW_MODES, true)) fail('Choose Simple or Advanced.');
    // Une préférence d'affichage : ni carte, ni réglage du Studio, ni version du tableau (« rev ») ne change.
    q('INSERT INTO studio_views (uid, studio_id, mode, updated) VALUES (?, ?, ?, ?) ON CONFLICT(uid, studio_id) DO UPDATE SET mode = excluded.mode, updated = excluded.updated',
        [$u['id'], $s['id'], $mode, time()]);
    return ['view' => view_resolve($u, $s) + ['studio_default' => (string) $s['view_mode']]];
}

/**
 * POST studio_simple_save {studio, stages: {col_id: stage}, view_mode?} : un responsable fait correspondre les
 * colonnes du Studio aux étapes simples, et choisit l'affichage par défaut du Studio. Configuration seulement :
 * aucune carte ne bouge.
 */
function api_studio_simple_save(array $b, array $u): array
{
    if (!empty($u['guest'])) forbidden();
    $s = load_studio(int_in($b, 'studio'), $u, 'manage');
    $sid = (int) $s['id'];
    $stages = is_array($b['stages'] ?? null) ? $b['stages'] : [];
    if (count($stages) > 300) fail('Too many columns.');
    $cols = [];
    foreach (workflow_cols($sid) as $c) $cols[(int) $c['id']] = $c;
    $set = [];
    foreach ($stages as $id => $stage) {
        $id = (int) $id;
        $stage = (string) $stage;
        if (!isset($cols[$id])) fail('This column is not part of this Studio. Refresh the board.', 409, 'stale');
        if ($cols[$id]['kind'] !== '') continue;   // Published / Completed et Cancelled viennent du type de la colonne
        if (!in_array($stage, SIMPLE_SETTABLE, true)) fail('Choose Ideas, In Progress, Review or Ready for each column.');
        $set[$id] = $stage;
    }
    $mode = array_key_exists('view_mode', $b) ? (string) $b['view_mode'] : null;
    if ($mode !== null && $mode !== '' && !in_array($mode, VIEW_MODES, true)) fail('Choose Simple or Advanced.');
    tx(function () use ($set, $mode, $sid, $u): void {
        foreach ($set as $id => $stage) q('UPDATE cols SET stage = ? WHERE id = ? AND studio_id = ?', [$stage, $id, $sid]);
        if ($mode !== null) q('UPDATE studios SET view_mode = ? WHERE id = ?', [$mode, $sid]);
        log_event($sid, 0, (int) $u['id'], 'studio', 'updated the Simple mode stages');
        studio_touch($sid);
    });
    $fresh = load_studio($sid, $u, 'manage');
    return board_view_data($fresh, $u);
}
