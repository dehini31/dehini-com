/*
 * Captures d'écran du site dehini.com (bureau et mobile), pour relire une version avant de la valider.
 *
 *   node tools/site-captures.js http://127.0.0.1:8095 /chemin/vers/captures
 *
 * À lancer sur un faux hébergement (tests/site/setup.sh puis php -S avec tests/site/router.php), jamais sur
 * le site en production : la capture du résultat du diagnostic envoie le questionnaire. Pages pleine hauteur
 * en JPEG : bureau 1440 px de large, mobile 390 px (écran ×2). Animations réduites pour tout afficher.
 * Nécessite Playwright avec Chromium (NODE_PATH vers le node_modules global si besoin).
 */
"use strict";
const fs = require("fs");
const path = require("path");
const { chromium } = require("playwright");

const BASE = (process.argv[2] || "http://127.0.0.1:8095").replace(/\/$/, "");
const OUT = path.resolve(process.argv[3] || "captures");
const PAGES = [
  ["/", "01-accueil"],
  ["/approche", "02-approche"],
  ["/services", "03-services"],
  ["/services/strategie-branding", "04-service-strategie-branding"],
  ["/secteurs/commerce-distribution", "05-secteur-commerce-distribution"],
  ["/realisations", "06-realisations"],
  ["/realisations/yinvesti", "07-etude-de-cas-yinvesti"],
  ["/a-propos", "08-a-propos"],
  ["/insights", "09-insights"],
  ["/diagnostic", "10-diagnostic"],
  ["/contact", "12-contact"],
  ["/merci?type=contact", "13-confirmation"],
  ["/page-inexistante", "14-page-404"],
];
const MODES = {
  bureau: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1 },
  mobile: { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true },
};

async function shot(page, name) {
  await page.evaluate(() => window.scrollTo(0, 0)); // sinon l'en-tête fixe apparaît au milieu de la capture
  await page.waitForTimeout(400);
  await page.screenshot({ path: path.join(OUT, name + ".jpg"), fullPage: true, type: "jpeg", quality: 80 });
}

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const browser = await chromium.launch();
  for (const [mode, opts] of Object.entries(MODES)) {
    const ctx = await browser.newContext({ ...opts, reducedMotion: "reduce", locale: "fr-FR" });
    const page = await ctx.newPage();
    for (const [url, name] of PAGES) {
      const res = await page.goto(BASE + url, { waitUntil: "networkidle" });
      await shot(page, `${name}-${mode}`);
      console.log(`${name}-${mode}`, res.status());
    }
    // Résultat du diagnostic : réponses variées, puis envoi (comme un visiteur).
    await page.goto(BASE + "/diagnostic", { waitUntil: "networkidle" });
    await page.selectOption("#f-sector", "commerce");
    await page.click("[data-next]");
    for (let s = 1; s <= 8; s++) {
      const qs = page.locator(".dq-step.is-on .dq");
      for (let i = 0; i < await qs.count(); i++) await qs.nth(i).locator(".dq-opt").nth((s + i) % 4).click();
      if (s < 8) await page.click("[data-next]");
    }
    await page.waitForTimeout(5200); // délai minimal anti-robot du formulaire
    await Promise.all([page.waitForLoadState("networkidle"), page.click("[data-submit]")]);
    await page.waitForSelector(".res-gauge");
    await shot(page, `11-diagnostic-resultat-${mode}`);
    console.log(`11-diagnostic-resultat-${mode}`);
    await ctx.close();
  }
  await browser.close();
})().catch(e => { console.error(e); process.exit(1); });
