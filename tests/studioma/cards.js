/*
 * Carte intelligente (module 02 : studioma/lib/cardflow.php, assets/card.js), sur le faux hébergement de run.sh avec
 * SIMPLE=1 (réglage de production) :
 *   schéma v16 (migration additive) ; carte créée avec son seul titre, type facultatif (Post, Task…), rien d'inventé ;
 *   carte d'avant le module ouverte sans perte ; script, légende et direction créative (nettoyés, historique, copie) ;
 *   prochaines actions (une seule règle) selon l'étape, le type, les droits, la validation, le relais et le Studio
 *   correspondant ou non — chaque action proposée réussit pour cette personne, rien de ce que le serveur refuserait
 *   n'est proposé ; étape du tableau (Mode Simple) = celle du panneau ; « publié » jamais automatique ; Task jamais
 *   « publiée » ni dans « publié par type » ; serveur MCP compatible (nouveaux champs, actions conseillées) ;
 *   boîte à idées privée (isolement, rangement dans un Studio par la création de carte habituelle, idée gardée si refus) ;
 *   navigateur : six parties, Mode Simple et Mode Avancé, prochaine action exécutée, fin confirmée, échec
 *   d'enregistrement sans perte puis « Retry », enregistrement à la fermeture, brouillon de commentaire gardé,
 *   alerte avant de quitter, client en lecture, invité, étude de cas, capture rapide, téléphone, droite à gauche.
 *   node tests/studioma/cards.js <adresse> <dossier>
 */
const { chromium } = require('playwright');
const path = require('path');
const { execFileSync } = require('child_process');

const [ORIGIN, DIR] = process.argv.slice(2);
const API = ORIGIN + '/studioma/api.php';
const MCP = ORIGIN + '/studioma/mcp';
const A = ORIGIN + '/studioma/app/';
const DB = path.join(DIR, 'studioma-data', 'studioma.sqlite');
const CFG = path.join(DIR, 'public_html', 'studioma', 'config.php');
const fs = require('fs');
/** OPcache du serveur de test : config.php n'est relu qu'après opcache.revalidate_freq ; on attend que le changement soit visible. */
const until = async (fn, ms = 15000) => { const end = Date.now() + ms; while (Date.now() < end) { if (await fn()) return true; await new Promise((r) => setTimeout(r, 300)); } return false; };
let failed = 0;
const ok = (cond, label, extra) => { if (cond) console.log('  ✓ ' + label); else { failed++; console.log('  ✗ ' + label + (extra !== undefined ? ' → ' + JSON.stringify(extra).slice(0, 700) : '')); } };
const step = (t) => console.log('\n' + t);
const sql = (q) => execFileSync('php', ['-r', '$p = new PDO("sqlite:" . $argv[1]); $p->exec($argv[2]);', DB, q]);
const one = (q) => JSON.parse(execFileSync('php', ['-r', '$p = new PDO("sqlite:" . $argv[1]); echo json_encode($p->query($argv[2])->fetchColumn());', DB, q]).toString());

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
  await member.post('invite_accept', { token: one(`SELECT token FROM invites WHERE uid = ${member.id} AND project_id = ${projectId} ORDER BY id DESC LIMIT 1`) });
  sql('DELETE FROM rate');
};
const colOf = (b, level, name) => b.cols.find((c) => c.level_id === b.levels.find((l) => l.name === level).id && c.name.includes(name));
const keys = (card) => (card.actions || []).map((a) => a.key);
const act = (card, key) => (card.actions || []).find((a) => a.key === key);
let rpcId = 0;
async function tool(token, name, args) {
  const res = await fetch(MCP, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream', 'MCP-Protocol-Version': '2025-06-18', Authorization: 'Bearer ' + token },
    body: JSON.stringify({ jsonrpc: '2.0', id: ++rpcId, method: 'tools/call', params: { name, arguments: args || {} } }) });
  const d = await res.json();
  return d.result ? { error: d.result.isError, data: d.result.structuredContent, text: (d.result.content || []).map((c) => c.text).join('\n') } : { rpc: d.error };
}

(async () => {
  /* ======================================================================= API */
  step('1. Schéma v16 : migration additive');
  const amel = await signup('Amel Haddad', 'amel@test.example');
  ok(one('PRAGMA user_version') >= 16, 'schéma v16 (ou plus récent)');
  ok(['script', 'caption', 'direction'].every((c) => one(`SELECT COUNT(*) FROM pragma_table_info('cards') WHERE name = '${c}'`) === 1), 'colonnes ajoutées : cards.script, caption, direction');
  ok(one("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'ideas'") === 1, 'table ideas (boîte à idées)');
  const me = await amel.get('me', { ref: 1 });
  ok(me.ref.content_types.post === 'Post' && me.ref.content_types.task === 'Task' && me.ref.content_types.reel === 'Reel' && me.ref.content_types.article === 'Article', 'types : Post, Reel, Story, Carousel, Video, Article, Task (types existants gardés)');

  step('2. Création rapide : un titre suffit, rien n\'est inventé');
  let r = await amel.post('project_save', { name: 'Vélora', template: 'content', studio_name: 'Content Studio' });
  const P1 = r.id, S1 = r.studio_id;
  let b = await amel.get('board', { studio: S1 });
  const b1 = b;   // colonnes du Studio S1 (le tableau « b » sert ensuite à d'autres Studios)
  const col = (level, name) => colOf(b1, level, name).id;
  const IDEAS = col('Creation', 'Ideas');
  r = await amel.post('card_create', { col_id: IDEAS, title: 'Skincare myths' });
  let c = (await amel.get('card_get', { id: r.card.id })).card;
  ok(r.status === 200 && c.title === 'Skincare myths' && c.ctype === '' && c.due === '' && c.publish_at === '' && c.assignee === 0 && c.members.length === 0 && c.priority === 0 && c.body === '' && c.script === '' && c.caption === '', 'carte valide avec son seul titre : ni échéance, ni date de publication, ni responsable inventés');
  for (const t of ['post', 'reel', 'story', 'carousel', 'video', 'article', 'task']) {
    const x = await amel.post('card_create', { col_id: IDEAS, title: 'Type ' + t, ctype: t });
    if (x.card.ctype !== t) ok(false, 'type à la création : ' + t, x.card);
  }
  ok(true, 'type facultatif à la création : Post, Reel, Story, Carousel, Video, Article, Task');
  ok((await amel.post('card_create', { col_id: IDEAS, title: 'Bad type', ctype: 'hologram' })).card.ctype === '', 'type inconnu : ignoré (aucun type)');
  ok((await amel.post('card_create', { col_id: IDEAS, title: '' })).status === 400, 'sans titre : refusé');

  step('3. Carte d\'avant le module : ouverte sans perte');
  const nadia = await signup('Nadia Client', 'nadia@test.example');
  const karim = await signup('Karim Collab', 'karim@test.example');
  const lina = await signup('Lina Manager', 'lina@test.example');
  await invite(amel, P1, nadia, 'client');
  await invite(amel, P1, karim, 'collaborator');
  await invite(amel, P1, lina, 'manager');
  const old = (await amel.post('card_create', { col_id: col('Creation', 'Script in Progress'), title: 'Legacy card' })).card.id;
  await amel.post('card_save', { id: old, body: '<p><b>Brief</b> and script: hook, scenes, caption ideas.</p>', due: '2026-12-20', priority: 3, platforms: ['instagram'], ctype: 'reel', publish_at: '2026-12-22T18:30', tags: ['launch'] });
  await amel.post('check_save', { card_id: old, text: 'Write the hook' });
  await amel.post('comment_add', { card_id: old, body: 'First draft ready' });
  await amel.post('approval_request', { card_id: old, approver: nadia.id, note: 'Please check' });
  sql(`UPDATE cards SET script = '', caption = '', direction = '' WHERE id = ${old}`);
  c = (await amel.get('card_get', { id: old })).card;
  ok(c.body === '<p><b>Brief</b> and script: hook, scenes, caption ideas.</p>' && c.due === '2026-12-20' && c.publish_at === '2026-12-22T18:30' && c.priority === 3 && c.tags.join() === 'launch', 'description, dates, priorité, tags inchangés (la description n\'est jamais découpée)');
  ok(c.checks.length === 1 && c.comments.length === 1 && c.approvals.length === 1 && c.approval === 'pending' && c.events.length >= 5, 'check-list, commentaire, validation en attente et historique toujours là');

  step('4. Contenu structuré : script, légende, direction créative');
  const ck = (await amel.post('card_create', { col_id: IDEAS, title: 'Content card', ctype: 'reel' })).card.id;
  r = await amel.post('card_save', { id: ck, script: '<p>Hook<script>alert(1)</script> <b>scene 1</b></p>', caption: 'Myth #1 ☀️ <b>not html</b>', direction: 'Pastel tones, soft light' });
  ok(r.status === 200 && !/script>/i.test(r.card.script) && /<b>scene 1<\/b>/.test(r.card.script) && r.card.caption === 'Myth #1 ☀️ <b>not html</b>' && r.card.direction === 'Pastel tones, soft light', 'script nettoyé (mise en forme gardée, script retiré) ; légende et direction en texte brut');
  c = (await amel.get('card_get', { id: ck })).card;
  ok(['updated the script', 'updated the caption', 'updated the creative direction'].every((t) => c.events.some((e) => e.text === t)), 'chaque changement dans l\'historique');
  ok((await amel.post('card_save', { id: ck, caption: 'x'.repeat(6000) })).card.caption.length === 5000, 'légende limitée à 5 000 caractères');
  r = await amel.post('card_duplicate', { id: ck });
  c = (await amel.get('card_get', { id: r.id })).card;
  ok(c.script === (await amel.get('card_get', { id: ck })).card.script && c.direction === 'Pastel tones, soft light' && c.caption.length === 5000, 'carte dupliquée : contenu structuré copié');
  ok((await nadia.post('card_save', { id: ck, caption: 'client edit' })).status === 403 && (await karim.post('card_save', { id: ck, script: 'x' })).status === 403, 'cliente et collaborateur (carte d\'une autre) : refusés');

  step('5. Prochaines actions : une seule règle (étape, type, droits, validation, relais)');
  const k1 = (await amel.post('card_create', { col_id: IDEAS, title: 'Flow card', ctype: 'reel' })).card.id;
  c = (await amel.get('card_get', { id: k1 })).card;
  ok(keys(c)[0] === 'develop_idea' && act(c, 'start_production').col === col('Creation', 'Script in Progress'), 'idée vide : « Develop idea », puis « Start production »', keys(c));
  await amel.post('card_save', { id: k1, body: '<p>A real brief for this reel about skincare myths.</p>' });
  c = (await amel.get('card_get', { id: k1 })).card;
  ok(keys(c)[0] === 'start_production', 'idée développée : « Start production » en premier');
  b = await amel.get('board', { studio: S1 });
  ok(JSON.stringify(b.cards.find((x) => x.id === k1).next) === JSON.stringify(act(c, 'start_production')), 'tableau (Mode Simple) : la même étape que le panneau');
  await amel.post('card_move', { id: k1, col_id: col('Production', 'Design in Progress'), index: 0 });
  c = (await amel.get('card_get', { id: k1 })).card;
  ok(keys(c)[0] === 'prepare_publication' && /handed off to Publication/.test(c.actions[0].hint), 'Design → « Prepare publication », relais automatique annoncé');
  await amel.post('card_move', { id: k1, col_id: col('Publication', 'Scheduled'), index: 0 });
  c = (await amel.get('card_get', { id: k1 })).card;
  const done = act(c, 'complete');
  ok(done && done.label === 'Mark as published' && done.confirm && done.col === col('Publication', 'Published') && keys(c).includes('plan_publication'), '« Mark as published » à confirmer (jamais automatique) ; date de publication manquante signalée');
  ok(c.col.name.includes('Scheduled'), 'rien ne bouge tant que la personne ne confirme pas');
  const task = (await amel.post('card_create', { col_id: col('Publication', 'Scheduled'), title: 'Send invoice', ctype: 'task' })).card.id;
  c = (await amel.get('card_get', { id: task })).card;
  ok(act(c, 'complete').label === 'Mark as completed' && !keys(c).includes('plan_publication'), 'tâche : « Mark as completed », jamais « published »');
  await amel.post('card_move', { id: task, col_id: col('Publication', 'Published'), index: 0 });
  c = (await amel.get('card_get', { id: task })).card;
  ok(keys(c).length === 0 && c.publishes === false, 'tâche terminée : ni résultats de publication ni étude de cas');
  await amel.post('card_move', { id: k1, col_id: done.col, index: 0 });
  c = (await amel.get('card_get', { id: k1 })).card;
  ok(keys(c).join() === 'add_results', 'publiée sans lien : « Add publication results »');
  await amel.post('card_save', { id: k1, publish_url: 'https://instagram.com/p/velora' });
  c = (await amel.get('card_get', { id: k1 })).card;
  ok(keys(c).join() === 'add_results,portfolio_draft' && act(c, 'add_results').field === 'metrics', 'avec lien : indicateurs, puis « Create a portfolio draft »');
  r = await amel.post('portfolio_from_studio', { studio: S1, card_ids: [k1] });
  c = (await amel.get('card_get', { id: k1 })).card;
  ok(c.portfolio === r.id && act(c, 'portfolio_open').url === 'profile?case=' + r.id && !keys(c).includes('portfolio_draft'), 'étude de cas créée : « Open the portfolio draft » (pas de doublon)');
  const st = await amel.get('studio_stats', { studio: S1 });
  ok(!st.types.some((t) => t.key === 'task') && st.types.some((t) => t.key === 'reel'), 'Insights « publié par type » : pas de Task');

  step('6. Validations, droits et relais manuel');
  const k2 = (await amel.post('card_create', { col_id: col('Production', 'Video'), title: 'Approval card', ctype: 'video' })).card.id;
  await amel.post('card_save', { id: k2, body: '<p>Brief long enough for this video.</p>' });
  c = (await amel.get('card_get', { id: k2 })).card;
  ok(act(c, 'request_approval').label === 'Request client approval', 'cliente dans le Studio : « Request client approval »');
  await amel.post('approval_request', { card_id: k2, approver: nadia.id });
  c = (await lina.get('card_get', { id: k2 })).card;
  ok(keys(c)[0] === 'waiting' && !keys(c).includes('request_approval'), 'en attente : « Waiting for approval » pour un manager, pas de seconde demande');
  c = (await amel.get('card_get', { id: k2 })).card;
  ok(keys(c)[0] === 'decide', 'la propriétaire peut décider à la place de la cliente (règle existante) : « Review and decide »');
  let cn = (await nadia.get('card_get', { id: k2 })).card;
  ok(keys(cn).join() === 'decide', 'la cliente désignée : seulement « Review and decide »');
  await nadia.post('approval_decide', { id: cn.approvals[0].id, decision: 'changes', reply: 'Shorter intro please' });
  c = (await amel.get('card_get', { id: k2 })).card;
  ok(keys(c)[0] === 'revise' && act(c, 'request_approval').label === 'Ask for approval again', 'modifications demandées : « Address the requested changes », puis « Ask for approval again »');
  cn = (await nadia.get('card_get', { id: k2 })).card;
  ok(keys(cn).length === 0, 'cliente (lecture) : aucune action de déplacement proposée');
  const kk = (await karim.post('card_create', { col_id: IDEAS, title: 'Karim idea' })).card.id;
  ok(keys((await karim.get('card_get', { id: k2 })).card).length === 0 && keys((await karim.get('card_get', { id: kk })).card).includes('develop_idea'), 'collaborateur : rien sur la carte d\'une autre, ses actions sur la sienne');
  b = await amel.get('board', { studio: S1 });
  const lvProd = b.levels.find((l) => l.name === 'Production').id;
  await amel.post('level_save', { id: lvProd, handoff: 'manual' });
  const k3 = (await amel.post('card_create', { col_id: col('Production', 'Ready to Publish'), title: 'Manual card' })).card.id;
  c = (await amel.get('card_get', { id: k3 })).card;
  ok(keys(c)[0] === 'handoff' && c.actions[0].label === 'Send to Publication', 'relais manuel : « Send to Publication »');

  step('7. Chaque action proposée réussit ; Studio non correspondant');
  const exec = async (who, card) => {
    const a = card.actions.find((x) => ['move', 'handoff', 'complete'].includes(x.kind));
    if (!a) return 'none';
    const res = a.kind === 'handoff' ? await who.post('card_handoff', { id: card.id }) : await who.post('card_move', { id: card.id, col_id: a.col, index: 0 });
    return res.status;
  };
  const results = [];
  for (const id of [k3, kk]) results.push(await exec(id === kk ? karim : amel, (await (id === kk ? karim : amel).get('card_get', { id })).card));
  ok(results.every((s) => s === 200), 'actions de déplacement proposées exécutées avec succès (propriétaire, collaborateur sur sa carte)', results);
  r = await amel.post('project_save', { name: 'Kanban', template: 'kanban', studio_name: 'Board' });
  const S2 = r.studio_id;
  b = await amel.get('board', { studio: S2 });
  const inprog = b.cols.find((x) => x.name.includes('In progress')).id;
  const k4 = (await amel.post('card_create', { col_id: inprog, title: 'Kanban card' })).card.id;
  ok(keys((await amel.get('card_get', { id: k4 })).card)[0] === 'request_review', 'Studio correspondant : « Request review »');
  sql(`UPDATE cols SET stage = '' WHERE studio_id = ${S2}`);
  c = (await amel.get('card_get', { id: k4 })).card;
  ok(c.actions[0].key === 'next' && c.actions[0].label === 'Next: 👀 Review', 'Studio non correspondant : « Next: <colonne> » (rien deviné d\'après les noms)');
  r = await amel.post('share_save', { studio: S1, kind: 'public' });
  const T = r.links.public.url.split('/s/')[1];
  const gb = await new Client().call('board', undefined, { studio: S1 }, { 'X-Share': T });
  ok(gb.status === 200 && gb.cards.every((x) => x.next === undefined), 'invité d\'un lien : pas d\'étape calculée sur son tableau');
  const gc = await new Client().call('card_get', undefined, { id: k2 }, { 'X-Share': T });
  ok(gc.status === 200 && (gc.card.actions || []).length === 0 && gc.card.caption === '' && gc.card.portfolio === 0, 'invité : aucune action proposée sur la carte');

  step('8. Serveur MCP : compatible, nouveaux champs, actions conseillées');
  const AT = (await amel.post('ai_token_create', { name: 'Test' })).token;
  let t = await tool(AT, 'get_card', { card_id: ck });
  ok(!t.error, 'get_card répond', t.text && t.text.slice(0, 120));
  const view = t.data && (t.data.card || t.data);
  ok(view && view.title === 'Content card' && /scene 1/.test(view.script) && view.caption.length === 5000 && view.creative_direction === 'Pastel tones, soft light' && Array.isArray(view.next_actions), 'get_card : script, légende, direction, prochaines actions', view && Object.keys(view));
  t = await tool(AT, 'update_card', { card_id: ck, caption: 'Short caption', creative_direction: 'Bold colours', script: '**Hook** first' });
  c = (await amel.get('card_get', { id: ck })).card;
  ok(!t.error && c.caption === 'Short caption' && c.direction === 'Bold colours' && /<strong>Hook<\/strong>|<b>Hook<\/b>/.test(c.script), 'update_card : légende, direction, script (Markdown)');
  t = await tool(AT, 'update_card', { card_id: ck, priority: 'high' });
  ok(!t.error && (await amel.get('card_get', { id: ck })).card.priority === 3 && (await amel.get('card_get', { id: ck })).card.caption === 'Short caption', 'update_card sans les nouveaux champs : inchangé comme avant');
  t = await tool(AT, 'create_card', { studio_id: S1, title: 'From an assistant', content_type: 'task' });
  const mc = t.data && (t.data.card || {});
  ok(!t.error && mc.content_type === 'task' && /Ideas/.test(mc.where), 'create_card : type Task, posée là où arrivent les idées', t.text && t.text.slice(0, 160));

  step('9. Boîte à idées : privée, rangée dans un Studio par la création habituelle');
  r = await amel.post('idea_save', { title: 'Before/after carousel', note: 'Line 1\nLine <b>2</b>', ctype: 'carousel' });
  const I1 = r.idea.id;
  ok(r.status === 200 && r.idea.title === 'Before/after carousel' && r.idea.ctype === 'carousel', 'idée notée (titre, note, type)');
  ok((await amel.post('idea_save', { title: '' })).status === 400, 'idée vide : refusée');
  ok((await karim.get('ideas')).ideas.length === 0 && (await karim.post('idea_delete', { id: I1 })).status === 404 && (await karim.post('idea_file', { id: I1, studio: S1 })).status === 404 && (await karim.post('idea_save', { id: I1, title: 'hijack' })).status === 404, 'un autre compte : ne la voit pas, ne la modifie, ne la range ni ne la supprime');
  ok((await new Client().get('ideas')).status === 401, 'sans compte : refusé');
  const payloads = JSON.stringify([await amel.get('board', { studio: S1 }), await amel.get('workspace'), await amel.get('mywork'), await karim.get('board', { studio: S1 })]);
  ok(!payloads.includes('Before/after carousel'), 'le texte de l\'idée n\'apparaît ni sur un tableau, ni dans l\'espace de travail, ni dans My work');
  r = await nadia.post('idea_save', { title: 'Client idea' });
  const In = r.idea.id;
  ok((await nadia.post('idea_file', { id: In, studio: S1 })).status === 403 && (await nadia.get('ideas')).ideas.length === 1, 'ranger dans un Studio où l\'on ne crée pas de carte : refusé, l\'idée reste dans la boîte');
  const before = one(`SELECT COUNT(*) FROM cards WHERE studio_id = ${S1}`);
  r = await amel.post('idea_file', { id: I1, studio: S1 });
  c = (await amel.get('card_get', { id: r.card.id })).card;
  ok(r.status === 200 && c.col_id === IDEAS && c.ctype === 'carousel' && /Line 1<br\s*\/?>\s*Line &lt;b&gt;2&lt;\/b&gt;/.test(c.body) && one(`SELECT COUNT(*) FROM cards WHERE studio_id = ${S1}`) === before + 1, 'rangée : une carte dans la colonne Ideas, avec son type et sa note (texte échappé)', c.body);
  ok((await amel.get('ideas')).ideas.length === 0 && c.events.some((e) => /created this card/.test(e.text)), 'l\'idée quitte la boîte ; la carte a son historique habituel');

  step('9 bis. Formules appliquées (production) : rien n\'est proposé hors formule, rien n\'est perdu');
  const k8 = (await amel.post('card_create', { col_id: col('Production', 'Video'), title: 'Free plan card', ctype: 'video' })).card.id;
  r = await amel.post('idea_save', { title: 'Idea over the limit' });
  const cfg = fs.readFileSync(CFG, 'utf8');
  fs.writeFileSync(CFG, cfg.replace("define('STM_PLANS_ENFORCED', false);", "define('STM_PLANS_ENFORCED', true);"));
  ok(await until(async () => !keys((await amel.get('card_get', { id: k8 })).card).includes('request_approval') && (await amel.post('approval_request', { card_id: k8, approver: nadia.id })).status === 402),
    'formule Free (sans validations) : « Request client approval » n\'est pas proposé — le serveur refuserait (402)');
  ok(keys((await amel.get('card_get', { id: k8 })).card).includes('start_production') || keys((await amel.get('card_get', { id: k8 })).card).some((x) => ['next', 'prepare_publication', 'request_review'].includes(x)), 'les étapes du flux restent proposées');
  sql(`INSERT OR REPLACE INTO usage_counters (uid, period, metric, n) VALUES (${amel.id}, '${new Date().toISOString().slice(0, 7)}', 'cards', 30)`);
  const limited = await amel.post('idea_file', { id: r.idea.id, studio: S1 });
  ok(limited.status === 402 && limited.error === 'plan_limit' && (await amel.get('ideas')).ideas.some((i) => i.id === r.idea.id), 'limite mensuelle de cartes atteinte : idée non rangée (402), elle reste dans la boîte');
  await amel.post('idea_delete', { id: r.idea.id });
  sql(`DELETE FROM usage_counters WHERE uid = ${amel.id}`);
  fs.writeFileSync(CFG, cfg);
  ok(await until(async () => keys((await amel.get('card_get', { id: k8 })).card).includes('request_approval')), 'formules rétablies comme pour les autres tests');

  /* ================================================================ navigateur */
  const browser = await chromium.launch();
  const desk = { viewport: { width: 1360, height: 900 } };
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
  const login = async (ctx, email) => { await ctx.request.post(API + '?action=login', { data: { email, password: 'a-solid-password' }, headers: { 'X-Requested-With': 'studioma' } }); sql('DELETE FROM rate'); };
  const toast = (page, re) => page.waitForFunction((src) => Array.from(document.querySelectorAll('.toast')).some((t) => new RegExp(src, 'i').test(t.textContent)), re.source, { timeout: 8000 }).then(() => true, () => false);
  const overflow = (page) => page.evaluate(() => { const d = document.querySelector('.drawer'); return Math.max(document.documentElement.scrollWidth - document.documentElement.clientWidth, d ? d.scrollWidth - d.clientWidth : 0); });
  const cardPath = (sid, id) => A + '#/studio/' + sid + '/card/' + id;

  step('10. Panneau en Mode Simple');
  const aCtx = await context(desk);
  await login(aCtx, amel.email);
  const ap = await aCtx.newPage();
  watch(ap, 'amel');
  const k5 = (await amel.post('card_create', { col_id: IDEAS, title: 'Browser card', ctype: 'reel' })).card.id;
  await ap.goto(cardPath(S1, k5), { waitUntil: 'load' });
  await ap.waitForSelector('.cp-next .cp-act');
  ok(await ap.locator('.cp-nav .cp-nav-i').count() === 6 && /Overview.*Content.*Planning.*Collaboration.*Results.*History/s.test(await ap.locator('.cp-nav').innerText()), 'six parties : Overview, Content, Planning, Collaboration, Results, History');
  ok(await ap.locator('.cp-next .btn-primary').innerText() === 'Develop idea' && await ap.locator('.cp-next .cp-act').nth(1).innerText().then((t) => /Start production/.test(t)), 'Overview : prochaine action « Develop idea », puis « Start production »');
  ok(await ap.locator('#cp-planning-b').isHidden() && await ap.locator('#cp-history-b').isHidden() && await ap.locator('#cp-collab-b').isVisible(), 'Mode Simple : Planning et History repliés, Collaboration ouverte');
  await ap.click('.cp-nav-i[data-tab="planning"]');
  await ap.waitForSelector('#cp-planning-b:not([hidden])');
  ok(await ap.locator('#cp-props input[data-field="due"]').isVisible() && await ap.locator('#cp-props input[data-field="publish_at"]').isVisible() && !(await ap.locator('#cp-props [data-act="cp-platforms"]').isVisible()), 'Planning : l\'essentiel (type, responsable, échéance, publication), le reste derrière « More details »');
  ok(/due date is when the work must be ready; the publication date is when it goes live/i.test(await ap.locator('#cp-props').innerText()), 'échéance et date de publication distinctes et expliquées');
  await ap.click('[data-act="cp-more"]');
  ok(await ap.locator('#cp-props [data-act="cp-platforms"]').isVisible(), '« More details » : plateformes, priorité, tags, collaborateurs');
  await ap.click('.cp-next .btn-primary');
  await ap.waitForFunction(() => document.activeElement && document.activeElement.matches('.ed-body[data-rich="card-body"]'));
  await ap.keyboard.type('Brief: three myths, one per slide, calm tone.');
  await ap.keyboard.press('Escape');
  await ap.waitForFunction(() => !document.querySelector('.cp'));
  ok(await (async () => { for (let i = 0; i < 20; i++) { if (/three myths/.test((await amel.get('card_get', { id: k5 })).card.body)) return true; await new Promise((x) => setTimeout(x, 250)); } return false; })(), '« Develop idea » ouvre le brief ; Échap tout de suite : le texte est quand même enregistré');

  step('11. Prochaine action, fin confirmée, échec d\'enregistrement sans perte');
  await ap.goto(cardPath(S1, k5), { waitUntil: 'load' });
  await ap.waitForSelector('.cp-next .btn-primary');
  ok(await ap.locator('.cp-next .btn-primary').innerText().then((t) => /Start production/.test(t)), 'brief écrit : « Start production » devient la prochaine action');
  await ap.click('.cp-next .btn-primary');
  ok(await toast(ap, /Moved to ✍️ Script in Progress/) && (await amel.get('card_get', { id: k5 })).card.col_id === col('Creation', 'Script in Progress'), 'exécutée par le déplacement habituel (card_move)');
  const k6 = (await amel.post('card_create', { col_id: col('Publication', 'Scheduled'), title: 'Ready post', ctype: 'post' })).card.id;
  await ap.goto(cardPath(S1, k6), { waitUntil: 'load' });
  await ap.waitForSelector('.cp-next .btn-primary');
  await ap.click('.cp-next .btn-primary');
  await ap.waitForSelector('.modal:has-text("Confirm that this content is published")');
  await ap.click('.modal [data-act="modal-close"]');
  await ap.waitForTimeout(500);
  ok((await amel.get('card_get', { id: k6 })).card.col.name.includes('Scheduled'), '« Mark as published » : une confirmation ; annuler ne change rien');
  await ap.click('.cp-next .btn-primary');
  await ap.click('.modal button.btn-primary:has-text("Mark as published")');
  await ap.waitForFunction(() => /Add publication results/.test((document.querySelector('.cp-next') || {}).textContent || ''));
  ok((await amel.get('card_get', { id: k6 })).card.col.name.includes('Published'), 'confirmé : publiée ; la prochaine action devient « Add publication results »');
  await ap.click('.cp-next .btn-primary');
  await ap.waitForFunction(() => document.activeElement && document.activeElement.matches('input[data-field="publish_url"]'));
  ok(true, '« Add publication results » mène au lien publié (Results)');
  await ap.fill('#cp-results-in input[data-field="publish_url"]', 'not a link');
  await ap.locator('#cp-results-in input[data-field="publish_url"]').blur();
  ok(await toast(ap, /Enter a valid link/) && await ap.locator('.cp-save[data-state="error"]').count() === 0, 'refus du serveur (lien invalide) : le message s\'affiche, pas de « Retry » inutile');
  await ap.waitForFunction(() => (document.querySelector('#cp-results-in input[data-field="publish_url"]') || {}).value === '');
  ok((await amel.get('card_get', { id: k6 })).card.publish_url === '', 'le champ revient à sa valeur enregistrée'); 
  await ap.route('**/api.php?action=card_save', (route) => route.abort());
  await ap.click('.cp-nav-i[data-tab="content"]');
  await ap.fill('#cp-content-in textarea[data-field="caption"]', 'Caption typed while offline');
  await ap.locator('#cp-content-in textarea[data-field="caption"]').blur();
  await ap.waitForSelector('.cp-save[data-state="error"] [data-act="cp-retry"]');
  ok(await ap.inputValue('#cp-content-in textarea[data-field="caption"]') === 'Caption typed while offline', 'échec d\'enregistrement : « Not saved » et « Retry », le texte tapé reste à l\'écran');
  await ap.waitForTimeout(4500);   // une synchronisation du tableau passe : elle ne redessine pas par-dessus
  ok(await ap.inputValue('#cp-content-in textarea[data-field="caption"]') === 'Caption typed while offline', 'la synchronisation ne l\'efface pas');
  await ap.unroute('**/api.php?action=card_save');
  await ap.click('[data-act="cp-retry"]');
  await ap.waitForSelector('.cp-save[data-state="saved"]');
  ok((await amel.get('card_get', { id: k6 })).card.caption === 'Caption typed while offline', '« Retry » : enregistré');
  await ap.click('.cp-nav-i[data-tab="collab"]');
  await ap.fill('#cp-comment', 'Draft comment not sent yet');
  const dialogs = [];
  ap.on('dialog', (d) => { dialogs.push(d.type()); d.dismiss().catch(() => {}); });
  await ap.close({ runBeforeUnload: true });
  await new Promise((x) => setTimeout(x, 800));
  ok(dialogs.includes('beforeunload'), 'quitter la page avec un commentaire non envoyé : le navigateur demande confirmation');
  const ap2 = await aCtx.newPage();
  watch(ap2, 'amel2');
  await ap2.goto(cardPath(S1, k6), { waitUntil: 'load' });
  await ap2.waitForSelector('#cp-comment');
  await ap2.fill('#cp-comment', 'Keep this draft');
  await ap2.keyboard.press('Escape');
  await ap2.waitForFunction(() => !document.querySelector('.cp'));
  await ap2.click(`.scard[data-card="${k6}"] h3`).catch(async () => { await ap2.goto(cardPath(S1, k6)); });
  await ap2.waitForSelector('#cp-comment');
  ok(await ap2.inputValue('#cp-comment') === 'Keep this draft', 'brouillon de commentaire gardé à la fermeture et retrouvé à la réouverture');

  step('12. Mode Avancé, étude de cas, historique');
  await ap2.keyboard.press('Escape');
  await ap2.click('.mode-switch [data-mode="advanced"]');
  await ap2.waitForSelector('.levels .kcard');
  await ap2.goto(cardPath(S1, k1), { waitUntil: 'load' });
  await ap2.waitForSelector('.cp-next');
  ok(await ap2.locator('#cp-planning-b').isVisible() && await ap2.locator('#cp-history-b').isVisible() && await ap2.locator('#cp-props [data-act="cp-platforms"]').isVisible() && await ap2.locator('.ed-body').count() === 1, 'Mode Avancé : toutes les parties ouvertes, tous les champs ; un seul éditeur tant qu\'il n\'y a pas de script');
  ok(await ap2.locator('#cp-results-in a[href*="profile?case="]').count() === 1, 'Results : lien vers l\'étude de cas déjà créée');
  await ap2.click('[data-act="cp-hist"][data-k="workflow"]');
  ok(await ap2.locator('#cp-hist .events .event').count() >= 3 && !/updated the description/.test(await ap2.locator('#cp-hist').innerText()), 'History › Workflow : les étapes du flux seulement');
  await ap2.click('[data-act="cp-hist"][data-k="approvals"]');
  const k7 = old;
  await ap2.goto(cardPath(S1, k7), { waitUntil: 'load' });
  await ap2.waitForSelector('.cp-next');
  await ap2.click('[data-act="cp-hist"][data-k="approvals"]');
  ok(/Pending/.test(await ap2.locator('#cp-hist .cp-appr-log').innerText()) && /Please check/.test(await ap2.locator('#cp-hist').innerText()), 'History › Approvals : les demandes et leurs décisions');
  ok(/Review and decide/.test(await ap2.locator('.cp-next').innerText()), 'carte en attente, vue par la propriétaire : « Review and decide » en tête (elle peut décider à la place de la cliente)');
  await ap2.click('.cp-next [data-key="decide"]');
  await ap2.waitForFunction(() => document.activeElement && document.activeElement.matches('form[data-form="approval-decide"] textarea'));
  ok(true, '« Review and decide » mène au formulaire de décision');
  await ap2.fill('form[data-form="approval-decide"] textarea', 'Please shorten the intro');
  await ap2.click('form[data-form="approval-decide"] button[data-decision="changes"]');
  await ap2.waitForSelector('.cp-next [data-key="revise"]');
  await ap2.click('.cp-next [data-key="revise"]');
  await ap2.waitForFunction(() => document.activeElement && document.activeElement.id === 'cp-comment');
  ok(true, 'modifications demandées : « Address the requested changes » mène à la conversation');
  await ap2.click('.cp-next [data-key="request_approval"]');
  await ap2.waitForFunction(() => document.activeElement && document.activeElement.matches('form[data-form="approval-request"] select'));
  ok(true, '« Ask for approval again » mène au formulaire de demande');
  const k9 = (await amel.post('card_create', { col_id: col('Publication', 'Ready to Publish'), title: 'No date yet', ctype: 'post' })).card.id;
  await ap2.goto(cardPath(S1, k9), { waitUntil: 'load' });
  await ap2.waitForSelector('.cp-next [data-key="plan_publication"]');
  await ap2.click('.cp-next [data-key="plan_publication"]');
  await ap2.waitForFunction(() => document.activeElement && document.activeElement.matches('input[data-field="publish_at"]'));
  ok(true, '« Set the publication date » mène à la date de publication (Planning)');
  const k10 = (await amel.post('card_create', { col_id: col('Publication', 'Published'), title: 'Portfolio piece', ctype: 'reel' })).card.id;
  await amel.post('card_save', { id: k10, publish_url: 'https://instagram.com/p/portfolio' });
  await ap2.goto(cardPath(S1, k10), { waitUntil: 'load' });
  await ap2.waitForSelector('.cp-next [data-key="portfolio_draft"]');
  await ap2.click('.cp-next [data-key="portfolio_draft"]');
  await ap2.waitForFunction(() => /[?&]case=\d+/.test(location.hash));   // #/profile mène au profil public (#/u/<pseudo>?case=…), qui ouvre le brouillon
  ok(one(`SELECT COUNT(*) FROM portfolio p, json_each(p.card_ids) j WHERE p.uid = ${amel.id} AND j.value = ${k10}`) === 1, '« Create a portfolio draft » : brouillon créé (portfolio_from_studio) et ouvert');
  await ap2.waitForSelector('.modal');
  await ap2.keyboard.press('Escape');   // fenêtre du brouillon ouverte par la page du profil
  await ap2.waitForFunction(() => !document.querySelector('.overlay'));

  step('13. Cliente en lecture, invité');
  const nCtx = await context(desk);
  await login(nCtx, nadia.email);
  const np = await nCtx.newPage();
  watch(np, 'nadia');
  await np.goto(cardPath(S1, ck), { waitUntil: 'load' });
  await np.waitForSelector('.cp-title');
  ok(await np.locator('textarea.cp-title').count() === 0 && await np.locator('.ed-body').count() === 0 && await np.locator('textarea[data-change="card-text"]').count() === 0 && await np.locator('.cp-next').innerText() === '', 'cliente : tout en lecture, aucune action');
  ok(/Short caption/.test(await np.locator('#cp-content-in').innerText()) || await np.locator('#cp-content-b').isHidden(), 'cliente : le contenu reste lisible');
  const gCtx = await context(desk);
  const gp = await gCtx.newPage();
  watch(gp, 'guest');
  await gp.goto(A + '#/s/' + T, { waitUntil: 'load' });
  await gp.waitForSelector('.kcard');
  await gp.click(`.kcard[data-card="${k2}"]`);
  await gp.waitForSelector('.cp-title');
  ok(await gp.locator('#cp-collab-b').isVisible() && await gp.locator('#cp-content-b').isVisible() && await gp.locator('.cp-next .cp-act').count() === 0, 'invité : tout ouvert (rien de ce qui lui est partagé n\'est caché), aucune action proposée');

  step('14. Capture rapide, ajout rapide avec type');
  await ap2.goto(A + '#/work', { waitUntil: 'load' });
  await ap2.waitForSelector('#ideas-inbox h2');
  await ap2.click('.top-create, [data-act="create-menu"]');
  await ap2.click('.menu-item:has-text("Idea")');
  await ap2.waitForSelector('form[data-form="capture"]');
  await ap2.fill('form[data-form="capture"] input[name="title"]', 'Trend: day-in-the-life reel');
  await ap2.selectOption('form[data-form="capture"] select[name="ctype"]', 'reel');
  await ap2.click('form[data-form="capture"] button.btn-primary');
  await ap2.waitForSelector('.idea:has-text("day-in-the-life")');
  ok(await toast(ap2, /Saved in your idea inbox/) && (await amel.get('ideas')).ideas.some((i) => i.title === 'Trend: day-in-the-life reel'), 'Create › Idea : notée dans la boîte privée');
  await ap2.click('.idea:has-text("day-in-the-life") [data-act="idea-file"]');
  await ap2.click('.menu-item:has-text("Vélora / Content Studio")');
  ok(await toast(ap2, /Added to 💡 Ideas/) && (await amel.get('board', { studio: S1 })).cards.some((x) => x.title === 'Trend: day-in-the-life reel' && x.col_id === IDEAS && x.ctype === 'reel'), '« Add to a Studio » : carte dans Ideas, avec son type');
  const kCtx = await context(desk);
  await login(kCtx, karim.email);
  const kp = await kCtx.newPage();
  watch(kp, 'karim');
  await kp.goto(A + '#/work', { waitUntil: 'load' });
  await kp.waitForSelector('#ideas-inbox h2');
  ok(/No idea waiting/.test(await kp.locator('#ideas-inbox').innerText()), 'un autre compte : sa boîte est vide');
  await ap2.goto(A + '#/studio/' + S1, { waitUntil: 'load' });
  await ap2.click('.mode-switch [data-mode="simple"]');
  await ap2.waitForSelector('.s-quick:not([hidden])');
  await ap2.fill('#s-quick-title', 'Quick task');
  await ap2.selectOption('.s-quick select[name="ctype"]', 'task');
  await ap2.press('#s-quick-title', 'Enter');
  await ap2.waitForSelector('.scard:has-text("Quick task")');
  ok((await amel.get('board', { studio: S1 })).cards.some((x) => x.title === 'Quick task' && x.ctype === 'task'), 'ajout rapide (Mode Simple) : type facultatif choisi à la création');

  step('15. Téléphone et droite à gauche');
  const mCtx = await context({ viewport: { width: 375, height: 780 }, isMobile: true, hasTouch: true });
  await login(mCtx, amel.email);
  const mp = await mCtx.newPage();
  watch(mp, 'mobile');
  await mp.goto(cardPath(S1, ck), { waitUntil: 'load' });
  await mp.waitForSelector('.cp-next');
  ok(await overflow(mp) <= 0, 'téléphone 375 px : panneau sans défilement horizontal', await overflow(mp));
  await mp.setViewportSize({ width: 320, height: 700 });
  await mp.waitForTimeout(200);
  ok(await overflow(mp) <= 0, 'téléphone 320 px : sans défilement horizontal', await overflow(mp));
  await mp.evaluate(() => document.documentElement.setAttribute('dir', 'rtl'));
  await mp.waitForTimeout(200);
  ok(await overflow(mp) <= 0 && await mp.locator('.cp-nav').isVisible(), 'droite à gauche : sans débordement, navigation visible');
  await mp.click('.cp-nav-i[data-tab="planning"]');
  ok(await mp.locator('#cp-planning-b').isVisible(), 'navigation au doigt entre les parties');

  step('16. Aucune erreur');
  ok(errors.length === 0, 'aucune erreur JavaScript', errors);
  ok(csp.length === 0, 'aucune violation de la Content-Security-Policy', csp);
  await browser.close();
  console.log(failed ? `\n${failed} échec(s)` : '\nTout est vert');
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
