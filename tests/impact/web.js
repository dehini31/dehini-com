// Parcours navigateur de « Between Us » (impact/go.php) avec Playwright, lancé par tests/impact/web.php :
//   node tests/impact/web.js <url /impact/ drapeau activé> <url /impact/ drapeau désactivé> <jeton de session de l'hôte>
// Deux navigateurs indépendants : l'hôte (compte connecté par cookie impact_sid) crée une partie depuis un
// pack et obtient le lien ; l'invité ouvre ce lien sans compte, rejoint (pseudonyme, âge, conditions) ; les
// deux répondent à toutes les questions ; la révélation et la fin de partie s'affichent chez l'hôte.
'use strict';
const { chromium } = require('playwright');

const [ON, OFF, HOST_TOKEN] = process.argv.slice(2);
if (!ON || !OFF || !HOST_TOKEN) { console.error('usage : web.js <on> <off> <jeton>'); process.exit(2); }

let pass = 0;
const failed = [];
function check(ok, what) {
  if (ok) pass++;
  else { failed.push(what); console.log('  ÉCHEC : ' + what); }
}

/** Répond à la question affichée (choix, impact ou texte libre) ; renvoie false s'il n'y en a pas. */
async function answerOne(page, n) {
  const card = page.locator('#active-q');
  if (!(await card.count())) return false;
  const before = await card.locator('h2').textContent();
  const ta = card.locator('#f-answer');
  if (await ta.count()) {
    await ta.fill('Réponse ' + n);
    await card.getByRole('button', { name: /Envoyer|Send|إرسال/ }).click();
  } else {
    await card.locator('.opt').first().click();
    const send = card.getByRole('button', { name: /Envoyer|Send|إرسال/ });
    if (await send.count()) await send.click(); // type « impact » : catégorie puis Envoyer
  }
  // Rendu suivant : autre question, ou plus de question active.
  await page.waitForFunction(prev => {
    const h = document.querySelector('#active-q h2');
    return !h || h.textContent !== prev;
  }, before, { timeout: 10000 });
  return true;
}

(async () => {
  const browser = await chromium.launch();
  try {
    const host = await browser.newContext({ locale: 'fr-FR' });
    const u = new URL(ON);
    await host.addCookies([{ name: 'impact_sid', value: HOST_TOKEN, domain: u.hostname, path: '/' }]);
    const hp = await host.newPage();
    const errors = [];
    hp.on('pageerror', e => errors.push(String(e)));

    // Accueil d'Impact : lien « Between Us » visible seulement là où le serveur l'expose.
    await hp.goto(ON + 'index.html');
    // (attribut hidden, pas la visibilité : la barre de navigation de l'en-tête est repliée selon la largeur)
    await hp.waitForSelector('[data-duo-link]:not([hidden])', { state: 'attached', timeout: 10000 }).then(() => check(true, ''), () => check(false, 'index.html : lien Between Us affiché (drapeau activé)'));
    const off = await host.newPage();
    await off.goto(OFF + 'index.html');
    await off.waitForTimeout(1500);
    check(await off.locator('[data-duo-link]:not([hidden])').count() === 0, 'index.html : lien Between Us caché (drapeau désactivé)');
    await off.goto(OFF + 'go.php');
    await off.waitForSelector('.card');
    await off.close();

    // Hôte : nouvelle partie depuis un pack, lien d'invitation.
    await hp.goto(ON + 'go.php');
    await hp.waitForSelector('#f-create:not([disabled])', { timeout: 10000 });
    check(await hp.locator('#f-packs .opt.picked').count() === 1, 'hub : un pack présélectionné');
    await hp.selectOption('#f-mode', 'what_connects_us');
    await hp.waitForSelector('#f-packs .opt.picked');
    await hp.click('#f-create');
    await hp.waitForURL(/go\.php\?s=\d+/, { timeout: 10000 });
    const link = (await hp.locator('#invite-link').textContent({ timeout: 10000 })).trim();
    check(/go\.php\?duo=[A-Za-z0-9_-]{20,}$/.test(link), 'salle d\'attente : lien d\'invitation affiché');
    check(await hp.getByRole('link', { name: 'WhatsApp' }).count() === 1, 'salle d\'attente : partage WhatsApp');

    // Invité : sans compte, depuis le lien ; page dans la langue de la partie, puis passage à l'arabe (RTL).
    const guest = await browser.newContext({ locale: 'ar-DZ' });
    const gp = await guest.newPage();
    gp.on('pageerror', e => errors.push(String(e)));
    await gp.goto(link.replace(/^https?:\/\/[^/]+\/impact\//, ON));
    await gp.waitForSelector('#f-join');
    check(await gp.evaluate(() => document.documentElement.lang) === 'fr', 'invité : page dans la langue de la partie');
    await gp.selectOption('#lang', 'ar');
    await gp.waitForSelector('#f-join:has-text("انضم")');
    check(await gp.evaluate(() => document.documentElement.dir) === 'rtl', 'invité : page en arabe, RTL');
    await gp.click('#f-join'); // sans rien remplir : refus lisible, pas de compte créé
    await gp.waitForSelector('.err:not([style*="display: none"])');
    check((await gp.locator('.err').textContent()).trim() !== '', 'invité : erreur de validation affichée');
    await gp.fill('#f-pseudo', 'Zoé <img src=x onerror="window.__x=1">');
    await gp.fill('#f-birth', '2000-01-01');
    await gp.check('#f-terms');
    await gp.click('#f-join');
    await gp.waitForURL(/go\.php\?s=\d+/, { timeout: 10000 });
    await gp.waitForSelector('#active-q', { timeout: 10000 });

    // L'hôte voit la partie démarrer (relecture toutes les 4 s).
    await hp.waitForSelector('#active-q', { timeout: 10000 });
    const total = Number((await hp.locator('p[dir="ltr"]').first().textContent()).split('/')[1]);
    check(total > 0, 'partie : nombre de questions affiché (' + total + ')');

    let h = 0, g = 0;
    while (h < total && await answerOne(hp, h + 1)) h++;
    check(h === total, 'hôte : toutes les questions répondues (' + h + '/' + total + ')');
    // Première question « Garder pour moi » chez l'invité.
    await gp.reload();
    await gp.waitForSelector('#active-q');
    await gp.check('#f-private');
    while (g < total && await answerOne(gp, g + 1)) g++;
    check(g === total, 'invité : toutes les questions répondues (' + g + '/' + total + ')');

    await gp.waitForSelector('.card.ok', { timeout: 10000 });
    check(await gp.locator('.reveal').count() === total, 'invité : toutes les révélations affichées');
    await hp.reload();
    await hp.waitForSelector('.card.ok', { timeout: 10000 });
    check(await hp.locator('.reveal').count() === total, 'hôte : toutes les révélations affichées');
    check(await hp.getByText('(gardé pour soi)').count() === 1, 'hôte : la réponse gardée par l\'invité reste cachée');

    // Our Impact proposé depuis la fin de partie.
    await hp.getByRole('button', { name: /Our Impact/ }).click();
    await hp.waitForSelector('.card .ok, .card .err');
    check(await hp.locator('.card .ok').count() === 1, 'fin : proposition Our Impact envoyée');

    // Hub : partie terminée listée, notifications ; un pseudonyme piégé reste du texte.
    await hp.goto(ON + 'go.php');
    await hp.waitForSelector('#mine .row');
    check(await hp.locator('#mine .pill').first().textContent() === 'Terminée', 'hub : partie terminée listée');
    await hp.waitForSelector('#notifs');
    check(await hp.evaluate(() => window.__x) === undefined && await gp.evaluate(() => window.__x) === undefined, 'aucun HTML injecté par le pseudonyme');
    await hp.selectOption('#lang', 'en');
    await hp.waitForSelector('text=My games');
    check(await hp.evaluate(() => document.documentElement.lang) === 'en', 'hub : changement de langue');

    check(errors.length === 0, 'aucune erreur JavaScript (' + errors.join(' | ') + ')');
  } catch (e) {
    check(false, 'parcours interrompu : ' + (e && e.message ? e.message.split('\n')[0] : e));
  } finally {
    await browser.close();
  }
  console.log(failed.length ? `web.js : ${pass} ok, ${failed.length} en échec` : `web.js : ${pass} ok`);
  process.exit(failed.length ? 1 : 0);
})();
