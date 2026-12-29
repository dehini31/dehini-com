/* ELBAHI FERTI — espace professionnel : connexion, inscription, mot de passe oublié,
   puis tableau de bord (adresser un patient, suivre ses demandes, profil). */
(() => {
  "use strict";
  const node = document.getElementById("ef-data");
  const data = node ? JSON.parse(node.textContent || "{}") : {};
  const lang = data.lang === "ar" ? "ar" : "fr";
  const L = (fr, ar) => (lang === "ar" ? ar : fr);
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* Outils minimaux quand shared.js n'est pas chargé (pages de connexion). */
  const EF = window.EF || (() => {
    let csrf = data.csrf || "";
    async function api(action, body, opts = {}) {
      const url = (data.api || "api.php") + "?action=" + encodeURIComponent(action) + (opts.query ? "&" + opts.query : "");
      const init = { method: body === undefined ? "GET" : "POST", credentials: "same-origin", headers: {} };
      if (body !== undefined) { init.headers["Content-Type"] = "application/json"; init.body = JSON.stringify(body); if (csrf) init.headers["X-CSRF"] = csrf; }
      let res, json = {};
      try { res = await fetch(url, init); } catch (e) { return { status: 0, error: L("Connexion impossible. Réessayez.", "تعذّر الاتصال. أعيدوا المحاولة.") }; }
      try { json = await res.json(); } catch (e) { json = { error: L("Réponse inattendue du serveur.", "استجابة غير متوقعة من الخادم.") }; }
      json.status = res.status;
      return json;
    }
    function values(form) {
      const out = {};
      $$("input, select, textarea", form).forEach(el => {
        if (!el.name || el.name === "analyses") return;
        if (el.type === "checkbox") out[el.name] = el.checked;
        else if (el.type === "radio") { if (el.checked) out[el.name] = el.value; }
        else out[el.name] = el.value.trim();
      });
      return out;
    }
    function clearErrors(form) {
      $$("[data-err]", form).forEach(p => { p.textContent = ""; });
      $$("[aria-invalid]", form).forEach(el => el.removeAttribute("aria-invalid"));
      const m = $(".form-msg", form); if (m) { m.textContent = ""; m.className = "form-msg"; }
    }
    function showErrors(form, errors) {
      let first = null;
      Object.entries(errors || {}).forEach(([k, msg]) => {
        const p = $(`[data-err="${k}"]`, form); if (p) p.textContent = msg;
        const el = form.querySelector(`[name="${k}"]`); if (el) { el.setAttribute("aria-invalid", "true"); if (!first) first = el; }
      });
      if (first) first.focus();
    }
    function formMsg(form, text, kind = "error") { const m = $(".form-msg", form); if (m) { m.textContent = text || ""; m.className = "form-msg " + kind; } }
    function busy(btn, on) { if (btn) { btn.disabled = on; btn.classList.toggle("is-busy", on); } }
    function bindEyes(root = document) {
      $$(".pass-wrap .eye", root).forEach(b => b.addEventListener("click", () => {
        const i = b.parentElement.querySelector("input"); i.type = i.type === "password" ? "text" : "password"; b.setAttribute("aria-pressed", i.type === "text");
      }));
    }
    return { api, values, clearErrors, showErrors, formMsg, busy, bindEyes, setCsrf: t => { csrf = t || ""; } };
  })();
  EF.bindEyes();
  const submitBtn = form => $("button[type=submit]", form);

  /* ======================================================= connexion / inscription */
  if (data.state === "auth" && !data.mirror) {
    const login = $("#loginForm"), register = $("#registerForm"), forgot = $("#forgotForm"), regDone = $("#regDone");
    const tabs = { login: $("#tab-login"), register: $("#tab-register") };
    function show(which) {
      [login, register, forgot, regDone].forEach(f => { if (f) f.hidden = true; });
      const target = which === "register" ? register : which === "forgot" ? forgot : which === "done" ? regDone : login;
      target.hidden = false;
      tabs.login.setAttribute("aria-selected", which !== "register");
      tabs.register.setAttribute("aria-selected", which === "register");
      const first = $("input:not([type=hidden]):not([tabindex='-1'])", target);
      if (first && which !== "done") first.focus({ preventScroll: true });
    }
    tabs.login.addEventListener("click", () => show("login"));
    tabs.register.addEventListener("click", () => show("register"));
    $$("[data-show]").forEach(b => b.addEventListener("click", () => show(b.dataset.show === "forgotForm" ? "forgot" : "login")));
    if (location.hash === "#register" || location.hash === "#inscription") show("register");
    if (location.hash === "#forgot") show("forgot");

    // Clinique : pas de spécialité obligatoire, libellé du nom adapté.
    const nameLabel = $("label[for=g-name]");
    function kindChanged() {
      const k = ($("input[name=kind]:checked", register) || {}).value || "medecin";
      nameLabel.textContent = nameLabel.getAttribute("data-l-" + k) || nameLabel.textContent;
      $("#g-spec").closest(".field").classList.toggle("muted", k === "clinique");
    }
    $$("input[name=kind]", register).forEach(r => r.addEventListener("change", kindChanged));
    kindChanged();

    login.addEventListener("submit", async e => {
      e.preventDefault();
      EF.clearErrors(login);
      const v = EF.values(login);
      if (!v.email || !v.password) { EF.formMsg(login, L("Indiquez votre e-mail et votre mot de passe.", "أدخلوا البريد الإلكتروني وكلمة المرور.")); return; }
      EF.busy(submitBtn(login), true);
      const r = await EF.api("pro_login", v);
      EF.busy(submitBtn(login), false);
      if (r.ok) { location.replace(data.self || location.pathname); return; }
      EF.formMsg(login, r.error, r.code === "pending" ? "warn" : "error");
    });
    register.addEventListener("submit", async e => {
      e.preventDefault();
      EF.clearErrors(register);
      const v = EF.values(register);
      if (!v.accept) { EF.showErrors(register, { accept: L("Acceptez les conditions pour continuer.", "وافقوا على الشروط للمتابعة.") }); return; }
      EF.busy(submitBtn(register), true);
      const r = await EF.api("pro_register", v);
      EF.busy(submitBtn(register), false);
      if (r.ok) { show("done"); regDone.focus(); return; }
      if (r.errors) EF.showErrors(register, r.errors);
      else EF.formMsg(register, r.error);
    });
    forgot.addEventListener("submit", async e => {
      e.preventDefault();
      EF.clearErrors(forgot);
      const v = EF.values(forgot);
      if (!v.email) return;
      EF.busy(submitBtn(forgot), true);
      const r = await EF.api("pro_forgot", v);
      EF.busy(submitBtn(forgot), false);
      if (r.ok) EF.formMsg(forgot, L("Si un compte existe avec cet e-mail, un lien vient d'être envoyé (pensez aux spams).", "إذا كان هناك حساب بهذا البريد، فقد أُرسل الرابط للتو (تحقّقوا من الرسائل غير المرغوب فيها)."), "ok");
      else EF.formMsg(forgot, r.error);
    });
    return;
  }

  /* ================================================================ nouveau mot de passe */
  if (data.state === "reset") {
    const f = $("#resetForm");
    if (!f) return;
    f.addEventListener("submit", async e => {
      e.preventDefault();
      EF.clearErrors(f);
      const v = EF.values(f);
      EF.busy(submitBtn(f), true);
      const r = await EF.api("pro_reset", { token: data.reset, password: v.password });
      EF.busy(submitBtn(f), false);
      if (r.ok) {
        f.innerHTML = `<p class="form-msg ok">${r.status === "pending"
          ? L("Mot de passe enregistré. Votre compte attend encore la validation du laboratoire.", "تم حفظ كلمة المرور. حسابكم ما زال في انتظار تفعيل المختبر.")
          : L("Mot de passe enregistré. Vous pouvez vous connecter.", "تم حفظ كلمة المرور. يمكنكم تسجيل الدخول.")}</p><a class="btn btn-navy" href="${data.self}">${L("Se connecter", "تسجيل الدخول")}</a>`;
        return;
      }
      EF.formMsg(f, r.error);
    });
    return;
  }

  if (data.state !== "dash" || !window.EF) return;

  /* ===================================================================== tableau de bord */
  const STATUS = {
    new: ["Nouvelle", "جديد"], confirmed: ["Confirmé", "مؤكَّد"], done: ["Réalisé", "تمّ"],
    cancelled: ["Annulé", "ملغى"], no_show: ["Absent", "لم يحضر"]
  };
  const statusLabel = s => (STATUS[s] ? STATUS[s][lang === "ar" ? 1 : 0] : s);
  const esc = EF.esc;
  const dash = $("#dash");
  const panels = $$("[data-panel]", dash), tabBtns = $$("[data-tab]", dash);
  let appts = null;
  const me = data.pro || {};
  const doctor = () => (me.kind === "medecin" ? L("Dr ", "د. ") : "") + (me.name || "");

  function tab(name, push = true) {
    if (!["new", "list", "profile"].includes(name)) name = "new";
    panels.forEach(p => { p.hidden = p.dataset.panel !== name; });
    tabBtns.forEach(b => b.setAttribute("aria-selected", b.dataset.tab === name));
    if (push) history.replaceState(null, "", "#" + name);
    if (name === "list") loadList();
  }
  tabBtns.forEach(b => b.addEventListener("click", () => tab(b.dataset.tab)));

  async function guard(r) {
    if (r.status === 401 || (r.status === 403 && r.login)) {
      alert(L("Votre session a expiré : reconnectez-vous.", "انتهت جلستكم: أعيدوا تسجيل الدخول."));
      location.replace(data.self);
      return false;
    }
    return true;
  }

  /* ---------------------------------------------------- adresser un patient */
  const form = $("#proForm"), sheet = $("[data-sheet]", form), grid = $(".rdv-grid", dash), done = $("#proDone");
  const EMPTY = L("Cochez les analyses pour afficher les consignes.", "حدّدوا التحاليل لعرض التعليمات.");
  function refresh() {
    const keys = EF.selected(sheet);
    $("#tipsWrap", dash).innerHTML = EF.tipsHtml(keys, EMPTY);
    $("#count", dash).textContent = EF.count(keys);
  }
  EF.bindSheet(sheet, refresh);
  refresh();
  let last = null;
  form.addEventListener("submit", async e => {
    e.preventDefault();
    EF.clearErrors(form);
    const f = Object.assign(EF.values(form), { analyses: EF.selected(sheet), lang });
    const err = {};
    if (!f.analyses.length) err.analyses = L("Cochez au moins une analyse.", "حدّدوا تحليلًا واحدًا على الأقل.");
    if ((f.name || "").length < 2) err.name = L("Nom du patient requis.", "اسم المريض مطلوب.");
    if (!EF.phone(f.phone)) err.phone = L("Numéro invalide.", "رقم غير صالح.");
    if (!f.consent) err.consent = L("Confirmez que le patient est informé.", "أكّدوا أن المريض على علم.");
    if (Object.keys(err).length) { EF.showErrors(form, err); return; }
    EF.busy(submitBtn(form), true);
    const r = await EF.api("pro_create", f);
    EF.busy(submitBtn(form), false);
    if (!(await guard(r))) return;
    if (r.errors) { EF.showErrors(form, r.errors); return; }
    if (!r.ok) { EF.formMsg(form, r.error); return; }
    last = { f, ref: r.appointment.ref };
    $("#doneRef", dash).textContent = r.appointment.ref;
    $("#donePatient", dash).href = EF.waUrl(EF.phoneIntl(f.phone), EF.waPatient(f, r.appointment.ref, doctor(), (data.address || {})[lang]));
    grid.classList.add("is-done");
    done.hidden = false;
    done.focus({ preventScroll: true });
    done.scrollIntoView({ behavior: reduce ? "auto" : "smooth", block: "start" });
    appts = null;
  });
  $("#doneNew", dash).addEventListener("click", () => {
    form.reset();
    sheet.classList.remove("bh-on");
    EF.clearErrors(form);
    refresh();
    done.hidden = true;
    grid.classList.remove("is-done");
    $("#p-name").focus();
  });

  /* ------------------------------------------------------------ mes demandes */
  const list = $("#apptList"), q = $("#q"), fStatus = $("#fStatus");
  async function loadList(force) {
    if (appts && !force) { renderList(); return; }
    list.innerHTML = `<p class="loading">${esc(L("Chargement…", "جارٍ التحميل…"))}</p>`;
    const r = await EF.api("pro_appts");
    if (!(await guard(r))) return;
    if (!r.appointments) { list.innerHTML = `<p class="form-msg error">${esc(r.error || "")}</p>`; return; }
    appts = r.appointments;
    const open = appts.filter(a => a.status === "new" || a.status === "confirmed").length;
    $("#listCount").textContent = open ? open : "";
    renderList();
  }
  function when(a) {
    if (a.slot_at) return `<span class="slot">${EF.svg("calendar-check")}${esc(slotText(a.slot_at))}</span>`;
    if (a.pref_date) return `<span class="pref">${EF.svg("calendar")}${esc(L("Souhaité : ", "مفضّل: ") + EF.dateText(a.pref_date) + (a.pref_slot ? " · " + EF.slot(a.pref_slot) : ""))}</span>`;
    return "";
  }
  function slotText(s) {
    const [d, h] = String(s).split(" ");
    return EF.dateText(d) + (h ? (lang === "ar" ? " على " : " à ") + h : "");
  }
  function renderList() {
    const term = (q.value || "").trim().toLowerCase(), st = fStatus.value;
    const rows = appts.filter(a => (!st || a.status === st) && (!term || (a.name + " " + a.ref + " " + a.phone).toLowerCase().includes(term)));
    if (!appts.length) { list.innerHTML = `<div class="empty">${EF.svg("users")}<p>${esc(L("Aucune demande pour le moment. Adressez votre premier patient depuis l'onglet « Adresser un patient ».", "لا توجد طلبات حاليًا. وجّهوا مريضكم الأول من تبويب « توجيه مريض »."))}</p></div>`; return; }
    if (!rows.length) { list.innerHTML = `<p class="loading">${esc(L("Aucun résultat.", "لا توجد نتائج."))}</p>`; return; }
    list.innerHTML = rows.map(a => `
      <button class="appt" type="button" data-id="${a.id}">
        <span class="appt-top"><b>${esc(a.name)}</b><span class="st st-${esc(a.status)}">${esc(statusLabel(a.status))}</span></span>
        <span class="appt-an">${esc(EF.lines(a.analyses).join(" · "))}</span>
        <span class="appt-meta"><span dir="ltr">${esc(a.ref)}</span><span dir="ltr">${esc(a.phone)}</span>${a.urgent ? `<span class="urg">${esc(L("Urgent", "مستعجل"))}</span>` : ""}${when(a)}</span>
      </button>`).join("");
  }
  q.addEventListener("input", () => appts && renderList());
  fStatus.addEventListener("change", () => appts && renderList());
  list.addEventListener("click", e => { const b = e.target.closest("[data-id]"); if (b) openAppt(+b.dataset.id); });

  const modal = $("#apptModal"), body = $("#apptModalBody");
  $$("[data-close]", modal).forEach(b => b.addEventListener("click", () => modal.close()));
  modal.addEventListener("click", e => { if (e.target === modal) modal.close(); });
  async function openAppt(id) {
    body.innerHTML = `<p class="loading">${esc(L("Chargement…", "جارٍ التحميل…"))}</p>`;
    if (modal.showModal) modal.showModal(); else modal.setAttribute("open", "");
    const r = await EF.api("pro_appt", undefined, { query: "id=" + id });
    if (!(await guard(r))) return;
    if (!r.appointment) { body.innerHTML = `<p class="form-msg error">${esc(r.error || "")}</p>`; return; }
    const a = r.appointment;
    const hist = (r.history || []).map(h => {
      const t = new Date(h.at * 1000).toLocaleString(lang === "ar" ? "ar-DZ" : "fr-FR", { dateStyle: "medium", timeStyle: "short" });
      const what = h.action === "created" ? L("Demande envoyée", "تم إرسال الطلب")
        : h.action === "status" ? L("Statut : ", "الحالة: ") + statusLabel(h.detail)
        : h.action === "slot" ? (h.detail ? L("Rendez-vous fixé : ", "تم تحديد الموعد: ") + slotText(h.detail) : L("Rendez-vous retiré", "أُلغي تحديد الموعد")) : h.action;
      return `<li><time>${esc(t)}</time><span>${esc(what)}</span></li>`;
    }).join("");
    const f = { name: a.name, phone: a.phone, analyses: a.analyses };
    body.innerHTML = `
      <p class="kicker"><span class="sig"></span><span dir="ltr">${esc(a.ref)}</span></p>
      <h2 id="apptModalTitle" class="h3">${esc(a.name)} <span class="st st-${esc(a.status)}">${esc(statusLabel(a.status))}</span></h2>
      <dl class="kv">
        <dt>${esc(L("Téléphone", "الهاتف"))}</dt><dd dir="ltr">${esc(a.phone)}</dd>
        ${a.who ? `<dt>${esc(L("Pour", "لـ"))}</dt><dd>${esc(EF.who(a.who))}</dd>` : ""}
        <dt>${esc(L("Analyses", "التحاليل"))}</dt><dd>${EF.lines(a.analyses).map(esc).join("<br>")}</dd>
        ${a.slot_at ? `<dt>${esc(L("Rendez-vous", "الموعد"))}</dt><dd><b>${esc(slotText(a.slot_at))}</b></dd>` : ""}
        ${a.pref_date ? `<dt>${esc(L("Date souhaitée", "التاريخ المفضّل"))}</dt><dd>${esc(EF.dateText(a.pref_date) + (a.pref_slot ? " · " + EF.slot(a.pref_slot) : ""))}</dd>` : ""}
        ${a.message ? `<dt>${esc(L("Votre note", "ملاحظتكم"))}</dt><dd>${esc(a.message)}</dd>` : ""}
      </dl>
      <h3 class="h4">${esc(L("Suivi", "المتابعة"))}</h3>
      <ol class="hist">${hist}</ol>
      <div class="done-btns">
        <a class="btn btn-wa btn-sm" href="${esc(EF.waUrl(a.phone_intl, EF.waPatient(f, a.ref, doctor(), (data.address || {})[lang])))}" target="_blank" rel="noopener">${EF.svg("whatsapp")}<span>${esc(L("Consignes au patient", "التعليمات للمريض"))}</span></a>
        <a class="btn btn-line btn-sm" href="${esc(EF.waUrl(data.wa, L("Bonjour ELBAHI FERTI, au sujet de la demande ", "السلام عليكم ELBAHI FERTI، بخصوص الطلب ") + a.ref + " (" + a.name + ") :"))}" target="_blank" rel="noopener">${EF.svg("whatsapp")}<span>${esc(L("Écrire au laboratoire", "مراسلة المختبر"))}</span></a>
      </div>`;
  }

  /* ------------------------------------------------------------------ profil */
  const pf = $("#profileForm"), pw = $("#passForm");
  pf.addEventListener("submit", async e => {
    e.preventDefault();
    EF.clearErrors(pf);
    EF.busy(submitBtn(pf), true);
    const r = await EF.api("pro_profile", EF.values(pf));
    EF.busy(submitBtn(pf), false);
    if (!(await guard(r))) return;
    if (r.errors) { EF.showErrors(pf, r.errors); return; }
    if (r.ok) { Object.assign(me, r.pro); EF.formMsg(pf, L("Profil enregistré.", "تم حفظ الملف."), "ok"); }
    else EF.formMsg(pf, r.error);
  });
  pw.addEventListener("submit", async e => {
    e.preventDefault();
    EF.clearErrors(pw);
    EF.busy(submitBtn(pw), true);
    const r = await EF.api("pro_password", EF.values(pw));
    EF.busy(submitBtn(pw), false);
    if (!(await guard(r))) return;
    if (r.ok) { EF.setCsrf(r.csrf); pw.reset(); EF.formMsg(pw, L("Mot de passe changé.", "تم تغيير كلمة المرور."), "ok"); }
    else EF.formMsg(pw, r.error);
  });

  $("#logout").addEventListener("click", async () => {
    await EF.api("pro_logout", {});
    location.replace(data.self);
  });

  tab((location.hash || "#new").slice(1), false);
  if (location.hash !== "#list") loadList();
})();
