<?php
/**
 * « Se connecter avec Google » (action google, site et application Android) : vérification du jeton
 * (signature, émetteur, destinataire, expiration, adresse confirmée, algorithme), anti-rejeu, création
 * de compte, liaison par adresse (compte confirmé, compte jamais confirmé, compte déjà lié à un autre
 * compte Google) et rattachement des réponses données sans compte (device). Aucun appel à Google : une clé
 * RSA de test signe les jetons et ses certificats sont posés dans le cache de la base (meta google_certs).
 * Les réglages touchés (identifiant client, cache des clés) sont remis comme avant à la fin.
 *   php tests/impact/google.php <url de api.php> <chemin de la base de test>
 */
declare(strict_types=1);

[$_, $API, $DBP] = $argv + [null, null, null];
if (!$API || !$DBP || !is_file($DBP)) {
    fwrite(STDERR, "usage : google.php <api> <base>\n");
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

function call(string $action, ?array $body = null, bool $app = true): array
{
    global $API;
    $ch = curl_init($API . '?action=' . $action);
    $h = ['X-Requested-With: impact'];
    if ($app) $h[] = 'X-Impact-App: 1';
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 20]);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $j = json_decode($raw, true);
    return ['code' => $code] + (is_array($j) ? $j : ['error' => 'not_json']);
}

/* ------------------------------------------------------------------ préparation */

$meta = fn (string $k) => ($s = $db->prepare('SELECT v FROM meta WHERE k = ?')) && $s->execute([$k]) ? $s->fetchColumn() : false;
$saved = ['cfg.google_client_id' => $meta('cfg.google_client_id'), 'google_certs' => $meta('google_certs')];
$put = fn (string $k, $v) => $v === false
    ? $db->prepare('DELETE FROM meta WHERE k = ?')->execute([$k])
    : $db->prepare('INSERT OR REPLACE INTO meta (k, v) VALUES (?, ?)')->execute([$k, $v]);

$CID = '123456789012-webclienttest.apps.googleusercontent.com';
$key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
$other = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
// Certificat X.509 auto-signé, au format que publie Google (oauth2/v1/certs : {kid: PEM}).
$cert = openssl_csr_sign(openssl_csr_new(['commonName' => 'test'], $key), null, $key, 1);
openssl_x509_export($cert, $pem);
$put('cfg.google_client_id', $CID);
$put('google_certs', json_encode(['exp' => time() + 3600, 'at' => time(), 'keys' => ['kid-test' => $pem]]));
$db->exec("DELETE FROM rate WHERE k LIKE 'google|%' OR k LIKE 'login|%'");

$b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
function jwt(array $claims, array $over = [], array $head = [], $signer = null): string
{
    global $key, $b64, $CID;
    $now = time();
    $c = array_merge(['iss' => 'https://accounts.google.com', 'aud' => $CID, 'azp' => '123456789012-android.apps.googleusercontent.com',
        'iat' => $now, 'exp' => $now + 3600, 'email_verified' => true, 'jti' => bin2hex(random_bytes(8))], $claims, $over);
    $h = array_merge(['alg' => 'RS256', 'kid' => 'kid-test', 'typ' => 'JWT'], $head);
    $in = $b64(json_encode($h)) . '.' . $b64(json_encode($c));
    openssl_sign($in, $sig, $signer ?? $key, OPENSSL_ALGO_SHA256);
    return $in . '.' . $b64($sig);
}
$user = fn (string $email) => ($s = $db->prepare('SELECT * FROM users WHERE email = ?')) && $s->execute([$email]) ? $s->fetch() : false;

/* ------------------------------------------------------------------ jetons refusés */

$sfx = bin2hex(random_bytes(3));
$base = ['sub' => 'g-new-' . $sfx, 'email' => "nouveau.$sfx@gmail.com", 'given_name' => 'Nora'];
foreach ([
    'mauvais destinataire (aud)'   => jwt($base, ['aud' => '999-autre.apps.googleusercontent.com']),
    'émetteur inconnu (iss)'       => jwt($base, ['iss' => 'https://evil.example']),
    'jeton expiré'                 => jwt($base, ['exp' => time() - 3600, 'iat' => time() - 7200]),
    'adresse non confirmée'        => jwt($base, ['email_verified' => false]),
    'algorithme autre que RS256'   => jwt($base, [], ['alg' => 'HS256']),
    'signature d\'une autre clé'   => jwt($base, [], [], $other),
    'clé inconnue (kid)'           => jwt($base, [], ['kid' => 'kid-absent']),
    'sans sub'                     => jwt(['email' => $base['email']]),
    'jeton tronqué'                => 'abc.def',
] as $what => $tok) {
    $r = call('google', ['credential' => $tok, 'lang' => 'fr', 'opt_daily' => false, 'opt_digest' => false]);
    check($r['code'] === 401 && ($r['error'] ?? '') === 'google_bad', "refusé : $what (reçu {$r['code']} " . ($r['error'] ?? '') . ')');
}
check($user($base['email']) === false, 'aucun compte créé par les jetons refusés');

/* ------------------------------------------------------------------ nouveau compte + anti-rejeu */

$device = bin2hex(random_bytes(16));
$db->prepare('INSERT INTO answers (pid, qid, v, t) VALUES (?, 1, 1, ?)')->execute(['d' . $device, (int) (microtime(true) * 1000)]);
$tok = jwt($base);
$r = call('google', ['credential' => $tok, 'device' => $device, 'stories' => [], 'lang' => 'ar', 'opt_daily' => false, 'opt_digest' => false]);
check(($r['ok'] ?? false) === true && ($r['created'] ?? null) === true, 'nouveau compte Google créé (created = true)');
check(is_string($r['token'] ?? null) && $r['token'] !== '', 'application : jeton de session renvoyé');
check(($r['user']['google'] ?? null) === true && ($r['user']['has_pass'] ?? null) === false, 'compte marqué Google, sans mot de passe');
$u = $user($base['email']);
check($u && $u['google_sub'] === $base['sub'] && (int) $u['verified'] === 1 && $u['lang'] === 'ar', 'compte : sub, adresse confirmée, langue ar');
check($u && (int) $u['opt_daily'] === 0 && (int) $u['opt_digest'] === 0, 'opt_daily / opt_digest à false quand l\'application les envoie à false');
check(isset($r['answers']['1']), 'réponse donnée sans compte (device) rattachée au compte');
$r2 = call('google', ['credential' => $tok, 'lang' => 'fr', 'opt_daily' => false, 'opt_digest' => false]);
check($r2['code'] === 401 && ($r2['error'] ?? '') === 'google_bad', 'rejeu du même jeton refusé');
$r3 = call('google', ['credential' => jwt($base), 'lang' => 'fr', 'opt_daily' => false, 'opt_digest' => false]);
check(($r3['ok'] ?? false) === true && ($r3['created'] ?? null) === false && ($r3['user']['email'] ?? '') === $base['email'] && (int) $db->query("SELECT COUNT(*) FROM users WHERE google_sub = '{$base['sub']}'")->fetchColumn() === 1, 'nouveau jeton, même sub : même compte (created = false)');

/* ------------------------------------------------------------------ liaison par adresse */

// Compte confirmé (mot de passe) : lié, le mot de passe reste valable, la progression est gardée.
$em = "confirme.$sfx@exemple.dz";
$db->prepare("INSERT INTO users (email, name, pass, lang, created, verified, utoken) VALUES (?, 'Amine', ?, 'fr', ?, 1, ?)")
    ->execute([$em, password_hash('motdepasse1', PASSWORD_DEFAULT), time(), bin2hex(random_bytes(8))]);
$uid = (int) $db->lastInsertId();
$db->prepare('INSERT INTO answers (pid, qid, v, t) VALUES (?, 2, 0, ?)')->execute(['u' . $uid, (int) (microtime(true) * 1000)]);
$r = call('google', ['credential' => jwt(['sub' => 'g-conf-' . $sfx, 'email' => $em]), 'lang' => 'fr', 'opt_daily' => false, 'opt_digest' => false]);
check(($r['ok'] ?? false) === true && ($r['created'] ?? null) === false && ($r['user']['email'] ?? '') === $em && (int) $user($em)['id'] === $uid, 'compte confirmé existant : lié, même compte');
check(isset($r['answers']['2']), 'progression du compte existant conservée');
$l = call('login', ['email' => $em, 'password' => 'motdepasse1']);
check(($l['ok'] ?? false) === true, 'compte confirmé lié : le mot de passe fonctionne toujours');

// Déjà lié à un AUTRE compte Google : refusé, le lien existant n'est pas remplacé.
$r = call('google', ['credential' => jwt(['sub' => 'g-intrus-' . $sfx, 'email' => $em]), 'lang' => 'fr', 'opt_daily' => false, 'opt_digest' => false]);
check($r['code'] === 409 && ($r['error'] ?? '') === 'google_link', 'adresse déjà liée à un autre sub : refusé (google_link)');
check($user($em)['google_sub'] === 'g-conf-' . $sfx, 'le sub lié n\'est pas remplacé');

// Compte jamais confirmé, adresse Gmail (Google fait autorité) : lié, mot de passe du tiers retiré, sessions fermées.
$em = "piege.$sfx@gmail.com";
$db->prepare("INSERT INTO users (email, name, pass, lang, created, verified, vtoken, utoken) VALUES (?, 'Intrus', ?, 'fr', ?, 0, ?, ?)")
    ->execute([$em, password_hash('motdepasse2', PASSWORD_DEFAULT), time(), bin2hex(random_bytes(8)), bin2hex(random_bytes(8))]);
$uid = (int) $db->lastInsertId();
$db->prepare('INSERT INTO sessions (hash, uid, csrf, exp) VALUES (?, ?, ?, ?)')->execute([hash('sha256', 'intrus-' . $sfx), $uid, 'x', time() + 86400]);
$r = call('google', ['credential' => jwt(['sub' => 'g-vrai-' . $sfx, 'email' => $em]), 'lang' => 'fr', 'opt_daily' => false, 'opt_digest' => false]);
check(($r['ok'] ?? false) === true && ($r['user']['email'] ?? '') === $em && (int) $user($em)['id'] === $uid, 'compte non confirmé + Gmail : lié au propriétaire de l\'adresse');
$u = $user($em);
check($u['pass'] === '' && (int) $u['verified'] === 1 && $u['vtoken'] === null, 'mot de passe posé par le tiers retiré, adresse confirmée');
$n = $db->prepare('SELECT COUNT(*) FROM sessions WHERE uid = ? AND hash = ?');
$n->execute([$uid, hash('sha256', 'intrus-' . $sfx)]);
$gone = (int) $n->fetchColumn() === 0;
$n->closeCursor(); // sinon la lecture garde un verrou SQLite et bloque les écritures du serveur
check($gone, 'session ouverte par le tiers fermée');
$l = call('login', ['email' => $em, 'password' => 'motdepasse2']);
check($l['code'] === 401 && ($l['error'] ?? '') === 'use_google', "l'ancien mot de passe ne permet plus d'entrer (reçu {$l['code']} " . ($l['error'] ?? '') . ')');

// Compte jamais confirmé, adresse sur laquelle Google ne fait pas autorité : pas de liaison.
$em = "flou.$sfx@exemple.dz";
$db->prepare("INSERT INTO users (email, name, pass, lang, created, verified, utoken) VALUES (?, 'Flou', ?, 'fr', ?, 0, ?)")
    ->execute([$em, password_hash('motdepasse3', PASSWORD_DEFAULT), time(), bin2hex(random_bytes(8))]);
$r = call('google', ['credential' => jwt(['sub' => 'g-flou-' . $sfx, 'email' => $em]), 'lang' => 'fr', 'opt_daily' => false, 'opt_digest' => false]);
check($r['code'] === 409 && ($r['error'] ?? '') === 'google_link', "compte non confirmé hors Gmail/Workspace : refusé (google_link) (reçu {$r['code']} " . ($r['error'] ?? '') . ')');
check($user($em)['google_sub'] === null && $user($em)['pass'] !== '', 'ce compte reste inchangé');
// Même cas, domaine Workspace (claim hd) : lié.
$r = call('google', ['credential' => jwt(['sub' => 'g-ws-' . $sfx, 'email' => $em, 'hd' => 'exemple.dz']), 'lang' => 'fr', 'opt_daily' => false, 'opt_digest' => false]);
check(($r['ok'] ?? false) === true && $user($em)['google_sub'] === 'g-ws-' . $sfx && $user($em)['pass'] === '', 'domaine Workspace (hd) : lié, mot de passe retiré');

/* ------------------------------------------------------------------ fin */

$ttl = $db->query('SELECT COUNT(*) FROM google_seen WHERE exp > ' . (time() + 3000))->fetchColumn();
check((int) $ttl > 0, 'anti-rejeu : empreintes gardées jusqu\'à l\'expiration du jeton');
foreach ($saved as $k => $v) $put($k, $v);
$db->exec("DELETE FROM rate WHERE k LIKE 'google|%' OR k LIKE 'login|%'");

echo "google : $pass ok, " . count($failed) . " échec(s)\n";
exit($failed ? 1 : 0);
