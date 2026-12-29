/*
 * Studioma — le panneau d'une carte (carte intelligente, module 02). Une seule carte, six parties :
 *   Overview (titre, étape, prochaine action, description & brief) · Content (script, légende, direction créative,
 *   visuels) · Planning (type, responsables, échéance, date de publication, plateformes, priorité, tags) ·
 *   Collaboration (check-list, pièces jointes, validation, commentaires et mentions) · Results (lien publié,
 *   indicateurs, fin, étude de cas) · History (historique, étapes du flux, validations).
 * Les prochaines actions viennent du serveur (lib/cardflow.php, même règle qu'en Mode Simple et pour le serveur MCP)
 * et s'exécutent par les actions habituelles (card_move, card_handoff, approval_request…) : le serveur décide.
 * Mode Simple : l'essentiel ouvert, le reste replié ; Mode Avancé : tout ouvert. Chaque champ s'enregistre dès qu'il
 * change ; un échec garde le texte tapé et propose de réessayer ; fermer le panneau enregistre ce qui restait.
 */
(function () {
  'use strict';
  const { html, raw, icon, fmt } = SM;
  const B = SM.board;
  const PRIO = ['No priority', 'Low', 'Medium', 'High', 'Urgent'];
  const P = SM.cardPanel = { id: 0, card: null, modal: null, uploads: [], drafts: {}, saving: 0, failed: null, parts: null, more: false, scriptOn: false, hist: 'all' };
  const SECTIONS = [['overview', 'Overview'], ['content', 'Content'], ['planning', 'Planning'], ['collab', 'Collaboration'], ['results', 'Results'], ['history', 'History']];
  // Légende : longueur maximale par plateforme (la plus courte des plateformes choisies est signalée).
  const CAPTION_MAX = { x: 280, threads: 500, pinterest: 500, instagram: 2200, tiktok: 2200, linkedin: 3000, youtube: 5000, facebook: 63206 };
  const VIDEO = ['reel', 'video', 'short', 'story', 'live', 'podcast'];

  const simple = () => !SM.guest && B.mode && B.mode() === 'simple';
  const typing = () => { const a = document.activeElement; return !!(P.modal && a && P.modal.el.contains(a) && (a.matches('input:not([type=checkbox]):not([type=file]), textarea, [contenteditable="true"]'))); };
  const part = (id, content) => { const el = P.modal && SM.$('#' + id, P.modal.el); if (el) SM.set(el, content); };

  /** Parties ouvertes : Mode Avancé (et invités) tout ouvert ; Mode Simple l'essentiel, selon la carte. */
  function defaultOpen(c) {
    if (!simple()) return { overview: true, content: true, planning: true, collab: true, results: true, history: true };
    const done = c.col && c.col.kind === 'done';
    return { overview: true, content: !!(c.script || c.caption || c.direction), planning: false, collab: true,
      results: done || !!c.publish_url || Object.keys(c.metrics).length > 0, history: false };
  }

  /** Lien d'un email ou du menu de la carte : ?cardshare=1[&req&do] ouvre son partage, ?publish=1 « Share & publish ». */
  const fromQuery = () => {
    const q = SM.query();
    // Lien d'une première action (premiers pas) : ouvrir directement une partie du panneau.
    if (!SM.guest && P.card && q.get('part') && SECTIONS.some((x) => x[0] === q.get('part'))) {
      const part = q.get('part');
      history.replaceState(null, '', '#' + B.cardPath(P.id));
      setTimeout(() => reveal(part, part === 'collab' ? 'form[data-form="approval-request"] select' : ''), 50);
      return;
    }
    if (SM.guest || !P.card || (!q.get('cardshare') && !q.get('publish'))) return;
    history.replaceState(null, '', '#' + B.cardPath(P.id));
    if (q.get('cardshare') && P.card.can.share) SM.cardShareDialog(B.id, P.id, { req: +q.get('req') || 0, do: q.get('do') || '' });
    else if (q.get('publish') && SM.sharePublish) SM.sharePublish(P.card);
  };
  P.open = async (id) => {
    if (P.id === id && P.modal) { fromQuery(); return; }
    P.close(true);
    Object.assign(P, { id, card: null, failed: null, parts: null, more: false, scriptOn: false, hist: 'all' });
    const m = P.modal = SM.modal(html`<div class="cp"><div class="cp-loading">${SM.loading(4)}</div></div>`, { side: true, cls: 'drawer-card', label: 'Card', onClose: () => {
      flush(m);
      if (P.modal === m) { P.modal = null; P.id = 0; SM.go(B.home()); }
    } });
    try {
      const r = await SM.get('card_get', { id });
      if (P.modal !== m) return;
      P.card = r.card;
      P.parts = defaultOpen(P.card);
      draw();
      fromQuery();
      // Dépôt de fichiers n'importe où sur le panneau.
      m.el.addEventListener('dragover', (e) => { if (P.card.can.upload && e.dataTransfer && Array.from(e.dataTransfer.types).includes('Files')) { e.preventDefault(); m.el.classList.add('is-drop'); } });
      m.el.addEventListener('dragleave', (e) => { if (!m.el.contains(e.relatedTarget)) m.el.classList.remove('is-drop'); });
      m.el.addEventListener('drop', (e) => { m.el.classList.remove('is-drop'); if (P.card.can.upload && e.dataTransfer && e.dataTransfer.files.length) { e.preventDefault(); upload(Array.from(e.dataTransfer.files)); } });
    } catch (e) {
      if (P.modal !== m) return;
      SM.toast(e.message, 'error');
      m.close();
    }
  };
  P.close = (silent) => {
    const m = P.modal;
    if (m) flush(m);
    P.modal = null;
    P.id = 0;
    if (m) m.close(true);
    if (!silent && B.id) SM.go(B.home());
  };

  /* ------------------------------------------------------- enregistrement */
  /** Textes encore modifiés dans le panneau (éditeurs, légende, direction, titre) par rapport à la carte. */
  function pending(el, c) {
    if (!el || !c || !c.can.edit) return {};
    const out = {};
    SM.$$('[data-rich^="card-"]', el).forEach((ed) => { const k = ed.dataset.rich.slice(5); const v = SM.editorValue(ed); if (v !== c[k]) out[k] = v; });
    SM.$$('textarea[data-change="card-text"]', el).forEach((t) => { if (t.value !== c[t.dataset.field]) out[t.dataset.field] = t.value; });
    const t = SM.$('textarea.cp-title', el);
    if (t && t.value.trim() && t.value.trim() !== c.title) out.title = t.value.trim();
    return out;
  }
  /** À la fermeture : ce qui restait à enregistrer part quand même, et le brouillon de commentaire est gardé. */
  function flush(m) {
    const c = P.card;
    if (!m || !c || c.id !== (P.id || c.id)) return;
    const draft = SM.$('#cp-comment', m.el);
    if (draft) { if (draft.value.trim()) P.drafts[c.id] = draft.value; else delete P.drafts[c.id]; }
    const fields = Object.assign({}, P.failed || {}, pending(m.el, c));
    if (!Object.keys(fields).length) return;
    P.failed = null;
    Object.assign(c, fields);   // la carte de la mémoire suit ce que la personne a tapé
    SM.post('card_save', Object.assign({ id: c.id }, fields)).then(() => B.reload()).catch((e) => SM.toast('Your last change to “' + c.title + '” was not saved: ' + e.message, 'error'));
  }
  /** Enregistre des champs. En cas d'échec, le texte tapé reste à l'écran et « Retry » le renvoie. */
  async function save(fields, redraw) {
    const id = P.id;
    P.saving++;
    setSave('saving');
    try {
      const r = await SM.post('card_save', Object.assign({ id }, fields));
      P.saving--;
      if (P.id !== id) return;
      if (P.failed) Object.keys(fields).forEach((k) => { delete P.failed[k]; });
      if (P.failed && !Object.keys(P.failed).length) P.failed = null;
      P.card = r.card;
      (redraw || []).forEach((fn) => fn());
      drawNext(); drawHist();
      setSave(P.failed ? 'error' : 'saved');
      B.reload();
    } catch (e) {
      P.saving--;
      if (P.id !== id) return;
      // Refus du serveur (4xx : lien invalide, droits…) : « Retry » ne servirait à rien. Le message s'affiche ; un champ
      // court (lien, date, type…) revient à sa valeur enregistrée ; un texte tapé reste à l'écran pour être corrigé.
      if (e.status >= 400 && e.status < 500) {
        setSave('');
        SM.toast(e.message, 'error');
        if (!Object.keys(fields).some((k) => TEXTS.includes(k))) refresh();
        return;
      }
      // Réseau coupé ou erreur du serveur : le texte reste, « Retry » le renvoie.
      P.failed = Object.assign(P.failed || {}, fields);
      Object.assign(P.card, fields);   // les redessins gardent ce qui a été tapé
      setSave('error', e.message);
    }
  }
  const TEXTS = ['title', 'body', 'script', 'caption', 'direction'];
  function setSave(state, msg) {
    const el = P.modal && SM.$('.cp-save', P.modal.el);
    if (!el) return;
    el.dataset.state = state;
    if (state === 'saving') SM.set(el, html`<span class="spinner spinner-xs"></span>Saving…`);
    else if (state === 'saved') SM.set(el, html`${icon('check')}Saved`);
    else if (state === 'error') SM.set(el, html`${icon('alert')}<span title="${msg || ''}">Not saved</span><button type="button" class="btn btn-soft btn-xs" data-act="cp-retry">Retry</button>`);
    else SM.set(el, '');
    if (state === 'saved') setTimeout(() => { if (el.dataset.state === 'saved') { el.dataset.state = ''; SM.set(el, ''); } }, 2000);
  }
  SM.actions['cp-retry'] = () => { if (P.failed) save(Object.assign({}, P.failed), [drawSummary, drawProps, drawResults]); };
  // Quitter la page avec un enregistrement en cours, un échec ou du texte non enregistré : le navigateur demande confirmation.
  window.addEventListener('beforeunload', (e) => {
    if (!P.modal || !P.card) return;
    const draft = SM.$('#cp-comment', P.modal.el);
    if (P.saving || P.failed || Object.keys(pending(P.modal.el, P.card)).length || (draft && draft.value.trim())) { e.preventDefault(); e.returnValue = ''; }
  });

  /** Après une synchronisation du tableau : la carte a-t-elle changé (ou disparu) ? */
  P.sync = async (team) => {
    if (!P.card) return;
    const lite = B.card(P.id);
    if (!lite) { SM.toast('This card was archived or deleted.'); P.close(); return; }
    if (team && !typing() && !P.failed) { drawProps(); drawApproval(); }
    if (lite.updated === P.card.updated && lite.col_id === P.card.col_id && lite.n_comments === P.card.comments.length && lite.n_files === P.card.files.length && lite.n_checks === P.card.checks.length && lite.n_done === P.card.checks.filter((k) => k.done).length && lite.approval === P.card.approval) return;
    if (typing() || P.failed || P.saving) return;   // on ne redessine pas sous les doigts, ni par-dessus un texte non enregistré
    await refresh();
  };
  P.refresh = () => refresh();
  async function refresh() {
    const id = P.id;
    try {
      const r = await SM.get('card_get', { id });
      if (P.id !== id || !P.modal) return;
      if (P.failed) Object.assign(r.card, P.failed);
      P.card = r.card;
      if (typing()) { drawFeed(); drawNext(); return; }
      draw();
    } catch (e) { /* la carte a disparu : la synchronisation du tableau fermera le panneau */ }
  }

  /* ---------------------------------------------------------------- dessin */
  const sec = (key, label, summary) => {
    const on = P.parts[key];
    return html`<section class="cp-part${on ? ' is-open' : ''}" id="cp-${key}" data-sec="${key}" aria-labelledby="cp-${key}-h">
      <h2 class="cp-part-h" id="cp-${key}-h"><button type="button" class="cp-part-toggle" data-act="cp-part" data-sec="${key}" aria-expanded="${on ? 'true' : 'false'}" aria-controls="cp-${key}-b">
        ${icon(on ? 'chevron-down' : 'chevron-right')}<span>${label}</span>${summary ? html`<small class="cp-part-sum">${summary}</small>` : ''}</button></h2>
      <div class="cp-part-b" id="cp-${key}-b" ${on ? '' : 'hidden'}></div></section>`;
  };
  function draw() {
    const c = P.card;
    if (!P.modal) return;
    const scroll = SM.$('.cp-scroll', P.modal.el);
    const top = scroll ? scroll.scrollTop : 0;
    SM.set(P.modal.el, html`<div class="cp${simple() ? ' cp-simple' : ''}">
      <header class="cp-head" id="cp-head" role="none"></header>
      <nav class="cp-nav" aria-label="Card sections">${SECTIONS.map(([k, l]) => html`<button type="button" class="cp-nav-i" data-act="cp-tab" data-tab="${k}">${l}</button>`)}</nav>
      <div class="cp-scroll">
        <div class="cp-main">
          <section class="cp-part is-open cp-overview" id="cp-overview" data-sec="overview" aria-label="Overview">
            ${c.can.edit ? html`<textarea class="cp-title" rows="1" maxlength="200" data-change="card-title" data-input="autogrow" aria-label="Card title">${c.title}</textarea>` : html`<h1 class="cp-title">${c.title}</h1>`}
            <div class="cp-summary" id="cp-summary"></div>
            <div class="cp-next" id="cp-next"></div>
            <section class="cp-pubs" id="cp-pubs"></section>
            <div class="cp-sec cp-brief"><h3>${icon('edit')}Description & brief</h3>
              ${c.can.edit ? SM.editor(c.body, { placeholder: 'The brief: goal, audience, key message, references…', name: 'card-body', label: 'Description & brief' }) : (c.body ? html`<div class="rich">${SM.rich(c.body)}</div>` : html`<p class="muted">No description yet.</p>`)}</div>
          </section>
          ${sec('content', 'Content', contentSummary(c))}
          ${sec('planning', 'Planning', planningSummary(c))}
          ${sec('collab', 'Collaboration', collabSummary(c))}
          ${sec('results', 'Results', resultsSummary(c))}
          ${sec('history', 'History', '')}
        </div>
      </div>
      <div class="cp-drop">${icon('upload')}Drop files to attach them</div>
    </div>`);
    // Corps des parties (identifiants gardés : #cp-props, #cp-checks, #cp-files, #cp-approval, #cp-feed…).
    part('cp-content-b', html`<div id="cp-content-in"></div>`);
    part('cp-planning-b', html`<section class="cp-props" id="cp-props"></section>`);
    part('cp-collab-b', html`<section class="cp-sec" id="cp-checks"></section><section class="cp-sec" id="cp-files"></section><section class="cp-sec" id="cp-approval"></section><section class="cp-sec" id="cp-feed"></section>`);
    part('cp-results-b', html`<div id="cp-results-in"></div>`);
    part('cp-history-b', html`<div id="cp-hist"></div>`);
    drawHead(); drawSummary(); drawNext(); drawPubs(); drawContent(); drawProps(); drawChecks(); drawFiles(); drawApproval(); drawFeed(); drawResults(); drawHist();
    SM.$('.cp-scroll', P.modal.el).scrollTop = top;
    const t = SM.$('textarea.cp-title', P.modal.el);
    if (t) grow(t);
    if (P.failed) setSave('error');
  }
  const grow = (t) => { t.style.height = 'auto'; t.style.height = t.scrollHeight + 'px'; };
  SM.inputs.autogrow = grow;
  const plain = (h) => { const d = document.createElement('div'); d.innerHTML = h || ''; return d.textContent.trim(); };
  const contentSummary = (c) => [c.script ? 'Script' : '', c.caption ? 'Caption' : '', c.direction ? 'Direction' : ''].filter(Boolean).join(' · ') || (c.can.edit ? 'Script, caption, creative direction' : 'Empty');
  const planningSummary = (c) => [c.ctype ? SM.ref.content_types[c.ctype] : '', c.due ? 'Due ' + fmt.day(c.due) : '', c.publish_at ? 'Publish ' + fmt.day(c.publish_at.slice(0, 10)) : '', c.assignee && B.member(c.assignee) ? B.member(c.assignee).name : ''].filter(Boolean).join(' · ');
  const collabSummary = (c) => [c.comments.length ? fmt.plural(c.comments.length, 'comment') : '', c.files.length ? fmt.plural(c.files.length, 'file') : '', c.checks.length ? `${c.checks.filter((k) => k.done).length}/${c.checks.length} steps` : '', c.approval ? ({ pending: 'awaiting approval', approved: 'approved', changes: 'changes requested' })[c.approval] : ''].filter(Boolean).join(' · ');
  const resultsSummary = (c) => (c.col && c.col.kind === 'done' ? (c.publish_url ? 'Published link added' : 'Completed') : 'Not completed yet');
  function resummarize() {
    if (!P.modal || !P.card) return;
    const map = { content: contentSummary, planning: planningSummary, collab: collabSummary, results: resultsSummary };
    Object.entries(map).forEach(([k, fn]) => { const el = SM.$(`#cp-${k}-h .cp-part-sum`, P.modal.el); if (el) el.textContent = fn(P.card); });
  }

  function drawHead() {
    const c = P.card;
    if (P.modal && P.modal.el) P.modal.el.setAttribute('aria-label', 'Card: ' + c.title);   // nom de la fenêtre
    part('cp-head', html`
      <button class="cp-status c-${c.level ? c.level.color : 'slate'}" ${c.can.edit ? raw('data-act="cp-move" title="Move this card"') : 'disabled'}>
        <span>${c.level ? c.level.icon + ' ' + c.level.name : ''}</span>${icon('chevron-right')}<b>${c.col ? c.col.name : ''}</b>${c.can.edit ? icon('chevron-down') : ''}</button>
      ${c.can.handoff && !simple() ? html`<button class="btn btn-primary btn-sm" data-act="cp-handoff">Send to ${c.level.target}${icon('arrow-right')}</button>` : ''}
      ${SM.approvalBadge(c.approval)}
      <span class="cp-save" role="status" aria-live="polite"></span>
      <span class="grow"></span>
      ${!SM.guest && (c.can.share || c.can.publish) ? html`<button class="btn btn-soft btn-sm cp-sharepub" data-act="cp-sharepub" aria-haspopup="menu" aria-label="Share & publish">${icon('share')}<span>Share & publish</span></button>` : ''}
      <button class="btn-icon" data-act="cp-menu" aria-label="Card options">${icon('more')}</button>
      <button class="btn-icon" data-act="modal-close" aria-label="Close">${icon('x')}</button>`);
  }
  /** Sous le titre : type, étape simple, dates — et, pour qui peut modifier, le type se choisit ici aussi. */
  function drawSummary() {
    const c = P.card;
    const stageName = c.col && B.data && B.data.cols ? ((B.col(c.col.id) || {}).stage || '') : '';
    const STAGE = { ideas: 'Ideas', progress: 'In Progress', review: 'Review', ready: 'Ready', done: 'Published / Completed', cancelled: 'Cancelled' };
    part('cp-summary', html`
      ${c.ctype ? html`<span class="chip chip-type">${SM.ref.content_types[c.ctype]}</span>` : ''}
      ${simple() && STAGE[stageName] ? html`<span class="chip">${STAGE[stageName]}</span>` : ''}
      ${c.due ? html`<span class="due due-${c.col && c.col.kind ? 'done' : fmt.due(c.due)}" title="Due date">${icon('calendar')}Due ${fmt.day(c.due)}</span>` : ''}
      ${c.publish_at ? html`<span class="due due-pub" title="Publication date">${icon('send')}Publish ${fmt.day(c.publish_at.slice(0, 10))}</span>` : ''}`);
  }
  /** Prochaine action (serveur, lib/cardflow.php) et actions secondaires. */
  function drawNext() {
    const c = P.card;
    const list = (c.actions || []).slice(0, 4);
    if (!list.length) { part('cp-next', ''); return; }
    const btn = (a, primary) => (a.kind === 'wait'
      ? html`<p class="cp-wait">${icon('clock')}${a.label}</p>`
      : html`<button type="button" class="btn ${primary ? 'btn-primary' : 'btn-soft'} btn-sm cp-act" data-act="cp-action" data-key="${a.key}" title="${a.hint || ''}"><span>${a.label}</span>${a.kind === 'move' || a.kind === 'handoff' ? icon('arrow-right') : ''}</button>`);
    part('cp-next', html`<p class="cp-next-k">Next</p><div class="cp-next-row">${list.map((a, i) => btn(a, i === 0))}</div>${list[0].hint ? html`<p class="muted small">${list[0].hint}</p>` : ''}`);
  }
  /** Indicateurs de « Share & publish » : réalisation publiée, opportunité ouverte ou fermée, partage de la carte. */
  function drawPubs() {
    const c = P.card;
    if (SM.guest || !c.pubs) { part('cp-pubs', ''); return; }
    const sh = c.shared || { links: 0, guests: 0, requests: 0 };
    const items = c.pubs.map((p) => (p.kind === 'achievement'
      ? html`<a class="pub-pill pub-ach${p.status === 'published' ? '' : ' is-closed'}" href="#/pub/${p.id}">${icon('award')}<span>${p.status === 'published' ? 'Published as Achievement' : 'Achievement unpublished'}</span></a>`
      : html`<a class="pub-pill pub-opp${p.status === 'open' ? '' : ' is-closed'}" href="#/pub/${p.id}">${icon('briefcase')}<span>${p.status === 'open' ? 'Open Opportunity' : 'Closed Opportunity'}</span>${p.proposals ? html`<b>${fmt.plural(p.proposals, 'proposal')}${p.new ? ` · ${p.new} new` : ''}</b>` : ''}</a>`));
    if (sh.links || sh.guests) {
      items.push(html`<button class="pub-pill pub-shared" data-act="cp-share" ${c.can.share ? '' : 'disabled'}>${icon('link')}<span>Shared with guests</span><b>${fmt.plural(sh.links, 'link')}${sh.guests ? ' · ' + fmt.plural(sh.guests, 'guest') : ''}${sh.requests ? ` · ${sh.requests} request${sh.requests > 1 ? 's' : ''}` : ''}</b></button>`);
    }
    part('cp-pubs', items.length ? html`<div class="pub-pills">${items}</div>` : '');
  }
  P.drawPubs = () => drawPubs();

  /** Content : script (mis en forme), légende (comptée par plateforme), direction créative, visuels joints. */
  function drawContent() {
    const c = P.card;
    const e = c.can.edit;
    const keep = {};
    if (P.modal) SM.$$('#cp-content-in textarea[data-change="card-text"]', P.modal.el).forEach((t) => { if (t.value !== c[t.dataset.field]) keep[t.dataset.field] = t.value; });
    const showScript = c.script || P.scriptOn || false;
    const limits = c.platforms.filter((p) => CAPTION_MAX[p]).map((p) => [p, CAPTION_MAX[p]]).sort((a, b) => a[1] - b[1]);
    const cap = keep.caption !== undefined ? keep.caption : c.caption;
    const media = c.files.filter((f) => f.kind !== 'doc');
    const wantsScript = !c.ctype || VIDEO.includes(c.ctype);
    part('cp-content-in', html`
      <div class="cp-sec"><h3>${icon('edit')}Script</h3>
        ${showScript ? (e ? SM.editor(c.script, { placeholder: 'Hook, scenes, voice-over, on-screen text…', name: 'card-script', label: 'Script' }) : html`<div class="rich">${SM.rich(c.script)}</div>`)
          : e ? html`<button type="button" class="btn btn-ghost btn-sm" data-act="cp-script-add">${icon('plus')}Add a script</button>${wantsScript ? '' : html`<span class="muted small">Optional for this type</span>`}` : html`<p class="muted small">No script.</p>`}</div>
      <div class="cp-sec"><h3>${icon('comment')}Caption</h3>
        ${e ? html`<textarea class="input cp-text" rows="3" maxlength="5000" data-change="card-text" data-input="caption-count" data-field="caption" aria-label="Caption" placeholder="The text that will be published with the content…">${cap}</textarea>
          <div class="cp-cap-meta"><span class="cp-cap-n" data-cap-n>${capInfo(cap, limits)}</span>${c.caption ? html`<button type="button" class="btn btn-ghost btn-xs" data-act="cp-copy-caption">${icon('copy')}Copy</button>` : ''}</div>`
          : c.caption ? html`<p class="cp-pre">${c.caption}</p>` : html`<p class="muted small">No caption.</p>`}</div>
      <div class="cp-sec"><h3>${icon('image')}Creative direction</h3>
        ${e ? html`<textarea class="input cp-text" rows="2" maxlength="4000" data-change="card-text" data-field="direction" aria-label="Creative direction" placeholder="Mood, references, colours, format, things to avoid…">${keep.direction !== undefined ? keep.direction : c.direction}</textarea>`
          : c.direction ? html`<p class="cp-pre">${c.direction}</p>` : html`<p class="muted small">No creative direction.</p>`}</div>
      ${media.length ? html`<div class="cp-sec"><h3>${icon('paperclip')}Visuals</h3><div class="cp-assets">${media.map((f) => (f.kind === 'image'
        ? html`<button type="button" class="cp-asset" data-act="lightbox" data-token="${f.token}" data-name="${f.name}"><img src="${SM.fileUrl(f.token, true)}" alt="${f.name}" loading="lazy"></button>`
        : html`<a class="cp-asset cp-asset-v" href="${SM.fileUrl(f.token)}" target="_blank" rel="noopener" title="${f.name}">${icon('play')}<span>${f.name}</span></a>`))}</div>
        <p class="muted small">Attachments are managed in Collaboration.</p></div>` : ''}`);
  }
  const capInfo = (text, limits) => {
    const n = (text || '').length;
    if (!limits.length) return n ? fmt.plural(n, 'character') : '';
    const [p, max] = limits[0];
    return `${n} / ${max} — ${SM.ref.platforms[p]}${n > max ? ' (too long)' : ''}`;
  };
  SM.inputs['caption-count'] = (el) => {
    const c = P.card;
    const limits = c.platforms.filter((p) => CAPTION_MAX[p]).map((p) => [p, CAPTION_MAX[p]]).sort((a, b) => a[1] - b[1]);
    const out = P.modal && SM.$('[data-cap-n]', P.modal.el);
    if (out) { out.textContent = capInfo(el.value, limits); out.classList.toggle('is-over', !!limits.length && el.value.length > limits[0][1]); }
  };
  SM.actions['cp-script-add'] = () => { P.scriptOn = true; drawContent(); const ed = P.modal && SM.$('.ed-body[data-rich="card-script"]', P.modal.el); if (ed) ed.focus(); };
  SM.actions['cp-copy-caption'] = () => SM.copy(P.card.caption);

  function drawProps() {
    const c = P.card;
    const e = c.can.edit;
    const dis = e ? '' : 'disabled';
    const assignee = c.assignee ? B.member(c.assignee) : null;
    const members = c.members.map((id) => B.member(id)).filter(Boolean);
    const due = fmt.due(c.due);
    // Mode Simple : l'essentiel (type, responsable, échéance, publication) ; le reste derrière « More details ».
    const more = !simple() || P.more ? '' : ' is-folded';
    // Un tag en cours de saisie survit au redessin (un autre champ vient d'être enregistré).
    const typed = P.modal && SM.$('#cp-props .chips-in', P.modal.el);
    const typedValue = typed ? typed.value : '';
    const typedFocus = !!typed && document.activeElement === typed;
    part('cp-props', html`
      <div class="prop"><span class="prop-k">${icon('layers')}Content type</span>
        <span class="prop-v"><select class="input input-sm" data-change="card-field" data-field="ctype" aria-label="Content type" ${dis}><option value="">—</option>${Object.entries(SM.ref.content_types).map(([k, l]) => html`<option value="${k}" ${c.ctype === k ? 'selected' : ''}>${l}</option>`)}</select></span></div>
      <div class="prop"><span class="prop-k">${icon('user')}Assignee</span>
        <button class="prop-v prop-btn" ${c.can.reassign ? raw('data-act="cp-assignee"') : 'disabled'}>${assignee ? html`${SM.avatar(assignee, 'av-s')}<span>${assignee.name}</span>` : html`<span class="muted">Nobody yet</span>`}</button></div>
      <div class="prop"><span class="prop-k">${icon('calendar')}Due date</span>
        <span class="prop-v"><input class="input input-sm${c.due && c.col && c.col.kind === '' ? ' due-' + due : ''}" type="date" value="${c.due}" data-change="card-field" data-field="due" aria-label="Due date (when the work must be ready)" ${dis}></span></div>
      <div class="prop"><span class="prop-k">${icon('send')}Publication</span>
        <span class="prop-v"><input class="input input-sm" type="datetime-local" value="${c.publish_at.length === 10 ? c.publish_at + 'T09:00' : c.publish_at}" data-change="card-field" data-field="publish_at" aria-label="Publication date and time (when it goes live)" ${dis}></span></div>
      <div class="prop${more}"><span class="prop-k">${icon('users')}Collaborators</span>
        <button class="prop-v prop-btn" ${c.can.reassign ? raw('data-act="cp-members"') : 'disabled'}>${members.length ? SM.avatars(members, 6) : html`<span class="muted">${c.can.reassign ? 'Add people' : 'None'}</span>`}</button></div>
      <div class="prop${more}"><span class="prop-k">${icon('globe')}Platforms</span>
        <button class="prop-v prop-btn prop-wrap" ${e ? raw('data-act="cp-platforms"') : 'disabled'}>${c.platforms.length ? c.platforms.map((p) => html`<span class="chip chip-pf pf-${p}">${SM.ref.platforms[p]}</span>`) : html`<span class="muted">${e ? 'Choose platforms' : 'None'}</span>`}</button></div>
      <div class="prop${more}"><span class="prop-k">${icon('flag')}Priority</span>
        <button class="prop-v prop-btn" ${e ? raw('data-act="cp-priority"') : 'disabled'}><span class="prio prio-${c.priority}">${icon('flag')}</span><span class="${c.priority ? '' : 'muted'}">${PRIO[c.priority]}</span></button></div>
      <div class="prop prop-wide${more}"><span class="prop-k">${icon('tag')}Tags</span>
        <span class="prop-v">${e ? SM.chips.render('tags', c.tags, { change: 'card-tags', max: 12, len: 30, placeholder: 'Add a tag…' }) : (c.tags.length ? c.tags.map((t) => html`<span class="tag">#${t}</span>`) : html`<span class="muted">None</span>`)}</span></div>
      ${simple() && !P.more ? html`<button type="button" class="btn btn-ghost btn-sm prop-more" data-act="cp-more">${icon('plus')}More details: collaborators, platforms, priority, tags</button>` : ''}
      <p class="cp-by muted small">The due date is when the work must be ready; the publication date is when it goes live. Created by ${c.creator ? c.creator.name : 'a former member'} · ${fmt.date(c.created)}</p>`);
    const again = (typedValue || typedFocus) && SM.$('#cp-props .chips-in', P.modal.el);
    if (again) { again.value = typedValue; if (typedFocus) again.focus(); }
    resummarize();
  }
  SM.actions['cp-more'] = () => { P.more = true; drawProps(); };
  function drawChecks() {
    const c = P.card;
    const done = c.checks.filter((k) => k.done).length;
    if (!c.checks.length && !c.can.edit) { part('cp-checks', ''); return; }
    part('cp-checks', html`<h3>${icon('checklist')}Checklist${c.checks.length ? html`<span class="count">${done}/${c.checks.length}</span>` : ''}</h3>
      ${c.checks.length ? html`<div class="progress"><i style="width:${Math.round((done / c.checks.length) * 100)}%"></i></div>` : ''}
      <ul class="checks">${c.checks.map((k) => html`<li class="${k.done ? 'is-done' : ''}"><label><input type="checkbox" data-change="check-toggle" data-id="${k.id}" ${k.done ? 'checked' : ''} ${c.can.edit ? '' : 'disabled'}><span>${k.text}</span></label>
        ${c.can.edit ? html`<button class="btn-icon btn-xs" data-act="check-delete" data-id="${k.id}" aria-label="Remove “${k.text}”">${icon('x')}</button>` : ''}</li>`)}</ul>
      ${c.can.edit ? html`<form class="check-add" data-form="check-add">${icon('plus')}<input class="input input-sm" name="text" maxlength="300" placeholder="Add a step…" aria-label="New checklist item" autocomplete="off"></form>` : ''}`);
  }
  function drawFiles() {
    const c = P.card;
    if (!c.files.length && !c.can.upload) { part('cp-files', ''); return; }
    const media = c.files.filter((f) => f.kind !== 'doc');
    const docs = c.files.filter((f) => f.kind === 'doc');
    const del = (f) => (c.can.upload && f.mine ? html`<button class="btn-icon btn-xs file-x" data-act="file-delete" data-id="${f.id}" data-name="${f.name}" aria-label="Remove ${f.name}">${icon('x')}</button>` : '');
    part('cp-files', html`<h3>${icon('paperclip')}Attachments${c.files.length ? html`<span class="count">${c.files.length}</span>` : ''}
        ${c.can.upload ? html`<label class="btn btn-soft btn-sm cp-h-btn">${icon('upload')}Add files<input type="file" multiple hidden data-change="card-upload"></label>` : ''}</h3>
      ${media.length ? html`<div class="files">${media.map((f) => html`<figure class="file-thumb">
          ${f.kind === 'image' ? html`<button class="file-img" data-act="lightbox" data-token="${f.token}" data-name="${f.name}"><img src="${SM.fileUrl(f.token, true)}" alt="${f.name}" loading="lazy"></button>`
            : html`<video src="${SM.fileUrl(f.token)}" controls preload="metadata"></video>`}
          <figcaption><span title="${f.name}">${f.name}</span><a class="btn-icon btn-xs" href="${SM.fileUrl(f.token, false, true)}" title="Download" aria-label="Download ${f.name}">${icon('download')}</a>${del(f)}</figcaption></figure>`)}</div>` : ''}
      ${docs.length ? html`<div class="list">${docs.map((f) => html`<div class="list-row"><span class="list-ico">${icon('file')}</span><span class="grow"><b>${f.name}</b><small class="muted">${fmt.size(f.size)}${f.user ? ' · ' + f.user.name : ''} · ${fmt.ago(f.created)}</small></span>
          <a class="btn btn-soft btn-sm" href="${SM.fileUrl(f.token, false, true)}">${icon('download')}Download</a>${del(f)}</div>`)}</div>` : ''}
      ${P.uploads.length ? html`<div class="uploads">${P.uploads.map((u) => html`<div class="upload"><span>${u.name}</span><div class="progress"><i style="width:${Math.round(u.p * 100)}%"></i></div></div>`)}</div>` : ''}
      ${!c.files.length && !P.uploads.length ? html`<p class="muted small">Images, videos and documents — visible to the members of this Studio only. Drop files anywhere on this panel.</p>` : ''}`);
  }
  function drawApproval() {
    const c = P.card;
    const last = c.approvals.find((a) => a.status !== 'cancelled');
    const me = SM.me ? SM.me.id : -1;
    const approvers = B.data.members.filter((u) => ['owner', 'manager', 'client'].includes(u.role) && u.id !== me)
      .map((u) => ({ id: u.id, label: `${u.name} — ${SM.ref.roles[u.role]}` }))
      .concat((B.data.guests || []).filter((g) => !g.card || g.card === P.id).map((g) => ({ id: g.id, label: `${g.name} — Guest (${g.role === 'editor' ? 'Editor' : 'Commenter'})` })));
    const moveHint = c.level && c.level.final && c.level.handoff !== 'off' && c.col && c.level.final.id !== c.col.id ? html`<p class="muted small">Once approved, this card moves to <b>${c.level.final.name}</b>${c.level.handoff === 'auto' && c.level.target ? html` and is handed off to <b>${c.level.target}</b>` : ''}.</p>` : '';
    let body = '';
    if (c.approval === 'pending' && last) {
      body = html`<div class="appr-box appr-pending">${SM.avatar(last.approver, 'av-m')}<div class="grow"><b>Waiting for ${last.approver ? last.approver.name : 'the approver'}</b><p class="muted small">Requested by ${last.by ? last.by.name : ''} ${fmt.ago(last.created)}</p>${last.note ? html`<p class="appr-note">“${last.note}”</p>` : ''}${c.can.decide ? moveHint : ''}</div></div>
        ${c.can.decide ? html`<form class="stack" data-form="approval-decide" data-id="${last.id}"><textarea class="input" name="reply" rows="2" maxlength="1000" placeholder="Feedback (required to request changes)" aria-label="Feedback"></textarea>
          <p class="form-error" data-error hidden></p>
          <div class="row end"><button class="btn btn-soft" name="decision" value="changes" data-decision="changes">${icon('alert')}Request changes</button><button class="btn btn-primary" name="decision" value="approved" data-decision="approved">${icon('check')}Approve</button></div></form>`
          : c.can.request ? html`<div class="row end"><button class="btn btn-ghost btn-sm" data-act="approval-cancel" data-id="${last.id}">Cancel request</button></div>` : ''}`;
    } else {
      const status = last && c.approval === last.status ? (last.status === 'approved'
        ? html`<div class="appr-box appr-approved">${icon('check-circle')}<div><b>Approved by ${last.approver ? last.approver.name : ''}</b><p class="muted small">${fmt.ago(last.decided)}${last.reply ? ' — “' + last.reply + '”' : ''}</p></div></div>`
        : html`<div class="appr-box appr-changes">${icon('alert')}<div><b>${last.approver ? last.approver.name : ''} requested changes</b><p class="appr-note">“${last.reply}”</p><p class="muted small">${fmt.ago(last.decided)}</p></div></div>`) : '';
      const form = c.can.request ? (approvers.length ? html`<form class="appr-form" data-form="approval-request">
          <label class="field"><span>Approver</span><select class="input input-sm" name="approver">${approvers.map((u) => html`<option value="${u.id}">${u.label}</option>`)}</select></label>
          <label class="field grow"><span>Note <em>optional</em></span><input class="input input-sm" name="note" maxlength="1000" placeholder="What should they look at?"></label>
          <button class="btn btn-soft">${icon('shield')}${last && c.approval === 'changes' ? 'Ask again' : 'Request approval'}</button>
          <p class="form-error" data-error hidden></p></form>${moveHint}`
        : html`<p class="muted small">Invite a client, a manager or another owner to this Studio — or share it with a client as a guest — to request their approval.</p>`) : '';
      body = html`${status}${form}`;
      if (!status && !form) { part('cp-approval', ''); return; }
    }
    part('cp-approval', html`<h3>${icon('shield')}Approval</h3>${body}`);
  }
  /** Commentaires (et mentions). Le brouillon survit aux redessins, à la fermeture du panneau et à sa réouverture. */
  function drawFeed() {
    const c = P.card;
    if (!P.modal) return;
    const keep = SM.$('#cp-comment', P.modal.el);
    const draft = keep ? keep.value : (P.drafts[c.id] || '');
    const focused = keep && document.activeElement === keep;
    part('cp-feed', html`<h3>${icon('comment')}Comments <span class="count">${c.comments.length}</span></h3>
        ${c.comments.length ? html`<ul class="comments">${c.comments.map((m) => html`<li class="comment">${SM.avatar(m.user, 'av-m')}<div class="comment-body"><header><b>${m.user ? m.user.name : 'Former member'}</b>${m.user && m.user.guest ? html`<span class="chip chip-guest">Guest</span>` : ''}<small class="muted">${fmt.ago(m.created)}</small>
          ${m.mine ? html`<button class="btn-icon btn-xs" data-act="comment-delete" data-id="${m.id}" aria-label="Delete comment">${icon('trash')}</button>` : ''}</header><p>${SM.linkify(m.body)}</p></div></li>`)}</ul>` : html`<p class="muted small">No comment yet.${c.can.comment ? ' Start the conversation — type @ to mention a teammate.' : ''}</p>`}
        ${c.can.comment ? html`<form class="comment-form" data-form="comment-add">${SM.avatar(SM.me || { name: (B.data.studio.guest || {}).email || 'Guest' }, 'av-m')}<div class="grow"><textarea class="input" id="cp-comment" name="body" rows="2" maxlength="4000" placeholder="Write a comment… @ to mention" data-input="mention" aria-label="Comment"></textarea>
          <div class="row end"><span class="muted small grow">Ctrl + Enter to send</span><button class="btn btn-primary btn-sm">${icon('send')}Comment</button></div></div></form>` : ''}`);
    const now = SM.$('#cp-comment', P.modal.el);
    if (now && draft) { now.value = draft; if (focused) now.focus(); }
    resummarize();
  }
  /** Results : lien publié, indicateurs, fin de la carte, étude de cas (portfolio). */
  function drawResults() {
    const c = P.card;
    const e = c.can.edit;
    const done = c.col && c.col.kind === 'done';
    const has = Object.keys(c.metrics).length > 0;
    const showPub = c.publishes || c.publish_url || has;
    const pf = (c.actions || []).find((a) => a.kind === 'portfolio');
    part('cp-results-in', html`
      <p class="cp-done ${done ? 'is-done' : ''}">${icon(done ? 'check-circle' : 'clock')}${done ? html`Completed${c.done_at ? ' on ' + fmt.date(c.done_at) : ''} — in <b>${c.col.name}</b>` : html`Not completed yet. Results are added once the card reaches a done column.`}</p>
      ${showPub ? html`<div class="prop"><span class="prop-k">${icon('link')}Published link</span>
        <span class="prop-v row"><input class="input input-sm grow" type="url" inputmode="url" placeholder="https://…" value="${c.publish_url}" data-change="card-field" data-field="publish_url" aria-label="Link to the published content" ${e ? '' : 'disabled'}>
          ${c.publish_url ? html`<a class="btn-icon" href="${c.publish_url}" target="_blank" rel="noopener noreferrer" title="Open the published content" aria-label="Open the published content">${icon('external')}</a>` : ''}</span></div>
      <div class="cp-sec" id="cp-metrics"><h3>${icon('chart')}Performance <em>optional</em></h3>
        <p class="muted small">Self-reported results, private to this Studio. They can feed a case study if you decide to publish one.</p>
        <div class="metrics-in">${SM.ref.metrics.map((k) => html`<label class="field"><span>${k[0].toUpperCase() + k.slice(1)}</span><input class="input input-sm" type="number" min="0" inputmode="numeric" value="${c.metrics[k] || ''}" data-change="card-metric" data-k="${k}" ${e ? '' : 'disabled'}></label>`)}</div></div>` : ''}
      ${!SM.guest && (c.portfolio || pf) ? html`<div class="cp-sec"><h3>${icon('award')}Portfolio</h3>${c.portfolio
        ? html`<a class="btn btn-soft btn-sm" href="#/profile?case=${c.portfolio}">${icon('award')}Open the case study draft</a>`
        : html`<p class="muted small">Turn this published work into a case study on your profile. It stays a draft until you publish it, and the project owner (and the client, if any) authorize it.</p><button type="button" class="btn btn-soft btn-sm" data-act="cp-action" data-key="portfolio_draft">${icon('award')}Create a portfolio draft</button>`}</div>` : ''}`);
    resummarize();
  }
  /** History : tout, ou seulement les étapes du flux, les validations ou les modifications. */
  const HIST = { all: null, workflow: ['create', 'move', 'handoff', 'archive'], approvals: ['approval'], changes: ['edit', 'assign', 'due', 'publish'] };
  function drawHist() {
    const c = P.card;
    if (!P.modal) return;
    const kinds = HIST[P.hist];
    const events = kinds ? c.events.filter((e) => kinds.includes(e.kind)) : c.events;
    const STATUS = { pending: 'Pending', approved: 'Approved', changes: 'Changes requested', cancelled: 'Cancelled' };
    part('cp-hist', html`<div class="seg-inline cp-hist-f" role="group" aria-label="Filter the history">${[['all', 'All'], ['workflow', 'Workflow'], ['approvals', 'Approvals'], ['changes', 'Changes']].map(([k, l]) => html`
        <button type="button" class="cp-hist-b${P.hist === k ? ' is-on' : ''}" data-act="cp-hist" data-k="${k}" aria-pressed="${P.hist === k ? 'true' : 'false'}">${l}</button>`)}</div>
      ${P.hist === 'approvals' && c.approvals.length ? html`<ul class="cp-appr-log">${c.approvals.map((a) => html`<li><span class="chip appr-${a.status}">${STATUS[a.status] || a.status}</span>
        <span class="grow">${a.by ? a.by.name : 'Someone'} asked ${a.approver ? a.approver.name : 'an approver'}${a.note ? ' — “' + a.note + '”' : ''}${a.reply ? html` · reply: “${a.reply}”` : ''}</span><small class="muted">${fmt.ago(a.decided || a.created)}</small></li>`)}</ul>` : ''}
      ${events.length ? html`<ul class="events">${events.map((e) => SM.eventRow(e, false))}</ul>` : html`<p class="muted small">${c.events.length || !kinds ? 'Nothing to show here.' : 'Nothing of this kind yet.'}</p>`}`);
  }
  SM.actions['cp-hist'] = (el) => { P.hist = el.dataset.k; drawHist(); };

  /* ---------------------------------------------------------------- actions */
  /** Navigation entre les parties (et ancien onglet « History ») : ouvre la partie et y va. */
  const reveal = (key, focusSel) => {
    if (!P.modal) return;
    if (key !== 'overview' && !P.parts[key]) toggle(key, true);
    const el = SM.$('#cp-' + key, P.modal.el);
    if (el) el.scrollIntoView({ block: 'start', behavior: 'smooth' });
    if (focusSel) setTimeout(() => { const f = SM.$(focusSel, P.modal.el); if (f) f.focus({ preventScroll: true }); }, 250);
  };
  function toggle(key, on) {
    P.parts[key] = on === undefined ? !P.parts[key] : on;
    const s = P.modal && SM.$('#cp-' + key, P.modal.el);
    if (!s) return;
    s.classList.toggle('is-open', P.parts[key]);
    const b = SM.$('.cp-part-toggle', s);
    b.setAttribute('aria-expanded', P.parts[key] ? 'true' : 'false');
    SM.set(b, html`${icon(P.parts[key] ? 'chevron-down' : 'chevron-right')}<span>${(SECTIONS.find((x) => x[0] === key) || [])[1]}</span>${key === 'history' ? '' : html`<small class="cp-part-sum"></small>`}`);
    SM.$('.cp-part-b', s).hidden = !P.parts[key];
    resummarize();
  }
  SM.actions['cp-part'] = (el) => toggle(el.dataset.sec);
  SM.actions['cp-tab'] = (el) => reveal(el.dataset.tab === 'comments' ? 'collab' : el.dataset.tab);
  /** Exécute une action proposée par le serveur, par l'action habituelle (le serveur garde le dernier mot). */
  SM.actions['cp-action'] = async (el) => {
    const c = P.card;
    const a = (c.actions || []).find((x) => x.key === el.dataset.key);
    if (!a) return;
    if (['move', 'handoff', 'complete'].includes(a.kind) && c.approval === 'pending'
      && !await SM.confirm({ title: 'Waiting for approval', text: `“${c.title}” is waiting for approval. Move it on anyway? If it leaves its level, the pending request is cancelled.`, ok: 'Move on' })) return;
    if (a.kind === 'complete' && !await SM.confirm({ title: a.label, text: a.confirm || '', ok: a.label })) return;
    if (a.kind === 'move' || a.kind === 'complete') {
      const r = await B.run('card_move', { id: c.id, col_id: a.col, index: 9999 });
      if (r) SM.toast(r.handoff ? `Handed off to ${r.handoff.level} › ${r.handoff.col}` : `Moved to ${a.name}`, r.handoff ? 'handoff' : '');
      return refresh();
    }
    if (a.kind === 'handoff') {
      const r = await B.run('card_handoff', { id: c.id });
      if (r) SM.toast(`Handed off to ${r.handoff.level} › ${r.handoff.col}`, 'handoff');
      return refresh();
    }
    if (a.kind === 'portfolio') {
      if (a.url) { SM.go('/' + a.url); return; }
      const r = await SM.try(SM.post('portfolio_from_studio', { studio: c.studio_id, card_ids: [c.id] }));
      if (r) { SM.toast('Draft created — complete it, then publish'); SM.go('/profile?case=' + r.id); }
      return;
    }
    if (a.kind === 'approval') return reveal('collab', 'form[data-form="approval-request"] select');
    if (a.kind === 'decide') return reveal('collab', 'form[data-form="approval-decide"] textarea');
    if (a.kind === 'results') return reveal('results', a.field === 'metrics' ? '.metrics-in input' : 'input[data-field="publish_url"]');
    if (a.kind === 'edit') {
      if (a.field === 'body') return reveal('overview', '.ed-body[data-rich="card-body"]');
      if (a.field === 'publish_at') return reveal('planning', 'input[data-field="publish_at"]');
      // « Address the requested changes » : la conversation (la réponse du validateur y est, juste au-dessus).
      return reveal('collab', '#cp-comment');
    }
  };

  SM.actions['cp-menu'] = (el) => B.cardMenu(el, P.id, { align: 'right' });
  SM.actions['cp-sharepub'] = (el) => SM.sharePublishMenu(el, P.card);
  SM.actions['cp-share'] = () => SM.cardShareDialog(B.id, P.id);
  SM.actions['cp-move'] = (el) => B.pickColumn(el, P.card.col_id, async (col) => {
    const r = await B.run('card_move', { id: P.id, col_id: col.id, index: 9999 });
    if (r && r.handoff) SM.toast(`Handed off to ${r.handoff.level} › ${r.handoff.col}`, 'handoff');
    refresh();
  });
  SM.actions['cp-handoff'] = async () => {
    const r = await B.run('card_handoff', { id: P.id });
    if (r) SM.toast(`Handed off to ${r.handoff.level} › ${r.handoff.col}`, 'handoff');
    refresh();
  };
  SM.changes['card-title'] = (el) => { const v = el.value.trim(); if (!v) { el.value = P.card.title; grow(el); return; } if (v !== P.card.title) save({ title: v }); };
  document.addEventListener('keydown', (e) => {
    if (e.target.classList && e.target.classList.contains('cp-title') && e.key === 'Enter') { e.preventDefault(); e.target.blur(); }
    if (e.target.id === 'cp-comment' && e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); e.target.form.requestSubmit(); }
  });
  SM.changes['card-field'] = (el) => {
    if (!P.card || el.value === P.card[el.dataset.field]) return;
    const f = el.dataset.field;
    save({ [f]: el.value }, f === 'publish_url' ? [drawResults, drawSummary] : f === 'due' || f === 'publish_at' ? [drawProps, drawSummary] : f === 'ctype' ? [drawProps, drawSummary, drawContent, drawResults] : []);
  };
  // Légende et direction créative : enregistrées en quittant le champ (et à la fermeture du panneau).
  SM.changes['card-text'] = (el) => { if (P.card && el.value !== P.card[el.dataset.field]) save({ [el.dataset.field]: el.value }); };
  SM.changes['card-tags'] = (el) => save({ tags: SM.chips.value(el) });
  SM.changes['card-metric'] = () => {
    const m = {};
    SM.$$('[data-change="card-metric"]', P.modal.el).forEach((i) => { if (+i.value > 0) m[i.dataset.k] = Math.round(+i.value); });
    save({ metrics: m });
  };
  // Description et script s'enregistrent quand on quitte l'éditeur (et à la fermeture du panneau).
  document.addEventListener('focusout', (e) => {
    const ed = e.target.closest && e.target.closest('[data-rich="card-body"], [data-rich="card-script"]');
    if (!ed || !P.card || !P.modal || !P.modal.el.contains(ed)) return;
    const k = ed.dataset.rich.slice(5);
    const v = SM.editorValue(ed);
    if (v !== P.card[k]) save({ [k]: v }, [() => { resummarize(); }]);
  });
  SM.actions['cp-assignee'] = (el) => B.pickMember(el, { current: P.card.assignee, none: 'Nobody' }, (uid) => save({ assignee: uid }, [drawProps]));
  SM.actions['cp-members'] = (el) => {
    const set = new Set(P.card.members);
    SM.menu(el, B.data.members.map((u) => ({ label: u.name, hint: SM.ref.roles[u.role], html: SM.avatar(u, 'av-s'), checked: set.has(u.id), act: (it) => { if (it.checked) set.add(u.id); else set.delete(u.id); save({ members: Array.from(set) }, [drawProps]); } })), { keep: true, search: B.data.members.length > 6, width: 260 });
  };
  SM.actions['cp-priority'] = (el) => B.pickPriority(el, P.card.priority, (p) => save({ priority: p }, [drawProps]));
  SM.actions['cp-platforms'] = (el) => {
    const set = new Set(P.card.platforms);
    SM.menu(el, Object.entries(SM.ref.platforms).map(([k, l]) => ({ label: l, checked: set.has(k), act: (it) => { if (it.checked) set.add(k); else set.delete(k); save({ platforms: Array.from(set) }, [drawProps, drawContent]); } })), { keep: true, width: 220 });
  };

  /** Petite écriture liée à la carte, puis rechargement de la carte et du tableau. */
  const act = async (action, body) => { const r = await SM.try(SM.post(action, body)); if (r) { await refresh(); B.reload(); } return r; };
  SM.forms['check-add'] = async (form, data) => {
    if (!data.text.trim()) return;
    await SM.post('check_save', { card_id: P.id, text: data.text });
    const r = await SM.get('card_get', { id: P.id });
    if (P.failed) Object.assign(r.card, P.failed);
    P.card = r.card;
    drawChecks(); drawFeed(); drawHist(); drawNext();
    const input = SM.$('.check-add input', P.modal.el);
    if (input) input.focus();
    B.reload();
  };
  SM.changes['check-toggle'] = async (el) => {
    const k = P.card.checks.find((x) => x.id === +el.dataset.id);
    if (k) k.done = el.checked;
    drawChecks();
    if (!await SM.try(SM.post('check_save', { id: +el.dataset.id, done: el.checked }))) refresh(); else B.reload();
  };
  SM.actions['check-delete'] = async (el) => { P.card.checks = P.card.checks.filter((x) => x.id !== +el.dataset.id); drawChecks(); if (!await SM.try(SM.post('check_delete', { id: +el.dataset.id }))) refresh(); else B.reload(); };

  async function upload(files) {
    const id = P.id;
    for (const file of files.slice(0, 10)) {
      const u = { name: file.name, p: 0 };
      P.uploads.push(u);
      drawFiles();
      try {
        await SM.upload('card', file, { card_id: id }, (p) => { u.p = p; if (P.id === id) drawFiles(); });
      } catch (e) { SM.toast(e.message, 'error'); }
      P.uploads = P.uploads.filter((x) => x !== u);
    }
    if (P.id === id) { await refresh(); drawFiles(); }
    B.reload();
  }
  SM.changes['card-upload'] = (el) => { const files = Array.from(el.files); el.value = ''; if (files.length) upload(files); };
  SM.actions['file-delete'] = async (el) => {
    if (!await SM.confirm({ title: 'Remove this attachment?', text: `“${el.dataset.name}” will be deleted for everyone.`, ok: 'Remove', danger: true })) return;
    act('attach_delete', { id: +el.dataset.id });
  };
  SM.actions.lightbox = (el) => SM.modal(html`<figure class="lightbox"><img src="${SM.fileUrl(el.dataset.token)}" alt="${el.dataset.name}"><figcaption><span>${el.dataset.name}</span><a class="btn btn-soft btn-sm" href="${SM.fileUrl(el.dataset.token, false, true)}">${icon('download')}Download</a><button class="btn-icon" data-act="modal-close" aria-label="Close">${icon('x')}</button></figcaption></figure>`, { size: 'xl', cls: 'modal-bare' });

  SM.forms['approval-request'] = async (form, data) => {
    await SM.post('approval_request', { card_id: P.id, approver: /^g\d+$/.test(data.approver) ? data.approver : +data.approver, note: data.note });
    SM.toast('Approval requested');
    await refresh();
    B.reload();
  };
  SM.forms['approval-decide'] = async (form, data, e) => {
    const decision = (e.submitter && e.submitter.dataset.decision) || 'approved';
    const r = await SM.post('approval_decide', { id: +form.dataset.id, decision, reply: data.reply });
    if (r.handoff) SM.toast(`Approved — handed off to ${r.handoff.level} › ${r.handoff.col}`, 'handoff');
    else SM.toast(decision === 'approved' ? (r.moved ? `Approved — moved to ${r.moved}` : 'Approved') : 'Changes requested');
    await refresh();
    B.reload();
  };
  SM.actions['approval-cancel'] = (el) => act('approval_cancel', { id: +el.dataset.id });

  SM.forms['comment-add'] = async (form, data) => {
    if (!data.body.trim()) { form.body.focus(); return; }
    await SM.post('comment_add', { card_id: P.id, body: data.body });
    form.body.value = '';
    delete P.drafts[P.id];
    await refresh();
    drawFeed();
    B.reload();
  };
  SM.actions['comment-delete'] = async (el) => {
    if (!await SM.confirm({ title: 'Delete this comment?', ok: 'Delete', danger: true })) return;
    act('comment_delete', { id: +el.dataset.id });
  };
  /** Saisie de « @ » dans un commentaire : propose les membres du Studio. */
  SM.inputs.mention = (el) => {
    grow(el);
    const before = el.value.slice(0, el.selectionStart);
    const m = before.match(/(^|\s)@([a-z0-9._-]*)$/i);
    if (!m || !B.data) { SM.closeMenus(); return; }
    const q = m[2].toLowerCase();
    const list = B.data.members.filter((u) => (!SM.me || u.id !== SM.me.id) && (u.handle.includes(q) || u.name.toLowerCase().includes(q))).slice(0, 6);
    if (!list.length) { SM.closeMenus(); return; }
    SM.closeMenus();
    SM.menu(el, list.map((u) => ({ label: u.name, hint: '@' + u.handle, html: SM.avatar(u, 'av-s'), act: () => {
      const start = before.length - m[2].length;
      el.value = el.value.slice(0, start) + u.handle + ' ' + el.value.slice(el.selectionStart);
      el.focus();
      el.selectionStart = el.selectionEnd = start + u.handle.length + 1;
    } })), { width: 250 });
  };
})();
