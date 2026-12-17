<?php
/**
 * Bibliothèque de questions modèles « Between Us » / « Do You Know Me? » (docs/impact-2.2.0-spec.md § 6) :
 * lecture publique (lib_*, derrière IMPACT_BETWEEN_US_ENABLED) et réimport admin idempotent
 * (mod_lib_reimport, toujours disponible). Chargé par api.php pour ces actions, pas de point d'entrée propre.
 * Les fonctions d'import (impact_seed_library, lib_seed_theme…) vivent dans lib/bootstrap.php : elles
 * doivent pouvoir s'exécuter depuis migrate_v9(), appelée par n'importe quel point d'entrée qui ouvre la
 * base, pas seulement api.php.
 */
declare(strict_types=1);

require_once __DIR__.'/baynana.php';

function lib_route(string $action, bool $isPost, array $b): void
{
    $pdo = db();

    if ($action === 'mod_lib_reimport') {
        if (!$isPost) fail('generic', 405);
        require_admin();
        ok(['stats' => impact_seed_library($pdo)]);
    }

    if (!IMPACT_BETWEEN_US_ENABLED) fail('disabled', 404);

    $lang = impact_lang((string) ($_GET['lang'] ?? $b['lang'] ?? 'fr'));

    switch ($action) {
        case 'lib_templates': {
            $mode = (string) ($_GET['mode'] ?? '');
            $limit = max(1, min(100, (int) ($_GET['limit'] ?? 50)));
            $offset = max(0, (int) ($_GET['offset'] ?? 0));
            // AND EXISTS (...) : un modèle publié dont la seule version a depuis été archivée (incrément
            // 5b) n'a plus rien à montrer — il ne doit jamais apparaître, plutôt que lister un texte vide.
            $where = "status = 'published' AND EXISTS (SELECT 1 FROM lib_versions v WHERE v.template_id = lib_templates.id AND v.status = 'published')";
            $args = [];
            if ($mode !== '') { $where .= ' AND mode = ?'; $args[] = $mode; }
            $s = $pdo->prepare("SELECT COUNT(*) FROM lib_templates WHERE $where");
            $s->execute($args);
            $total = (int) $s->fetchColumn();
            $s = $pdo->prepare("SELECT id, stable_id, mode, type, theme, sensitivity FROM lib_templates WHERE $where ORDER BY stable_id LIMIT ? OFFSET ?");
            $s->execute([...$args, $limit, $offset]);
            $items = array_map(fn($r) => lib_template_summary($pdo, $r, $lang), $s->fetchAll());
            ok(['items' => $items, 'total' => $total, 'limit' => $limit, 'offset' => $offset]);
            break;
        }

        case 'lib_template': {
            $id = (int) ($_GET['id'] ?? 0);
            $s = $pdo->prepare("SELECT * FROM lib_templates WHERE id = ? AND status = 'published' AND EXISTS (SELECT 1 FROM lib_versions v WHERE v.template_id = lib_templates.id AND v.status = 'published')");
            $s->execute([$id]);
            $tpl = $s->fetch();
            if (!$tpl) fail('not_found', 404);
            ok(['item' => lib_template_detail($pdo, $tpl, $lang)]);
            break;
        }

        case 'lib_packs': {
            $mode = (string) ($_GET['mode'] ?? '');
            if (isset(BAY_PACKS[$mode])) ok(['items'=>bay_packs($mode, $lang)]);
            $where = "status = 'published' AND mode NOT IN ('how_well_do_you_know_me','what_connects_us','things_i_never_told_you','do_you_remember','our_impact_on_each_other','mixed')";
            $args = [];
            if ($mode !== '') { $where .= ' AND mode = ?'; $args[] = $mode; }
            $s = $pdo->prepare("SELECT id, slug, mode, size, name_fr, name_ar, name_en FROM lib_packs WHERE $where ORDER BY mode, slug");
            $s->execute($args);
            $items = array_map(fn($r) => [
                'id' => (int) $r['id'], 'slug' => $r['slug'], 'mode' => $r['mode'], 'size' => (int) $r['size'],
                'name' => lib_pick($r, 'name', $lang),
            ], $s->fetchAll());
            if ($mode === '') $items = array_merge($items, bay_packs('', $lang));
            ok(['items' => $items]);
            break;
        }

        case 'lib_pack': {
            $id = (int) ($_GET['id'] ?? 0);
            if (!$id && ($slug = (string) ($_GET['slug'] ?? '')) !== '') {
                $s = $pdo->prepare('SELECT id FROM lib_packs WHERE slug = ?');
                $s->execute([$slug]);
                $id = (int) $s->fetchColumn();
            }
            $s = $pdo->prepare("SELECT * FROM lib_packs WHERE id = ? AND status = 'published'");
            $s->execute([$id]);
            $pack = $s->fetch();
            if (!$pack) fail('not_found', 404);
            $s = $pdo->prepare('SELECT t.* FROM lib_pack_items pi JOIN lib_templates t ON t.id = pi.template_id WHERE pi.pack_id = ? ORDER BY pi.ord');
            $s->execute([(int) $pack['id']]);
            $items = array_map(function ($r) use ($pdo, $lang): array {
                $detail = lib_template_detail($pdo, $r, $lang);
                // Un item du pack dont le modèle n'a plus aucune version publiée (archivée après coup,
                // incrément 5b) rendrait le pack inutilisable en silence (texte vide) : 404 explicite plutôt
                // que de laisser fuiter une manche cassée.
                if (!$detail['version_id']) fail('not_found', 404);
                return $detail;
            }, $s->fetchAll());
            ok(['item' => [
                'id' => (int) $pack['id'], 'slug' => $pack['slug'], 'mode' => $pack['mode'], 'size' => (int) $pack['size'],
                'name' => lib_pick($pack, 'name', $lang), 'questions' => $items,
            ]]);
            break;
        }

        default:
            fail('unknown', 404);
    }
}

/** Valeur traduite d'une colonne {prefix}_fr/ar/en, selon la langue demandée (repli français). */
function lib_pick(array $row, string $prefix, string $lang): string
{
    $v = $row["{$prefix}_" . impact_lang($lang)] ?? null;
    return (string) ($v !== null && $v !== '' ? $v : ($row["{$prefix}_fr"] ?? ''));
}

/** Dernière version *publiée* d'un modèle (la plus récente insérée parmi les publiées ; les sessions
 * figeront plus tard un version_id précis, lu ensuite sans ce filtre — § 6 « versions et snapshots
 * immuables en session »). Un brouillon admin ne doit jamais être proposé pour une nouvelle session. */
function lib_latest_version(PDO $pdo, int $templateId): ?array
{
    $s = $pdo->prepare("SELECT * FROM lib_versions WHERE template_id = ? AND status = 'published' ORDER BY version DESC LIMIT 1");
    $s->execute([$templateId]);
    return $s->fetch() ?: null;
}

function lib_template_summary(PDO $pdo, array $tpl, string $lang): array
{
    $v = lib_latest_version($pdo, (int) $tpl['id']);
    return [
        'id' => (int) $tpl['id'], 'stable_id' => $tpl['stable_id'], 'mode' => $tpl['mode'], 'type' => $tpl['type'],
        'theme' => $tpl['theme'], 'sensitivity' => $tpl['sensitivity'],
        'text' => $v ? lib_pick($v, 'text', $lang) : '',
    ];
}

function lib_template_detail(PDO $pdo, array $tpl, string $lang): array
{
    $v = lib_latest_version($pdo, (int) $tpl['id']);
    $options = [];
    if ($v) {
        $s = $pdo->prepare('SELECT * FROM lib_options WHERE version_id = ? ORDER BY ord');
        $s->execute([(int) $v['id']]);
        foreach ($s->fetchAll() as $o) {
            $options[] = ['id' => $o['option_key'], 'text' => lib_pick($o, 'text', $lang)];
        }
    }
    return [
        'id' => (int) $tpl['id'], 'stable_id' => $tpl['stable_id'], 'mode' => $tpl['mode'], 'type' => $tpl['type'],
        'theme' => $tpl['theme'], 'sensitivity' => $tpl['sensitivity'], 'min_age' => (int) $tpl['min_age'],
        'version' => $v ? (int) $v['version'] : 0, 'version_id' => $v ? (int) $v['id'] : 0,
        'text' => $v ? lib_pick($v, 'text', $lang) : '', 'options' => $options,
    ];
}
