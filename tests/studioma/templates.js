/*
 * Modèles de Studio (module « Smart Template System » : studioma/lib/templates.php, assets/templates.js), sur le faux
 * hébergement de run.sh avec SIMPLE=1 :
 *   schéma v17 (migration additive) ; bibliothèque (8 modèles officiels + les 3 historiques, inchangés) ; chaque
 *   définition officielle passe la validation ; aperçu sans écriture (dates relatives, fuseau, paramètres, répétitions) ;
 *   création d'un Studio depuis un modèle (niveaux, colonnes, relais, étapes du Mode Simple, cartes d'exemple marquées,
 *   check-lists), identifiants tous nouveaux, modèle jamais modifié ; demande rejouée (même request_id, en parallèle) :
 *   un seul Studio ; création classique (studio_create, project_save) inchangée ; définitions invalides refusées sans
 *   erreur du serveur ; modèles personnels (brouillon → approuvé, nouvelle version = nouveau brouillon, d'un autre compte :
 *   introuvable) ; droits (collaborateur, viewer) ; formule (aperçu prévient, création refusée, rien de créé) ; Studio
 *   enregistré comme modèle sans aucune donnée privée ; cartes d'exemple sans XP tant qu'elles ne sont pas modifiées ;
 *   serveur MCP (lecture, vérification, aperçu, brouillon, application refusée avant approbation, request_id obligatoire) ;
 *   navigateur : bibliothèque, filtres, aperçu, « Use template », Mode Simple et Mode Avancé du Studio créé, approbation
 *   d'un brouillon, « Save as template » depuis un Studio, téléphone, droite à gauche, aucune erreur ni violation de CSP.
 *   node tests/studioma/templates.js <adresse> <dossier>
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const [ORIGIN, DIR] = process.argv.slice(2);
const API = ORIGIN + '/studioma/api.php';
const MCP = ORIGIN + '/studioma/mcp';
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
  async call(action, body, params, extra) {
    const url = new URL(API);
    url.searchParams.set('action', action);
    Object.entries(params || {}).forEach(([k, v]) => url.searchParams.set(k, v));
    const init = { headers: Object.assign(this.cookies() ? { Cookie: this.cookies() } : {}, extra || {}) };
    if (body !== undefined) Object.assign(init, { method: 'POST', body: typeof body === 'string' ? body : JSON.stringify(body) }), Object.assign(init.headers, { 'Content-Type': 'application/json', 'X-Requested-With': 'studioma', 'X-CSRF': this.csrf });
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
let rpcId = 0;
async function tool(token, name, args) {
  const res = await fetch(MCP, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream', 'MCP-Protocol-Version': '2025-06-18', Authorization: 'Bearer ' + token },
    body: JSON.stringify({ jsonrpc: '2.0', id: ++rpcId, method: 'tools/call', params: { name, arguments: args || {} } }) });
  const d = await res.json();
  return d.result ? { error: d.result.isError, data: d.result.structuredContent, text: (d.result.content || []).map((c) => c.text).join('\n') } : { rpc: d.error };
}
/** Structure d'un Studio, sans identifiants : [niveau, icône, relais, [colonne, principale, finale, kind, étape]…]. */
const shape = (sid) => all(`SELECT * FROM levels WHERE studio_id = ${sid} AND archived = 0 ORDER BY pos, id`).map((l) => [l.name, l.icon, l.color, l.handoff,
  all(`SELECT * FROM cols WHERE level_id = ${l.id} AND archived = 0 ORDER BY pos, id`).map((c) => [c.name, c.principal, +(c.id === l.handoff_col), c.kind, c.stage])]);
const rid = () => 'req-' + Math.random().toString(36).slice(2, 12);
const counts = () => ({ studios: one('SELECT COUNT(*) FROM studios'), projects: one('SELECT COUNT(*) FROM projects'), cards: one('SELECT COUNT(*) FROM cards'), levels: one('SELECT COUNT(*) FROM levels') });

(async () => {
  /* ======================================================================= API */
  step('1. Schéma v17 : migration additive');
  const amel = await signup('Amel Haddad', 'amel@test.example');
  ok(one('PRAGMA user_version') >= 17, 'schéma v17 (ou plus récent)');
  ok(one("SELECT COUNT(*) FROM pragma_table_info('cards') WHERE name = 'sample'") === 1 && one("SELECT COUNT(*) FROM sqlite_master WHERE name IN ('templates', 'template_runs')") === 2, 'ajouts : cards.sample, tables templates et template_runs');

  step('2. Bibliothèque : 8 modèles officiels + les 3 historiques');
  let r = await amel.get('templates');
  const keys = r.official.map((t) => t.ref);
  ok(r.status === 200 && JSON.stringify(keys) === JSON.stringify(['content', 'kanban', 'blank', 'social', 'calendar', 'ecommerce', 'approval', 'campaign', 'video', 'portfolio', 'tasks']), 'modèles officiels, dans l\'ordre', keys);
  ok(['Social Media Content Management', '30-Day Content Calendar', 'E-commerce Marketing', 'Client Content Approval', 'Marketing Campaign Management', 'Video Production', 'Personal Portfolio Project', 'General Task Management'].every((n) => r.official.some((t) => t.name === n)), 'les huit modèles demandés sont là');
  ok(r.mine.length === 0 && r.categories.social === 'Social media' && r.official.every((t) => t.category && t.levels && t.status === 'ready'), 'aucun modèle personnel ; catégories ; tous prêts');
  ok((await new Client().get('templates')).status === 401, 'sans compte : refusé');
  for (const k of keys) {
    const g = await amel.get('template_get', { template: k });
    const v = await amel.post('template_validate', { definition: g.template.definition });
    ok(g.status === 200 && v.valid === true && v.errors.length === 0 && v.warnings.length === 0 && JSON.stringify(v.definition) === JSON.stringify(g.template.definition), 'définition officielle « ' + k + ' » : valide, sans alerte, déjà normalisée', [v.errors, v.warnings]);
  }
  const tasksDef = (await amel.get('template_get', { template: 'tasks' })).template.definition;
  ok(tasksDef.cards.length <= 2 && tasksDef.levels.length === 1, 'General Task Management : configurable, sans contenu d\'exemple superflu');

  step('3. Création classique inchangée ; modèles historiques identiques par les deux chemins');
  const P1 = (await amel.post('project_save', { name: 'Brand A', template: 'content', studio_name: 'Classic' })).id;
  const classic = one(`SELECT id FROM studios WHERE project_id = ${P1} AND name = 'Classic'`);
  ok(classic > 0 && shape(classic).length === 3 && one(`SELECT view_mode FROM studios WHERE id = ${classic}`) === 'simple', 'project_save avec un modèle : premier Studio créé comme avant');
  const sK = (await amel.post('studio_create', { project_id: P1, name: 'Board', template: 'kanban' })).id;
  const sB = (await amel.post('studio_create', { project_id: P1, name: 'Empty', template: 'blank' })).id;
  for (const [k, ref] of [['content', classic], ['kanban', sK], ['blank', sB]]) {
    const t = await amel.post('template_apply', { template: k, project_id: P1, name: 'Via ' + k, request_id: rid() });
    ok(t.status === 200 && JSON.stringify(shape(t.studio_id)) === JSON.stringify(shape(ref)) && one(`SELECT view_mode FROM studios WHERE id = ${t.studio_id}`) === one(`SELECT view_mode FROM studios WHERE id = ${ref}`),
      'modèle historique « ' + k + ' » : même Studio que studio_create', [shape(t.studio_id), shape(ref)]);
  }

  step('4. Aperçu : rien n\'est écrit ; dates relatives, fuseau, paramètres');
  let before = counts();
  r = await amel.post('template_preview', { template: 'social', project_id: P1, start: '2027-01-04', timezone: 'Europe/Paris', params: { brand: 'Acme <b>' } });
  const pv = r.preview;
  ok(r.status === 200 && JSON.stringify(counts()) === JSON.stringify(before), 'aucune écriture');
  ok(pv.name === 'Social media — Acme <b>' && pv.view === 'simple' && pv.mapped === true && pv.levels.length === 3 && pv.start === '2027-01-04' && pv.timezone === 'Europe/Paris', 'nom avec le paramètre (texte brut), affichage Simple, étapes complètes', pv);
  ok(pv.levels[0].final === '✅ Approved' && pv.levels[0].to === 'Create' && pv.levels[0].handoff === 'auto' && pv.levels[2].handoff === 'off', 'relais : Plan → Create (auto), Publish sans relais');
  const intro = pv.cards.find((c) => /introduce/.test(c.title));
  ok(intro && intro.title === 'Post: introduce Acme <b>' && intro.publish_at === '2027-01-07T18:00' && intro.column === '💡 Ideas' && intro.checklist === 2, 'carte d\'exemple : titre, date de publication à J+3 18:00, colonne, check-list', intro);
  r = await amel.post('template_preview', { template: 'calendar', start: '2027-02-01', timezone: 'Not/AZone' });
  const weeks = r.preview.cards.filter((c) => /^Post — week/.test(c.title));
  ok(weeks.map((c) => c.title).join('|') === 'Post — week 1|Post — week 2|Post — week 3|Post — week 4' && weeks.map((c) => c.publish_at.slice(0, 10)).join() === '2027-02-02,2027-02-09,2027-02-16,2027-02-23', 'répétition hebdomadaire : semaines 1 à 4, tous les 7 jours', weeks);
  ok(r.preview.timezone === 'Africa/Algiers' && r.preview.cards.length === 9, 'fuseau inconnu : celui de Studioma ; 9 cartes');
  r = await amel.post('template_preview', { template: 'social', examples: false });
  ok(r.preview.cards.length === 0 && r.preview.counts.examples === 4, 'sans cartes d\'exemple : aucune dans l\'aperçu (4 disponibles)');
  ok((await amel.post('template_preview', { template: 'nope' })).status === 404 && (await amel.post('template_preview', { template: 'p999' })).status === 404, 'modèle inconnu : introuvable');

  step('5. Créer un Studio depuis un modèle officiel');
  const REQ = rid();
  before = counts();
  r = await amel.post('template_apply', { template: 'social', project_id: P1, start: '2027-01-04', timezone: 'Europe/Paris', params: { brand: 'Acme' }, request_id: REQ });
  const S1 = r.studio_id;
  ok(r.status === 200 && S1 > 0 && r.project_id === P1 && r.reused === false && r.request_id === REQ, 'Studio créé', r);
  const b1 = await amel.get('board', { studio: S1 });
  ok(b1.studio.name === 'Social media — Acme' && b1.levels.map((l) => l.name).join() === 'Plan,Create,Publish' && b1.view.mode === 'simple', 'nom, niveaux, Mode Simple', b1.view);
  ok(JSON.stringify(shape(S1)[0]) === JSON.stringify(['Plan', '💡', 'iris', 'auto', [['💡 Ideas', 1, 0, '', 'ideas'], ['✍️ Drafting', 0, 0, '', 'progress'], ['👀 Review', 0, 0, '', 'review'], ['✅ Approved', 0, 1, '', 'progress']]]), 'colonnes, principale, finale (relais après la relecture) et étapes', shape(S1)[0]);
  ok(JSON.stringify(shape(S1)[2][4]) === JSON.stringify([['📅 Scheduled', 1, 0, '', 'ready'], ['✔️ Published', 0, 0, 'done', ''], ['🚫 Cancelled', 0, 0, 'cancelled', '']]), 'Done et Cancelled du dernier niveau');
  const cards1 = all(`SELECT * FROM cards WHERE studio_id = ${S1} ORDER BY id`);
  ok(cards1.length === 4 && cards1.every((c) => c.sample === 1 && c.assignee === 0 && c.created_by === amel.id), '4 cartes d\'exemple marquées, sans responsable');
  const ci = cards1.find((c) => /introduce/.test(c.title));
  ok(ci.title === 'Post: introduce Acme' && ci.ctype === 'post' && ci.publish_at === '2027-01-07T18:00' && JSON.parse(ci.platforms).join() === 'instagram,facebook' && /Who we are/.test(ci.body)
    && all(`SELECT text FROM card_checks WHERE card_id = ${ci.id} ORDER BY pos`).map((x) => x.text).join('|') === 'Write the caption|Choose the visual', 'titre, type, date, plateformes, brief, check-list', ci);
  ok(cards1.find((c) => /Carousel/.test(c.title)).due === '2027-01-06', 'échéance relative : J+2');
  ok(all(`SELECT text FROM events WHERE studio_id = ${S1} AND card_id = 0`).some((e) => e.text === 'created this Studio from the template “Social Media Content Management”'), 'historique : créé depuis le modèle');
  ok(counts().studios === before.studios + 1 && counts().projects === before.projects, 'un Studio de plus, aucun projet');
  ok((await amel.get('template_get', { template: 'social' })).template.definition.cards.length === 4, 'le modèle officiel n\'a pas changé');
  // Même demande rejouée (nouvel essai après une coupure) : le même Studio.
  r = await amel.post('template_apply', { template: 'social', project_id: P1, params: { brand: 'Other' }, request_id: REQ });
  ok(r.status === 200 && r.studio_id === S1 && r.reused === true && counts().studios === before.studios + 1, 'même request_id : le Studio déjà créé, rien de recréé', r);
  const PREQ = rid();
  before = counts();
  const par = await Promise.all([0, 1, 2].map(() => amel.post('template_apply', { template: 'tasks', project_id: P1, request_id: PREQ })));
  ok(par.every((x) => x.status === 200) && new Set(par.map((x) => x.studio_id)).size === 1 && counts().studios === before.studios + 1 && par.filter((x) => !x.reused).length === 1, 'trois envois simultanés : un seul Studio', par.map((x) => [x.status, x.studio_id, x.reused]));
  r = await amel.post('template_apply', { template: 'approval', project_id: P1, params: { client: 'Nadia & Co' }, examples: false, request_id: rid() });
  const SA = r.studio_id;
  const bA = await amel.get('board', { studio: SA });
  ok(bA.studio.name === 'Content for Nadia & Co' && bA.cards.length === 0 && bA.levels[0].handoff === 'manual' && bA.levels[1].name === 'Client approval', 'approbation client : relais manuel, aucune carte d\'exemple demandée');
  r = await amel.post('template_apply', { template: 'calendar', project_id: P1, start: '2027-03-01', request_id: rid() });
  ok(all(`SELECT title FROM cards WHERE studio_id = ${r.studio_id}`).length === 9, 'calendrier de 30 jours : 9 cartes planifiées');
  r = await amel.post('template_apply', { template: 'campaign', project_name: 'Spring launch', params: { campaign: 'Spring' }, request_id: rid() });
  ok(r.status === 200 && r.project_id !== P1 && one(`SELECT name FROM projects WHERE id = ${r.project_id}`) === 'Spring launch' && one(`SELECT role FROM project_members WHERE project_id = ${r.project_id} AND uid = ${amel.id}`) === 'owner'
    && one(`SELECT view_mode FROM studios WHERE id = ${r.studio_id}`) === 'advanced', 'nouveau projet créé avec le Studio (propriétaire, affichage Avancé du modèle)');
  ok((await amel.post('template_apply', { template: 'social', request_id: rid() })).status === 400, 'ni projet ni nom de projet : refusé');

  step('5 bis. Chaque modèle officiel se parcourt : relecture avant la colonne finale, relais au bon moment');
  for (const k of ['content', 'kanban', 'social', 'calendar', 'ecommerce', 'approval', 'campaign', 'video', 'portfolio', 'tasks']) {
    const sid = (await amel.post('template_apply', { template: k, project_id: P1, examples: false, request_id: rid() })).studio_id;
    const levels = all(`SELECT * FROM levels WHERE studio_id = ${sid} ORDER BY pos, id`);
    const colsOf = (lid) => all(`SELECT * FROM cols WHERE level_id = ${lid} AND kind <> 'cancelled' ORDER BY pos, id`);
    const where = (id) => one(`SELECT col_id FROM cards WHERE id = ${id}`);
    const wid = (await amel.post('card_create', { col_id: colsOf(levels[0].id).find((c) => c.principal).id, title: 'Walk ' + k })).card.id;
    const trail = [];
    let walked = true;
    for (let i = 0; i < levels.length && walked; i++) {
      const L = levels[i];
      const cs = colsOf(L.id);
      const fi = cs.findIndex((c) => c.id === L.handoff_col);
      // Relais automatique : la relecture vient AVANT la colonne finale (sinon la carte la sauterait).
      if (fi >= 0 && L.handoff === 'auto' && cs[fi].stage === 'review') walked = false;
      const from = cs.findIndex((c) => c.id === where(wid));
      if (from < 0) { walked = false; break; }
      for (const c of cs.slice(from + 1)) {
        await amel.post('card_move', { id: wid, col_id: c.id, index: 0 });
        const next = levels[i + 1] ? colsOf(levels[i + 1].id).find((x) => x.principal) : null;
        if (c.id === L.handoff_col && next && L.handoff === 'manual') {
          trail.push(c.name + ' (wait)');
          if (where(wid) !== c.id) walked = false;
          await amel.post('card_handoff', { id: wid });
        }
        if (c.id === L.handoff_col && next && L.handoff !== 'off') { if (where(wid) !== next.id) walked = false; trail.push('→ ' + next.name); break; }
        if (where(wid) !== c.id) walked = false;
        trail.push(c.name);
        if (c.kind === 'done') break;
      }
    }
    ok(walked && one(`SELECT co.kind FROM cards c JOIN cols co ON co.id = c.col_id WHERE c.id = ${wid}`) === 'done', 'modèle « ' + k + ' » : une carte va du début à « done » ; relais au bon moment', trail);
    if (k === 'approval') {
      const L2 = colsOf(levels[1].id);
      const c2 = (await amel.post('card_create', { col_id: L2.find((c) => c.principal).id, title: 'Waiting card' })).card.id;
      const nx = (await amel.get('board', { studio: sid })).cards.find((c) => c.id === c2).next;
      ok(nx && nx.col === L2.find((c) => c.name.includes('Approved')).id, 'approbation client : depuis « Waiting for client », l\'étape suivante est « Approved »', nx);
    }
  }
  r = await amel.post('template_validate', { definition: { name: 'Skips review', levels: [{ name: 'L', handoff: 'auto', columns: [{ name: 'A' }, { name: 'Review', role: 'final', stage: 'review' }, { name: 'After' }] }, { name: 'M', columns: [{ name: 'B' }] }] } });
  ok(r.valid && r.warnings.some((w) => /review column before the final/.test(w)) && r.warnings.some((w) => /after the final column/.test(w)), 'définition d\'assistant : relecture en colonne finale ou colonnes après la finale signalées', r.warnings);

  step('6. Définitions invalides : refusées proprement, jamais une erreur du serveur');
  const base = (await amel.get('template_get', { template: 'tasks' })).template.definition;
  const bad = [
    ['texte', 'not json'], ['liste', [1, 2]], ['nombre', 42], ['sans nom', { ...base, name: '' }], ['nom non textuel', { ...base, name: { x: 1 } }],
    ['schéma 2', { ...base, schema: 2 }], ['niveaux non liste', { ...base, levels: 'x' }], ['colonnes non liste', { ...base, levels: [{ name: 'L', columns: 'x' }] }],
    ['niveau sans colonne', { ...base, levels: [{ name: 'L', columns: [] }] }], ['rôle inconnu', { ...base, levels: [{ name: 'L', columns: [{ name: 'C', role: 'boss' }] }] }],
    ['deux principales', { ...base, cards: [], levels: [{ name: 'L', columns: [{ name: 'A', role: 'principal' }, { name: 'B', role: 'principal' }] }] }],
    ['étape inconnue', { ...base, cards: [], levels: [{ name: 'L', columns: [{ name: 'A', stage: 'done' }] }] }],
    ['carte dans une colonne inconnue', { ...base, cards: [{ title: 'x', column: 'nowhere' }] }],
    ['clé en double', { ...base, cards: [], levels: [{ key: 'a', name: 'L', columns: [{ key: 'x', name: 'A' }] }, { key: 'a', name: 'M', columns: [{ key: 'x', name: 'B' }] }] }],
    ['clé invalide', { ...base, cards: [], levels: [{ key: 'Not a slug!', name: 'L', columns: [{ name: 'A' }] }] }],
    ['relais vers lui-même', { ...base, cards: [], levels: [{ key: 'a', name: 'L', handoff_to: 'a', columns: [{ name: 'A' }] }] }],
    ['trop de niveaux', { ...base, cards: [], levels: Array.from({ length: 9 }, (_, i) => ({ name: 'L' + i, columns: [{ name: 'C' }] })) }],
    ['trop de cartes une fois répétées', { ...base, cards: Array.from({ length: 5 }, () => ({ title: 't', column: base.levels[0].columns[0].key, repeat: { every_days: 1, times: 12 } })) }],
    ['date relative hors limites', { ...base, cards: [{ title: 't', column: base.levels[0].columns[0].key, due_in_days: 9999 }] }],
    ['heure invalide', { ...base, cards: [{ title: 't', column: base.levels[0].columns[0].key, publish_time: '25:99' }] }],
    ['plateforme inconnue', { ...base, cards: [{ title: 't', column: base.levels[0].columns[0].key, platforms: ['myspace'] }] }],
    ['paramètre réservé', { ...base, params: [{ key: 'n', label: 'N' }] }],
    ['trop grand', { ...base, description: 'x'.repeat(70000) }],
  ];
  for (const [label, d] of bad) {
    const v = await amel.post('template_validate', { definition: d });
    ok(v.status === 200 && v.valid === false && v.errors.length > 0 && v.definition === null, 'validation : ' + label + ' → refusée', v.errors || v);
  }
  r = await amel.post('template_validate', { definition: { ...base, levels: [{ name: 'L', columns: [{ name: 'A', role: 'boss' }, { name: 'B', stage: 'zzz' }] }], cards: [] } });
  ok(r.errors.some((e) => e.startsWith('levels[0].columns[0].role')) && r.errors.some((e) => e.startsWith('levels[0].columns[1].stage')), 'erreurs avec leur chemin', r.errors);
  r = await amel.post('template_validate', { definition: { ...base, surprise: 1, studio: { view: 'simple', hack: true } } });
  ok(r.valid === true && r.warnings.some((w) => /surprise/.test(w)) && r.warnings.some((w) => /studio\.hack/.test(w)) && !('surprise' in r.definition), 'champs inconnus : ignorés, avec un avertissement');
  r = await amel.post('template_validate', { definition: { name: 'No stages', levels: [{ name: 'L', columns: [{ name: 'A' }, { name: 'B' }] }] } });
  ok(r.valid && r.definition.levels[0].columns[0].role === 'principal' && r.warnings.some((w) => /Simple Mode/.test(w)), 'sans colonne principale : la première le devient ; sans étapes : avertissement');
  r = await amel.post('template_validate', { definition: { name: 'Hostile <img src=x onerror=alert(1)>', builtin: 'content', levels: [{ name: 'L', columns: [{ name: '<script>x</script>' }] }] } });
  ok(r.valid && !('builtin' in r.definition) && r.definition.levels[0].columns[0].name === '<script>x</script>', 'texte gardé tel quel (échappé à l\'affichage) ; « builtin » d\'une définition ignoré');
  before = counts();
  for (const [label, d] of bad.slice(0, 6)) {
    const s = await amel.post('template_save', { definition: d });
    const p = await amel.post('template_preview', { definition: d });
    ok(s.status === 400 && s.error === 'invalid' && Array.isArray(s.errors) && p.status === 400, 'enregistrement et aperçu : ' + label + ' → 400', [s.status, p.status]);
  }
  const raw = await amel.call('template_validate', '{"definition": {"name": "x", "levels": [{"name": "L", "columns": [{"name": "A"}]}]');
  ok(raw.status === 400 || raw.status === 200, 'corps JSON tronqué : réponse propre (' + raw.status + ')');
  ok(JSON.stringify(counts()) === JSON.stringify(before) && one('SELECT COUNT(*) FROM templates') === 0, 'rien n\'a été écrit');

  step('7. Modèles personnels : brouillon, approbation, versions, autres comptes');
  const karim = await signup('Karim Benali', 'karim@test.example');
  const nadia = await signup('Nadia Client', 'nadia@test.example');
  const myDef = { schema: 1, name: 'My weekly reels', description: 'Two reels a week.', category: 'social', studio: { name: 'Reels {{brand}}', view: 'simple' },
    params: [{ key: 'brand', label: 'Brand', default: 'us' }],
    levels: [{ key: 'make', name: 'Make', icon: '🎬', color: 'coral', handoff: 'auto', columns: [{ key: 'ideas', name: 'Ideas', role: 'principal', stage: 'ideas' }, { key: 'edit', name: 'Edit', stage: 'progress' }, { key: 'ok', name: 'OK', role: 'final', stage: 'review' }] },
      { key: 'ship', name: 'Ship', icon: '🚀', color: 'green', handoff: 'off', columns: [{ key: 'sched', name: 'Scheduled', role: 'principal', stage: 'ready' }, { key: 'done', name: 'Done', role: 'done' }] }],
    cards: [{ title: 'Reel {{n}} for {{brand}}', column: 'ideas', type: 'reel', publish_in_days: 2, repeat: { every_days: 3, times: 2 } }] };
  r = await amel.post('template_save', { definition: myDef });
  const T1 = r.template.id;
  ok(r.status === 200 && r.template.ref === 'p' + T1 && r.template.status === 'draft' && r.template.version === 1 && r.template.source === 'user', 'enregistré en brouillon (version 1)', r.template);
  ok((await amel.post('template_apply', { template: 'p' + T1, project_id: P1, request_id: rid() })).status === 403, 'brouillon : ne peut pas être appliqué');
  r = await amel.post('template_approve', { id: T1 });
  ok(r.template.status === 'ready', 'approuvé');
  const defBefore = one(`SELECT definition FROM templates WHERE id = ${T1}`);
  r = await amel.post('template_apply', { template: 'p' + T1, project_id: P1, params: { brand: 'Zed' }, start: '2027-05-01', request_id: rid() });
  const SP = r.studio_id;
  ok(r.status === 200 && one(`SELECT name FROM studios WHERE id = ${SP}`) === 'Reels Zed' && all(`SELECT title, publish_at FROM cards WHERE studio_id = ${SP} ORDER BY id`).map((c) => c.title + '@' + c.publish_at).join('|') === 'Reel 1 for Zed@2027-05-03T09:00|Reel 2 for Zed@2027-05-06T09:00', 'appliqué : paramètres et répétitions');
  ok(one(`SELECT definition FROM templates WHERE id = ${T1}`) === defBefore && one(`SELECT version FROM templates WHERE id = ${T1}`) === 1, 'appliquer ne modifie jamais le modèle');
  r = await amel.post('template_save', { id: T1, definition: { ...myDef, name: 'My weekly reels v2' } });
  ok(r.template.version === 2 && r.template.status === 'draft', 'modifié : version 2, brouillon à approuver de nouveau');
  ok((await amel.post('template_apply', { template: 'p' + T1, project_id: P1, request_id: rid() })).status === 403, 'version modifiée non approuvée : refusée');
  r = await amel.post('template_save', { id: T1, definition: myDef, approve: true });
  ok(r.template.version === 3 && r.template.status === 'ready', 'modifié et approuvé dans l\'application : version 3 prête');
  r = await amel.get('templates');
  ok(r.mine.length === 1 && r.mine[0].name === 'My weekly reels' && r.mine[0].cards === 2, 'listé dans « mine »');
  ok((await karim.get('templates')).mine.length === 0, 'un autre compte ne le voit pas');
  ok([await karim.get('template_get', { template: 'p' + T1 }), await karim.post('template_apply', { template: 'p' + T1, project_name: 'Hijack', request_id: rid() }), await karim.post('template_approve', { id: T1 }),
    await karim.post('template_delete', { id: T1 }), await karim.post('template_save', { id: T1, definition: myDef }), await karim.post('template_preview', { template: 'p' + T1 })].every((x) => x.status === 404), 'un autre compte : introuvable pour lire, appliquer, approuver, modifier, supprimer');
  ok(one(`SELECT COUNT(*) FROM projects WHERE name = 'Hijack'`) === 0, 'aucun projet créé par la tentative');

  step('8. Droits : seuls les responsables du projet créent un Studio depuis un modèle');
  await invite(amel, P1, karim, 'collaborator');
  await invite(amel, P1, nadia, 'viewer');
  before = counts();
  ok((await karim.post('template_apply', { template: 'social', project_id: P1, request_id: rid() })).status === 403 && (await nadia.post('template_apply', { template: 'tasks', project_id: P1, request_id: rid() })).status === 403, 'collaborateur et viewer : refusés');
  ok((await karim.post('template_preview', { template: 'social', project_id: P1 })).status === 403, 'aperçu dans ce projet : refusé aussi');
  ok((await karim.post('studio_template_save', { studio: S1, name: 'Steal' })).status === 403, 'enregistrer le Studio comme modèle : réservé aux responsables');
  ok(JSON.stringify(counts()) === JSON.stringify(before), 'rien de créé');

  step('9. Studio enregistré comme modèle : structure seulement, aucune donnée privée');
  // Un Studio bien rempli : textes, responsables, dates, commentaires, validations, fichiers, collaborateurs.
  const bS = await amel.get('board', { studio: S1 });
  const plain = bS.cards.find((c) => /Story/.test(c.title));
  await amel.post('card_save', { id: plain.id, body: '<p>Secret client brief: launch price 49 €, contact ceo@acme.example</p>', script: '<p>Private script</p>', caption: 'Private caption', direction: 'Private direction',
    assignee: karim.id, due: '2027-01-20', publish_url: 'https://acme.example/private', tags: ['confidential'], members: [karim.id] });
  await amel.post('comment_add', { card_id: plain.id, text: 'Internal note: budget is tight' });
  await amel.post('check_save', { card_id: plain.id, text: 'Call the client' });
  sql(`UPDATE studios SET description = 'Studio private description' WHERE id = ${S1}`);
  const snapS1 = JSON.stringify([shape(S1), all(`SELECT * FROM cards WHERE studio_id = ${S1} ORDER BY id`)]);
  r = await amel.post('studio_template_save', { studio: S1, name: 'From my Studio', category: 'social', examples: true });
  const T2 = r.template.id;
  const def2 = JSON.parse(one(`SELECT definition FROM templates WHERE id = ${T2}`));
  const txt = JSON.stringify(def2);
  ok(r.status === 200 && r.template.status === 'ready' && r.template.source === 'studio', 'enregistré (prêt : la personne agit dans l\'application)');
  ok(JSON.stringify(def2.levels.map((l) => [l.name, l.handoff, l.columns.map((c) => [c.name, c.role, c.stage])])) === JSON.stringify(shape(S1).map((l) => [l[0], l[3], l[4].map((c) => [c[0], c[1] ? 'principal' : c[2] ? 'final' : c[3], c[4]])])), 'niveaux, colonnes, rôles, relais et étapes repris', def2.levels);
  ok(def2.studio.view === 'simple' && def2.studio.name === '' && def2.studio.description === '', 'affichage repris ; ni le nom ni la description du Studio');
  ok(!/Secret|ceo@acme|Private|Internal note|budget|acme\.example|confidential|2027-01-20|Karim|karim@|Social media — Acme/.test(txt), 'aucun texte, commentaire, lien, tag, date, personne ni nom du Studio', txt.slice(0, 400));
  const storyEx = def2.cards.find((c) => /Story/.test(c.title));
  ok(def2.cards.length === 4 && storyEx && storyEx.checklist.join() === 'Call the client' && storyEx.type === 'story' && storyEx.brief === '' && storyEx.due_in_days === null && storyEx.platforms.length === 0, 'exemples : titre, type et check-list seulement', storyEx);
  ok(JSON.stringify([shape(S1), all(`SELECT * FROM cards WHERE studio_id = ${S1} ORDER BY id`)]) === snapS1, 'le Studio d\'origine n\'a pas changé');
  r = await amel.post('studio_template_save', { studio: S1, name: 'Structure only' });
  ok(JSON.parse(one(`SELECT definition FROM templates WHERE id = ${r.template.id}`)).cards.length === 0, 'sans « examples » : aucune carte');
  r = await amel.post('template_apply', { template: 'p' + T2, project_id: P1, request_id: rid() });
  const S2 = r.studio_id;
  const ids1 = all(`SELECT id FROM cols WHERE studio_id = ${S1}`).map((x) => x.id);
  ok(JSON.stringify(shape(S2)) === JSON.stringify(shape(S1)) && all(`SELECT id FROM cols WHERE studio_id = ${S2}`).every((x) => !ids1.includes(x.id)), 'réappliqué : même structure, identifiants tous nouveaux');
  const lv = all(`SELECT * FROM levels WHERE studio_id = ${S2} ORDER BY pos`);
  ok(lv[0].handoff_col > 0 && all(`SELECT studio_id FROM cols WHERE id IN (${lv.map((l) => l.handoff_col).filter(Boolean).join(',')})`).every((c) => c.studio_id === S2), 'colonnes finales du nouveau Studio : les siennes');
  ok(!all(`SELECT body, caption, assignee FROM cards WHERE studio_id = ${S2}`).some((c) => /Secret|Private/.test(c.body + c.caption) || c.assignee), 'nouvelles cartes sans aucune donnée de l\'ancien Studio');
  // Relais vers un niveau choisi : la clé devient le nouvel identifiant.
  const hop = { name: 'Hop', levels: [{ key: 'a', name: 'A', handoff_to: 'c', columns: [{ key: 'a1', name: 'A1' }, { key: 'a2', name: 'A2', role: 'final' }] }, { key: 'b', name: 'B', columns: [{ key: 'b1', name: 'B1' }] }, { key: 'c', name: 'C', columns: [{ key: 'c1', name: 'C1' }] }] };
  const T3 = (await amel.post('template_save', { definition: hop, approve: true })).template.id;
  r = await amel.post('template_apply', { template: 'p' + T3, project_id: P1, request_id: rid() });
  const lh = all(`SELECT * FROM levels WHERE studio_id = ${r.studio_id} ORDER BY pos`);
  ok(lh[0].handoff_level === lh[2].id, 'relais vers le niveau C : identifiant du nouveau niveau');
  r = await amel.post('studio_template_save', { studio: r.studio_id, name: 'Hop again' });
  ok(JSON.parse(one(`SELECT definition FROM templates WHERE id = ${r.template.id}`)).levels[0].handoff_to === 'l' + lh[2].id, 'Studio → modèle : le relais choisi est gardé');
  ok((await amel.post('template_delete', { id: r.template.id })).status === 200 && one(`SELECT COUNT(*) FROM templates WHERE id = ${r.template.id}`) === 0, 'modèle supprimé');
  // Niveau d'une seule colonne, à la fois arrivée et colonne finale : rien ne se perd à l'aller-retour.
  const solo = { name: 'Solo column', levels: [{ key: 'a', name: 'A', columns: [{ key: 'only', name: 'Only', role: 'final' }] }, { key: 'b', name: 'B', columns: [{ key: 'b1', name: 'B1' }, { key: 'b2', name: 'Done', role: 'done' }] }] };
  const TS = (await amel.post('template_save', { definition: solo, approve: true })).template.id;
  const SS = (await amel.post('template_apply', { template: 'p' + TS, project_id: P1, request_id: rid() })).studio_id;
  const la = all(`SELECT * FROM levels WHERE studio_id = ${SS} ORDER BY pos`)[0];
  const onlyCol = all(`SELECT * FROM cols WHERE level_id = ${la.id}`)[0];
  ok(onlyCol.principal === 1 && la.handoff_col === onlyCol.id, 'colonne unique : elle reçoit les cartes et les passe au niveau suivant');
  r = await amel.post('studio_template_save', { studio: SS, name: 'Solo again' });
  const SS2 = (await amel.post('template_apply', { template: 'p' + r.template.id, project_id: P1, request_id: rid() })).studio_id;
  ok(JSON.stringify(shape(SS2)) === JSON.stringify(shape(SS)), 'Studio → modèle → Studio : même structure', [shape(SS), shape(SS2)]);
  // Un responsable (pas propriétaire) enregistre la structure, jamais les cartes du projet.
  const mona = await signup('Mona Manager', 'mona@test.example');
  await invite(amel, P1, mona, 'manager');
  r = await mona.post('studio_template_save', { studio: S1, name: 'Mona copy', examples: true });
  const r2 = await mona.post('studio_template_save', { studio: S1, name: 'Mona structure' });
  ok(r.status === 403 && r2.status === 200 && JSON.parse(one(`SELECT definition FROM templates WHERE id = ${r2.template.id}`)).cards.length === 0, 'responsable : la structure oui, les cartes d\'exemple du projet non (propriétaire seulement)');

  step('10. Parcours : les cartes d\'exemple ne rapportent rien tant qu\'on ne les modifie pas');
  await amel.get('journey');
  const sampleIds = all(`SELECT id FROM cards WHERE studio_id = ${SP} ORDER BY id`).map((x) => x.id);
  ok(one(`SELECT COUNT(*) FROM xp_transactions WHERE ikey IN (${sampleIds.map((i) => "'card:" + i + "'").join(',')})`) === 0, 'aucun XP pour les cartes d\'exemple');
  await amel.post('card_save', { id: sampleIds[0], body: '<p>' + 'A real script for this reel, with enough words to count as content. '.repeat(3) + '</p>' });
  ok(one(`SELECT sample FROM cards WHERE id = ${sampleIds[0]}`) === 0 && one(`SELECT sample FROM cards WHERE id = ${sampleIds[1]}`) === 1, 'carte modifiée : devient une vraie carte (les autres restent des exemples)');
  await amel.get('journey');
  ok(one(`SELECT COUNT(*) FROM xp_transactions WHERE ikey = 'card:${sampleIds[0]}'`) === 1, 'elle compte désormais pour le parcours');
  await amel.post('check_save', { card_id: sampleIds[1], text: 'My own step' });
  ok(one(`SELECT sample FROM cards WHERE id = ${sampleIds[1]}`) === 0, 'check-list modifiée : vraie carte aussi');
  const reel = one(`SELECT id FROM cards WHERE studio_id = ${S1} AND sample = 1 ORDER BY id LIMIT 1`);
  const dup = (await amel.post('card_duplicate', { id: reel })).id;
  await amel.get('journey');
  ok(dup > 0 && one(`SELECT sample FROM cards WHERE id = ${dup}`) === 1 && one(`SELECT COUNT(*) FROM xp_transactions WHERE ikey = 'card:${dup}'`) === 0, 'copie d\'une carte d\'exemple : reste un exemple, sans XP');
  ok(one(`SELECT COUNT(*) FROM xp_transactions WHERE ikey LIKE 'card:%' AND ikey IN (SELECT 'card:' || id FROM cards WHERE sample = 1)`) === 0, 'aucune carte d\'exemple n\'a d\'XP');

  step('11. Formule appliquée : l\'aperçu prévient, la création est refusée, rien n\'est créé');
  const cfg = fs.readFileSync(CFG, 'utf8');
  fs.writeFileSync(CFG, cfg.replace("define('STM_PLANS_ENFORCED', false);", "define('STM_PLANS_ENFORCED', true);"));
  ok(await until(async () => (await amel.post('template_preview', { template: 'social', project_id: P1 })).preview.plan.length > 0), 'Free : l\'aperçu signale la limite de Studios');
  before = counts();
  r = await amel.post('template_apply', { template: 'social', project_id: P1, request_id: rid() });
  ok(r.status === 402 && r.error === 'plan_limit' && JSON.stringify(counts()) === JSON.stringify(before), 'création refusée (402) ; ni Studio, ni niveau, ni carte', r);
  r = await amel.post('template_apply', { template: 'social', project_name: 'Another project', request_id: rid() });
  ok(r.status === 402 && JSON.stringify(counts()) === JSON.stringify(before) && one(`SELECT COUNT(*) FROM projects WHERE name = 'Another project'`) === 0, 'nouveau projet refusé aussi : rien de créé');
  const fresh = await signup('Sami Fresh', 'sami@test.example');
  sql(`INSERT OR REPLACE INTO usage_counters (uid, period, metric, n) VALUES (${fresh.id}, '${new Date().toISOString().slice(0, 7)}', 'cards', 28)`);
  r = await fresh.post('template_preview', { template: 'social' });
  ok(r.preview.plan.some((m) => /example cards/.test(m)), 'cartes du mois presque épuisées : l\'aperçu propose de créer sans exemples', r.preview.plan);
  before = counts();
  r = await fresh.post('template_apply', { template: 'social', project_name: 'Fresh', request_id: rid() });
  ok(r.status === 402 && JSON.stringify(counts()) === JSON.stringify(before), 'avec exemples : refusé, tout est annulé (projet compris)');
  r = await fresh.post('template_apply', { template: 'social', project_name: 'Fresh', examples: false, request_id: rid() });
  ok(r.status === 200 && one(`SELECT COUNT(*) FROM cards WHERE studio_id = ${r.studio_id}`) === 0, 'sans exemples : créé');
  sql(`DELETE FROM usage_counters WHERE uid = ${fresh.id}`);
  fs.writeFileSync(CFG, cfg);
  ok(await until(async () => (await amel.post('template_preview', { template: 'social', project_id: P1 })).preview.plan.length === 0), 'formules rétablies comme pour les autres tests');

  step('12. Serveur MCP : lire, vérifier, prévisualiser, brouillon, appliquer après approbation');
  const AT = (await amel.post('ai_token_create', { name: 'Templates' })).token;
  let t = await tool(AT, 'list_templates', {});
  ok(!t.error && t.data.official.length === 11 && t.data.mine.some((m) => m.template === 'p' + T1 && m.status === 'ready'), 'list_templates : officiels et personnels avec leur statut', t.text && t.text.slice(0, 200));
  t = await tool(AT, 'list_templates', { category: 'video' });
  ok(!t.error && t.data.official.map((x) => x.template).join() === 'video', 'filtre par catégorie');
  t = await tool(AT, 'list_templates', { category: 'nope' });
  ok(t.error === true, 'catégorie inconnue : refusée avec la liste des choix');
  t = await tool(AT, 'get_template', { template: 'approval' });
  ok(!t.error && t.data.definition.levels[1].name === 'Client approval' && t.data.official === true, 'get_template : définition complète');
  const aiDef = { schema: 1, name: 'AI podcast flow', category: 'other', studio: { view: 'simple' },
    levels: [{ key: 'rec', name: 'Record', columns: [{ key: 'todo', name: 'To record', role: 'principal', stage: 'ideas' }, { key: 'cut', name: 'Editing', stage: 'progress' }, { key: 'out', name: 'Out', role: 'done' }] }],
    cards: [{ title: 'Episode {{n}}', column: 'todo', type: 'podcast', repeat: { every_days: 7, times: 3 } }] };
  t = await tool(AT, 'validate_template', { definition: { ...aiDef, levels: [{ name: 'Bad', columns: [{ name: 'X', role: 'admin' }] }] } });
  ok(!t.error && t.data.valid === false && t.data.errors.some((e) => /role/.test(e)), 'validate_template : structure invalide signalée, sans erreur', t.data);
  t = await tool(AT, 'validate_template', { definition: aiDef });
  const okType = t.data.valid || t.data.errors.some((e) => /type/.test(e));
  ok(!t.error && okType, 'validate_template : définition vérifiée', t.data && t.data.errors);
  if (!t.data.valid) aiDef.cards[0].type = 'video';
  t = await tool(AT, 'preview_template', { definition: aiDef, start: '2027-06-01' });
  ok(!t.error && t.data.preview.cards.length === 3 && t.data.preview.levels[0].columns.length === 3, 'preview_template : aperçu d\'une définition', t.text && t.text.slice(0, 200));
  before = counts();
  t = await tool(AT, 'save_template_draft', { definition: aiDef });
  const TA = +t.data.template.slice(1);
  ok(!t.error && t.data.status === 'draft' && one(`SELECT source FROM templates WHERE id = ${TA}`) === 'ai' && /templates\?review=/.test(t.data.review_url), 'save_template_draft : brouillon personnel, lien pour le relire', t.data);
  t = await tool(AT, 'save_template_draft', { definition: { name: '' } });
  ok(t.error === true && /not valid/.test(t.text), 'brouillon invalide : refusé avec les erreurs', t.text);
  t = await tool(AT, 'apply_template', { template: 'p' + TA, project_id: P1, request_id: rid() });
  ok(t.error === true && /draft/.test(t.text) && JSON.stringify(counts()) === JSON.stringify(before), 'apply_template d\'un brouillon : refusé, rien de créé', t.text);
  t = await tool(AT, 'apply_template', { template: 'tasks', project_id: P1 });
  ok(t.error === true && /request_id/.test(t.text), 'apply_template sans request_id : refusé', t.text);
  await amel.post('template_approve', { id: TA });
  const MREQ = rid();
  t = await tool(AT, 'apply_template', { template: 'p' + TA, project_id: P1, request_id: MREQ, start: '2027-06-01' });
  ok(!t.error && t.data.studio_id > 0 && t.data.already_created === false && t.data.studio && /studio\//.test(t.data.url), 'approuvé dans l\'application : appliqué par l\'assistant', t.text && t.text.slice(0, 200));
  const t2 = await tool(AT, 'apply_template', { template: 'p' + TA, project_id: P1, request_id: MREQ });
  ok(!t2.error && t2.data.studio_id === t.data.studio_id && t2.data.already_created === true, 'même request_id : le même Studio');
  const verTA = one(`SELECT definition || version || status FROM templates WHERE id = ${TA}`);
  t = await tool(AT, 'save_template_draft', { template_id: TA, definition: { ...aiDef, name: 'AI podcast flow v2' } });
  const TB = +String(t.data && t.data.template).slice(1);
  ok(!t.error && t.data.new_draft === true && TB !== TA && t.data.status === 'draft' && one(`SELECT source FROM templates WHERE id = ${TB}`) === 'ai', 'modèle approuvé : l\'assistant ne le modifie pas, sa proposition devient un nouveau brouillon', t.data);
  ok(one(`SELECT definition || version || status FROM templates WHERE id = ${TA}`) === verTA, 'l\'original approuvé reste intact et utilisable');
  t = await tool(AT, 'apply_template', { template: 'p' + TB, project_id: P1, request_id: rid() });
  ok(t.error === true, 'la nouvelle proposition attend l\'approbation');
  t = await tool(AT, 'save_template_draft', { template_id: TB, definition: { ...aiDef, name: 'AI podcast flow v3' } });
  ok(!t.error && t.data.new_draft === false && t.data.template === 'p' + TB && t.data.version === 2, 'brouillon de l\'assistant : modifié sur place (version 2)');
  const v1 = one(`SELECT definition || version || status || source FROM templates WHERE id = ${T1}`);
  t = await tool(AT, 'save_template_draft', { template_id: T1, definition: aiDef });
  ok(!t.error && t.data.new_draft === true && one(`SELECT definition || version || status || source FROM templates WHERE id = ${T1}`) === v1, 'modèle écrit et approuvé par la personne : jamais remplacé par l\'assistant');
  const MT = (await mona.post('ai_token_create', { name: 'M' })).token;
  t = await tool(MT, 'save_studio_as_template', { studio_id: S1, name: 'Mona AI copy', include_examples: true });
  ok(t.error === true && /owner/.test(t.text), 'assistant d\'un responsable : pas de cartes d\'exemple du projet', t.text);
  t = await tool(AT, 'save_studio_as_template', { studio_id: S1, name: 'AI copy of my Studio', include_examples: true });
  ok(!t.error && t.data.status === 'draft' && !/Secret|Private|ceo@acme/.test(one(`SELECT definition FROM templates WHERE id = ${t.data.template.slice(1)}`)), 'save_studio_as_template : brouillon, sans données privées');
  const KT = (await karim.post('ai_token_create', { name: 'K' })).token;
  t = await tool(KT, 'get_template', { template: 'p' + T1 });
  const t3 = await tool(KT, 'apply_template', { template: 'social', project_id: P1, request_id: rid() });
  ok(t.error === true && t3.error === true, 'assistant d\'un autre compte : modèle introuvable ; collaborateur : création refusée');

  step('12 bis. Compte supprimé : ses modèles et ses demandes de création aussi');
  await fresh.post('template_save', { definition: myDef });
  ok(one(`SELECT COUNT(*) FROM templates WHERE owner_uid = ${fresh.id}`) === 1 && one(`SELECT COUNT(*) FROM template_runs WHERE uid = ${fresh.id}`) >= 1, 'avant : un modèle et une demande enregistrés');
  r = await fresh.post('account_delete', { password: 'a-solid-password' });
  ok(r.status === 200 && one(`SELECT COUNT(*) FROM templates WHERE owner_uid = ${fresh.id}`) === 0 && one(`SELECT COUNT(*) FROM template_runs WHERE uid = ${fresh.id}`) === 0, 'après : plus rien', r);

  /* ================================================================ navigateur */
  const browser = await chromium.launch();
  const desk = { viewport: { width: 1360, height: 900 } };
  const errors = [], csp = [];
  const watch = (p, who) => {
    p.on('pageerror', (e) => errors.push(who + ': ' + e.message));
    p.on('console', (m) => { if (m.type() === 'error' && !/Failed to load resource/.test(m.text())) errors.push(who + ': ' + m.text()); if (/Content Security Policy/.test(m.text())) csp.push(m.text()); });
  };
  const login = async (ctx, email) => {
    await ctx.request.post(API + '?action=login', { data: { email, password: 'a-solid-password' }, headers: { 'X-Requested-With': 'studioma' } });
    sql('DELETE FROM rate');
    const p = await ctx.newPage();
    watch(p, email);
    return p;
  };

  step('13. Navigateur : bibliothèque, filtres, aperçu');
  const ctx = await browser.newContext(desk);
  const page = await login(ctx, 'amel@test.example');
  await page.goto(A + '#/templates');
  await page.waitForSelector('.tpl-card');
  ok(await page.locator('.tpl-card').count() >= 11 && await page.locator('h1', { hasText: 'Templates' }).count() === 1, 'bibliothèque : les modèles officiels');
  await page.click('.tpl-filters button[data-cat="video"]');
  ok(await page.locator('.tpl-card:visible').count() === 1 && /Video Production/.test(await page.locator('.tpl-card:visible').innerText()), 'filtre Video : un modèle');
  ok(await page.locator('.tpl-filters button[data-cat="video"][aria-pressed="true"]').count() === 1, 'filtre actif annoncé (aria-pressed)');
  await page.click('.tpl-filters button[data-cat=""]');
  await page.locator('.tpl-card', { hasText: 'Client Content Approval' }).locator('button[data-act="tpl-preview"]').click();
  await page.waitForSelector('.tpl-preview .tpv-level');
  const pvText = await page.locator('.tpl-preview').innerText();
  ok(/Client approval/.test(pvText) && /Waiting for client/.test(pvText) && /manual/i.test(pvText) && /Review/.test(pvText), 'aperçu : niveaux, colonnes, relais, étapes', pvText.slice(0, 300));
  ok(/Example cards/.test(pvText) && /Post for the client: product highlight/.test(pvText), 'aperçu : cartes d\'exemple avec le paramètre par défaut');

  step('14. Navigateur : « Use template » → Studio en Mode Simple, puis en Mode Avancé');
  await page.click('.tpl-preview button[data-act="tpl-use"]');
  await page.waitForSelector('form[data-form="tpl-apply"]');
  ok(await page.getAttribute('form[data-form="tpl-apply"] input[name=name]', 'placeholder') === 'Content for the client', 'nom du Studio proposé : celui du modèle, avec la valeur par défaut');
  ok(await page.locator('form[data-form="tpl-apply"] input[name=request_id]').inputValue().then((v) => /^[A-Za-z0-9_-]{8,64}$/.test(v)), 'identifiant de demande prêt (nouvel essai sans doublon)');
  await page.selectOption('form[data-form="tpl-apply"] select[name=project_id]', String(P1));
  await page.fill('form[data-form="tpl-apply"] input[name="param.client"]', 'Studio Lina');
  await page.fill('form[data-form="tpl-apply"] input[name=start]', '2027-09-01');
  const nBefore = counts().studios;
  await page.click('form[data-form="tpl-apply"] button[type=submit]');
  await page.waitForSelector('.slane, .board-tools', { timeout: 15000 });
  await page.waitForTimeout(600);
  const newSid = one(`SELECT MAX(id) FROM studios`);
  ok(counts().studios === nBefore + 1 && one(`SELECT name FROM studios WHERE id = ${newSid}`) === 'Content for Studio Lina' && page.url().includes('studio/' + newSid), 'Studio créé et ouvert', page.url());
  let boardText = await page.locator('main').innerText();
  ok(/Ideas|In progress|Review|Ready/.test(boardText) && /Post for Studio Lina/.test(boardText), 'Mode Simple : étapes et carte d\'exemple', boardText.slice(0, 300));
  await page.click('button[data-act="view-mode"][data-mode="advanced"]');
  await page.waitForSelector('.board-tools');
  await page.waitForTimeout(400);
  boardText = await page.locator('main').innerText();
  ok(/Waiting for client/.test(boardText) && /Client approval/.test(boardText), 'Mode Avancé : vraies colonnes et niveaux', boardText.slice(0, 300));

  step('15. Navigateur : mes modèles, approbation d\'un brouillon, « Save as template »');
  await page.goto(A + '#/templates?review=' + TB);
  await page.waitForSelector('.tpl-preview');
  ok(/Draft/i.test(await page.locator('.tpl-preview').innerText()) && await page.locator('.tpl-preview button[data-act="tpl-approve"]').count() === 1, 'brouillon d\'assistant : relecture et bouton Approve');
  await page.click('.tpl-preview button[data-act="tpl-approve"]');
  ok(await until(async () => one(`SELECT status FROM templates WHERE id = ${TB}`) === 'ready' && one(`SELECT approved_version FROM templates WHERE id = ${TB}`) === one(`SELECT version FROM templates WHERE id = ${TB}`)), 'approuvé depuis l\'application');
  await page.goto(A + '#/studio/' + S1);
  await page.waitForSelector('[data-act="studio-menu"]');
  await page.click('[data-act="studio-menu"]');
  await page.click('.menu-item:has-text("Save as template")');
  await page.waitForSelector('form[data-form="studio-template"]');
  await page.fill('form[data-form="studio-template"] input[name=name]', 'Saved from the board');
  const nT = one('SELECT COUNT(*) FROM templates');
  await page.click('form[data-form="studio-template"] button[type=submit]');
  ok(await until(async () => one('SELECT COUNT(*) FROM templates') === nT + 1) && one(`SELECT name FROM templates ORDER BY id DESC LIMIT 1`) === 'Saved from the board', 'Studio enregistré comme modèle depuis son menu');

  step('16. Navigateur : téléphone, droite à gauche, aucun texte interprété');
  await amel.post('template_save', { definition: { name: '<img src=x onerror="window.__x=1">', levels: [{ name: '<b>L</b>', columns: [{ name: 'C' }] }] }, approve: true });
  const phone = await browser.newContext({ viewport: { width: 375, height: 760 }, isMobile: true, hasTouch: true });
  const pp = await login(phone, 'amel@test.example');
  await pp.goto(A + '#/templates');
  await pp.waitForSelector('.tpl-card');
  ok(await pp.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), 'téléphone 375 px : aucun défilement horizontal');
  await pp.click('.tpl-tabs button[data-tab="mine"]');
  await pp.waitForTimeout(300);
  ok(await pp.evaluate(() => window.__x === undefined) && await pp.locator('.tpl-card img').count() === 0, 'nom hostile affiché comme du texte');
  await pp.evaluate(() => { document.documentElement.dir = 'rtl'; });
  ok(await pp.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), 'droite à gauche : mise en page intacte');
  await browser.close();
  ok(errors.length === 0, 'aucune erreur JavaScript', errors);
  ok(csp.length === 0, 'aucune violation de la CSP', csp);

  console.log(failed ? `\n${failed} échec(s)` : '\nTout est vert.');
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
