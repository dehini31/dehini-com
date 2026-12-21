<?php
/**
 * Tests unitaires du site dehini.com (fonctions pures, validation, sécurité) et vérification du déploiement
 * de test : php tests/site/unit.php <dossier du faux hébergement>   (lancé par tests/site/run.sh)
 */
declare(strict_types=1);

$dir = $argv[1] ?? '';
if ($dir === '' || !is_dir("$dir/public_html")) { fwrite(STDERR, "Usage : php tests/site/unit.php <dossier>\n"); exit(2); }
require "$dir/public_html/site/lib/app.php";

$pass = 0;
$fail = 0;
function ok(bool $c, string $msg, $extra = null): void
{
    global $pass, $fail;
    if ($c) { $pass++; echo "  ✓ $msg\n"; } else { $fail++; echo "  ✗ $msg" . ($extra !== null ? ' — ' . substr(var_export($extra, true), 0, 300) : '') . "\n"; }
}

echo "\nDéploiement (deploy.sh)\n";
$ht = (string) file_get_contents("$dir/public_html/.htaccess");
ok(substr_count($ht, '# BEGIN dehini.com') === 1 && substr_count($ht, '# END dehini.com') === 1, 'bloc dehini.com présent une seule fois dans le .htaccess racine');
ok(strpos($ht, 'cPanel-generated handler') !== false, 'règles cPanel existantes conservées');
ok(is_file("$dir/public_html/.htaccess.avant-dehini"), 'copie de sécurité du .htaccess d\'origine');
ok(strpos((string) file_get_contents("$dir/public_html/index.html"), 'ancienne page') !== false, 'ancienne index.html conservée (retour arrière possible)');
foreach (['index.php', 'site/lib/app.php', 'site/views/home.php', 'site/assets/site.css', 'site/.htaccess', 'admin/site.php', 'admin/crm.js', 'robots.txt', 'studioma/index.html', 'impact/index.php', '.well-known/.htaccess'] as $f) {
    ok(is_file("$dir/public_html/$f"), "copié : $f");
}
ok(!is_file("$dir/public_html/sitemap.xml"), 'pas de sitemap.xml statique (plan généré par index.php)');
ok(!is_dir("$dir/public_html/tests") && !is_dir("$dir/public_html/docs") && !is_file("$dir/public_html/deploy.sh"), 'ni tests, ni docs, ni script de déploiement dans public_html');
foreach (['DH_DATA_DIR' => "$dir/dehini-data"] as $k => $v) ok(constant($k) === $v, "réglage local lu : $k");

echo "\nDiagnostic : calcul du score\n";
$all = static function (int $v): array { $a = []; foreach (diag_dimensions() as [, , $qs]) foreach ($qs as [$id]) $a[$id] = (string) $v; return $a; };
[$ans, $sc, $g, $miss] = diag_score($all(3));
ok($g === 100 && $miss === 0 && count($sc) === 8, 'toutes les réponses au maximum : 100/100, 8 dimensions', [$g, $miss, count($sc)]);
[, , $g0] = diag_score($all(0));
ok($g0 === 0, 'toutes les réponses au minimum : 0/100');
$part = $all(2);
unset($part['p1'], $part['n2']);
[, , , $miss] = diag_score($part);
ok($miss === 2, 'réponses manquantes comptées', $miss);
$bad = $all(1);
$bad['p1'] = '7';
$bad['p2'] = '1; DROP TABLE';
[, , , $miss] = diag_score($bad);
ok($miss === 2, 'valeurs hors barème refusées', $miss);
$mixed = $all(3);
foreach (['s1', 's2'] as $k) if (isset($mixed[$k])) $mixed[$k] = '0';
[, $sc] = diag_score($mixed);
ok(diag_priorities($sc)[0] === 'site', 'axe prioritaire = dimension la plus faible', diag_priorities($sc));
ok(diag_level(10)[1] === diag_levels()[0][1] && diag_level(100)[1] === diag_levels()[3][1], 'niveaux selon le score');

echo "\nJetons et anti-robots\n";
$t = form_token();
ok(!form_token_ok($t, 3), 'jeton tout neuf refusé (envoi trop rapide)');
ok(form_token_ok($t, 0), 'jeton valide accepté');
ok(!form_token_ok(substr($t, 0, -1) . (substr($t, -1) === 'a' ? 'b' : 'a'), 0), 'jeton modifié refusé');
$old = (string) (time() - 10);
$forged = $old . '.' . str_repeat('0', 24);
ok(!form_token_ok($forged, 0), 'jeton forgé refusé');
$tOld = (time() - 90000) . '.' . substr(hash_hmac('sha256', 'form|' . (time() - 90000), install_salt()), 0, 24);
ok(!form_token_ok($tOld, 0), 'jeton expiré (plus de 24 h) refusé');

echo "\nValidation des saisies\n";
ok(normalize_phone('0540 72 28 38') === '0540722838', 'téléphone algérien normalisé');
ok(normalize_phone('+213 540722838') === '0540722838', 'téléphone +213 normalisé');
ok(normalize_phone('12') === '', 'téléphone invalide refusé');
ok(phone_intl('0540722838') === '213540722838', 'format international pour WhatsApp', phone_intl('0540722838'));
[, $err] = lead_input(['name' => 'A', 'company' => '', 'email' => 'pas-un-email', 'needs' => ['inconnu'], 'contact_pref' => 'whatsapp'], 'contact');
ok(isset($err['name'], $err['company'], $err['email'], $err['sector'], $err['needs'], $err['consent'], $err['phone']), 'demande incomplète : toutes les erreurs signalées', array_keys($err));
[$d, $err] = lead_input(['name' => 'Nadia B.', 'company' => 'Atelier', 'email' => 'Nadia@Exemple.dz', 'sector' => 'industrie', 'needs' => ['strategie-branding', 'x'], 'digital' => ['aucun', 'site'], 'consent' => '1'], 'contact');
ok(!$err && $d['email'] === 'nadia@exemple.dz' && $d['needs'] === ['strategie-branding'] && $d['digital'] === ['aucun'], 'demande valide nettoyée (listes fermées, email en minuscules)', [$err, $d['needs'], $d['digital']]);
foreach ([['gtm_id', 'gtm-abc1234', 'GTM-ABC1234'], ['ga4_id', 'G-12AB34CD', 'G-12AB34CD'], ['meta_pixel_id', '123456789012345', '123456789012345'], ['booking_url', 'https://calendly.com/x', 'https://calendly.com/x']] as [$k, $in, $want]) {
    ok(setting_clean($k, $in) === [$want, ''], "réglage $k accepté");
}
foreach ([['gtm_id', '"><script>'], ['meta_pixel_id', '12ab'], ['booking_url', 'javascript:alert(1)'], ['ga4_id', 'UA-1234']] as [$k, $in]) {
    ok(setting_clean($k, $in)[1] !== '', "réglage $k invalide refusé : $in");
}
ok(local_img('../config.php') === '' && local_img('/uploads/../x.jpg') === '' && local_img('uploads/a1.jpg') === '/uploads/a1.jpg', 'images locales seulement, sans remontée de dossier');
ok(local_pdf('uploads/doc.pdf') === '/uploads/doc.pdf' && local_pdf('https://x.com/a.pdf') === '', 'PDF locaux seulement');
ok(slugify('Visibilité digitale : PME & B2B') === 'visibilite-digitale-pme-b2b', 'adresse d\'article (slug)', slugify('Visibilité digitale : PME & B2B'));

echo "\nArticles : Markdown sûr\n";
$h = markdown("## Titre\n\nTexte **gras** <script>alert(1)</script> [lien](javascript:alert(1)) [ok](https://exemple.com)\n\n- un\n- deux");
ok(strpos($h, '<script>') === false && strpos($h, '&lt;script&gt;') !== false, 'HTML échappé');
ok(strpos($h, 'javascript:') === false, 'lien javascript: neutralisé');
ok(strpos($h, '<a href="https://exemple.com" rel="noopener" target="_blank">ok</a>') !== false, 'lien externe sûr');
ok(strpos($h, '<h2') !== false && strpos($h, '<ul>') !== false && strpos($h, '<strong>gras</strong>') !== false, 'intertitres, listes et gras');

echo "\nContenus : règles éditoriales\n";
$txt = json_encode([cases(), services(), secteurs(), approche(), constats(), situations(), projets(), parcours()], JSON_UNESCAPED_UNICODE);
ok(!preg_match('/témoignage|« [^»]{0,80} » —/u', $txt), 'aucun témoignage inventé');
$sitBad = array_filter(situations(), fn($s) => !isset(lead_needs()[$s['need']]) || ($s['goal'] !== '' && !isset(lead_goals()[$s['goal']])) || ($s['case'] !== '' && !isset(cases()[$s['case']])) || count(situation_help($s)) !== count($s['help']));
ok(!$sitBad, 'situations : besoin, objectif, étude de cas et pistes d\'aide existent tous', array_keys($sitBad));
$projBad = array_diff_key(projets(), cases()) + array_diff_key(cases(), projets());
ok(!$projBad, 'mes projets : un texte par étude de cas, et aucun projet sans étude de cas', array_keys($projBad));
$exBad = array_filter(services(), fn($s) => !isset(projets()[$s['example'] ?? '']) || ($s['need'] ?? '') === '' || ($s['pitch'] ?? '') === '');
ok(!$exBad, 'solutions : besoin, présentation et projet d\'exemple existant pour chaque domaine', array_keys($exBad));
$years = array_column(parcours(), 0);
$desc = $years;
rsort($desc);
ok(count($years) === 6 && $years === array_values(array_unique($years)) && $years === $desc, 'parcours : six étapes, de la plus récente à la plus ancienne', $years);
$noResults = array_filter(cases(), fn($c) => !$c['results'] && $c['results_note'] === '');
ok(!$noResults, 'chaque étude de cas a des résultats vérifiables ou une note qui explique leur absence', array_keys($noResults));
ok(count(array_unique(array_column(cases(), 'type'))) === 3, 'trois natures de travaux distinguées (expérience, projet propre, prestation)');
$posts = db()->query("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn();
ok((int) $posts === 0, 'articles proposés créés en brouillon (rien de publié sans relecture)');

echo "\n" . ($fail ? "ÉCHEC : $fail test(s) en échec, $pass réussi(s)\n" : "OK : $pass tests unitaires réussis\n");
exit($fail ? 1 : 0);
