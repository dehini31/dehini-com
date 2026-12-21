/* dehini.com — script commun à toutes les pages (aucune dépendance, aucun script en ligne : CSP).
   - menu mobile, en-tête au défilement, sommaire des études de cas ;
   - anciennes ancres de la page unique (#parcours, #projets…) redirigées vers les nouvelles pages ;
   - provenance de la visite (UTM, page d'arrivée, site référent) mémorisée au premier contact ;
   - consentement : Google Tag Manager / Analytics et Meta Pixel ne sont chargés qu'après accord ;
   - événements : clic WhatsApp, rendez-vous, diagnostic commencé / terminé, demandes, pages de service.
   Les identifiants de mesure viennent du bloc #dh-cfg (réglages de l'admin) : jamais de secret ici. */
(() => {
  "use strict";
  const d = document, root = d.documentElement;
  let cfg = {};
  try { cfg = JSON.parse(d.getElementById("dh-cfg")?.textContent || "{}"); } catch { cfg = {}; }
  const store = {
    get(k, s = localStorage) { try { return JSON.parse(s.getItem(k) || "null"); } catch { return null; } },
    set(k, v, s = localStorage) { try { s.setItem(k, JSON.stringify(v)); } catch { /* stockage indisponible */ } },
    del(k, s = localStorage) { try { s.removeItem(k); } catch { /* idem */ } },
  };

  /* ---------- anciennes adresses de la page unique (ancres) */
  // (#parcours existe de nouveau sur l'accueil.) Les situations de l'ancien accueil (/#s-<clé>) mènent au
  // contact pré-rempli, le choix de situation (#situations) à la page « Prochaine étape ».
  const OLD = { "#competences": "/a-propos", "#projets": "/realisations", "#lancer": "/realisations#lancer", "#contact": "/contact", "#situations": "/prochaine-etape" };
  const home = location.pathname.match(/^\/(?:(en|ar)\/?)?$/);
  if (home) {
    const pre = home[1] ? "/" + home[1] + "/" : "/", sit = location.hash.match(/^#s-([a-z0-9-]{1,40})$/);
    if (sit) { location.replace(pre + "contact?situation=" + sit[1]); return; }
    if (OLD[location.hash]) { location.replace((pre + OLD[location.hash].slice(1)).replace(/^\/(en|ar)\/a-propos$/, "/a-propos")); return; }
  }

  /* ---------- menu mobile */
  const menuBtn = d.querySelector(".menu-btn");
  // Les libellés « Menu » / « Fermer » sont tous deux dans la page (traduits) : le CSS affiche le bon selon aria-expanded.
  const setMenu = open => { menuBtn?.setAttribute("aria-expanded", String(open)); root.classList.toggle("nav-open", open); };
  menuBtn?.addEventListener("click", () => setMenu(menuBtn.getAttribute("aria-expanded") !== "true"));
  d.getElementById("main-nav")?.addEventListener("click", e => { if (e.target.closest("a")) setMenu(false); });
  d.addEventListener("keydown", e => { if (e.key === "Escape" && root.classList.contains("nav-open")) { setMenu(false); menuBtn.focus(); } });
  d.addEventListener("click", e => { if (root.classList.contains("nav-open") && !e.target.closest(".site-head")) setMenu(false); });
  matchMedia("(min-width:961px)").addEventListener("change", e => { if (e.matches) setMenu(false); });

  /* ---------- en-tête : filet au défilement */
  const head = d.querySelector(".site-head");
  let ticking = false;
  const onScroll = () => { head?.classList.toggle("is-scrolled", scrollY > 8); ticking = false; };
  addEventListener("scroll", () => { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
  onScroll();

  /* ---------- sommaire des études de cas : section en cours */
  const toc = d.querySelector(".case-toc");
  if (toc && "IntersectionObserver" in window) {
    const links = new Map([...toc.querySelectorAll("a")].map(a => [a.getAttribute("href").slice(1), a]));
    const io = new IntersectionObserver(es => es.forEach(en => {
      if (en.isIntersecting) { links.forEach(a => a.classList.remove("is-on")); links.get(en.target.id)?.classList.add("is-on"); }
    }), { rootMargin: "-30% 0px -60% 0px" });
    links.forEach((_, id) => { const s = d.getElementById(id); if (s) io.observe(s); });
  }

  /* ---------- provenance de la visite (premier contact ; une nouvelle campagne remplace l'ancienne) */
  const UTM = ["utm_source", "utm_medium", "utm_campaign", "utm_term", "utm_content"];
  const qs = new URLSearchParams(location.search);
  let attr = store.get("dh_attr");
  if (attr && Date.now() - (attr.ts || 0) > 90 * 864e5) attr = null; // 90 jours
  const hasUtm = UTM.some(k => qs.get(k));
  let ref = "";
  try { ref = d.referrer && new URL(d.referrer).host !== location.host ? d.referrer.slice(0, 300) : ""; } catch { ref = ""; }
  if (!attr || hasUtm) {
    attr = { ts: Date.now(), landing: (location.pathname + location.search).slice(0, 300), referrer: ref };
    UTM.forEach(k => { attr[k] = (qs.get(k) || "").slice(0, 100); });
    store.set("dh_attr", attr);
  }
  window.dhAttr = () => ({ ...attr, page: location.pathname });

  /* ---------- consentement */
  const trackers = !!(cfg.gtm || cfg.ga4 || cfg.pixel);
  const banner = d.getElementById("consent");
  let consent = store.get("dh_consent"); // {a: mesure d'audience, m: publicité, t: date}
  if (consent && Date.now() - (consent.t || 0) > 395 * 864e5) consent = null; // redemandé après 13 mois
  window.dhConsent = () => consent || { a: false, m: false };
  let loaded = { a: false, m: false };

  function loadScript(src) { const s = d.createElement("script"); s.src = src; s.async = true; d.head.appendChild(s); }
  function loadAnalytics() {
    if (loaded.a || !(cfg.gtm || cfg.ga4)) return;
    loaded.a = true;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { window.dataLayer.push(arguments); };
    gtag("consent", "default", { analytics_storage: "granted", ad_storage: consent?.m ? "granted" : "denied", ad_user_data: "denied", ad_personalization: "denied" });
    if (cfg.gtm) { // GTM : la balise GA4 se configure dans le conteneur
      window.dataLayer.push({ "gtm.start": Date.now(), event: "gtm.js" });
      loadScript("https://www.googletagmanager.com/gtm.js?id=" + encodeURIComponent(cfg.gtm));
    } else {
      gtag("js", new Date());
      gtag("config", cfg.ga4);
      loadScript("https://www.googletagmanager.com/gtag/js?id=" + encodeURIComponent(cfg.ga4));
    }
  }
  function loadPixel() {
    if (loaded.m || !cfg.pixel) return;
    loaded.m = true;
    const n = window.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
    if (!window._fbq) window._fbq = n;
    n.push = n; n.loaded = true; n.version = "2.0"; n.queue = [];
    loadScript("https://connect.facebook.net/en_US/fbevents.js");
    fbq("init", cfg.pixel);
    fbq("track", "PageView");
  }
  function apply() {
    if (!consent) return;
    if (consent.a) loadAnalytics();
    if (consent.m) loadPixel();
    pageEvents();
  }
  function clearCookies() {
    d.cookie.split(";").map(c => c.split("=")[0].trim()).filter(n => /^(_ga|_gid|_gat|_fbp|_fbc)/.test(n)).forEach(n => {
      const host = location.hostname.replace(/^www\./, "");
      ["", "." + host, host].forEach(dom => { d.cookie = n + "=; Max-Age=0; path=/" + (dom ? "; domain=" + dom : ""); });
    });
  }
  function choose(a, m) {
    const before = consent;
    consent = { a: !!a, m: !!m, t: Date.now() };
    store.set("dh_consent", consent);
    if (banner) banner.hidden = true;
    d.querySelectorAll("[data-attr='consent_ads']").forEach(i => { i.value = consent.m ? "1" : ""; });
    if (before && ((before.a && !consent.a) || (before.m && !consent.m))) { clearCookies(); location.reload(); return; }
    apply();
  }
  if (trackers && banner) {
    const opts = banner.querySelector(".consent-opts"), save = banner.querySelector("[data-consent-save]");
    const box = k => banner.querySelector(`[data-consent="${k}"]`);
    const open = custom => {
      banner.hidden = false;
      if (custom) { opts.hidden = false; save.hidden = false; box("analytics").checked = !!consent?.a; box("ads").checked = !!consent?.m; }
    };
    banner.querySelector("[data-consent-all]").addEventListener("click", () => choose(true, true));
    banner.querySelector("[data-consent-none]").addEventListener("click", () => choose(false, false));
    banner.querySelector("[data-consent-custom]").addEventListener("click", () => open(true));
    save.addEventListener("click", () => choose(box("analytics").checked, box("ads").checked));
    d.querySelectorAll("[data-consent-open]").forEach(b => b.addEventListener("click", () => open(true)));
    if (!cfg.pixel) box("ads").closest("label").hidden = true;
    if (!(cfg.gtm || cfg.ga4)) box("analytics").closest("label").hidden = true;
    if (!consent) open(false);
  }

  /* ---------- événements */
  const PIXEL = { // nom interne → événement Meta (standard ou personnalisé)
    whatsapp_click: ["track", "Contact"], booking_click: ["track", "Schedule"], service_view: ["track", "ViewContent"],
    diagnostic_start: ["trackCustom", "DiagnosticStart"], diagnostic_complete: ["trackCustom", "DiagnosticComplete"],
    collaboration_request: ["track", "Lead"], contact_request: ["track", "Lead"],
  };
  const queue = [];
  function track(name, params = {}, eventId = "") {
    if (!consent) { queue.push([name, params, eventId]); return; }
    if (consent.a && loaded.a) {
      if (cfg.gtm) window.dataLayer.push({ event: name, ...params });
      else window.gtag?.("event", name, params);
      if (name === "collaboration_request" || name === "contact_request") {
        if (cfg.gtm) window.dataLayer.push({ event: "generate_lead", lead_type: name });
        else window.gtag?.("event", "generate_lead", { lead_type: name });
      }
    }
    if (consent.m && loaded.m && PIXEL[name]) {
      const [method, ev] = PIXEL[name];
      const p = name === "service_view" ? { content_category: params.type || "", content_name: params.slug || "" } : {};
      fbq(method, ev, p, eventId ? { eventID: eventId } : undefined);
    }
  }
  window.dhTrack = track;

  // Événements liés à la page (consultation d'une page de service, diagnostic terminé, demande envoyée)
  let pageDone = false;
  function pageEvents() {
    if (pageDone) return;
    pageDone = true;
    const pg = cfg.page || "";
    if (/^(service|sector):/.test(pg)) { const [type, slug] = pg.split(":"); track("service_view", { type, slug }); }
    if (pg === "diagnostic_complete") track("diagnostic_complete", {}, cfg.eventId || "");
    if (pg.startsWith("thanks:")) {
      const conv = store.get("dh_conv", sessionStorage);
      if (conv && conv.id) {
        track(conv.type === "diagnostic" ? "contact_request" : "collaboration_request", {}, conv.id);
        store.del("dh_conv", sessionStorage);
      }
    }
    queue.splice(0).forEach(args => track(...args));
  }

  d.addEventListener("click", e => {
    const el = e.target.closest("a, button");
    if (!el) return;
    const href = el.getAttribute("href") || "";
    const t = el.dataset.track || (/wa\.me\//.test(href) ? "whatsapp" : href.startsWith("mailto:") ? "email" : "");
    const map = { whatsapp: "whatsapp_click", schedule: "booking_click", diagnostic_cta: "diagnostic_cta_click", email: "email_click", service_contact: "service_contact_click" };
    if (map[t]) track(map[t], { page: location.pathname });
  });

  if (trackers) apply();
})();
