/*
 * Studioma — Mode Simple d'un Studio (module 01, lib/views.php).
 *
 * Une autre PRÉSENTATION du même tableau : les colonnes sont regroupées en cinq étapes (Ideas, In Progress, Review,
 * Ready, Published / Completed) selon l'étape enregistrée de chaque colonne — jamais d'après son nom. Si le Studio
 * n'est pas encore « correspondant », ses vraies colonnes sont montrées telles quelles, et un responsable peut les
 * faire correspondre (« Simple mode stages… »). Chaque carte propose l'étape suivante de SON flux : la colonne qui
 * suit dans son niveau, ou « Send to … » quand le relais de son niveau est manuel. Les déplacements passent par les
 * mêmes actions que le Mode Avancé (card_move, card_handoff) : droits, relais et validations à l'identique.
 * Pas de glisser-déposer ici ; le menu d'une carte (Move to…) reste disponible.
 */
(function () {
  'use strict';
  const { html, icon, fmt } = SM;
  const B = SM.board;
  const K = () => B.kit;
  const STAGES = [['ideas', 'Ideas', 'sparkles'], ['progress', 'In Progress', 'clock'], ['review', 'Review', 'eye'], ['ready', 'Ready', 'send'], ['done', 'Published / Completed', 'check-circle']];
  const SETTABLE = STAGES.slice(0, 4);
  const DONE_SHOWN = 8;   // l'étape terminée ne montre d'abord que les cartes les plus récentes
  const S = SM.simple = { more: {} };

  /* ------------------------------------------------------------- données */
  const mapped = () => !!(B.data.simple && B.data.simple.mapped);
  /** Colonnes dans l'ordre du flux : niveaux, puis colonnes de chaque niveau. */
  const flow = () => B.data.levels.flatMap((level) => K().colsOf(level.id).map((col) => ({ col, level })));
  const placeOf = (card) => flow().find((x) => x.col.id === card.col_id) || null;
  const cardsIn = (places) => places.flatMap((x) => K().cardsOf(x.col.id).map((c) => ({ c, x })));
  /** Étapes affichées : celles du Studio correspondant (seulement celles qui ont des colonnes), sinon une par colonne. */
  function lanes() {
    const all = flow().filter((x) => x.col.kind !== 'cancelled');
    if (mapped()) return STAGES.map(([key, label, ic]) => ({ key, label, ic, places: all.filter((x) => x.col.stage === key) })).filter((l) => l.places.length);
    return all.map((x) => ({ key: 'c' + x.col.id, label: x.col.name, sub: B.data.levels.length > 1 ? x.level.name : '', ic: x.col.kind === 'done' ? 'check-circle' : '', places: [x] }));
  }
  const stageLabel = (key) => (STAGES.find((s) => s[0] === key) || [key, key])[1];
  /** Colonne où arrive une nouvelle idée : la première colonne « Ideas », sinon la colonne principale du premier niveau. */
  function ideaColumn() {
    const all = flow();
    const ideas = mapped() ? all.find((x) => x.col.stage === 'ideas') : null;
    if (ideas) return ideas;
    const first = B.data.levels[0];
    if (!first) return null;
    const cols = K().colsOf(first.id);
    const col = cols.find((c) => c.principal) || cols[0];
    return col ? { col, level: first } : null;
  }
  /**
   * Étape suivante d'une carte, dans son flux réel : relais manuel de son niveau (« Send to … »), sinon la colonne
   * qui suit dans son niveau (hors colonne d'annulation). Arrivée dans la colonne finale d'un relais automatique, la
   * carte passe au niveau suivant (le serveur s'en charge, comme en Mode Avancé). Rien pour une carte qu'on ne peut pas modifier.
   */
  function nextStep(card, x) {
    if (!x || !B.canEditCard(card)) return null;
    const { col, level } = x;
    const target = K().targetOf(level);
    if (level.handoff === 'manual' && level.handoff_col === col.id && target) return { kind: 'handoff', label: 'Send to ' + target.name, hint: 'Hand this card off to ' + target.name };
    if (col.kind) return null;
    const cols = K().colsOf(level.id);
    const next = cols.slice(cols.indexOf(col) + 1).find((c) => c.kind !== 'cancelled');
    if (!next) return null;
    return { kind: 'move', col: next, label: (next.kind === 'done' ? 'Mark ' : 'Next: ') + next.name, hint: 'Move this card to ' + next.name };
  }

  /* ---------------------------------------------------------------- écran */
  function cardView(c, x, showWhere) {
    const assignee = c.assignee ? B.member(c.assignee) : null;
    const next = nextStep(c, x);
    const done = x.col.kind !== '';
    return html`<article class="scard${c.priority ? ' kprio-' + c.priority : ''}${x.col.kind === 'cancelled' ? ' is-cancelled' : ''}" data-card="${c.id}" data-act="card-open" data-id="${c.id}" tabindex="0" aria-label="${c.title}">
      <h3>${c.title}</h3>
      ${showWhere ? html`<p class="scard-where">${x.col.name}${B.data.levels.length > 1 ? html` <span>· ${x.level.name}</span>` : ''}</p>` : ''}
      ${K().pubBadges(c)}
      ${c.priority || c.due || c.approval || c.n_comments || c.n_checks || assignee ? html`<footer class="kcard-meta">
        ${c.priority ? html`<span class="prio prio-${c.priority}" title="${K().PRIO[c.priority]} priority">${icon('flag')}</span>` : ''}
        ${K().dueChip(c, done)}
        ${SM.approvalBadge(c.approval)}
        ${c.n_checks ? html`<span class="meta${c.n_done === c.n_checks ? ' is-ok' : ''}" title="Checklist">${icon('checklist')}${c.n_done}/${c.n_checks}</span>` : ''}
        ${c.n_comments ? html`<span class="meta" title="Comments">${icon('comment')}${c.n_comments}</span>` : ''}
        <span class="grow"></span>${assignee ? SM.avatar(assignee, 'av-s') : ''}
      </footer>` : ''}
      <div class="scard-actions">
        ${next ? html`<button type="button" class="btn btn-soft btn-sm s-next" data-act="simple-next" data-id="${c.id}" title="${next.hint}"><span>${next.label}</span>${icon('arrow-right')}</button>` : ''}
        <span class="grow"></span>
        <button type="button" class="btn-icon btn-xs" data-act="simple-card-menu" data-id="${c.id}" aria-label="More actions for ${c.title}" aria-haspopup="menu">${icon('more')}</button>
      </div>
    </article>`;
  }
  function laneView(lane, current) {
    const list = cardsIn(lane.places);
    const shown = list.filter((y) => K().visible(y.c));
    const isDone = lane.key === 'done' || (lane.places.length === 1 && lane.places[0].col.kind === 'done');
    // Terminées : les plus récentes d'abord, et seulement les premières tant qu'on ne demande pas la suite.
    if (isDone) shown.sort((a, b) => (b.c.done_at || 0) - (a.c.done_at || 0));
    const open = S.more[lane.key] || !isDone;
    const cards = open ? shown : shown.slice(0, DONE_SHOWN);
    const where = lane.places.length > 1;
    return html`<section class="slane${current ? ' is-current' : ''}${isDone ? ' is-done' : ''}" data-lane="${lane.key}" aria-label="${lane.label}">
      <header class="slane-head">
        ${lane.ic ? html`<span class="slane-ico">${icon(lane.ic)}</span>` : ''}
        <h2>${lane.label}${lane.sub ? html` <small>${lane.sub}</small>` : ''}</h2>
        <span class="count">${K().filtering() ? shown.length + '/' + list.length : list.length}</span>
      </header>
      <div class="slane-cards">
        ${cards.map((y) => cardView(y.c, y.x, where))}
        ${!shown.length ? html`<p class="slane-empty">${K().filtering() && list.length ? 'No card matches the filter' : 'Nothing here yet'}</p>` : ''}
        ${shown.length > cards.length ? html`<button type="button" class="btn btn-ghost btn-sm" data-act="simple-more" data-lane="${lane.key}">Show ${shown.length - cards.length} more</button>` : ''}
      </div>
    </section>`;
  }
  /** Cartes annulées : repliées sous les étapes, jamais mêlées au travail en cours. */
  function cancelledView() {
    const places = flow().filter((x) => x.col.kind === 'cancelled');
    const list = cardsIn(places).filter((y) => K().visible(y.c));
    if (!list.length) return '';
    return html`<details class="s-cancelled"${S.more.cancelled ? ' open' : ''} data-cancelled>
      <summary>${icon('x')}Cancelled <span class="count">${list.length}</span></summary>
      <div class="s-cancelled-cards">${list.map((y) => cardView(y.c, y.x, places.length > 1))}</div>
    </details>`;
  }
  function banner() {
    if (mapped()) {
      if (SM.ls.get('simple.tip', 0)) return '';
      return html`<div class="notice s-tip">${icon('info')}<span class="grow">Simple mode groups this Studio into a few clear stages. Your cards, columns and handoffs are unchanged — switch to <b>Advanced</b> any time to see every level and column.</span><button type="button" class="btn-icon btn-xs" data-act="simple-tip-close" aria-label="Dismiss">${icon('x')}</button></div>`;
    }
    return K().can('manage')
      ? html`<div class="notice s-unmapped">${icon('columns')}<span class="grow">This Studio's columns aren't matched to the simple stages yet, so they are shown as they are.</span><button type="button" class="btn btn-soft btn-sm" data-act="simple-stages">Match stages</button></div>`
      : html`<div class="notice s-unmapped">${icon('columns')}<span class="grow">Simple mode shows this Studio's own columns. A manager can group them into simple stages.</span></div>`;
  }

  /** Dessine le Mode Simple dans #studio-body. Le champ « nouvelle idée » n'est pas redessiné (saisie préservée). */
  S.draw = (el) => {
    let root = el.querySelector(':scope > .simple');
    if (!root) {
      SM.set(el, html`<div class="simple">
        <form class="s-quick" data-form="simple-add" hidden>
          <label class="sr-only" for="s-quick-title">New card</label>
          <input class="input" id="s-quick-title" name="title" maxlength="200" autocomplete="off" placeholder="Add an idea…">
          <button class="btn btn-primary" aria-label="Add">${icon('plus')}<span>Add</span></button>
        </form>
        <div class="s-main"></div>
      </div>`);
      root = el.querySelector(':scope > .simple');
    }
    const main = root.querySelector('.s-main');
    // Positions de défilement gardées d'un dessin à l'autre (synchronisation toutes les 4 s).
    const before = SM.$('.slanes', main);
    const scroll = { left: before ? before.scrollLeft : 0, cards: {} };
    SM.$$('.slane', main).forEach((n) => { scroll.cards[n.dataset.lane] = n.querySelector('.slane-cards').scrollTop; });
    const quick = root.querySelector('.s-quick');
    const target = K().can('work') ? ideaColumn() : null;
    quick.hidden = !target;
    if (target) {
      quick.dataset.col = target.col.id;
      quick.title.placeholder = mapped() ? 'Add an idea…' : 'Add a card to ' + target.col.name + '…';
    }
    const ls = lanes();
    if (!ls.length) {
      SM.set(main, SM.empty('layers', 'Nothing to show yet', K().can('manage') ? 'This Studio has no columns yet. Switch to Advanced mode to design its workflow.' : 'This Studio has no columns yet.',
        K().can('manage') ? html`<button class="btn btn-primary" data-act="view-mode" data-mode="advanced">Switch to Advanced</button>` : ''));
      return;
    }
    let current = SM.ls.get('slane.' + B.id, '');
    if (!ls.some((l) => l.key === current)) current = ls[0].key;
    S.current = current;
    const count = (l) => cardsIn(l.places).filter((y) => K().visible(y.c)).length;
    SM.set(main, html`${banner()}
      <nav class="s-chips" aria-label="Stages">${ls.map((l) => html`<button type="button" class="s-chip${l.key === current ? ' is-on' : ''}" data-act="simple-lane" data-lane="${l.key}" aria-pressed="${l.key === current ? 'true' : 'false'}"><span>${l.label}</span><b>${count(l)}</b></button>`)}</nav>
      <div class="slanes${ls.length > 5 ? ' is-many' : ''}">${ls.map((l) => laneView(l, l.key === current))}</div>
      ${cancelledView()}`);
    SM.$$('.slane', main).forEach((n) => { if (scroll.cards[n.dataset.lane]) n.querySelector('.slane-cards').scrollTop = scroll.cards[n.dataset.lane]; });
    if (scroll.left) SM.$('.slanes', main).scrollLeft = scroll.left;
  };

  /* ------------------------------------------------------------- actions */
  SM.actions['simple-lane'] = (el) => { SM.ls.set('slane.' + B.id, el.dataset.lane); K().drawBody(); };
  SM.actions['simple-more'] = (el) => { S.more[el.dataset.lane] = true; K().drawBody(); };
  SM.actions['simple-tip-close'] = () => { SM.ls.set('simple.tip', 1); K().drawBody(); };
  SM.actions['simple-stages'] = () => S.stagesDialog();
  SM.actions['simple-card-menu'] = (el, e) => { e.stopPropagation(); B.cardMenu(el, +el.dataset.id, { align: 'right' }); };
  document.addEventListener('toggle', (e) => { if (e.target.matches && e.target.matches('[data-cancelled]')) S.more.cancelled = e.target.open; }, true);
  /** Étape suivante : la même action qu'en Mode Avancé (déplacement ou relais), après accord si une validation est en attente. */
  SM.actions['simple-next'] = async (el, e) => {
    e.stopPropagation();
    const c = B.card(+el.dataset.id);
    const x = c ? placeOf(c) : null;
    const next = c ? nextStep(c, x) : null;
    if (!next) return;
    if (c.approval === 'pending' && !await SM.confirm({ title: 'Waiting for approval', text: `“${c.title}” is waiting for approval. Move it on anyway? If it leaves its level, the pending request is cancelled.`, ok: 'Move on' })) return;
    if (next.kind === 'handoff') {
      const r = await B.run('card_handoff', { id: c.id });
      if (r) SM.toast(`Handed off to ${r.handoff.level} › ${r.handoff.col}`, 'handoff');
      return;
    }
    await K().moveCard(c.id, next.col.id, K().cardsOf(next.col.id).length);
  };
  SM.forms['simple-add'] = async (form, data) => {
    const title = (data.title || '').trim();
    if (!title) { form.title.focus(); return; }
    const r = await SM.post('card_create', { col_id: +form.dataset.col, title });
    B.data.cards.push(r.card);
    B.data.rev = -1;   // la prochaine synchronisation récupère la version à jour
    form.title.value = '';
    K().drawBody();
    form.title.focus();
    const col = B.col(r.card.col_id);
    SM.toast(`Added to ${col && mapped() ? stageLabel(col.stage) : col ? col.name : 'the board'}`);
  };

  /** « Move to… » en Mode Simple : les colonnes groupées par étape (Studio correspondant seulement). */
  S.pickColumn = (anchor, current, onPick) => {
    if (!mapped()) return false;
    const items = [];
    const all = flow();
    const several = B.data.levels.length > 1;
    [...STAGES, ['cancelled', 'Cancelled']].forEach(([key, label]) => {
      const places = all.filter((x) => x.col.stage === key);
      if (!places.length) return;
      items.push({ head: label });
      places.forEach((x) => items.push({ label: x.col.name, hint: several ? x.level.name : '', checked: x.col.id === current, act: () => { if (x.col.id !== current) onPick(x.col); } }));
    });
    SM.menu(anchor, items, { search: B.data.cols.length > 8, width: 270 });
    return true;
  };

  /* ------------------------------------------- étapes du Studio (responsables) */
  S.stagesDialog = () => {
    if (!K().can('manage')) return;
    const hints = (B.data.simple && B.data.simple.hints) || {};
    const choice = (c) => c.stage || hints[c.id] || 'progress';
    // Affichage par défaut du Studio (comptes créés depuis l'arrivée du Mode Simple, sans choix de leur part).
    const vm = B.data.studio.view_mode === 'advanced' ? 'advanced' : 'simple';
    const levels = B.data.levels.filter((l) => K().colsOf(l.id).length);
    SM.modal(html`${SM.modalHead('Simple mode stages', 'Group this Studio\'s columns into simple stages.')}
      <form class="modal-body stack" data-form="simple-stages">
        <p class="muted small">Only the Simple mode display changes. Cards, columns, handoffs and approvals stay exactly as they are, for everyone.</p>
        ${!mapped() && levels.length ? html`<div class="notice">${icon('sparkles')}<span>Suggested from the Studio's template and column order. Check each column, then save.</span></div>` : ''}
        ${levels.length ? levels.map((l) => html`<fieldset class="fieldset stage-map"><legend>${l.icon} ${l.name}</legend>
          ${K().colsOf(l.id).map((c) => (c.kind ? html`<div class="stage-row"><span class="grow">${c.name}</span><span class="chip">${c.kind === 'done' ? 'Published / Completed' : 'Cancelled'}</span></div>`
            : html`<label class="stage-row"><span class="grow">${c.name}</span><select class="input input-sm" name="c${c.id}" aria-label="Stage of ${c.name}">${SETTABLE.map(([k, label]) => html`<option value="${k}" ${choice(c) === k ? 'selected' : ''}>${label}</option>`)}</select></label>`))}
        </fieldset>`) : html`<p class="muted">This Studio has no columns yet.</p>`}
        <p class="muted small">Columns marked as done always show as Published / Completed; cancelled columns are folded away.</p>
        <fieldset class="fieldset"><legend>Default view for people new to Studioma</legend>
          <div class="seg seg-inline">${[['simple', 'Simple'], ['advanced', 'Advanced']].map(([k, label]) => html`<label><input type="radio" name="view_mode" value="${k}" ${vm === k ? 'checked' : ''}><span>${label}</span></label>`)}</div>
          <small class="muted">For people who joined Studioma after Simple mode arrived and haven't picked a view. Members who chose a view, and earlier accounts, keep theirs; anyone can switch at any time.</small>
        </fieldset>
        <p class="form-error" data-error hidden></p>
        <footer class="modal-foot"><button type="button" class="btn btn-ghost" data-act="modal-close">Cancel</button><button class="btn btn-primary">Save stages</button></footer>
      </form>`);
  };
  SM.forms['simple-stages'] = async (form, data) => {
    const stages = {};
    Object.keys(data).forEach((k) => { if (/^c\d+$/.test(k)) stages[k.slice(1)] = data[k]; });
    await B.run('studio_simple_save', { studio: B.id, stages, view_mode: data.view_mode === 'advanced' ? 'advanced' : 'simple' }, true);
    SM.closeModals();
    SM.toast('Simple mode stages saved');
  };
})();
