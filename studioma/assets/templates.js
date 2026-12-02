/*
 * Studioma — modèles de Studio (lib/templates.php) : bibliothèque (#/templates, modèles officiels et personnels,
 * filtres par catégorie), aperçu du Studio qu'un modèle crée, « Use template » (projet, nom, date de départ, fuseau,
 * paramètres, cartes d'exemple), relecture et approbation des brouillons (écrits par un assistant IA ou enregistrés
 * depuis un Studio), et « Save as template… » depuis le menu d'un Studio. Rien n'est créé sans l'action de la personne.
 */
(function () {
  'use strict';
  const { html, icon, fmt } = SM;

  let lib = null;
  const load = async (fresh) => { if (!lib || fresh) lib = await SM.get('templates'); return lib; };
  SM.dropTemplates = () => { lib = null; };
  const STAGES = { ideas: 'Ideas', progress: 'In progress', review: 'Review', ready: 'Ready' };
  const ROLES = { principal: 'Start', final: 'Hands off', done: 'Done', cancelled: 'Cancelled' };
  const ready = (t) => t.official || t.status === 'ready';
  const find = (ref) => (lib ? lib.official.concat(lib.mine).find((t) => t.ref === ref) : null);
  const catLabel = (k) => (lib && lib.categories[k]) || k;
  /** Identifiant d'une demande de création : le même tant que la fenêtre est ouverte (un nouvel essai ne duplique rien). */
  const requestId = () => 'ui-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
  const today = () => { const d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
  const timezone = () => { try { return Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) { return ''; } };

  /* ---------------------------------------------------------- bibliothèque */
  const flow = (t) => (t.levels.length
    ? html`<div class="flow">${t.levels.map((l, i) => html`${i ? html`<span class="flow-arrow">${icon('chevron-right')}</span>` : ''}<span class="flow-step c-${l.color}" title="${l.cols.join(' · ')}"><em>${l.icon}</em><span>${l.name}</span><b>${l.cols.length}</b></span>`)}</div>`
    : html`<p class="muted small">No level: design your own workflow.</p>`);
  const card = (t) => html`<article class="panel tpl-card" data-cat="${t.category}">
      <header class="row"><div class="grow"><h2 class="tpl-title">${t.name}</h2><small class="muted">${catLabel(t.category)}${t.official ? ' · Official' : t.source === 'ai' ? ' · Written by an AI assistant' : t.source === 'studio' ? ' · From a Studio' : ''}</small></div>
        ${!t.official ? html`<span class="chip ${ready(t) ? 'chip-ok' : 'chip-warn'}">${ready(t) ? 'Ready' : 'Draft'}</span>` : ''}</header>
      ${t.description ? html`<p class="muted small clamp-2">${t.description}</p>` : ''}
      ${flow(t)}
      <footer class="tpl-card-foot"><small class="muted">${t.cards ? t.cards + ' example card' + (t.cards > 1 ? 's' : '') : 'No example cards'}</small>
        <span class="row"><button class="btn btn-ghost btn-sm" data-act="tpl-preview" data-ref="${t.ref}" aria-label="${(ready(t) ? 'Preview ' : 'Review ') + t.name}">${ready(t) ? 'Preview' : 'Review'}</button>
        ${ready(t) ? html`<button class="btn btn-primary btn-sm" data-act="tpl-use" data-ref="${t.ref}" aria-label="${'Use ' + t.name}">Use</button>` : ''}</span></footer>
    </article>`;

  let state = { tab: 'official', cat: '' };
  const drawList = (view) => {
    const list = state.tab === 'mine' ? lib.mine : lib.official;
    const cats = Object.keys(lib.categories).filter((k) => list.some((t) => t.category === k));
    if (state.cat && !cats.includes(state.cat)) state.cat = '';
    SM.set(SM.$('[data-tpl-body]', view), html`
      ${cats.length > 1 ? html`<nav class="tpl-filters" aria-label="Categories">${[''].concat(cats).map((k) => html`<button type="button" class="btn btn-sm ${state.cat === k ? 'btn-primary' : 'btn-ghost'}" data-act="tpl-cat" data-cat="${k}" aria-pressed="${state.cat === k ? 'true' : 'false'}">${k ? catLabel(k) : 'All'}</button>`)}</nav>` : ''}
      ${list.length ? html`<div class="grid grid-3 tpl-grid">${list.map((t) => { const c = card(t); return state.cat && t.category !== state.cat ? html`<div hidden>${c}</div>` : c; })}</div>`
        : SM.empty('layers', 'No template of your own yet', 'Save a Studio\'s workflow as a template from its menu (⋯ › Save as template), or ask your AI assistant to draft one: it lands here for you to review.')}`);
    SM.$$('.tpl-tabs [data-tab]', view).forEach((b) => { const on = b.dataset.tab === state.tab; b.classList.toggle('is-active', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
  };
  SM.route(/^\/templates$/, async (m, ctx) => {
    SM.set(ctx.view, html`<div class="page"><header class="page-head"><h1>Templates</h1></header>${SM.loading(3)}</div>`);
    await load(true);
    if (!ctx.alive()) return;
    const q = SM.query();
    const review = +q.get('review') || 0;
    state = { tab: review || q.get('tab') === 'mine' ? 'mine' : 'official', cat: '', project: +q.get('project') || 0 };
    SM.set(ctx.view, html`<div class="page">
      <header class="page-head"><div><h1>Templates</h1><p class="muted">Start a Studio from a ready-made workflow, or reuse your own. Nothing is shared: your templates stay private.</p></div></header>
      <div class="tabs"><a class="tab" href="#/studios">${icon('board')}Studios</a><a class="tab" href="#/work">${icon('checklist')}My work</a><a class="tab is-active" href="#/templates" aria-current="page">${icon('layers')}Templates</a></div>
      <div class="tabs tabs-sm tpl-tabs" role="tablist" aria-label="Templates">
        <button type="button" class="tab" role="tab" data-act="tpl-tab" data-tab="official">Official <span class="muted">${lib.official.length}</span></button>
        <button type="button" class="tab" role="tab" data-act="tpl-tab" data-tab="mine">My templates <span class="muted">${lib.mine.length}</span></button>
      </div>
      <div class="stack" data-tpl-body></div>
    </div>`);
    drawList(ctx.view);
    if (review) preview('p' + review);
  });
  SM.actions['tpl-tab'] = (el) => { state.tab = el.dataset.tab; state.cat = ''; drawList(SM.$('#view')); };
  SM.actions['tpl-cat'] = (el) => { state.cat = el.dataset.cat; drawList(SM.$('#view')); };

  /* ------------------------------------------------------------- aperçu */
  const levelBlock = (l) => html`<section class="tpv-level c-${l.color}">
      <header><em>${l.icon}</em><b>${l.name}</b></header>
      <ol class="tpv-cols">${l.columns.map((c) => html`<li><span class="grow">${c.name}</span>
        ${c.role ? html`<span class="chip ${c.role === 'done' ? 'chip-ok' : c.role === 'cancelled' ? '' : 'chip-soft'}">${ROLES[c.role]}</span>` : ''}
        ${c.stage ? html`<span class="chip">${STAGES[c.stage]}</span>` : ''}</li>`)}</ol>
      <p class="small muted">${l.final && l.to ? html`${icon('chevron-right')}From “${l.final}” to <b>${l.to}</b>: ${l.handoff === 'manual' ? 'manual handoff (Send button)' : l.handoff === 'auto' ? 'automatic handoff' : 'no handoff'}` : 'No handoff from this level'}</p>
    </section>`;
  const cardRow = (c) => html`<li><span class="grow"><b>${c.title}</b><small class="muted">${c.column}${c.type ? ' · ' + ((SM.ref.content_types || {})[c.type] || c.type) : ''}${c.checklist ? ' · ' + c.checklist + ' checklist item' + (c.checklist > 1 ? 's' : '') : ''}</small></span>
      ${c.publish_at ? html`<span class="chip">${icon('calendar')}${fmt.day(c.publish_at.slice(0, 10))}${c.publish_at.length > 10 ? ' ' + c.publish_at.slice(11) : ''}</span>` : c.due ? html`<span class="chip">${icon('flag')}Due ${fmt.day(c.due)}</span>` : ''}</li>`;
  let chooseCb = null;
  async function preview(ref, opts) {
    chooseCb = opts && opts.choose ? opts.choose : null;
    await load();
    const t = find(ref);
    if (!t) { SM.toast('This template no longer exists.', 'error'); return; }
    const m = SM.modal(html`${SM.modalHead(t.name, t.description)}<div class="modal-body">${SM.loading(3)}</div>`, { size: 'l', cls: 'tpl-preview' });
    const r = await SM.try(SM.post('template_preview', { template: ref, timezone: timezone(), start: today() }));
    if (!r || !document.contains(m.el)) return;
    const p = r.preview;
    const mine = !t.official;
    SM.set(m.el.querySelector('.modal-body'), html`<div class="stack">
        <p class="row row-wrap">${t.official ? html`<span class="chip chip-soft">Official</span>` : html`<span class="chip ${ready(t) ? 'chip-ok' : 'chip-warn'}">${ready(t) ? 'Ready' : 'Draft'} · version ${t.version}</span>`}
          <span class="chip">${catLabel(t.category)}</span><span class="chip">${p.view === 'advanced' ? 'Opens in Advanced mode' : p.view === 'simple' ? 'Opens in Simple mode' : 'Uses each person\'s mode'}</span></p>
        ${t.use ? html`<p class="small"><b>Best for:</b> ${t.use}</p>` : ''}
        ${mine && !ready(t) ? html`<p class="notice notice-warn">${icon('info')}<span>${t.source === 'ai' ? 'An AI assistant wrote this draft.' : 'This template changed since it was last approved.'} Check its levels, columns and example cards: once you approve it, it can create Studios (including from your AI assistant).</span></p>` : ''}
        ${!p.mapped && p.levels.length ? html`<p class="notice">${icon('info')}<span>Some columns have no Simple Mode stage: Simple Mode will show the real columns until a manager matches them.</span></p>` : ''}
        <h3 class="section-title">Workflow</h3>
        ${p.levels.length ? html`<div class="tpv-levels">${p.levels.map(levelBlock)}</div>` : html`<p class="muted">An empty Studio: you add your own levels and columns.</p>`}
        ${p.cards.length ? html`<h3 class="section-title">Example cards <small class="muted">(dates from today)</small></h3><ul class="tpv-cards">${p.cards.map(cardRow)}</ul>` : ''}
        ${t.params && t.params.length ? html`<p class="small muted">You can personalize: ${t.params.map((x) => x.label).join(', ')}.</p>` : ''}
      </div>
      <footer class="modal-foot">${mine ? html`<button type="button" class="btn btn-ghost btn-danger" data-act="tpl-delete" data-id="${t.id}">${icon('trash')}Delete</button><span class="grow"></span>` : ''}
        <button type="button" class="btn btn-ghost" data-act="modal-close">Close</button>
        ${chooseCb ? html`<button type="button" class="btn btn-primary" data-act="tpl-choose" data-ref="${ref}">Choose this template</button>`
          : ready(t) ? html`<button type="button" class="btn btn-primary" data-act="tpl-use" data-ref="${ref}">Use template</button>`
          : html`<button type="button" class="btn btn-primary" data-act="tpl-approve" data-id="${t.id}">${icon('check')}Approve</button>`}</footer>`);
  }
  SM.actions['tpl-preview'] = (el) => preview(el.dataset.ref);
  // Aperçu réutilisé par les premiers pas (assets/onboarding.js) : « Choose this template » au lieu de « Use template ».
  SM.actions['tpl-choose'] = (el) => { const cb = chooseCb; chooseCb = null; SM.closeModals(); if (cb) cb(el.dataset.ref); };
  SM.templatePreview = preview;
  SM.templateUtil = { today, timezone, requestId };
  SM.actions['tpl-approve'] = async (el) => {
    SM.busy(el, true);
    const r = await SM.try(SM.post('template_approve', { id: +el.dataset.id }));
    SM.busy(el, false);
    if (!r) return;
    SM.closeModals();
    SM.toast('Template approved: it can now create Studios');
    await load(true);
    state.tab = 'mine';
    if (SM.$('[data-tpl-body]')) drawList(SM.$('#view'));
  };
  SM.actions['tpl-delete'] = async (el) => {
    const t = find('p' + el.dataset.id);
    if (!await SM.confirm({ title: 'Delete this template?', text: `“${t ? t.name : 'This template'}” will be deleted. Studios already created from it don't change.`, ok: 'Delete', danger: true })) return;
    if (!await SM.try(SM.post('template_delete', { id: +el.dataset.id }))) return;
    SM.closeModals();
    SM.toast('Template deleted');
    await load(true);
    if (SM.$('[data-tpl-body]')) drawList(SM.$('#view'));
  };

  /* ------------------------------------------------------- utiliser un modèle */
  async function useDialog(ref, projectId) {
    const [w] = await Promise.all([SM.try(SM.workspace(true)), load()]);
    const t = find(ref);
    if (!w || !t) return;
    SM.closeModals();
    const projects = w.projects.filter((p) => !p.archived && !p.limited && (p.role === 'owner' || p.role === 'manager'));
    const chosen = projectId || (state && state.project) || (projects[0] ? projects[0].id : 0);
    const defaults = {};
    (t.params || []).forEach((x) => { defaults[x.key] = x.default || x.label; });
    const studioName = String(t.studio_name || t.name).replace(/\{\{([a-z0-9_-]+)\}\}/g, (all, k) => defaults[k] || all);
    SM.modal(html`${SM.modalHead('Use “' + t.name + '”', 'A new Studio with its own copy of this workflow. The template doesn\'t change.')}
      <form class="modal-body stack" data-form="tpl-apply">
        <input type="hidden" name="template" value="${ref}"><input type="hidden" name="request_id" value="${requestId()}"><input type="hidden" name="timezone" value="${timezone()}">
        <div class="field-row"><label class="field"><span>Project</span><select class="input" name="project_id" data-change="tpl-project">
            ${projects.map((p) => html`<option value="${p.id}" ${p.id === chosen ? 'selected' : ''}>${p.name}</option>`)}<option value="new" ${projects.length ? '' : 'selected'}>New project…</option></select></label>
          <label class="field" data-new-project ${projects.length ? 'hidden' : ''}><span>New project name</span><input class="input" name="project_name" maxlength="80" placeholder="e.g. Acme"></label></div>
        <div class="field-row"><label class="field"><span>Studio name <em>optional</em></span><input class="input" name="name" maxlength="80" placeholder="${studioName}"></label>
          <label class="field"><span>Start date</span><input class="input" type="date" name="start" value="${today()}" required></label></div>
        ${(t.params || []).length ? html`<div class="field-row">${t.params.map((x) => html`<label class="field"><span>${x.label}</span><input class="input" name="${'param.' + x.key}" maxlength="60" placeholder="${x.default}"></label>`)}</div>` : ''}
        ${t.cards ? html`<label class="check"><input type="checkbox" name="examples" checked><span>Add the ${t.cards} example card${t.cards > 1 ? 's' : ''} <small class="muted">— dates count from the start date; they earn nothing on your Journey until you make them yours</small></span></label>` : ''}
        <div data-plan></div>
        <p class="small muted">${icon('lock')}Only the workflow and generic examples are copied: no people, client data, files, comments or approvals.</p>
        <p class="form-error" data-error hidden></p>
        <footer class="modal-foot"><button type="button" class="btn btn-ghost" data-act="modal-close">Cancel</button><button type="submit" class="btn btn-primary">Create Studio</button></footer>
      </form>`, { size: 'l' });
    planCheck();
  }
  /** Ce que la formule permet, avant de valider (aperçu, rien n'est écrit). */
  async function planCheck() {
    const form = SM.$('form[data-form="tpl-apply"]');
    if (!form) return;
    const d = SM.formData(form);
    const r = await SM.post('template_preview', { template: d.template, project_id: d.project_id === 'new' ? 0 : +d.project_id, examples: d.examples !== false }).catch(() => null);
    const box = form.querySelector('[data-plan]');
    if (!r || !box || !document.contains(box)) return;
    SM.set(box, r.preview.plan.length ? html`<p class="notice notice-warn">${icon('alert')}<span>${r.preview.plan.join(' ')}</span></p>` : '');
  }
  SM.changes['tpl-project'] = (el) => {
    const form = el.closest('form');
    form.querySelector('[data-new-project]').hidden = el.value !== 'new';
    if (el.value === 'new') form.querySelector('[name=project_name]').focus();
    planCheck();
  };
  SM.actions['tpl-use'] = (el) => useDialog(el.dataset.ref, +el.dataset.project || 0);
  SM.forms['tpl-apply'] = async (form, data) => {
    const params = {};
    Object.keys(data).filter((k) => k.startsWith('param.')).forEach((k) => { if (String(data[k]).trim()) params[k.slice(6)] = data[k]; });
    const body = { template: data.template, request_id: data.request_id, timezone: data.timezone, start: data.start, name: data.name, params, examples: data.examples !== false };
    if (data.project_id === 'new') body.project_name = data.project_name; else body.project_id = +data.project_id;
    if (data.project_id === 'new' && !String(data.project_name || '').trim()) throw new SM.UserError('Name the new project.');
    const r = await SM.post('template_apply', body);
    SM.closeModals();
    SM.dropWorkspace();
    SM.toast(r.reused ? 'This Studio was already created' : 'Studio created from the template');
    SM.go('/studio/' + r.studio_id);
  };

  /* ------------------------------------------------ Studio → modèle personnel */
  SM.studioTemplateDialog = async (studioId, owner) => {
    await load();
    SM.modal(html`${SM.modalHead('Save as template', 'Reuse this Studio\'s workflow to start new Studios. The template is private to you.')}
      <form class="modal-body stack" data-form="studio-template">
        <input type="hidden" name="studio" value="${studioId}">
        <div class="field-row"><label class="field"><span>Template name</span><input class="input" name="name" maxlength="80" required placeholder="e.g. Weekly reels workflow" autofocus></label>
          <label class="field"><span>Category</span><select class="input" name="category">${Object.entries(lib.categories).map(([k, l]) => html`<option value="${k}" ${k === 'other' ? 'selected' : ''}>${l}</option>`)}</select></label></div>
        <label class="field"><span>Description <em>optional</em></span><textarea class="input" name="description" rows="2" maxlength="600"></textarea></label>
        ${owner ? html`<label class="check"><input type="checkbox" name="examples"><span>Include card titles, types and checklists as examples</span></label>` : ''}
        <p class="notice">${icon('lock')}<span>Saved: levels, columns, handoffs, Simple Mode stages and the Studio's display mode. <b>Never saved:</b> the Studio's name, card descriptions, scripts, captions, comments, files, links, people, dates and approvals.</span></p>
        <p class="form-error" data-error hidden></p>
        <footer class="modal-foot"><button type="button" class="btn btn-ghost" data-act="modal-close">Cancel</button><button type="submit" class="btn btn-primary">Save template</button></footer>
      </form>`);
  };
  SM.forms['studio-template'] = async (form, data) => {
    await SM.post('studio_template_save', { studio: +data.studio, name: data.name, category: data.category, description: data.description, examples: !!data.examples });
    SM.closeModals();
    SM.dropTemplates();
    SM.toast('Template saved', 'ok', { href: '#/templates?tab=mine', label: 'View' });
  };
})();
