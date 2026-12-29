/* ELBAHI FERTI — page « Rendez-vous » : analyses cochées → consignes, aperçu WhatsApp,
   envoi en ligne ou par WhatsApp (la demande est enregistrée, puis WhatsApp s'ouvre avec le message). */
(() => {
  "use strict";
  const EF = window.EF;
  if (!EF) return;
  const { $, $$, L, data } = EF;
  const form = $("#rdvForm");
  if (!form) return;
  const sheet = $("[data-sheet]", form), grid = $(".rdv-grid"), done = $("#rdvDone");
  const preview = $("#waPreview"), countEl = $("#count");
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const EMPTY = L("Cochez au moins une analyse pour afficher vos consignes de préparation.", "حدّدوا تحليلًا واحدًا على الأقل لعرض تعليمات التحضير.");

  function fields() {
    return Object.assign(EF.values(form), { analyses: EF.selected(sheet), lang: EF.lang });
  }
  function bubble(text) {
    // *gras* WhatsApp → <b> dans l'aperçu
    return EF.esc(text).replace(/\*([^*\n]+)\*/g, "<b>$1</b>").replace(/\n/g, "<br>");
  }
  function refresh(bump) {
    const f = fields();
    $("#tipsWrap").innerHTML = EF.tipsHtml(f.analyses, EMPTY);
    if (preview) preview.innerHTML = bubble(EF.waRequest(f));
    if (countEl) {
      countEl.textContent = EF.count(f.analyses);
      if (bump && !reduce) { countEl.classList.remove("bump"); void countEl.offsetWidth; countEl.classList.add("bump"); }
    }
  }
  EF.bindSheet(sheet, () => refresh(true));
  form.addEventListener("input", e => { if (e.target.name !== "analyses") refresh(false); });
  form.addEventListener("change", e => { if (e.target.name !== "analyses") refresh(false); });
  refresh(false);

  /** Vérifications avant envoi (les mêmes règles sont appliquées par le serveur). */
  function check(f) {
    const err = {};
    if (!f.analyses.length) err.analyses = L("Cochez au moins une analyse (ou « Autre analyse »).", "حدّدوا تحليلًا واحدًا على الأقل (أو « تحليل آخر »).");
    if ((f.name || "").length < 2) err.name = L("Indiquez le nom et le prénom.", "يُرجى كتابة الاسم واللقب.");
    if (!EF.phone(f.phone)) err.phone = L("Numéro invalide : 10 chiffres commençant par 05, 06 ou 07 (ou +indicatif pour l'étranger).", "رقم غير صالح: 10 أرقام تبدأ بـ 05 أو 06 أو 07 (أو +رمز الدولة من الخارج).");
    if (f.analyses.includes("autre") && (f.message || "").length < 3) err.message = L("Précisez l'analyse demandée dans le message.", "وضّحوا التحليل المطلوب في الرسالة.");
    if (!f.consent) err.consent = L("Merci d'accepter pour envoyer la demande.", "يُرجى الموافقة لإرسال الطلب.");
    return err;
  }

  function showDone(ref, via, f) {
    $("#doneRef").textContent = ref;
    const wa = $("#doneWa");
    wa.href = EF.waUrl(data.wa, EF.waRequest(f, ref));
    $("#doneWaLabel").textContent = via === "whatsapp" ? L("Rouvrir WhatsApp", "إعادة فتح واتساب") : L("Envoyer aussi sur WhatsApp", "أرسلوها أيضًا عبر واتساب");
    $("#doneTips").innerHTML = EF.tips(f.analyses).length ? `<h3 class="h4">${EF.esc(L("Vos consignes de préparation", "تعليمات التحضير"))}</h3>` + EF.tipsHtml(f.analyses, "") : "";
    grid.classList.add("is-done");
    done.hidden = false;
    done.focus({ preventScroll: true });
    done.scrollIntoView({ behavior: reduce ? "auto" : "smooth", block: "start" });
  }

  async function send(via) {
    EF.clearErrors(form);
    const f = fields();
    const err = check(f);
    if (Object.keys(err).length) { EF.showErrors(form, err); return; }
    const btn = via === "whatsapp" ? $("#sendWa") : $("#sendSite");
    // Copie de présentation : pas d'enregistrement, WhatsApp seulement.
    if (data.mirror) {
      if (via === "whatsapp") location.href = EF.waUrl(data.wa, EF.waRequest(f));
      return;
    }
    // La fenêtre est ouverte tout de suite (sinon le navigateur la bloque), puis dirigée vers WhatsApp.
    let win = null;
    if (via === "whatsapp") {
      try { win = window.open("", "_blank"); if (win) win.opener = null; } catch (e) { win = null; }
    }
    EF.busy(btn, true);
    const r = await EF.api("appointment", Object.assign({}, f, { via }));
    EF.busy(btn, false);
    if (r.ok) {
      showDone(r.ref, via, f);
      if (via === "whatsapp") {
        const url = EF.waUrl(data.wa, EF.waRequest(f, r.ref));
        if (win && !win.closed) win.location.href = url; else location.href = url;
      }
      return;
    }
    if (r.errors) {
      if (win) win.close();
      EF.showErrors(form, r.errors);
      return;
    }
    if (via === "whatsapp") {
      // Le site n'a pas pu enregistrer : la demande part quand même par WhatsApp, sans référence.
      const url = EF.waUrl(data.wa, EF.waRequest(f));
      if (win && !win.closed) win.location.href = url; else location.href = url;
      EF.formMsg(form, L("La demande n'a pas pu être enregistrée sur le site, mais WhatsApp s'est ouvert avec votre message : appuyez sur « Envoyer ».", "تعذّر تسجيل الطلب على الموقع، لكن واتساب فُتح برسالتكم: اضغطوا على « إرسال »."), "warn");
      return;
    }
    EF.formMsg(form, r.error || L("Envoi impossible. Réessayez ou utilisez WhatsApp.", "تعذّر الإرسال. أعيدوا المحاولة أو استعملوا واتساب."));
  }

  form.addEventListener("submit", e => { e.preventDefault(); send("site"); });
  $("#sendWa").addEventListener("click", () => send("whatsapp"));
  $("#doneNew").addEventListener("click", () => {
    form.reset();
    $$("input[name=analyses]", sheet).forEach(i => { i.checked = false; });
    sheet.classList.remove("bh-on");
    EF.clearErrors(form);
    refresh(false);
    done.hidden = true;
    grid.classList.remove("is-done");
    form.scrollIntoView({ behavior: reduce ? "auto" : "smooth", block: "start" });
  });
})();
