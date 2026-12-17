<?php
/**
 * Centre de notifications (docs/impact-2.2.0-spec.md § 8) : stockage en base des 24 événements du
 * registre minimum (duo + Our Impact), jamais de contenu privé (réponse, message) dans « ref » —
 * seulement des identifiants et un nom déjà connu de l'autre participant — rendu en ar/fr/en à la
 * lecture (notify_render), jamais stocké déjà traduit. Déduplication par (uid, dedupe_key) : un même
 * événement ne crée jamais deux lignes. Une personne bloquée ne déclenche jamais de notification vers
 * l'autre, dans aucun sens (notify_blocked). Canal in-app seulement pour l'instant : email, push distant
 * et notifications locales Android restent à câbler (voir HANDOFF.md « non câblé »), et dix des
 * vingt-quatre événements (horodatés par cron, ou qui demanderaient un anti-spam/regroupement avant
 * d'être déclenchés à chaque réponse) ne sont pas encore émis en temps réel — toujours listés ici, jamais
 * un faux événement ni une fonctionnalité annoncée comme opérationnelle avant de l'être (§ 11).
 *
 * Chargé sans condition par api.php (comme library.php/duo.php/ourimpact.php) : duo.php, ourimpact.php
 * et play.php en ont besoin. Ce fichier ne dépend jamais de lib/play.php (même règle d'isolation que les
 * trois autres) : requêtes PDO directes, jamais les raccourcis rows()/row1()/val()/run() qui vivent dans
 * play.php et ne seraient pas chargés pour une action notify_*.
 */
declare(strict_types=1);

/** Les 24 événements du registre minimum (§ 8), avec leur gabarit de rendu par langue. {actor}/{mode}
 * sont remplacés depuis « ref » à la lecture ; jamais un identifiant interne, jamais une réponse. */
const NOTIFY_EVENTS = [
    'duo.invitation_received'   => ['fr' => '{actor} vous invite à jouer « {mode} ».', 'ar' => 'دعاك {actor} للعب "{mode}".', 'en' => '{actor} invited you to play "{mode}".'],
    'duo.invitation_accepted'   => ['fr' => '{actor} a accepté votre invitation « {mode} ».', 'ar' => 'وافق {actor} على دعوتك "{mode}".', 'en' => '{actor} accepted your "{mode}" invitation.'],
    'duo.invitation_declined'   => ['fr' => '{actor} a refusé votre invitation « {mode} ».', 'ar' => 'رفض {actor} دعوتك "{mode}".', 'en' => '{actor} declined your "{mode}" invitation.'],
    'duo.invitation_expiring'   => ['fr' => 'Votre invitation « {mode} » expire bientôt.', 'ar' => 'دعوتك "{mode}" ستنتهي قريباً.', 'en' => 'Your "{mode}" invitation is expiring soon.'],
    'duo.invitation_expired'    => ['fr' => 'Votre invitation « {mode} » a expiré.', 'ar' => 'انتهت دعوتك "{mode}".', 'en' => 'Your "{mode}" invitation has expired.'],
    'duo.invitation_revoked'    => ['fr' => '{actor} a annulé son invitation « {mode} ».', 'ar' => 'ألغى {actor} دعوته "{mode}".', 'en' => '{actor} revoked their "{mode}" invitation.'],
    'duo.session_ready'         => ['fr' => '{actor} a rejoint « {mode} », vous pouvez commencer.', 'ar' => 'انضم {actor} إلى "{mode}"، يمكنكم البدء.', 'en' => '{actor} joined "{mode}" — you can start.'],
    'duo.session_started'       => ['fr' => 'Votre session « {mode} » a commencé.', 'ar' => 'بدأت جلستك "{mode}".', 'en' => 'Your "{mode}" session has started.'],
    'duo.partner_answered'      => ['fr' => '{actor} a répondu dans « {mode} ».', 'ar' => 'أجاب {actor} في "{mode}".', 'en' => '{actor} answered in "{mode}".'],
    'duo.reveal_ready'          => ['fr' => 'Une réponse est prête à être révélée dans « {mode} ».', 'ar' => 'جواب جاهز للكشف في "{mode}".', 'en' => 'An answer is ready to reveal in "{mode}".'],
    'duo.next_question'         => ['fr' => 'Nouvelle question disponible dans « {mode} ».', 'ar' => 'سؤال جديد متاح في "{mode}".', 'en' => 'A new question is available in "{mode}".'],
    'duo.session_reminder'      => ['fr' => '« {mode} » vous attend toujours.', 'ar' => '"{mode}" لا تزال تنتظرك.', 'en' => '"{mode}" is still waiting for you.'],
    'duo.session_completed'     => ['fr' => 'Votre session « {mode} » est terminée.', 'ar' => 'انتهت جلستك "{mode}".', 'en' => 'Your "{mode}" session is complete.'],
    'duo.session_canceled'      => ['fr' => 'Votre session « {mode} » a été annulée.', 'ar' => 'أُلغيت جلستك "{mode}".', 'en' => 'Your "{mode}" session was canceled.'],
    'duo.message_received'      => ['fr' => '{actor} vous a écrit dans « {mode} ».', 'ar' => 'كتب لك {actor} في "{mode}".', 'en' => '{actor} wrote to you in "{mode}".'],
    'duo.resume_available'      => ['fr' => 'Vous pouvez reprendre « {mode} ».', 'ar' => 'يمكنك استكمال "{mode}".', 'en' => 'You can resume "{mode}".'],
    'ourimpact.space_proposed'   => ['fr' => '{actor} vous propose un espace Our Impact.', 'ar' => 'يقترح {actor} عليك مساحة Our Impact.', 'en' => '{actor} proposes an Our Impact space.'],
    'ourimpact.space_accepted'   => ['fr' => '{actor} a accepté votre espace Our Impact.', 'ar' => 'وافق {actor} على مساحة Our Impact.', 'en' => '{actor} accepted your Our Impact space.'],
    'ourimpact.space_declined'   => ['fr' => '{actor} a refusé votre espace Our Impact.', 'ar' => 'رفض {actor} مساحة Our Impact.', 'en' => '{actor} declined your Our Impact space.'],
    'ourimpact.daily_question'   => ['fr' => 'Votre question du jour Our Impact est prête.', 'ar' => 'سؤال اليوم في Our Impact جاهز.', 'en' => 'Your Our Impact daily question is ready.'],
    'ourimpact.weekly_challenge' => ['fr' => 'Votre défi de la semaine Our Impact est prêt.', 'ar' => 'تحدي الأسبوع في Our Impact جاهز.', 'en' => 'Your Our Impact weekly challenge is ready.'],
    'ourimpact.memory_proposed'  => ['fr' => '{actor} a ajouté un souvenir dans Our Impact.', 'ar' => 'أضاف {actor} ذكرى في Our Impact.', 'en' => '{actor} added a memory in Our Impact.'],
    'ourimpact.goal_updated'     => ['fr' => '{actor} a mis à jour un objectif Our Impact.', 'ar' => 'حدّث {actor} هدفاً في Our Impact.', 'en' => '{actor} updated an Our Impact goal.'],
    'ourimpact.message_received' => ['fr' => '{actor} vous a envoyé un message dans Our Impact.', 'ar' => 'أرسل لك {actor} رسالة في Our Impact.', 'en' => '{actor} sent you a message in Our Impact.'],
    'ourimpact.space_closed'     => ['fr' => 'Votre espace Our Impact a été fermé.', 'ar' => 'أُغلقت مساحة Our Impact.', 'en' => 'Your Our Impact space was closed.'],
];

/** Libellé humain par mode duo (mêmes textes que impact/go.php, slugs DUO_MODES) : {mode} dans
 * NOTIFY_EVENTS n'affiche jamais l'identifiant interne (ex. "how_well_do_you_know_me"), toujours ce
 * libellé localisé. Le slug brut reste dans « ref » pour les liens profonds, seul le rendu est traduit. */
require_once __DIR__.'/baynana.php';
const DUO_MODE_LABELS = BAY_TITLES + [
    'how_well_do_you_know_me'  => ['fr' => 'À quel point me connais-tu ?', 'ar' => 'واش تعرفني مليح؟', 'en' => 'How Well Do You Know Me?'],
    'what_connects_us'         => ['fr' => 'Ce qui nous rapproche', 'ar' => 'واش يجمعنا؟', 'en' => 'What Connects Us?'],
    'do_you_remember'          => ['fr' => 'Tu te souviens ?', 'ar' => 'تتفكر؟', 'en' => 'Do You Remember?'],
    'things_i_never_told_you'  => ['fr' => "Ce que je ne t'ai jamais dit", 'ar' => 'حوايج ما قلتهمش ليك', 'en' => 'Things I Never Told You'],
    'our_impact_on_each_other' => ['fr' => "Notre impact l'un sur l'autre", 'ar' => 'أثرنا على بعضنا', 'en' => 'Our Impact on Each Other'],
    'mixed'                    => ['fr' => 'Mix de thèmes', 'ar' => 'مزيج من المواضيع', 'en' => 'Mixed Themes'],
];

/** $a et $b se sont bloqués, dans un sens ou l'autre (même requête que duo_blocked ; copie locale par
 * isolation, voir l'en-tête du fichier). */
function notify_blocked(PDO $pdo, int $a, int $b): bool
{
    if (!$a || !$b) return false;
    $s = $pdo->prepare('SELECT 1 FROM blocks WHERE (uid = ? AND target = ?) OR (uid = ? AND target = ?)');
    $s->execute([$a, $b, $b, $a]);
    return (bool) $s->fetchColumn();
}

/**
 * Écrit une notification pour $uid, sauf si ce type est coupé pour cette personne (notify_mute) ou qu'un
 * blocage existe avec $actorUid (§ 8, « une personne bloquée ne peut déclencher de notifications vers
 * l'autre »). $ref ne doit jamais contenir de réponse ni de message, seulement des identifiants et un nom
 * déjà visible de l'autre participant. $dedupeKey identifie l'occurrence (ex. "session:12:completed") :
 * INSERT OR IGNORE, un second appel pour le même (uid, dedupe_key) ne crée jamais de doublon.
 */
function notify(PDO $pdo, int $uid, string $kind, array $ref, string $dedupeKey, int $actorUid = 0): void
{
    if (!$uid || !isset(NOTIFY_EVENTS[$kind])) return;
    if ($actorUid && notify_blocked($pdo, $uid, $actorUid)) return;
    $s = $pdo->prepare('SELECT 1 FROM notify_mute WHERE uid = ? AND kind = ?');
    $s->execute([$uid, $kind]);
    if ($s->fetchColumn()) return;
    $pdo->prepare('INSERT OR IGNORE INTO notifications (uid, kind, ref, dedupe_key, created, read_at) VALUES (?, ?, ?, ?, ?, 0)')
        ->execute([$uid, $kind, json_encode($ref, JSON_UNESCAPED_UNICODE), $dedupeKey, time()]);
}

/** Texte rendu d'une notification dans la langue demandée (repli français) : {clé} remplacée depuis $ref.
 * {mode} reçoit toujours le libellé localisé (DUO_MODE_LABELS), jamais le slug interne de $ref['mode']. */
function notify_render(string $kind, array $ref, string $lang): string
{
    $tpl = NOTIFY_EVENTS[$kind][$lang] ?? NOTIFY_EVENTS[$kind]['fr'] ?? '';
    if (isset($ref['mode']) && is_string($ref['mode'])) {
        $label = DUO_MODE_LABELS[$ref['mode']][$lang] ?? DUO_MODE_LABELS[$ref['mode']]['fr'] ?? $ref['mode'];
        $tpl = str_replace('{mode}', $label, $tpl);
    }
    foreach ($ref as $k => $v) {
        if (is_scalar($v)) $tpl = str_replace('{' . $k . '}', (string) $v, $tpl);
    }
    return $tpl;
}

function notify_route(string $action, bool $isPost, array $b): void
{
    if (!IMPACT_BETWEEN_US_ENABLED) fail('disabled', 404);
    $pdo = db();
    switch ($action) {
        case 'notify_list': {
            $u = require_user();
            $uid = (int) $u['id'];
            $lang = impact_lang((string) ($_GET['lang'] ?? $u['lang']));
            $limit = max(1, min(100, (int) ($_GET['limit'] ?? 30)));
            $offset = max(0, (int) ($_GET['offset'] ?? 0));
            $s = $pdo->prepare('SELECT * FROM notifications WHERE uid = ? ORDER BY id DESC LIMIT ? OFFSET ?');
            $s->execute([$uid, $limit, $offset]);
            $items = array_map(function (array $n) use ($lang): array {
                $ref = json_decode((string) $n['ref'], true);
                $ref = is_array($ref) ? $ref : [];
                return [
                    'id' => (int) $n['id'], 'kind' => $n['kind'], 'text' => notify_render($n['kind'], $ref, $lang),
                    'ref' => $ref, 'created' => (int) $n['created'], 'read' => (bool) $n['read_at'],
                ];
            }, $s->fetchAll());
            $c = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE uid = ? AND read_at = 0');
            $c->execute([$uid]);
            ok(['items' => $items, 'unread' => (int) $c->fetchColumn()]);
            break;
        }

        case 'notify_mark_read': {
            if (!$isPost) fail('generic', 405);
            $u = require_user();
            $uid = (int) $u['id'];
            if (!empty($b['all'])) {
                $pdo->prepare('UPDATE notifications SET read_at = ? WHERE uid = ? AND read_at = 0')->execute([time(), $uid]);
            } else {
                $id = (int) ($b['id'] ?? 0);
                $pdo->prepare('UPDATE notifications SET read_at = ? WHERE id = ? AND uid = ? AND read_at = 0')->execute([time(), $id, $uid]);
            }
            ok();
            break;
        }

        case 'notify_prefs': {
            $u = require_user();
            $uid = (int) $u['id'];
            if ($isPost) {
                // Les deux clés ne sont touchées que si l'une d'elles est envoyée : un client qui n'appelle
                // cette action que pour changer « mute » ne doit jamais remettre les heures calmes à -1 par
                // simple absence des deux champs dans le même POST.
                if (array_key_exists('quiet_start', $b) || array_key_exists('quiet_end', $b)) {
                    $cur = $pdo->prepare('SELECT quiet_start, quiet_end FROM notify_prefs WHERE uid = ?');
                    $cur->execute([$uid]);
                    $existing = $cur->fetch() ?: ['quiet_start' => -1, 'quiet_end' => -1];
                    $qs = array_key_exists('quiet_start', $b) ? (int) $b['quiet_start'] : (int) $existing['quiet_start'];
                    $qe = array_key_exists('quiet_end', $b) ? (int) $b['quiet_end'] : (int) $existing['quiet_end'];
                    if ($qs < -1 || $qs > 1439 || $qe < -1 || $qe > 1439) fail('invalid', 400);
                    $pdo->prepare('INSERT INTO notify_prefs (uid, quiet_start, quiet_end, updated) VALUES (?, ?, ?, ?)
                        ON CONFLICT(uid) DO UPDATE SET quiet_start = excluded.quiet_start, quiet_end = excluded.quiet_end, updated = excluded.updated')
                        ->execute([$uid, $qs, $qe, time()]);
                }
                if (is_array($b['mute'] ?? null)) {
                    $pdo->prepare('DELETE FROM notify_mute WHERE uid = ?')->execute([$uid]);
                    $ins = $pdo->prepare('INSERT OR IGNORE INTO notify_mute (uid, kind) VALUES (?, ?)');
                    foreach ($b['mute'] as $k) {
                        if (is_string($k) && isset(NOTIFY_EVENTS[$k])) $ins->execute([$uid, $k]);
                    }
                }
            }
            $s = $pdo->prepare('SELECT quiet_start, quiet_end FROM notify_prefs WHERE uid = ?');
            $s->execute([$uid]);
            $prefs = $s->fetch() ?: ['quiet_start' => -1, 'quiet_end' => -1];
            $m = $pdo->prepare('SELECT kind FROM notify_mute WHERE uid = ?');
            $m->execute([$uid]);
            ok([
                'quiet_start' => (int) $prefs['quiet_start'], 'quiet_end' => (int) $prefs['quiet_end'],
                'mute' => $m->fetchAll(PDO::FETCH_COLUMN), 'events' => array_keys(NOTIFY_EVENTS),
            ]);
            break;
        }

        default:
            fail('unknown', 404);
    }
}
