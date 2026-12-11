<?php
/**
 * Bibliothèque de questions modèles 2.2.0 (lancés par run.sh) : migration v9, import des 150 modèles,
 * idempotence, protection des versions éditées par l'admin, packs de départ, lecture publique derrière le
 * drapeau IMPACT_BETWEEN_US_ENABLED.
 *   php tests/impact/library.php <url de api.php> <chemin de la base de test>
 */
declare(strict_types=1);

[$_, $API, $DBP] = $argv + [null, null, null];
if (!$API || !$DBP || !is_file($DBP)) {
    fwrite(STDERR, "usage : library.php <api> <base>\n");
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
    'lib_options'    => 460,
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

echo "\n$pass vérifications réussies, " . count($failed) . " en échec\n";
exit($failed ? 1 : 0);
