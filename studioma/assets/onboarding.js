/*
 * Studioma — premiers pas guidés (lib/onboarding.php) : trois étapes courtes pour un nouveau compte (#/welcome) —
 * l'objectif, le premier espace (nom, catégorie facultative, modèle recommandé avec son aperçu), puis la création et une
 * première action utile —, avec reprise (l'avancement est enregistré), passage possible à chaque étape, et le même
 * assistant pour tout nouveau projet (#/setup, sans rien changer aux préférences). Ensuite, un seul conseil à la fois,
 * là où il sert (accueil, Studio des premiers pas). Rien n'est envoyé avant l'acceptation des conditions d'utilisation.
 */
(function () {
  'use strict';
  const { html, icon } = SM;

  const U = () => SM.templateUtil || { today: () => new Date().toISOString().slice(0, 10), timezone: () => '', requestId: () => 'ui-' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10) };
  const setup = () => SM.me && SM.me.setup ? SM.me.setup : { status: 'none', eligible: false, step: 0 };
  const canWrite = () => !!(SM.me && SM.me.terms);
  const company = () => (SM.me.kind === 'company' && SM.adminCompanies ? SM.adminCompanies()[0] : null) || null;
  /** Assistant (#/setup) : état gardé dans l'onglet (reprise après un rechargement), identifiant neuf à chaque création. */
  const WKEY = 'stm.setup';
  const wizard = {
    get() { try { return JSON.parse(sessionStorage.getItem(WKEY) || 'null') || null; } catch (e) { return null; } },
    set(v) { try { sessionStorage.setItem(WKEY, JSON.stringify(v)); } catch (e) { /* stockage indisponible : l'assistant marche quand même */ } },
    clear() { try { sessionStorage.removeItem(WKEY); } catch (e) { /* idem */ } },
  };

  let W = null;   // écran en cours : { mode, data, step, state }

  const stepsBar = (step) => html`<ol class="steps ob-steps" aria-label="Setup steps">${[1, 2, 3].map((n) => html`${n > 1 ? html`<i aria-hidden="true"></i>` : ''}<li class="${n === step ? 'is-on' : n < step ? 'is-done' : ''}" ${n === step ? html`aria-current="step"` : ''}><span class="sr-only">Step </span>${n}</li>`)}</ol>`;
  const flow = (t) => (t.levels.length ? html`<span class="flow">${t.levels.map((l, i) => html`${i ? html`<span class="flow-arrow">${icon('chevron-right', 'ico-dir')}</span>` : ''}<span class="flow-step c-${l.color}"><em>${l.icon}</em><span>${l.name}</span></span>`)}</span>` : '');

  /* ------------------------------------------------------------- étape 1 */
  const goalStep = () => {
    const goal = W.state.goal;
    return html`${stepsBar(1)}
      <h1>${W.mode === 'wizard' ? 'Set up a new project' : html`Welcome, ${SM.me.name.split(' ')[0]} 👋`}</h1>
      <p class="lead">What would you like to achieve?</p>
      <form data-form="ob-goal" class="stack">
        <fieldset class="ob-goals"><legend class="sr-only">Your goal</legend>
          ${W.data.goals.map((g) => html`<label class="ob-goal"><input type="radio" name="goal" value="${g.key}" ${g.key === goal ? 'checked' : ''} required>
            <span class="ob-goal-box"><span class="ob-goal-ico">${icon(g.icon)}</span><span><b>${g.label}</b><small>${g.hint}</small></span></span></label>`)}
        </fieldset>
        <p class="form-error" data-error hidden></p>
        <div class="row between row-wrap">${W.mode === 'wizard' ? html`<a class="muted" href="#/projects">Cancel</a>` : html`<button type="button" class="btn btn-ghost" data-act="ob-skip">Skip for now</button>`}
          <button type="submit" class="btn btn-primary">Continue ${icon('arrow-right', 'ico-dir')}</button></div>
      </form>`;
  };
  SM.forms['ob-goal'] = async (form, data) => {
    W.state.goal = data.goal;
    W.state.template = '';
    const r = await persist({ goal: data.goal, template: '', step: 2 });
    await refreshChoices(r);
    go(2);
  };
  /** Modèles proposés pour l'objectif et la catégorie en cours (lecture seule, possible avant les conditions). */
  async function refreshChoices(saved) {
    if (saved && saved.choices) { W.data.choices = saved.choices; return; }
    const g = await SM.try(SM.get('onboarding', { goal: W.state.goal || '', category: W.state.category || '' }));
    if (g) W.data.choices = g.choices;
  }

  /* ------------------------------------------------------------- étape 2 */
  const workspaceStep = () => {
    const st = W.state;
    const choices = W.data.choices;
    const chosen = choices.find((t) => t.ref === st.template) || choices[0];
    const co = company();
    const name = st.name !== undefined ? st.name : (co ? co.name : '');
    return html`${stepsBar(2)}
      <h1>Prepare your workspace</h1>
      <p class="lead">Only the essentials — you can change everything later.</p>
      <form data-form="ob-workspace" class="stack">
        <div class="field-row"><label class="field"><span>Project or brand name</span><input class="input" name="name" maxlength="80" required value="${name}" placeholder="e.g. Atlas Café" data-change="ob-draft" autofocus></label>
          <label class="field"><span>Business category <em>optional</em></span><select class="input" name="category" data-change="ob-category"><option value="">Choose…</option>
            ${Object.entries(W.data.categories).map(([k, l]) => html`<option value="${k}" ${k === st.category ? 'selected' : ''}>${l}</option>`)}</select></label></div>
        <fieldset class="field ob-tpls"><legend>Workspace template</legend><div class="ob-tpl-list" data-ob-tpls>${tplList(choices, chosen)}</div>
          <a class="small" href="#/templates" data-act="ob-more-templates">${icon('layers')}See all templates</a>
        </fieldset>
        <div data-ob-examples>${examplesBox(chosen)}</div>
        <details class="ob-more"><summary>More options</summary>
          <label class="field"><span>Studio name <em>optional</em></span><input class="input" name="studio_name" maxlength="80" value="${st.studio_name || ''}" placeholder="${studioName(chosen, name)}" data-change="ob-draft"></label>
        </details>
        <div data-plan></div>
        <p class="form-error" data-error hidden></p>
        <div class="row between row-wrap"><span class="row"><button type="button" class="btn btn-ghost" data-act="ob-back">${icon('chevron-left', 'ico-dir')}Back</button>
          ${W.mode === 'wizard' ? '' : html`<button type="button" class="btn btn-ghost" data-act="ob-skip">Skip for now</button>`}</span>
          <button type="submit" class="btn btn-primary">Create my workspace ${icon('arrow-right', 'ico-dir')}</button></div>
      </form>`;
  };
  const tplList = (choices, chosen) => html`${choices.map((t) => html`<label class="ob-tpl"><input type="radio" name="template" value="${t.ref}" ${chosen && t.ref === chosen.ref ? 'checked' : ''} data-change="ob-template">
      <span class="ob-tpl-box"><span class="row row-wrap"><b>${t.name}</b>${t.recommended ? html`<span class="chip chip-soft">${icon('sparkles')}Recommended</span>` : ''}</span>
        <small class="muted">${t.description}</small>${flow(t)}</span>
      <button type="button" class="btn btn-ghost btn-sm ob-tpl-prev" data-act="ob-preview" data-ref="${t.ref}" aria-label="${'Preview ' + t.name}">${icon('eye')}<span>Preview</span></button></label>`)}`;
  const examplesBox = (chosen) => (chosen && chosen.cards ? html`<label class="check"><input type="checkbox" name="examples" ${W.state.examples === false ? '' : 'checked'} data-change="ob-draft"><span>Add ${chosen.cards} example card${chosen.cards > 1 ? 's' : ''} <small class="muted">— a starting point you can edit or delete</small></span></label>` : '');
  /** Après un changement de modèle ou de catégorie : seules les parties concernées changent (focus et saisie gardés). */
  const refreshParts = (list) => {
    const form = SM.$('form[data-form="ob-workspace"]');
    if (!form) return;
    const chosen = W.data.choices.find((t) => t.ref === W.state.template) || W.data.choices[0];
    if (list) SM.set(form.querySelector('[data-ob-tpls]'), tplList(W.data.choices, chosen));
    SM.set(form.querySelector('[data-ob-examples]'), examplesBox(chosen));
    form.studio_name.placeholder = studioName(chosen, form.name.value);
    planCheck();
  };
  const studioName = (t, name) => (t ? String(t.studio_name || t.name).replace(/\{\{([a-z0-9_-]+)\}\}/g, () => name || 'your brand') : '');
  /** Lecture du formulaire de l'étape 2 dans l'état (pour la reprise). */
  const readForm = () => {
    const form = SM.$('form[data-form="ob-workspace"]');
    if (!form) return;
    const d = SM.formData(form);
    Object.assign(W.state, { name: d.name, category: d.category || '', template: d.template || W.state.template, studio_name: d.studio_name || '', examples: d.examples !== false });
  };
  const draft = () => ({ name: W.state.name || '', studio_name: W.state.studio_name || '', examples: W.state.examples !== false });
  SM.changes['ob-draft'] = () => { readForm(); persist({ draft: draft() }); };
  SM.changes['ob-template'] = () => { readForm(); persist({ template: W.state.template }); refreshParts(false); };
  SM.changes['ob-category'] = async () => {
    readForm();
    await refreshChoices(await persist({ category: W.state.category }));
    if (!W.data.choices.some((t) => t.ref === W.state.template)) W.state.template = '';
    refreshParts(true);
  };
  /** Ce que la formule permet (aperçu du modèle pour un nouveau projet ; rien n'est écrit). */
  async function planCheck() {
    const form = SM.$('form[data-form="ob-workspace"]');
    if (!form) return;
    const d = SM.formData(form);
    const r = await SM.post('template_preview', { template: d.template, examples: d.examples !== false, examples_max: 4 }).catch(() => null);
    const box = form.querySelector('[data-plan]');
    if (!r || !box || !document.contains(box)) return;
    SM.set(box, r.preview.plan.length ? html`<p class="notice notice-warn">${icon('alert')}<span>${r.preview.plan.join(' ')}</span></p>` : '');
  }
  SM.forms['ob-workspace'] = async (form, data) => {
    readForm();
    const co = company();
    const body = { goal: W.state.goal, category: data.category || '', template: data.template, name: data.name, studio_name: data.studio_name || '',
      examples: data.examples !== false, start: U().today(), timezone: U().timezone() };
    if (co) body.company_id = co.id;
    if (W.mode === 'wizard') { body.wizard = true; body.request_id = W.state.request_id; }
    const r = await SM.post('onboarding_create', body);
    SM.dropWorkspace();
    W.state.result = { studio: r.studio, actions: r.actions };
    // Assistant : projet créé, l'état gardé dans l'onglet ne sert plus (une nouvelle visite repart de zéro, nouvel identifiant).
    if (W.mode === 'wizard') wizard.clear();
    else if (r.onboarding) W.data.onboarding = r.onboarding;
    SM.toast(r.reused ? 'Your workspace was already created' : 'Your workspace is ready');
    go(3);
  };

  /* ------------------------------------------------------------- étape 3 */
  const readyStep = () => {
    const ob = W.data.onboarding;
    const studio = W.mode === 'wizard' ? W.state.result.studio : ob.studio;
    const actions = W.mode === 'wizard' ? W.state.result.actions : ob.actions;
    const [first, ...rest] = actions;
    return html`${stepsBar(3)}
      <h1>Your workspace is ready 🎉</h1>
      <p class="lead">${studio && studio.name ? html`<b>${studio.name}</b>${studio.project_name ? ' in ' + studio.project_name : ''}. ` : ''}${W.mode === 'wizard' ? 'Start with one useful action:' : 'It opens in Simple Mode — switch to Advanced any time. Start with one useful action:'}</p>
      <div class="stack ob-actions">
        ${first ? html`<button type="button" class="ob-action is-first" data-act="ob-finish" data-action="${first.key}"><span class="ob-goal-ico">${icon(first.icon)}</span><span class="grow"><b>${first.label}</b><small>${first.hint}</small></span>${icon('arrow-right', 'ico-dir')}</button>` : ''}
        ${rest.map((a) => html`<button type="button" class="ob-action" data-act="ob-finish" data-action="${a.key}"><span class="ob-goal-ico">${icon(a.icon)}</span><span class="grow"><b>${a.label}</b><small>${a.hint}</small></span>${icon('arrow-right', 'ico-dir')}</button>`)}
      </div>
      <div class="row between row-wrap"><span class="muted small">No profile, invitation, payment or AI connection needed to start.</span>
        <button type="button" class="btn btn-ghost" data-act="ob-finish" data-action="studio">Open my Studio ${icon('arrow-right', 'ico-dir')}</button></div>`;
  };
  SM.actions['ob-finish'] = async (el) => {
    const key = el.dataset.action;
    if (W.mode === 'wizard') {
      const st = W.state.result;
      const a = st.actions.find((x) => x.key === key);
      wizard.clear();
      SM.go('/' + (a ? a.url : 'studio/' + st.studio.id));
      return;
    }
    SM.busy(el, true);
    const r = await SM.try(SM.post('onboarding_finish', { action: key }));
    SM.busy(el, false);
    if (!r) return;
    if (SM.me.setup) Object.assign(SM.me.setup, { status: 'done', tips: true });
    SM.go(r.go);
  };

  /* -------------------------------------------------------------- écrans */
  /** Enregistre l'avancement (premiers pas seulement ; jamais avant l'acceptation des conditions). */
  async function persist(fields) {
    if (W.mode === 'wizard') { wizard.set(W.state); return null; }
    if (!canWrite()) return null;
    try {
      const r = await SM.post('onboarding_save', fields);
      if (r.onboarding) W.data.onboarding = r.onboarding;
      if (SM.me.setup) Object.assign(SM.me.setup, { status: r.onboarding.status, step: r.onboarding.step });
      return r;
    } catch (e) {
      if (e.code !== 'terms') SM.toast(e.message, 'error');
      return null;
    }
  }
  const go = (step) => { W.step = step; history.replaceState(null, '', '#/' + (W.mode === 'wizard' ? 'setup' : 'welcome') + (step > 1 ? '?step=' + step : '')); redraw(); };
  function redraw() {
    const card = SM.$('.ob-card');
    if (!card) return;
    SM.set(card, W.step === 3 ? readyStep() : W.step === 2 ? workspaceStep() : goalStep());
    const f = card.querySelector('[autofocus]');
    if (f && !matchMedia('(pointer: coarse)').matches) f.focus({ preventScroll: true });
    if (W.step === 2) planCheck();
  }
  async function screen(ctx, mode) {
    SM.set(ctx.view, html`<div class="welcome ob"><div class="welcome-card panel ob-card">${SM.loading(3)}</div></div>`);
    const saved = mode === 'wizard' ? wizard.get() : null;
    const data = await SM.get('onboarding', saved ? { goal: saved.goal || '', category: saved.category || '' } : {});
    if (!ctx.alive()) return;
    const ob = data.onboarding;
    let state;
    if (mode === 'wizard') {
      state = saved || { goal: '', category: '', template: '', request_id: U().requestId() };
    } else {
      state = { goal: ob.goal, category: ob.category, template: ob.template, name: ob.draft.name, studio_name: ob.draft.studio_name, examples: ob.draft.examples };
    }
    W = { mode, data, state, step: 1 };
    const asked = +SM.query().get('step') || 0;
    if (mode === 'wizard') W.step = state.result ? 3 : Math.min(2, asked || (state.goal ? 2 : 1));
    else W.step = ob.studio ? 3 : asked === 2 || ob.step === 2 ? 2 : 1;
    SM.set(ctx.view, html`<div class="welcome ob"><div class="welcome-card panel ob-card"></div></div>`);
    redraw();
    // « Onboarding started » : la ligne est créée au premier affichage (seulement après les conditions).
    if (mode === 'onboarding' && ob.status === 'none' && canWrite()) persist({});
  }
  SM.route(/^\/welcome$/, async (m, ctx) => {
    // Comptes existants : jamais renvoyés vers les premiers pas — l'assistant de nouveau projet à la place.
    if (!setup().eligible && setup().status === 'none') { SM.go('/setup', true); return; }
    await screen(ctx, 'onboarding');
  });
  SM.route(/^\/setup$/, async (m, ctx) => { await screen(ctx, 'wizard'); });
  SM.actions['ob-back'] = () => { readForm(); persist({ draft: draft(), step: 1 }); go(1); };
  SM.actions['ob-skip'] = async (el) => {
    SM.busy(el, true);
    const r = canWrite() ? await SM.try(SM.post('onboarding_finish', { skip: true })) : { go: '/projects' };
    SM.busy(el, false);
    if (!r) return;
    if (SM.me.setup) SM.me.setup.status = 'skipped';
    SM.toast('No problem — you can come back to the guided setup from Projects.');
    SM.go(r.go);
  };
  SM.actions['ob-preview'] = (el) => {
    if (!SM.templatePreview) return;
    SM.templatePreview(el.dataset.ref, { choose: (ref) => {
      const input = SM.$(`form[data-form="ob-workspace"] input[name=template][value="${ref}"]`);
      if (input) { input.checked = true; SM.changes['ob-template'](input); }
    } });
  };
  SM.actions['ob-more-templates'] = (el) => { readForm(); persist({ draft: draft() }); location.hash = el.getAttribute('href'); };

  /* ---------------------------------------- reprise et conseils au fil de l'eau */
  /** Bannière de l'accueil : premiers pas commencés mais pas finis (ni passés). */
  SM.setupBanner = () => {
    const s = setup();
    if (!s.eligible || s.status !== 'active') return '';
    return html`<div class="notice ob-resume" role="region" aria-label="Guided setup">${icon('sparkles')}<span class="grow"><b>Finish setting up your workspace</b> — step ${Math.max(1, Math.min(3, s.step || 1))} of 3.</span>
      <a class="btn btn-primary btn-sm" href="#/welcome">Continue</a><button type="button" class="btn btn-ghost btn-sm" data-act="ob-skip">Skip</button></div>`;
  };
  /** Un conseil à la fois, à l'endroit où il sert ; seulement après des premiers pas terminés. */
  SM.onboardTip = async (el, where, studioId) => {
    if (!el || setup().status !== 'done' || !setup().tips || !canWrite()) return;
    const r = await SM.get('onboarding', { where, studio: studioId || 0 }).catch(() => null);
    if (!r || !r.tip || !document.contains(el)) return;
    const t = r.tip;
    SM.set(el, html`<div class="ob-tip" role="note">${icon('info')}<span class="grow">${t.text}</span>
      ${t.url ? html`<a class="btn btn-soft btn-sm" href="#/${t.url}">${t.label}</a>` : ''}
      <button type="button" class="btn-icon" data-act="ob-tip-dismiss" data-key="${t.key}" aria-label="Dismiss this tip">${icon('x')}</button>
      <button type="button" class="btn btn-ghost btn-sm" data-act="ob-tip-off">Hide tips</button></div>`);
  };
  SM.actions['ob-tip-dismiss'] = (el) => { SM.post('onboarding_tip', { dismiss: el.dataset.key }).catch(() => {}); el.closest('.ob-tip').remove(); };
  SM.actions['ob-tip-off'] = (el) => { SM.post('onboarding_tip', { off: true }).catch(() => {}); el.closest('.ob-tip').remove(); if (SM.me.setup) SM.me.setup.tips = false; SM.toast('Tips hidden'); };

  /** « Create an idea » : le champ d'ajout rapide du Mode Simple, sinon l'ajout de carte de la première colonne. */
  SM.onboardFirstIdea = () => {
    if (SM.query().get('first') !== 'idea') return;
    history.replaceState(null, '', '#' + SM.path().split('?')[0]);
    setTimeout(() => {
      const quick = SM.$('#s-quick-title');
      if (quick && !quick.closest('form').hidden) { quick.closest('form').classList.add('is-hint'); quick.focus(); return; }
      const add = SM.$('.bcol-add');
      if (add) add.click();
    }, 50);
  };
})();
