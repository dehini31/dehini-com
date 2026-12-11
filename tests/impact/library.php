<?php
/**
 * Bibliothèque de questions modèles 2.2.0 (lancés par run.sh) : migration v9, import des 150 modèles,
 * idempotence, protection des versions éditées par l'admin, packs de départ, lecture publique derrière le
 * drapeau IMPACT_BETWEEN_US_ENABLED (serveur désactivé puis un second, activé, même base).
 *   php tests/impact/library.php <url de api.php> <chemin de la base de test> <dossier $DIR de run.sh> <port>
 */
declare(strict_types=1);

[$_, $API, $DBP, $DIR, $PORT] = $argv + [null, null, null, null, null];
if (!$API || !$DBP || !is_file($DBP)) {
    fwrite(STDERR, "usage : library.php <api> <base> [dossier] [port]\n");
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

function req(string $action, array $query = [], ?array $body = null, array $headers = []): array
{
    global $API;
    $ch = curl_init($API . '?' . http_build_query(['action' => $action] + $query));
    $h = array_merge(['X-Requested-With: impact'], $headers);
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

/* ------------------------------------------------------------ migration + import */

check((int) $db->query('PRAGMA user_version')->fetchColumn() >= 9, 'migration : user_version >= 9');
$counts = [
    'lib_templates'  => 150,
    'lib_versions'   => 150,
    'lib_options'    => 536, // 460 (K/C/G) + 76 : les 19 modèles "impact" partagent le catalogue impactOptions (4 chacun)
    'lib_packs'      => 25,
    'lib_pack_items' => 225,
];
foreach ($counts as $table => $expected) {
    $n = (int) $db->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    check($n === $expected, "import : $table = $expected (trouvé $n)");
}
$ids = $db->query('SELECT stable_id FROM lib_templates')->fetchAll(PDO::FETCH_COLUMN);
check(count($ids) === count(array_unique($ids)), 'import : 150 identifiants stables uniques');
foreach (['fr', 'ar', 'en'] as $l) {
    $empty = (int) $db->query("SELECT COUNT(*) FROM lib_versions WHERE text_$l = ''")->fetchColumn();
    check($empty === 0, "import : aucun énoncé vide en $l");
    $empty = (int) $db->query("SELECT COUNT(*) FROM lib_options WHERE text_$l = ''")->fetchColumn();
    check($empty === 0, "import : aucune option vide en $l");
}
$dupOpt = (int) $db->query('SELECT COUNT(*) FROM (SELECT version_id, option_key, COUNT(*) c FROM lib_options GROUP BY version_id, option_key HAVING c > 1)')->fetchColumn();
check($dupOpt === 0, 'import : aucune option dupliquée dans une même question');
foreach (['K' => 4, 'C' => 4, 'G' => 6] as $prefix => $n) {
    $bad = (int) $db->query("
        SELECT COUNT(*) FROM lib_templates t WHERE t.stable_id LIKE '$prefix%'
        AND (SELECT COUNT(*) FROM lib_options o JOIN lib_versions v ON v.id = o.version_id WHERE v.template_id = t.id) != $n
    ")->fetchColumn();
    check($bad === 0, "import : tous les modèles $prefix ont $n options");
}
// Les modèles « impact » (préfixe I, 19 des 20 — le 20e est en texte libre) partagent le catalogue
// impactOptions : 4 options chacun (positive/négative/neutre/mixte), jamais répétées par question.
$badImpact = (int) $db->query("
    SELECT COUNT(*) FROM lib_templates t WHERE t.type = 'impact'
    AND (SELECT COUNT(*) FROM lib_options o JOIN lib_versions v ON v.id = o.version_id WHERE v.template_id = t.id) != 4
")->fetchColumn();
check($badImpact === 0, 'import : tous les modèles de type impact ont les 4 catégories (positive/négative/neutre/mixte)');
$badPacks = (int) $db->query('
    SELECT COUNT(*) FROM lib_packs p WHERE p.size != (SELECT COUNT(*) FROM lib_pack_items WHERE pack_id = p.id)
')->fetchColumn();
check($badPacks === 0, 'import : chaque pack a exactement « size » questions');

/* -------------------------------------------------------------------- idempotence */

$r = req('mod_lib_reimport', [], []); // sans session admin -> refusé
check($r['code'] === 401, 'mod_lib_reimport : refusé sans session admin');

/* ------------------------------------------------------------------- lecture publique */

$r = req('lib_templates', ['mode' => 'how_well_do_you_know_me']);
check($r['code'] === 404 && ($r['error'] ?? '') === 'disabled', 'lib_templates : désactivé par défaut (IMPACT_BETWEEN_US_ENABLED)');

if (!$DIR || !$PORT) {
    echo "\n$pass vérifications réussies, " . count($failed) . " en échec\n";
    exit($failed ? 1 : 0);
}

/* ------------------------------------------------------ session admin (cookie jar réel) */

$ADMIN_API = preg_replace('#/impact/api\.php$#', '/admin/api.php', $API);
$JAR = tempnam(sys_get_temp_dir(), 'lib-admin-');
function adminReq(string $action, ?array $body = null): array
{
    global $ADMIN_API, $JAR;
    $ch = curl_init($ADMIN_API . '?' . http_build_query(['action' => $action]));
    $h = ['X-Requested-With: impact'];
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20, CURLOPT_COOKIEJAR => $JAR, CURLOPT_COOKIEFILE => $JAR]);
    $raw = (string) curl_exec($ch);
    $j = json_decode($raw, true);
    return is_array($j) ? $j : ['error' => 'not_json', 'raw' => $raw];
}
$login = adminReq('login', ['password' => 'essai-local']);
check(!empty($login['ok']), 'session admin : connexion à /admin/api.php');
$CSRF = (string) ($login['csrf'] ?? '');

/** Action admin de l'API Impact (require_admin() exige X-CSRF sur toute écriture, comme pour mod_social_set). */
function adminLibReq(string $action, array $query = []): array
{
    global $API, $JAR, $CSRF;
    $ch = curl_init($API . '?' . http_build_query(['action' => $action] + $query));
    $h = ['X-Requested-With: impact', 'Content-Type: application/json', 'X-CSRF: ' . $CSRF];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20,
        CURLOPT_COOKIEFILE => $JAR, CURLOPT_COOKIEJAR => $JAR, CURLOPT_POST => true, CURLOPT_POSTFIELDS => '{}',
    ]);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code] + (is_array($j) ? $j : ['error' => 'not_json']);
}

/* ----------------------------------- réimport, modification admin, versions historiques */

$r = adminLibReq('mod_lib_reimport');
check($r['code'] === 200 && !empty($r['ok']) && ($r['stats']['templates'] ?? -1) === 0, 'mod_lib_reimport (admin) : rien à importer, déjà à jour');

// Modification admin d'un modèle existant (K01, version 1) : le réimport ne doit jamais y toucher.
$k01 = (int) $db->query("SELECT id FROM lib_templates WHERE stable_id = 'K01'")->fetchColumn();
$db->prepare("UPDATE lib_versions SET text_fr = 'Modifié par admin', origin = 'admin' WHERE template_id = ? AND version = 1")->execute([$k01]);
$r = adminLibReq('mod_lib_reimport');
check($r['code'] === 200 && !empty($r['ok']), 'mod_lib_reimport : réimport après modification administrative accepté');
$after = $db->query("SELECT text_fr, origin FROM lib_versions WHERE template_id = $k01 AND version = 1")->fetch();
check($after['text_fr'] === 'Modifié par admin' && $after['origin'] === 'admin', 'mod_lib_reimport : la modification administrative (K01 v1) survit au réimport');

// L'admin publie une reformulation (K01 version 2) : la version 1 (historique, « seed ») doit rester intacte.
$db->prepare('INSERT INTO lib_versions (template_id, version, text_fr, text_ar, text_en, origin, created) VALUES (?, 2, ?, ?, ?, ?, ?)')
    ->execute([$k01, 'À quel moment suis-je vraiment productif ?', 'نسخة معدلة', 'Revised version', 'admin', time()]);
$v2id = (int) $db->lastInsertId();
// Une version porte ses propres options (ici : reprise à l'identique des options de la v1) ; le réimport
// ne les touche jamais non plus.
foreach ($db->query("SELECT option_key, ord, text_fr, text_ar, text_en FROM lib_options WHERE version_id = (SELECT id FROM lib_versions WHERE template_id = $k01 AND version = 1)") as $o) {
    $db->prepare('INSERT INTO lib_options (version_id, option_key, ord, text_fr, text_ar, text_en) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$v2id, $o['option_key'], $o['ord'], $o['text_fr'], $o['text_ar'], $o['text_en']]);
}
$r = adminLibReq('mod_lib_reimport');
check($r['code'] === 200 && !empty($r['ok']), 'mod_lib_reimport : réimport après ajout d\'une version admin accepté');
$v1 = $db->query("SELECT text_fr, text_ar, text_en, origin FROM lib_versions WHERE template_id = $k01 AND version = 1")->fetch();
check($v1['text_fr'] === 'Modifié par admin' && $v1['origin'] === 'admin', 'mod_lib_reimport : la version 1 (modifiée) reste inchangée après ajout de la v2');
$v2 = $db->query("SELECT text_fr, origin FROM lib_versions WHERE template_id = $k01 AND version = 2")->fetch();
check($v2 && $v2['text_fr'] === 'À quel moment suis-je vraiment productif ?' && $v2['origin'] === 'admin', 'mod_lib_reimport : la version 2 (admin) est bien conservée');
$nVersions = (int) $db->query("SELECT COUNT(*) FROM lib_versions WHERE template_id = $k01")->fetchColumn();
check($nVersions === 2, 'mod_lib_reimport : exactement deux versions pour K01 après coup (aucun doublon, aucune perte)');

/* ---------------------------------------------- lecture avec le drapeau activé (second serveur) */

$PORT2 = (int) $PORT + 1;
$ROOT2 = "$DIR/public_html2";
if (!is_dir("$ROOT2/impact")) {
    mkdir($ROOT2, 0777, true);
    foreach (scandir("$DIR/public_html") as $e) {
        if ($e === '.' || $e === '..') continue;
        $src = "$DIR/public_html/$e";
        is_dir($src) ? copyDir($src, "$ROOT2/$e") : copy($src, "$ROOT2/$e");
    }
}
function copyDir(string $src, string $dst): void
{
    mkdir($dst, 0777, true);
    foreach (scandir($src) as $e) {
        if ($e === '.' || $e === '..') continue;
        is_dir("$src/$e") ? copyDir("$src/$e", "$dst/$e") : copy("$src/$e", "$dst/$e");
    }
}
file_put_contents("$ROOT2/impact/config.php", "<?php\ndefine('IMPACT_DB_PATH', " . var_export($DBP, true) . ");\n"
    . "define('IMPACT_SITE_URL', 'http://127.0.0.1:$PORT2/impact/');\ndefine('IMPACT_BETWEEN_US_ENABLED', true);\n");
$cmd = sprintf('PHP_CLI_SERVER_WORKERS=2 php -S 127.0.0.1:%d -t %s > %s 2>&1 & echo $!', $PORT2, escapeshellarg($ROOT2), escapeshellarg(sys_get_temp_dir() . "/lib-srv2-$PORT2.log"));
$pid2 = (int) trim((string) shell_exec($cmd));
// Arrête ce serveur même si le test plante en cours de route (sinon il garde le port et fausse le run suivant).
register_shutdown_function(function () use (&$pid2) { if ($pid2) shell_exec('kill ' . (int) $pid2 . ' 2>/dev/null'); });
$API2 = "http://127.0.0.1:$PORT2/impact/api.php";
for ($i = 0; $i < 30; $i++) {
    if (@file_get_contents("$API2?action=me") !== false) break;
    usleep(200000);
}
function req2(string $action, array $query = []): array
{
    global $API2;
    $ch = curl_init($API2 . '?' . http_build_query(['action' => $action] + $query));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['X-Requested-With: impact'], CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code] + (is_array($j) ? $j : ['error' => 'not_json']);
}

$r = req2('lib_templates', ['mode' => 'how_well_do_you_know_me', 'lang' => 'fr']);
check($r['code'] === 200 && !empty($r['ok']) && ($r['total'] ?? 0) === 20, 'lib_templates (drapeau activé) : 20 modèles how_well_do_you_know_me');
$k01item = null;
foreach ($r['items'] ?? [] as $it) if (($it['stable_id'] ?? '') === 'K01') $k01item = $it;
check($k01item !== null && $k01item['text'] === 'À quel moment suis-je vraiment productif ?', 'lib_templates : K01 reflète la dernière version (v2, admin), pas la v1 historique');

$r = req2('lib_pack', ['slug' => 'how_well_do_you_know_me-5', 'lang' => 'ar']);
check($r['code'] === 200 && !empty($r['ok']) && count($r['item']['questions'] ?? []) === 5, 'lib_pack (drapeau activé) : 5 questions résolues, langue arabe');
$opt4 = $r['item']['questions'][0]['options'] ?? [];
check(count($opt4) === 4 && ($opt4[0]['text'] ?? '') !== '', 'lib_pack : options résolues et non vides (K01, ar)');

$r = req2('lib_template', ['id' => $k01, 'lang' => 'en']);
check($r['code'] === 200 && ($r['item']['text'] ?? '') === 'Revised version', 'lib_template (en) : dernière version admin résolue dans la langue demandée');

/* ------------------------------ statut de version (incrément 5b, migrate_v13) */

// Une version 3 au statut « draft » (numéro plus élevé que la v2 publiée) ne doit jamais être servie :
// seule la dernière version PUBLIÉE compte, le brouillon reste invisible tant qu'il n'est pas publié.
$db->prepare("INSERT INTO lib_versions (template_id, version, text_fr, text_ar, text_en, origin, status, created) VALUES (?, 3, ?, ?, ?, 'admin', 'draft', ?)")
    ->execute([$k01, 'Brouillon non publié', 'مسودة غير منشورة', 'Unpublished draft, must never appear', time()]);
$r = req2('lib_template', ['id' => $k01, 'lang' => 'en']);
check($r['code'] === 200 && ($r['item']['text'] ?? '') === 'Revised version' && (int) ($r['item']['version'] ?? 0) === 2,
    'lib_template : une v3 au statut draft est ignorée, la dernière version PUBLIÉE (v2) reste servie');
$r = req2('lib_templates', ['mode' => 'how_well_do_you_know_me', 'lang' => 'en']);
$k01item = null;
foreach ($r['items'] ?? [] as $it) if (($it['stable_id'] ?? '') === 'K01') $k01item = $it;
check($k01item !== null && $k01item['text'] === 'Revised version', 'lib_templates : le brouillon v3 n\'apparaît jamais dans la liste publique');
$r = adminLibReq('mod_lib_reimport');
check($r['code'] === 200 && !empty($r['ok']), 'mod_lib_reimport : accepté avec un brouillon en base');
$draft = $db->query("SELECT text_en, status FROM lib_versions WHERE template_id = $k01 AND version = 3")->fetch();
check($draft && $draft['text_en'] === 'Unpublished draft, must never appear' && $draft['status'] === 'draft', 'mod_lib_reimport : le brouillon (v3) traverse le réimport sans être publié ni modifié');

// Un modèle publié dont la SEULE version a depuis été archivée (plus aucune version publiée) ne doit
// jamais apparaître — ni dans la liste, ni par id — plutôt que montrer un texte vide (incrément 5b, revue).
$k02 = (int) $db->query("SELECT id FROM lib_templates WHERE stable_id = 'K02'")->fetchColumn();
check($k02 > 0, 'K02 trouvé (pour le cas « plus aucune version publiée »)');
$db->prepare("UPDATE lib_versions SET status = 'archived' WHERE template_id = ?")->execute([$k02]);
$r = req2('lib_template', ['id' => $k02, 'lang' => 'fr']);
check($r['code'] === 404, 'lib_template : un modèle sans aucune version publiée est introuvable (404), pas un texte vide');
$r = req2('lib_templates', ['mode' => 'how_well_do_you_know_me', 'lang' => 'fr']);
$k02item = null;
foreach ($r['items'] ?? [] as $it) if (($it['stable_id'] ?? '') === 'K02') $k02item = $it;
check($k02item === null, 'lib_templates : un modèle sans aucune version publiée n\'apparaît jamais dans la liste publique');
$db->prepare("UPDATE lib_versions SET status = 'published' WHERE template_id = ?")->execute([$k02]);

if ($pid2) { shell_exec("kill $pid2 2>/dev/null"); }

echo "\n$pass vérifications réussies, " . count($failed) . " en échec\n";
exit($failed ? 1 : 0);
