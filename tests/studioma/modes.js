/*
 * Mode Simple et Mode Avancé d'un Studio (module 01 : studioma/lib/views.php, assets/simple.js), sur le faux hébergement
 * de run.sh avec SIMPLE=1 (réglage de production : les nouveaux comptes arrivent en Mode Simple) :
 *   schéma v15 (migration additive) ; étapes des modèles (Content, Simple board) et affichage par défaut des Studios ;
 *   règle d'affichage échelon par échelon (choix du Studio, défaut du compte, interrupteur coupé, compte existant,
 *   défaut du Studio, nouveau compte) ; le bouton Simple / Advanced ne change ni carte, ni réglage, ni version du tableau,
 *   ni l'affichage des autres ; invités refusés ; seuls les responsables font correspondre les colonnes (validation, Studio
 *   d'un autre, aucune déduction d'après les noms) ; colonnes créées, dupliquées, restaurées : le Studio reste
 *   correspondant ; déplacements avec les mêmes droits ;
 *   navigateur : premiers pas → Mode Simple, ajout rapide, même carte dans les deux modes, étape suivante (relais
 *   automatique et manuel), validation en attente jamais contournée en silence, panneau de la carte, étapes réglées par
 *   un responsable, Studio non correspondant (vraies colonnes), droits (client, collaborateur), Settings, lien d'invité,
 *   téléphone (puces d'étapes, 375 et 320 px), droite à gauche, aucune erreur ni violation de CSP.
 *   node tests/studioma/modes.js <adresse> <dossier>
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
/** OPcache du serveur de test : config.php n'est relu qu'après opcache.revalidate_freq ; on attend que le changement soit visible. */
const until = async (fn, ms = 15000) => { const end = Date.now() + ms; while (Date.now() < end) { if (await fn()) return true; await new Promise((r) => setTimeout(r, 300)); } return false; };

class Client {
  constructor() { this.jar = {}; this.csrf = ''; }
  cookies() { return Object.entries(this.jar).map(([k, v]) => k + '=' + v).join('; '); }
  async call(action, body, params, extra) {
    const url = new URL(API);
    url.searchParams.set('action', action);
    Object.entries(params || {}).forEach(([k, v]) => url.searchParams.set(k, v));
    const init = { headers: Object.assign(this.cookies() ? { Cookie: this.cookies() } : {}, extra || {}) };
    if (body !== undefined) Object.assign(init, { method: 'POST', body: JSON.stringify(body) }), Object.assign(init.headers, { 'Content-Type': 'application/json', 'X-Requested-With': 'studioma', 'X-CSRF': this.csrf });
    const res = await fetch(url, init);
    (res.headers.getSetCookie ? res.headers.getSetCookie() : []).forEach((c) => { const [k, ...v] = c.split(';')[0].split('='); if (v.join('=')) this.jar[k] = v.join('='); else delete this.jar[k]; });
    const d = await res.json().catch(() => ({ error: 'not-json' }));
    d.status = res.status;
    if (d.csrf) this.csrf = d.csrf;
    return d;
  }
  get(a, p) { return this.call(a, undefined, p); }
  post(a, b) { return this.call(a, b || {}); }
}
const signup = async (name, email) => {
  const c = new Client();
  await c.post('signup', { name, email, password: 'a-solid-password', accept: true });
  c.id = (await c.get('me')).user.id;
  c.email = email;
  sql('DELETE FROM rate');
  return c;
};
const invite = async (owner, projectId, member, role) => {
  await owner.post('invite_create', { project_id: projectId, uid: member.id, role });
  const r = await member.post('invite_accept', { token: one(`SELECT token FROM invites WHERE uid = ${member.id} AND project_id = ${projectId} ORDER BY id DESC LIMIT 1`) });
  sql('DELETE FROM rate');
  return r;
};
/** Colonnes d'un tableau dans l'ordre du flux : [niveau, nom, étape]. */
const flow = (b) => b.levels.flatMap((l) => b.cols.filter((c) => c.level_id === l.id).sort((x, y) => x.pos - y.pos || x.id - y.id).map((c) => [l.name, c.name, c.stage]));
const colOf = (b, level, name) => b.cols.find((c) => c.level_id === b.levels.find((l) => l.name === level).id && c.name.includes(name));
const snapshot = (sid) => JSON.stringify([all(`SELECT * FROM cards WHERE studio_id = ${sid} ORDER BY id`), all(`SELECT * FROM cols WHERE studio_id = ${sid} ORDER BY id`), all(`SELECT * FROM levels WHERE studio_id = ${sid} ORDER BY id`),
  all(`SELECT id, name, rev, view_mode, updated FROM studios WHERE id = ${sid}`), one(`SELECT COUNT(*) FROM events WHERE studio_id = ${sid}`), all(`SELECT * FROM card_approvals ORDER BY id`)]);
const VIEWS_SINCE = () => +one("SELECT v FROM meta WHERE k = 'views_since'");
const backdate = (c) => sql(`UPDATE users SET created = ${VIEWS_SINCE() - 3600} WHERE id = ${c.id}`);

(async () => {
  /* ======================================================================= API */
  step('1. Schéma v15 : migration additive');
  const amel = await signup('Amel Haddad', 'amel@test.example');
  ok(one('PRAGMA user_version') >= 15, 'schéma v15 (ou plus récent)');
  ok(one("SELECT COUNT(*) FROM pragma_table_info('cols') WHERE name = 'stage'") === 1 && one("SELECT COUNT(*) FROM pragma_table_info('studios') WHERE name = 'view_mode'") === 1, 'colonnes ajoutées : cols.stage, studios.view_mode');
  ok(one("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'studio_views'") === 1 && VIEWS_SINCE() > 0, 'table studio_views et date de mise en service (meta views_since)');

  step('2. Modèles : étapes enregistrées et affichage par défaut du Studio');
  let r = await amel.post('project_save', { name: 'Vélora', template: 'content', studio_name: 'Content Studio' });
  const P1 = r.id, S1 = r.studio_id;
  let b = await amel.get('board', { studio: S1 });
  ok(JSON.stringify(flow(b).map((x) => x[2])) === JSON.stringify(['ideas', 'progress', 'progress', 'progress', 'progress', 'progress', 'ready', 'ready', 'ready', 'done', 'cancelled']), 'Content workflow : Ideas, In Progress (scripts, vidéo, design), Ready (prêt, programmé), terminé, annulé', flow(b));
  ok(b.view.mode === 'simple' && b.view.source === 'studio_default' && b.studio.view_mode === 'simple' && b.simple.mapped === true && b.simple.hints === undefined, 'nouveau compte, modèle standard : Mode Simple ; Studio correspondant, aucune suggestion', b.view);
  r = await amel.post('project_save', { name: 'Kanban', template: 'kanban', studio_name: 'Board' });
  const P2 = r.id, S2 = r.studio_id;
  b = await amel.get('board', { studio: S2 });
  ok(JSON.stringify(flow(b).map((x) => x[2])) === JSON.stringify(['ideas', 'progress', 'review', 'done']) && b.view.mode === 'simple', 'Simple board : Ideas, In Progress, Review, terminé ; Mode Simple');
  r = await amel.post('project_save', { name: 'Scratch', template: 'blank', studio_name: 'Blank' });
  const S3 = r.studio_id;
  b = await amel.get('board', { studio: S3 });
  ok(b.view.mode === 'advanced' && b.view.source === 'studio_default' && b.studio.view_mode === 'advanced' && b.simple.mapped === false, 'Studio vide (« Start from scratch ») : Mode Avancé');

  step('3. Règle d\'affichage, échelon par échelon');
  sql(`UPDATE studios SET view_mode = '' WHERE id = ${S1}`);
  b = await amel.get('board', { studio: S1 });
  ok(b.view.mode === 'simple' && b.view.source === 'new_account', 'Studio d\'avant le module (sans défaut) : Mode Simple pour un nouveau compte');
  sql(`UPDATE studios SET view_mode = 'simple' WHERE id = ${S1}`);
  const lina = await signup('Lina Haddad', 'lina@test.example');
  backdate(lina);
  r = await lina.post('project_save', { name: 'Lina brand', template: 'content', studio_name: 'Lina Studio' });
  const L1 = r.studio_id;
  r = await lina.post('project_save', { name: 'Lina kanban', template: 'kanban', studio_name: 'Lina Board' });
  const L2 = r.studio_id;
  b = await lina.get('board', { studio: L1 });
  ok(b.view.mode === 'advanced' && b.view.source === 'existing_account', 'compte créé avant la mise en service : Mode Avancé, même pour un nouveau Studio standard (expérience actuelle gardée)', b.view);
  r = await lina.post('account_save', { settings: { ui_mode: 'simple' } });
  ok(r.user.settings.ui_mode === 'simple' && (await lina.get('board', { studio: L1 })).view.source === 'user_default' && (await lina.get('board', { studio: L1 })).view.mode === 'simple', 'défaut du compte (Settings) : Simple partout');
  r = await lina.post('studio_view_save', { studio: L1, mode: 'advanced' });
  ok(r.status === 200 && r.view.mode === 'advanced' && r.view.source === 'studio_choice', 'choix pour un Studio : il l\'emporte sur le défaut du compte');
  ok((await lina.get('board', { studio: L2 })).view.mode === 'simple', 'choix enregistré par Studio : l\'autre Studio garde le défaut du compte');
  r = await lina.post('account_save', { settings: { ui_mode: 'advanced' } });
  ok(one(`SELECT COUNT(*) FROM studio_views WHERE uid = ${lina.id}`) === 0 && (await lina.get('board', { studio: L2 })).view.source === 'user_default', 'nouveau défaut du compte : remplace les choix faits Studio par Studio (le dernier choix l\'emporte)');
  r = await lina.post('account_save', { settings: { ui_mode: 'weird' } });
  ok(r.user.settings.ui_mode === '' && (await lina.get('board', { studio: L1 })).view.source === 'existing_account', 'valeur inconnue : « automatique » (rien d\'autre n\'est enregistré)');

  step('4. Le bouton Simple / Advanced : personnel, sans effet sur les données');
  const karim = await signup('Karim Saidi', 'karim@test.example');
  const nadia = await signup('Nadia Client', 'nadia@test.example');
  const sami = await signup('Sami Outsider', 'sami@test.example');
  await invite(amel, P1, karim, 'collaborator');
  await invite(amel, P1, nadia, 'client');
  await invite(amel, P1, lina, 'manager');
  await invite(amel, P2, karim, 'collaborator');
  await invite(amel, P2, lina, 'manager');
  b = await amel.get('board', { studio: S1 });
  const idea = colOf(b, 'Creation', 'Ideas');
  const script = colOf(b, 'Creation', 'Script in Progress');
  const cardA = (await amel.post('card_create', { col_id: idea.id, title: 'Skincare myths carousel' })).card.id;
  const cardK = (await karim.post('card_create', { col_id: script.id, title: 'Karim teaser script' })).card.id;
  b = await amel.get('board', { studio: S1 });
  const before = snapshot(S1);
  const rev = b.studio.rev;
  for (const mode of ['advanced', 'simple', 'advanced']) await amel.post('studio_view_save', { studio: S1, mode });
  ok(snapshot(S1) === before, 'trois bascules : cartes, colonnes, niveaux, Studio, historique et validations identiques');
  r = await amel.get('board', { studio: S1, rev });
  ok(r.same === true, 'version du tableau (« rev ») inchangée : les autres navigateurs ne se redessinent pas');
  ok((await amel.get('board', { studio: S1 })).view.mode === 'advanced' && (await karim.get('board', { studio: S1 })).view.mode === 'simple', 'le choix d\'Amel ne change pas l\'affichage de Karim');
  ok(one(`SELECT COUNT(*) FROM studio_views WHERE studio_id = ${S1}`) === 1, 'une seule préférence enregistrée (Amel, ce Studio)');
  ok((await nadia.post('studio_view_save', { studio: S1, mode: 'advanced' })).status === 200, 'une cliente (lecture) choisit aussi son affichage');
  ok((await amel.post('studio_view_save', { studio: S1, mode: 'kanban' })).status === 400, 'affichage inconnu : refusé');
  ok((await sami.post('studio_view_save', { studio: S1, mode: 'simple' })).status === 404, 'non-membre : introuvable');
  ok((await new Client().post('studio_view_save', { studio: S1, mode: 'simple' })).status === 401, 'sans compte : refusé');
  r = await amel.post('share_save', { studio: S1, kind: 'public' });
  const T = r.links.public.url.split('/s/')[1];
  const gb = await new Client().call('board', undefined, { studio: S1 }, { 'X-Share': T });
  ok(gb.status === 200 && gb.cards.length >= 1 && gb.view === undefined && gb.simple === undefined, 'invité d\'un lien : tableau habituel, aucune donnée d\'affichage');
  ok((await new Client().call('studio_view_save', { studio: S1, mode: 'simple' }, {}, { 'X-Share': T })).status === 403 && (await new Client().call('studio_simple_save', { studio: S1, stages: {} }, {}, { 'X-Share': T })).status === 403, 'invité : ni bouton d\'affichage ni réglage des étapes');

  step('5. Correspondance des colonnes : responsables seulement, validée, jamais déduite des noms');
  sql(`UPDATE cols SET stage = '' WHERE studio_id = ${S2}`);
  b = await amel.get('board', { studio: S2 });
  const kcols = Object.fromEntries(b.cols.map((c) => [c.name, c]));
  ok(b.simple.mapped === false && JSON.stringify(b.simple.hints) === JSON.stringify({ [kcols['📥 To do'].id]: 'ideas', [kcols['🛠️ In progress'].id]: 'progress', [kcols['👀 Review'].id]: 'review' }), 'Studio non correspondant : suggestions du modèle pour la propriétaire (rien d\'enregistré)', b.simple);
  ok((await karim.get('board', { studio: S2 })).simple.hints === undefined && (await karim.get('board', { studio: S2 })).simple.mapped === false, 'un collaborateur ne reçoit pas les suggestions');
  const stages = { [kcols['📥 To do'].id]: 'ideas', [kcols['🛠️ In progress'].id]: 'progress', [kcols['👀 Review'].id]: 'review' };
  ok((await karim.post('studio_simple_save', { studio: S2, stages })).status === 403, 'collaborateur : refusé');
  ok((await sami.post('studio_simple_save', { studio: S2, stages })).status === 404, 'non-membre : introuvable');
  ok((await amel.post('studio_simple_save', { studio: S2, stages: { [kcols['📥 To do'].id]: 'done' } })).status === 400 && (await amel.post('studio_simple_save', { studio: S2, stages: { [kcols['📥 To do'].id]: 'later' } })).status === 400, 'étape invalide (done réservé aux colonnes terminées, valeur inconnue) : refusée');
  ok((await amel.post('studio_simple_save', { studio: S2, stages: { [idea.id]: 'ideas' } })).status === 409 && one(`SELECT stage FROM cols WHERE id = ${idea.id}`) === 'ideas', 'colonne d\'un autre Studio : refusée, rien de modifié');
  ok((await amel.post('studio_simple_save', { studio: S2, view_mode: 'sideways', stages })).status === 400, 'affichage par défaut inconnu : refusé');
  const cardsBefore = JSON.stringify(all(`SELECT * FROM cards WHERE studio_id = ${S2}`));
  const rev2 = (await amel.get('board', { studio: S2 })).studio.rev;
  r = await lina.post('studio_simple_save', { studio: S2, stages: Object.assign({ [kcols['✔️ Done'].id]: 'ideas' }, stages), view_mode: 'advanced' });
  b = await amel.get('board', { studio: S2 });
  ok(r.status === 200 && r.simple.mapped === true && b.simple.mapped === true && one(`SELECT stage FROM cols WHERE id = ${kcols['✔️ Done'].id}`) === '' && b.cols.find((c) => c.kind === 'done').stage === 'done', 'un manager enregistre ; la colonne terminée reste « Published / Completed » (son type décide)');
  ok(b.studio.rev === rev2 + 1 && b.studio.view_mode === 'advanced' && JSON.stringify(all(`SELECT * FROM cards WHERE studio_id = ${S2}`)) === cardsBefore && one(`SELECT COUNT(*) FROM events WHERE studio_id = ${S2} AND text = 'updated the Simple mode stages'`) === 1, 'configuration seulement : version du tableau, défaut du Studio et historique ; aucune carte ne bouge');
  await amel.post('column_save', { id: kcols['👀 Review'].id, name: '💡 Ideas' });
  ok((await amel.get('board', { studio: S2 })).cols.find((c) => c.id === kcols['👀 Review'].id).stage === 'review', 'colonne renommée « 💡 Ideas » : son étape reste Review (jamais déduite du nom)');
  await amel.post('column_save', { id: kcols['👀 Review'].id, name: '👀 Review' });

  step('6. Colonnes créées, dupliquées, restaurées : le Studio reste correspondant');
  const lvW = b.levels[0].id;
  r = await amel.post('column_save', { level_id: lvW, name: 'Approval' });
  const colApproval = r.id;
  b = await amel.get('board', { studio: S2 });
  ok(b.cols.find((c) => c.id === colApproval).stage === 'review' && b.simple.mapped, 'nouvelle colonne à la fin du niveau : l\'étape de la colonne ordinaire qui la précède (Review)');
  r = await amel.post('column_duplicate', { id: kcols['🛠️ In progress'].id });
  ok((await amel.get('board', { studio: S2 })).cols.find((c) => c.id === r.id).stage === 'progress', 'colonne dupliquée : même étape');
  r = await amel.post('level_duplicate', { id: lvW });
  b = await amel.get('board', { studio: S2 });
  const copyLevel = b.levels.find((l) => /copy/.test(l.name));
  ok(JSON.stringify(b.cols.filter((c) => c.level_id === copyLevel.id).sort((x, y) => x.pos - y.pos).map((c) => c.stage)) === JSON.stringify(b.cols.filter((c) => c.level_id === lvW).sort((x, y) => x.pos - y.pos).map((c) => c.stage)), 'niveau dupliqué : mêmes étapes');
  r = await amel.post('level_save', { studio_id: S2, name: 'Distribution' });
  const lvD = r.id;
  b = await amel.get('board', { studio: S2 });
  ok(b.cols.filter((c) => c.level_id === lvD).every((c) => c.stage !== '') && b.simple.mapped, 'nouveau niveau : sa première colonne reçoit une étape');
  sql(`UPDATE cols SET stage = '' WHERE id = ${colApproval}`);
  await amel.post('column_save', { id: colApproval, kind: 'done' });
  await amel.post('column_save', { id: colApproval, kind: '' });
  ok((await amel.get('board', { studio: S2 })).cols.find((c) => c.id === colApproval).stage === 'review', 'colonne redevenue ordinaire : étape par défaut');
  await amel.post('column_archive', { id: colApproval, archived: true });
  sql(`UPDATE cols SET stage = '' WHERE id = ${colApproval}`);
  await amel.post('column_archive', { id: colApproval, archived: false });
  b = await amel.get('board', { studio: S2 });
  ok(b.cols.find((c) => c.id === colApproval).stage !== '' && b.simple.mapped, 'colonne restaurée des archives : étape par défaut, Studio toujours correspondant');
  await amel.post('column_save', { level_id: lvD, name: 'Second' });
  await amel.post('level_archive', { id: lvD, archived: true });
  sql(`UPDATE cols SET stage = '' WHERE level_id = ${lvD}`);
  await amel.post('level_archive', { id: lvD, archived: false });
  b = await amel.get('board', { studio: S2 });
  ok(b.cols.filter((c) => c.level_id === lvD).length === 2 && b.cols.filter((c) => c.level_id === lvD).every((c) => c.stage !== '') && b.simple.mapped, 'niveau restauré des archives : chacune de ses colonnes reçoit une étape');
  sql(`UPDATE cols SET stage = '' WHERE studio_id = ${L1}`);
  r = await lina.post('column_save', { level_id: (await lina.get('board', { studio: L1 })).levels[0].id, name: 'Ideas' });
  b = await lina.get('board', { studio: L1 });
  ok(b.cols.find((c) => c.id === r.id).stage === '' && b.simple.mapped === false, 'Studio non correspondant : la nouvelle colonne « Ideas » n\'est pas devinée d\'après son nom');

  step('7. Déplacements : les mêmes règles dans les deux modes');
  ok((await karim.post('card_move', { id: cardA, col_id: script.id, index: 0 })).status === 403, 'collaborateur : ne déplace pas la carte d\'une autre');
  ok((await karim.post('card_move', { id: cardK, col_id: idea.id, index: 0 })).status === 200, 'collaborateur : déplace sa propre carte');
  ok((await nadia.post('card_move', { id: cardA, col_id: script.id, index: 0 })).status === 403, 'cliente : ne déplace pas de carte');

  step('8. Interrupteur STM_SIMPLE_MODE_DEFAULT coupé');
  const cfg = fs.readFileSync(CFG, 'utf8');
  fs.writeFileSync(CFG, cfg + "\ndefine('STM_SIMPLE_MODE_DEFAULT', false);\n");
  const zoe = await signup('Zoe New', 'zoe@test.example');
  r = await zoe.post('project_save', { name: 'Zoe', template: 'content', studio_name: 'Zoe Studio' });
  const Z1 = r.studio_id;
  ok(await until(async () => (await zoe.get('board', { studio: Z1 })).view.source === 'switched_off'), 'nouveau compte, interrupteur coupé : Mode Avancé');
  await zoe.post('studio_view_save', { studio: Z1, mode: 'simple' });
  ok((await zoe.get('board', { studio: Z1 })).view.mode === 'simple', 'interrupteur coupé : le choix de la personne l\'emporte toujours');
  fs.writeFileSync(CFG, cfg);
  ok(await until(async () => (await amel.get('board', { studio: S3 })).view.source === 'studio_default'), 'interrupteur rétabli');

  /* ================================================================ navigateur */
  const browser = await chromium.launch();
  const desk = { viewport: { width: 1360, height: 860 } };
  const errors = [], csp = [];
  const watch = (p, who) => {
    p.on('pageerror', (e) => errors.push(who + ': ' + e.message));
    p.on('console', (m) => { if (/Content Security Policy/i.test(m.text())) csp.push(who + ': ' + m.text()); else if (m.type() === 'error' && !/Failed to load resource|GSI_LOGGER|net::ERR_/.test(m.text())) errors.push(who + ': ' + m.text()); });
  };
  const context = async (opts) => {
    const ctx = await browser.newContext(opts);
    await ctx.route('https://accounts.google.com/**', (route) => route.abort());
    await ctx.route('https://connect.facebook.net/**', (route) => route.fulfill({ status: 200, contentType: 'application/javascript', body: '' }));
    return ctx;
  };
  const login = async (ctx, email) => {
    await ctx.request.post(API + '?action=login', { data: { email, password: 'a-solid-password' }, headers: { 'X-Requested-With': 'studioma' } });
    sql('DELETE FROM rate');
  };
  const toast = (page, re) => page.waitForFunction((src) => Array.from(document.querySelectorAll('.toast')).some((t) => new RegExp(src, 'i').test(t.textContent)), re.source, { timeout: 8000 }).then(() => true, () => false);
  const lanesOf = (page) => page.$$eval('.slane .slane-head h2', (hs) => hs.map((h) => h.firstChild.textContent.trim()));
  const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  const cardIn = (sid, title) => all(`SELECT c.id, c.col_id, c.approval, co.name AS col, l.name AS level FROM cards c JOIN cols co ON co.id = c.col_id JOIN levels l ON l.id = co.level_id WHERE c.studio_id = ${sid} AND c.title = '${title.replace(/'/g, "''")}'`)[0];

  step('9. Premiers pas : un nouveau compte arrive en Mode Simple');
  const yas = await signup('Yasmine Bel', 'yasmine@test.example');
  const yCtx = await context(desk);
  await login(yCtx, yas.email);
  const yp = await yCtx.newPage();
  watch(yp, 'yasmine');
  // Premiers pas guidés (module 04) : lien direct vers l'étape 2, sans objectif → le flux de contenu historique recommandé.
  await yp.goto(A + '#/welcome?step=2', { waitUntil: 'load' });
  await yp.fill('form[data-form="ob-workspace"] input[name="name"]', 'Atlas Café');
  ok(await yp.locator('form[data-form="ob-workspace"] input[name=template]:checked').getAttribute('value') === 'content', 'premiers pas sans objectif : « Content workflow » recommandé');
  await yp.click('form[data-form="ob-workspace"] button[type=submit]');
  await yp.waitForSelector('[data-act="ob-finish"][data-action="studio"]');
  await yp.click('[data-act="ob-finish"][data-action="studio"]');
  await yp.waitForSelector('.simple .slane', { timeout: 10000 });
  const Y1 = +yp.url().match(/studio\/(\d+)/)[1];
  ok(await yp.locator('.mode-switch [data-mode="simple"][aria-pressed="true"]').count() === 1 && await yp.locator('.levels').count() === 0, 'Studio créé aux premiers pas : Mode Simple, bouton Simple actif');
  ok(JSON.stringify(await lanesOf(yp)) === JSON.stringify(['Ideas', 'In Progress', 'Ready', 'Published / Completed']), 'étapes affichées : celles qui ont des colonnes (pas de Review dans ce modèle)', await lanesOf(yp));
  ok(await yp.locator('.s-tip').count() === 1, 'astuce : les cartes et colonnes sont inchangées, Advanced reste à un clic');

  step('10. Ajout rapide, même carte dans les deux modes');
  await yp.fill('#s-quick-title', 'Morning latte reel');
  await yp.press('#s-quick-title', 'Enter');
  await yp.waitForSelector('.slane[data-lane="ideas"] .scard:has-text("Morning latte reel")');
  ok(cardIn(Y1, 'Morning latte reel').col === '💡 Ideas' && await yp.inputValue('#s-quick-title') === '' && await toast(yp, /Added to Ideas/), 'ajout rapide : carte dans la colonne Ideas, champ prêt pour la suivante');
  const yb = await yas.get('board', { studio: Y1 });
  const ycol = (level, name) => colOf(yb, level, name).id;
  const yc = async (title, col) => (await yas.post('card_create', { col_id: col, title })).card.id;
  await yc('Barista interview', ycol('Creation', 'Script in Progress'));
  const yApproval = await yc('Ramadan menu script', ycol('Creation', 'Script in Progress'));
  await yc('Latte art video', ycol('Production', 'Video in Progress'));
  await yc('Spring menu post', ycol('Publication', 'Scheduled'));
  await yc('Opening day recap', ycol('Publication', 'Published'));
  await yc('Old promo', ycol('Publication', 'Cancelled'));
  await yp.reload({ waitUntil: 'load' });
  await yp.waitForSelector('.simple .scard');
  const simpleTitles = (await yp.$$eval('.slanes .scard h3', (h) => h.map((x) => x.textContent))).sort();
  ok(await yp.locator('.s-quick button').getAttribute('aria-label') === 'Add', 'bouton d\'ajout rapide nommé (icône seule sur téléphone)');
  ok(simpleTitles.length === 6 &&!simpleTitles.includes('Old promo') && await yp.locator('.s-cancelled summary').innerText().then((t) => /Cancelled\s*1/.test(t)), 'Mode Simple : six cartes dans les étapes, la carte annulée repliée à part', simpleTitles);
  ok(await yp.locator('.slane[data-lane="ready"] .scard:has-text("Spring menu post") .scard-where').innerText().then((t) => /Scheduled/.test(t) && /Publication/.test(t)), 'carte d\'une étape à plusieurs colonnes : sa vraie colonne et son niveau sont indiqués');
  const revY = (await yas.get('board', { studio: Y1 })).studio.rev;
  const snapY = snapshot(Y1);
  await yp.click('.mode-switch [data-mode="advanced"]');
  await yp.waitForSelector('.levels .kcard');
  const advTitles = (await yp.$$eval('.levels .kcard h3', (h) => h.map((x) => x.textContent))).filter((t) => t !== 'Old promo').sort();
  ok(JSON.stringify(advTitles) === JSON.stringify(simpleTitles), 'Mode Avancé : exactement les mêmes cartes', advTitles);
  await yp.click('.mode-switch [data-mode="simple"]');
  await yp.waitForSelector('.simple .scard');
  ok(snapshot(Y1) === snapY && (await yas.get('board', { studio: Y1, rev: revY })).same === true, 'bascule dans le navigateur : aucune donnée ni version du tableau modifiée');

  step('11. Étape suivante : relais automatique, validation en attente, relais manuel');
  ok(await yp.locator('.scard:has-text("Morning latte reel") .s-next').innerText().then((t) => /Start production/.test(t)) && /Script in Progress/.test(await yp.locator('.scard:has-text("Morning latte reel") .s-next').getAttribute('title')), 'chaque carte montre son étape suivante (« Start production » vers ✍️ Script in Progress — libellé du module 02)');
  await yp.click('.scard:has-text("Barista interview") .s-next');
  ok(await toast(yp, /Handed off to Production/) && cardIn(Y1, 'Barista interview').level === 'Production', 'Next → colonne finale à relais automatique : la carte passe au niveau Production (même règle qu\'en Mode Avancé)');
  const nadiaY = await signup('Nadia Y', 'nadia.y@test.example');
  r = await yas.get('board', { studio: Y1 });
  await invite(yas, r.studio.project.id, nadiaY, 'client');
  r = await yas.post('approval_request', { card_id: yApproval, approver: nadiaY.id });
  ok(r.status === 200, 'validation demandée à la cliente');
  await yp.reload({ waitUntil: 'load' });
  await yp.waitForSelector('.scard:has-text("Ramadan menu script") .appr-pending');
  await yp.click('.scard:has-text("Ramadan menu script") .s-next');
  await yp.waitForSelector('.modal:has-text("Waiting for approval")');
  await yp.click('.modal [data-act="modal-close"]');
  await yp.waitForTimeout(600);
  ok(cardIn(Y1, 'Ramadan menu script').col === '✍️ Script in Progress' && cardIn(Y1, 'Ramadan menu script').approval === 'pending', 'validation en attente : une confirmation est demandée ; annuler ne déplace rien');
  await yp.click('.scard:has-text("Ramadan menu script") .s-next');
  await yp.click('.modal button:has-text("Move on")');
  ok(await toast(yp, /Handed off to Production/) && cardIn(Y1, 'Ramadan menu script').approval === '' && one(`SELECT status FROM card_approvals WHERE card_id = ${yApproval} ORDER BY id DESC LIMIT 1`) === 'cancelled', 'confirmé : relais, et la demande de validation est annulée comme en Mode Avancé');
  const lvProd = yb.levels.find((l) => l.name === 'Production').id;
  await yas.post('level_save', { id: lvProd, handoff: 'manual' });
  const yManual = await yc('Menu board design', ycol('Production', 'Design in Progress'));
  await yas.post('card_move', { id: yManual, col_id: ycol('Production', 'Ready to Publish'), index: 0 });
  await yp.reload({ waitUntil: 'load' });
  await yp.waitForSelector('.scard:has-text("Menu board design")');
  ok(await yp.locator('.scard:has-text("Menu board design") .s-next').innerText().then((t) => /Send to Publication/.test(t)), 'relais manuel : la carte propose « Send to Publication »');
  await yp.click('.scard:has-text("Menu board design") .s-next');
  ok(await toast(yp, /Handed off to Publication/) && cardIn(Y1, 'Menu board design').level === 'Publication', 'relais manuel effectué');
  await yp.click('.mode-switch [data-mode="advanced"]');
  await yp.waitForSelector('.levels .kcard');
  ok(await yp.locator(`.bcol[data-col="${ycol('Publication', 'Ready to Publish')}"] .kcard:has-text("Menu board design")`).count() === 1, 'le déplacement fait en Mode Simple apparaît en Mode Avancé');
  await yas.post('card_move', { id: yManual, col_id: ycol('Publication', 'Scheduled'), index: 0 });
  await yp.click('.mode-switch [data-mode="simple"]');
  await yp.waitForSelector('.simple .scard');
  await yp.reload({ waitUntil: 'load' });
  await yp.waitForSelector('.simple .scard');
  ok(await yp.locator('.slane[data-lane="ready"] .scard:has-text("Menu board design") .scard-where').innerText().then((t) => /Scheduled/.test(t)), 'un déplacement fait ailleurs apparaît en Mode Simple');
  await yp.click('.scard:has-text("Morning latte reel") h3');
  await yp.waitForSelector('.cp-main');
  ok(await yp.inputValue('textarea.cp-title') === 'Morning latte reel' && await yp.locator('#cp-files').count() === 1 && await yp.locator('#cp-approval').count() === 1 && /comment/i.test(await yp.locator('.cp').innerText()), 'clic sur une carte : son panneau habituel (commentaires, pièces jointes, validations)');
  await yp.keyboard.press('Escape');
  await yp.waitForTimeout(300);

  step('12. Étapes réglées par un responsable ; Studio non correspondant');
  await yp.click('[data-act="studio-menu"]');
  await yp.click('.menu >> text=Simple mode stages…');
  await yp.waitForSelector('form[data-form="simple-stages"]');
  await yp.selectOption(`select[name="c${ycol('Publication', 'Scheduled')}"]`, 'review');
  await yp.click('form[data-form="simple-stages"] button.btn-primary');
  await yp.waitForSelector('.slane[data-lane="review"]');
  ok(JSON.stringify(await lanesOf(yp)) === JSON.stringify(['Ideas', 'In Progress', 'Review', 'Ready', 'Published / Completed']) && await yp.locator('.slane[data-lane="review"] .scard:has-text("Spring menu post")').count() === 1, 'colonne « Scheduled » mise en Review : l\'étape apparaît avec ses cartes');
  sql(`UPDATE cols SET stage = '' WHERE studio_id = ${Y1}`);
  await yp.reload({ waitUntil: 'load' });
  await yp.waitForSelector('.s-unmapped');
  ok(await yp.locator('.s-unmapped [data-act="simple-stages"]').count() === 1 && await yp.locator('.slane').count() === yb.cols.filter((c) => c.kind !== 'cancelled').length, 'Studio non correspondant : ses vraies colonnes, une par étape, et « Match stages » pour la propriétaire');
  await yp.click('.s-unmapped [data-act="simple-stages"]');
  await yp.waitForSelector('form[data-form="simple-stages"] .notice');
  ok(await yp.inputValue(`select[name="c${ycol('Creation', 'Ideas')}"]`) === 'ideas' && await yp.inputValue(`select[name="c${ycol('Publication', 'Scheduled')}"]`) === 'ready', 'suggestions pré-remplies (modèle du Studio), à confirmer');
  await yp.click('form[data-form="simple-stages"] button.btn-primary');
  await yp.waitForSelector('.slane[data-lane="ideas"]');
  ok(one(`SELECT COUNT(*) FROM cols WHERE studio_id = ${Y1} AND kind = '' AND stage = ''`) === 0, 'enregistré : le Studio est de nouveau correspondant');

  step('13. Droits dans le navigateur : cliente, collaborateur');
  const nCtx = await context(desk);
  await login(nCtx, nadiaY.email);
  const np = await nCtx.newPage();
  watch(np, 'nadia');
  await np.goto(A + '#/studio/' + Y1, { waitUntil: 'load' });
  await np.waitForSelector('.simple .scard');
  ok(!(await np.locator('.s-quick').isVisible()) && await np.locator('.s-next').count() === 0, 'cliente : ni ajout rapide ni étape suivante');
  await np.click('[data-act="studio-menu"]');
  ok(await np.locator('.menu >> text=Simple mode stages…').count() === 0, 'cliente : pas de réglage des étapes');
  await np.keyboard.press('Escape');
  const kCtx = await context(desk);
  await login(kCtx, karim.email);
  const kp = await kCtx.newPage();
  watch(kp, 'karim');
  await kp.goto(A + '#/studio/' + S1, { waitUntil: 'load' });
  await kp.waitForSelector('.simple .scard');
  ok(await kp.locator('.scard:has-text("Karim teaser script") .s-next').count() === 1 && await kp.locator('.scard:has-text("Skincare myths carousel") .s-next').count() === 0, 'collaborateur : étape suivante sur ses cartes seulement');

  step('14. Settings › Studio view');
  await yp.goto(A + '#/settings', { waitUntil: 'load' });
  await yp.waitForSelector('#studio-view');
  // Un « Saved » d'une action précédente peut encore être affiché (3,8 s) : on l'enlève, puis on attend le nouveau et
  // l'état enregistré sur le serveur (sinon la lecture peut passer avant l'enregistrement).
  await yp.evaluate(() => document.querySelectorAll('.toast').forEach((t) => t.remove()));
  await yp.click('#studio-view label:has-text("Advanced")');
  ok(await toast(yp, /Saved/) && await until(async () => (await yas.get('me')).user.settings.ui_mode === 'advanced'), 'défaut du compte : Advanced');
  await yp.goto(A + '#/studio/' + Y1, { waitUntil: 'load' });
  await yp.waitForSelector('.levels .kcard');
  ok(await yp.locator('.mode-switch [data-mode="advanced"][aria-pressed="true"]').count() === 1, 'les Studios s\'ouvrent en Mode Avancé');
  await yp.click('.mode-switch [data-mode="simple"]');
  await yp.waitForSelector('.simple .scard');
  await yp.reload({ waitUntil: 'load' });
  await yp.waitForSelector('.simple .scard');
  ok(await yp.locator('.mode-switch [data-mode="simple"][aria-pressed="true"]').count() === 1 && (await yas.get('board', { studio: Y1 })).view.source === 'studio_choice', 'choix du Studio (Simple) gardé après rechargement, au-dessus du défaut du compte');

  step('15. Lien d\'invité : tableau habituel, sans bouton d\'affichage');
  const gCtx = await context(desk);
  const gp = await gCtx.newPage();
  watch(gp, 'guest');
  await gp.goto(A + '#/s/' + T, { waitUntil: 'load' });
  await gp.waitForSelector('.kcard');
  ok(await gp.locator('.mode-switch').count() === 0 && await gp.locator('.simple').count() === 0, 'invité : Mode Avancé en lecture, aucun bouton Simple / Advanced');

  step('16. Téléphone et droite à gauche');
  const mCtx = await context({ viewport: { width: 375, height: 780 }, isMobile: true, hasTouch: true });
  await login(mCtx, yas.email);
  const mp = await mCtx.newPage();
  watch(mp, 'mobile');
  await mp.goto(A + '#/studio/' + Y1, { waitUntil: 'load' });
  await mp.waitForSelector('.s-chips');
  const visibleLanes = async () => (await mp.$$eval('.slane', (ls) => ls.filter((l) => l.offsetParent !== null).map((l) => l.dataset.lane)));
  ok(await mp.locator('.s-chips').isVisible() && (await visibleLanes()).length === 1, 'téléphone : puces d\'étapes, une seule étape à l\'écran', await visibleLanes());
  await mp.click('.s-chip[data-lane="progress"]');
  ok(JSON.stringify(await visibleLanes()) === JSON.stringify(['progress']) && await mp.locator('.s-chip[data-lane="progress"][aria-pressed="true"]').count() === 1, 'puce « In Progress » : son étape s\'affiche');
  ok(await overflow(mp) <= 0, 'téléphone 375 px : aucun défilement horizontal', await overflow(mp));
  await mp.setViewportSize({ width: 320, height: 700 });
  await mp.waitForTimeout(200);
  ok(await overflow(mp) <= 0, 'téléphone 320 px : aucun défilement horizontal', await overflow(mp));
  await mp.evaluate(() => document.documentElement.setAttribute('dir', 'rtl'));
  await mp.waitForTimeout(200);
  ok(await overflow(mp) <= 0 && await mp.locator('.slane.is-current .s-next').first().isVisible(), 'téléphone, droite à gauche : aucun défilement horizontal, étape suivante visible');
  await yp.evaluate(() => document.documentElement.setAttribute('dir', 'rtl'));
  await yp.waitForTimeout(200);
  const x = await yp.$$eval('.slane', (ls) => ls.map((l) => l.getBoundingClientRect().left));
  ok(x.length >= 4 && x[0] > x[1] && await overflow(yp) <= 0, 'bureau, droite à gauche : les étapes se lisent de droite à gauche, sans débordement', x);
  const flip = await yp.$eval('.s-next .ico', (i) => getComputedStyle(i).transform);
  ok(flip !== 'none', 'flèche de l\'étape suivante retournée de droite à gauche', flip);
  await yp.evaluate(() => document.documentElement.removeAttribute('dir'));

  step('17. Aucune erreur');
  ok(errors.length === 0, 'aucune erreur JavaScript', errors);
  ok(csp.length === 0, 'aucune violation de la Content-Security-Policy', csp);
  await browser.close();

  console.log(failed ? `\n${failed} échec(s)` : '\nTout est vert');
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
