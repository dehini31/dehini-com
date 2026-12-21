/* Tests de bout en bout du site dehini.com : pages (SEO, sécurité, sans JavaScript), diagnostic, demandes,
 * provenance (UTM), consentement et Meta, admin (demandes, articles, réglages), lecteur PDF, mobile.
 *   node tests/site/e2e.js http://127.0.0.1:8095 <dossier du faux hébergement>
 * Lancé par tests/site/run.sh. Aucun email ni événement Meta n'est envoyé (fichiers mail.jsonl, meta.jsonl) ;
 * les scripts Google et Meta sont interceptés dans le navigateur. */
"use strict";
const http = require("http");
const fs = require("fs");
const path = require("path");
const { chromium, devices } = require("playwright");

const BASE = process.argv[2] || "http://127.0.0.1:8095";
const DIR = process.argv[3];
const U = new URL(BASE);
let passed = 0, failed = 0;
const ok = (cond, msg, extra) => {
  if (cond) { passed++; console.log("  ✓ " + msg); } else { failed++; console.log("  ✗ " + msg + (extra !== undefined ? " — " + String(typeof extra === "string" ? extra : JSON.stringify(extra)).slice(0, 400) : "")); }
};
const section = t => console.log("\n" + t);
const sleep = ms => new Promise(r => setTimeout(r, ms));

class Client {
  constructor() { this.jar = {}; this.csrf = ""; }
  req(method, p, { json, form, headers = {} } = {}) {
    return new Promise((resolve, reject) => {
      const h = Object.assign({ "User-Agent": "dehini-tests" }, headers);
      const cookie = Object.entries(this.jar).map(([k, v]) => k + "=" + v).join("; ");
      if (cookie) h.Cookie = cookie;
      let data;
      if (json !== undefined) { data = JSON.stringify(json); h["Content-Type"] = "application/json"; }
      if (form !== undefined) { data = new URLSearchParams(form).toString(); h["Content-Type"] = "application/x-www-form-urlencoded"; }
      const r = http.request({ host: U.hostname, port: U.port, path: p, method, headers: h }, res => {
        const chunks = [];
        res.on("data", c => chunks.push(c));
        res.on("end", () => {
          (res.headers["set-cookie"] || []).forEach(c => { const [kv] = c.split(";"); const i = kv.indexOf("="); const k = kv.slice(0, i), v = kv.slice(i + 1); if (v === "" || /deleted/.test(v)) delete this.jar[k]; else this.jar[k] = v; });
          const text = Buffer.concat(chunks).toString("utf8");
          let j = null; try { j = JSON.parse(text); } catch (e) { /* HTML */ }
          resolve({ status: res.statusCode, headers: res.headers, text, json: j });
        });
      });
      r.on("error", reject);
      if (data) r.write(data);
      r.end();
    });
  }
  get(p, o) { return this.req("GET", p, o); }
  post(p, o) { return this.req("POST", p, o); }
  admin(action, body, params = "") {
    if (body === undefined) return this.get("/admin/api.php?action=" + action + params);
    return this.post("/admin/api.php?action=" + action, { json: Object.assign({ csrf: this.csrf }, body) });
  }
}
const lines = f => { try { return fs.readFileSync(path.join(DIR, f), "utf8").trim().split("\n").filter(Boolean).map(l => JSON.parse(l)); } catch (e) { return []; } };
const tokenOf = html => (html.match(/name="t" value="([^"]+)"/) || [])[1] || "";
const answersAll = v => { const a = {}; ["p1", "p2", "n1", "n2", "s1", "s2", "r1", "r2", "c1", "c2", "a1", "a2", "m1", "m2", "o1", "o2"].forEach(k => { a[k] = String(v); }); return a; };

(async () => {
  const anon = new Client();
  const adm = new Client();

  /* ---------------------------------------------------------------- pages et SEO (sans JavaScript) */
  section("Pages, SEO et rendu serveur");
  const sm = await anon.get("/sitemap.xml");
  const locs = [...sm.text.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m => m[1]);
  ok(sm.status === 200 && /application\/xml/.test(sm.headers["content-type"]), "plan du site XML");
  const own = locs.filter(l => l.startsWith(BASE)).map(l => l.slice(BASE.length) || "/").filter(p => !/^\/(studioma|impact|maillage|metakpis)\//.test(p));
  ok(own.length >= 25, "plan du site : au moins 25 pages du site", own.length);
  ok(locs.some(l => l.endsWith("/studioma/")) && locs.some(l => l.endsWith("/impact/")), "plan du site : plateformes du domaine incluses");
  ok(/Disallow: \/api\//.test((await anon.get("/robots.txt")).text), "robots.txt : /api/ exclu");
  const titles = new Set(), descs = new Set();
  let pageErrors = [];
  for (const p of own) {
    const r = await anon.get(p);
    const h = r.text;
    const t = (h.match(/<title>([^<]*)<\/title>/) || [])[1] || "";
    const d = (h.match(/<meta name="description" content="([^"]*)"/) || [])[1] || "";
    const h1 = (h.match(/<h1[\s>]/g) || []).length;
    const canon = (h.match(/<link rel="canonical" href="([^"]+)"/) || [])[1] || "";
    const ld = [...h.matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)].map(m => { try { return JSON.parse(m[1]); } catch (e) { return null; } });
    const problems = [];
    if (r.status !== 200) problems.push("statut " + r.status);
    if (!t || titles.has(t)) problems.push("titre absent ou en double");
    if (!d || d.length < 50 || descs.has(d)) problems.push("description absente, courte ou en double");
    if (h1 !== 1) problems.push(h1 + " h1");
    if (canon !== BASE + (p === "/" ? "/" : p)) problems.push("canonical " + canon);
    if (!ld.length || ld.some(x => !x)) problems.push("JSON-LD absent ou invalide");
    if (!/<meta property="og:image" content="http/.test(h)) problems.push("og:image");
    if (/<img(?![^>]*\balt=)[^>]*>/.test(h)) problems.push("image sans alt");
    if (/<script>(?!<\/)/.test(h)) problems.push("script en ligne");
    titles.add(t); descs.add(d);
    if (problems.length) pageErrors.push(p + " : " + problems.join(", "));
  }
  ok(!pageErrors.length, `${own.length} pages : 200, titre et description uniques, un seul h1, canonical, JSON-LD, og:image, alt, aucun script en ligne`, pageErrors);
  const home = await anon.get("/");
  const ldHome = JSON.stringify([...home.text.matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)].map(m => JSON.parse(m[1])));
  ok(/"Person"/.test(ldHome) && /"ProfessionalService"/.test(ldHome), "accueil : données structurées Person et ProfessionalService");
  const h1Text = ((home.text.match(/<h1[^>]*>([\s\S]*?)<\/h1>/) || [])[1] || "").replace(/<[^>]+>/g, "").replace(/\s+/g, " ").trim();
  const roles = (home.text.match(/<details[ >]/g) || []).length;
  const caseLinks = ["build-prom", "rotinia", "elbahi-ferti"].filter(s => home.text.includes('href="/realisations/' + s + '"'));
  ok(h1Text === "Graphiste à mes débuts. Marketeur par expérience. Entrepreneur par conviction." && roles === 6 && caseLinks.length === 3 && home.text.includes('href="/prochaine-etape"') && /<img[^>]+portrait/.test(home.text), "accueil (maquette) : titre, trois expériences reliées à leur étude de cas, parcours en 6 étapes, photo réelle, lien « Prochaine étape », sans JavaScript", { h1Text, roles, caseLinks });
  const nx = await anon.get("/prochaine-etape");
  ok(nx.status === 200 && nx.text.includes('href="/contact"') && nx.text.includes('href="/diagnostic"') && nx.text.includes('href="/contact?besoin=diagnostic"') && /wa\.me\//.test(nx.text) && /<ol class="steps/.test(nx.text), "prochaine étape : projet défini → contact, priorités → diagnostic, WhatsApp, étapes après le message");
  const apr = await anon.get("/approche");
  ok((apr.text.match(/data-level="\d"/g) || []).length === 4 && (apr.text.match(/data-text="(physical|\d)"/g) || []).length === 5 && /id="effort"[^>]*value="2"/.test(apr.text) && (apr.text.match(/<article id="[a-z-]+"/g) || []).length === 6, "approche : démonstration (textes et niveaux dans le HTML) et six étapes", apr.status);
  const sv = await anon.get("/services");
  ok((sv.text.match(/<article class="m-svc" id="[a-z-]+"/g) || []).length === 4 && (sv.text.match(/href="\/contact\?besoin=[a-z-]+"/g) || []).length >= 4, "solutions : quatre objectifs, chacun avec « En discuter » vers le contact pré-rempli");
  const ctc = await anon.get("/contact");
  ok(ctc.text.includes('href="mailto:contact@dehini.com"') && !/dehinimohammed/.test(ctc.text + home.text), "email public : contact@dehini.com (aucune autre adresse affichée)");
  const pre = await anon.get("/contact?situation=temps");
  ok(pre.status === 200 && /class="sit-recap"/.test(pre.text) && /value="ia-automatisation"[^>]*checked/.test(pre.text) && /value="automatiser"[^>]*checked/.test(pre.text), "contact depuis une situation : rappel de la situation et besoin + objectif présélectionnés");
  const badSit = await anon.get("/contact?situation=%3Cscript%3E");
  ok(badSit.status === 200 && !/sit-recap/.test(badSit.text) && !/<script>/.test(badSit.text), "contact : situation inconnue ignorée");
  ok(!/fetch\(["']\/?data\.json/.test(home.text), "aucune dépendance à data.json côté navigateur");
  const svc = await anon.get("/services/strategie-branding");
  ok(/"@type":"Service"/.test(svc.text.replace(/\s/g, "")) && /"BreadcrumbList"/.test(svc.text), "page de service : JSON-LD Service et fil d'Ariane");
  const h = home.headers;
  ok(/default-src 'self'/.test(h["content-security-policy"] || "") && h["x-content-type-options"] === "nosniff" && h["x-frame-options"] === "SAMEORIGIN" && /strict-origin/.test(h["referrer-policy"] || ""), "en-têtes de sécurité (CSP, nosniff, frame, referrer)");
  ok(!/https:\/\/(www\.googletagmanager|connect\.facebook)/.test(h["content-security-policy"]), "CSP : aucun traceur autorisé tant qu'aucun n'est configuré");

  section("Adresses, redirections et autres plateformes");
  const r301 = await anon.get("/index.html");
  ok(r301.status === 301 && /\/$/.test(r301.headers.location), "ancienne /index.html → / (301)");
  const rSlash = await anon.get("/approche/?utm_source=x");
  ok(rSlash.status === 301 && /\/approche\?utm_source=x$/.test(rSlash.headers.location), "barre finale retirée, paramètres conservés (301)");
  const nf = await anon.get("/page-inexistante");
  ok(nf.status === 404 && /noindex/.test(nf.text) && nf.text.includes("Diagnostic digital gratuit"), "404 soignée, non indexée, avec liens utiles");
  ok((await anon.get("/insights/brouillon-invisible")).status === 404, "article inexistant ou brouillon : 404");
  for (const p of ["/site/lib/bootstrap.php", "/site/views/home.php", "/site/config.php", "/admin/config.php", "/deploy.sh", "/HANDOFF.md"]) {
    ok((await anon.get(p)).status === 403, "interdit : " + p);
  }
  ok((await anon.get("/site/assets/site.css")).status === 200, "fichiers statiques du site servis");
  ok(/Studioma/i.test((await anon.get("/studioma/")).text), "/studioma/ reste servi par Studioma");
  ok((await anon.get("/impact/")).status === 200, "/impact/ reste servi par le défi Impact");
  ok((await anon.get("/favicon.ico")).status === 200, "favicon.ico");

  /* ---------------------------------------------------------------- protections des formulaires */
  section("Formulaires : protections serveur");
  ok((await anon.get("/api/lead")).status === 405, "API : GET refusé");
  ok((await anon.post("/api/lead", { form: { name: "x" } })).status === 403, "API : JSON obligatoire");
  ok((await anon.post("/api/lead", { json: { name: "x" }, headers: { Origin: "https://evil.example" } })).status === 403, "API : autre origine refusée");
  const dPage = await anon.get("/diagnostic");
  const tFresh = tokenOf(dPage.text);
  ok(tFresh !== "", "jeton horodaté présent dans le formulaire");
  const tooFast = await anon.post("/diagnostic", { form: Object.assign({ t: tFresh, step: "answers" }, answersAll(2)) });
  ok(tooFast.status === 422 && /trop vite/.test(tooFast.text), "diagnostic envoyé trop vite : refusé");
  const hp = await anon.post("/contact", { form: { t: tFresh, website: "http://spam", name: "Robot", company: "Spam", email: "r@spam.io", sector: "autre", "needs[]": "strategie-branding", consent: "1" } });
  ok(hp.status === 303 && /\/merci/.test(hp.headers.location), "piège à robots : faux succès, rien d'enregistré");
  const xo = await anon.post("/contact", { form: { t: tFresh, name: "X" }, headers: { Origin: "https://evil.example" } });
  ok(xo.status === 422 && /Envoi refusé/.test(xo.text), "formulaire posté depuis un autre site : refusé");
  await sleep(5200);
  const missing = Object.assign({ t: tFresh, step: "answers" }, answersAll(2));
  delete missing.o2;
  const rMiss = await anon.post("/diagnostic", { form: missing });
  ok(rMiss.status === 422 && /1 sans réponse/.test(rMiss.text), "diagnostic incomplet : message clair, réponses conservées", rMiss.status);
  ok(/name="p1" value="2" required checked/.test(rMiss.text), "réponses déjà données conservées après l'erreur");
  const badLead = await anon.post("/contact", { form: { t: tFresh, name: "A", email: "pas-un-email" } });
  ok(badLead.status === 422 && /aria-invalid="true"/.test(badLead.text) && /Adresse email invalide/.test(badLead.text), "demande invalide : erreurs par champ (aria-invalid)");
  const noJs = await anon.post("/diagnostic", { form: Object.assign({ t: tFresh, step: "answers", sector: "industrie", size: "10-49", target: "b2b", utm_source: "test-nojs" }, answersAll(1)) });
  ok(noJs.status === 200 && /class="res-gauge/.test(noJs.text) && /<span>33<\/span><small>\/100/.test(noJs.text), "diagnostic complet sans JavaScript : résultat 33/100 calculé par le serveur", (noJs.text.match(/g-num.{0,40}/) || [])[0]);
  ok(/pas une certification|indicati/i.test(noJs.text), "résultat présenté comme indicatif");

  /* ---------------------------------------------------------------- admin : connexion et réglages */
  section("Admin : connexion, réglages");
  ok((await adm.admin("leads")).status === 401, "admin : accès refusé sans connexion");
  ok((await adm.post("/admin/api.php?action=login", { json: { password: "faux" } })).status === 401, "admin : mauvais mot de passe refusé");
  const login = await adm.post("/admin/api.php?action=login", { json: { password: "mot-de-passe-test" } });
  adm.csrf = login.json && login.json.csrf;
  ok(login.status === 200 && login.json.site === true, "admin : connexion, outils du site détectés");
  const admCookie = [].concat(login.headers["set-cookie"] || []).filter(h => /^dehini_admin=(?!deleted;)[^;]+/.test(h)).pop() || "";
  ok(/HttpOnly/i.test(admCookie) && /SameSite=Lax/i.test(admCookie) && /path=\/(;|$)/i.test(admCookie), "cookie de session HttpOnly, SameSite=Lax, chemin / (partagé avec les autres plateformes)", admCookie);
  ok((await adm.post("/admin/api.php?action=settings_save", { json: { values: { meta_pixel_id: "123456789012" } } })).status === 403, "écriture sans jeton CSRF refusée");
  const badSet = await adm.admin("settings_save", { values: { gtm_id: "\"><script>" } });
  ok(badSet.status === 422 && badSet.json.errors.gtm_id, "réglage invalide refusé avec message");
  const set = await adm.admin("settings_save", { values: { meta_pixel_id: "123456789012", ga4_id: "G-TEST1234", booking_url: "https://calendly.com/exemple" } });
  ok(set.status === 200 && set.json.values.meta_pixel_id === "123456789012", "réglages Pixel, GA4 et rendez-vous enregistrés");
  const st = await adm.admin("settings");
  ok(st.json && st.json.capi_token === false && !("token" in st.json.values), "aucun secret renvoyé par l'admin");
  const csp2 = (await anon.get("/")).headers["content-security-policy"];
  ok(/connect\.facebook\.net/.test(csp2) && /googletagmanager/.test(csp2), "CSP élargie aux seuls traceurs configurés");
  const dataJson = await adm.admin("data");
  ok(dataJson.status === 200 && dataJson.json && dataJson.json.hero, "admin data.json : toujours éditable (rien de cassé)");
  // Deux cookies « dehini_admin » (un ancien, d'une version précédente, envoyé en premier) : avant le 12 décembre,
  // PHP ne lisait que le premier et l'admin répondait « Session expirée » juste après la connexion.
  const dupHttp = await new Client().get("/admin/api.php?action=data", { headers: { Cookie: "dehini_admin=ancienidentifiant0000000000000002; dehini_admin=" + adm.jar.dehini_admin } });
  const dupSet = (dupHttp.headers["set-cookie"] || []).join(" // ");
  ok(dupHttp.status === 200 && /path=\/admin\/;/.test(dupSet) && /Max-Age=0/.test(dupSet), "admin : avec deux cookies de session, celui qui est connecté est retenu et l'ancien effacé", dupHttp.status + " " + dupSet);
  const outC = new Client();
  await outC.post("/admin/api.php?action=login", { json: { password: "mot-de-passe-test" } });
  const out = await outC.post("/admin/api.php?action=logout", { json: {} });
  const outSet = [].concat(out.headers["set-cookie"] || []);
  ok(out.status === 200 && outSet.some(h => /^dehini_admin=deleted;/.test(h) && /path=\/;/.test(h) && !/domain=/i.test(h)) && !outSet.some(h => /^dehini_admin=(?!deleted;)[^;]+/.test(h)), "admin : la déconnexion efface aussi le cookie de session lui-même", outSet.join(" // "));

  /* ---------------------------------------------------------------- langues et réalisations */
  section("Langues (fr, en, ar) et réalisations");
  const en = await anon.get("/en");
  ok(en.status === 200 && /<html lang="en" dir="ltr">/.test(en.text) && /Marketer by experience/.test(en.text) && /hreflang="ar" href="[^"]*\/ar"/.test(en.text) && /rel="canonical" href="[^"]*\/en"/.test(en.text), "anglais : accueil traduit, canonical et hreflang fr / en / ar");
  const arR = await anon.get("/ar/realisations");
  ok(arR.status === 200 && /<html lang="ar" dir="rtl">/.test(arR.text) && /أفكار تحوّلت/.test(arR.text) && /مشاريعي/.test(arR.text), "arabe : « Mes projets » traduit, de droite à gauche");
  const trPages = await Promise.all(["/en/approche", "/en/services", "/en/prochaine-etape", "/ar/approche", "/ar/services", "/ar/prochaine-etape"].map(p => anon.get(p)));
  ok(trPages.every(r => r.status === 200) && /Who gets seen first\?/.test(trPages[0].text) && /What is your/.test(trPages[1].text) && /Take the free diagnostic/.test(trPages[2].text) && /من يُرى أولاً؟/.test(trPages[3].text) && /هدفك؟/.test(trPages[4].text) && /صف مشروعي/.test(trPages[5].text), "approche, solutions et prochaine étape traduites en anglais et en arabe", trPages.map(r => r.status));
  const untr = await anon.get("/en/a-propos");
  ok(untr.status === 302 && untr.headers.location === "/a-propos", "page pas encore traduite : version française (302)", untr.status);
  const real = await anon.get("/realisations");
  const kinds = [...real.text.matchAll(/<article class="project" id="pf-[a-z-]+" data-kind="([a-z]+)"/g)].map(m => m[1]);
  ok(kinds.length >= 9 && ["experience", "client", "product"].every(k => kinds.includes(k) && real.text.includes('data-filter="' + k + '"')) && /<div class="filters"[^>]*data-filters[^>]*hidden/.test(real.text) && /Autres travaux/.test(real.text), "mes projets : toutes les études de cas, filtres (en entreprise, client, personnels) prêts pour JavaScript, autres travaux conservés", kinds);
  const smL = await anon.get("/sitemap.xml");
  ok(/\/en\/realisations</.test(smL.text) && /\/ar\/contact</.test(smL.text), "plan du site : pages en et ar");
  const tr0 = await adm.admin("i18n");
  ok(tr0.status === 200 && tr0.json.rows.length > 300, "admin traductions : liste des textes", tr0.status);
  const trs = await adm.admin("i18n_save", { en: { "Mes projets": "Selected work" }, ar: { "Phrase inconnue": "x" } });
  ok(trs.status === 200 && /Selected work/.test((await anon.get("/en")).text), "admin traductions : correction visible sur /en (phrases inconnues ignorées)", trs.status);
  await adm.admin("i18n_save", { en: { "Mes projets": "" } });
  ok(/My projects/.test((await anon.get("/en")).text), "admin traductions : case vidée = traduction d'origine");

  /* ---------------------------------------------------------------- navigateur */
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 860 } });
  const thirdParty = [];
  await ctx.route(/https:\/\/(www\.googletagmanager\.com|connect\.facebook\.net|www\.facebook\.com|.*google-analytics\.com)\//, route => {
    thirdParty.push(route.request().url());
    const u = route.request().url();
    if (/fbevents\.js/.test(u)) return route.fulfill({ contentType: "application/javascript", body: "window.__fbLoaded=true;" });
    if (/gtag\/js/.test(u)) return route.fulfill({ contentType: "application/javascript", body: "window.__gaLoaded=true;" });
    return route.fulfill({ status: 204, body: "" });
  });
  const page = await ctx.newPage();
  const consoleErr = [];
  page.on("console", m => { if (m.type() === "error") consoleErr.push(m.text()); });
  // Chromium signale parfois l'abandon d'une transition de page CSS (@view-transition) quand le test enchaîne
  // les navigations plus vite qu'un visiteur : ce n'est pas une erreur du code du site, on l'ignore.
  page.on("pageerror", e => { if (!/Transition was aborted/.test(e.message) && !(e.name === "AbortError" && /ViewTransition/.test(e.message))) consoleErr.push(e.message); });

  section("Navigateur : consentement et provenance");
  await page.goto(BASE + "/?utm_source=linkedin&utm_medium=paid&utm_campaign=essai-2027", { waitUntil: "networkidle" });
  ok(await page.isVisible("#consent"), "bandeau de consentement affiché (traceurs configurés)");
  ok(thirdParty.length === 0, "aucun script Google ou Meta avant le choix du visiteur", thirdParty);
  await page.click("[data-consent-none]");
  await page.reload({ waitUntil: "networkidle" });
  ok(!(await page.isVisible("#consent")) && thirdParty.length === 0, "refus : bandeau fermé, toujours aucun traceur chargé", thirdParty);
  await page.click("[data-consent-open]");
  await page.click("[data-consent-all]");
  await page.waitForTimeout(600);
  ok(thirdParty.some(u => /fbevents/.test(u)) && thirdParty.some(u => /gtag\/js/.test(u)), "accord : Pixel et GA4 chargés", thirdParty);
  const attr = await page.evaluate(() => localStorage.getItem("dh_attr"));
  ok(/linkedin/.test(attr || "") && /essai-2027/.test(attr || ""), "provenance (UTM) mémorisée dans le navigateur", attr);
  const toProjects = await Promise.all([page.waitForURL(/\/realisations$/, { timeout: 8000 }), page.click('a[data-track="projects_cta"]')]).then(() => true, () => false);
  ok(toProjects, "accueil : « Explorer mes projets » → Mes projets", page.url());
  await page.click('[data-filter="client"]');
  const shown = await page.$$eval(".project", a => a.filter(e => !e.hidden).map(e => e.dataset.kind));
  ok(shown.length > 0 && shown.every(k => k === "client") && await page.getAttribute('[data-filter="client"]', "aria-pressed") === "true", "mes projets : filtre « Pour un client »", shown);
  await page.click('[data-filter=""]');
  ok(await page.$$eval(".project", a => a.every(e => !e.hidden)), "mes projets : « Tous les projets » réaffiche tout");
  await page.goto(BASE + "/approche", { waitUntil: "networkidle" });
  await page.click('[data-mode="digital"]');
  await page.fill("#effort", "0");
  await page.dispatchEvent("#effort", "input");
  const demo = await page.evaluate(() => ({ mode: document.querySelector("[data-demo]").dataset.mode, lvl: document.querySelector("[data-level-out]").textContent.trim(), me: document.querySelector(".bar.is-me i").style.width, txt: document.querySelector("[data-explain]").textContent }));
  ok(demo.mode === "digital" && demo.lvl === "absente" && demo.me === "4%" && /Sans présence en ligne/.test(demo.txt), "approche : démonstration interactive (en ligne, curseur au minimum)", demo);
  // anciens liens de l'accueil (situations, schéma) : une adresse avec paramètre force un vrai chargement
  await page.goto(BASE + "/?ancien=1#s-temps", { waitUntil: "networkidle" });
  const toSit = await page.waitForURL(/\/contact\?situation=temps/, { timeout: 8000 }).then(() => true, () => false);
  ok(toSit && await page.isChecked('input[name="needs[]"][value="ia-automatisation"]') && await page.isChecked('input[name="goals[]"][value="automatiser"]'), "ancien lien d'une situation (/#s-temps) → contact pré-rempli", page.url());
  await page.goto(BASE + "/?ancien=2#situations", { waitUntil: "networkidle" });
  const toNext = await page.waitForURL(/\/prochaine-etape$/, { timeout: 8000 }).then(() => true, () => false);
  ok(toNext, "ancien lien #situations → Prochaine étape", page.url());
  await page.goto(BASE + "/?ancien=3#projets", { waitUntil: "networkidle" });
  ok(new URL(page.url()).pathname === "/realisations", "ancien lien #projets → /realisations", page.url());

  section("Navigateur : demande de collaboration");
  await page.goto(BASE + "/contact", { waitUntil: "networkidle" });
  await page.click('button[type="submit"]');
  ok(await page.locator('[aria-invalid="true"]').count() >= 3 && new URL(page.url()).pathname === "/contact", "validation dans le navigateur avant envoi");
  await page.fill("#f-name", "Nadia Test");
  await page.fill("#f-company", "Atelier Essai");
  await page.selectOption("#f-sector", "industrie");
  await page.check('input[name="needs[]"][value="strategie-branding"]');
  await page.check('input[name="needs[]"][value="marketing-acquisition"]');
  await page.fill("#f-email", "nadia@exemple.dz");
  await page.fill("#f-phone", "0550 12 34 56");
  await page.check('input[name="contact_pref"][value="whatsapp"]');
  await page.fill("#f-message", "Nous voulons mieux expliquer notre offre <b>B2B</b>.");
  await page.check('input[name="consent"]');
  await page.waitForTimeout(3200);
  await Promise.all([page.waitForURL(/\/merci/), page.click('button[type="submit"]')]);
  ok(/\/merci\?type=contact/.test(page.url()), "envoi → page de confirmation");
  await page.waitForTimeout(500);
  const conv = await page.evaluate(() => sessionStorage.getItem("dh_conv"));
  ok(conv === null, "conversion déclenchée une seule fois sur la page de confirmation");
  const mails = lines("mail.jsonl");
  const m1 = mails.find(m => /Atelier Essai/.test(m.subject + m.text));
  ok(m1 && m1.reply_to === "nadia@exemple.dz" && /linkedin/.test(m1.text), "alerte email envoyée (réponse directe au prospect, provenance indiquée)", m1);
  const metaEv = lines("meta.jsonl").flatMap(x => x.data);
  const lead = metaEv.find(e => e.event_name === "Lead");
  ok(lead && /^dh\.lead\.[a-f0-9]{16}$/.test(lead.event_id), "API Conversions : événement Lead (identifiant partagé avec le Pixel)", lead);
  ok(lead && !JSON.stringify(lead).includes("nadia") && !JSON.stringify(lead).includes("0550"), "API Conversions : ni email ni téléphone envoyés à Meta");

  section("Navigateur : diagnostic pas à pas");
  await page.goto(BASE + "/diagnostic", { waitUntil: "networkidle" });
  ok(await page.isHidden("[data-submit]") && await page.isHidden("[data-prev]"), "première étape : ni « Voir mon résultat » ni « Précédent »");
  await page.selectOption("#f-sector", "commerce");
  await page.click("[data-next]");
  await page.click("[data-next]");
  ok(await page.locator(".dq-step.is-on .f-err").isVisible(), "étape sans réponse : message d'erreur, pas d'avance");
  for (let s = 1; s <= 8; s++) {
    const step = page.locator(".dq-step.is-on");
    const qs = step.locator(".dq");
    for (let i = 0; i < await qs.count(); i++) await qs.nth(i).locator(".dq-opt").nth((s + i) % 4).click();
    if (s < 8) await page.click("[data-next]");
  }
  ok(await page.isVisible("[data-submit]"), "dernière étape : bouton « Voir mon résultat »");
  await page.waitForTimeout(1500);
  await Promise.all([page.waitForLoadState("networkidle"), page.click("[data-submit]")]);
  ok(await page.isVisible(".res-gauge") && (await page.locator(".prio-list li").count()) === 3, "résultat : jauge et trois axes prioritaires");
  const dc = lines("meta.jsonl").flatMap(x => x.data).find(e => e.event_name === "DiagnosticComplete");
  ok(dc && /^dh\.diagnosticcomplete\.[a-f0-9]{16}$/.test(dc.event_id), "API Conversions : DiagnosticComplete", dc);
  await page.fill("#f-name", "Karim Diag");
  await page.fill("#f-company", "Commerce Essai");
  await page.fill("#f-email", "karim@exemple.dz");
  await page.check('input[name="consent"]');
  await page.waitForTimeout(3200);
  await Promise.all([page.waitForURL(/\/merci/), page.click('form[data-lead] button[type="submit"]')]);
  ok(/type=diagnostic/.test(page.url()), "demande d'analyse après le diagnostic → confirmation");

  section("Admin : suivi des demandes");
  const leads = await adm.admin("leads", undefined, "&status=");
  const L = leads.json.leads;
  const lc = L.find(l => l.company === "Atelier Essai");
  const ld = L.find(l => l.company === "Commerce Essai");
  ok(L.length === 2, "deux demandes enregistrées (le robot et les envois refusés ne comptent pas)", L.map(l => l.company));
  ok(lc && lc.utm_source === "linkedin" && lc.utm_campaign === "essai-2027" && lc.source && /utm_source=linkedin/.test(lc.landing) && lc.status === "new", "provenance complète : source, campagne, page d'arrivée ; statut « Nouvelle »", lc);
  ok(lc && lc.message.includes("<b>B2B</b>"), "texte du prospect stocké tel quel (échappé à l'affichage)");
  ok(ld && ld.kind === "diagnostic" && ld.score !== null && ld.sector === "commerce", "demande liée au diagnostic : score et secteur repris", ld);
  const det = await adm.admin("lead", undefined, "&id=" + ld.id);
  ok(det.json.diag && det.json.diag.dims.length === 8, "fiche : détail du diagnostic par dimension");
  const upd = await adm.admin("lead_update", { id: lc.id, status: "contacted", notes: "Rappel prévu mardi" });
  ok(upd.status === 200 && upd.json.lead.status === "contacted", "changement de statut et notes");
  const hist = await adm.admin("lead", undefined, "&id=" + lc.id);
  ok(hist.json.log.some(x => /Contactée/.test(x.detail)), "historique du suivi");
  const csv = await adm.get("/admin/api.php?action=leads_csv");
  ok(/text\/csv/.test(csv.headers["content-type"]) && csv.text.includes("Atelier Essai") && csv.text.includes("utm_campaign"), "export CSV");
  const diags = await adm.admin("diagnostics");
  ok(diags.json.count >= 2 && diags.json.with_lead === 1 && diags.json.dims.length === 8, "statistiques des diagnostics", diags.json && diags.json.count);

  section("Admin : articles (Insights)");
  const bad = await adm.admin("post_save", { title: "x", body: "court" });
  ok(bad.status === 422, "article incomplet refusé");
  const draft = await adm.admin("post_save", { title: "Brouillon de test", body: "Un texte de brouillon suffisamment long pour être enregistré.", status: "draft" });
  ok(draft.status === 200 && (await anon.get("/insights/" + draft.json.post.slug)).status === 404, "brouillon invisible sur le site");
  const pub = await adm.admin("post_save", { title: "Visibilité digitale : un test", category: "visibilite", excerpt: "Résumé de l'article de test pour Google et les partages.", body: "## Intertitre\n\nUn paragraphe avec **gras** et <script>alert(1)</script>.\n\n- point un\n- point deux", status: "published" });
  ok(pub.status === 200 && pub.json.post.slug === "visibilite-digitale-un-test", "article publié");
  const art = await anon.get("/insights/visibilite-digitale-un-test");
  ok(art.status === 200 && /"Article"|"BlogPosting"/.test(art.text) && !art.text.includes("<script>alert") && /<h2/.test(art.text), "page de l'article : adresse propre, JSON-LD Article, contenu échappé");
  ok((await anon.get("/sitemap.xml")).text.includes("/insights/visibilite-digitale-un-test"), "article publié ajouté au plan du site");
  ok((await anon.get("/insights?categorie=visibilite")).text.includes("Visibilité digitale : un test"), "filtre par catégorie");
  ok((await adm.admin("post_delete", { id: draft.json.post.id })).status === 200, "suppression d'un article");

  section("Navigateur : réalisations (aperçu en direct, lecteur PDF)");
  const up = await new Promise((resolve, reject) => {
    const boundary = "----dhtest" + Date.now();
    const pdf = fs.readFileSync(path.join(DIR, "test.pdf"));
    const body = Buffer.concat([
      Buffer.from(`--${boundary}\r\nContent-Disposition: form-data; name="csrf"\r\n\r\n${adm.csrf}\r\n--${boundary}\r\nContent-Disposition: form-data; name="file"; filename="t.pdf"\r\nContent-Type: application/pdf\r\n\r\n`),
      pdf, Buffer.from(`\r\n--${boundary}--\r\n`)]);
    const r = http.request({ host: U.hostname, port: U.port, path: "/admin/api.php?action=upload", method: "POST", headers: { "Content-Type": "multipart/form-data; boundary=" + boundary, "Content-Length": body.length, Cookie: Object.entries(adm.jar).map(([k, v]) => k + "=" + v).join("; ") } }, res => { let t = ""; res.on("data", c => t += c); res.on("end", () => resolve(JSON.parse(t))); });
    r.on("error", reject); r.write(body); r.end();
  });
  const data = dataJson.json;
  data.projects = [{ title: "Catalogue ELBAHI FERTI", desc: "Document de test.", tag: "Marque", icon: "file", stack: ["PDF"], pdf: up.url }];
  ok((await adm.admin("save", { data })).status === 200, "admin : projet avec PDF enregistré dans data.json");
  await page.goto(BASE + "/realisations", { waitUntil: "networkidle" });
  await page.click('[data-live="/studioma/"]');
  ok(await page.isVisible("dialog#live") && /\/studioma\//.test(await page.getAttribute("#lv-iframe", "src") || ""), "aperçu en direct : Studioma dans une fenêtre intégrée");
  await page.click("dialog#live [data-close]");
  const readBtn = page.locator('#pf-elbahi-ferti [data-read]');
  ok(await readBtn.count() === 1, "vitrine : bouton « Feuilleter le PDF » associé à la bonne plateforme");
  try {
    await readBtn.click();
    await page.waitForFunction(() => /\d+\s*\/\s*2/.test(document.querySelector("#rd-count")?.textContent || ""), null, { timeout: 20000 });
    ok(true, "lecteur PDF : document chargé (2 pages) via PDF.js");
  } catch (e) {
    ok(false, "lecteur PDF : document chargé (2 pages) via PDF.js", (await page.textContent("#rd-msg").catch(() => "")) || e.message);
  }
  ok(!consoleErr.length, "aucune erreur JavaScript pendant le parcours", consoleErr);

  section("Navigateur : écrans de l'admin");
  const admCtx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const pa = await admCtx.newPage();
  const admErr = [];
  pa.on("pageerror", e => admErr.push(e.message));
  await pa.goto(BASE + "/admin/", { waitUntil: "load" });
  await pa.fill("#pw", "mot-de-passe-test");
  await pa.click("#loginForm button");
  await pa.waitForSelector(".tab.on .crm-table tr[data-id]");
  ok(await pa.isHidden("#saveBtn") && /\d/.test(await pa.textContent("#leadsBadge")), "admin : onglet Demandes par défaut, badge des nouvelles demandes");
  await pa.click(".tab.on .crm-table tr[data-id]");
  await pa.waitForSelector(".crm-drawer h2");
  const drawer = await pa.evaluate(() => {
    const h = document.querySelector(".crm-drawer h2"), dd = document.querySelector(".crm-drawer dd");
    return { text: h.textContent.trim(), color: getComputedStyle(h).color, bg: getComputedStyle(h.closest(".crm-drawer")).backgroundColor, dd: dd ? getComputedStyle(dd).color : "" };
  });
  ok(drawer.text.length > 2 && drawer.color !== drawer.bg && drawer.dd !== drawer.bg, "admin : fiche d'une demande lisible (texte sombre sur fond clair)", drawer);
  await pa.keyboard.press("Escape");
  await pa.click('#tabsNav a[data-tab="hero"]');
  ok(await pa.isVisible("#saveBtn"), "admin : le bouton Enregistrer revient sur les onglets data.json");
  ok(!admErr.length, "admin : aucune erreur JavaScript", admErr);
  await admCtx.close();
  // Navigateur déjà utilisé, avec un ancien cookie de session en double sur /admin/ (cas réel du 12 décembre).
  const dupCtx = await browser.newContext();
  await dupCtx.addCookies([{ name: "dehini_admin", value: "ancienidentifiant0000000000000001", url: BASE + "/admin/" }]);
  const pd = await dupCtx.newPage();
  await pd.goto(BASE + "/admin/");
  await pd.fill("#pw", "mot-de-passe-test");
  await pd.click("#loginForm button");
  const dupIn = await pd.waitForSelector("#appView:not(.hidden)", { timeout: 6000 }).then(() => true, () => false);
  const dupLeft = (await dupCtx.cookies()).filter(c => c.name === "dehini_admin").map(c => c.path);
  ok(dupIn && dupLeft.length === 1 && dupLeft[0] === "/", "admin : un ancien cookie de session en double n'empêche plus la connexion, et il est effacé", { dupIn, dupLeft });
  await dupCtx.close();

  section("Navigateur : sans JavaScript et sur mobile");
  const noJsCtx = await browser.newContext({ javaScriptEnabled: false });
  const pj = await noJsCtx.newPage();
  await pj.goto(BASE + "/diagnostic");
  ok(await pj.locator(".dq-step").count() === 9 && await pj.isVisible('.dq-step[data-step="8"]'), "sans JavaScript : tout le questionnaire est visible");
  await pj.goto(BASE + "/");
  ok(await pj.isVisible(".roles details[open] p") && await pj.locator(".roles summary").count() === 6, "sans JavaScript : parcours lisible (première étape ouverte, six étapes)");
  await pj.goto(BASE + "/realisations");
  ok(await pj.isHidden("[data-live]") && await pj.isHidden("[data-filters]") && await pj.$$eval(".project", a => a.length >= 9 && a.every(e => !e.hidden)), "sans JavaScript : tous les projets lisibles, filtres et boutons interactifs masqués");
  await pj.goto(BASE + "/approche");
  ok(await pj.isVisible("[data-explain]") && /réseau commercial étendu/.test(await pj.textContent("[data-explain]")), "sans JavaScript : démonstration de l'approche expliquée en texte");
  await noJsCtx.close();
  const mob = await browser.newContext({ ...devices["iPhone 13"] });
  const pm = await mob.newPage();
  const over = [];
  for (const p of ["/", "/approche", "/services", "/services/ecosysteme-digital", "/realisations", "/realisations/yinvesti", "/a-propos", "/diagnostic", "/contact", "/prochaine-etape", "/insights", "/ar/", "/ar/services"]) {
    await pm.goto(BASE + p, { waitUntil: "domcontentloaded" });
    if (await pm.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1)) over.push(p);
  }
  ok(!over.length, "mobile : aucun débordement horizontal", over);
  await pm.goto(BASE + "/");
  await pm.click(".menu-btn");
  ok(await pm.isVisible("#main-nav a[href='/realisations']") && await pm.getAttribute(".menu-btn", "aria-expanded") === "true" && await pm.isVisible(".menu-btn .ml-close") && await pm.isHidden(".menu-btn .ml-open"), "mobile : menu ouvert, accessible, libellé « Fermer »");
  await pm.click("main");
  ok(await pm.getAttribute(".menu-btn", "aria-expanded") === "false", "mobile : un clic hors de l'en-tête referme le menu");
  await mob.close();

  section("Limites d'envoi");
  let limited = false;
  for (let i = 0; i < 6 && !limited; i++) {
    const p0 = await anon.get("/contact");
    const tk = tokenOf(p0.text);
    await sleep(3100);
    const r = await anon.post("/contact", { form: { t: tk, name: "Essai " + i, company: "Limite " + i, email: `limite${i}@exemple.dz`, sector: "autre", "needs[]": "ia-automatisation", consent: "1" } });
    if (r.status === 422 && /Plusieurs demandes/.test(r.text)) limited = true;
  }
  ok(limited, "trop de demandes depuis la même connexion : limitées");

  await browser.close();
  console.log("\n" + (failed ? `ÉCHEC : ${failed} test(s) en échec, ${passed} réussi(s)` : `OK : ${passed} tests de bout en bout réussis`));
  process.exit(failed ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
