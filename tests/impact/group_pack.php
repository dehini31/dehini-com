<?php
/**
 * Pack collectif « Do You Know Me? » construit depuis la bibliothèque (docs/impact-2.2.0-spec.md § 6,
 * incrément 4) : play_draft_from_pack gèle le texte et les options d'un pack publié, avec la vraie
 * réponse de l'hôte, dans le même games.draft que la saisie manuelle (aucun changement à draft_clean/
 * draft_errors/play_publish/le moteur de partie). Couvre aussi, dans ce contexte, les trois points
 * demandés : lecture de la bibliothèque avec le drapeau activé, réimport après modification
 * administrative, préservation des versions historiques (déjà couverts en général par library.php ;
 * ici spécifiquement pour les brouillons déjà remplis/publiés depuis un pack).
 * Lancé par run.sh, derrière le second serveur (drapeau activé, même base, dossier public_html2 partagé
 * avec library.php/duo.php/ourimpact.php).
 *   php tests/impact/group_pack.php <url de api.php> <chemin de la base de test> <dossier> <port>
 */
declare(strict_types=1);

[$_, $API, $DBP, $DIR, $PORT] = $argv + [null, null, null, null, null];
if (!$API || !$DBP || !is_file($DBP) || !$DIR || !$PORT) {
    fwrite(STDERR, "usage : group_pack.php <api> <base> <dossier> <port>\n");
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

/** Compte de test + session d'application (jeton et CSRF connus), comme tests/impact/play.php. */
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

/* --------------------------------------------------------- disponibilité par défaut (serveur principal) */

function req1(?array $who, string $action, ?array $body = null, array $query = []): array
{
    global $API;
    $ch = curl_init($API . '?' . http_build_query(['action' => $action] + $query));
    $h = ['X-Requested-With: impact'];
    if ($who) { $h[] = 'X-Impact-Token: ' . $who['token']; $h[] = 'X-CSRF: ' . $who['csrf']; }
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code] + (is_array($j) ? $j : ['error' => 'not_json']);
}

$seed = account('Seed', 'seed-pack@example.test');
$r = req1($seed, 'play_draft_from_pack', ['pack_id' => 1, 'correct' => []]);
check($r['code'] === 404 && ($r['error'] ?? '') === 'disabled', 'play_draft_from_pack : désactivé par défaut (IMPACT_BETWEEN_US_ENABLED)');

/* ------------------------------------------------------------- second serveur, drapeau activé (partagé
 * avec library.php/duo.php/ourimpact.php : réutilise public_html2 s'il existe déjà sur ce port). */

$PORT2 = (int) $PORT + 1;
$ROOT2 = "$DIR/public_html2";
if (!is_dir("$ROOT2/impact")) {
    mkdir($ROOT2, 0777, true);
    foreach (scandir("$DIR/public_html") as $e) {
        if ($e === '.' || $e === '..') continue;
        $src = "$DIR/public_html/$e";
        is_dir($src) ? copyDir($src, "$ROOT2/$e") : copy($src, "$ROOT2/$e");
    }
    file_put_contents("$ROOT2/impact/config.php", "<?php\ndefine('IMPACT_DB_PATH', " . var_export($DBP, true) . ");\n"
        . "define('IMPACT_SITE_URL', 'http://127.0.0.1:$PORT2/impact/');\ndefine('IMPACT_BETWEEN_US_ENABLED', true);\n");
}
function copyDir(string $src, string $dst): void
{
    mkdir($dst, 0777, true);
    foreach (scandir($src) as $e) {
        if ($e === '.' || $e === '..') continue;
        is_dir("$src/$e") ? copyDir("$src/$e", "$dst/$e") : copy("$src/$e", "$dst/$e");
    }
}
$cmd = sprintf('PHP_CLI_SERVER_WORKERS=2 php -S 127.0.0.1:%d -t %s > %s 2>&1 & echo $!', $PORT2, escapeshellarg($ROOT2), escapeshellarg(sys_get_temp_dir() . "/pack-srv2-$PORT2.log"));
$pid2 = (int) trim((string) shell_exec($cmd));
// Arrête ce serveur même si le test plante en cours de route (sinon il garde le port et fausse le run suivant).
register_shutdown_function(function () use (&$pid2) { if ($pid2) shell_exec('kill ' . (int) $pid2 . ' 2>/dev/null'); });
$API2 = "http://127.0.0.1:$PORT2/impact/api.php";
for ($i = 0; $i < 30; $i++) {
    if (@file_get_contents("$API2?action=me") !== false) break;
    usleep(200000);
}

function req(?array $who, string $action, ?array $body = null, array $query = []): array
{
    global $API2;
    $ch = curl_init($API2 . '?' . http_build_query(['action' => $action] + $query));
    $h = ['X-Requested-With: impact'];
    if ($who) { $h[] = 'X-Impact-Token: ' . $who['token']; $h[] = 'X-CSRF: ' . $who['csrf']; }
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code] + (is_array($j) ? $j : ['error' => 'not_json', 'raw' => $raw]);
}

/** La première option (ord 0) de la dernière version publiée d'un modèle, et son texte fr — pour fournir
 *  la « vraie réponse » de l'hôte et vérifier ensuite qu'elle est bien celle gelée dans le brouillon. */
function firstOption(PDO $db, int $templateId): array
{
    $v = $db->query("SELECT id FROM lib_versions WHERE template_id = $templateId ORDER BY version DESC LIMIT 1")->fetch();
    $o = $db->query("SELECT option_key, text_fr FROM lib_options WHERE version_id = {$v['id']} ORDER BY ord LIMIT 1")->fetch();
    return [(string) $o['option_key'], (string) $o['text_fr']];
}

/* --------------------------------------------------------------------- hôte (consentement + âge adulte) */

$host = account('Hôte', 'host-pack@example.test');
$r = req($host, 'social_profile', ['social_ok' => true, 'birth_date' => '1990-01-01']);
check(!empty($r['ok']), 'social_profile : consentement de l\'hôte');

/* ------------------------------------------------------------------- pack choisi + vraies réponses hôte */

$pack = $db->query("SELECT id, size FROM lib_packs WHERE slug = 'do_you_know_me_group-daily'")->fetch();
check($pack !== false, 'pack de départ do_you_know_me_group-daily trouvé');
$packId = (int) $pack['id'];
$mainTemplates = $db->query("
    SELECT t.id, t.stable_id FROM lib_pack_items pi JOIN lib_templates t ON t.id = pi.template_id
    WHERE pi.pack_id = $packId ORDER BY pi.ord
")->fetchAll();
check(count($mainTemplates) === 5, 'pack do_you_know_me_group-daily : 5 modèles (G01-G05)');

// La vraie réponse de l'hôte est exigée pour les 5 manches ET les réserves tie-break (§ 6) : on la
// fournit ici pour tous les modèles collectifs publiés, quel que soit le pack choisi plus loin.
$allGroupTemplates = $db->query("SELECT id, stable_id FROM lib_templates WHERE mode = 'do_you_know_me_group' AND status = 'published'")->fetchAll();
$correct = [];
$correctText = [];
foreach ($allGroupTemplates as $t) {
    [$key, $text] = firstOption($db, (int) $t['id']);
    $correct[$t['stable_id']] = $key;
    $correctText[$t['stable_id']] = $text;
}

/* ------------------------------------------------------------------------------- création du brouillon */

$starts = (int) (microtime(true) * 1000) + 600000;
$r = req($host, 'play_draft_save', ['draft' => ['title' => 'Collectif — Quotidien', 'starts_at' => $starts]]);
check(!empty($r['ok']), 'play_draft_save : brouillon initial créé');
$gid = (int) $r['id'];

$r = req(null, 'play_draft_from_pack', ['id' => $gid, 'pack_id' => $packId, 'correct' => $correct]);
check($r['code'] === 401, 'play_draft_from_pack : refusé sans connexion');

$badKey = array_key_first($correct);
$bad = $correct;
$bad[$badKey] = 'inexistant';
$r = req($host, 'play_draft_from_pack', ['id' => $gid, 'pack_id' => $packId, 'correct' => $bad]);
check($r['code'] === 400 && isset($r['fields']["correct.$badKey"]), 'play_draft_from_pack : option_key inconnu refusé (champ correct.<stable_id>)');

$r = req($host, 'play_draft_from_pack', ['id' => $gid, 'pack_id' => $packId, 'correct' => $correct, 'lang' => 'fr']);
check($r['code'] === 200 && !empty($r['ok']), 'play_draft_from_pack : brouillon rempli depuis le pack');
$draft = $r['draft'] ?? [];
check(count($draft['questions'] ?? []) === 5, 'play_draft_from_pack : 5 manches');
check(count($draft['ties'] ?? []) === 3, 'play_draft_from_pack : 3 réserves tie-break');
$expectedN = [6, 5, 4, 3, 2];
foreach ($draft['questions'] ?? [] as $i => $q) {
    check(count($q['options']) === $expectedN[$i], 'manche ' . ($i + 1) . " : {$expectedN[$i]} options");
    $sid = $mainTemplates[$i]['stable_id'];
    check(($q['options'][$q['correct']] ?? null) === $correctText[$sid], "manche " . ($i + 1) . " : la vraie réponse de l'hôte est l'option correcte ($sid)");
}
foreach ($draft['ties'] ?? [] as $i => $q) {
    check(count($q['options']) === 4, 'réserve ' . ($i + 1) . ' : 4 options');
}

/* -------------------------------------------------------------------- pack non collectif / dépublié */

$otherPack = (int) $db->query("SELECT id FROM lib_packs WHERE slug = 'how_well_do_you_know_me-5'")->fetchColumn();
$r = req($host, 'play_draft_from_pack', ['id' => $gid, 'pack_id' => $otherPack, 'correct' => []]);
check($r['code'] === 404, "play_draft_from_pack : pack d'un autre mode refusé");

$r = req($host, 'play_draft_from_pack', ['id' => $gid, 'pack_id' => 999999, 'correct' => []]);
check($r['code'] === 404, 'play_draft_from_pack : pack inexistant refusé');

$r = req($host, 'play_draft_from_pack', ['id' => 0, 'pack_id' => $packId, 'correct' => $correct]);
check($r['code'] === 400, 'play_draft_from_pack : brouillon inexistant (id manquant) refusé');

/* ------------------------------------------------------------------ réserve : cycle en fin de banque */

$lastId = (int) $db->query("SELECT id FROM lib_packs WHERE slug = 'do_you_know_me_group-memories-future'")->fetchColumn();
$r = req($host, 'play_draft_save', ['draft' => ['title' => 'Collectif — Souvenirs', 'starts_at' => $starts]]);
$gidLast = (int) $r['id'];
$r = req($host, 'play_draft_from_pack', ['id' => $gidLast, 'pack_id' => $lastId, 'correct' => $correct]);
check($r['code'] === 200 && !empty($r['ok']), 'play_draft_from_pack : pack G46-G50 (dernier) rempli');
$tiePrompts = array_column($r['draft']['ties'] ?? [], 'prompt');
check(count($tiePrompts) === 3, 'play_draft_from_pack : pack G46-G50 a bien 3 réserves (cycle en fin de banque)');
$g01Text = (string) $db->query("
    SELECT text_fr FROM lib_versions WHERE template_id = (SELECT id FROM lib_templates WHERE stable_id = 'G01') ORDER BY version DESC LIMIT 1
")->fetchColumn();
check(in_array($g01Text, $tiePrompts, true), 'play_draft_from_pack : la réserve du pack G46-G50 reprend G01 (cycle de fin de banque)');

/* --------------------------------------------- publication puis modification admin : versions gelées */

$r = req($host, 'play_publish', ['id' => $gid]);
check($r['code'] === 200 && !empty($r['ok']), 'play_publish : partie publiée depuis un brouillon rempli par pack');
$g01TemplateId = (int) $db->query("SELECT id FROM lib_templates WHERE stable_id = 'G01'")->fetchColumn();
$oldText = (string) $db->query("SELECT text_fr FROM lib_versions WHERE template_id = $g01TemplateId ORDER BY version DESC LIMIT 1")->fetchColumn();

// Modification administrative de G01 (nouvelle version, comme le ferait mod_lib_reimport après un ajout
// dans la bibliothèque) : ne doit jamais toucher la manche déjà publiée (préservation des versions
// historiques), seulement les brouillons construits après coup.
$db->prepare('INSERT INTO lib_versions (template_id, version, text_fr, text_ar, text_en, origin, created) VALUES (?, 2, ?, ?, ?, ?, ?)')
    ->execute([$g01TemplateId, 'G01 — reformulé par admin', 'نسخة معدلة', 'Admin revised', 'admin', time()]);
$v2id = (int) $db->lastInsertId();
foreach ($db->query("SELECT option_key, ord, text_fr, text_ar, text_en FROM lib_options WHERE version_id = (SELECT id FROM lib_versions WHERE template_id = $g01TemplateId AND version = 1)") as $o) {
    $db->prepare('INSERT INTO lib_options (version_id, option_key, ord, text_fr, text_ar, text_en) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$v2id, $o['option_key'], $o['ord'], $o['text_fr'], $o['text_ar'], $o['text_en']]);
}

// Réimport admin réel (mod_lib_reimport), comme library.php le fait déjà pour K01 : doit rester un no-op
// idempotent ici (rien de nouveau dans le fichier JSON seedé) et ne jamais toucher la version 2 admin.
$ADMIN_API = preg_replace('#/impact/api\.php$#', '/admin/api.php', $API2);
$ADMIN_JAR = tempnam(sys_get_temp_dir(), 'group-pack-admin-');
function adminReq(string $action, ?array $body = null): array
{
    global $ADMIN_API, $ADMIN_JAR;
    $ch = curl_init($ADMIN_API . '?' . http_build_query(['action' => $action]));
    $h = ['X-Requested-With: impact'];
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20, CURLOPT_COOKIEJAR => $ADMIN_JAR, CURLOPT_COOKIEFILE => $ADMIN_JAR]);
    $raw = (string) curl_exec($ch);
    $j = json_decode($raw, true);
    return is_array($j) ? $j : ['error' => 'not_json', 'raw' => $raw];
}
$login = adminReq('login', ['password' => 'essai-local']);
check(!empty($login['ok']), 'session admin : connexion à /admin/api.php (réimport)');
$ADMIN_CSRF = (string) ($login['csrf'] ?? '');
$ch = curl_init($API2 . '?' . http_build_query(['action' => 'mod_lib_reimport']));
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['X-Requested-With: impact', 'Content-Type: application/json', 'X-CSRF: ' . $ADMIN_CSRF],
    CURLOPT_TIMEOUT => 20, CURLOPT_COOKIEFILE => $ADMIN_JAR, CURLOPT_COOKIEJAR => $ADMIN_JAR, CURLOPT_POST => true, CURLOPT_POSTFIELDS => '{}',
]);
$reimport = json_decode((string) curl_exec($ch), true);
check(!empty($reimport['ok']) && ($reimport['stats']['templates'] ?? -1) === 0, 'mod_lib_reimport : no-op après la modification administrative de G01 (déjà couvert en détail par library.php)');
$v2StillText = (string) $db->query("SELECT text_fr FROM lib_versions WHERE template_id = $g01TemplateId AND version = 2")->fetchColumn();
check($v2StillText === 'G01 — reformulé par admin', 'mod_lib_reimport : la version 2 (admin) de G01 survit au réimport');

$gameQuestionText = (string) $db->query("SELECT prompt FROM game_questions WHERE game_id = $gid AND ord = 1")->fetchColumn();
check($gameQuestionText === $oldText, 'play_publish : la manche publiée garde le texte figé au moment du brouillon');

$r = req($host, 'play_draft_save', ['draft' => ['title' => 'Collectif — Quotidien (2)', 'starts_at' => $starts]]);
$gid2 = (int) $r['id'];
$r = req($host, 'play_draft_from_pack', ['id' => $gid2, 'pack_id' => $packId, 'correct' => $correct]);
$newPrompt = (string) ($r['draft']['questions'][0]['prompt'] ?? '');
check($r['code'] === 200 && $newPrompt === 'G01 — reformulé par admin', 'play_draft_from_pack : un nouveau brouillon lit la dernière version (modification administrative)');
check($gameQuestionText !== $newPrompt, 'préservation des versions historiques : la manche déjà publiée n\'a pas changé après la modification admin');

if ($pid2) { shell_exec("kill $pid2 2>/dev/null"); }

echo "\n$pass vérifications réussies, " . count($failed) . " en échec\n";
exit($failed ? 1 : 0);
