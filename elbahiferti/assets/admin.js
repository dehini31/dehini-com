/* ELBAHI FERTI — administration : installation, connexion, puis application à une page
   (tableau de bord, rendez-vous, médecins et cliniques, équipe, blog, réglages, mon compte).
   Les droits sont vérifiés par admin/api.php ; ici on ne fait que masquer ce qui n'est pas permis. */
(() => {
  "use strict";
  const EF = window.EF;
  if (!EF) return;
  const { $, $$, esc, svg, data } = EF;
  const user = data.user;
  let csrf = data.csrf || "";

  const submit = f => $("button[type=submit]", f);
  const ts = (t, opt = { dateStyle: "short", timeStyle: "short" }) => (t ? new Date(t * 1000).toLocaleString("fr-FR", opt) : "");
  const dayOf = t => new Date(t * 1000).toLocaleDateString("fr-FR", { weekday: "short", day: "numeric", month: "short" });
  const slotText = s => { if (!s) return ""; const [d, h] = s.split(" "); return EF.dateText(d, "fr") + (h ? " à " + h : ""); };

  /* ================================================================ installation / connexion */
  async function gate(form, action) {
    form.addEventListener("submit", async e => {
      e.preventDefault();
      EF.clearErrors(form);
      EF.busy(submit(form), true);
      const r = await EF.api(action, EF.values(form));
      EF.busy(submit(form), false);
      if (r.ok) { location.reload(); return; }
      EF.formMsg(form, r.error || "Erreur.");
    });
  }
  if (data.state === "setup") { gate($("#setupForm"), "setup"); return; }
  if (data.state === "login") { gate($("#loginForm"), "login"); return; }
  if (data.state !== "app" || !user) return;

  /* ===================================================================== application */
  const can = r => (user.rights || []).includes(r);
  const view = $("#view"), title = $("#viewTitle"), actions = $("#topActions"), side = $("#side");
  const modal = $("#modal"), modalBody = $("#modalBody"), toastEl = $("#toast");
  const NAV = [
    ["dash", "Tableau de bord", "layout-dashboard", "appointments"],
    ["rdv", "Rendez-vous", "calendar-check", "appointments"],
    ["pros", "Médecins & cliniques", "stethoscope", "pros"],
    ["team", "Équipe", "users", "team"],
    ["blog", "Blog", "newspaper", "blog"],
    ["settings", "Réglages", "settings", "settings"],
    ["account", "Mon compte", "user", ""]
  ].filter(n => !n[3] || can(n[3]));
  $("#sideNav").innerHTML = NAV.map(([k, label, ic]) => `<a href="#${k}" data-nav="${k}">${svg(ic)}<span>${esc(label)}</span><b class="nav-badge" data-badge="${k}"></b></a>`).join("");

  function toast(msg, kind = "ok") {
    toastEl.textContent = msg;
    toastEl.className = "toast show " + kind;
    clearTimeout(toast.t);
    toast.t = setTimeout(() => { toastEl.className = "toast"; }, 3200);
  }
  async function call(action, body, opts) {
    const r = await EF.api(action, body, opts);
    if (r.status === 401 || (r.status === 403 && r.login)) {
      alert("Votre session a expiré : reconnectez-vous.");
      location.reload();
      throw new Error("session");
    }
    return r;
  }
  function openModal(html) {
    modalBody.innerHTML = html;
    if (modal.showModal) modal.showModal(); else modal.setAttribute("open", "");
    const f = $("input, select, textarea", modalBody);
    if (f) f.focus();
  }
  const closeModal = () => { if (modal.close) modal.close(); else modal.removeAttribute("open"); };
  $$("[data-close]", modal).forEach(b => b.addEventListener("click", closeModal));
  modal.addEventListener("click", e => { if (e.target === modal) closeModal(); });
  function tempPass(label, pass, extra = "") {
    openModal(`<h2>${esc(label)}</h2><p>Mot de passe provisoire à transmettre (il ne sera plus affiché) :</p>
      <p class="temp"><code dir="ltr">${esc(pass)}</code> <button class="btn btn-sm btn-line" type="button" data-copy="${esc(pass)}">${svg("copy")}Copier</button></p>${extra}
      <p class="muted small">La personne le changera après sa première connexion.</p><div class="row-end"><button class="btn" type="button" data-close>OK</button></div>`);
    $$("[data-close]", modalBody).forEach(b => b.addEventListener("click", closeModal));
    bindCopy(modalBody);
  }
  function bindCopy(root) {
    $$("[data-copy]", root).forEach(b => b.addEventListener("click", async () => {
      try { await navigator.clipboard.writeText(b.dataset.copy); toast("Copié."); } catch (e) { toast("Copie impossible : sélectionnez le texte.", "warn"); }
    }));
  }

  /* Menu mobile */
  const burger = $("#burger");
  burger.addEventListener("click", () => { const o = !side.classList.contains("open"); side.classList.toggle("open", o); burger.setAttribute("aria-expanded", o); });
  $("#sideNav").addEventListener("click", () => { side.classList.remove("open"); burger.setAttribute("aria-expanded", "false"); });
  $("#logoutBtn").addEventListener("click", async () => { await EF.api("logout", {}); location.reload(); });

  /* ------------------------------------------------------------------ routeur */
  async function route() {
    const [k, arg] = (location.hash.slice(1) || NAV[0][0]).split("/");
    const nav = NAV.find(n => n[0] === k) ? k : NAV[0][0];
    $$("[data-nav]").forEach(a => a.classList.toggle("on", a.dataset.nav === nav));
    actions.innerHTML = "";
    view.innerHTML = `<p class="loading">Chargement…</p>`;
    try {
      if (nav === "dash") await vDash();
      else if (nav === "rdv") await (arg ? vAppt(+arg) : vAppts());
      else if (nav === "pros") await vPros();
      else if (nav === "team") await vTeam();
      else if (nav === "blog") await (arg ? vPost(arg) : vPosts());
      else if (nav === "settings") await vSettings();
      else vAccount();
    } catch (e) {
      if (e.message !== "session") view.innerHTML = `<p class="form-msg error">${esc(e.message)}</p>`;
    }
    view.focus({ preventScroll: true });
  }
  addEventListener("hashchange", route);
  function setTitle(t) { title.textContent = t; document.title = t + " — Administration ELBAHI FERTI"; }
  async function badges() {
    if (!can("appointments")) return;
    const r = await call("stats");
    const n = (r.by_status || {}).new || 0;
    const b = $('[data-badge="rdv"]'); if (b) b.textContent = n || "";
    const p = $('[data-badge="pros"]'); if (p) p.textContent = r.pending_pros || "";
    return r;
  }

  const statusChip = s => `<span class="st st-${esc(s)}">${esc(data.statuses[s] || s)}</span>`;
  const sourceLabel = a => (a.pro ? (a.pro.kind === "medecin" ? "Dr " : "") + a.pro.name : (data.sources[a.source] || a.source));

  /* ============================================================= tableau de bord */
  async function vDash() {
    setTitle("Tableau de bord");
    const r = await badges();
    const by = r.by_status || {};
    const card = (n, label, href, cls = "") => `<a class="stat ${cls}" href="${href}"><b>${n}</b><span>${esc(label)}</span></a>`;
    const up = (r.upcoming || []);
    const groups = {};
    up.forEach(a => { const d = a.slot_at.slice(0, 10); (groups[d] = groups[d] || []).push(a); });
    view.innerHTML = `
      <div class="stats">
        ${card(by.new || 0, "Nouvelles demandes à traiter", "#rdv", (by.new ? "hot" : ""))}
        ${card(by.confirmed || 0, "Rendez-vous confirmés", "#rdv")}
        ${card(r.today || 0, "Demandes reçues aujourd'hui", "#rdv")}
        ${card(r.week || 0, "Demandes sur 7 jours", "#rdv")}
        ${r.pending_pros !== null && r.pending_pros !== undefined ? card(r.pending_pros, "Comptes pro à valider", "#pros", r.pending_pros ? "hot" : "") : ""}
      </div>
      <section class="panel">
        <h2>Rendez-vous des 7 prochains jours</h2>
        ${up.length ? Object.keys(groups).map(d => `<h3 class="day-h">${esc(EF.dateText(d, "fr"))}</h3><ul class="mini">${groups[d].map(a => `
          <li><a href="#rdv/${a.id}"><b>${esc(a.slot_at.slice(11))}</b><span>${esc(a.name)}</span><small>${esc(EF.lines(a.analyses, "fr").join(" · "))}</small></a></li>`).join("")}</ul>`).join("")
          : `<p class="muted">Aucun rendez-vous confirmé avec une date pour les 7 prochains jours.</p>`}
      </section>
      <section class="panel">
        <h2>Origine des demandes (30 jours)</h2>
        <ul class="bars">${Object.keys(data.sources).map(k => { const n = (r.by_source || {})[k] || 0, max = Math.max(1, ...Object.values(r.by_source || { x: 1 })); return `<li><span>${esc(data.sources[k])}</span><i style="--w:${(n / max * 100).toFixed(0)}%"></i><b>${n}</b></li>`; }).join("")}</ul>
      </section>`;
  }

  /* ================================================================== rendez-vous */
  const filters = { status: "open", source: "", q: "", day: "", pro_id: "" };
  async function vAppts() {
    setTitle("Rendez-vous");
    actions.innerHTML = `<button class="btn btn-sm" type="button" id="newAppt">${svg("plus")}<span>Nouveau</span></button>
      <a class="btn btn-sm btn-line" id="csv" href="#">${svg("download")}<span>CSV</span></a>`;
    view.innerHTML = `
      <div class="filters">
        <label class="search">${svg("search")}<input type="search" id="fq" placeholder="Nom, téléphone, référence…" value="${esc(filters.q)}"></label>
        <select id="fst"><option value="open">À traiter (nouvelles + confirmées)</option><option value="">Tous les statuts</option>
          ${Object.entries(data.statuses).map(([k, l]) => `<option value="${k}">${esc(l)}</option>`).join("")}</select>
        <select id="fsrc"><option value="">Toutes origines</option>${Object.entries(data.sources).map(([k, l]) => `<option value="${k}">${esc(l)}</option>`).join("")}</select>
        <input type="date" id="fday" value="${esc(filters.day)}" title="Rendez-vous fixés ce jour-là">
      </div>
      ${filters.pro_id ? `<p class="chip-filter">Demandes d'un médecin / d'une clinique <button class="btn btn-sm btn-line" type="button" id="clearPro">${svg("x")}Tout afficher</button></p>` : ""}
      <div id="list" class="appts"></div>`;
    $("#fst").value = filters.status;
    $("#fsrc").value = filters.source;
    const load = async () => {
      const qs = new URLSearchParams(filters).toString();
      $("#csv").href = data.api + "?action=appts_csv&" + qs;
      const r = await call("appts", undefined, { query: qs });
      const list = $("#list");
      if (!r.appointments) { list.innerHTML = `<p class="form-msg error">${esc(r.error || "")}</p>`; return; }
      if (!r.appointments.length) { list.innerHTML = `<p class="muted">Aucune demande.</p>`; return; }
      list.innerHTML = `<table class="tbl"><thead><tr><th>Patient</th><th>Analyses</th><th>Souhaité / fixé</th><th>Origine</th><th>Statut</th></tr></thead><tbody>
        ${r.appointments.map(a => `<tr data-id="${a.id}" class="${a.urgent ? "urgent" : ""}">
          <td><a href="#rdv/${a.id}"><b>${esc(a.name)}</b></a><small dir="ltr">${esc(a.phone)} · ${esc(a.ref)}</small></td>
          <td>${esc(EF.lines(a.analyses, "fr").join(" · "))}${a.urgent ? ` <span class="urg">Urgent</span>` : ""}</td>
          <td>${a.slot_at ? `<b>${esc(slotText(a.slot_at))}</b>` : a.pref_date ? esc(EF.dateText(a.pref_date, "fr")) + (a.pref_slot ? " · " + esc(data.slots[a.pref_slot]) : "") : `<span class="muted">—</span>`}<small>Reçue ${esc(ts(a.created))}</small></td>
          <td>${esc(sourceLabel(a))}</td>
          <td>${statusChip(a.status)}</td></tr>`).join("")}</tbody></table>`;
    };
    let tm;
    $("#fq").addEventListener("input", e => { clearTimeout(tm); tm = setTimeout(() => { filters.q = e.target.value.trim(); load(); }, 250); });
    $("#fst").addEventListener("change", e => { filters.status = e.target.value; load(); });
    $("#fsrc").addEventListener("change", e => { filters.source = e.target.value; load(); });
    $("#fday").addEventListener("change", e => { filters.day = e.target.value; if (e.target.value) { filters.status = ""; $("#fst").value = ""; } load(); });
    $("#list").addEventListener("click", e => { const tr = e.target.closest("tr[data-id]"); if (tr && !e.target.closest("a")) location.hash = "rdv/" + tr.dataset.id; });
    $("#newAppt").addEventListener("click", () => apptForm(null));
    const cp = $("#clearPro");
    if (cp) cp.addEventListener("click", () => { filters.pro_id = ""; vAppts(); });
    await load();
    badges();
  }

  /** Cases des analyses (même logique que le site). */
  function sheetHtml(sel = []) {
    const box = k => `<label class="ck"><input type="checkbox" name="analyses" value="${k}"${sel.includes(k) ? " checked" : ""}${k === "bh" ? " data-bh" : ""}><span>${esc(EF.name(k, "fr"))}</span></label>`;
    const sub = k => `<label class="sub"><input type="checkbox" name="analyses" value="${k}" data-sub${sel.includes(k) ? " checked" : ""}><span>${esc(EF.name(k, "fr"))}</span></label>`;
    const g = n => data.catalog.filter(a => a.g === n).map(a => a.k);
    return `<div class="sheet" data-sheet>
      <fieldset><legend>Homme</legend>${g("homme").map(box).join("")}</fieldset>
      <fieldset><legend>Femme</legend>${g("femme").map(box).join("")}<div class="subs">${g("hormone").map(sub).join("")}</div></fieldset>
      <fieldset><legend>Couple et autres</legend>${g("couple").concat(g("autre")).map(box).join("")}</fieldset>
    </div><p class="ferr" data-err="analyses"></p>`;
  }
  function fieldsHtml(a = {}) {
    const radio = Object.entries(data.who).map(([k, l]) => `<label><input type="radio" name="who" value="${k}"${a.who === k ? " checked" : ""}><span>${esc(l)}</span></label>`).join("");
    return `<div class="grid2">
        <label>Nom et prénom<input name="name" value="${esc(a.name || "")}" maxlength="80" required><span class="ferr" data-err="name"></span></label>
        <label>Téléphone<input name="phone" type="tel" value="${esc(a.phone || "")}" maxlength="20" dir="ltr" required><span class="ferr" data-err="phone"></span></label>
      </div>
      <div class="seg-radio">${radio}</div>
      <div class="grid2">
        <label>Date souhaitée<input name="pref_date" type="date" value="${esc(a.pref_date || "")}"><span class="ferr" data-err="pref_date"></span></label>
        <label>Moment<select name="pref_slot"><option value="">Peu importe</option>${Object.entries(data.slots).map(([k, l]) => `<option value="${k}"${a.pref_slot === k ? " selected" : ""}>${esc(l)}</option>`).join("")}</select></label>
      </div>
      <label>Message du patient / du médecin<textarea name="message" rows="2" maxlength="800">${esc(a.message || "")}</textarea><span class="ferr" data-err="message"></span></label>
      <label class="inline"><input type="checkbox" name="urgent"${a.urgent ? " checked" : ""}> Urgent</label>`;
  }

  /** Nouveau rendez-vous (appel téléphonique, patient au guichet) ou modification des informations. */
  async function apptForm(a) {
    const isNew = !a;
    let pros = [];
    if (isNew) { const r = await call("pros_mini"); pros = r.pros || []; }
    openModal(`<h2>${isNew ? "Nouveau rendez-vous" : "Modifier la demande " + esc(a.ref)}</h2>
      <form id="apptForm" class="stack" novalidate>
        ${sheetHtml(a ? a.analyses : [])}
        ${fieldsHtml(a || {})}
        ${isNew ? `<div class="grid2">
          <label>Rendez-vous fixé (facultatif)<input name="slot_at" type="datetime-local"><span class="ferr" data-err="slot_at"></span></label>
          <label>Adressé par<select name="pro_id"><option value="">— Personne —</option>${pros.map(p => `<option value="${p.id}">${esc(p.label)}</option>`).join("")}</select></label>
        </div>
        <label>Langue du patient (messages WhatsApp)<select name="lang"><option value="fr">Français</option><option value="ar">العربية</option></select></label>` : ""}
        <p class="form-msg" role="alert"></p>
        <div class="row-end"><button class="btn btn-line" type="button" data-close>Annuler</button><button class="btn" type="submit">${svg("save")}<span>Enregistrer</span></button></div>
      </form>`);
    const f = $("#apptForm");
    EF.bindSheet($("[data-sheet]", f));
    $$("[data-close]", f).forEach(b => b.addEventListener("click", closeModal));
    f.addEventListener("submit", async e => {
      e.preventDefault();
      EF.clearErrors(f);
      const v = Object.assign(EF.values(f), { analyses: EF.selected($("[data-sheet]", f)) });
      EF.busy(submit(f), true);
      const r = isNew ? await call("appt_create", v) : await call("appt_update", { id: a.id, fields: v });
      EF.busy(submit(f), false);
      if (r.errors) { EF.showErrors(f, r.errors); return; }
      if (!r.ok) { EF.formMsg(f, r.error); return; }
      closeModal();
      toast(isNew ? "Rendez-vous " + r.appointment.ref + " créé." : "Demande modifiée.");
      if (isNew) location.hash = "rdv/" + r.appointment.id; else route();
    });
  }

  async function vAppt(id) {
    const r = await call("appt", undefined, { query: "id=" + id });
    if (!r.appointment) { setTitle("Rendez-vous"); view.innerHTML = `<p class="form-msg error">${esc(r.error || "Introuvable.")}</p><a class="btn btn-line" href="#rdv">${svg("arrow-left")}Retour</a>`; return; }
    renderAppt(r.appointment, r.history);
  }
  const ACT = { created: "Demande créée", status: "Statut", slot: "Rendez-vous fixé", note: "Note interne modifiée", edited: "Informations modifiées", contacted: "Contacté" };
  function renderAppt(a, history) {
    setTitle("Demande " + a.ref);
    actions.innerHTML = `<a class="btn btn-sm btn-line" href="#rdv">${svg("arrow-left")}<span>Liste</span></a>`;
    const tips = EF.tips(a.analyses, a.lang);
    const waContact = EF.waUrl(a.phone_intl, EF.waLab(a, "contact", data.address));
    const waConfirm = a.slot_at ? EF.waUrl(a.phone_intl, EF.waLab(a, "confirm", data.address)) : "";
    view.innerHTML = `
      <div class="appt-head">
        <div><h2>${esc(a.name)} ${statusChip(a.status)} ${a.urgent ? `<span class="urg">Urgent</span>` : ""}</h2>
          <p class="muted">Reçue le ${esc(ts(a.created, { dateStyle: "full", timeStyle: "short" }))} · ${esc(sourceLabel(a))} · langue ${a.lang === "ar" ? "arabe" : "française"}</p></div>
        <div class="contact-btns">
          <a class="btn btn-wa" href="${esc(waContact)}" target="_blank" rel="noopener" data-contacted="whatsapp">${svg("whatsapp")}<span>Écrire au patient</span></a>
          ${waConfirm ? `<a class="btn btn-wa" href="${esc(waConfirm)}" target="_blank" rel="noopener" data-contacted="whatsapp-confirmation">${svg("whatsapp")}<span>Envoyer la confirmation</span></a>` : ""}
          <a class="btn btn-line" href="tel:+${esc(a.phone_intl)}" data-contacted="appel">${svg("phone")}<span dir="ltr">${esc(a.phone)}</span></a>
        </div>
      </div>
      <div class="appt-grid">
        <section class="panel">
          <h3>Demande</h3>
          <dl class="kv">
            <dt>Analyses</dt><dd>${EF.lines(a.analyses, "fr").map(esc).join("<br>") || "—"}</dd>
            ${a.who ? `<dt>Pour</dt><dd>${esc(data.who[a.who] || a.who)}</dd>` : ""}
            <dt>Souhaité</dt><dd>${a.pref_date ? esc(EF.dateText(a.pref_date, "fr")) : "—"}${a.pref_slot ? " · " + esc(data.slots[a.pref_slot]) : ""}</dd>
            ${a.message ? `<dt>Message</dt><dd class="pre">${esc(a.message)}</dd>` : ""}
            ${a.pro ? `<dt>Adressé par</dt><dd>${esc((a.pro.kind === "medecin" ? "Dr " : "") + a.pro.name)}${a.pro.establishment ? " — " + esc(a.pro.establishment) : ""}<br><span dir="ltr">${esc(a.pro.phone)}</span></dd>` : ""}
          </dl>
          <button class="btn btn-sm btn-line" type="button" id="editAppt">${svg("pencil")}<span>Modifier</span></button>
          ${tips.length ? `<h3>Consignes de préparation</h3><ul class="tips">${tips.map(([ic, h]) => `<li>${svg(ic)}<span>${h}</span></li>`).join("")}</ul>` : ""}
        </section>
        <section class="panel">
          <h3>Rendez-vous</h3>
          <form id="slotForm" class="stack" novalidate>
            <label>Date et heure fixées<input name="slot_at" type="datetime-local" value="${esc(a.slot_at.replace(" ", "T"))}"><span class="ferr" data-err="slot_at"></span></label>
            <label class="inline"><input type="checkbox" name="confirm" ${a.status === "new" ? "checked" : ""}> Passer le statut à « Confirmé »</label>
            <div class="row-end"><button class="btn btn-sm" type="submit">${svg("calendar-check")}<span>Enregistrer la date</span></button></div>
          </form>
          <h3>Statut</h3>
          <div class="status-btns">${Object.entries(data.statuses).map(([k, l]) => `<button type="button" class="st-btn st-${k}${a.status === k ? " on" : ""}" data-status="${k}" aria-pressed="${a.status === k}">${esc(l)}</button>`).join("")}</div>
          <h3>Note interne <small class="muted">(jamais visible par le patient ni le médecin)</small></h3>
          <form id="noteForm" class="stack"><textarea name="staff_note" rows="3" maxlength="2000">${esc(a.staff_note)}</textarea>
            <div class="row-end"><button class="btn btn-sm btn-line" type="submit">${svg("save")}<span>Enregistrer la note</span></button></div></form>
          <h3>Historique</h3>
          <ol class="hist">${(history || []).map(h => `<li><time>${esc(ts(h.at))}</time><span><b>${esc(ACT[h.action] || h.action)}</b>${h.action === "status" ? " : " + esc(data.statuses[h.detail] || h.detail) : h.action === "slot" ? " : " + esc(h.detail ? slotText(h.detail) : "retiré") : h.action === "contacted" ? " (" + esc(h.detail) + ")" : ""} — ${esc(h.actor)}</span></li>`).join("")}</ol>
          ${can("settings") ? `<button class="btn btn-sm btn-danger" type="button" id="delAppt">${svg("trash-2")}<span>Supprimer la demande</span></button>` : ""}
        </section>
      </div>`;
    const update = async (body, msg) => {
      const r = await call("appt_update", Object.assign({ id: a.id }, body));
      if (r.errors) return r;
      if (!r.ok) { toast(r.error || "Erreur.", "error"); return r; }
      toast(msg);
      renderAppt(r.appointment, r.history);
      badges();
      return r;
    };
    $$("[data-status]").forEach(b => b.addEventListener("click", () => update({ status: b.dataset.status }, "Statut : " + data.statuses[b.dataset.status])));
    $("#slotForm").addEventListener("submit", async e => {
      e.preventDefault();
      const f = e.target, v = EF.values(f);
      EF.clearErrors(f);
      const body = { slot_at: v.slot_at };
      if (v.confirm && v.slot_at) body.status = "confirmed";
      const r = await update(body, v.slot_at ? "Rendez-vous fixé." : "Date retirée.");
      if (r && r.errors) EF.showErrors(f, r.errors);
    });
    $("#noteForm").addEventListener("submit", e => { e.preventDefault(); update({ staff_note: EF.values(e.target).staff_note }, "Note enregistrée."); });
    $("#editAppt").addEventListener("click", () => apptForm(a));
    $$("[data-contacted]").forEach(l => l.addEventListener("click", () => { EF.api("appt_update", { id: a.id, contacted: l.dataset.contacted }); }));
    const del = $("#delAppt");
    if (del) del.addEventListener("click", async () => {
      if (!confirm("Supprimer définitivement la demande " + a.ref + " ?")) return;
      const r = await call("appt_delete", { id: a.id });
      if (r.ok) { toast("Demande supprimée."); location.hash = "rdv"; }
    });
  }

  /* ========================================================== médecins et cliniques */
  const PRO_ST = { pending: "En attente", active: "Actif", suspended: "Suspendu", rejected: "Refusé" };
  let proTab = "pending";
  async function vPros() {
    setTitle("Médecins & cliniques");
    actions.innerHTML = `<button class="btn btn-sm" type="button" id="newPro">${svg("user-plus")}<span>Créer un compte</span></button>`;
    $("#newPro").addEventListener("click", () => proForm(null));
    const r = await call("pros");
    const pros = r.pros || [];
    const counts = {};
    pros.forEach(p => { counts[p.status] = (counts[p.status] || 0) + 1; });
    if (!counts[proTab] && proTab === "pending") proTab = counts.pending ? "pending" : "active";
    view.innerHTML = `<div class="tabs">${Object.entries(PRO_ST).map(([k, l]) => `<button type="button" data-t="${k}" aria-pressed="${proTab === k}">${esc(l)} <b>${counts[k] || 0}</b></button>`).join("")}</div>
      <div class="cards" id="proCards"></div>`;
    $$("[data-t]").forEach(b => b.addEventListener("click", () => { proTab = b.dataset.t; vPros(); }));
    const list = pros.filter(p => p.status === proTab);
    $("#proCards").innerHTML = list.length ? list.map(p => `
      <article class="card" data-id="${p.id}">
        <header><span class="kind">${svg(p.kind === "medecin" ? "stethoscope" : "building-2")}${esc(data.pro_kinds[p.kind] || p.kind)}</span><span class="pst pst-${p.status}">${esc(PRO_ST[p.status])}</span></header>
        <h3>${esc((p.kind === "medecin" ? "Dr " : "") + p.name)}</h3>
        <p>${esc([p.specialty, p.establishment, p.city].filter(Boolean).join(" · "))}</p>
        <p class="small"><a href="tel:+${esc(p.phone_intl)}" dir="ltr">${esc(p.phone)}</a> · <a href="mailto:${esc(p.email)}" dir="ltr">${esc(p.email)}</a></p>
        <p class="muted small">Inscrit le ${esc(ts(p.created, { dateStyle: "medium" }))}${p.last_login ? " · dernière connexion " + esc(ts(p.last_login, { dateStyle: "medium" })) : ""} · ${p.n_appts} demande(s)${p.n_appts ? ` — <a href="#rdv" data-pro="${p.id}">voir</a>` : ""}</p>
        ${p.admin_note ? `<p class="note small">${esc(p.admin_note)}</p>` : ""}
        <div class="card-actions">
          ${p.status === "pending" ? `<button class="btn btn-sm" data-op="approve">${svg("user-check")}Valider</button><button class="btn btn-sm btn-line" data-op="reject">${svg("user-x")}Refuser</button>` : ""}
          ${p.status === "active" ? `<button class="btn btn-sm btn-line" data-op="suspend">${svg("ban")}Suspendre</button>` : ""}
          ${p.status === "suspended" || p.status === "rejected" ? `<button class="btn btn-sm" data-op="reactivate">${svg("rotate-ccw")}Activer</button>` : ""}
          <a class="btn btn-sm btn-wa" href="${esc(EF.waUrl(p.phone_intl, "Bonjour, ici le laboratoire ELBAHI FERTI — DIAG PMA au sujet de votre espace professionnel."))}" target="_blank" rel="noopener">${svg("whatsapp")}WhatsApp</a>
          <button class="btn btn-sm btn-line" data-op="edit">${svg("pencil")}Modifier</button>
          <button class="btn btn-sm btn-line" data-op="reset_password">${svg("key-round")}Mot de passe</button>
          <button class="btn btn-sm btn-danger" data-op="delete" title="Supprimer">${svg("trash-2")}</button>
        </div>
      </article>`).join("") : `<p class="muted">Aucun compte dans cette catégorie.</p>`;
    $("#proCards").addEventListener("click", async e => {
      const pl = e.target.closest("[data-pro]");
      if (pl) { e.preventDefault(); Object.assign(filters, { status: "", source: "", q: "", day: "", pro_id: pl.dataset.pro }); location.hash = "rdv"; return; }
      const b = e.target.closest("[data-op]");
      if (!b) return;
      const card = b.closest("[data-id]"), p = pros.find(x => x.id === +card.dataset.id), op = b.dataset.op;
      if (op === "edit") { proForm(p); return; }
      const confirmText = { reject: "Refuser ce compte ?", suspend: "Suspendre ce compte ? Le professionnel ne pourra plus se connecter.", delete: "Supprimer définitivement ce compte ? Ses demandes restent dans la liste des rendez-vous.", reset_password: "Créer un nouveau mot de passe provisoire pour ce compte ?" }[op];
      if (confirmText && !confirm(confirmText)) return;
      const r = await call("pro_update", { id: p.id, op });
      if (!r.ok) { toast(r.error || "Erreur.", "error"); return; }
      if (op === "reset_password") tempPass("Nouveau mot de passe — " + p.name, r.temp_password);
      else toast(op === "approve" ? "Compte validé" + (r.mailed ? " — e-mail envoyé." : " (e-mail non envoyé : prévenez-le par téléphone ou WhatsApp).") : "Compte mis à jour.");
      if (op === "approve") proTab = "active";
      vPros();
      badges();
    });
  }
  function proForm(p) {
    const isNew = !p;
    const kinds = Object.entries(data.pro_kinds).map(([k, l]) => `<option value="${k}"${p && p.kind === k ? " selected" : ""}>${esc(l)}</option>`).join("");
    openModal(`<h2>${isNew ? "Créer un compte professionnel" : "Modifier le compte"}</h2>
      <form id="proForm" class="stack" novalidate>
        <div class="grid2"><label>Type<select name="kind">${kinds}</select></label>
          <label>Nom<input name="name" value="${esc(p ? p.name : "")}" required><span class="ferr" data-err="name"></span></label></div>
        <div class="grid2"><label>Spécialité<input name="specialty" list="specList" value="${esc(p ? p.specialty : "")}"><span class="ferr" data-err="specialty"></span></label>
          <label>Établissement<input name="establishment" value="${esc(p ? p.establishment : "")}"></label></div>
        <datalist id="specList">${data.specialties.map(s => `<option value="${esc(s)}">`).join("")}</datalist>
        <div class="grid2"><label>Ville / wilaya<input name="city" value="${esc(p ? p.city : "")}" required><span class="ferr" data-err="city"></span></label>
          <label>Téléphone<input name="phone" type="tel" dir="ltr" value="${esc(p ? p.phone : "")}" required><span class="ferr" data-err="phone"></span></label></div>
        <label>E-mail (identifiant)<input name="email" type="email" dir="ltr" value="${esc(p ? p.email : "")}" required><span class="ferr" data-err="email"></span></label>
        ${isNew ? `<label class="inline"><input type="checkbox" name="send_mail" checked> Envoyer les identifiants par e-mail</label>` : `<label>Note interne<textarea name="note" rows="2">${esc(p.admin_note)}</textarea></label>`}
        <p class="form-msg" role="alert"></p>
        <div class="row-end"><button class="btn btn-line" type="button" data-close>Annuler</button><button class="btn" type="submit">${svg("save")}<span>Enregistrer</span></button></div>
      </form>`);
    const f = $("#proForm");
    $$("[data-close]", f).forEach(b => b.addEventListener("click", closeModal));
    f.addEventListener("submit", async e => {
      e.preventDefault();
      EF.clearErrors(f);
      const v = EF.values(f);
      EF.busy(submit(f), true);
      let r = isNew ? await call("pro_create", v) : await call("pro_update", Object.assign({ id: p.id, op: "edit" }, v));
      if (!isNew && r.ok && v.note !== p.admin_note) r = await call("pro_update", { id: p.id, op: "note", note: v.note });
      EF.busy(submit(f), false);
      if (r.errors) { EF.showErrors(f, r.errors); return; }
      if (!r.ok) { EF.formMsg(f, r.error); return; }
      if (isNew) {
        proTab = "active";
        tempPass("Compte créé — " + v.name, r.temp_password, r.mailed ? `<p class="form-msg ok">Identifiants envoyés à ${esc(v.email)}.</p>` : "");
      } else { closeModal(); toast("Compte modifié."); }
      vPros();
    });
  }

  /* ======================================================================= équipe */
  async function vTeam() {
    setTitle("Équipe");
    actions.innerHTML = `<button class="btn btn-sm" type="button" id="newStaff">${svg("user-plus")}<span>Ajouter</span></button>`;
    const r = await call("team");
    const team = r.team || [];
    view.innerHTML = `<p class="muted">« Administrateur » : tout. « Accueil / secrétariat » : rendez-vous seulement (pas les comptes pro, le blog ni les réglages).</p>
      <table class="tbl"><thead><tr><th>Nom</th><th>Rôle</th><th>Dernière connexion</th><th></th></tr></thead><tbody>
      ${team.map(s => `<tr data-id="${s.id}" class="${s.active ? "" : "off"}"><td><b>${esc(s.name)}</b>${s.me ? " (vous)" : ""}<small dir="ltr">${esc(s.email)}</small></td>
        <td>${esc(data.roles[s.role] || s.role)}${s.active ? "" : ` <span class="st st-cancelled">Désactivé</span>`}</td><td>${esc(ts(s.last_login) || "—")}</td>
        <td class="row-end"><button class="btn btn-sm btn-line" data-op="edit">${svg("pencil")}</button>${s.me ? "" : `<button class="btn btn-sm btn-line" data-op="reset" title="Nouveau mot de passe">${svg("key-round")}</button><button class="btn btn-sm btn-danger" data-op="delete" title="Supprimer">${svg("trash-2")}</button>`}</td></tr>`).join("")}
      </tbody></table>`;
    $("#newStaff").addEventListener("click", () => staffForm(null));
    view.querySelector("tbody").addEventListener("click", async e => {
      const b = e.target.closest("[data-op]");
      if (!b) return;
      const s = team.find(x => x.id === +b.closest("tr").dataset.id);
      if (b.dataset.op === "edit") return staffForm(s);
      if (b.dataset.op === "reset") {
        if (!confirm("Créer un nouveau mot de passe provisoire pour " + s.name + " ?")) return;
        const r2 = await call("staff_reset", { id: s.id });
        if (r2.ok) tempPass("Nouveau mot de passe — " + s.name, r2.temp_password); else toast(r2.error, "error");
      }
      if (b.dataset.op === "delete") {
        if (!confirm("Supprimer le compte de " + s.name + " ?")) return;
        const r2 = await call("staff_delete", { id: s.id });
        if (r2.ok) { toast("Compte supprimé."); vTeam(); } else toast(r2.error, "error");
      }
    });
  }
  function staffForm(s) {
    openModal(`<h2>${s ? "Modifier " + esc(s.name) : "Ajouter un membre de l'équipe"}</h2>
      <form id="staffForm" class="stack" novalidate>
        <label>Nom<input name="name" value="${esc(s ? s.name : "")}" required><span class="ferr" data-err="name"></span></label>
        <label>E-mail (identifiant)<input name="email" type="email" dir="ltr" value="${esc(s ? s.email : "")}" required><span class="ferr" data-err="email"></span></label>
        <label>Rôle<select name="role">${Object.entries(data.roles).map(([k, l]) => `<option value="${k}"${(s ? s.role : "reception") === k ? " selected" : ""}>${esc(l)}</option>`).join("")}</select><span class="ferr" data-err="role"></span></label>
        <label class="inline"><input type="checkbox" name="active"${!s || s.active ? " checked" : ""}> Compte actif</label>
        <p class="form-msg" role="alert"></p>
        <div class="row-end"><button class="btn btn-line" type="button" data-close>Annuler</button><button class="btn" type="submit">${svg("save")}<span>Enregistrer</span></button></div>
      </form>`);
    const f = $("#staffForm");
    $$("[data-close]", f).forEach(b => b.addEventListener("click", closeModal));
    f.addEventListener("submit", async e => {
      e.preventDefault();
      EF.clearErrors(f);
      const v = Object.assign(EF.values(f), { id: s ? s.id : 0 });
      const r = await call("staff_save", v);
      if (r.errors) { EF.showErrors(f, r.errors); return; }
      if (!r.ok) { EF.formMsg(f, r.error); return; }
      if (r.temp_password) tempPass("Compte créé — " + v.name, r.temp_password, `<p>Adresse de connexion : <code dir="ltr">${esc(location.origin + location.pathname)}</code></p>`);
      else { closeModal(); toast("Compte enregistré."); }
      vTeam();
    });
  }

  /* ========================================================================= blog */
  async function vPosts() {
    setTitle("Blog");
    actions.innerHTML = `<a class="btn btn-sm" href="#blog/new">${svg("plus")}<span>Nouvel article</span></a>`;
    const r = await call("posts");
    const posts = r.posts || [];
    view.innerHTML = posts.length ? `<table class="tbl"><thead><tr><th>Titre</th><th>Langue</th><th>Catégorie</th><th>Statut</th><th></th></tr></thead><tbody>
      ${posts.map(p => `<tr><td><a href="#blog/${p.id}"><b>${esc(p.title)}</b></a><small dir="ltr">/${p.lang === "ar" ? "ar/" : ""}blog/${esc(p.slug)}</small></td>
        <td>${p.lang === "ar" ? "العربية" : "Français"}</td><td>${esc(data.categories[p.category] || "—")}</td>
        <td>${p.status === "published" ? `<span class="st st-done">Publié</span><small>${esc(ts(p.published, { dateStyle: "medium" }))}</small>` : `<span class="st st-new">Brouillon</span>`}</td>
        <td class="row-end">${p.url ? `<a class="btn btn-sm btn-line" href="${esc(p.url)}" target="_blank" rel="noopener" title="Voir">${svg("external-link")}</a>` : ""}<a class="btn btn-sm btn-line" href="#blog/${p.id}">${svg("pencil")}</a></td></tr>`).join("")}
      </tbody></table>` : `<p class="muted">Aucun article.</p>`;
  }
  async function vPost(arg) {
    const isNew = arg === "new";
    let p = { id: 0, title: "", slug: "", lang: "fr", category: "", excerpt: "", body: "", cover: "", cover_url: "", status: "draft", published: "" };
    if (!isNew) {
      const r = await call("post", undefined, { query: "id=" + (+arg) });
      if (!r.post) { view.innerHTML = `<p class="form-msg error">${esc(r.error || "")}</p>`; return; }
      p = r.post;
    }
    setTitle(isNew ? "Nouvel article" : "Modifier l'article");
    actions.innerHTML = `<a class="btn btn-sm btn-line" href="#blog">${svg("arrow-left")}<span>Articles</span></a>`;
    view.innerHTML = `<form id="postForm" class="post-form" novalidate>
      <div class="post-main">
        <label>Titre<input name="title" value="${esc(p.title)}" maxlength="160" required><span class="ferr" data-err="title"></span></label>
        <label>Résumé (affiché sur les cartes et dans Google)<textarea name="excerpt" rows="2" maxlength="300">${esc(p.excerpt)}</textarea></label>
        <label>Texte<textarea name="body" rows="18" class="mono" required>${esc(p.body)}</textarea><span class="ferr" data-err="body"></span></label>
        <details class="md-help"><summary>Mise en forme</summary><p><code>## Titre</code> sous-titre · <code>**gras**</code> · <code>*italique*</code> · <code>- élément</code> liste · <code>1. élément</code> liste numérotée · <code>&gt; texte</code> encadré · <code>[texte](https://lien)</code> lien. Une ligne vide sépare les paragraphes.</p></details>
      </div>
      <aside class="post-side panel">
        <label>Langue<select name="lang"><option value="fr"${p.lang === "fr" ? " selected" : ""}>Français</option><option value="ar"${p.lang === "ar" ? " selected" : ""}>العربية</option></select></label>
        <label>Catégorie<select name="category"><option value="">—</option>${Object.entries(data.categories).map(([k, l]) => `<option value="${k}"${p.category === k ? " selected" : ""}>${esc(l)}</option>`).join("")}</select></label>
        <label>Adresse (slug)<input name="slug" value="${esc(p.slug)}" dir="ltr" placeholder="automatique"><span class="ferr" data-err="slug"></span><small class="muted">Même adresse en français et en arabe = les deux versions sont reliées.</small></label>
        <div class="cover">
          <span class="lbl">Image de couverture</span>
          <div class="cover-prev" id="coverPrev">${p.cover_url ? `<img src="${esc(p.cover_url)}" alt="">` : svg("image")}</div>
          <input type="hidden" name="cover" value="${esc(p.cover)}">
          <label class="btn btn-sm btn-line file-btn">${svg("image")}<span>Choisir une image</span><input type="file" id="coverFile" accept="image/jpeg,image/png,image/webp" hidden></label>
          ${p.cover ? `<button class="btn btn-sm btn-line" type="button" id="coverDel">Retirer</button>` : ""}
        </div>
        <label>Statut<select name="status"><option value="draft"${p.status !== "published" ? " selected" : ""}>Brouillon</option><option value="published"${p.status === "published" ? " selected" : ""}>Publié</option></select></label>
        <label>Date de publication<input name="published" type="datetime-local" value="${esc(p.published)}"><small class="muted">Vide = maintenant. Une date future programme l'article.</small></label>
        <p class="form-msg" role="alert"></p>
        <button class="btn" type="submit">${svg("save")}<span>Enregistrer</span></button>
        ${isNew ? "" : `<button class="btn btn-sm btn-danger" type="button" id="postDel">${svg("trash-2")}<span>Supprimer</span></button>`}
      </aside>
    </form>`;
    const f = $("#postForm");
    $("#coverFile").addEventListener("change", async e => {
      const file = e.target.files[0];
      if (!file) return;
      const fd = new FormData();
      fd.append("image", file);
      $("#coverPrev").innerHTML = `<p class="loading">Envoi…</p>`;
      let r = {};
      try {
        const res = await fetch(data.api + "?action=upload", { method: "POST", body: fd, credentials: "same-origin", headers: { "X-CSRF": csrf } });
        r = await res.json();
      } catch (err) { r = { error: "Envoi impossible." }; }
      if (!r.ok) { $("#coverPrev").innerHTML = svg("image"); toast(r.error || "Envoi impossible.", "error"); return; }
      f.cover.value = r.name;
      $("#coverPrev").innerHTML = `<img src="${esc(r.url)}" alt="">`;
    });
    const cd = $("#coverDel");
    if (cd) cd.addEventListener("click", () => { f.cover.value = ""; $("#coverPrev").innerHTML = svg("image"); cd.remove(); });
    f.addEventListener("submit", async e => {
      e.preventDefault();
      EF.clearErrors(f);
      const v = Object.assign(EF.values(f), { id: p.id });
      EF.busy(submit(f), true);
      const r = await call("post_save", v);
      EF.busy(submit(f), false);
      if (r.errors) { EF.showErrors(f, r.errors); return; }
      if (!r.ok) { EF.formMsg(f, r.error); return; }
      toast("Article enregistré." + (r.url ? " En ligne." : ""));
      if (isNew) location.hash = "blog/" + r.id;
      else { f.slug.value = r.slug; EF.formMsg(f, r.url ? "En ligne : " + r.url : "Brouillon enregistré (non visible sur le site).", "ok"); }
    });
    const del = $("#postDel");
    if (del) del.addEventListener("click", async () => {
      if (!confirm("Supprimer définitivement cet article ?")) return;
      const r = await call("post_delete", { id: p.id });
      if (r.ok) { toast("Article supprimé."); location.hash = "blog"; }
    });
  }

  /* ===================================================================== réglages */
  async function vSettings() {
    setTitle("Réglages");
    const r = await call("settings");
    const s = r.settings || {};
    const inp = (k, label, type = "text", help = "") => `<label>${esc(label)}<input name="${k}" type="${type}" value="${esc(s[k] || "")}"${type === "tel" || type === "email" ? ' dir="ltr"' : ""}>${help ? `<small class="muted">${esc(help)}</small>` : ""}<span class="ferr" data-err="${k}"></span></label>`;
    view.innerHTML = `<form id="setForm" class="stack panel narrow" novalidate>
      <h2>Coordonnées affichées sur le site</h2>
      ${inp("whatsapp", "Numéro WhatsApp (reçoit les demandes)", "tel", "Les boutons WhatsApp du site ouvrent une conversation avec ce numéro.")}
      <div class="grid2">${inp("phone1", "Téléphone 1", "tel")}${inp("phone2", "Téléphone 2 (facultatif)", "tel")}</div>
      ${inp("email", "E-mail public", "email")}
      ${inp("notify_email", "E-mail qui reçoit les alertes (nouvelles demandes, comptes pro)", "email", "Vide = pas d'alerte par e-mail.")}
      <div class="grid2">
        <label>Horaires (français)<textarea name="hours_fr" rows="3" placeholder="Samedi – jeudi : 8 h – 16 h">${esc(s.hours_fr || "")}</textarea></label>
        <label>Horaires (arabe)<textarea name="hours_ar" rows="3" dir="rtl" placeholder="السبت – الخميس: 8:00 – 16:00">${esc(s.hours_ar || "")}</textarea></label>
      </div>
      <p class="form-msg" role="alert"></p>
      <div class="row-end"><button class="btn" type="submit">${svg("save")}<span>Enregistrer</span></button></div>
    </form>`;
    const f = $("#setForm");
    f.addEventListener("submit", async e => {
      e.preventDefault();
      EF.clearErrors(f);
      const r2 = await call("settings_save", EF.values(f));
      if (r2.errors) { EF.showErrors(f, r2.errors); return; }
      if (r2.ok) { toast("Réglages enregistrés."); data.wa = EF.phoneIntl(r2.settings.whatsapp); } else EF.formMsg(f, r2.error);
    });
  }

  /* =================================================================== mon compte */
  function vAccount() {
    setTitle("Mon compte");
    view.innerHTML = `<div class="panel narrow"><h2>${esc(user.name)}</h2><p class="muted"><span dir="ltr">${esc(user.email)}</span> · ${esc(user.role_label)}</p>
      <form id="pwForm" class="stack" novalidate><h3>Changer de mot de passe</h3>
        <label>Mot de passe actuel<input name="current" type="password" autocomplete="current-password" dir="ltr"></label>
        <label>Nouveau mot de passe (8 caractères minimum)<input name="password" type="password" autocomplete="new-password" minlength="8" dir="ltr"></label>
        <p class="form-msg" role="alert"></p>
        <div class="row-end"><button class="btn" type="submit">${svg("key-round")}<span>Changer</span></button></div></form></div>`;
    const f = $("#pwForm");
    f.addEventListener("submit", async e => {
      e.preventDefault();
      EF.clearErrors(f);
      const r = await call("password", EF.values(f));
      if (r.ok) { csrf = r.csrf; EF.setCsrf(r.csrf); f.reset(); EF.formMsg(f, "Mot de passe changé. Vos autres sessions sont fermées.", "ok"); }
      else EF.formMsg(f, r.error);
    });
  }

  route().then(() => { if (!location.hash.startsWith("#dash")) badges(); });
  setInterval(() => { if (document.visibilityState === "visible") badges().catch(() => {}); }, 120000);
})();
