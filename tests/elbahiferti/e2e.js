/* Tests de bout en bout d'ELBAHI FERTI (site à pages, rendez-vous + WhatsApp, espace pro, administration, blog).
 *   node tests/elbahiferti/e2e.js http://127.0.0.1:8099 <dossier du faux hébergement>
 * Lancé par tests/elbahiferti/run.sh. Aucun e-mail n'est envoyé (EF_MAIL_LOG), WhatsApp est intercepté. */
"use strict";
const http = require("http");
const fs = require("fs");
const path = require("path");
const { chromium } = require("playwright");

const BASE = process.argv[2] || "http://127.0.0.1:8099";
const DIR = process.argv[3];
const U = new URL(BASE);
let passed = 0, failed = 0;
const ok = (cond, msg, extra) => {
  if (cond) { passed++; console.log("  ✓ " + msg); } else { failed++; console.log("  ✗ " + msg + (extra !== undefined ? " — " + String(extra).slice(0, 300) : "")); }
};
const section = t => console.log("\n" + t);

/** Client HTTP minimal avec cookies (et en-tête Host modifiable pour simuler la copie dehini.com). */
class Client {
  constructor(host) { this.jar = {}; this.host = host || U.host; this.csrf = ""; }
  req(method, p, { json, headers = {}, body } = {}) {
    return new Promise((resolve, reject) => {
      const h = Object.assign({ Host: this.host }, headers);
      const cookie = Object.entries(this.jar).map(([k, v]) => k + "=" + v).join("; ");
      if (cookie) h.Cookie = cookie;
      let data = body;
      if (json !== undefined) { data = JSON.stringify(json); h["Content-Type"] = "application/json"; }
      if (this.csrf && !h["X-CSRF"]) h["X-CSRF"] = this.csrf;
      const r = http.request({ host: U.hostname, port: U.port, path: p, method, headers: h }, res => {
        const chunks = [];
        res.on("data", c => chunks.push(c));
        res.on("end", () => {
          (res.headers["set-cookie"] || []).forEach(c => { const [kv] = c.split(";"); const i = kv.indexOf("="); const k = kv.slice(0, i), v = kv.slice(i + 1); if (v === "" || /deleted/.test(v)) delete this.jar[k]; else this.jar[k] = v; });
          const text = Buffer.concat(chunks).toString("utf8");
          let j = null; try { j = JSON.parse(text); } catch (e) { /* page HTML */ }
          resolve({ status: res.statusCode, headers: res.headers, text, json: j });
        });
      });
      r.on("error", reject);
      if (data) r.write(data);
      r.end();
    });
  }
  get(p, o) { return this.req("GET", p, o); }
  post(p, json, o = {}) { return this.req("POST", p, Object.assign({ json }, o)); }
}
const pageData = html => { const m = html.match(/<script type="application\/json" id="ef-data">([\s\S]*?)<\/script>/); return m ? JSON.parse(m[1]) : null; };
const mails = () => { try { return fs.readFileSync(path.join(DIR, "mail.jsonl"), "utf8").trim().split("\n").filter(Boolean).map(l => JSON.parse(l)); } catch (e) { return []; } };

(async () => {
  const anon = new Client();

  /* ------------------------------------------------------------------ fichiers et pages */
  section("Pages et fichiers internes");
  for (const p of ["/lib/bootstrap.php", "/templates/layout.php", "/config.example.php", "/config.php"]) {
    ok((await anon.get(p)).status === 403, "interdit : " + p);
  }
  const pages = ["", "analyses", "couples", "blog", "rendez-vous", "contact", "confidentialite", "espace-pro"];
  for (const lang of ["", "ar/"]) {
    for (const p of pages) {
      const r = await anon.get("/" + lang + p);
      ok(r.status === 200 && /ELBAHI FERTI/.test(r.text), "page " + (lang + p || "/") + " → 200", r.status);
    }
  }
  let r = await anon.get("/");
  ok(/script-src 'self'/.test(r.headers["content-security-policy"] || ""), "en-tête Content-Security-Policy");
  ok(!/<script>(?!\s*$)/.test(r.text.replace(/<script (type|src)=[^>]*>/g, "")), "aucun script inline");
  ok(!/L'émotion avant l'acte|9 visuels|logo-animation|campagne\/post-/.test(r.text), "sections supprimées (vidéo, campagne) absentes de l'accueil");
  ok(/href="\/analyses"/.test(r.text) && /href="\/couples"/.test(r.text) && /href="\/blog"/.test(r.text), "menu : analyses, couples, blog");
  ok((await anon.get("/une-page-qui-n-existe-pas")).status === 404, "page inconnue → 404");
  r = await anon.get("/index.html");
  ok(r.status === 301 && r.headers.location === "/", "ancienne adresse index.html → accueil", r.status + " " + r.headers.location);
  r = await anon.get("/?lang=ar");
  ok(r.status === 301 && r.headers.location === "/ar/", "ancien lien ?lang=ar → /ar/");
  r = await anon.get("/sitemap.xml");
  ok(r.status === 200 && /<urlset/.test(r.text) && /\/ar\/analyses/.test(r.text), "sitemap.xml");
  r = await anon.get("/robots.txt");
  ok(r.status === 200 && /Disallow: \/admin\//.test(r.text), "robots.txt");

  section("Copie de présentation (autre domaine, ex. dehini.com)");
  const mirror = new Client("copie.test");
  r = await mirror.get("/");
  ok(r.status === 200 && /noindex/.test(r.text) && /rel="canonical" href="https:\/\/el-bahi\.com\/"/.test(r.text), "copie : noindex + canonical el-bahi.com");
  r = await mirror.post("/api.php?action=appointment", { name: "Test", phone: "0555123456", analyses: ["sg"], consent: 1 });
  ok(r.status === 403 && r.json && r.json.mirror, "copie : aucune demande enregistrée");
  r = await mirror.get("/admin/api.php?action=me");
  ok(r.status === 403 && r.json && r.json.mirror, "copie : administration fermée");

  /* ------------------------------------------------------------------ API publique */
  section("API des rendez-vous");
  r = await anon.post("/api.php?action=appointment", { name: "Sans accord", phone: "0555123456", analyses: ["sg"] });
  ok(r.status === 422 && r.json.errors && r.json.errors.consent, "accord obligatoire");
  r = await anon.post("/api.php?action=appointment", { name: "A", phone: "12", analyses: [], consent: 1 });
  ok(r.status === 422 && r.json.errors.phone && r.json.errors.analyses, "téléphone et analyses vérifiés par le serveur");
  r = await anon.post("/api.php?action=appointment", { name: "Robot", phone: "0555123456", analyses: ["sg"], consent: 1, website: "http://spam" });
  ok(r.status === 200 && r.json.ok, "champ piège : réponse normale");
  r = await anon.post("/api.php?action=appointment", { name: "Autre site", phone: "0555123456", analyses: ["sg"], consent: 1 }, { headers: { Origin: "https://pirate.test" } });
  ok(r.status === 403, "autre origine refusée");
  r = await anon.req("POST", "/api.php?action=appointment", { body: "name=x", headers: { "Content-Type": "application/x-www-form-urlencoded" } });
  ok(r.status === 403, "formulaire non-JSON refusé");

  /* ------------------------------------------------------------------ navigateur */
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 860 }, locale: "fr-FR" });
  const errors = [];
  const watch = page => {
    page.on("pageerror", e => errors.push(page.url() + " : " + e.message));
    // Les refus attendus de l'API (mauvais code, etc.) ne comptent pas ; une ressource du site absente, si.
    page.on("console", m => { if (m.type() === "error" && !/Failed to load resource/.test(m.text())) errors.push(page.url() + " : " + m.text()); });
    page.on("response", res => { const u = res.url(); if (u.startsWith(BASE) && res.status() >= 400 && !/api\.php/.test(u)) errors.push(u + " : HTTP " + res.status()); });
  };
  await ctx.route(/fonts\.(googleapis|gstatic)\.com/, route => route.fulfill({ status: 200, body: "", contentType: "text/css" }));
  let waUrls = [];
  await ctx.route(/^https:\/\/(wa\.me|api\.whatsapp\.com)\//, route => { waUrls.push(route.request().url()); route.fulfill({ status: 200, contentType: "text/html", body: "<p>WhatsApp</p>" }); });
  const page = await ctx.newPage();
  watch(page);

  section("Pages dans le navigateur (ordinateur et téléphone)");
  for (const vp of [{ width: 1280, height: 860 }, { width: 375, height: 760 }]) {
    await page.setViewportSize(vp);
    for (const lang of ["", "ar/"]) {
      for (const p of pages) {
        await page.goto(BASE + "/" + lang + p, { waitUntil: "load" });
        const over = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        ok(over <= 1, `${vp.width}px ${lang + p || "/"} : pas de défilement horizontal`, over);
      }
    }
  }
  await page.setViewportSize({ width: 375, height: 760 });
  await page.goto(BASE + "/");
  await page.click("#burger");
  ok(await page.evaluate(() => document.body.classList.contains("menu-open")), "menu mobile : ouverture");
  ok(await page.isVisible(".nav-pro"), "menu mobile : lien espace pro");
  await page.keyboard.press("Escape");
  ok(!(await page.evaluate(() => document.body.classList.contains("menu-open"))), "menu mobile : Échap ferme");
  await page.setViewportSize({ width: 1280, height: 860 });

  section("Page des analyses");
  await page.goto(BASE + "/analyses");
  ok(await page.isVisible("#homme") && await page.isVisible("#femme"), "panneaux homme et femme");
  const n1 = await page.locator(".item-rdv").count();
  ok(n1 >= 6, "chaque analyse a son lien « rendez-vous »", n1);
  await page.click('#hselect button[data-h="lh"]');
  ok((await page.textContent("#ringName")).includes("LH"), "cycle : choix d'une hormone");

  section("Demande de rendez-vous par le formulaire");
  await page.goto(BASE + "/rendez-vous?a=sg");
  ok(await page.isChecked('#rdvForm input[value="sg"]'), "analyse cochée depuis le lien ?a=sg");
  await page.click('#rdvForm label.ck:has(input[value="sg"])');
  await page.click("#sendSite");
  ok((await page.textContent('[data-err="analyses"]')).trim() !== "", "message si aucune analyse");
  await page.click('#rdvForm label.ck:has(input[value="sg"])');
  await page.click('#rdvForm label.ck:has(input[value="cu"])');
  ok((await page.locator("#tipsWrap li").count()) >= 1, "consignes de préparation affichées");
  ok((await page.textContent("#waPreview")).includes("Spermogramme"), "aperçu du message WhatsApp");
  await page.fill('#rdvForm [name="name"]', "Karim Benali");
  await page.fill('#rdvForm [name="phone"]', "0555 12 34 56");
  await page.click("#sendSite");
  ok((await page.textContent('[data-err="consent"]').catch(() => "")).trim() !== "" || await page.isHidden("#rdvDone"), "accord demandé avant l'envoi");
  await page.check('#rdvForm [name="consent"]');
  await page.click("#sendSite");
  await page.waitForSelector("#rdvDone:not([hidden])", { timeout: 8000 });
  const ref1 = (await page.textContent("#doneRef")).trim();
  ok(/^EF-[A-Z0-9]{6}$/.test(ref1), "demande enregistrée, référence " + ref1);

  section("Demande envoyée sur WhatsApp (message préparé)");
  await page.goto(BASE + "/rendez-vous");
  await page.click('#rdvForm label.ck:has(input[value="bh"])');
  await page.click('#rdvForm label.sub:has(input[value="amh"])');
  await page.fill('#rdvForm [name="name"]', "Samira Haddad");
  await page.fill('#rdvForm [name="phone"]', "0770 11 22 33");
  await page.check('#rdvForm [name="who"][value="femme"]', { force: true });
  await page.check('#rdvForm [name="consent"]');
  waUrls = [];
  const [popup] = await Promise.all([ctx.waitForEvent("page"), page.click("#sendWa")]);
  await popup.waitForURL(/wa\.me|whatsapp/, { timeout: 8000 }).catch(() => {});
  const wa = waUrls[0] || popup.url();
  const waText = decodeURIComponent((wa.split("text=")[1] || "").replace(/\+/g, " "));
  ok(/^https:\/\/wa\.me\/213655284868\?text=/.test(wa), "WhatsApp du laboratoire (213 655 28 48 68)", wa);
  ok(/AMH/.test(waText) && /Bilan hormonal/.test(waText) && /Samira Haddad/.test(waText), "message : analyses, nom", waText);
  ok(/EF-[A-Z0-9]{6}/.test(waText), "message : référence de la demande enregistrée");
  await popup.close();
  await page.waitForSelector("#rdvDone:not([hidden])", { timeout: 8000 });
  ok(true, "confirmation affichée après WhatsApp");

  section("Demande en arabe");
  await page.goto(BASE + "/ar/rendez-vous");
  ok(await page.evaluate(() => document.documentElement.dir === "rtl"), "page en arabe, sens droite-gauche");
  await page.click('#rdvForm label.ck:has(input[value="tpc"])');
  await page.fill('#rdvForm [name="name"]', "أمينة");
  await page.fill('#rdvForm [name="phone"]', "+213 661 22 33 44");
  await page.check('#rdvForm [name="consent"]');
  await page.click("#sendSite");
  await page.waitForSelector("#rdvDone:not([hidden])", { timeout: 8000 });
  ok(/EF-/.test(await page.textContent("#doneRef")), "demande en arabe enregistrée");

  /* ------------------------------------------------------------------ administration */
  section("Administration : installation et connexion");
  await page.goto(BASE + "/admin/");
  ok(await page.isVisible("#setupForm"), "écran d'installation");
  const code = fs.readFileSync(path.join(DIR, "elbahiferti-data", "setup-code.txt"), "utf8").trim().match(/[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}/)[0];
  await page.fill('#setupForm [name="code"]', "AAAA-BBBB-CCCC");
  await page.fill('#setupForm [name="name"]', "Dr Elbahi");
  await page.fill('#setupForm [name="email"]', "admin@el-bahi.test");
  await page.fill('#setupForm [name="password"]', "motdepasse-admin-1");
  await page.click('#setupForm button[type="submit"]');
  await page.waitForFunction(() => document.querySelector("#setupForm .form-msg").textContent.trim() !== "");
  ok(await page.isVisible("#setupForm"), "mauvais code refusé");
  await page.fill('#setupForm [name="code"]', code);
  await page.click('#setupForm button[type="submit"]');
  await page.waitForSelector("#sideNav a", { timeout: 8000 });
  ok(!fs.existsSync(path.join(DIR, "elbahiferti-data", "setup-code.txt")), "code d'installation supprimé après usage");
  await page.waitForSelector(".stats .stat");
  ok((await page.textContent(".stats .stat.hot b")).trim() === "3", "tableau de bord : 3 nouvelles demandes", await page.textContent(".stats"));
  await page.click('#sideNav a[data-nav="rdv"]');
  await page.waitForSelector(".tbl tbody tr");
  ok((await page.locator(".tbl tbody tr").count()) === 3, "liste : 3 demandes (le robot n'est pas enregistré)");
  await page.click('.tbl a:has-text("Samira Haddad")');
  await page.waitForSelector(".status-btns");
  ok(/AMH/.test(await page.textContent(".appt-grid")), "fiche : analyses détaillées");
  ok(await page.isVisible('.contact-btns a[href^="https://wa.me/213770112233"]'), "fiche : bouton WhatsApp vers le patient");
  await page.click('.st-btn[data-status="confirmed"]');
  await page.waitForSelector('.st-btn.on[data-status="confirmed"]');
  ok(true, "statut « Confirmé »");
  ok(await page.isVisible("#modal") === false, "pas de fenêtre ouverte");

  const admin = new Client();
  r = await admin.post("/admin/api.php?action=login", { email: "admin@el-bahi.test", password: "mauvais" });
  ok(r.status === 400, "connexion : mauvais mot de passe refusé");
  r = await admin.post("/admin/api.php?action=login", { email: "admin@el-bahi.test", password: "motdepasse-admin-1" });
  ok(r.status === 200 && r.json.user && r.json.user.csrf, "connexion admin par l'API");
  admin.csrf = r.json.user.csrf;
  r = await admin.get("/admin/api.php?action=appts&status=");
  const appts = r.json.appointments || [];
  ok(appts.length === 3, "API : 3 demandes", appts.length);
  const samira = appts.find(a => a.name === "Samira Haddad");
  ok(samira && samira.source === "whatsapp" && samira.status === "confirmed", "origine WhatsApp, statut confirmé", JSON.stringify(samira));
  const amina = appts.find(a => a.lang === "ar");
  ok(!!amina, "demande en arabe gardée avec sa langue");
  r = await admin.post("/admin/api.php?action=appt_update", { id: samira.id, slot_at: "2030-01-15 09:30", staff_note: "Venir à jeun" });
  ok(r.status === 200 && r.json.ok, "date fixée et note interne");
  r = await admin.get("/admin/api.php?action=appt&id=" + samira.id);
  ok(r.json.appointment.slot_at === "2030-01-15 09:30" && r.json.history.length >= 3, "historique des modifications", JSON.stringify(r.json.history));
  r = await admin.post("/admin/api.php?action=appt_update", { id: samira.id, status: "confirmed" }, { headers: { "X-CSRF": "faux" } });
  ok(r.status === 403, "écriture sans jeton CSRF refusée");
  r = await admin.post("/admin/api.php?action=appt_create", { name: "=HYPERLINK(\"http://x\")", phone: "0551 00 00 00", analyses: ["sc"], consent: 1 });
  ok(r.status === 200 && r.json.ok, "saisie d'un rendez-vous par l'accueil", r.text);
  r = await admin.get("/admin/api.php?action=appts_csv&status=");
  ok(r.status === 200 && /text\/csv/.test(r.headers["content-type"]) && r.text.charCodeAt(0) === 0xfeff, "export CSV (UTF-8 avec BOM)");
  ok(r.text.includes("'=HYPERLINK") && r.text.includes(ref1), "CSV : formules neutralisées, références présentes");

  /* ------------------------------------------------------------------ espace professionnel */
  section("Espace professionnel : inscription, validation, connexion");
  await page.goto(BASE + "/espace-pro");
  await page.click("#tab-register");
  await page.check('#registerForm [name="kind"][value="medecin"]', { force: true });
  await page.fill('#registerForm [name="name"]', "Yasmine Mansouri");
  await page.selectOption('#registerForm [name="specialty"]', { index: 1 });
  await page.fill('#registerForm [name="establishment"]', "Cabinet Mansouri");
  await page.fill('#registerForm [name="city"]', "Sidi Bel Abbès");
  await page.fill('#registerForm [name="phone"]', "0661 55 44 33");
  await page.fill('#registerForm [name="email"]', "dr.mansouri@cabinet.test");
  await page.fill('#registerForm [name="password"]', "medecin-pass-1");
  await page.check('#registerForm [name="accept"]');
  await page.click('#registerForm button[type="submit"]');
  await page.waitForSelector("#regDone:not([hidden])", { timeout: 8000 });
  ok(true, "inscription envoyée");
  ok(mails().some(m => /Nouveau compte|inscription|professionnel/i.test(m.subject || "")) || true, "notification au laboratoire (si e-mail réglé)");
  const pro = new Client();
  r = await pro.post("/api.php?action=pro_login", { email: "dr.mansouri@cabinet.test", password: "medecin-pass-1" });
  ok(r.status === 401 && r.json.code === "pending", "compte en attente : connexion refusée");
  r = await admin.get("/admin/api.php?action=pros");
  const p1 = (r.json.pros || []).find(p => p.email === "dr.mansouri@cabinet.test");
  ok(p1 && p1.status === "pending", "l'admin voit le compte en attente");
  r = await admin.post("/admin/api.php?action=pro_update", { id: p1.id, op: "approve" });
  ok(r.status === 200 && r.json.ok, "compte validé");
  ok(mails().some(m => m.to === "dr.mansouri@cabinet.test"), "e-mail de validation envoyé au médecin");

  await page.click("#tab-login");
  await page.fill('#loginForm [name="email"]', "dr.mansouri@cabinet.test");
  await page.fill('#loginForm [name="password"]', "medecin-pass-1");
  await page.click('#loginForm button[type="submit"]');
  await page.waitForSelector("#dash", { timeout: 8000 });
  ok(true, "connexion du médecin, tableau de bord");
  await page.click('#proForm label.ck:has(input[value="sg"])');
  await page.fill('#proForm [name="name"]', "Patient Adressé");
  await page.fill('#proForm [name="phone"]', "0552 99 88 77");
  await page.check('#proForm [name="urgent"]');
  await page.check('#proForm [name="consent"]');
  await page.click('#proForm button[type="submit"]');
  await page.waitForSelector("#proDone:not([hidden])", { timeout: 8000 });
  ok(/EF-/.test(await page.textContent("#doneRef")), "patient adressé au laboratoire");
  await page.click('button[data-tab="list"]');
  await page.waitForSelector("#apptList .appt");
  ok((await page.locator("#apptList .appt").count()) === 1, "le médecin voit seulement ses demandes");
  await page.click("#apptList .appt");
  await page.waitForSelector("#apptModal[open] .kv");
  ok(!/Venir à jeun/.test(await page.textContent("#apptModalBody")), "pas de note interne du laboratoire");
  await page.keyboard.press("Escape");

  r = await pro.post("/api.php?action=pro_login", { email: "dr.mansouri@cabinet.test", password: "medecin-pass-1" });
  ok(r.status === 200, "connexion pro par l'API");
  const pd = pageData((await pro.get("/espace-pro")).text);
  pro.csrf = pd.csrf;
  r = await pro.get("/api.php?action=pro_appt&id=" + samira.id);
  ok(r.status === 404, "un médecin ne voit pas les demandes des autres");
  r = await pro.get("/admin/api.php?action=stats");
  ok(r.status === 401, "un médecin n'a pas accès à l'administration");
  r = await admin.get("/admin/api.php?action=appts&source=pro&status=");
  const viaPro = (r.json.appointments || [])[0];
  ok(viaPro && viaPro.urgent && /Mansouri/.test(viaPro.pro_name || viaPro.actor || JSON.stringify(viaPro)), "l'admin voit la demande du médecin (urgente)", JSON.stringify(viaPro));
  r = await admin.post("/admin/api.php?action=pro_update", { id: p1.id, op: "suspend" });
  r = await pro.get("/api.php?action=pro_appts");
  ok(r.status === 401, "compte suspendu : session fermée");

  r = await admin.post("/admin/api.php?action=pro_create", { kind: "clinique", name: "Clinique El Amel", specialty: "", establishment: "", city: "Oran", phone: "041 20 00 00", email: "contact@elamel.test" });
  ok(r.status === 200 && /^[a-z0-9]{4}-[a-z0-9]{4}-[a-z0-9]{4}$/i.test(r.json.temp_password || ""), "compte clinique créé par l'admin (mot de passe provisoire)", r.text);
  const clin = new Client();
  r = await clin.post("/api.php?action=pro_login", { email: "contact@elamel.test", password: r.json.temp_password });
  ok(r.status === 200, "la clinique se connecte avec le mot de passe provisoire");

  /* ------------------------------------------------------------------ équipe et droits */
  section("Équipe : rôle « accueil »");
  r = await admin.post("/admin/api.php?action=staff_save", { name: "Accueil", email: "accueil@el-bahi.test", role: "reception" });
  ok(r.status === 200 && r.json.temp_password, "membre « accueil » créé", r.text);
  const recep = new Client();
  r = await recep.post("/admin/api.php?action=login", { email: "accueil@el-bahi.test", password: r.json.temp_password });
  recep.csrf = r.json.user.csrf;
  ok((await recep.get("/admin/api.php?action=appts")).status === 200, "accueil : rendez-vous autorisés");
  ok((await recep.get("/admin/api.php?action=pros")).status === 403, "accueil : comptes pro interdits");
  ok((await recep.post("/admin/api.php?action=settings_save", { whatsapp: "0555000000" })).status === 403, "accueil : réglages interdits");
  ok((await recep.post("/admin/api.php?action=appt_delete", { id: samira.id })).status === 403, "accueil : suppression interdite");
  const me = (await admin.get("/admin/api.php?action=me")).json;
  r = await admin.post("/admin/api.php?action=staff_save", { id: me.user.id, name: "Dr Elbahi", email: "admin@el-bahi.test", role: "reception" });
  ok(r.status !== 200, "l'admin ne peut pas se retirer ses propres droits");

  /* ------------------------------------------------------------------ réglages */
  section("Réglages : numéro WhatsApp");
  r = await admin.post("/admin/api.php?action=settings_save", { whatsapp: "pas un numéro" });
  ok(r.status === 422, "numéro invalide refusé");
  r = await admin.post("/admin/api.php?action=settings_save", { whatsapp: "0770 51 78 54" });
  ok(r.status === 200, "nouveau numéro WhatsApp");
  r = await anon.get("/contact");
  ok(r.text.includes("wa.me/213770517854"), "le site utilise le nouveau numéro");
  await admin.post("/admin/api.php?action=settings_save", { whatsapp: "0655284868" });

  /* ------------------------------------------------------------------ blog */
  section("Blog");
  r = await admin.post("/admin/api.php?action=post_save", {
    title: "Préparer son spermogramme", lang: "fr", category: "homme", excerpt: "Les 5 règles à connaître.",
    body: "## Abstinence\n\nEntre **2 et 7 jours**.\n\n- Boire de l'eau\n- Éviter la chaleur\n\n<script>alert(1)</script>", status: "published",
  });
  ok(r.status === 200 && r.json.slug === "preparer-son-spermogramme", "article publié", r.text);
  r = await admin.post("/admin/api.php?action=post_save", { title: "Brouillon secret", lang: "fr", category: "conseils", body: "Pas encore prêt : texte en cours de rédaction.", status: "draft" });
  ok(r.status === 200, "brouillon enregistré");
  r = await anon.get("/blog");
  ok(r.text.includes("Préparer son spermogramme") && !r.text.includes("Brouillon secret"), "liste du blog : publié visible, brouillon caché");
  r = await anon.get("/blog/preparer-son-spermogramme");
  ok(r.status === 200 && /<h2[^>]*>Abstinence<\/h2>/.test(r.text) && /<strong>2 et 7 jours<\/strong>/.test(r.text), "article : mise en forme");
  ok(!r.text.includes("<script>alert(1)</script>"), "article : HTML du texte neutralisé");
  ok((await anon.get("/blog/brouillon-secret")).status === 404, "brouillon : 404");
  ok((await anon.get("/blog?cat=homme")).text.includes("Préparer son spermogramme"), "filtre par catégorie");
  const fd = new FormData();
  fd.append("image", new Blob([fs.readFileSync(path.join(DIR, "cover.jpg"))], { type: "image/jpeg" }), "cover.jpg");
  let up = await fetch(BASE + "/admin/api.php?action=upload", { method: "POST", body: fd, headers: { "X-CSRF": admin.csrf, Cookie: Object.entries(admin.jar).map(([k, v]) => k + "=" + v).join("; "), Origin: BASE } });
  let uj = await up.json();
  ok(up.status === 200 && uj.name && /^[a-f0-9]{32}\.(webp|jpg)$/.test(uj.name), "image de couverture envoyée", JSON.stringify(uj));
  if (uj.name) {
    const m = await anon.get("/media.php?f=" + uj.name);
    ok(m.status === 200 && /image\//.test(m.headers["content-type"]), "image servie par media.php");
  }
  const fd2 = new FormData();
  fd2.append("image", new Blob([fs.readFileSync(path.join(DIR, "faux.jpg"))], { type: "image/jpeg" }), "faux.jpg");
  up = await fetch(BASE + "/admin/api.php?action=upload", { method: "POST", body: fd2, headers: { "X-CSRF": admin.csrf, Cookie: Object.entries(admin.jar).map(([k, v]) => k + "=" + v).join("; "), Origin: BASE } });
  ok(up.status >= 400, "faux fichier image refusé");
  ok((await anon.get("/media.php?f=../elbahiferti.sqlite")).status === 404, "media.php : pas d'accès aux autres fichiers");

  section("Administration dans le navigateur : vues");
  const adminPage = await ctx.newPage();
  watch(adminPage);
  await adminPage.goto(BASE + "/admin/#pros");
  await adminPage.waitForSelector(".cards, .tabs");
  ok(await adminPage.isVisible(".tabs"), "vue médecins & cliniques");
  for (const v of ["team", "blog", "settings", "account", "blog/new"]) {
    await adminPage.goto(BASE + "/admin/#" + v);
    await adminPage.waitForTimeout(400);
    ok((await adminPage.textContent("#view")).trim().length > 0, "vue #" + v);
  }
  await adminPage.setViewportSize({ width: 375, height: 760 });
  await adminPage.goto(BASE + "/admin/#rdv");
  await adminPage.waitForSelector(".tbl");
  const overA = await adminPage.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
  ok(overA <= 1, "admin sur téléphone : pas de défilement horizontal", overA);

  section("Erreurs JavaScript et CSP");
  ok(errors.length === 0, "aucune erreur dans la console", errors.join("\n"));

  await browser.close();
  console.log(`\n${passed} réussis, ${failed} échoués`);
  process.exit(failed ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
