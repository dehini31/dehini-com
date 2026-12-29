/*
 * Premiers pas guidés (module 04 « Goal-based onboarding » = M8 du programme : studioma/lib/onboarding.php,
 * assets/onboarding.js), sur le faux hébergement de run.sh avec SIMPLE=1 :
 *   schéma v18 ; nouveau compte conduit aux premiers pas, compte existant jamais ; objectifs et modèles recommandés
 *   (tous dans la bibliothèque partagée, catégorie facultative) ; avancement enregistré, reprise, passage puis reprise ;
 *   création du premier projet et de son Studio par le système de modèles (nom sans {{…}}, quelques cartes d'exemple,
 *   Mode Simple pour la personne, compatible avec le Mode Avancé) ; demande rejouée et envois simultanés : un seul projet ;
 *   premières actions (seulement celles que le serveur accepte, formule comprise) ; fin et passage ; mesures d'activation
 *   (première carte, première action utile ; clés et dates seulement, entonnoir de l'administration sans contenu) ;
 *   conseils un à la fois ; assistant de nouveau projet pour les comptes existants (aucune préférence changée) ;
 *   entreprise ; formule appliquée (rien de créé) ; conditions d'utilisation ; suppression du compte.
 *   Navigateur : inscription → 3 étapes → « Create an idea » → idée ajoutée ; reprise après rechargement, bannière de
 *   l'accueil ; passage ; compte existant → assistant ; téléphone, droite à gauche, aucune erreur ni violation de CSP.
 *   node tests/studioma/onboarding.js <adresse> <dossier>
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const [ORIGIN, DIR] = process.argv.slice(2);
const API = ORIGIN + '/studioma/api.php';
const A = ORIGIN + '/studioma/app/';
const DB = path.join(DIR, 'studioma-data', 'studioma.sqlite');
const CFG = path.join(DIR, 'public_html', 'studioma', 'config.php');
let failed = 0;
const ok = (cond, label, extra) => { if (cond) console.log('  ✓ ' + label); else { failed++; console.log('  ✗ ' + label + (extra !== undefined ? ' → ' + JSON.stringify(extra).slice(0, 700) : '')); } };
const step = (t) => console.log('\n' + t);
const sql = (q) => execFileSync('php', ['-r', '$p = new PDO("sqlite:" . $argv[1]); $p->exec($argv[2]);', DB, q]);
const one = (q) => JSON.parse(execFileSync('php', ['-r', '$p = new PDO("sqlite:" . $argv[1]); echo json_encode($p->query($argv[2])->fetchColumn());', DB, q]).toString());
const all = (q) => JSON.parse(execFileSync('php', ['-r', '$p = new PDO("sqlite:" . $argv[1]); echo json_encode($p->query($argv[2])->fetchAll(PDO::FETCH_ASSOC));', DB, q]).toString());
const until = async (fn, ms = 15000) => { const end = Date.now() + ms; while (Date.now() < end) { if (await fn()) return true; await new Promise((r) => setTimeout(r, 300)); } return false; };

class Client {
  constructor() { this.jar = {}; this.csrf = ''; }
  cookies() { return Object.entries(this.jar).map(([k, v]) => k + '=' + v).join('; '); }
  keep(res) { (res.headers.getSetCookie ? res.headers.getSetCookie() : []).forEach((c) => { const [k, ...v] = c.split(';')[0].split('='); if (v.join('=')) this.jar[k] = v.join('='); else delete this.jar[k]; }); }
  async call(action, body, params) {
    const url = new URL(API);
    url.searchParams.set('action', action);
    Object.entries(params || {}).forEach(([k, v]) => url.searchParams.set(k, v));
    const init = { headers: this.cookies() ? { Cookie: this.cookies() } : {} };
    if (body !== undefined) Object.assign(init, { method: 'POST', body: JSON.stringify(body) }), Object.assign(init.headers, { 'Content-Type': 'application/json', 'X-Requested-With': 'studioma', 'X-CSRF': this.csrf });
    const res = await fetch(url, init);
    this.keep(res);
    const d = await res.json().catch(() => ({ error: 'not-json' }));
    d.status = res.status;
    if (d.csrf) this.csrf = d.csrf;
    return d;
  }
  get(a, p) { return this.call(a, undefined, p); }
  post(a, b) { return this.call(a, b || {}); }
  async adminLogin(password) {
    const res = await fetch(ORIGIN + '/admin/api.php?action=login', { method: 'POST', headers: { 'Content-Type': 'application/json', Cookie: this.cookies() }, body: JSON.stringify({ password }) });
    this.keep(res);
    return res.json();
  }
}
const signup = async (name, email, extra) => {
  const c = new Client();
  await c.post('signup', Object.assign({ name, email, password: 'a-solid-password', accept: true }, extra || {}));
  const me = await c.get('me');
  c.id = me.user.id;
  c.me = me;
  sql('DELETE FROM rate');
  return c;
};
const SINCE = () => +one("SELECT v FROM meta WHERE k = 'onboarding_since'");
const counts = () => ({ projects: one('SELECT COUNT(*) FROM projects'), studios: one('SELECT COUNT(*) FROM studios'), cards: one('SELECT COUNT(*) FROM cards') });
const ob = (uid) => all(`SELECT * FROM onboarding WHERE uid = ${uid}`)[0] || null;
const rid = () => 'wiz-' + Math.random().toString(36).slice(2, 12);
const setConfig = async (name, value, check) => {
  fs.writeFileSync(CFG, fs.readFileSync(CFG, 'utf8').replace(new RegExp(`define\\('${name}', [^)]*\\);`), `define('${name}', ${value});`));
  return until(check);
};

(async () => {
  /* ======================================================================= API */
  step('1. Schéma v18 : migration additive');
  const lina = await signup('Lina Haddad', 'lina@test.example');
  ok(one('PRAGMA user_version') >= 18 && one("SELECT COUNT(*) FROM sqlite_master WHERE name = 'onboarding'") === 1 && SINCE() > 0, 'table onboarding, date de mise en service');
  ok(lina.me.user.setup && lina.me.user.setup.status === 'none' && lina.me.user.setup.eligible === true, 'nouveau compte : premiers pas proposés (me.user.setup)', lina.me.user.setup);

  step('2. Objectifs et modèles recommandés : la bibliothèque partagée');
  let r = await lina.get('onboarding');
  ok(r.status === 200 && r.goals.map((g) => g.key).join() === 'content,clients,team,career,projects', 'cinq objectifs', r.goals);
  ok(r.goals.map((g) => g.label).join('|') === 'Manage my content|Manage my clients|Manage my team|Build my professional career|Organize my projects', 'libellés demandés');
  ok(r.choices.map((t) => t.ref).join() === 'content,social,tasks' && r.choices[0].recommended, 'sans objectif : le flux de contenu historique recommandé');
  ok(Object.keys(r.categories).length === 10 && r.onboarding.status === 'none' && r.onboarding.step === 1 && r.tip === undefined, 'catégories facultatives ; rien de commencé');
  const official = (await lina.get('templates')).official.map((t) => t.ref);
  let allIn = true;
  const firsts = {};
  for (const g of ['', 'content', 'clients', 'team', 'career', 'projects']) {
    for (const c of [''].concat(Object.keys(r.categories))) {
      const x = await lina.get('onboarding', { goal: g, category: c });
      if (!x.choices.length || x.choices.length > 3 || !x.choices.every((t) => official.includes(t.ref)) || !x.choices[0].recommended) allIn = false;
      if (c === '') firsts[g || 'none'] = x.choices[0].ref;
    }
  }
  ok(allIn, 'chaque recommandation (objectif × catégorie) : 1 à 3 modèles, tous officiels');
  ok(JSON.stringify(firsts) === JSON.stringify({ none: 'content', content: 'social', clients: 'approval', team: 'content', career: 'portfolio', projects: 'tasks' }), 'recommandation par objectif', firsts);
  ok((await lina.get('onboarding', { goal: 'content', category: 'ecommerce' })).choices[0].ref === 'ecommerce' && (await lina.get('onboarding', { goal: 'career', category: 'ecommerce' })).choices[0].ref === 'portfolio', 'catégorie : un modèle plus adapté seulement quand il a du sens');
  ok(one(`SELECT COUNT(*) FROM onboarding WHERE uid = ${lina.id}`) === 0, 'lecture seule : rien d\'enregistré');

  step('3. Avancement enregistré, reprise, passage');
  r = await lina.post('onboarding_save', {});
  let row = ob(lina.id);
  ok(r.status === 200 && row.status === 'active' && row.started > 0 && /^ob-[0-9a-f]{24}$/.test(row.request_id), 'commencé : ligne créée avec son identifiant de création', row);
  r = await lina.post('onboarding_save', { goal: 'content', step: 2 });
  row = ob(lina.id);
  ok(row.goal === 'content' && row.goal_at > 0 && row.step === 2 && r.choices[0].ref === 'social', 'objectif choisi : étape 2, modèles du contenu');
  r = await lina.post('onboarding_save', { category: 'ecommerce' });
  ok(r.choices[0].ref === 'ecommerce' && ob(lina.id).category === 'ecommerce', 'catégorie : recommandation mise à jour');
  r = await lina.post('onboarding_save', { template: 'social', draft: { name: 'Atlas Café', studio_name: '', examples: true } });
  row = ob(lina.id);
  ok(row.template === 'social' && row.template_at > 0 && JSON.parse(row.draft).name === 'Atlas Café', 'modèle choisi, brouillon gardé pour reprendre');
  ok([await lina.post('onboarding_save', { goal: 'world_domination' }), await lina.post('onboarding_save', { category: 'mafia' }), await lina.post('onboarding_save', { template: 'p1' })].every((x) => x.status === 400), 'objectif, catégorie ou modèle inconnus : refusés');
  const me2 = await lina.get('me');
  ok(me2.user.setup.status === 'active' && me2.user.setup.step === 2, 'me : reprise à l\'étape 2', me2.user.setup);
  r = await lina.get('onboarding');
  ok(r.onboarding.resume === true && r.onboarding.step === 2 && r.onboarding.draft.name === 'Atlas Café' && r.onboarding.goal === 'content', 'reprise : étape, objectif et brouillon restitués');
  r = await lina.post('onboarding_finish', { skip: true });
  ok(r.status === 200 && ob(lina.id).status === 'skipped' && ob(lina.id).skipped_at > 0 && r.go === '/projects', 'passés : rien de créé, direction Projects');
  r = await lina.post('onboarding_save', { step: 2 });
  ok(ob(lina.id).status === 'active' && ob(lina.id).goal === 'content', 'repris plus tard : même état qu\'avant le passage');

  step('4. Création : système de modèles, Mode Simple, aucun doublon');
  let before = counts();
  r = await lina.post('onboarding_create', { goal: 'content', category: 'ecommerce', template: 'social', name: 'Atlas Café', examples: true, start: '2027-01-04', timezone: 'Europe/Paris' });
  const S1 = r.studio_id, P1 = r.project_id;
  ok(r.status === 200 && S1 > 0 && P1 > 0 && r.reused === false, 'projet et Studio créés', r);
  ok(one(`SELECT name FROM projects WHERE id = ${P1}`) === 'Atlas Café' && one(`SELECT name FROM studios WHERE id = ${S1}`) === 'Social media — Atlas Café' && !/\{\{/.test(one(`SELECT name FROM studios WHERE id = ${S1}`)), 'noms : projet, Studio du modèle avec le nom (aucun {{…}})');
  ok(all(`SELECT text FROM events WHERE studio_id = ${S1} AND card_id = 0`).some((e) => /from the template “Social Media Content Management”/.test(e.text)), 'Studio créé par le système de modèles (historique)');
  const sample = all(`SELECT sample FROM cards WHERE studio_id = ${S1}`);
  ok(sample.length > 0 && sample.length <= 4 && sample.every((c) => c.sample === 1), 'quelques cartes d\'exemple (4 au plus), marquées');
  let b = await lina.get('board', { studio: S1 });
  ok(b.view.mode === 'simple' && b.view.source === 'studio_choice', 'Mode Simple activé pour la personne (son choix pour ce Studio)', b.view);
  row = ob(lina.id);
  ok(row.project_id === P1 && row.studio_id === S1 && row.step === 3 && row.project_at > 0 && row.draft === '{}' && row.card_at === 0, 'avancement : étape 3, brouillon effacé, cartes d\'exemple non comptées comme « première carte »');
  ok(JSON.stringify(r.actions.map((a) => a.key)) === JSON.stringify(['idea', 'plan']) && r.actions[0].url === `studio/${S1}?first=idea` && r.actions[1].url === `studio/${S1}/calendar`, 'premières actions du contenu : idée, planification', r.actions);
  ok(counts().projects === before.projects + 1 && counts().studios === before.studios + 1, 'un projet, un Studio');
  r = await lina.post('onboarding_create', { goal: 'team', template: 'tasks', name: 'Another name' });
  ok(r.status === 200 && r.studio_id === S1 && r.reused === true && counts().projects === before.projects + 1, 'demande rejouée (même autre nom) : le Studio déjà créé, aucun doublon');
  r = await lina.post('onboarding_save', { step: 2, draft: { name: 'Again' } });
  ok(ob(lina.id).step === 3 && r.onboarding.step === 3 && r.onboarding.studio.id === S1, 'après la création, l\'étape 2 ne se rouvre plus');
  // Envois simultanés d'un compte qui n'a rien encore.
  const sami = await signup('Sami Rahal', 'sami@test.example');
  before = counts();
  const par = await Promise.all([0, 1, 2].map(() => sami.post('onboarding_create', { goal: 'projects', template: 'tasks', name: 'Sami Studio' })));
  ok(par.every((x) => x.status === 200) && new Set(par.map((x) => x.studio_id)).size === 1 && counts().projects === before.projects + 1 && counts().studios === before.studios + 1, 'trois envois simultanés : un seul projet, un seul Studio', par.map((x) => [x.status, x.studio_id, x.reused]));
  // Modèle dont l'affichage par défaut est Avancé : la personne a quand même le Mode Simple, et peut passer en Avancé.
  const nour = await signup('Nour Saidi', 'nour@test.example');
  r = await nour.post('onboarding_create', { goal: 'clients', template: 'campaign', name: 'Spring Co' });
  b = await nour.get('board', { studio: r.studio_id });
  ok(one(`SELECT view_mode FROM studios WHERE id = ${r.studio_id}`) === 'advanced' && b.view.mode === 'simple', 'modèle « advanced » : Mode Simple pour la personne');
  await nour.post('studio_view_save', { studio: r.studio_id, mode: 'advanced' });
  const b2 = await nour.get('board', { studio: r.studio_id });
  ok(b2.view.mode === 'advanced' && JSON.stringify(b2.cards.map((c) => c.id)) === JSON.stringify(b.cards.map((c) => c.id)) && b2.levels.length === 3, 'Mode Avancé : mêmes cartes, vrais niveaux');
  r = await nour.post('onboarding_create', { template: 'calendar', name: 'x', wizard: true, request_id: rid() });
  ok(all(`SELECT COUNT(*) AS n FROM cards WHERE studio_id = ${r.studio_id}`)[0].n === 4, 'calendrier (9 cartes) : seulement les 4 premières');
  ok([await lina.post('onboarding_create', { template: 'nope', name: 'x' }), await sami.post('onboarding_create', { template: 'social', name: '' })].every((x) => x.status === 400), 'modèle inconnu ou nom vide : refusés');

  step('5. Premières actions et fin des premiers pas');
  r = await lina.post('onboarding_finish', { action: 'approval' });
  ok(r.status === 400, 'action non proposée pour cet objectif : refusée');
  r = await lina.post('onboarding_finish', { action: 'idea' });
  row = ob(lina.id);
  ok(r.status === 200 && r.go === `/studio/${S1}?first=idea` && row.status === 'done' && row.first_action === 'idea' && row.done_at > 0, 'terminé par « Create an idea »', r);
  ok((await lina.get('me')).user.setup.status === 'done' && (await lina.get('me')).user.setup.tips === true && (await lina.get('onboarding')).onboarding.resume === false, 'plus de reprise proposée ; conseils possibles');
  r = await nour.get('onboarding');
  ok(r.onboarding.actions.map((a) => a.key).join() === 'approval,idea' && /\?share=team$/.test(r.onboarding.actions[0].url), 'clients, personne pour approuver : « Request an approval » ouvre Share pour inviter le client', r.onboarding.actions);
  const cli = await signup('Client Person', 'client@test.example');
  const nP = ob(nour.id).project_id;
  await nour.post('invite_create', { project_id: nP, uid: cli.id, role: 'client' });
  await cli.post('invite_accept', { token: one(`SELECT token FROM invites WHERE uid = ${cli.id} AND project_id = ${nP} ORDER BY id DESC LIMIT 1`) });
  sql('DELETE FROM rate');
  r = await nour.get('onboarding');
  ok(/card\/\d+\?part=collab$/.test(r.onboarding.actions[0].url), 'une cliente dans le projet : l\'action ouvre une carte d\'exemple sur la collaboration', r.onboarding.actions);
  const ines = await signup('Ines Career', 'ines@test.example');
  r = await ines.post('onboarding_create', { goal: 'career', template: 'portfolio', name: 'Ines portfolio' });
  ok(r.actions.map((a) => a.key).join() === 'portfolio,idea' && /card\/\d+$/.test(r.actions[0].url), 'carrière : « Start your portfolio project » sur la première carte');
  r = await ines.post('onboarding_finish', { action: 'studio' });
  ok(r.go === '/studio/' + ob(ines.id).studio_id && ob(ines.id).first_action === 'studio', '« Open my Studio » : terminé aussi');

  step('6. Mesures d\'activation : première carte, première action utile');
  const ideas = (await lina.get('board', { studio: S1 })).cols.find((c) => c.stage === 'ideas');
  const myCard = (await lina.post('card_create', { col_id: ideas.id, title: 'First real idea' })).card.id;
  row = ob(lina.id);
  ok(row.card_at > 0 && row.action_at === 0, 'première carte créée par la personne : horodatée');
  const prog = (await lina.get('board', { studio: S1 })).cols.find((c) => c.stage === 'progress');
  await lina.post('card_move', { id: myCard, col_id: prog.id, index: 0 });
  ok(ob(lina.id).action_at > 0, 'carte avancée : première action utile horodatée');
  const t0 = ob(lina.id).action_at;
  await lina.post('card_move', { id: myCard, col_id: ideas.id, index: 0 });
  ok(ob(lina.id).action_at === t0, 'une seule fois');
  ok(ob(sami.id).card_at === 0 && ob(sami.id).action_at === 0, 'sans action de la personne : rien d\'horodaté');

  const kai = await signup('Kai Works', 'kai@test.example');
  r = await kai.post('onboarding_create', { goal: 'projects', template: 'tasks', name: 'Kai board' });
  const kcol = (await kai.get('board', { studio: r.studio_id })).cols.find((c) => c.principal);
  await kai.post('card_create', { col_id: kcol.id, title: 'Work without step 3' });
  ok(ob(kai.id).status === 'done' && ob(kai.id).first_action === 'own' && ob(kai.id).card_at > 0 && (await kai.get('me')).user.setup.status === 'done', 'sans l\'étape 3 : la première carte termine les premiers pas (plus de bannière)');
  const arc = await signup('Arc Hive', 'arc@test.example');
  r = await arc.post('onboarding_create', { goal: 'content', template: 'social', name: 'First try' });
  const firstReq = ob(arc.id).request_id;
  await arc.post('studio_archive', { id: r.studio_id, archived: true });
  ok((await arc.get('onboarding')).onboarding.step === 2, 'Studio des premiers pas archivé : retour à l\'étape 2');
  before = counts();
  const r4 = await arc.post('onboarding_create', { goal: 'content', template: 'social', name: 'Second try' });
  ok(r4.status === 200 && r4.studio_id !== r.studio_id && r4.reused === false && ob(arc.id).request_id !== firstReq && counts().studios === before.studios + 1, 'nouvelle création avec un nouvel identifiant (pas l\'ancien Studio archivé)');
  ok((await arc.post('onboarding_finish', { action: 'studio' })).go === '/studio/' + r4.studio_id, 'et l\'étape 3 mène au nouveau Studio');

  step('7. Conseils : un à la fois, au bon endroit, seulement après des premiers pas terminés');
  r = await lina.get('onboarding', { where: 'studio', studio: S1 });
  ok(r.tip && r.tip.key === 'advanced', 'Studio : après une action, le conseil du Mode Avancé', r.tip);
  ok((await lina.get('onboarding', { where: 'studio', studio: P1 + 999 })).tip === null, 'autre Studio : aucun conseil');
  ok((await sami.get('onboarding', { where: 'studio', studio: ob(sami.id).studio_id })).tip === null, 'premiers pas pas terminés : aucun conseil');
  await nour.post('onboarding_finish', { action: 'idea' });
  r = await nour.get('onboarding', { where: 'studio', studio: ob(nour.id).studio_id });
  ok(r.tip && r.tip.key === 'first_card', 'avant la première carte : « Add your first idea »', r.tip);
  r = await nour.get('onboarding', { where: 'home' });
  ok(r.tip && r.tip.key === 'ai' && /^Optional/.test(r.tip.text), 'accueil, cliente déjà invitée : seulement l\'assistant IA, présenté comme facultatif', r.tip);
  const solo = await signup('Solo Agency', 'solo@test.example');
  await solo.post('onboarding_create', { goal: 'clients', template: 'approval', name: 'Solo client' });
  await solo.post('onboarding_finish', { action: 'idea' });
  r = await solo.get('onboarding', { where: 'home' });
  ok(r.tip && r.tip.key === 'invite' && /client/.test(r.tip.text), 'accueil : inviter le client (objectif clients, seul dans le projet)', r.tip);
  await solo.post('onboarding_tip', { dismiss: 'invite' });
  ok((await solo.get('onboarding', { where: 'home' })).tip === null, 'écarté : il ne revient pas');
  await nour.post('onboarding_tip', { off: true });
  ok((await nour.get('onboarding', { where: 'studio', studio: ob(nour.id).studio_id })).tip === null, '« Hide tips » : plus aucun conseil');

  step('8. Comptes existants : jamais renvoyés, assistant de nouveau projet sans rien changer');
  const old = await signup('Omar Existing', 'omar@test.example');
  sql(`UPDATE users SET created = ${SINCE() - 86400} WHERE id = ${old.id}`);
  const oldMe = await old.get('me');
  ok(oldMe.user.setup.eligible === false && oldMe.user.setup.status === 'none', 'compte d\'avant : pas de premiers pas', oldMe.user.setup);
  const oldSettings = one(`SELECT settings FROM users WHERE id = ${old.id}`);
  const WR = rid();
  before = counts();
  r = await old.post('onboarding_create', { wizard: true, request_id: WR, goal: 'clients', template: 'approval', name: 'New client' });
  ok(r.status === 200 && counts().projects === before.projects + 1 && one(`SELECT COUNT(*) FROM onboarding WHERE uid = ${old.id}`) === 0, 'assistant : projet créé, aucun état de premiers pas');
  ok(one(`SELECT COUNT(*) FROM studio_views WHERE uid = ${old.id}`) === 0 && one(`SELECT settings FROM users WHERE id = ${old.id}`) === oldSettings && (await old.get('board', { studio: r.studio_id })).view.mode === 'advanced', 'aucune préférence changée : le compte existant garde son affichage (Avancé)');
  const r2 = await old.post('onboarding_create', { wizard: true, request_id: WR, goal: 'clients', template: 'approval', name: 'New client' });
  ok(r2.studio_id === r.studio_id && r2.reused === true && counts().projects === before.projects + 1, 'assistant : même identifiant rejoué, aucun doublon');
  ok((await old.post('onboarding_create', { wizard: true, template: 'tasks', name: 'x' })).status === 400, 'assistant sans identifiant : refusé');
  const r3 = await lina.post('onboarding_create', { wizard: true, request_id: rid(), template: 'tasks', name: 'Lina second' });
  ok(r3.status === 200 && r3.studio_id !== S1 && ob(lina.id).studio_id === S1, 'assistant après les premiers pas : un vrai nouveau projet, premiers pas inchangés');

  step('9. Entreprise, droits, formule, conditions d\'utilisation');
  const brand = await signup('Brand Owner', 'brand@test.example', { kind: 'company', company: 'Brand Co' });
  const co = brand.me.companies[0];
  r = await brand.post('onboarding_create', { goal: 'team', template: 'content', name: 'Brand Co', company_id: co.id });
  ok(r.status === 200 && one(`SELECT company_id FROM projects WHERE id = ${r.project_id}`) === co.id, 'compte entreprise : le projet est celui de l\'entreprise');
  before = counts();
  r = await sami.post('onboarding_create', { wizard: true, request_id: rid(), template: 'tasks', name: 'Hijack', company_id: co.id });
  ok(r.status === 403 && JSON.stringify(counts()) === JSON.stringify(before), 'entreprise d\'un autre : refusé, rien de créé');
  await setConfig('STM_PLANS_ENFORCED', 'true', async () => (await sami.post('template_preview', { template: 'tasks' })).preview.plan.length > 0);
  r = await sami.post('onboarding_create', { wizard: true, request_id: rid(), template: 'tasks', name: 'Second on Free' });
  ok(r.status === 402 && r.error === 'plan_limit' && JSON.stringify(counts()) === JSON.stringify(before), 'Free : deuxième projet refusé (402), rien de créé');
  const free = await signup('Free Client', 'freeclient@test.example');
  r = await free.post('onboarding_create', { goal: 'clients', template: 'approval', name: 'Free agency' });
  ok(r.status === 200 && !r.actions.some((a) => a.key === 'approval') && r.actions[0].key === 'idea', 'formule sans validations : « Request an approval » n\'est pas proposé', r.actions);
  ok((await free.post('onboarding_finish', { action: 'approval' })).status === 400, 'et ne peut pas être choisi');
  await setConfig('STM_PLANS_ENFORCED', 'false', async () => (await sami.post('template_preview', { template: 'tasks' })).preview.plan.length === 0);
  const g = await signup('Google New', 'gnew@test.example');
  sql(`UPDATE users SET terms_at = 0 WHERE id = ${g.id}`);
  ok((await g.post('onboarding_save', { goal: 'content' })).error === 'terms' && (await g.get('onboarding')).status === 200 && ob(g.id) === null, 'conditions pas acceptées : lecture possible, rien d\'enregistré');

  step('10. Mesures sans contenu ; suppression du compte');
  const adm = new Client();
  await adm.adminLogin('test-owner-pass');
  r = await adm.get('admin_live');
  const f = r.onboarding;
  ok(f && f.started >= 6 && f.goal >= 4 && f.project >= 6 && f.card >= 1 && f.action >= 1 && f.done >= 3 && f.goals.content >= 1, 'administration : entonnoir des premiers pas', f);
  ok(!JSON.stringify(f).includes('Atlas') && !JSON.stringify(r.onboarding).includes('Café'), 'entonnoir : aucun nom ni contenu');
  const cols = all("SELECT name FROM pragma_table_info('onboarding')").map((c) => c.name);
  ok(!cols.some((c) => /email|title|body|text|note/.test(c)), 'table : clés et dates seulement (plus le brouillon de reprise, effacé après la création)', cols);
  await sami.post('account_delete', { password: 'a-solid-password' });
  ok(ob(sami.id) === null, 'compte supprimé : sa ligne aussi');
  const meta = fs.existsSync(path.join(DIR, 'meta.jsonl')) ? fs.readFileSync(path.join(DIR, 'meta.jsonl'), 'utf8') : '';
  ok(/CreateProject/.test(meta) && /CreateStudio/.test(meta) && !/Atlas Café|Spring Co/.test(meta), 'événements Meta existants (CreateProject, CreateStudio) sans contenu ; aucun nouveau service de suivi');

  /* ================================================================ navigateur */
  const browser = await chromium.launch();
  const desk = { viewport: { width: 1280, height: 900 } };
  const errors = [], csp = [];
  const watch = (p, who) => {
    p.on('pageerror', (e) => errors.push(who + ': ' + e.message));
    p.on('console', (m) => { if (m.type() === 'error' && !/Failed to load resource/.test(m.text())) errors.push(who + ': ' + m.text()); if (/Content Security Policy/.test(m.text())) csp.push(m.text()); });
  };
  const toast = (page, re) => page.waitForFunction((src) => Array.from(document.querySelectorAll('.toast')).some((t) => new RegExp(src, 'i').test(t.textContent)), re.source, { timeout: 8000 }).then(() => true, () => false);

  step('11. Navigateur : inscription → trois étapes → première idée');
  const ctx = await browser.newContext(desk);
  const p = await ctx.newPage();
  watch(p, 'yara');
  await p.goto(A + '#/signup');
  await p.fill('form[data-form="signup"] input[name=name]', 'Yara Bel');
  await p.fill('form[data-form="signup"] input[name=email]', 'yara@test.example');
  await p.fill('form[data-form="signup"] input[name=password]', 'a-solid-password');
  await p.click('form[data-form="signup"] button.btn-primary');
  await p.waitForSelector('form[data-form="ob-goal"]');
  sql('DELETE FROM rate');
  const yid = one("SELECT id FROM users WHERE email = 'yara@test.example'");
  ok(/Welcome, Yara/.test(await p.locator('.welcome-card h1').innerText()) && /What would you like to achieve\?/.test(await p.locator('.welcome-card').innerText()) && await p.locator('.ob-goal').count() === 5, 'étape 1 : la question et les cinq objectifs');
  ok(await until(async () => ob(yid) && ob(yid).started > 0), '« onboarding started » enregistré');
  await p.click('.ob-goal:has-text("Manage my content")');
  await p.click('form[data-form="ob-goal"] button[type=submit]');
  await p.waitForSelector('form[data-form="ob-workspace"]');
  ok(/Social Media Content Management/.test(await p.locator('.ob-tpl:has(input:checked)').innerText()) && await p.locator('.ob-tpl .chip:has-text("Recommended")').count() === 1, 'étape 2 : modèle recommandé coché');
  ok(await p.locator('form[data-form="ob-workspace"] input[required]').count() === 1, 'une seule information obligatoire : le nom');
  await p.locator('.ob-tpl', { hasText: '30-Day Content Calendar' }).locator('[data-act="ob-preview"]').click();
  await p.waitForSelector('.tpl-preview .tpv-level');
  await p.click('.tpl-preview [data-act="tpl-choose"]');
  ok(await until(async () => /30-Day Content Calendar/.test(await p.locator('.ob-tpl:has(input:checked)').innerText())), 'aperçu : « Choose this template » sélectionne le modèle');
  await p.click('.ob-tpl:has-text("Social Media Content Management")');
  await p.fill('form[data-form="ob-workspace"] input[name=name]', 'Sunny Bakery');
  await p.locator('form[data-form="ob-workspace"] input[name=name]').blur();
  ok(await until(async () => ob(yid).template === 'social' && JSON.parse(ob(yid).draft).name === 'Sunny Bakery'), 'avancement enregistré pendant la saisie');
  await p.reload();
  await p.waitForSelector('form[data-form="ob-workspace"]');
  ok(await p.inputValue('form[data-form="ob-workspace"] input[name=name]') === 'Sunny Bakery' && /Social Media/.test(await p.locator('.ob-tpl:has(input:checked)').innerText()), 'rechargement : reprise à l\'étape 2 avec le nom et le modèle');
  // Clavier : les flèches parcourent les modèles sans redessiner le formulaire (focus, saisie et « More options » gardés).
  await p.click('.ob-more summary');
  await p.focus('.ob-tpl input:checked');
  await p.keyboard.press('ArrowDown');
  await p.waitForTimeout(300);
  ok(await p.evaluate(() => document.activeElement && document.activeElement.name === 'template' && document.activeElement.checked && document.activeElement.value !== 'social')
    && await p.locator('.ob-more[open]').count() === 1 && await p.inputValue('form[data-form="ob-workspace"] input[name=name]') === 'Sunny Bakery', 'flèche bas : modèle suivant, focus et « More options » gardés');
  await p.keyboard.press('ArrowUp');
  ok(await until(async () => ob(yid).template === 'social'), 'flèche haut : retour au modèle recommandé, enregistré');
  // Erreur réseau : la demande arrive au serveur mais la réponse se perd ; nouvel essai → un seul projet.
  before = counts();
  await p.route((u) => u.searchParams.get('action') === 'onboarding_create', async (route) => { await route.fetch(); await route.abort(); }, { times: 1 });
  await p.click('form[data-form="ob-workspace"] button[type=submit]');
  await p.waitForSelector('form[data-form="ob-workspace"] [data-error]:not([hidden])');
  ok(/Connection lost/.test(await p.locator('form[data-form="ob-workspace"] [data-error]').innerText()) && await p.inputValue('form[data-form="ob-workspace"] input[name=name]') === 'Sunny Bakery' && counts().projects === before.projects + 1,
    'réponse perdue : erreur affichée, saisie gardée (le serveur avait créé le projet)');
  await p.click('form[data-form="ob-workspace"] button[type=submit]');
  await p.waitForSelector('.ob-action.is-first');
  ok(counts().projects === before.projects + 1 && await toast(p, /already created/), 'nouvel essai : le même espace, aucun doublon');
  ok(/Your workspace is ready/.test(await p.locator('.welcome-card h1').innerText()) && /Create an idea/.test(await p.locator('.ob-action.is-first').innerText()), 'étape 3 : espace prêt, première action recommandée');
  await p.click('.ob-action.is-first');
  await p.waitForSelector('.simple .slane');
  ok(await until(async () => p.evaluate(() => document.activeElement && document.activeElement.id === 's-quick-title')) && await p.locator('.s-quick.is-hint').count() === 1, 'Studio en Mode Simple, le champ « Add an idea… » prêt');
  await p.keyboard.type('Croissant reel');
  await p.keyboard.press('Enter');
  ok(await until(async () => one("SELECT COUNT(*) FROM cards WHERE title = 'Croissant reel'") === 1 && ob(yid).card_at > 0 && ob(yid).status === 'done'), 'première idée ajoutée ; premiers pas terminés, première carte mesurée');
  await p.click('button[data-act="view-mode"][data-mode="advanced"]');
  await p.waitForSelector('.level');
  ok(await p.locator('.level').count() === 3 && /Croissant reel/.test(await p.locator('#studio-body').innerText()), 'Mode Avancé : le même Studio, la même carte');
  await p.goto(A + '#/');
  await p.waitForSelector('.feed-col');
  ok(await p.locator('.ob-resume').count() === 0, 'premiers pas terminés : pas de bannière de reprise');

  step('12. Navigateur : reprise depuis l\'accueil, passage, compte existant');
  const ctx2 = await browser.newContext(desk);
  const q = await ctx2.newPage();
  watch(q, 'zed');
  await q.goto(A + '#/signup');
  await q.fill('form[data-form="signup"] input[name=name]', 'Zed Kamel');
  await q.fill('form[data-form="signup"] input[name=email]', 'zed@test.example');
  await q.fill('form[data-form="signup"] input[name=password]', 'a-solid-password');
  await q.click('form[data-form="signup"] button.btn-primary');
  await q.waitForSelector('form[data-form="ob-goal"]');
  sql('DELETE FROM rate');
  await q.click('.ob-goal:has-text("Manage my clients")');
  await q.click('form[data-form="ob-goal"] button[type=submit]');
  await q.waitForSelector('form[data-form="ob-workspace"]');
  ok(/Client Content Approval/.test(await q.locator('.ob-tpl:has(input:checked)').innerText()), 'clients : approbation client recommandée');
  await q.goto(A + '#/');
  await q.waitForSelector('.ob-resume');
  ok(/step 2 of 3/.test(await q.locator('.ob-resume').innerText()), 'accueil : « Finish setting up your workspace — step 2 of 3 »');
  await q.click('.ob-resume a.btn-primary');
  await q.waitForSelector('form[data-form="ob-workspace"]');
  await q.click('form[data-form="ob-workspace"] [data-act="ob-skip"]');
  await q.waitForURL(/#\/projects/);
  ok(await toast(q, /guided setup/) && ob(one("SELECT id FROM users WHERE email = 'zed@test.example'")).status === 'skipped', 'passés : Projects, état « skipped »');
  ok(await q.locator('a[href="#/setup"]').count() >= 1, 'Projects vide : « Guided setup » proposé');
  await q.goto(A + '#/');
  await q.waitForSelector('.feed-col');
  ok(await q.locator('.ob-resume').count() === 0, 'après le passage : aucune bannière');

  const ctx3 = await browser.newContext(desk);
  await ctx3.request.post(API + '?action=login', { data: { email: 'omar@test.example', password: 'a-solid-password' }, headers: { 'X-Requested-With': 'studioma' } });
  sql('DELETE FROM rate');
  const o = await ctx3.newPage();
  watch(o, 'omar');
  await o.goto(A + '#/welcome');
  await o.waitForSelector('form[data-form="ob-goal"]');
  ok(/#\/setup/.test(o.url()) && /Set up a new project/.test(await o.locator('.welcome-card h1').innerText()) && await o.locator('[data-act="ob-skip"]').count() === 0, 'compte existant : #/welcome devient l\'assistant de nouveau projet');
  await o.goto(A + '#/projects');
  await o.click('[data-act="project-new"]');
  await o.waitForSelector('form[data-form="project-save"]');
  ok(await o.locator('form[data-form="project-save"] a[href="#/setup"]').count() === 1, 'fenêtre « New project » : lien vers l\'assistant');
  await o.click('form[data-form="project-save"] a[href="#/setup"]');
  await o.waitForSelector('form[data-form="ob-goal"]');
  await o.click('.ob-goal:has-text("Organize my projects")');
  await o.click('form[data-form="ob-goal"] button[type=submit]');
  await o.waitForSelector('form[data-form="ob-workspace"]');
  await o.fill('form[data-form="ob-workspace"] input[name=name]', 'Home renovation');
  before = counts();
  await o.route((u) => u.searchParams.get('action') === 'onboarding_create', async (route) => { await route.fetch(); await route.abort(); }, { times: 1 });
  await o.click('form[data-form="ob-workspace"] button[type=submit]');
  await o.waitForSelector('form[data-form="ob-workspace"] [data-error]:not([hidden])');
  await o.click('form[data-form="ob-workspace"] button[type=submit]');
  await o.waitForSelector('.ob-action.is-first');
  ok(counts().projects === before.projects + 1, 'assistant : réponse perdue puis nouvel essai → un seul projet');
  ok(counts().projects === before.projects + 1 && one(`SELECT COUNT(*) FROM onboarding WHERE uid = ${old.id}`) === 0, 'assistant : projet créé, aucun état de premiers pas');
  await o.click('[data-act="ob-finish"][data-action="studio"]');
  await o.waitForSelector('.level');
  ok(await o.locator('.mode-switch [data-mode="advanced"][aria-pressed="true"]').count() === 1, 'compte existant : son affichage (Avancé) n\'a pas changé');

  step('13. Navigateur : téléphone, droite à gauche');
  const phone = await browser.newContext({ viewport: { width: 375, height: 760 }, isMobile: true, hasTouch: true });
  const ph = await phone.newPage();
  watch(ph, 'phone');
  await ph.goto(A + '#/signup');
  await ph.fill('form[data-form="signup"] input[name=name]', 'Pia Phone');
  await ph.fill('form[data-form="signup"] input[name=email]', 'pia@test.example');
  await ph.fill('form[data-form="signup"] input[name=password]', 'a-solid-password');
  await ph.click('form[data-form="signup"] button.btn-primary');
  await ph.waitForSelector('form[data-form="ob-goal"]');
  sql('DELETE FROM rate');
  const overflow = () => ph.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  ok(await overflow() <= 1, 'téléphone 375 px, étape 1 : aucun défilement horizontal');
  await ph.click('.ob-goal:has-text("Build my professional career")');
  await ph.click('form[data-form="ob-goal"] button[type=submit]');
  await ph.waitForSelector('form[data-form="ob-workspace"]');
  ok(await overflow() <= 1, 'étape 2 : aucun défilement horizontal');
  await ph.evaluate(() => { document.documentElement.dir = 'rtl'; });
  ok(await overflow() <= 1, 'droite à gauche : mise en page intacte');
  await ph.evaluate(() => { document.documentElement.dir = 'ltr'; });
  await ph.fill('form[data-form="ob-workspace"] input[name=name]', 'Pia Studio');
  await ph.click('form[data-form="ob-workspace"] button[type=submit]');
  await ph.waitForSelector('.ob-action.is-first');
  ok(/Start your portfolio project/.test(await ph.locator('.ob-action.is-first').innerText()) && await overflow() <= 1, 'étape 3 sur téléphone : portfolio recommandé');
  await ph.locator('.ob-action.is-first').tap();
  ok(await until(async () => /studio\/\d+\/card\/\d+/.test(ph.url()) && await ph.locator('.drawer-card textarea.cp-title').count() === 1 && await ph.locator('.drawer-card textarea.cp-title').inputValue() === 'Choose the project to showcase'), 'téléphone : la première action s\'ouvre au toucher (carte du portfolio)', ph.url());

  await browser.close();
  ok(errors.length === 0, 'aucune erreur JavaScript', errors);
  ok(csp.length === 0, 'aucune violation de la CSP', csp);
  console.log(failed ? `\n${failed} échec(s)` : '\nTout est vert.');
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
