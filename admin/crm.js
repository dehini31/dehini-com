/* Admin dehini.com — onglets du site 2027 : demandes (suivi commercial), diagnostics, articles Insights,
   réglages. Utilise les fonctions globales de admin/index.html (API, CSRF, $, el, esc, toast, uploadFile).
   Les actions serveur sont dans admin/site.php ; tout le contenu affiché est échappé (esc). */
(() => {
  "use strict";
  const tabs = { "site-leads": renderLeads, "site-diag": renderDiag, "site-posts": renderPosts, "site-settings": renderSettings, "site-i18n": renderI18n };
  const panel = id => document.querySelector(`.tab[data-tab="${id}"]`);
  const dt = t => t ? new Date(t * 1000).toLocaleString("fr-FR", { day: "2-digit", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" }) : "";
  const day = t => t ? new Date(t * 1000).toLocaleDateString("fr-FR", { day: "2-digit", month: "short", year: "numeric" }) : "";
  let statuses = {};

  async function get(action, params = {}) {
    const r = await fetch(API + "?action=" + action + "&" + new URLSearchParams(params));
    const d = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(d.error || "Erreur " + r.status);
    return d;
  }
  async function post(action, body) {
    const r = await fetch(API + "?action=" + action, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ ...body, csrf: CSRF }) });
    const d = await r.json().catch(() => ({}));
    if (!r.ok) { const e = new Error(d.error || "Erreur " + r.status); e.errors = d.errors || {}; throw e; }
    return d;
  }
  const fail = (box, err) => { box.innerHTML = `<p class="crm-err">${esc(err.message)}</p>`; };

  // Styles propres à ces onglets (l'admin n'a pas de feuille séparée).
  const css = `
  .crm-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:16px}
  .crm-bar select,.crm-bar input{padding:9px 11px;border:1px solid var(--paper-200);border-radius:10px;background:#fff}
  .crm-bar input{min-width:220px;flex:1}
  .crm-btn{display:inline-flex;align-items:center;gap:6px;padding:9px 14px;border-radius:999px;border:1px solid var(--paper-200);background:#fff;font-weight:600;font-size:.86rem;cursor:pointer;text-decoration:none;color:var(--ink-900)}
  .crm-btn.primary{background:var(--cobalt-500);border-color:var(--cobalt-500);color:#fff}
  .crm-btn.danger{color:var(--danger)}
  .crm-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:18px}
  .crm-kpi{background:#fff;border:1px solid var(--paper-200);border-radius:14px;padding:14px 16px}
  .crm-kpi b{display:block;font-size:1.5rem;letter-spacing:-.02em}
  .crm-kpi span{font-size:.8rem;color:var(--paper-600)}
  .crm-table{width:100%;border-collapse:collapse;background:#fff;border:1px solid var(--paper-200);border-radius:14px;overflow:hidden;font-size:.86rem}
  .crm-table th{text-align:left;font-size:.74rem;text-transform:uppercase;letter-spacing:.05em;color:var(--paper-600);background:var(--paper-100);padding:10px 12px}
  .crm-table td{padding:11px 12px;border-top:1px solid var(--paper-200);vertical-align:top}
  .crm-table tr[data-id]{cursor:pointer}.crm-table tr[data-id]:hover td{background:var(--cobalt-50)}
  .crm-table small{color:var(--paper-600)}
  .pill{display:inline-block;padding:2px 9px;border-radius:999px;font-size:.74rem;font-weight:700;background:var(--paper-100)}
  .pill.new{background:#ffe7dc;color:#a93a0d}.pill.contacted{background:#e7efff;color:#1f44d6}.pill.qualified{background:#eef7e9;color:#2f6b12}
  .pill.proposal{background:#f3e8ff;color:#6b21a8}.pill.won{background:#dcfce7;color:#166534}.pill.lost{background:#f1f1f1;color:#555}.pill.spam{background:#fee2e2;color:#991b1b}
  .crm-drawer{color:var(--ink-900);position:fixed;inset:0 0 0 auto;width:min(620px,100%);background:#fff;box-shadow:-20px 0 60px -20px rgba(11,16,32,.35);z-index:60;overflow:auto;padding:24px 26px 40px}
  .crm-drawer h2{margin:0 0 4px;font-size:1.3rem}
  .crm-close{position:absolute;right:16px;top:16px;border:0;background:var(--paper-100);width:34px;height:34px;border-radius:50%;cursor:pointer;font-size:1.1rem}
  .crm-dl{display:grid;grid-template-columns:150px 1fr;gap:8px 14px;font-size:.88rem;margin:16px 0}
  .crm-dl dt{color:var(--paper-600)}.crm-dl dd{margin:0;white-space:pre-wrap;word-break:break-word}
  .crm-quick{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0}
  .crm-bars{display:grid;gap:8px;margin:10px 0 16px}
  .crm-bars div{display:grid;grid-template-columns:150px 1fr 40px;gap:10px;align-items:center;font-size:.84rem}
  .crm-bars i{display:block;height:8px;border-radius:99px;background:linear-gradient(90deg,#ff5a1f var(--v),var(--paper-100) var(--v))}
  .crm-log{list-style:none;padding:0;margin:0;font-size:.82rem;color:var(--ink-700)}.crm-log li{padding:6px 0;border-top:1px solid var(--paper-200)}
  .crm-err{color:var(--danger)}
  .crm-grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}@media(max-width:900px){.crm-grid2{grid-template-columns:1fr}}
  .crm-box{background:#fff;border:1px solid var(--paper-200);border-radius:14px;padding:16px 18px;margin-bottom:16px}
  .crm-box h3{margin:0 0 10px;font-size:1rem}
  .crm-note{font-size:.82rem;color:var(--paper-600)}
  .crm-form .adm-field input[type=date],.crm-form .adm-field input[type=url],.crm-form .adm-field input[type=email]{width:100%;padding:10px 12px;border:1px solid var(--paper-200);border-radius:10px;background:#fff}
  .crm-form textarea.md{min-height:420px;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:.86rem;line-height:1.55}
  .i18n-row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;padding:10px 0;border-top:1px solid var(--paper-200)}
  .i18n-row[hidden]{display:none}
  .i18n-row p{margin:0;font-size:.86rem;color:var(--ink-700)}
  .i18n-row textarea{width:100%;min-height:42px;padding:8px 10px;border:1px solid var(--paper-200);border-radius:10px;font:inherit;font-size:.86rem;resize:vertical}
  .i18n-row textarea.edited{border-color:var(--cobalt-500)}
  .i18n-row textarea[dir=rtl]{font-family:Tahoma,"Segoe UI",sans-serif}
  @media(max-width:900px){.i18n-row{grid-template-columns:1fr}}
  .crm-form .f-bad input,.crm-form .f-bad textarea,.crm-form .f-bad select{border-color:var(--danger)}
  `;
  document.head.appendChild(el("style", null, css));

  document.addEventListener("admin:tab", e => {
    const fn = tabs[e.detail];
    if (!fn) return;
    if (!window.SITE_ON) return; // nouveau site pas encore déployé : le message d'attente reste affiché
    fn(panel(e.detail));
  });
  document.addEventListener("admin:ready", async () => {
    if (!window.SITE_ON) return;
    try {
      const o = await get("site_overview");
      const b = document.getElementById("leadsBadge");
      if (o.leads_new > 0) { b.textContent = o.leads_new; b.hidden = false; }
    } catch (e) { /* le reste de l'admin fonctionne */ }
    document.querySelector('#tabsNav a[data-tab="site-leads"]').click();
  });

  /* ------------------------------------------------------------------ demandes */
  const filters = { status: "open", kind: "", q: "" };
  async function renderLeads(box) {
    box.innerHTML = `<div class="crm-kpis" id="crmKpis"></div>
      <div class="crm-bar">
        <select id="crmStatus" aria-label="Statut"><option value="open">À traiter (en cours)</option><option value="">Toutes (sauf indésirables)</option></select>
        <select id="crmKind" aria-label="Type"><option value="">Contact et diagnostic</option><option value="contact">Demandes de collaboration</option><option value="diagnostic">Après un diagnostic</option></select>
        <input type="search" id="crmQ" placeholder="Rechercher : nom, entreprise, email, téléphone, référence…">
        <a class="crm-btn" href="${API}?action=leads_csv">Exporter (CSV)</a>
      </div>
      <div id="crmList"><p class="crm-note">Chargement…</p></div>`;
    get("site_overview").then(o => {
      const conv = o.diag_30 ? Math.round(o.diag_30_leads / o.diag_30 * 100) : 0;
      const tr = o.tracking;
      box.querySelector("#crmKpis").innerHTML = `
        <div class="crm-kpi"><b>${o.leads_new}</b><span>demandes nouvelles</span></div>
        <div class="crm-kpi"><b>${o.leads_30}</b><span>demandes sur 30 jours</span></div>
        <div class="crm-kpi"><b>${o.diag_30}</b><span>diagnostics sur 30 jours</span></div>
        <div class="crm-kpi"><b>${conv} %</b><span>diagnostics suivis d'une demande</span></div>
        <div class="crm-kpi"><b style="font-size:1rem">${[tr.ga4 || tr.gtm ? "GA4" : "", tr.pixel ? "Pixel" : "", tr.capi ? "CAPI" : ""].filter(Boolean).join(" · ") || "Aucun"}</b><span>mesure configurée · alertes : ${esc(o.mail)}</span></div>`;
    }).catch(() => {});
    const sel = box.querySelector("#crmStatus");
    const st = await get("leads", { status: "open" }).catch(e => { fail(box.querySelector("#crmList"), e); return null; });
    if (!st) return;
    statuses = st.statuses;
    Object.entries(statuses).forEach(([k, v]) => sel.appendChild(new Option(v, k)));
    sel.value = filters.status; box.querySelector("#crmKind").value = filters.kind; box.querySelector("#crmQ").value = filters.q;
    let first = filters.status === "open" && !filters.kind && !filters.q ? st : null;
    const load = async () => {
      const list = box.querySelector("#crmList");
      try {
        const d = first || await get("leads", filters);
        first = null;
        list.innerHTML = d.leads.length ? leadTable(d.leads) : `<p class="crm-note">Aucune demande pour ce filtre.</p>`;
      } catch (e) { fail(list, e); }
    };
    let t;
    sel.addEventListener("change", () => { filters.status = sel.value; load(); });
    box.querySelector("#crmKind").addEventListener("change", e => { filters.kind = e.target.value; load(); });
    box.querySelector("#crmQ").addEventListener("input", e => { clearTimeout(t); t = setTimeout(() => { filters.q = e.target.value.trim(); load(); }, 300); });
    box.querySelector("#crmList").addEventListener("click", e => { const tr = e.target.closest("tr[data-id]"); if (tr) openLead(+tr.dataset.id, () => renderLeads(box)); });
    load();
  }
  function leadTable(rows) {
    return `<table class="crm-table"><thead><tr><th>Reçue</th><th>Contact</th><th>Besoin</th><th>Provenance</th><th>Statut</th></tr></thead><tbody>${rows.map(l => `
      <tr data-id="${l.id}">
        <td>${esc(dt(l.created))}<br><small>${esc(l.ref)}</small></td>
        <td><b>${esc(l.name)}</b>${l.company ? "<br>" + esc(l.company) : ""}<br><small>${esc(l.labels.sector)}${l.labels.size ? " · " + esc(l.labels.size) : ""}</small></td>
        <td>${l.kind === "diagnostic" ? `Diagnostic${l.score !== null ? " — score " + l.score + "/100" : ""}` : esc(l.labels.needs || "—")}${l.labels.timeline ? `<br><small>${esc(l.labels.timeline)}</small>` : ""}</td>
        <td>${esc(l.source || "Direct")}${l.utm_campaign ? `<br><small>${esc(l.utm_campaign)}</small>` : ""}</td>
        <td><span class="pill ${esc(l.status)}">${esc(l.labels.status)}</span></td>
      </tr>`).join("")}</tbody></table>`;
  }
  async function openLead(id, onChange) {
    document.querySelector(".crm-drawer")?.remove();
    const dr = el("div", "crm-drawer");
    dr.setAttribute("role", "dialog"); dr.setAttribute("aria-label", "Demande");
    dr.innerHTML = `<button class="crm-close" type="button" aria-label="Fermer">×</button><p class="crm-note">Chargement…</p>`;
    document.body.appendChild(dr);
    const close = () => { dr.remove(); removeEventListener("keydown", esc_); };
    const esc_ = e => { if (e.key === "Escape") close(); };
    addEventListener("keydown", esc_);
    dr.querySelector(".crm-close").addEventListener("click", close);
    let d;
    try { d = await get("lead", { id }); } catch (e) { fail(dr, e); return; }
    const l = d.lead, L = l.labels;
    const wa = l.phone ? "https://wa.me/" + l.phone.replace(/\D/g, "").replace(/^0/, "213") : "";
    const row = (k, v) => v ? `<dt>${esc(k)}</dt><dd>${esc(v)}</dd>` : "";
    dr.innerHTML = `<button class="crm-close" type="button" aria-label="Fermer">×</button>
      <p class="crm-note">${esc(l.ref)} · reçue le ${esc(dt(l.created))} · ${l.kind === "diagnostic" ? "après un diagnostic" : "demande de collaboration"}</p>
      <h2>${esc(l.name)}${l.company ? " — " + esc(l.company) : ""}</h2>
      <div class="crm-quick">
        ${l.email ? `<a class="crm-btn" href="mailto:${esc(l.email)}">Écrire un email</a>` : ""}
        ${wa ? `<a class="crm-btn" href="${esc(wa)}" target="_blank" rel="noopener">WhatsApp</a><a class="crm-btn" href="tel:${esc(l.phone)}">Appeler</a>` : ""}
      </div>
      <dl class="crm-dl">
        ${row("Fonction", l.role)}${row("Email", l.email)}${row("Téléphone", l.phone)}${row("Préférence", L.contact_pref)}
        ${row("Secteur", L.sector)}${row("Taille", L.size)}${row("Clients", L.target)}${row("Besoins", L.needs)}${row("Objectifs", L.goals)}
        ${row("Situation digitale", L.digital)}${row("Échéance", L.timeline)}${row("Message", l.message)}
        ${row("Provenance", l.source || "Direct")}${row("Campagne", [l.utm_source, l.utm_medium, l.utm_campaign, l.utm_term, l.utm_content].filter(Boolean).join(" / "))}
        ${row("Page d'arrivée", l.landing)}${row("Site d'origine", l.referrer)}${row("Envoyée depuis", l.page)}
      </dl>
      ${d.diag ? `<div class="crm-box"><h3>Diagnostic : ${d.diag.score}/100 — ${esc(d.diag.level)}</h3>
        <div class="crm-bars">${d.diag.dims.map(x => `<div><span>${esc(x.label)}</span><i style="--v:${x.score}%"></i><b>${x.score}</b></div>`).join("")}</div>
        <p class="crm-note">Axes prioritaires : ${esc(d.diag.priorities.join(", "))}</p></div>` : ""}
      <div class="crm-box crm-form">
        <label class="adm-field"><span>Statut</span><select id="ldStatus">${Object.entries(d.statuses).map(([k, v]) => `<option value="${esc(k)}"${k === l.status ? " selected" : ""}>${esc(v)}</option>`).join("")}</select></label>
        <label class="adm-field"><span>Notes de suivi (privées)</span><textarea id="ldNotes" rows="5">${esc(l.notes)}</textarea></label>
        <div style="display:flex;gap:8px;justify-content:space-between;flex-wrap:wrap">
          <button class="crm-btn primary" type="button" id="ldSave">Enregistrer</button>
          <button class="crm-btn danger" type="button" id="ldDel">Supprimer définitivement</button>
        </div>
      </div>
      <h3 style="font-size:.95rem">Historique</h3>
      <ul class="crm-log">${d.log.map(x => `<li>${esc(dt(x.at))} — ${esc(x.detail || x.action)}</li>`).join("") || "<li>—</li>"}</ul>`;
    dr.querySelector(".crm-close").addEventListener("click", close);
    dr.querySelector("#ldSave").addEventListener("click", async () => {
      try {
        await post("lead_update", { id, status: dr.querySelector("#ldStatus").value, notes: dr.querySelector("#ldNotes").value });
        toast("Demande mise à jour ✓"); close(); onChange();
        refreshBadge();
      } catch (e) { toast(e.message, true); }
    });
    dr.querySelector("#ldDel").addEventListener("click", async () => {
      if (!confirm("Supprimer définitivement cette demande et son historique ? (Le diagnostic lié redevient anonyme.)")) return;
      try { await post("lead_delete", { id }); toast("Demande supprimée"); close(); onChange(); refreshBadge(); } catch (e) { toast(e.message, true); }
    });
  }
  async function refreshBadge() {
    try { const o = await get("site_overview"); const b = document.getElementById("leadsBadge"); b.textContent = o.leads_new; b.hidden = !o.leads_new; } catch (e) {}
  }

  /* --------------------------------------------------------------- diagnostics */
  async function renderDiag(box) {
    box.innerHTML = `<p class="crm-note">Chargement…</p>`;
    let d;
    try { d = await get("diagnostics"); } catch (e) { fail(box, e); return; }
    const list = obj => Object.entries(obj).map(([k, v]) => `<div><span>${esc(k)}</span><i style="--v:${d.count ? Math.round(v / d.count * 100) : 0}%"></i><b>${v}</b></div>`).join("") || `<p class="crm-note">—</p>`;
    box.innerHTML = `
      <div class="crm-kpis">
        <div class="crm-kpi"><b>${d.count}</b><span>diagnostics enregistrés</span></div>
        <div class="crm-kpi"><b>${d.avg}/100</b><span>score indicatif moyen</span></div>
        <div class="crm-kpi"><b>${d.with_lead}</b><span>suivis d'une demande d'analyse</span></div>
      </div>
      <p class="crm-note">Diagnostics anonymes (sauf quand la personne demande ensuite une analyse) ; supprimés automatiquement au bout de deux ans.</p>
      <div class="crm-grid2">
        <div class="crm-box"><h3>Moyenne par dimension</h3><div class="crm-bars">${d.dims.map(x => `<div><span>${esc(x.label)}</span><i style="--v:${x.avg}%"></i><b>${x.avg}</b></div>`).join("")}</div></div>
        <div class="crm-box"><h3>Niveaux</h3><div class="crm-bars">${list(d.by_level)}</div></div>
        <div class="crm-box"><h3>Secteurs</h3><div class="crm-bars">${list(d.by_sector)}</div></div>
        <div class="crm-box"><h3>Provenance</h3><div class="crm-bars">${list(d.by_source)}</div></div>
      </div>
      <div class="crm-box"><h3>Derniers diagnostics</h3>
        <table class="crm-table"><thead><tr><th>Date</th><th>Score</th><th>Secteur</th><th>Provenance</th><th>Demande</th></tr></thead><tbody>
        ${d.recent.map(r => `<tr><td>${esc(dt(r.created))}</td><td>${r.score}/100</td><td>${esc(r.sector || "—")}</td><td>${esc(r.source || "Direct")}</td><td>${r.lead ? "Oui" : "—"}</td></tr>`).join("") || `<tr><td colspan="5">Aucun diagnostic pour l'instant.</td></tr>`}
        </tbody></table></div>`;
  }

  /* ------------------------------------------------------------------ articles */
  let cats = {};
  async function renderPosts(box) {
    box.innerHTML = `<p class="crm-note">Chargement…</p>`;
    let d;
    try { d = await get("posts"); } catch (e) { fail(box, e); return; }
    cats = d.categories;
    box.innerHTML = `<div class="crm-bar"><button class="crm-btn primary" type="button" id="pNew">Nouvel article</button>
      <span class="crm-note">Un article publié a sa propre adresse (/insights/…), entre dans le plan du site et dans les données structurées.</span></div>
      ${d.posts.length ? `<table class="crm-table"><thead><tr><th>Titre</th><th>Catégorie</th><th>Statut</th><th>Date</th></tr></thead><tbody>${d.posts.map(p => `
        <tr data-id="${p.id}"><td><b>${esc(p.title)}</b><br><small>/insights/${esc(p.slug)}</small></td><td>${esc(cats[p.category] || "—")}</td>
        <td><span class="pill ${p.status === "published" ? "won" : ""}">${p.status === "published" ? "Publié" : "Brouillon"}</span></td><td>${esc(day(p.published || p.updated))}</td></tr>`).join("")}</tbody></table>`
        : `<p class="crm-note">Aucun article.</p>`}`;
    box.querySelector("#pNew").addEventListener("click", () => editPost(box, null));
    box.querySelector("tbody")?.addEventListener("click", e => { const tr = e.target.closest("tr[data-id]"); if (tr) editPost(box, +tr.dataset.id); });
  }
  async function editPost(box, id) {
    let p = { id: 0, title: "", slug: "", category: "", excerpt: "", body: "", cover: "", cover_alt: "", status: "draft", published_date: "" };
    let link = "";
    if (id) {
      try { const d = await get("post", { id }); p = d.post; link = d.url; } catch (e) { toast(e.message, true); return; }
    }
    box.innerHTML = `<div class="crm-bar"><button class="crm-btn" type="button" id="pBack">← Tous les articles</button>${link && p.status === "published" ? `<a class="crm-btn" href="${esc(link)}" target="_blank" rel="noopener">Voir en ligne ↗</a>` : ""}</div>
      <form class="crm-form crm-box" id="pForm" novalidate>
        <label class="adm-field" data-f="title"><span>Titre (H1 de la page)</span><input type="text" name="title" maxlength="160" value="${esc(p.title)}" required></label>
        <div class="crm-grid2">
          <label class="adm-field" data-f="slug"><span>Adresse (/insights/…)</span><input type="text" name="slug" maxlength="90" value="${esc(p.slug)}" placeholder="laisser vide : créée depuis le titre"></label>
          <label class="adm-field"><span>Catégorie</span><select name="category"><option value="">—</option>${Object.entries(cats).map(([k, v]) => `<option value="${esc(k)}"${k === p.category ? " selected" : ""}>${esc(v)}</option>`).join("")}</select></label>
        </div>
        <label class="adm-field"><span>Résumé (description pour Google et les partages, 300 caractères max.)</span><textarea name="excerpt" maxlength="300" rows="2">${esc(p.excerpt)}</textarea></label>
        <label class="adm-field" data-f="body"><span>Texte</span><textarea class="md" name="body">${esc(p.body)}</textarea>
          <p class="hint">Mise en forme : « ## Intertitre », « ### Sous-titre », **gras**, *italique*, [lien](https://…), listes avec « - » ou « 1. », citation avec « > ». Ne citez que des chiffres vérifiables, avec leur source.</p></label>
        <div class="crm-grid2">
          <div class="adm-field"><span>Image de couverture (facultative)</span><div class="adm-image"><img id="pCoverImg" alt="" ${p.cover ? `src="..${esc(p.cover)}"` : "hidden"}><input type="file" accept="image/*" id="pCoverFile"><input type="hidden" name="cover" value="${esc(p.cover)}"><button type="button" class="crm-btn" id="pCoverDel"${p.cover ? "" : " hidden"}>Retirer l'image</button></div></div>
          <label class="adm-field" data-f="cover_alt"><span>Description de l'image (texte alternatif)</span><input type="text" name="cover_alt" maxlength="200" value="${esc(p.cover_alt)}"></label>
        </div>
        <div class="crm-grid2">
          <label class="adm-field"><span>Statut</span><select name="status"><option value="draft"${p.status !== "published" ? " selected" : ""}>Brouillon (invisible)</option><option value="published"${p.status === "published" ? " selected" : ""}>Publié</option></select></label>
          <label class="adm-field"><span>Date de publication</span><input type="date" name="published" value="${esc(p.published_date || "")}"><p class="hint">Vide : la date du jour à la publication.</p></label>
        </div>
        <div style="display:flex;gap:8px;justify-content:space-between;flex-wrap:wrap">
          <button class="crm-btn primary" type="submit">Enregistrer l'article</button>
          ${id ? `<button class="crm-btn danger" type="button" id="pDel">Supprimer l'article</button>` : ""}
        </div>
      </form>`;
    const f = box.querySelector("#pForm");
    box.querySelector("#pBack").addEventListener("click", () => renderPosts(box));
    box.querySelector("#pCoverFile").addEventListener("change", e => {
      const file = e.target.files[0];
      if (file) uploadFile(file, url => { f.cover.value = url; const img = box.querySelector("#pCoverImg"); img.src = "../" + url; img.hidden = false; box.querySelector("#pCoverDel").hidden = false; });
    });
    box.querySelector("#pCoverDel").addEventListener("click", e => { f.cover.value = ""; box.querySelector("#pCoverImg").hidden = true; e.target.hidden = true; });
    f.addEventListener("submit", async e => {
      e.preventDefault();
      f.querySelectorAll(".f-bad").forEach(x => x.classList.remove("f-bad"));
      const data = Object.fromEntries(new FormData(f));
      try {
        const d = await post("post_save", { id: id || 0, ...data });
        toast(d.post.status === "published" ? "Article publié ✓" : "Brouillon enregistré ✓");
        editPost(box, d.post.id);
      } catch (err) {
        Object.keys(err.errors || {}).forEach(k => f.querySelector(`[data-f="${k}"]`)?.classList.add("f-bad"));
        toast(err.message, true);
      }
    });
    box.querySelector("#pDel")?.addEventListener("click", async () => {
      if (!confirm("Supprimer définitivement cet article ?")) return;
      try { await post("post_delete", { id }); toast("Article supprimé"); renderPosts(box); } catch (e) { toast(e.message, true); }
    });
  }

  /* ------------------------------------------------------------------ réglages */
  const FIELDS = [
    ["Contact", [
      ["whatsapp", "Numéro WhatsApp", "Bouton flottant, pages contact et secteurs. Format algérien (05…, 06…, 07…) ou international."],
      ["notify_email", "Email des alertes de nouvelles demandes", "Vide : l'email de contact de l'onglet « Contact »."],
      ["booking_url", "Lien de prise de rendez-vous (facultatif)", "Calendly, Google Agenda… (https://). Vide : le bouton « Réserver un appel » est masqué."],
    ]],
    ["Mesure d'audience et publicité (chargées seulement après accord du visiteur)", [
      ["gtm_id", "Google Tag Manager", "GTM-XXXXXXX. Si renseigné, configurez GA4 dans GTM (le champ GA4 ci-dessous est alors ignoré)."],
      ["ga4_id", "Google Analytics 4", "G-XXXXXXXXXX (sans GTM)."],
      ["meta_pixel_id", "Meta Pixel", "Identifiant numérique du Pixel."],
      ["meta_test_code", "Code de test de l'API Conversions (facultatif)", "TEST12345 : visible dans « Tester les événements » du Gestionnaire d'événements. À vider ensuite."],
      ["gsc_verification", "Google Search Console : code de validation", "Valeur « content » de la balise meta proposée par Search Console."],
    ]],
  ];
  async function renderSettings(box) {
    box.innerHTML = `<p class="crm-note">Chargement…</p>`;
    let d;
    try { d = await get("settings"); } catch (e) { fail(box, e); return; }
    box.innerHTML = `<form class="crm-form" id="sForm" novalidate>
      ${FIELDS.map(([h, list]) => `<div class="crm-box"><h3>${esc(h)}</h3>${list.map(([k, label, hint]) => `
        <label class="adm-field" data-f="${k}"><span>${esc(label)}</span><input type="text" name="${k}" value="${esc(d.values[k] || "")}" autocomplete="off"><p class="hint">${esc(hint)}</p></label>`).join("")}</div>`).join("")}
      <div class="crm-box"><h3>API Conversions de Meta (serveur)</h3>
        <p class="crm-note">${d.capi_token ? "Jeton présent sur le serveur ✓" : "Aucun jeton."} Le jeton n'est jamais saisi ici ni stocké dans la base : déposez-le dans le fichier <code>meta-token.txt</code> du dossier des données (${esc(d.data_dir)}), lisible par PHP seulement. Les événements serveur (demande, diagnostic terminé) ne partent qu'avec l'accord publicité du visiteur, sans nom, email ni téléphone.</p></div>
      <button class="crm-btn primary" type="submit">Enregistrer les réglages</button>
    </form>`;
    const f = box.querySelector("#sForm");
    f.addEventListener("submit", async e => {
      e.preventDefault();
      f.querySelectorAll(".f-bad").forEach(x => x.classList.remove("f-bad"));
      try { await post("settings_save", { values: Object.fromEntries(new FormData(f)) }); toast("Réglages enregistrés ✓"); renderSettings(box); }
      catch (err) { Object.keys(err.errors || {}).forEach(k => f.querySelector(`[data-f="${k}"]`)?.classList.add("f-bad")); toast(err.message, true); }
    });
  }

  // Traductions des pages /en et /ar : le français sert de clé ; une case vidée reprend la traduction livrée.
  async function renderI18n(box) {
    box.innerHTML = `<p class="crm-note">Chargement…</p>`;
    let d;
    try { d = await get("i18n"); } catch (e) { fail(box, e); return; }
    box.innerHTML = `<div class="crm-box"><p class="crm-note">Pages traduites : ${d.pages.map(p => `<a href="/en${p === "/" ? "" : p}" target="_blank" rel="noopener">EN ${esc(p)}</a> · <a href="/ar${p === "/" ? "" : p}" target="_blank" rel="noopener">AR ${esc(p)}</a>`).join(" · ")}. Les autres pages restent en français. Une case vidée reprend la traduction d'origine ; en bleu : texte déjà modifié.</p></div>
      <div class="crm-bar"><input type="search" id="i18nQ" placeholder="Rechercher un texte (français, anglais ou arabe)…"><button class="crm-btn primary" id="i18nSave" type="button">Enregistrer les traductions</button></div>
      <div id="i18nList">${d.rows.map((r, i) => `<div class="i18n-row" data-i="${i}"><p>${esc(r.fr)}</p>
        <textarea data-l="en" aria-label="Anglais"${r.en_edited ? ' class="edited"' : ""}>${esc(r.en || "")}</textarea>
        <textarea data-l="ar" dir="rtl" lang="ar" aria-label="Arabe"${r.ar_edited ? ' class="edited"' : ""}>${esc(r.ar || "")}</textarea></div>`).join("")}</div>`;
    const changed = { en: {}, ar: {} };
    box.querySelector("#i18nList").addEventListener("input", e => {
      const t = e.target.closest("textarea"); if (!t) return;
      changed[t.dataset.l][d.rows[t.closest(".i18n-row").dataset.i].fr] = t.value;
    });
    box.querySelector("#i18nQ").addEventListener("input", e => {
      const q = e.target.value.trim().toLowerCase();
      box.querySelectorAll(".i18n-row").forEach(row => { const r = d.rows[row.dataset.i]; row.hidden = !!q && ![r.fr, r.en, r.ar].join(" ").toLowerCase().includes(q); });
    });
    box.querySelector("#i18nSave").addEventListener("click", async () => {
      if (!Object.keys(changed.en).length && !Object.keys(changed.ar).length) { toast("Aucune modification."); return; }
      try { await post("i18n_save", changed); toast("Traductions enregistrées ✓"); renderI18n(box); }
      catch (err) { toast(err.message, true); }
    });
  }
})();
