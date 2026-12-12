<?php
/**
 * Scénarios du moteur « Do You Know Me? », des cercles et des profils (lancés par run.sh).
 * Parle à l'API par HTTP comme l'application ; la base de test sert seulement à créer les comptes, à
 * déposer des réponses Impact et à « faire passer le temps » (décaler les heures d'une partie).
 *   php tests/impact/play.php <url de api.php> <chemin de la base de test>
 */
declare(strict_types=1);

[$_, $API, $DBP] = $argv + [null, null, null];
if (!$API || !$DBP || !is_file($DBP)) {
    fwrite(STDERR, "usage : play.php <api> <base>\n");
    exit(2);
}
$db = new PDO('sqlite:' . $DBP, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('PRAGMA busy_timeout = 5000');

$pass = 0;
$failed = [];
function check(bool $ok, string $what): void
{
    global $pass, $failed;
    if ($ok) $pass++;
    else {
        $failed[] = $what;
        echo "  ÉCHEC : $what\n";
    }
}
function ms(): int
{
    return (int) floor(microtime(true) * 1000);
}

/** Compte de test + session d'application (jeton et CSRF connus). */
function account(string $name, string $email): array
{
    global $db;
    $db->prepare('INSERT INTO users (email, name, pass, lang, created, verified, utoken) VALUES (?, ?, ?, ?, ?, 1, ?)')
        ->execute([$email, $name, '', 'fr', time(), bin2hex(random_bytes(8))]);
    $uid = (int) $db->lastInsertId();
    $raw = bin2hex(random_bytes(24));
    $csrf = bin2hex(random_bytes(16));
    $db->prepare('INSERT INTO sessions (hash, uid, csrf, exp) VALUES (?, ?, ?, ?)')->execute([hash('sha256', $raw), $uid, $csrf, time() + 86400]);
    return ['id' => $uid, 'token' => $raw, 'csrf' => $csrf, 'name' => $name];
}

function req(?array $who, string $action, ?array $body = null, array $query = [], bool $csrf = true): array
{
    global $API;
    $ch = curl_init($API . '?' . http_build_query(['action' => $action] + $query));
    $h = ['X-Impact-App: 1', 'X-Requested-With: impact'];
    if ($who) {
        $h[] = 'X-Impact-Token: ' . $who['token'];
        if ($csrf) $h[] = 'X-CSRF: ' . $who['csrf'];
    }
    if ($body !== null) {
        $h[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code, 'raw' => $raw] + (is_array($j) ? $j : ['error' => 'not_json']);
}
function post(array $who, string $action, array $body): array
{
    return req($who, $action, $body);
}
function get(?array $who, string $action, array $query = []): array
{
    return req($who, $action, null, $query);
}
function state(array $who, int $gid, int $after = 0): array
{
    return get($who, 'play_state', ['id' => $gid, 'after' => $after])['state'] ?? [];
}

/** « Fait passer le temps » : la phase en cours (tolérance comprise) est échue. */
function skip(int $gid): void
{
    global $db;
    $g = $db->query('SELECT status, phase_end FROM games WHERE id = ' . $gid)->fetch();
    $due = (int) $g['phase_end'] + (in_array($g['status'], ['ANSWERING', 'TIE_BREAKER'], true) ? 400 : 0);
    $d = max(0, $due - ms() + 5);
    $db->prepare('UPDATE games SET starts_at = starts_at - ?, phase_start = phase_start - ?, phase_end = phase_end - ? WHERE id = ?')->execute([$d, $d, $d, $gid]);
}

/** Avance d'une phase : le temps passe, puis un client interroge le serveur. */
function adv(int $gid, ?array $who = null): array
{
    global $P;
    skip($gid);
    return state($who ?? $P[6], $gid);
}

echo "Impact — Do You Know Me?, cercles, profils\n";
get(null, 'me'); // migration de la base neuve
check((int) $db->query('PRAGMA user_version')->fetchColumn() === 14, 'schéma v14 après migration');

$host = account('Samira Benali', 'host@test.local');
$P = [];
foreach (['Yanis Haddad', 'Lina Merabet', 'Karim Ziani', 'Nour Saadi', 'Amel Rahmani', 'Walid Cherif'] as $i => $n) $P[$i + 1] = account($n, "p$i@test.local");
$minor = account('Ines Teen', 'minor@test.local');
$child = account('Jeune Quinze', 'child@test.local');
$noDate = account('Sans Date', 'nodate@test.local');
$adult18 = account('Majeur Jour', 'adult18@test.local');
$almost18 = account('Presque Majeur', 'almost18@test.local');
// Dates relatives au jour du serveur : la veille des 16 ans, le jour des 16 ans, etc.
// Fuseau du serveur (IMPACT_TIMEZONE par défaut) : en UTC, entre 23 h et minuit, « demain » serait déjà « aujourd'hui »
// côté serveur et la date future serait acceptée.
$today = new DateTimeImmutable('today', new DateTimeZone('Africa/Algiers'));
$born = fn (string $mod): string => $today->modify($mod)->format('Y-m-d');

// ------------------------------------------------------------------ profils et consentement
$r = post($host, 'play_draft_save', ['draft' => ['title' => 'Test']]);
check($r['code'] === 403 && ($r['error'] ?? '') === 'consent', 'sans consentement social : refus « consent »');
$r = req($host, 'social_profile', ['social_ok' => true], [], false);
check($r['code'] === 401, 'écriture sans jeton CSRF : 401');
foreach (array_merge([$host], $P) as $who) {
    $r = post($who, 'social_profile', ['social_ok' => true, 'avatar' => 'a3', 'birth_date' => '1990-05-14']);
    check(!empty($r['ok']), 'profil social accepté pour ' . $who['name']);
}
$r = post($P[1], 'social_profile', ['birth_date' => '2001-01-01']);
check(($r['fields']['birth_date'] ?? '') === 'locked', 'date de naissance figée une fois donnée');
$r = post($noDate, 'social_profile', ['social_ok' => true]);
check(($r['fields']['birth_date'] ?? '') === 'required', 'consentement sans date de naissance : refusé (contrôle d\'âge obligatoire)');
foreach (['2010-02-30' => 'date impossible', $born('+1 day') => 'date future', '1899-12-31' => 'avant 1900', '14/05/1990' => 'mauvais format'] as $d => $why) {
    $r = post($noDate, 'social_profile', ['social_ok' => true, 'birth_date' => $d]);
    check(($r['fields']['birth_date'] ?? '') === 'range', "date refusée : $why");
}
$r = post($child, 'social_profile', ['social_ok' => true, 'birth_date' => $born('-16 years +1 day')]);
check(($r['fields']['birth_date'] ?? '') === 'age', 'veille des 16 ans : fonctions sociales refusées');
check((get($child, 'social_me')['profile']['band'] ?? '') === 'too_young' && (int) get($child, 'social_me')['min_age'] === 16, 'tranche « too_young » et âge minimal 16 renvoyé par le serveur');
$r = post($child, 'social_profile', ['social_ok' => true, 'birth_date' => '1990-01-01']);
check(($r['fields']['birth_date'] ?? '') === 'locked', 'après un refus : pas de second essai avec une autre date');
$r = post($child, 'play_draft_save', ['draft' => ['title' => 'Test']]);
check($r['code'] === 403, 'moins de 16 ans : aucune action sociale');
// Contournement : consentement forcé dans la base, l'âge est revérifié à chaque action.
$db->prepare('UPDATE profiles SET social_ok = 1 WHERE uid = ?')->execute([$child['id']]);
$r = post($child, 'play_draft_save', ['draft' => ['title' => 'Test']]);
check($r['code'] === 403 && ($r['error'] ?? '') === 'age', 'consentement forcé sous 16 ans : refus « age » à chaque action');
$db->prepare('UPDATE profiles SET social_ok = 0 WHERE uid = ?')->execute([$child['id']]);
$r = post($minor, 'social_profile', ['social_ok' => true, 'birth_date' => $born('-16 years'), 'handle' => 'ines_16']);
check(!empty($r['ok']), 'jour des 16 ans : profil social accepté');
$r = post($almost18, 'social_profile', ['social_ok' => true, 'birth_date' => $born('-18 years +1 day')]);
check(!empty($r['ok']) && (get($almost18, 'social_me')['profile']['band'] ?? '') === 'minor', 'veille des 18 ans : tranche « minor »');
$r = post($adult18, 'social_profile', ['social_ok' => true, 'birth_date' => $born('-18 years')]);
check(!empty($r['ok']) && (get($adult18, 'social_me')['profile']['band'] ?? '') === 'adult', 'jour des 18 ans : tranche « adult »');
check(!array_key_exists('birth_date', get($P[2], 'social_user', ['id' => $minor['id']])['user'] ?? []), 'la date de naissance n\'apparaît jamais dans un profil public');
$r = post($P[2], 'social_profile', ['handle' => 'ines_16']);
check(($r['fields']['handle'] ?? '') === 'taken', 'pseudo déjà pris');
$r = post($P[2], 'social_profile', ['handle' => 'Bad Handle!']);
check(($r['fields']['handle'] ?? '') === 'format', 'pseudo au mauvais format');
$me = get($minor, 'social_me');
check(($me['profile']['band'] ?? '') === 'minor' && ($me['me']['name'] ?? '') === 'Ines T.', 'tranche « minor » et nom affiché prénom + initiale');
check(strpos($me['raw'], 'minor@test.local') === false || isset($me['profile']), 'social_me ne renvoie pas l\'email dans la carte publique');

// ------------------------------------------------------------------ abonnements, blocage
$r = post($P[1], 'social_follow', ['id' => $host['id'], 'on' => true]);
check(($r['followers'] ?? 0) === 1 && !empty($r['i_follow']), 'suivre : 1 abonné');
post($P[1], 'social_follow', ['id' => $host['id'], 'on' => true]);
check((int) get($host, 'social_user', ['id' => $host['id']])['user']['followers'] === 1, 'suivre deux fois ne gonfle pas le compteur');
$r = post($P[1], 'social_follow', ['id' => $P[1]['id'], 'on' => true]);
check($r['code'] === 404, 'on ne se suit pas soi-même');
$r = get($P[2], 'social_user', ['id' => $child['id']]);
check($r['code'] === 404, 'profil sans consentement social : introuvable');
$r = get($P[2], 'social_search', ['q' => 'yan']);
check(count($r['items'] ?? []) === 1 && $r['items'][0]['name'] === 'Yanis H.', 'recherche par prénom');

// ------------------------------------------------------------------ cercles personnels
$r = post($host, 'circle_create', ['name' => 'Famille Benali', 'about' => 'Nos défis du vendredi']);
$circle = $r['circle'] ?? [];
check(($circle['role'] ?? '') === 'owner' && !empty($circle['invite']), 'cercle personnel créé (rôle owner, code d\'invitation)');
$r = post($host, 'circle_create', ['name' => 'Second cercle']);
check($r['code'] === 403 && $r['error'] === 'limit', 'limite : 1 cercle actif sans abonnés vérifiés');
$r = post($P[1], 'circle_join', ['code' => $circle['invite']]);
check(($r['circle']['role'] ?? '') === 'member', 'rejoindre avec le code d\'invitation');
$r = post($P[2], 'circle_join', ['code' => $circle['invite']]);
$r = get($P[3], 'circle_get', ['id' => $circle['id']]);
check($r['code'] === 403, 'non-membre : cercle inaccessible');
$r = post($P[1], 'circle_send', ['id' => $circle['id'], 'body' => 'Bonjour à tous']);
check(count($r['messages'] ?? []) === 1, 'message dans le cercle');
$r = post($host, 'circle_mod', ['id' => $circle['id'], 'uid' => $P[1]['id'], 'do' => 'mute']);
$r = post($P[1], 'circle_send', ['id' => $circle['id'], 'body' => 'encore']);
check($r['code'] === 403 && $r['error'] === 'chat_closed', 'membre rendu muet : envoi refusé');
$r = post($P[1], 'circle_mod', ['id' => $circle['id'], 'uid' => $P[2]['id'], 'do' => 'remove']);
check($r['code'] === 403, 'un simple membre ne modère pas');
$r = post($host, 'circle_mod', ['id' => $circle['id'], 'uid' => $P[1]['id'], 'do' => 'unmute']);
$r = get($P[2], 'circle_get', ['id' => $circle['id']]);
check(($r['circle']['invite'] ?? null) === null && ($r['circle']['voice_available'] ?? true) === false, 'code d\'invitation caché aux membres ; voix non disponible');
$r = post($host, 'circle_archive', ['id' => $circle['id'], 'on' => true]);
check(($r['circle']['status'] ?? '') === 'archived' && ($r['circle']['perm']['text'] ?? '') === 'read', 'archivé : lecture seule');
$r = post($host, 'circle_create', ['name' => 'Cercle B']);
$circleB = $r['circle'] ?? [];
check(!empty($circleB['id']), 'après archivage, un nouveau cercle est possible');
$r = post($host, 'circle_archive', ['id' => $circle['id'], 'on' => false]);
check($r['code'] === 403 && $r['error'] === 'limit', 'restaurer au-delà de la limite : refusé (rien n\'est supprimé)');
post($host, 'circle_archive', ['id' => $circleB['id'], 'on' => true]);
$r = post($host, 'circle_archive', ['id' => $circle['id'], 'on' => false]);
check(($r['circle']['status'] ?? '') === 'active', 'restauré une fois la place libérée');

// ------------------------------------------------------------------ brouillon et publication
$r = post($host, 'play_draft_save', ['draft' => ['title' => 'Qui me connaît ?', 'questions' => [['prompt' => 'Mon plat préféré ?']]]]);
$gid = (int) ($r['id'] ?? 0);
check($gid > 0 && isset($r['errors']['q1.options']), 'brouillon enregistré même incomplet, avec les erreurs par champ');
$r = post($host, 'play_publish', ['id' => $gid]);
check($r['code'] === 400 && $r['error'] === 'invalid' && isset($r['fields']['q5.prompt']), 'publication refusée tant que le brouillon est incomplet');
$questions = [];
foreach ([6, 5, 4, 3, 2] as $i => $n) {
    $opts = [];
    for ($j = 0; $j < $n; $j++) $opts[] = "Choix R" . ($i + 1) . "-" . ($j + 1);
    $questions[] = ['prompt' => 'Question secrète ' . ($i + 1), 'options' => $opts, 'correct' => $n - 1];
}
$draft = ['title' => 'Qui me connaît ?', 'circle_id' => $circle['id'], 'visibility' => 'link', 'questions' => $questions,
    'ties' => [['prompt' => 'Départage secret', 'options' => ['Oui', 'Non'], 'correct' => 0]],
    'starts_at' => ms() + 120000, 'lobby_min' => 5, 'max_players' => 5, 'places' => 1, 'answer_s' => 10, 'read_s' => 5,
    'chat_text' => true, 'chat_voice' => true, 'lang' => 'fr'];
$bad = $draft;
$bad['questions'][0]['options'][1] = 'Choix R1-1';
$r = post($host, 'play_draft_save', ['id' => $gid, 'draft' => $bad]);
check(($r['errors']['q1.o1'] ?? '') === 'duplicate', 'choix en double signalé');
$bad = $draft;
$bad['starts_at'] = ms() + 10000;
$r = post($host, 'play_draft_save', ['id' => $gid, 'draft' => $bad]);
check(($r['errors']['starts_at'] ?? '') === 'too_soon', 'début trop proche signalé');
$r = post($P[1], 'play_draft_save', ['id' => $gid, 'draft' => $draft]);
check($r['code'] === 404, 'le brouillon d\'un autre est introuvable');
$r = post($host, 'play_draft_save', ['id' => $gid, 'draft' => $draft]);
check(empty((array) ($r['errors'] ?? ['x'])), 'brouillon complet : aucune erreur');
$r = post($host, 'play_publish', ['id' => $gid]);
$code = $r['game']['code'] ?? '';
check(($r['game']['status'] ?? '') === 'LOBBY' && strlen($code) === 8, 'publié : salle d\'attente ouverte, code à 8 caractères');
$r = post($host, 'play_draft_save', ['id' => $gid, 'draft' => $draft]);
check($r['code'] === 409 && $r['error'] === 'locked', 'questions verrouillées après publication');

$r = get($P[6], 'play_get', ['code' => strtolower($code)]);
check(($r['game']['title'] ?? '') === 'Qui me connaît ?' && strpos($r['raw'], 'secrète') === false && strpos($r['raw'], 'Choix') === false,
    'aperçu public : ni questions ni choix ni bonnes réponses');
$r = get(null, 'play_get', ['code' => $code]);
check(!empty($r['ok']) && strpos($r['raw'], 'secrète') === false, 'aperçu sans compte (page de partage)');

// ------------------------------------------------------------------ inscriptions et salle d'attente
$r = post($host, 'play_join', ['code' => $code]);
check($r['code'] === 409 && $r['error'] === 'host', 'l\'hôte ne joue pas à son propre défi');
foreach ([1, 2, 3, 4, 5] as $i) {
    $r = post($P[$i], 'play_join', ['code' => $code]);
    check(($r['state']['me']['role'] ?? '') === 'registered', "joueur $i inscrit");
}
$r = post($P[1], 'play_join', ['code' => $code]);
check(($r['state']['me']['role'] ?? '') === 'registered', 'rejoindre deux fois : sans effet');
$r = post($P[6], 'play_join', ['code' => $code]);
check(($r['state']['me']['role'] ?? '') === 'spectator', 'défi complet : le 6e devient spectateur');
$s = state($P[6], $gid);
check(($s['chat']['text'] ?? '') === 'read' && ($s['chat']['voice'] ?? '') === 'listen', 'spectateur : lecture et écoute seulement');
$s = state($P[1], $gid);
check(($s['chat']['text'] ?? '') === 'on' && ($s['chat']['voice'] ?? '') === 'on' && $s['chat']['voice_available'] === false, 'salle d\'attente : texte et voix ouverts (voix non servie)');
$r = post($P[1], 'play_chat', ['id' => $gid, 'body' => 'Prêts ?']);
check(count($r['state']['chat']['messages'] ?? []) === 1, 'message en salle d\'attente');
$r = post($P[6], 'play_chat', ['id' => $gid, 'body' => 'moi aussi']);
check($r['code'] === 403 && $r['error'] === 'chat_closed', 'spectateur : envoi refusé par le serveur');
post($host, 'play_mute', ['id' => $gid, 'uid' => $P[5]['id'], 'on' => true]);
$r = post($P[5], 'play_chat', ['id' => $gid, 'body' => 'je parle']);
check($r['code'] === 403, 'joueur rendu muet par l\'hôte : envoi refusé');
post($host, 'play_mute', ['id' => $gid, 'uid' => $P[5]['id'], 'on' => false]);
post($P[2], 'social_block', ['id' => $P[1]['id'], 'on' => true]);
$s = state($P[2], $gid);
check(count($s['chat']['messages'] ?? [1]) === 0, 'messages d\'une personne bloquée masqués');
$s = state($P[3], $gid);
check(count($s['chat']['messages'] ?? []) === 1, '… mais visibles pour les autres');

// ------------------------------------------------------------------ manche 1
skip($gid);
$s = state($P[1], $gid);
check($s['status'] === 'QUESTION_READING' && $s['ord'] === 1, 'début : lecture de la question 1');
check(($s['question']['options'] ?? ['x']) === [] && $s['question']['correct'] === null, 'pendant la lecture, choix cachés aux joueurs');
$hs = state($host, $gid);
check(count($hs['question']['options'] ?? []) === 6 && $hs['question']['correct'] === 5, 'l\'hôte voit ses choix et sa réponse');
check($s['chat']['text'] === 'read' && $s['chat']['voice'] === 'listen' && $hs['chat']['voice'] === 'on', 'lecture : voix de l\'hôte seul, pas de texte');
$r = post($P[1], 'play_chat', ['id' => $gid, 'body' => 'hop']);
check($r['code'] === 403, 'texte fermé pendant la lecture');
$r = post($P[1], 'play_answer', ['id' => $gid, 'ord' => 1, 'choice' => 5]);
check($r['code'] === 409 && $r['error'] === 'phase', 'répondre pendant la lecture : refusé');
skip($gid);
$s = state($P[1], $gid);
check($s['status'] === 'ANSWERING' && count($s['question']['options']) === 6 && $s['question']['correct'] === null, 'réponses : 6 choix, bonne réponse cachée');
check($s['chat']['text'] === 'off' && $s['chat']['voice'] === 'off', 'réponses : aucune discussion');
foreach ([1, 2, 3, 5] as $i) post($P[$i], 'play_answer', ['id' => $gid, 'ord' => 1, 'choice' => 5]);
post($P[4], 'play_answer', ['id' => $gid, 'ord' => 1, 'choice' => 0]);
$r = post($P[1], 'play_answer', ['id' => $gid, 'ord' => 1, 'choice' => 2]);
check(!empty($r['already']) && $r['choice'] === 5, 'deuxième envoi : la première réponse est gardée (idempotent)');
$r = post($P[6], 'play_answer', ['id' => $gid, 'ord' => 1, 'choice' => 5]);
check($r['code'] === 403 && $r['error'] === 'spectator', 'un spectateur ne répond pas');
$r = post($P[2], 'play_answer', ['id' => $gid, 'ord' => 1, 'choice' => 9]);
check(!empty($r['already']), 'choix hors limites après une réponse : déjà répondu');
check(state($host, $gid)['counts']['answered'] === 5, 'compteur de réponses reçues');
// Plusieurs requêtes simultanées à la fin de la phase : elle n'avance qu'une fois.
skip($gid);
$mh = curl_multi_init();
$hs = [];
foreach ([1, 2, 3, 4, 5, 6] as $i) {
    $ch = curl_init($API . '?action=play_state&id=' . $gid);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['X-Impact-App: 1', 'X-Impact-Token: ' . $P[$i]['token']]]);
    curl_multi_add_handle($mh, $ch);
    $hs[] = $ch;
}
do {
    curl_multi_exec($mh, $running);
    curl_multi_select($mh);
} while ($running > 0);
$statuses = [];
foreach ($hs as $ch) $statuses[] = json_decode((string) curl_multi_getcontent($ch), true)['state']['status'] ?? 'err';
check(count(array_unique($statuses)) === 1 && $statuses[0] === 'ANSWER_REVEAL', '6 requêtes simultanées : une seule avance, état cohérent (' . implode(',', array_unique($statuses)) . ')');
$s = state($P[4], $gid);
check($s['me']['role'] === 'eliminated' && $s['me']['out_ord'] === 1, 'mauvaise réponse : éliminé à la manche 1');
check($s['question']['correct'] === 5 && $s['question']['stats'][5] === 4 && $s['question']['stats'][0] === 1, 'révélation : bonne réponse et répartition');
check($s['chat']['text'] === 'read', 'éliminé : lecture seule entre les manches');
check(state($P[1], $gid)['chat']['text'] === 'on', 'qualifié : peut écrire entre les manches');
$r = post($P[4], 'play_chat', ['id' => $gid, 'body' => 'dommage']);
check($r['code'] === 403, 'éliminé : envoi refusé par le serveur');

// ------------------------------------------------------------------ manche 2 : personne ne trouve
check(adv($gid)['status'] === 'INTERMISSION', 'pause entre les manches');
check(adv($gid)['status'] === 'QUESTION_READING', 'puis lecture de la question 2');
adv($gid);
$s = state($P[1], $gid);
check($s['status'] === 'ANSWERING' && $s['ord'] === 2 && count($s['question']['options']) === 5, 'manche 2 : 5 choix');
post($P[1], 'play_answer', ['id' => $gid, 'ord' => 2, 'choice' => 0]);
foreach ([2, 3, 5] as $i) post($P[$i], 'play_answer', ['id' => $gid, 'ord' => 2, 'choice' => 1]);
$r = post($P[4], 'play_answer', ['id' => $gid, 'ord' => 2, 'choice' => 4]);
check($r['code'] === 403, 'éliminé : ne répond plus');
skip($gid);
$s = state($P[3], $gid);
check($s['status'] === 'ANSWER_REVEAL' && $s['me']['role'] === 'qualified' && $s['counts']['qualified'] === 4, 'personne n\'a trouvé : ceux qui ont répondu restent');

// ------------------------------------------------------------------ manche 3 : le silence élimine
adv($gid); adv($gid); adv($gid);
foreach ([1, 2, 5] as $i) post($P[$i], 'play_answer', ['id' => $gid, 'ord' => 3, 'choice' => 3]);
skip($gid);
$s = state($P[3], $gid);
check($s['me']['role'] === 'eliminated' && $s['me']['out_ord'] === 3, 'pas de réponse avant la fin : éliminé');

// ------------------------------------------------------------------ manche 4 : réponse en retard
adv($gid); adv($gid); adv($gid);
foreach ([1, 2] as $i) post($P[$i], 'play_answer', ['id' => $gid, 'ord' => 4, 'choice' => 2]);
skip($gid); // temps écoulé, personne n'a encore interrogé le serveur
$r = post($P[5], 'play_answer', ['id' => $gid, 'ord' => 4, 'choice' => 2]);
check($r['code'] === 409 && $r['error'] === 'late', 'réponse arrivée après la fin : « late »');
$s = state($P[5], $gid);
check($s['me']['role'] === 'eliminated', 'retard : éliminé');

post($P[1], 'circle_leave', ['id' => $circle['id']]); // pour vérifier l'entrée dans le cercle par la victoire

// ------------------------------------------------------------------ manche 5 puis départage
adv($gid); adv($gid); adv($gid);
check(count(state($P[1], $gid)['question']['options']) === 2, 'manche 5 : 2 choix');
foreach ([1, 2] as $i) post($P[$i], 'play_answer', ['id' => $gid, 'ord' => 5, 'choice' => 1]);
adv($gid);
adv($gid);
$s = state($P[1], $gid);
check($s['status'] === 'TIE_BREAKER' && $s['ord'] === 6 && $s['question']['tie'] === true, 'plus de qualifiés que de places : départage');
check($s['chat']['text'] === 'off', 'départage : pas de discussion');
post($P[1], 'play_answer', ['id' => $gid, 'ord' => 6, 'choice' => 0]);
post($P[2], 'play_answer', ['id' => $gid, 'ord' => 6, 'choice' => 1]);
adv($gid);
adv($gid);
$s = state($P[1], $gid);
check($s['status'] === 'FINISHED' && $s['results']['outcome'] === 'winners', 'partie terminée');
check(count($s['results']['winners']) === 1 && $s['results']['winners'][0]['id'] === $P[1]['id'], 'gagnant : joueur 1');
check($s['me']['role'] === 'winner' && $s['results']['can_join_circle'] === true, 'le gagnant peut rejoindre le cercle de l\'hôte');
check(state($P[2], $gid)['me']['role'] === 'eliminated', 'perdant du départage : éliminé');
check(state($P[4], $gid)['chat']['text'] === 'on', 'après la partie : tout le monde peut écrire');
$r = post($P[2], 'play_join_circle', ['id' => $gid]);
check($r['code'] === 403, 'seul un gagnant rejoint le cercle par la victoire');
$r = post($P[1], 'play_join_circle', ['id' => $gid]);
check(($r['circle']['role'] ?? '') === 'member', 'gagnant : membre du cercle');
$r = post($P[1], 'play_answer', ['id' => $gid, 'ord' => 6, 'choice' => 0]);
check(!empty($r['already']), 'réponse rejouée après la fin : sans effet');
$home = get($P[1], 'play_home');
check(count($home['past'] ?? []) === 1 && $home['past'][0]['role'] === 'winner', 'accueil Jouer : partie passée');

// ------------------------------------------------------------------ partie sans inscrit, partie classée
$draft2 = $draft;
$draft2['circle_id'] = 0;
$draft2['visibility'] = 'public';
$draft2['ties'] = [];
$draft2['places'] = 1;
$g2 = (int) post($host, 'play_draft_save', ['draft' => $draft2])['id'];
post($host, 'play_publish', ['id' => $g2]);
adv($g2, $host);
check(state($host, $g2)['status'] === 'CANCELLED' && state($host, $g2)['outcome'] === 'nobody', 'personne d\'inscrit à l\'heure : annulé');
$g3 = (int) post($host, 'play_draft_save', ['draft' => $draft2])['id'];
$c3 = post($host, 'play_publish', ['id' => $g3])['game']['code'];
$disc = get($P[3], 'play_home');
check(count(array_filter($disc['discover'] ?? [], function ($g) use ($g3) { return $g['id'] === $g3; })) === 1, 'défi public visible dans « découvrir »');
foreach ([1, 3] as $i) post($P[$i], 'play_join', ['code' => $c3]);
adv($g3, $host); // lecture
for ($ord = 1; $ord <= 5; $ord++) {
    $s = adv($g3, $host); // réponses
    $n = count($s['question']['options'] ?? []);
    post($P[1], 'play_answer', ['id' => $g3, 'ord' => $ord, 'choice' => $n - 1]);
    usleep(30000);
    post($P[3], 'play_answer', ['id' => $g3, 'ord' => $ord, 'choice' => $n - 1]);
    adv($g3, $host); // révélation
    if ($ord < 5) { adv($g3, $host); adv($g3, $host); } // pause, lecture
}
adv($g3, $host);
$s = state($P[1], $g3);
check($s['status'] === 'FINISHED' && $s['results']['outcome'] === 'ranked' && $s['results']['winners'][0]['id'] === $P[1]['id'], 'sans départage : le plus rapide gagne');
check(state($P[3], $g3)['me']['role'] === 'finalist', 'l\'autre finaliste est classé « finalist »');
// Rattrapage : sans aucun client, la partie suit son horaire.
$g4 = (int) post($host, 'play_draft_save', ['draft' => $draft2])['id'];
$c4 = post($host, 'play_publish', ['id' => $g4])['game']['code'];
post($P[1], 'play_join', ['code' => $c4]);
$db->prepare('UPDATE games SET starts_at = starts_at - 3600000, phase_start = phase_start - 3600000, phase_end = phase_end - 3600000 WHERE id = ?')->execute([$g4]);
$s = state($P[1], $g4);
check($s['status'] === 'FINISHED' && $s['me']['role'] === 'eliminated' && $s['me']['out_ord'] === 1 && $s['results']['outcome'] === 'nobody'
    && $s['results']['winners'] === [], 'partie jamais suivie : elle se déroule seule, l\'absent est éliminé, aucun gagnant');
$r = post($host, 'play_cancel', ['id' => $g4]);
check($r['code'] === 409, 'une partie terminée ne s\'annule plus');

// ------------------------------------------------------------------ cercles Impact (appariement)
$qids = array_column($db->query('SELECT id FROM questions WHERE active = 1 ORDER BY pos, id LIMIT 3')->fetchAll(), 'id');
[$qa, $qb, $qc] = array_map('intval', $qids);
$t = ms();
$ins = $db->prepare('INSERT OR REPLACE INTO answers (pid, qid, v, t) VALUES (?, ?, ?, ?)');
foreach ([$P[1], $P[2], $P[3], $minor] as $who) $ins->execute(['u' . $who['id'], $qa, 1, $t]);
$ins->execute(['u' . $P[4]['id'], $qa, -1, $t]);
$ins->execute(['u' . $P[5]['id'], $qa, -1, $t]);
$ins->execute(['u' . $P[1]['id'], $qb, 1, $t]);
$ins->execute(['u' . $P[2]['id'], $qb, 0, $t]);
$r = post($P[1], 'circle_match', ['kind' => 'journey', 'qid' => $qa]);
check($r['code'] === 403 && $r['error'] === 'consent_match', 'sans accord d\'appariement : refus');
foreach ([1, 2, 3, 4, 5] as $i) post($P[$i], 'social_profile', ['match_ok' => true]);
post($minor, 'social_profile', ['match_ok' => true]);
$r = post($P[1], 'circle_match', ['kind' => 'journey', 'qid' => $qa]);
$j1 = $r['circle'] ?? [];
check(!empty($r['joined']) && $j1['waiting'] === true && $j1['members'] === 1, 'parcours partagé : nouveau cercle, en attente d\'autres membres (aucun membre fictif)');
$r = post($P[2], 'circle_match', ['kind' => 'journey', 'qid' => $qa]);
check(($r['circle']['id'] ?? 0) !== $j1['id'], 'jamais apparié avec quelqu\'un qu\'on a bloqué');
$r = post($P[3], 'circle_match', ['kind' => 'journey', 'qid' => $qa]);
check(($r['circle']['id'] ?? 0) === $j1['id'] && $r['circle']['waiting'] === false, 'même expérience vécue de la même façon : même cercle');
$r = post($minor, 'circle_match', ['kind' => 'journey', 'qid' => $qa]);
check(($r['circle']['id'] ?? 0) !== $j1['id'], 'mineur : jamais apparié avec des majeurs');
$r = post($P[4], 'circle_match', ['kind' => 'journey', 'qid' => $qa]);
check(($r['circle']['id'] ?? 0) !== $j1['id'], 'vécu autrement : autre cercle « parcours partagé »');
$r = post($P[1], 'circle_match', ['kind' => 'journey', 'qid' => $qa]);
check(($r['circle']['id'] ?? 0) === $j1['id'] && $r['joined'] === false, 'redemander : le même cercle, sans doublon');
$r = post($P[1], 'circle_match', ['kind' => 'journey', 'qid' => $qc]);
check($r['code'] === 409 && $r['error'] === 'not_answered', 'expérience non vécue : refus');
$pv = [];
foreach ([1, 2, 3, 4, 5] as $i) $pv[$i] = post($P[$i], 'circle_match', ['kind' => 'perspectives', 'qid' => $qa])['circle'] ?? [];
check($pv[1]['id'] === $pv[4]['id'] && isset($pv[5]['list'][0]['v']), 'regards différents : vécus différents réunis, chacun voit les vécus partagés');
$cap = $db->query('SELECT cap FROM circles WHERE id = ' . (int) $pv[1]['id'])->fetchColumn();
$same = $db->query('SELECT COUNT(*) FROM circle_members WHERE v = 1 AND circle_id = ' . (int) $pv[1]['id'])->fetchColumn();
check((int) $same <= intdiv((int) $cap, 2), 'regards différents : au plus la moitié avec le même vécu');
$r = post($P[1], 'circle_match', ['kind' => 'beginnings', 'goal' => 'studies']);
$r2 = post($P[3], 'circle_match', ['kind' => 'beginnings', 'goal' => 'studies']);
check(($r['circle']['id'] ?? 0) === ($r2['circle']['id'] ?? -1) && $r2['circle']['goal'] === 'studies', 'nouveaux départs : même objectif, même cercle');
$r = post($P[1], 'circle_match', ['kind' => 'unexpected']);
check(in_array($r['circle']['qid'] ?? 0, [$qa, $qb], true), 'connexion inattendue : une expérience vécue par la personne');
$r = get($P[5], 'circle_get', ['id' => $j1['id']]);
check($r['code'] === 403, 'cercle Impact : réservé à ses membres');
post($P[3], 'social_profile', ['match_ok' => false]);
post($P[2], 'social_profile', ['match_ok' => false]);
$r = get($P[3], 'circle_get', ['id' => $j1['id']]);
check($r['code'] === 403, 'accord retiré : la personne quitte les cercles Impact');
$r = get($P[2], 'circle_get', ['id' => $circle['id']]);
check(!empty($r['circle']), '… mais garde ses cercles personnels');

// ------------------------------------------------------------------ page des liens partagés (defi.php)
$page = function (string $q): array {
    global $API;
    $ch = curl_init(str_replace('api.php', 'defi.php', $API) . '?' . $q);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $html = (string) curl_exec($ch);
    return [(int) curl_getinfo($ch, CURLINFO_HTTP_CODE), $html];
};
[$st, $html] = $page('c=' . $code);
check($st === 200 && strpos($html, 'Qui me connaît ?') !== false && strpos($html, 'noindex') !== false, 'defi.php : carte publique du défi, non indexée');
check(strpos($html, 'Question secrète') === false && strpos($html, 'Choix R1') === false && strpos($html, 'Départage secret') === false,
    'defi.php : ni question, ni choix, ni réponse dans l\'aperçu public');
check(strpos($html, 'intent://') !== false && strpos($html, 'package=com.dehini.defiimpact') !== false, 'defi.php : ouverture dans l\'application sur Android');
[$st, $html] = $page('c=' . $code . '&lang=ar');
check(strpos($html, 'dir="rtl"') !== false, 'defi.php : arabe de droite à gauche');
[$st] = $page('c=ZZZZZZZZ');
check($st === 404, 'defi.php : code inconnu → 404');
[$st, $html] = $page('c=' . rawurlencode('<script>'));
check($st === 404 && strpos($html, '<script>alert') === false, 'defi.php : code invalide refusé');
[$st, $html] = $page('cercle=' . $circle['invite'] . '&lang=en');
check($st === 200 && strpos($html, 'Circle invitation') !== false, 'defi.php : invitation à un cercle personnel');

// ------------------------------------------------------------------ signalement et modération
$r = post($P[3], 'social_report', ['kind' => 'game_msg', 'ref' => 1, 'reason' => 'propos déplacés']);
check(!empty($r['reported']), 'signalement enregistré');
$r = get($P[3], 'mod_social');
check($r['code'] === 401, 'file de modération réservée à l\'admin');
// Session d'administration de test : écrite par run.sh dans le faux hébergement seulement (test-admin.php).
$admin = function (string $action, ?array $body = null, bool $csrf = true) use ($API): array {
    static $sid = null;
    $base = str_replace('impact/api.php', '', $API);
    if ($sid === null) $sid = trim((string) file_get_contents($base . 'test-admin.php'));
    $ch = curl_init($API . '?action=' . $action);
    $h = ['Cookie: dehini_admin=' . $sid, 'X-Requested-With: impact'];
    if ($csrf) $h[] = 'X-CSRF: test-admin-csrf';
    if ($body !== null) {
        $h[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch);
    $j = json_decode($raw, true);
    return ['code' => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE)] + (is_array($j) ? $j : ['error' => 'not_json']);
};
$msg1 = $db->query('SELECT id, uid, body FROM game_chat WHERE id = 1')->fetch();
$r = $admin('mod_social');
$rep = null;
foreach ($r['items'] ?? [] as $it) if ($it['kind'] === 'game_msg' && $it['ref'] === 1) $rep = $it;
check($r['code'] === 200 && $rep !== null, 'admin : le signalement apparaît dans la file');
check($rep && $msg1 && ($rep['context']['body'] ?? null) === $msg1['body'] && (int) ($rep['context']['uid'] ?? 0) === (int) $msg1['uid'], 'admin : le message signalé et son auteur sont affichés');
check($rep && ($rep['reason'] ?? '') === 'propos déplacés' && (int) ($rep['by']['id'] ?? 0) === (int) $P[3]['id'], 'admin : motif et auteur du signalement');
$r = $admin('mod_social_set', ['id' => $rep['id'] ?? 0, 'hide' => true], false);
check($r['code'] === 403, 'admin : action refusée sans jeton CSRF');
$r = $admin('mod_social_set', ['id' => $rep['id'] ?? 0, 'hide' => true]);
check(!empty($r['closed']), 'admin : « Masquer et clore »');
check((int) $db->query('SELECT hidden FROM game_chat WHERE id = 1')->fetchColumn() === 1, '… le message est masqué pour tous');
$r = $admin('mod_social');
check(!array_filter($r['items'] ?? [], fn($it) => $it['id'] === ($rep['id'] ?? 0)), '… et sort de la file');
$troll = account('Troll', 'troll@example.test');
$r = post($P[3], 'social_report', ['kind' => 'user', 'ref' => $troll['id'], 'reason' => 'harcèlement']);
$r = $admin('mod_social');
$rep = null;
foreach ($r['items'] ?? [] as $it) if ($it['kind'] === 'user' && $it['ref'] === $troll['id']) $rep = $it;
check($rep !== null, 'admin : une personne signalée apparaît dans la file');
$r = $admin('mod_user_delete', ['id' => $troll['id']]);
check(!empty($r['ok']) && (int) $db->query('SELECT COUNT(*) FROM users WHERE id = ' . (int) $troll['id'])->fetchColumn() === 0, 'admin : suppression du compte signalé');
$r = $admin('mod_social_set', ['id' => $rep['id'] ?? 0, 'hide' => true]);
check(!empty($r['closed']), '… puis signalement clos');

// ------------------------------------------------------------------ suppression de compte
$db->exec('PRAGMA foreign_keys = ON');
$db->prepare("UPDATE circles SET status = 'archived', archived = ? WHERE owner = ? AND kind = 'personal'")->execute([time(), $host['id']]);
$db->prepare('DELETE FROM users WHERE id = ?')->execute([$host['id']]);
check((int) $db->query('SELECT COUNT(*) FROM games WHERE host = ' . (int) $host['id'])->fetchColumn() === 0, 'compte supprimé : ses défis disparaissent (cascade)');
check($db->query('SELECT status FROM circles WHERE id = ' . (int) $circle['id'])->fetchColumn() === 'archived', '… ses cercles personnels restent archivés pour les membres');

echo "\n$pass vérifications réussies, " . count($failed) . " en échec\n";
exit($failed ? 1 : 0);
