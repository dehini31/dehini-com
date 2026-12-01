<?php
/**
 * Notifications de l'application mobile (impact-app/), envoyées par le service push d'Expo.
 *
 * Chaque téléphone qui accepte les notifications enregistre son jeton Expo (api.php?action=push_register),
 * avec ou sans compte, et deux réglages :
 *   - daily    : la question du jour (la même que sur l'accueil de l'application), envoyée par le cron ;
 *   - activity : un nouveau message privé, un « j'aime » sur un de ses récits, une nouvelle expérience
 *                positive sur une question à laquelle on a répondu « impact négatif » (cron).
 *
 * Expo relaie vers Firebase (Android) et Apple (iPhone) : il faut avoir configuré les identifiants push
 * du projet sur expo.dev (README « Défi Impact › 13 »). Un jeton refusé par Expo (« DeviceNotRegistered » :
 * application désinstallée, notifications coupées) est supprimé.
 */
declare(strict_types=1);

const PUSH_STR = [
    'fr' => [
        'daily_title' => 'Question du jour',
        'msg_title' => 'Nouveau message',
        'msg_body' => '{name} vous a écrit à propos de « {q} »',
        'like_title' => 'Votre récit a touché quelqu’un',
        'like_body' => 'Votre impact positif sur « {q} » vient de recevoir un j’aime.',
        'alert_title' => 'Une expérience positive pour vous',
        'alert_body' => 'Quelqu’un a transformé une expérience que vous avez vécue difficilement : « {q} »',
        'someone' => 'Quelqu’un',
        'test_title' => 'Défi Impact',
        'test_body' => 'Les notifications fonctionnent sur ce téléphone.',
    ],
    'ar' => [
        'daily_title' => 'سؤال اليوم',
        'msg_title' => 'رسالة جديدة',
        'msg_body' => 'كتب لك {name} بخصوص «{q}»',
        'like_title' => 'قصتك أثّرت في أحدهم',
        'like_body' => 'أثرك الإيجابي في «{q}» حصل للتو على إعجاب.',
        'alert_title' => 'تجربة إيجابية من أجلك',
        'alert_body' => 'حوّل أحدهم تجربة عشتها بصعوبة: «{q}»',
        'someone' => 'أحدهم',
        'test_title' => 'تحدي الأثر',
        'test_body' => 'الإشعارات تعمل على هذا الهاتف.',
    ],
    'en' => [
        'daily_title' => 'Question of the day',
        'msg_title' => 'New message',
        'msg_body' => '{name} wrote to you about “{q}”',
        'like_title' => 'Your story touched someone',
        'like_body' => 'Your positive impact on “{q}” just got a like.',
        'alert_title' => 'A positive experience for you',
        'alert_body' => 'Someone transformed an experience you found difficult: “{q}”',
        'someone' => 'Someone',
        'test_title' => 'Impact Challenge',
        'test_body' => 'Notifications work on this phone.',
    ],
];

function pt(string $lang, string $key, array $vars = []): string
{
    $s = PUSH_STR[impact_lang($lang)][$key] ?? PUSH_STR['fr'][$key] ?? $key;
    foreach ($vars as $k => $v) $s = str_replace('{' . $k . '}', (string) $v, $s);
    return $s;
}

/** Jeton Expo valide : « ExponentPushToken[…] » (ou l'ancien « ExpoPushToken[…] »). */
function push_valid_token(string $t): bool
{
    return preg_match('/^Expo(nent)?PushToken\[[A-Za-z0-9_\-]{8,120}\]$/', $t) === 1;
}

/** Une question raccourcie pour tenir dans une notification. */
function push_short(string $s, int $max = 110): string
{
    $s = trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
    return mb_strlen($s) > $max ? rtrim(mb_substr($s, 0, $max - 1)) . '…' : $s;
}

/**
 * Envoie des notifications : [['to' => jeton, 'title' => …, 'body' => …, 'data' => […]], …].
 * Par paquets de 100 (limite d'Expo). Renvoie le nombre acceptées ; supprime les jetons refusés.
 */
function push_send(array $messages): int
{
    $ok = 0;
    foreach (array_chunk(array_values($messages), 100) as $chunk) {
        $chunk = array_map(function (array $m): array {
            return $m + ['sound' => 'default', 'channelId' => 'default'];
        }, $chunk);
        $headers = ['Accept-Encoding: identity'];
        if (IMPACT_PUSH_TOKEN !== '') $headers[] = 'Authorization: Bearer ' . IMPACT_PUSH_TOKEN;
        try {
            [$code, $body] = http_post_json(IMPACT_PUSH_URL, $chunk, $headers, 25);
        } catch (Throwable $e) {
            error_log('impact push: ' . $e->getMessage());
            continue;
        }
        $tickets = json_decode($body, true)['data'] ?? null;
        if ($code < 200 || $code >= 300 || !is_array($tickets)) {
            error_log('impact push: HTTP ' . $code . ' ' . mb_substr($body, 0, 200));
            continue;
        }
        foreach ($tickets as $i => $tk) {
            if (($tk['status'] ?? '') === 'ok') {
                $ok++;
                continue;
            }
            $err = (string) ($tk['details']['error'] ?? '');
            error_log('impact push: ' . ($err !== '' ? $err . ' — ' : '') . (string) ($tk['message'] ?? 'erreur'));
            if ($err === 'DeviceNotRegistered' && isset($chunk[$i]['to'])) {
                db()->prepare('DELETE FROM push_tokens WHERE token = ?')->execute([$chunk[$i]['to']]);
            }
        }
    }
    return $ok;
}

/** Téléphones d'un compte qui acceptent les notifications d'activité. */
function push_tokens_of_user(int $uid): array
{
    $s = db()->prepare('SELECT * FROM push_tokens WHERE uid = ? AND activity = 1');
    $s->execute([$uid]);
    return $s->fetchAll();
}

/** Nouveau message privé : au plus une notification toutes les 5 minutes par conversation et par destinataire. */
function push_message(array $t, int $from): void
{
    $toOwner = (int) $t['owner'] !== $from;
    $to = $toOwner ? (int) $t['owner'] : (int) $t['guest'];
    $col = $toOwner ? 'owner_pushed' : 'guest_pushed';
    if ((int) ($t[$col] ?? 0) > time() - 300) return;
    $tokens = push_tokens_of_user($to);
    if (!$tokens) return;
    $q = questions(true)[(int) $t['qid']] ?? [];
    $msgs = [];
    foreach ($tokens as $tk) {
        $l = impact_lang($tk['lang']);
        $name = $toOwner ? (string) $t['guest_name'] : ((string) $t['author'] !== '' ? (string) $t['author'] : pt($l, 'someone'));
        $msgs[] = ['to' => $tk['token'], 'title' => pt($l, 'msg_title'), 'priority' => 'high',
            'body' => pt($l, 'msg_body', ['name' => $name, 'q' => push_short(qtext($q, $l), 80)]), 'data' => ['web' => 'messages']];
    }
    push_send($msgs);
    db()->prepare("UPDATE threads SET $col = ? WHERE id = ?")->execute([time(), $t['id']]);
}

/** Nouveau « j'aime » sur un récit : au plus une notification toutes les 6 heures par récit. */
function push_like(int $sid): void
{
    $s = db()->prepare("SELECT id, uid, qid, pushed FROM stories WHERE id = ? AND status = 'published'");
    $s->execute([$sid]);
    $st = $s->fetch();
    if (!$st || !(int) $st['uid'] || (int) $st['pushed'] > time() - 6 * 3600) return;
    $tokens = push_tokens_of_user((int) $st['uid']);
    if (!$tokens) return;
    $q = questions(true)[(int) $st['qid']] ?? [];
    $msgs = [];
    foreach ($tokens as $tk) {
        $l = impact_lang($tk['lang']);
        $msgs[] = ['to' => $tk['token'], 'title' => pt($l, 'like_title'), 'body' => pt($l, 'like_body', ['q' => push_short(qtext($q, $l), 80)]),
            'data' => ['url' => '/question/' . (int) $st['qid']]];
    }
    push_send($msgs);
    db()->prepare('UPDATE stories SET pushed = ? WHERE id = ?')->execute([time(), $sid]);
}

/** La question du jour de l'application : questions actives, un univers après l'autre, un jour = une question. */
function push_today_question(): ?array
{
    $by = ['perso' => [], 'social' => [], 'pro' => []];
    foreach (questions() as $q) if (isset($by[$q['cat']])) $by[$q['cat']][] = $q;
    $inter = [];
    $max = max(array_map('count', $by));
    for ($i = 0; $i < $max; $i++) foreach ($by as $list) if (isset($list[$i])) $inter[] = $list[$i];
    return $inter ? $inter[intdiv(time(), 86400) % count($inter)] : null;
}

/** Identifiant des réponses d'un téléphone : celles du compte, sinon celles de l'appareil. */
function push_pid(array $tk): string
{
    if ((int) $tk['uid']) return 'u' . (int) $tk['uid'];
    return preg_match('/^[a-f0-9]{32}$/', (string) $tk['device']) ? 'd' . $tk['device'] : '';
}

/** Cron : la question du jour, une fois par jour, sauf à qui y a déjà répondu. */
function push_daily(bool $dry, callable $say): int
{
    if ((int) date('G') < (int) IMPACT_DAILY_HOUR) return 0;
    $q = push_today_question();
    if (!$q) return 0;
    $pdo = db();
    $today = date('Y-m-d');
    $s = $pdo->prepare('SELECT * FROM push_tokens WHERE daily = 1 AND last_daily != ? LIMIT 3000');
    $s->execute([$today]);
    $tokens = $s->fetchAll();
    $answered = $pdo->prepare('SELECT 1 FROM answers WHERE pid = ? AND qid = ?');
    $mark = $pdo->prepare('UPDATE push_tokens SET last_daily = ? WHERE token = ?');
    $msgs = [];
    foreach ($tokens as $tk) {
        $pid = push_pid($tk);
        if (!$dry) $mark->execute([$today, $tk['token']]);
        if ($pid !== '') {
            $answered->execute([$pid, $q['id']]);
            if ($answered->fetchColumn()) continue;
        }
        $l = impact_lang($tk['lang']);
        $msgs[] = ['to' => $tk['token'], 'title' => pt($l, 'daily_title'), 'body' => push_short(qtext($q, $l), 160), 'data' => ['url' => '/']];
    }
    $say('Notifications « question du jour » : ' . count($msgs) . ' téléphone(s)');
    return $dry ? count($msgs) : push_send($msgs);
}

/**
 * Cron : une nouvelle expérience positive publiée sur une question à laquelle le téléphone (son compte ou
 * l'appareil) a répondu « impact négatif ». Au plus une notification toutes les IMPACT_ALERT_HOURS heures,
 * jamais deux fois le même récit, jamais son propre récit.
 */
function push_alerts(bool $dry, callable $say): int
{
    $pdo = db();
    $now = time();
    $since = $now - (int) IMPACT_ALERT_DAYS * 86400;
    $gap = $now - (int) IMPACT_ALERT_HOURS * 3600;
    $byQ = [];
    foreach ($pdo->query("SELECT id, qid, uid, likes, published FROM stories WHERE status = 'published' AND published >= $since ORDER BY likes DESC, published DESC LIMIT 500") as $st) {
        $byQ[(int) $st['qid']][] = $st;
    }
    if (!$byQ) return 0;
    $neg = $pdo->prepare('SELECT pid FROM answers WHERE qid = ? AND v = -1');
    $byUser = $pdo->prepare('SELECT * FROM push_tokens WHERE uid = ? AND activity = 1 AND last_alert <= ?');
    $byDevice = $pdo->prepare('SELECT * FROM push_tokens WHERE uid = 0 AND device = ? AND activity = 1 AND last_alert <= ?');
    $seen = $pdo->prepare('SELECT 1 FROM push_seen WHERE token = ? AND sid = ?');
    $markSeen = $pdo->prepare('INSERT OR IGNORE INTO push_seen (token, sid) VALUES (?, ?)');
    $markTok = $pdo->prepare('UPDATE push_tokens SET last_alert = ? WHERE token = ?');
    $qs = questions(true);
    $done = [];
    $msgs = [];
    foreach ($byQ as $qid => $stories) {
        $neg->execute([$qid]);
        foreach ($neg->fetchAll(PDO::FETCH_COLUMN) as $pid) {
            $pid = (string) $pid;
            if ($pid[0] === 'u') {
                $byUser->execute([(int) substr($pid, 1), $gap]);
                $tokens = $byUser->fetchAll();
            } else {
                $byDevice->execute([substr($pid, 1), $gap]);
                $tokens = $byDevice->fetchAll();
            }
            foreach ($tokens as $tk) {
                if (isset($done[$tk['token']])) continue;
                foreach ($stories as $st) {
                    if ((int) $tk['uid'] && (int) $st['uid'] === (int) $tk['uid']) continue;
                    $seen->execute([$tk['token'], $st['id']]);
                    if ($seen->fetchColumn()) continue;
                    $l = impact_lang($tk['lang']);
                    $msgs[] = ['to' => $tk['token'], 'title' => pt($l, 'alert_title'),
                        'body' => pt($l, 'alert_body', ['q' => push_short(qtext($qs[$qid] ?? [], $l), 100)]), 'data' => ['url' => '/question/' . $qid]];
                    $done[$tk['token']] = 1;
                    if (!$dry) {
                        $markSeen->execute([$tk['token'], $st['id']]);
                        $markTok->execute([$now, $tk['token']]);
                    }
                    break;
                }
            }
        }
    }
    $say('Notifications « expérience positive » : ' . count($msgs) . ' téléphone(s)');
    return $dry ? count($msgs) : push_send($msgs);
}
