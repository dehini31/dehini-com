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

echo "v230 : $pass ok, " . count($failed) . " échec(s)\n";
exit($failed ? 1 : 0);
