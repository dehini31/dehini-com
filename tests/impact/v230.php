<?php
/**
 * Impact Challenge 2.3.0 côté serveur : groupes thématiques des expériences My Impact (métadonnées, action
 * questions rétrocompatible, questions sensibles jamais choisies automatiquement pour un cercle).
 *   php tests/impact/v230.php <url de api.php> <chemin de la base de test> <dossier du faux hébergement>
 */
declare(strict_types=1);

[$_, $API, $DBP, $DIR] = $argv + [null, null, null, null];
if (!$API || !$DBP || !is_file($DBP) || !$DIR) {
    fwrite(STDERR, "usage : v230.php <api> <base> <dossier>\n");
    exit(2);
}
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
function call(string $action, ?array $body = null, array $headers = []): array
{
    global $API;
    $ch = curl_init($API . (str_contains($action, '=') ? '?action=' . $action : '?action=' . $action));
    $h = array_merge(['X-Requested-With: impact', 'X-Impact-App: 1'], $headers);
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code] + (is_array($j) ? $j : ['error' => 'not_json']);
}


$db = new PDO('sqlite:' . $DBP, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('PRAGMA busy_timeout = 5000');
/** Compte de test + session d'application (jeton et CSRF connus), même méthode que play.php. */
function account(string $name): array
{
    global $db;
    $db->prepare('INSERT INTO users (email, name, pass, lang, created, verified, utoken) VALUES (?, ?, ?, ?, ?, 1, ?)')
        ->execute([strtolower($name) . bin2hex(random_bytes(3)) . '@test.local', $name, '', 'fr', time(), bin2hex(random_bytes(8))]);
    $uid = (int) $db->lastInsertId();
    $raw = bin2hex(random_bytes(24));
    $csrf = bin2hex(random_bytes(16));
    $db->prepare('INSERT INTO sessions (hash, uid, csrf, exp) VALUES (?, ?, ?, ?)')->execute([hash('sha256', $raw), $uid, $csrf, time() + 86400]);
    return ['id' => $uid, 'token' => $raw, 'csrf' => $csrf, 'name' => $name];
}
function req(?array $who, string $action, ?array $body = null, array $query = []): array
{
    global $API;
    $ch = curl_init($API . '?' . http_build_query(['action' => $action] + $query));
    $h = ['X-Impact-App: 1', 'X-Requested-With: impact'];
    if ($who) { $h[] = 'X-Impact-Token: ' . $who['token']; $h[] = 'X-CSRF: ' . $who['csrf']; }
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code, 'raw' => $raw] + (is_array($j) ? $j : ['error' => 'not_json']);
}
function social(string $name): array
{
    $a = account($name);
    req($a, 'social_profile', ['social_ok' => true, 'avatar' => 'a2', 'birth_date' => '1990-05-14']);
    return $a;
}

/* ------------------------------------------------ M2 : groupes thématiques My Impact */
$q = call('questions');
check(($q['ok'] ?? false) === true && count($q['items'] ?? []) === 1000, 'questions : les 1000 expériences, inchangées');
$groups = $q['groups'] ?? [];
check(count($groups) >= 8, 'questions : groupes servis (' . count($groups) . ')');
$ords = array_column($groups, 'ord');
$sorted = $ords; sort($sorted);
check($ords === $sorted, 'groupes dans leur ordre de progression');
$cover = array_fill(1, 1000, 0);
foreach ($groups as $g) {
    check(($g['name']['fr'] ?? '') !== '' && ($g['name']['ar'] ?? '') !== '' && ($g['name']['en'] ?? '') !== '', "groupe {$g['key']} nommé en fr, ar, en");
    foreach ($g['ranges'] as [$a, $b]) for ($i = $a; $i <= $b; $i++) $cover[$i]++;
}
check(count(array_filter($cover, fn($n) => $n !== 1)) === 0, 'chaque expérience appartient à un seul groupe');
check(in_array(4, $q['sensitive_ids'] ?? [], true) && ($q['fallback_group'] ?? '') === 'autres', 'questions sensibles et groupe de repli servis');
// Copie Android identique à la source serveur (même fichier, sinon l'ordre de progression diverge).
$android = getenv('IMPACT_ANDROID_DIR') ?: '';
if ($android !== '' && is_file("$android/app/src/main/assets/question_groups.json")) {
    check(file_get_contents("$android/app/src/main/assets/question_groups.json") === file_get_contents("$DIR/public_html/impact/lib/data/question-groups.json"), 'copie Android des groupes identique au serveur');
}

// Fonctions serveur (même code que l'API, base de test).
require "$DIR/public_html/impact/lib/bootstrap.php";
check(question_group_key(130) === 'sante' && question_sensitive(130), 'santé : groupe sensible');
check(question_sensitive(4) && !question_sensitive(1), 'liste fine des expériences sensibles');
check(question_group_key(1500) === 'autres', 'expérience ajoutée par l\'admin : groupe de repli');


/* ------------------------------------------------ M3 : Do You Know Me? simplifié */
req(null, 'me');
$H = social('Hote'); $A = social('Amina'); $B = social('Bilal'); $X = social('Externe');
$c = req($H, 'circle_create', ['name' => 'Famille'])['circle'] ?? [];
$cid = (int) ($c['id'] ?? 0);
check($cid > 0 && ($c['themes'] ?? null) === [], 'cercle : tous les thèmes autorisés par défaut');
foreach ([$A, $B] as $who) req($who, 'circle_join', ['code' => $c['invite']]);
$th = req($H, 'play_themes', null, ['lang' => 'ar']);
check(count($th['themes'] ?? []) === 10 && ($th['themes'][0]['name'] ?? '') === 'اليوميات', 'thèmes traduits (10)');
$r = req($A, 'circle_themes_set', ['id' => $cid, 'themes' => ['daily']]);
check($r['code'] === 403, 'thèmes du cercle : réservés au propriétaire');
$r = req($H, 'circle_themes_set', ['id' => $cid, 'themes' => ['daily', 'travel', 'inconnu']]);
check(($r['circle']['themes'] ?? null) === ['daily', 'travel'], 'thèmes enregistrés au niveau du cercle (inconnu ignoré)');
$s = req($H, 'play_suggest', ['circle_id' => $cid, 'lang' => 'fr']);
$items = $s['items'] ?? [];
check(count($items) === 5 && (int) ($s['available'] ?? 0) === 10, '5 questions proposées parmi les thèmes autorisés (stock 10)');
check(!array_filter($items, fn($i) => !in_array($i['theme'], ['daily', 'travel'], true)), 'seulement les thèmes autorisés du cercle');
check(!str_contains($s['raw'], '"correct"'), 'suggestion : aucune « bonne réponse » côté serveur');
$one = req($H, 'play_suggest', ['circle_id' => $cid, 'count' => 1, 'exclude' => array_column($items, 'stable_id')]);
check(count($one['items'] ?? []) === 1 && !in_array($one['items'][0]['stable_id'], array_column($items, 'stable_id'), true), 'remplacer une question : une autre, jamais une déjà proposée');
check(req($A, 'play_suggest', ['circle_id' => $cid])['code'] === 403, 'suggestion pour un cercle : propriétaire ou modérateur seulement');

// Quick : le créateur répond (première option), publie ; les participants jouent sans attendre personne.
$answers = [];
foreach ($items as $i) $answers[$i['stable_id']] = $i['options'][0]['id'];
$q = req($H, 'play_create', ['kind' => 'quick', 'circle_id' => $cid, 'answers' => $answers, 'lang' => 'fr', 'title' => 'Me connais-tu ?']);
$code = $q['game']['code'] ?? '';
check(($q['game']['status'] ?? '') === 'QUICK' && ($q['game']['kind'] ?? '') === 'quick', 'Quick publié tout de suite, sans rendez-vous');
$view = req($A, 'play_quick', null, ['code' => $code])['quick'] ?? [];
check(count($view['questions'] ?? []) === 5 && array_key_exists('correct', $view['questions'][0]) && $view['questions'][0]['correct'] === null && $view['board'] === null, 'Quick : bonnes réponses et classement cachés avant soumission');
check(req($X, 'play_quick', null, ['code' => $code])['code'] === 404, 'Quick d\'un cercle : invisible hors du cercle');
$hv = req($H, 'play_quick', null, ['code' => $code])['quick'] ?? [];
$correct = array_map(fn($x) => $x['correct'], $hv['questions'] ?? []);
check(count(array_filter($correct, 'is_int')) === 5, 'le créateur voit ses réponses de référence');
// Les questions et réponses sont figées à la publication : identiques pour tous.
check(array_column($view['questions'], 'prompt') === array_column(req($B, 'play_quick', null, ['code' => $code])['quick']['questions'] ?? [], 'prompt'), 'mêmes questions pour tous les participants');
$wrong = array_map(fn($c, $q) => ($c + 1) % count($q['options']), $correct, $hv['questions']);
$ra = req($A, 'play_quick_submit', ['code' => $code, 'choices' => $correct, 'ms' => 9000])['quick'] ?? [];
check(($ra['me']['good'] ?? -1) === 5 && ($ra['me']['rank'] ?? 0) === 1 && is_int($ra['questions'][0]['correct'] ?? null), 'Quick : résultat individuel et réponses après soumission');
$mixed = $correct; $mixed[0] = $wrong[0];
$rb = req($B, 'play_quick_submit', ['code' => $code, 'choices' => $mixed, 'ms' => 4000])['quick'] ?? [];
check(($rb['me']['good'] ?? -1) === 4 && ($rb['me']['rank'] ?? 0) === 2 && count($rb['board'] ?? []) === 2, 'classement selon les bonnes réponses (puis le temps)');
check(req($A, 'play_quick_submit', ['code' => $code, 'choices' => $correct])['code'] === 409, 'une seule participation par personne');
check(req($H, 'play_quick_submit', ['code' => $code, 'choices' => $correct])['code'] === 409, 'le créateur ne joue pas à son propre défi');
check(req($A, 'play_join', ['code' => $code])['error'] === 'quick', 'play_join renvoie vers le parcours Quick');

// Sans répétition dans le cercle ; stock épuisé = erreur explicite, jamais de réutilisation silencieuse.
$s2 = req($H, 'play_suggest', ['circle_id' => $cid]);
check((int) ($s2['available'] ?? 0) === 5 && !array_intersect(array_column($s2['items'] ?? [], 'stable_id'), array_keys($answers)), 'questions déjà utilisées dans le cercle : plus proposées');
$r = req($H, 'play_create', ['kind' => 'quick', 'circle_id' => $cid, 'answers' => $answers]);
check($r['code'] === 400 && str_starts_with((string) array_key_first($r['fields'] ?? []), 'answers.'), 'republier des questions déjà utilisées : refusé');
$ans2 = [];
foreach ($s2['items'] as $i) $ans2[$i['stable_id']] = $i['options'][1]['id'];
// Live sans date : salle d'attente, l'organisateur démarre quand les joueurs sont prêts.
$l = req($H, 'play_create', ['kind' => 'live', 'circle_id' => $cid, 'answers' => $ans2]);
$lg = $l['game'] ?? [];
check(($lg['status'] ?? '') === 'LOBBY' && ($lg['can_start'] ?? false) === true, 'Live sans date : salle d\'attente ouverte, démarrage par l\'organisateur');
$s3 = req($H, 'play_suggest', ['circle_id' => $cid]);
check($s3['code'] === 409 && ($s3['error'] ?? '') === 'stock' && (int) ($s3['available'] ?? -1) === 0, 'stock insuffisant : erreur « stock » explicite');
check(req($H, 'play_start', ['id' => $lg['id']])['error'] === 'nobody', 'démarrer sans joueur : refusé');
req($A, 'play_join', ['code' => $lg['code']]);
req($B, 'play_join', ['code' => $lg['code']]);
$st = req($H, 'play_start', ['id' => $lg['id']])['state'] ?? [];
check(($st['status'] ?? '') === 'QUESTION_READING' && (int) ($st['ord'] ?? 0) === 1 && ($st['counts']['qualified'] ?? 0) === 2, 'Live démarré : manche 1, joueurs qualifiés (moteur existant)');
check(req($A, 'play_start', ['id' => $lg['id']])['code'] === 404, 'seul l\'organisateur démarre');
// Hors cercle, l'hôte a sa propre réserve (autres thèmes, tous autorisés).
check((int) (req($H, 'play_suggest', [])['available'] ?? 0) === 50, 'hors cercle : réserve propre à l\'hôte');

echo "v230 : $pass ok, " . count($failed) . " échec(s)\n";
exit($failed ? 1 : 0);
