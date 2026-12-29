/* ELBAHI FERTI — outils communs aux formulaires (rendez-vous, espace pro) :
   catalogue des analyses, consignes de préparation, message WhatsApp pré-rempli, appels à l'API. */
(() => {
  "use strict";
  const node = document.getElementById("ef-data");
  const data = node ? JSON.parse(node.textContent || "{}") : {};
  const lang = data.lang === "ar" ? "ar" : "fr";
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const esc = s => String(s == null ? "" : s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const L = (fr, ar) => (lang === "ar" ? ar : fr);

  /** <svg> d'une icône fournie par la page (data.icons). */
  function svg(name, cls = "") {
    const inner = (data.icons || {})[name];
    if (!inner) return "";
    if (name === "whatsapp") return `<svg class="ico ico-wa ${cls}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="${inner}"/></svg>`;
    return `<svg class="ico ${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${inner}</svg>`;
  }

  /* ------------------------------------------------------------ catalogue */
  const CAT = data.catalog || [];
  const ORDER = CAT.map(a => a.k);
  const NAME = {};
  CAT.forEach(a => { NAME[a.k] = a; });
  const HORM = CAT.filter(a => a.g === "hormone").map(a => a.k);
  const name = (k, l = lang) => (NAME[k] ? NAME[k][l] : k);
  const shortName = (k, l = lang) => (k === "tms" ? "TMS" : k === "tpc" ? (l === "ar" ? "اختبار ما بعد الجماع" : "Test post-coïtal") : name(k, l));

  /** Clés cochées, dans l'ordre du catalogue ; une hormone cochée coche le bilan hormonal. */
  function selected(root) {
    const on = new Set($$("input[name=analyses]:checked", root).map(i => i.value));
    if (HORM.some(h => on.has(h))) on.add("bh");
    return ORDER.filter(k => on.has(k));
  }
  /** Lignes lisibles : « Bilan hormonal : FSH, LH ». */
  function lines(keys, l = lang) {
    const horm = keys.filter(k => HORM.includes(k));
    return keys.filter(k => !HORM.includes(k)).map(k => name(k, l) + (k === "bh" && horm.length ? (l === "ar" ? ": " : " : ") + horm.map(h => name(h, l)).join(", ") : ""));
  }
  /** Nombre d'analyses (le bilan hormonal compte pour ses hormones). */
  function count(keys) {
    const horm = keys.filter(k => HORM.includes(k)).length;
    return keys.filter(k => !(k === "bh" && horm)).length;
  }
  function joinList(keys, l = lang) {
    const n = keys.map(k => shortName(k, l));
    if (n.length < 2) return n.join("");
    return n.slice(0, -1).join(", ") + (l === "ar" ? " و" : " et ") + n[n.length - 1];
  }

  /** Feuille d'analyses : décocher le bilan décoche les hormones, cocher une hormone coche le bilan. */
  function bindSheet(root, onChange) {
    const bh = $("[data-bh]", root), subs = $$("[data-sub]", root);
    root.addEventListener("change", e => {
      const t = e.target;
      if (t.hasAttribute("data-sub") && t.checked && bh) bh.checked = true;
      if (t === bh && !t.checked) subs.forEach(s => { s.checked = false; });
      root.classList.toggle("bh-on", !!(bh && bh.checked));
      onChange && onChange(selected(root));
    });
    root.classList.toggle("bh-on", !!(bh && bh.checked));
  }

  /* ------------------------------------------------- consignes de préparation */
  const T = {
    fr: {
      base: "Munissez-vous de votre <b>ordonnance</b> et, si vous en avez, de vos résultats antérieurs.",
      abst: "<b>{list}</b> : abstinence sexuelle de <b>2 à 7 jours</b> avant le prélèvement.",
      cu: "<b>Spermoculture</b> : prélèvement dans des conditions d'hygiène strictes, selon les consignes du laboratoire.",
      tpc: "<b>Test post-coïtal</b> : à programmer avec votre médecin en période pré-ovulatoire, quelques heures après un rapport.",
      early: "<b>{list}</b> : prélèvement en début de cycle, entre le 2<sup>e</sup> et le 5<sup>e</sup> jour.",
      prog: "<b>Progestérone</b> : en phase lutéale, vers le 21<sup>e</sup> jour d'un cycle de 28 jours.",
      prl: "<b>Prolactine</b> : de préférence le matin, après quelques minutes de repos.",
      any: "<b>{list}</b> : réalisable à n'importe quel moment du cycle.",
      bh: "<b>Bilan hormonal</b> : précisez les hormones prescrites pour connaître le bon moment du prélèvement.",
      cp: "<b>Consultation</b> : venez si possible à deux, avec vos examens antérieurs.",
      autre: "<b>Autre analyse</b> : précisez-la dans le message, nous vous indiquerons la préparation."
    },
    ar: {
      base: "أحضروا <b>الوصفة الطبية</b> ونتائج تحاليلكم السابقة إن وُجدت.",
      abst: "<b>{list}</b>: امتناع جنسي من <b>2 إلى 7 أيام</b> قبل أخذ العينة.",
      cu: "<b>زرع السائل المنوي</b>: تؤخذ العينة في ظروف نظافة صارمة وفق تعليمات المختبر.",
      tpc: "<b>اختبار ما بعد الجماع</b>: يُحدَّد موعده مع طبيبكم في الفترة التي تسبق الإباضة، بعد ساعات من العلاقة الزوجية.",
      early: "<b>{list}</b>: تؤخذ العينة في بداية الدورة، بين اليوم 2 واليوم 5.",
      prog: "<b>البروجسترون</b>: في المرحلة الأصفرية، حوالي اليوم 21 من دورة مدتها 28 يومًا.",
      prl: "<b>البرولاكتين</b>: يُفضَّل صباحًا بعد بضع دقائق من الراحة.",
      any: "<b>{list}</b>: يمكن إجراؤه في أي وقت من الدورة.",
      bh: "<b>التحاليل الهرمونية</b>: حدّدوا الهرمونات الموصوفة لمعرفة الوقت المناسب لأخذ العينة.",
      cp: "<b>الاستشارة</b>: يُستحسن الحضور معًا مع فحوصاتكم السابقة.",
      autre: "<b>تحليل آخر</b>: وضّحوه في الرسالة وسنخبركم بطريقة التحضير."
    }
  };
  /** Consignes pour une liste d'analyses : [[icône, html], …]. */
  function tips(keys, l = lang) {
    const t = T[l === "ar" ? "ar" : "fr"], has = k => keys.includes(k), out = [];
    const joinList_ = ks => joinList(ks, l);
    if (!keys.length) return out;
    out.push(["file-text", t.base]);
    const abst = ["sg", "sc", "tms"].filter(has);
    if (abst.length) out.push(["calendar-days", t.abst.replace("{list}", esc(joinList_(abst)))]);
    if (has("cu")) out.push(["droplets", t.cu]);
    if (has("tpc")) out.push(["clock", t.tpc]);
    const early = ["fsh", "lh", "e2"].filter(has);
    if (early.length) out.push(["calendar-check", t.early.replace("{list}", esc(joinList_(early)))]);
    if (has("prog")) out.push(["moon-star", t.prog]);
    if (has("prl")) out.push(["sunrise", t.prl]);
    const any = ["amh", "tsh"].filter(has);
    if (any.length) out.push(["calendar", t.any.replace("{list}", esc(joinList_(any)))]);
    if (has("bh") && !HORM.some(has)) out.push(["info", t.bh]);
    if (has("cp")) out.push(["users", t.cp]);
    if (has("autre")) out.push(["circle-help", t.autre]);
    return out;
  }
  function tipsHtml(keys, empty) {
    const list = tips(keys);
    if (!list.length) return `<p class="empty-tip">${svg("hand-heart")}<span>${esc(empty)}</span></p>`;
    return `<ul class="tips">${list.map(([ic, h], k) => `<li style="--k:${k}">${svg(ic)}<span>${h}</span></li>`).join("")}</ul>`;
  }
  /** HTML d'une consigne → texte WhatsApp (*gras*). */
  function toWa(html) {
    const d = document.createElement("div");
    d.innerHTML = html.replace(/<b>(.*?)<\/b>/g, "*$1*").replace(/<sup>(.*?)<\/sup>/g, "$1");
    return d.textContent.replace(/\*\s*\*/g, "");
  }

  /* -------------------------------------------------------------- téléphone */
  /** Même règle que normalize_phone() côté serveur. */
  function phone(p) {
    p = String(p || "").replace(/[٠-٩]/g, d => "٠١٢٣٤٥٦٧٨٩".indexOf(d)).replace(/[^\d+]/g, "");
    if (p.startsWith("00")) p = "+" + p.slice(2);
    if (p.startsWith("+213")) p = "0" + p.slice(4);
    else if (p.startsWith("213") && p.length >= 12) p = "0" + p.slice(3);
    if (p.length === 9 && /^[567]/.test(p)) p = "0" + p;
    if (/^0[567]\d{8}$/.test(p) || /^0[2-49]\d{7}$/.test(p)) return p;
    if (/^\+[1-9]\d{7,14}$/.test(p) && !p.startsWith("+213")) return p;
    return "";
  }
  const phoneIntl = p => { const n = phone(p); return !n ? "" : n[0] === "+" ? n.slice(1) : "213" + n.slice(1); };
  const phoneShow = p => { const n = phone(p); return n.length === 10 ? n.replace(/^(\d{4})(\d{2})(\d{2})(\d{2})$/, "$1 $2 $3 $4") : n || p; };

  /* ---------------------------------------------------------------- dates */
  function dateText(iso, l = lang) {
    if (!iso) return "";
    const d = new Date(iso + "T12:00:00");
    if (isNaN(d)) return iso;
    try { return new Intl.DateTimeFormat(l === "ar" ? "ar-DZ" : "fr-FR", { weekday: "long", day: "numeric", month: "long", year: "numeric" }).format(d); }
    catch (e) { return iso; }
  }
  const WHO = { homme: ["Homme", "رجل"], femme: ["Femme", "امرأة"], couple: ["Couple", "الزوجان"] };
  const SLOT = { matin: ["matin", "صباحًا"], "apres-midi": ["après-midi", "مساءً"] };
  const who = (k, l = lang) => (WHO[k] ? WHO[k][l === "ar" ? 1 : 0] : "");
  const slot = (k, l = lang) => (SLOT[k] ? SLOT[k][l === "ar" ? 1 : 0] : "");

  /* ------------------------------------------------------------- WhatsApp */
  const waUrl = (intl, text) => "https://wa.me/" + intl + (text ? "?text=" + encodeURIComponent(text) : "");

  /** Demande de rendez-vous envoyée au laboratoire (texte prêt à envoyer). */
  function waRequest(f, ref) {
    const ar = lang === "ar", out = [];
    out.push(ar ? "السلام عليكم ELBAHI FERTI،" : "Bonjour ELBAHI FERTI,");
    out.push(ar ? "أرغب في حجز موعد للتحاليل التالية:" : "Je souhaite prendre rendez-vous pour les analyses suivantes :");
    const ls = lines(f.analyses || []);
    out.push(ls.length ? ls.map(x => "• " + x).join("\n") : (ar ? "• (لم يُحدَّد بعد)" : "• (à préciser)"));
    out.push("");
    out.push(`*${ar ? "الاسم" : "Nom"}* : ${f.name || "…"}`);
    out.push(`*${ar ? "الهاتف" : "Téléphone"}* : ${f.phone ? phoneShow(f.phone) : "…"}`);
    if (f.who) out.push(`*${ar ? "الموعد لـ" : "Pour"}* : ${who(f.who)}`);
    if (f.pref_date || f.pref_slot) {
      out.push(`*${ar ? "التاريخ المفضّل" : "Date souhaitée"}* : ${[dateText(f.pref_date), slot(f.pref_slot)].filter(Boolean).join(ar ? "، " : ", ")}`);
    }
    if (f.message) out.push(`*${ar ? "رسالة" : "Message"}* : ${f.message}`);
    if (ref) { out.push(""); out.push(`${ar ? "المرجع" : "Référence"} : *${ref}*`); }
    out.push("");
    out.push(ar ? "شكرًا." : "Merci.");
    return out.join("\n");
  }

  /** Consignes envoyées par le médecin à son patient. */
  function waPatient(f, ref, doctor, address) {
    const ar = lang === "ar", out = [];
    out.push(ar ? `السلام عليكم${f.name ? " " + f.name : ""}،` : `Bonjour${f.name ? " " + f.name : ""},`);
    out.push(ar ? `يوجّهكم ${doctor} إلى مختبر ELBAHI FERTI — DIAG PMA للتحاليل التالية:` : `${doctor} vous adresse au laboratoire ELBAHI FERTI — DIAG PMA pour :`);
    out.push(lines(f.analyses || []).map(x => "• " + x).join("\n"));
    const tp = tips(f.analyses || []);
    if (tp.length) {
      out.push("");
      out.push(ar ? "*التحضير:*" : "*Préparation :*");
      out.push(tp.map(([, h]) => "• " + toWa(h)).join("\n"));
    }
    out.push("");
    out.push(ar ? `سيتصل بكم المختبر لتحديد الموعد${ref ? " (المرجع " + ref + ")" : ""}.` : `Le laboratoire vous appellera pour fixer le rendez-vous${ref ? " (référence " + ref + ")" : ""}.`);
    if (address) out.push((ar ? "العنوان: " : "Adresse : ") + address);
    if (data.wa) out.push((ar ? "الهاتف / واتساب: " : "Tél. / WhatsApp : ") + phoneShow("+" + data.wa));
    return out.join("\n");
  }

  /**
   * Message du laboratoire au patient (administration), dans la langue de la demande :
   * « confirm » = rendez-vous fixé + consignes ; « contact » = demande de disponibilités.
   */
  function waLab(a, kind, address) {
    const l = a.lang === "ar" ? "ar" : "fr", ar = l === "ar", out = [];
    const slotTxt = s => { const [d, h] = String(s || "").split(" "); return dateText(d, l) + (h ? (ar ? " على الساعة " : " à ") + h : ""); };
    out.push(ar ? `السلام عليكم${a.name ? " " + a.name : ""}،` : `Bonjour${a.name ? " " + a.name : ""},`);
    if (kind === "confirm" && a.slot_at) {
      out.push(ar ? "يؤكد لكم مختبر ELBAHI FERTI — DIAG PMA موعدكم:" : "Le laboratoire ELBAHI FERTI — DIAG PMA confirme votre rendez-vous :");
      out.push("*" + slotTxt(a.slot_at) + "*");
    } else {
      out.push(ar ? `استلمنا طلب موعدكم (المرجع ${a.ref}). متى تكونون متاحين؟` : `Nous avons bien reçu votre demande de rendez-vous (référence ${a.ref}). Quelles sont vos disponibilités ?`);
    }
    out.push("");
    out.push(ar ? "*التحاليل:*" : "*Analyses :*");
    out.push(lines(a.analyses || [], l).map(x => "• " + x).join("\n"));
    const tp = tips(a.analyses || [], l);
    if (kind === "confirm" && tp.length) {
      out.push("");
      out.push(ar ? "*التحضير:*" : "*Préparation :*");
      out.push(tp.map(([, h]) => "• " + toWa(h)).join("\n"));
    }
    out.push("");
    if (kind === "confirm") out.push((ar ? "المرجع: " : "Référence : ") + a.ref);
    if (address) out.push((ar ? "العنوان: " : "Adresse : ") + (address[l] || address.fr || ""));
    out.push(ar ? "إلى اللقاء." : "À bientôt.");
    return out.join("\n");
  }

  /* ---------------------------------------------------------------- API */
  let csrf = data.csrf || "";
  async function api(action, body, opts = {}) {
    const url = (data.api || "api.php") + "?action=" + encodeURIComponent(action) + (opts.query ? "&" + opts.query : "");
    const init = { method: body === undefined ? "GET" : "POST", credentials: "same-origin", headers: {} };
    if (body !== undefined) {
      init.headers["Content-Type"] = "application/json";
      init.body = JSON.stringify(body);
      if (csrf) init.headers["X-CSRF"] = csrf;
    }
    let res, json = {};
    try { res = await fetch(url, init); } catch (e) { return { status: 0, error: L("Connexion impossible. Vérifiez internet et réessayez.", "تعذّر الاتصال. تحقّقوا من الإنترنت وأعيدوا المحاولة.") }; }
    try { json = await res.json(); } catch (e) { json = { error: L("Réponse inattendue du serveur.", "استجابة غير متوقعة من الخادم.") }; }
    json.status = res.status;
    return json;
  }
  const setCsrf = t => { csrf = t || ""; };

  /* ----------------------------------------------------------- formulaires */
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
      const p = $(`[data-err="${k}"]`, form);
      if (p) p.textContent = msg;
      const el = form.querySelector(`[name="${k}"]`);
      if (el) { el.setAttribute("aria-invalid", "true"); if (!first) first = el; }
      else if (p && !first) first = p;
    });
    if (first) {
      first.scrollIntoView({ behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth", block: "center" });
      if (first.focus) first.focus({ preventScroll: true });
    }
  }
  function formMsg(form, text, kind = "error") {
    const m = $(".form-msg", form) || $("#formMsg");
    if (m) { m.textContent = text || ""; m.className = "form-msg " + kind; }
  }
  function busy(btn, on) {
    if (!btn) return;
    btn.disabled = on;
    btn.classList.toggle("is-busy", on);
  }
  /** Bouton « œil » des mots de passe. */
  function bindEyes(root = document) {
    $$(".pass-wrap .eye", root).forEach(b => b.addEventListener("click", () => {
      const i = b.parentElement.querySelector("input");
      i.type = i.type === "password" ? "text" : "password";
      b.setAttribute("aria-pressed", i.type === "text");
    }));
  }

  window.EF = {
    data, lang, L, $, $$, esc, svg, name, lines, count, selected, bindSheet, tips, tipsHtml, toWa,
    phone, phoneIntl, phoneShow, dateText, who, slot, waUrl, waRequest, waPatient, waLab, api, setCsrf,
    values, clearErrors, showErrors, formMsg, busy, bindEyes
  };
})();
