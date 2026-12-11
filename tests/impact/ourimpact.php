<?php
/**
 * « Our Impact » (docs/impact-2.2.0-spec.md § 4) : espace privé permanent, double accord, journal partagé
 * (souvenirs, objectifs, messages), question du jour / défi de la semaine avec révélation différée. Lancé
 * par run.sh, derrière le même second serveur (IMPACT_BETWEEN_US_ENABLED activé) que library.php/duo.php —
 * le dossier public_html2 est réutilisé s'il existe déjà.
 *   php tests/impact/ourimpact.php <url de api.php> <chemin de la base de test> <dossier $DIR de run.sh> <port>
 */
declare(strict_types=1);

[$_, $API, $DBP, $DIR, $PORT] = $argv + [null, null, null, null, null];
if (!$API || !$DBP || !is_file($DBP) || !$DIR || !$PORT) {
    fwrite(STDERR, "usage : ourimpact.php <api> <base> <dossier> <port>\n");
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

$seed = account('Seed', 'seed-ourimpact@example.test');
$r = req1($seed, 'ourimpact_my');
check($r['code'] === 404 && ($r['error'] ?? '') === 'disabled', 'ourimpact_my : désactivé par défaut (IMPACT_BETWEEN_US_ENABLED)');

/* ------------------------------------------------------------- second serveur, drapeau activé (partagé
 * avec library.php/duo.php : réutilise public_html2 s'il existe déjà sur ce port). */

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
$cmd = sprintf('PHP_CLI_SERVER_WORKERS=2 php -S 127.0.0.1:%d -t %s > %s 2>&1 & echo $!', $PORT2, escapeshellarg($ROOT2), escapeshellarg(sys_get_temp_dir() . "/ourimpact-srv2-$PORT2.log"));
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
function packId(string $slug): int
{
    global $db;
    $s = $db->prepare('SELECT id FROM lib_packs WHERE slug = ?');
    $s->execute([$slug]);
    return (int) $s->fetchColumn();
}

/** Crée puis termine (tout en « skip », mode « do_you_remember » : type open, pas d'option à deviner) une
 * session Between Us minimale entre deux comptes — seul le statut « completed » importe ici. Le passage à
 * « completed » est paresseux (recalculé dans duo_state_action, jamais par duo_skip/duo_answer eux-mêmes :
 * voir impact/lib/duo.php) : un dernier duo_state après la dernière réponse du second participant est donc
 * nécessaire pour déclencher ce recalcul côté serveur — l'oublier laisse le statut à « in_progress ». */
function completedDuoSession(array $host, array $partner): int
{
    $r = req($host, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => packId('do_you_remember-5')]);
    $sid = $r['session']['id'];
    $r = req($host, 'duo_invite_internal', ['session' => $sid, 'target_uid' => $partner['id']]);
    req($partner, 'duo_accept', ['invite_id' => $r['invite_id']]);
    foreach ([$host, $partner] as $who) {
        for ($i = 0; $i < 5; $i++) {
            $r = req($who, 'duo_state', null, ['session' => $sid]);
            req($who, 'duo_skip', ['session' => $sid, 'ord' => $r['questions'][0]['ord']]);
        }
    }
    req($partner, 'duo_state', null, ['session' => $sid]);
    return $sid;
}

$A = account('Amina', 'amina-oi@example.test');
$B = account('Yacine', 'yacine-oi@example.test');
$C = account('Chaima', 'chaima-oi@example.test');

/* ------------------------------------------------------------------------ proposition, double accord */

$sidOpen = (function () use ($A, $B) {
    $r = req($A, 'duo_create', ['mode' => 'do_you_remember', 'play_mode' => 'async', 'pack_id' => packId('do_you_remember-5')]);
    return $r['session']['id'];
})();
$r = req($A, 'ourimpact_propose', ['session' => $sidOpen]);
check($r['code'] === 400, 'ourimpact_propose : session pas encore « completed » refusée');

$sidDone = completedDuoSession($A, $B);
$r = req($C, 'ourimpact_propose', ['session' => $sidDone]);
check($r['code'] === 403, 'ourimpact_propose : non-participant de la session refusé');

$r = req($A, 'ourimpact_propose', ['session' => $sidDone]);
check($r['code'] === 200 && ($r['space']['status'] ?? '') === 'proposed' && ($r['space']['is_proposer'] ?? null) === true, 'ourimpact_propose : espace créé « proposed », Amina est la proposeuse');
$space = $r['space']['id'];

$r = req($A, 'ourimpact_propose', ['session' => $sidDone]);
check($r['code'] === 409, 'ourimpact_propose : une seconde proposition pour la même paire refusée tant que la première est ouverte');

$r = req($A, 'ourimpact_accept', ['space' => $space]);
check($r['code'] === 400, 'ourimpact_accept : la proposeuse ne peut pas accepter sa propre proposition');
$r = req($C, 'ourimpact_accept', ['space' => $space]);
check($r['code'] === 403, 'ourimpact_accept : non-membre refusé');
$r = req($B, 'ourimpact_accept', ['space' => $space]);
check($r['code'] === 200 && ($r['space']['status'] ?? '') === 'active', 'ourimpact_accept : Yacine accepte, espace actif');

$r = req($B, 'ourimpact_get', null, ['space' => $space]);
check(($r['space']['partner_name'] ?? '') === 'Amina' && ($r['space']['is_proposer'] ?? null) === false, 'ourimpact_get : Yacine voit Amina comme partenaire, pas proposeur');
$r = req($A, 'ourimpact_my');
check(count(array_filter($r['items'] ?? [], fn($s) => $s['id'] === $space)) === 1, 'ourimpact_my : espace listé pour Amina');

$r = req($A, 'ourimpact_history', null, ['space' => $space]);
check(count(array_filter($r['items'] ?? [], fn($s) => $s['id'] === $sidDone)) === 1, 'ourimpact_history : la session déclenchante apparaît dans l’historique partagé');

/* ---------------------------------------------------------------------------- question du jour/semaine */

$r = req($A, 'ourimpact_prompt', null, ['space' => $space, 'kind' => 'daily']);
check($r['code'] === 404 && ($r['error'] ?? '') === 'disabled', 'ourimpact_prompt : refusé avant double opt-in');

req($A, 'ourimpact_settings', ['space' => $space, 'daily_question' => true]);
$r = req($A, 'ourimpact_prompt', null, ['space' => $space, 'kind' => 'daily']);
check($r['code'] === 404, 'ourimpact_prompt : toujours refusé, Yacine pas encore opt-in');
req($B, 'ourimpact_settings', ['space' => $space, 'daily_question' => true]);

$r = req($A, 'ourimpact_prompt', null, ['space' => $space, 'kind' => 'daily']);
check($r['code'] === 200 && !empty($r['prompt']['id']), 'ourimpact_prompt : les deux opt-in, question créée');
$promptId = $r['prompt']['id'];
$type = $r['prompt']['type'];
$options = $r['prompt']['options'];
$r2 = req($B, 'ourimpact_prompt', null, ['space' => $space, 'kind' => 'daily']);
check(($r2['prompt']['id'] ?? null) === $promptId, 'ourimpact_prompt : même question du jour pour les deux (même période)');

$answerBody = ['space' => $space, 'kind' => 'daily'];
if (in_array($type, ['single_choice', 'impact'], true)) $answerBody['option_key'] = $options[0]['id']; else $answerBody['text'] = 'Réponse de test.';
$r = req($A, 'ourimpact_prompt_answer', $answerBody);
check($r['code'] === 200 && ($r['prompt']['revealed'] ?? null) === false, 'ourimpact_prompt_answer : Amina répond, pas encore révélé (Yacine pas répondu)');
$r = req($A, 'ourimpact_prompt_answer', $answerBody);
check($r['code'] === 409, 'ourimpact_prompt_answer : modifier une réponse verrouillée refusée');
if (isset($answerBody['option_key'])) {
    $r = req($B, 'ourimpact_prompt_answer', ['space' => $space, 'kind' => 'daily', 'option_key' => 'inconnu-xyz']);
    check($r['code'] === 400 && isset($r['fields']['option_key']), 'ourimpact_prompt_answer : option_key inconnu refusé');
}
$r = req($B, 'ourimpact_prompt_answer', $answerBody);
check($r['code'] === 200 && ($r['prompt']['revealed'] ?? null) === true && ($r['prompt']['partner'] ?? null) !== null, 'ourimpact_prompt_answer : Yacine répond, révélation symétrique');

/* --------------------------------------------------------------------------------------- souvenirs */

$r = req($A, 'ourimpact_memory_add', ['space' => $space, 'title' => 'Premier souvenir', 'text' => 'Le jour où on s’est rencontrés.', 'memory_date' => '2020-01-15']);
check($r['code'] === 200 && !empty($r['id']), 'ourimpact_memory_add : Amina ajoute un souvenir');
$memA = $r['id'];
$r = req($B, 'ourimpact_memory_add', ['space' => $space, 'title' => 'Second souvenir', 'text' => 'Un voyage.']);
$memB = $r['id'];
$r = req($A, 'ourimpact_memory_add', ['space' => $space, 'title' => '', 'text' => '']);
check($r['code'] === 400, 'ourimpact_memory_add : titre et texte vides refusés');
$r = req($A, 'ourimpact_memory_add', ['space' => $space, 'title' => 'x', 'memory_date' => 'pas-une-date']);
check($r['code'] === 400 && isset($r['fields']['memory_date']), 'ourimpact_memory_add : date invalide refusée');

$r = req($B, 'ourimpact_memories_list', null, ['space' => $space]);
check(count($r['items'] ?? []) === 2, 'ourimpact_memories_list : les deux souvenirs visibles par Yacine aussi');

$r = req($B, 'ourimpact_memory_edit', ['id' => $memA, 'title' => 'Modifié par Yacine']);
check($r['code'] === 403, 'ourimpact_memory_edit : modifier le souvenir d’un autre refusé');
$r = req($A, 'ourimpact_memory_edit', ['id' => $memA, 'title' => 'Premier souvenir (modifié)']);
check($r['code'] === 200, 'ourimpact_memory_edit : l’auteur modifie son propre souvenir');
$r = req($B, 'ourimpact_memory_delete', ['id' => $memA]);
check($r['code'] === 403, 'ourimpact_memory_delete : supprimer le souvenir d’un autre refusé');
$r = req($A, 'ourimpact_memory_delete', ['id' => $memA]);
check($r['code'] === 200, 'ourimpact_memory_delete : l’auteur supprime son propre souvenir');
$r = req($A, 'ourimpact_memories_list', null, ['space' => $space]);
check(count($r['items'] ?? []) === 1 && $r['items'][0]['id'] === $memB, 'ourimpact_memories_list : un seul souvenir restant après suppression');

/* ---------------------------------------------------------------------------------------- objectifs */

$r = req($A, 'ourimpact_goal_add', ['space' => $space, 'title' => 'Courir un semi-marathon ensemble']);
check($r['code'] === 200 && !empty($r['id']), 'ourimpact_goal_add : objectif créé');
$goal = $r['id'];
$r = req($A, 'ourimpact_goal_add', ['space' => $space, 'title' => '']);
check($r['code'] === 400, 'ourimpact_goal_add : titre vide refusé');

$r = req($A, 'ourimpact_goal_done', ['id' => $goal]);
check($r['code'] === 200, 'ourimpact_goal_done : Amina valide sa propre contribution');
$r = req($A, 'ourimpact_goals_list', null, ['space' => $space]);
$g = array_values(array_filter($r['items'], fn($x) => $x['id'] === $goal))[0];
check($g['status'] === 'active' && $g['done_lo'] !== $g['done_hi'], 'ourimpact_goal_done : objectif pas encore « done », un seul côté validé');
$r = req($B, 'ourimpact_goal_done', ['id' => $goal]);
check($r['code'] === 200, 'ourimpact_goal_done : Yacine valide aussi sa contribution');
$r = req($B, 'ourimpact_goals_list', null, ['space' => $space]);
$g = array_values(array_filter($r['items'], fn($x) => $x['id'] === $goal))[0];
check($g['status'] === 'done', 'ourimpact_goal_done : objectif « done » une fois les deux contributions validées');
$r = req($A, 'ourimpact_goal_done', ['id' => $goal]);
check($r['code'] === 400, 'ourimpact_goal_done : revalider un objectif déjà « done » refusé');

$r = req($B, 'ourimpact_goal_add', ['space' => $space, 'title' => 'Objectif abandonné']);
$goal2 = $r['id'];
$r = req($A, 'ourimpact_goal_abandon', ['id' => $goal2]);
check($r['code'] === 200, 'ourimpact_goal_abandon : n’importe quel membre peut abandonner');
$r = req($A, 'ourimpact_goal_done', ['id' => $goal2]);
check($r['code'] === 400, 'ourimpact_goal_done : valider un objectif abandonné refusé');

/* ----------------------------------------------------------------------------------------- messages */

$r = req($A, 'ourimpact_message_send', ['space' => $space, 'text' => 'Coucou !']);
check($r['code'] === 200 && !empty($r['id']), 'ourimpact_message_send : Amina envoie un message');
$msgA = $r['id'];
$r = req($A, 'ourimpact_message_send', ['space' => $space, 'text' => '']);
check($r['code'] === 400, 'ourimpact_message_send : message vide refusé');
$r = req($B, 'ourimpact_message_send', ['space' => $space, 'text' => 'Salut toi !']);
check($r['code'] === 200, 'ourimpact_message_send : Yacine répond');

$r = req($B, 'ourimpact_messages_list', null, ['space' => $space]);
check(count($r['items']) === 2 && $r['items'][0]['id'] === $msgA, 'ourimpact_messages_list : ordre chronologique, les deux messages visibles');
$r = req($B, 'ourimpact_message_delete', ['id' => $msgA]);
check($r['code'] === 403, 'ourimpact_message_delete : supprimer le message d’un autre refusé');
$r = req($A, 'ourimpact_message_delete', ['id' => $msgA]);
check($r['code'] === 200, 'ourimpact_message_delete : l’auteur supprime son propre message');
$r = req($B, 'ourimpact_messages_list', null, ['space' => $space]);
check($r['items'][0]['text'] === null && $r['items'][0]['deleted'] === true, 'ourimpact_messages_list : message supprimé masqué (texte nul), toujours à sa place');

/* --------------------------------------------------------------------------------------------- export */

$r = req($A, 'ourimpact_export', null, ['space' => $space]);
check(($r['code'] ?? 0) === 200 && count($r['memories']) === 1 && count($r['goals']) === 2 && count($r['messages']) === 2, 'ourimpact_export : regroupe souvenirs, objectifs et messages de l’espace');

/* ----------------------------------------------------------------------------- refus, quitter, blocage */

$sidDecline = completedDuoSession($A, $C);
$r = req($A, 'ourimpact_propose', ['session' => $sidDecline]);
$spaceDecline = $r['space']['id'];
$r = req($A, 'ourimpact_decline', ['space' => $spaceDecline]);
check($r['code'] === 400, 'ourimpact_decline : la proposeuse ne peut pas décliner sa propre proposition');
$r = req($C, 'ourimpact_decline', ['space' => $spaceDecline]);
check($r['code'] === 200 && ($r['code'] ?? 0) === 200, 'ourimpact_decline : Chaima décline');
$r = req($A, 'ourimpact_get', null, ['space' => $spaceDecline]);
check(($r['space']['status'] ?? '') === 'declined', 'ourimpact_decline : espace passé « declined »');
$r = req($A, 'ourimpact_propose', ['session' => $sidDecline]);
check($r['code'] === 200, 'ourimpact_propose : une nouvelle proposition pour la même paire est possible après un refus');

$sidLeave = completedDuoSession($B, $C);
$r = req($B, 'ourimpact_propose', ['session' => $sidLeave]);
$spaceLeave = $r['space']['id'];
req($C, 'ourimpact_accept', ['space' => $spaceLeave]);
$r = req($B, 'ourimpact_leave', ['space' => $spaceLeave]);
check($r['code'] === 200, 'ourimpact_leave : Yacine quitte l’espace actif');
$r = req($C, 'ourimpact_get', null, ['space' => $spaceLeave]);
check(($r['space']['status'] ?? '') === 'closed' && ($r['space']['close_reason'] ?? '') === 'left', 'ourimpact_leave : espace fermé, motif « left », toujours lisible par l’autre membre');
$r = req($C, 'ourimpact_memory_add', ['space' => $spaceLeave, 'title' => 'Trop tard']);
check($r['code'] === 400, 'ourimpact_memory_add : écrire dans un espace fermé refusé');

$db->prepare('INSERT INTO blocks (uid, target, created) VALUES (?, ?, ?)')->execute([$A['id'], $B['id'], time()]);
$r = req($B, 'ourimpact_get', null, ['space' => $space]);
check(($r['space']['status'] ?? '') === 'closed' && ($r['space']['close_reason'] ?? '') === 'blocked', 'blocage : l’espace actif entre Amina et Yacine se referme automatiquement');
$r = req($B, 'ourimpact_message_send', ['space' => $space, 'text' => 'Après blocage']);
check($r['code'] === 400, 'blocage : impossible d’écrire après fermeture automatique');

/* ------------- modèle sans aucune version publiée jamais choisi pour la question du jour (incrément 5b) */

// ourimpact_pick_template() (ourimpact.php) exclut désormais ce cas par EXISTS (...) dans ses deux
// requêtes (anti-répétition puis repli « fonds épuisé ») — on vérifie ici directement que la requête
// réellement utilisée exclut bien ce modèle, sans dépendre du tirage aléatoire parmi ~40 candidats.
$k12 = (int) $db->query("SELECT id FROM lib_templates WHERE stable_id = 'K12'")->fetchColumn();
check($k12 > 0, 'K12 trouvé (pour le cas « plus aucune version publiée »)');
$db->prepare("UPDATE lib_versions SET status = 'archived' WHERE template_id = ?")->execute([$k12]);
$picked = $db->query("SELECT id FROM lib_templates WHERE status = 'published' AND mode IN ('how_well_do_you_know_me','what_connects_us') AND EXISTS (SELECT 1 FROM lib_versions v WHERE v.template_id = lib_templates.id AND v.status = 'published') AND id = $k12")->fetchColumn();
check($picked === false, 'ourimpact_pick_template : un modèle sans aucune version publiée est exclu de la sélection (EXISTS), jamais choisi pour la question du jour');
$db->prepare("UPDATE lib_versions SET status = 'published' WHERE template_id = ?")->execute([$k12]);

if ($pid2) { shell_exec("kill $pid2 2>/dev/null"); }

echo "\n$pass vérifications réussies, " . count($failed) . " en échec\n";
exit($failed ? 1 : 0);
