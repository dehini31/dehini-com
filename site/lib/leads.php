<?php
/**
 * Demandes commerciales (formulaire de collaboration et diagnostic) : listes de choix, validation serveur,
 * provenance (UTM, page d'arrivée, site référent), enregistrement, historique et alerte email.
 */
declare(strict_types=1);

function lead_sectors(): array
{
    return [
        'industrie' => 'Industrie et production', 'btp' => 'BTP, promotion immobilière', 'commerce' => 'Commerce et distribution',
        'ecommerce' => 'E-commerce', 'sante' => 'Santé, cliniques, laboratoires', 'services' => 'Services aux entreprises',
        'finance' => 'Finance, assurance, fintech', 'agro' => 'Agroalimentaire', 'education' => 'Éducation et formation',
        'tourisme' => 'Tourisme, hôtellerie, restauration', 'tech' => 'Technologie, startup', 'autre' => 'Autre secteur',
    ];
}

function lead_sizes(): array
{
    return ['1-9' => '1 à 9 personnes', '10-49' => '10 à 49 personnes', '50-249' => '50 à 249 personnes', '250+' => '250 personnes et plus'];
}

function lead_needs(): array
{
    $out = [];
    foreach (services() as $k => $s) $out[$k] = $s['name'];
    return $out + ['diagnostic' => 'Je ne sais pas encore : j\'ai besoin d\'un diagnostic'];
}

function lead_goals(): array
{
    return [
        'visibilite' => 'Gagner en visibilité', 'positionnement' => 'Clarifier notre positionnement', 'prospects' => 'Générer des prospects qualifiés',
        'lancement' => 'Lancer un produit ou une offre', 'structurer' => 'Structurer notre présence digitale', 'automatiser' => 'Automatiser nos processus',
    ];
}

function lead_digital(): array
{
    return [
        'site' => 'Un site web', 'reseaux' => 'Des réseaux sociaux actifs', 'pub' => 'De la publicité en ligne',
        'crm' => 'Un outil de suivi des clients (CRM)', 'aucun' => 'Aucun de ces éléments',
    ];
}

function lead_timelines(): array
{
    return ['asap' => 'Dès que possible', '1-3' => 'Dans 1 à 3 mois', '3-6' => 'Dans 3 à 6 mois', 'nd' => 'Pas encore défini'];
}

function lead_contact_prefs(): array
{
    return ['email' => 'Email', 'phone' => 'Téléphone', 'whatsapp' => 'WhatsApp'];
}

/** Statuts de suivi dans l'admin. */
function lead_statuses(): array
{
    return [
        'new' => 'Nouvelle', 'contacted' => 'Contactée', 'qualified' => 'Qualifiée', 'proposal' => 'Proposition envoyée',
        'won' => 'Gagnée', 'lost' => 'Perdue', 'spam' => 'Indésirable',
    ];
}

/** Valeurs d'une liste fermée (cases à cocher) : seules les clés connues sont gardées. */
function pick_many($v, array $allowed): array
{
    $v = is_array($v) ? $v : (is_string($v) && $v !== '' ? explode(',', $v) : []);
    $out = [];
    foreach ($v as $x) if (is_string($x) && isset($allowed[$x]) && !in_array($x, $out, true)) $out[] = $x;
    return $out;
}

function pick_one($v, array $allowed): string
{
    return is_string($v) && isset($allowed[$v]) ? $v : '';
}

/**
 * Provenance de la visite : paramètres UTM et page d'arrivée mémorisés par site.js (premier contact),
 * site référent. Tout est borné en longueur et nettoyé ; rien n'est réutilisé tel quel dans du HTML.
 */
function lead_attribution(array $in): array
{
    $a = [];
    foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $k) {
        $a[$k] = one_line(preg_replace('/[^\p{L}\p{N} _\-.|:\/+]/u', '', (string) ($in[$k] ?? '')) ?? '', 100);
    }
    foreach (['landing', 'referrer', 'page'] as $k) {
        $v = one_line($in[$k] ?? '', 300);
        $a[$k] = preg_match('~^(https?://|/)~', $v) ? $v : '';
    }
    // Un référent interne n'est pas une provenance.
    $host = (string) parse_url($a['referrer'], PHP_URL_HOST);
    if ($host !== '' && (preg_replace('/^www\./', '', $host) === preg_replace('/^www\./', '', (string) parse_url(DH_SITE_URL, PHP_URL_HOST)) || $host === preg_replace('/:\d+$/', '', request_host()))) {
        $a['referrer'] = '';
    }
    $a['source'] = lead_source_label($a);
    return $a;
}

/** Provenance lisible : « google / cpc », « Recherche Google », « facebook.com », « Accès direct »… */
function lead_source_label(array $a): string
{
    if ($a['utm_source'] !== '') return strtolower($a['utm_source']) . ($a['utm_medium'] !== '' ? ' / ' . strtolower($a['utm_medium']) : '');
    $host = strtolower((string) parse_url($a['referrer'], PHP_URL_HOST));
    if ($host === '') return 'Accès direct';
    $host = preg_replace('/^(www|m|l|lm)\./', '', $host) ?? $host;
    if (preg_match('/(^|\.)google\./', $host)) return 'Recherche Google';
    if (preg_match('/(^|\.)bing\.com$/', $host)) return 'Recherche Bing';
    if (preg_match('/facebook\.com$|fb\.me$/', $host)) return 'Facebook';
    if (preg_match('/instagram\.com$/', $host)) return 'Instagram';
    if (preg_match('/linkedin\.com$|lnkd\.in$/', $host)) return 'LinkedIn';
    if (preg_match('/tiktok\.com$/', $host)) return 'TikTok';
    return $host;
}

/**
 * Champs d'une demande → [données, erreurs par champ]. $kind : 'contact' (demande de collaboration) ou
 * 'diagnostic' (coordonnées laissées après le diagnostic : moins de champs obligatoires).
 */
function lead_input(array $in, string $kind): array
{
    $d = [
        'name' => one_line($in['name'] ?? '', 80),
        'company' => one_line($in['company'] ?? '', 120),
        'role' => one_line($in['role'] ?? '', 80),
        'email' => strtolower(one_line($in['email'] ?? '', 190)),
        'phone_raw' => one_line($in['phone'] ?? '', 30),
        'sector' => pick_one($in['sector'] ?? '', lead_sectors()),
        'size' => pick_one($in['size'] ?? '', lead_sizes()),
        'target' => pick_one($in['target'] ?? '', ['b2b' => 1, 'b2c' => 1, 'both' => 1]),
        'needs' => pick_many($in['needs'] ?? [], lead_needs()),
        'goals' => pick_many($in['goals'] ?? [], lead_goals()),
        'digital' => pick_many($in['digital'] ?? [], lead_digital()),
        'timeline' => pick_one($in['timeline'] ?? '', lead_timelines()),
        'contact_pref' => pick_one($in['contact_pref'] ?? '', lead_contact_prefs()),
        'message' => str_clean($in['message'] ?? '', 3000),
        'consent' => !empty($in['consent']),
    ];
    $d['phone'] = $d['phone_raw'] === '' ? '' : normalize_phone($d['phone_raw']);
    $err = [];
    if (mb_strlen($d['name']) < 2) $err['name'] = 'Indiquez votre nom et prénom.';
    if (mb_strlen($d['company']) < 2) $err['company'] = 'Indiquez le nom de votre entreprise.';
    if (!valid_email($d['email'])) $err['email'] = 'Adresse email invalide.';
    if ($d['phone_raw'] !== '' && $d['phone'] === '') $err['phone'] = 'Numéro invalide : 10 chiffres (05, 06, 07…) ou format international (+…).';
    if (in_array($d['contact_pref'], ['phone', 'whatsapp'], true) && $d['phone'] === '' && !isset($err['phone'])) $err['phone'] = 'Indiquez un numéro pour être rappelé.';
    if ($kind === 'contact') {
        if ($d['sector'] === '') $err['sector'] = 'Choisissez votre secteur d\'activité.';
        if (!$d['needs']) $err['needs'] = 'Cochez au moins un besoin.';
        if (in_array('aucun', $d['digital'], true) && count($d['digital']) > 1) $d['digital'] = ['aucun'];
    }
    if (!$d['consent']) $err['consent'] = 'Votre accord est nécessaire pour que je puisse vous répondre.';
    return [$d, $err];
}

function lead_ref(): string
{
    $alpha = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    for ($try = 0; $try < 20; $try++) {
        $r = 'MD-';
        for ($i = 0; $i < 6; $i++) $r .= $alpha[random_int(0, strlen($alpha) - 1)];
        $q = db()->prepare('SELECT 1 FROM leads WHERE ref = ?');
        $q->execute([$r]);
        if (!$q->fetchColumn()) return $r;
    }
    throw new RuntimeException('Référence impossible à générer');
}

/**
 * Enregistre une demande et prévient le consultant. Un double envoi identique (même email, même type, moins
 * de 10 minutes) renvoie la demande existante au lieu d'en créer une seconde.
 */
function lead_create(string $kind, array $d, array $attr, ?array $diag = null): array
{
    $pdo = db();
    $q = $pdo->prepare('SELECT * FROM leads WHERE email = ? AND kind = ? AND created > ? ORDER BY id DESC LIMIT 1');
    $q->execute([$d['email'], $kind, time() - 600]);
    if ($dup = $q->fetch()) return $dup + ['duplicate' => true];
    $now = time();
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO leads (ref, kind, status, name, company, role, email, phone, sector, size, target, needs, goals, digital, timeline, contact_pref, message,
        diag_id, score, source, utm_source, utm_medium, utm_campaign, utm_term, utm_content, landing, referrer, page, ip_hash, created, updated)
        VALUES (?, ?, \'new\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([lead_ref(), $kind, $d['name'], $d['company'], $d['role'], $d['email'], $d['phone'], $d['sector'], $d['size'], $d['target'],
            implode(',', $d['needs']), implode(',', $d['goals']), implode(',', $d['digital']), $d['timeline'], $d['contact_pref'], $d['message'],
            $diag['id'] ?? null, isset($diag['score']) ? (int) $diag['score'] : null,
            $attr['source'], $attr['utm_source'], $attr['utm_medium'], $attr['utm_campaign'], $attr['utm_term'], $attr['utm_content'],
            $attr['landing'], $attr['referrer'], $attr['page'], ip_hash(), $now, $now]);
    $id = (int) $pdo->lastInsertId();
    if ($diag) $pdo->prepare('UPDATE diagnostics SET lead_id = ? WHERE id = ?')->execute([$id, (int) $diag['id']]);
    lead_log($id, 'created', $kind === 'diagnostic' ? 'Diagnostic + demande d\'analyse approfondie' : 'Demande de collaboration');
    $pdo->commit();
    $lead = lead_row($id);
    lead_notify($lead, $diag);
    return $lead;
}

function lead_row(int $id): ?array
{
    $s = db()->prepare('SELECT * FROM leads WHERE id = ?');
    $s->execute([$id]);
    $r = $s->fetch();
    return $r ?: null;
}

function lead_log(int $id, string $action, string $detail = ''): void
{
    db()->prepare('INSERT INTO lead_log (lead_id, at, action, detail) VALUES (?, ?, ?, ?)')->execute([$id, time(), $action, mb_substr($detail, 0, 500)]);
}

/** Libellés d'une liste stockée « a,b,c ». */
function labels(string $csv, array $map): string
{
    $out = [];
    foreach (array_filter(explode(',', $csv)) as $k) $out[] = $map[$k] ?? $k;
    return implode(', ', $out);
}

/** Alerte email au consultant (adresse des réglages, sinon l'email de contact de data.json). */
function lead_notify(array $l, ?array $diag): void
{
    $to = setting('notify_email') ?: contact_email();
    $kind = $l['kind'] === 'diagnostic' ? 'Diagnostic digital' : 'Demande de collaboration';
    $lines = [
        $kind . ' — ' . $l['ref'],
        '',
        'Nom : ' . $l['name'],
        'Entreprise : ' . $l['company'] . ($l['role'] !== '' ? ' (' . $l['role'] . ')' : ''),
        'Email : ' . $l['email'],
        'Téléphone : ' . ($l['phone'] !== '' ? phone_display($l['phone']) : '—'),
        'Secteur : ' . (lead_sectors()[$l['sector']] ?? '—'),
        'Taille : ' . (lead_sizes()[$l['size']] ?? '—'),
    ];
    if ($l['needs'] !== '') $lines[] = 'Besoins : ' . labels($l['needs'], lead_needs());
    if ($l['goals'] !== '') $lines[] = 'Objectifs : ' . labels($l['goals'], lead_goals());
    if ($l['digital'] !== '') $lines[] = 'Situation digitale : ' . labels($l['digital'], lead_digital());
    if ($l['timeline'] !== '') $lines[] = 'Échéance : ' . (lead_timelines()[$l['timeline']] ?? '');
    if ($l['contact_pref'] !== '') $lines[] = 'Préférence de contact : ' . (lead_contact_prefs()[$l['contact_pref']] ?? '');
    if ($diag) $lines[] = "\n" . diag_summary(json_decode((string) $diag['scores'], true) ?: [], (int) $diag['score']);
    if ($l['message'] !== '') $lines[] = "\nMessage :\n" . $l['message'];
    $lines[] = "\nProvenance : " . $l['source'] . ($l['utm_campaign'] !== '' ? ' — campagne ' . $l['utm_campaign'] : '');
    $lines[] = "\nOuvrir dans l'administration : " . abs_url('/admin/#demandes/' . $l['id']);
    send_mail($to, 'dehini.com — ' . $kind . ' ' . $l['ref'] . ' — ' . $l['company'], implode("\n", $lines), $l['email']);
}

/** Demande sous forme publique pour l'admin (libellés compris). */
function lead_public(array $l): array
{
    $l['id'] = (int) $l['id'];
    $l['score'] = $l['score'] === null ? null : (int) $l['score'];
    $l['diag_id'] = $l['diag_id'] === null ? null : (int) $l['diag_id'];
    $l['created'] = (int) $l['created'];
    $l['updated'] = (int) $l['updated'];
    unset($l['ip_hash']);
    $l['labels'] = [
        'status' => lead_statuses()[$l['status']] ?? $l['status'],
        'sector' => lead_sectors()[$l['sector']] ?? '',
        'size' => lead_sizes()[$l['size']] ?? '',
        'needs' => labels($l['needs'], lead_needs()),
        'goals' => labels($l['goals'], lead_goals()),
        'digital' => labels($l['digital'], lead_digital()),
        'timeline' => lead_timelines()[$l['timeline']] ?? '',
        'contact_pref' => lead_contact_prefs()[$l['contact_pref']] ?? '',
        'target' => ['b2b' => 'B2B', 'b2c' => 'B2C', 'both' => 'B2B et B2C'][$l['target']] ?? '',
    ];
    return $l;
}
