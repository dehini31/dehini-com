<?php
/**
 * Demandes de rendez-vous : création (site, bouton WhatsApp, espace pro, accueil du laboratoire),
 * validation, numéro de référence, historique et format JSON pour l'admin et l'espace pro.
 */
declare(strict_types=1);

/** Référence courte à dicter au téléphone : EF-7K4M2Q (sans 0/O ni 1/I). */
function appt_ref(): string
{
    $alpha = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    for ($try = 0; $try < 20; $try++) {
        $r = 'EF-';
        for ($i = 0; $i < 6; $i++) $r .= $alpha[random_int(0, strlen($alpha) - 1)];
        $q = db()->prepare('SELECT 1 FROM appointments WHERE ref = ?');
        $q->execute([$r]);
        if (!$q->fetchColumn()) return $r;
    }
    throw new RuntimeException('Référence impossible à générer');
}

/**
 * Champs d'une demande → [données, erreurs par champ]. Les messages d'erreur sont dans la langue
 * de la demande (le site est bilingue ; l'espace pro et l'admin sont en français).
 */
function appt_input(array $in, string $lang = 'fr'): array
{
    $m = fn(string $fr, string $ar) => $lang === 'ar' ? $ar : $fr;
    $d = [
        'name' => one_line($in['name'] ?? '', 80),
        'phone' => normalize_phone((string) ($in['phone'] ?? '')),
        'who' => isset(WHO[(string) ($in['who'] ?? '')]) ? (string) $in['who'] : '',
        'analyses' => analyses_clean($in['analyses'] ?? []),
        'pref_date' => (string) ($in['pref_date'] ?? ''),
        'pref_slot' => isset(SLOTS[(string) ($in['pref_slot'] ?? '')]) ? (string) $in['pref_slot'] : '',
        'message' => str_clean($in['message'] ?? '', 800),
        'urgent' => !empty($in['urgent']) ? 1 : 0,
        'lang' => in_array($in['lang'] ?? '', EF_LANGS, true) ? (string) $in['lang'] : $lang,
    ];
    $err = [];
    if (mb_strlen($d['name']) < 2) $err['name'] = $m('Indiquez le nom et le prénom.', 'يُرجى كتابة الاسم واللقب.');
    if ($d['phone'] === '') $err['phone'] = $m('Numéro invalide : 10 chiffres commençant par 05, 06 ou 07 (ou +indicatif pour l\'étranger).', 'رقم غير صالح: 10 أرقام تبدأ بـ 05 أو 06 أو 07 (أو +رمز الدولة من الخارج).');
    if (!$d['analyses']) $err['analyses'] = $m('Cochez au moins une analyse (ou « Autre analyse »).', 'حدّدوا تحليلًا واحدًا على الأقل (أو « تحليل آخر »).');
    if (in_array('autre', $d['analyses'], true) && mb_strlen(trim($d['message'])) < 3) {
        $err['message'] = $m('Précisez l\'analyse demandée dans le message.', 'وضّحوا التحليل المطلوب في الرسالة.');
    }
    if ($d['pref_date'] !== '') {
        $t = DateTime::createFromFormat('!Y-m-d', $d['pref_date']);
        $today = strtotime('today');
        if (!$t || $t->format('Y-m-d') !== $d['pref_date'] || $t->getTimestamp() < $today || $t->getTimestamp() > $today + 366 * 86400) {
            $err['pref_date'] = $m('Choisissez une date à partir d\'aujourd\'hui.', 'اختاروا تاريخًا ابتداءً من اليوم.');
        }
    }
    return [$d, $err];
}

/** Enregistre une demande ; si la même personne vient d'envoyer la même demande (double clic), la renvoie. */
function appt_create(array $d, string $source, ?int $proId, string $actor): array
{
    $pdo = db();
    $analyses = implode(',', $d['analyses']);
    $q = $pdo->prepare('SELECT * FROM appointments WHERE phone = ? AND analyses = ? AND created > ? AND (pro_id IS ? OR pro_id = ?) ORDER BY id DESC LIMIT 1');
    $q->execute([$d['phone'], $analyses, time() - 600, $proId, $proId]);
    if ($dup = $q->fetch()) return $dup + ['duplicate' => true];
    $now = time();
    $pdo->prepare('INSERT INTO appointments (ref, source, pro_id, name, phone, who, analyses, pref_date, pref_slot, message, urgent, lang, status, created, updated, ip_hash)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([appt_ref(), $source, $proId, $d['name'], $d['phone'], $d['who'], $analyses, $d['pref_date'], $d['pref_slot'],
            $d['message'], $d['urgent'], $d['lang'], 'new', $now, $now, $source === 'admin' ? '' : ip_hash()]);
    $id = (int) $pdo->lastInsertId();
    appt_log($id, $actor, 'created', $source);
    $r = appt_row($id);
    $origin = ['site' => 'formulaire du site', 'whatsapp' => 'site, envoyée aussi sur WhatsApp', 'pro' => 'espace professionnel', 'admin' => 'saisie à l\'accueil'][$source] ?? $source;
    if ($source !== 'admin') {
        notify_lab('nouvelle demande de rendez-vous ' . $r['ref'],
            'Nouvelle demande de rendez-vous ' . $r['ref'] . ' (' . $origin . ($proId ? ', ' . $actor : '') . ").\n\n"
            . 'Ouvrir dans l\'administration : ' . canonical_url('admin/#rdv/' . $id) . "\n");
    }
    return $r;
}

function appt_row(int $id): ?array
{
    $q = db()->prepare('SELECT a.*, p.name AS pro_name, p.kind AS pro_kind, p.establishment AS pro_establishment, p.phone AS pro_phone
        FROM appointments a LEFT JOIN pros p ON p.id = a.pro_id WHERE a.id = ?');
    $q->execute([$id]);
    $r = $q->fetch();
    return $r ?: null;
}

function appt_log(int $id, string $actor, string $action, string $detail = ''): void
{
    db()->prepare('INSERT INTO appt_log (appt_id, at, actor, action, detail) VALUES (?, ?, ?, ?, ?)')
        ->execute([$id, time(), mb_substr($actor, 0, 120), $action, mb_substr($detail, 0, 300)]);
}

function appt_history(int $id): array
{
    $q = db()->prepare('SELECT at, actor, action, detail FROM appt_log WHERE appt_id = ? ORDER BY at, id');
    $q->execute([$id]);
    return array_map(fn($r) => ['at' => (int) $r['at'], 'actor' => $r['actor'], 'action' => $r['action'], 'detail' => $r['detail']], $q->fetchAll());
}

/** Demande au format JSON : « staff » (admin) ou « pro » (sans les notes internes du laboratoire). */
function appt_json(array $r, string $for = 'staff'): array
{
    $out = [
        'id' => (int) $r['id'], 'ref' => (string) $r['ref'], 'source' => (string) $r['source'],
        'name' => (string) $r['name'], 'phone' => phone_display((string) $r['phone']), 'phone_intl' => phone_intl((string) $r['phone']),
        'who' => (string) $r['who'], 'analyses' => $r['analyses'] === '' ? [] : explode(',', (string) $r['analyses']),
        'pref_date' => (string) $r['pref_date'], 'pref_slot' => (string) $r['pref_slot'], 'message' => (string) $r['message'],
        'urgent' => (bool) $r['urgent'], 'lang' => (string) $r['lang'], 'status' => (string) $r['status'],
        'slot_at' => (string) $r['slot_at'], 'created' => (int) $r['created'], 'updated' => (int) $r['updated'],
    ];
    if ($for === 'staff') {
        $out['staff_note'] = (string) $r['staff_note'];
        $out['pro'] = $r['pro_id'] ? [
            'id' => (int) $r['pro_id'], 'name' => (string) ($r['pro_name'] ?? ''), 'kind' => (string) ($r['pro_kind'] ?? ''),
            'establishment' => (string) ($r['pro_establishment'] ?? ''), 'phone' => phone_display((string) ($r['pro_phone'] ?? '')),
        ] : null;
    }
    return $out;
}
