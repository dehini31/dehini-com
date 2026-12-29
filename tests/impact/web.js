// Parcours navigateur de « Between Us » (impact/go.php) avec Playwright, lancé par tests/impact/web.php :
//   node tests/impact/web.js <url /impact/ drapeau activé> <url /impact/ drapeau désactivé> <jeton de l'hôte> <id session historique>
// Deux navigateurs indépendants (taille téléphone) : l'hôte (compte connecté par cookie impact_sid) crée un
// parcours synchronisé (2.4.0) et obtient le lien ; l'invité l'ouvre sans compte et rejoint. Les deux vivent les
// stations ensemble : « écrit… » réel sans perdre la saisie, réponse enregistrée, révélation empilée, réaction,
// « prêt », passage commun, historique décroissant, fin. Une session historique (flow 0) garde son affichage.
// WEB_SHOTS=<dossier> : captures d'écran (échelle 2) de chaque étape, pour le rapport de recette.
'use strict';
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const [ON, OFF, HOST_TOKEN, LEGACY_ID] = process.argv.slice(2);
if (!ON || !OFF || !HOST_TOKEN) { console.error('usage : web.js <on> <off> <jeton> <session historique>'); process.exit(2); }
const SHOTS = process.env.WEB_SHOTS || '';
if (SHOTS) fs.mkdirSync(SHOTS, { recursive: true });

let pass = 0;
const failed = [];
function check(ok, what) {
  if (ok) pass++;
  else { failed.push(what); console.log('  ÉCHEC : ' + what); }
}
async function shot(page, name) {
  if (SHOTS) await page.screenshot({ path: path.join(SHOTS, name + '.png'), fullPage: true });
}
const PHONE = { viewport: { width: 390, height: 844 }, deviceScaleFactor: SHOTS ? 2 : 1, isMobile: true, hasTouch: true };
const text = (page, sel) => page.locator(sel).first().textContent();

// Réponse longue, en arabe, avec des paragraphes (DUO-08).
const LONG_AR = 'رحلتنا الأولى معاً إلى الجبال كانت مليئة بالمغامرة والضحك.\n\nما زلت أتذكر الطريق الطويل، والشاي على الموقد، والحديث حتى الفجر. '
  + 'كل تفصيلة من ذلك اليوم بقيت معي، وأظن أنها غيّرت طريقتي في رؤية الصداقة. '.repeat(6);

(async () => {
  const browser = await chromium.launch();
  try {
    const host = await browser.newContext({ locale: 'fr-FR', ...PHONE });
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

    // Session historique (flow 0) : affichage d'avant 2.4.0, signalé comme tel.
    if (LEGACY_ID) {
      await hp.goto(ON + 'go.php?s=' + LEGACY_ID);
      await hp.waitForSelector('#legacy-note', { timeout: 10000 }).then(() => check(true, ''), () => check(false, 'session historique : mention « avant la mise à jour »'));
      check(await hp.locator('#active-q').count() === 1 && await hp.locator('.stepper').count() === 0, 'session historique : question à son rythme, sans stations synchronisées');
    }

    // Accueil privé : concept, action principale ; le formulaire s'ouvre à la demande.
    await hp.goto(ON + 'go.php');
    await hp.waitForSelector('#intro #start-journey', { timeout: 10000 });
    check(await hp.locator('#mine .row').count() >= 1, 'hub : la session historique est listée');
    check(await hp.locator('#mine .pill', { hasText: 'Avant la mise à jour' }).count() === 1, 'hub : session historique signalée');
    await shot(hp, '01-accueil-fr');
    check(await hp.locator('#new').isHidden(), 'hub : formulaire replié tant qu\'on ne commence pas');
    await hp.click('#start-journey');
    await hp.waitForSelector('#new:not([hidden]) #f-create:not([disabled])', { timeout: 10000 });
    check(await hp.locator('#f-play').count() === 0, 'hub : plus de « façon de jouer » sans effet');
    await hp.selectOption('#f-mode', 'do_you_remember');
    await hp.waitForSelector('#f-packs .opt.picked');
    await hp.locator('#f-packs .opt', { hasText: /(^|\D)5 questions/ }).first().click(); // série de 5 stations
    await hp.click('#f-create');
    await hp.waitForURL(/go\.php\?s=\d+/, { timeout: 10000 });
    await hp.waitForSelector('#invite-state', { timeout: 10000 });
    const link = (await text(hp, '#invite-link')).trim();
    check(/go\.php\?duo=[A-Za-z0-9_-]{20,}$/.test(link), 'invitation prête : lien affiché');
    check(await hp.getByRole('link', { name: 'WhatsApp' }).count() === 1, 'invitation prête : partage WhatsApp');
    check((await text(hp, '#invite-state')).includes('Personne ne l\'a encore utilisé'), 'invitation : état exact (lien créé, personne n\'a rejoint)');
    check(await hp.locator('#invite-state #back-journeys').count() === 1 && await hp.locator('#f-cancel').count() === 1, 'invitation : retour à mes parcours et annulation séparée');
    await shot(hp, '02-invitation-prete-fr');

    // Invité : sans compte, depuis le lien ; page dans la langue du parcours, puis en arabe (RTL).
    const guest = await browser.newContext({ locale: 'ar-DZ', ...PHONE });
    const gp = await guest.newPage();
    gp.on('pageerror', e => errors.push(String(e)));
    await gp.goto(link.replace(/^https?:\/\/[^/]+\/impact\//, ON));
    await gp.waitForSelector('#f-join');
    check(await gp.evaluate(() => document.documentElement.lang) === 'fr', 'invité : page dans la langue du parcours');
    check((await text(gp, '.card')).includes('Hôte Web vous invite à un parcours à deux'), 'invité : qui invite et ce qui va se passer');
    await gp.selectOption('#lang', 'ar');
    await gp.waitForSelector('#f-join:has-text("انضم")');
    check(await gp.evaluate(() => document.documentElement.dir) === 'rtl', 'invité : page en arabe, RTL');
    await shot(gp, '03-invitation-recue-ar');
    await gp.click('#f-join'); // sans rien remplir : refus lisible, pas de compte créé
    await gp.waitForSelector('.err:not([style*="display: none"])');
    check((await text(gp, '.err')).trim() !== '', 'invité : erreur de validation affichée');
    await gp.fill('#f-pseudo', 'Zoé <img src=x onerror="window.__x=1">');
    await gp.fill('#f-birth', '2000-01-01');
    await gp.check('#f-terms');
    await gp.click('#f-join');
    await gp.waitForURL(/go\.php\?s=\d+/, { timeout: 10000 });
    await gp.waitForSelector('#active-q', { timeout: 10000 });
    check((await text(gp, '#station-label')).includes('المحطة 1 من 5'), 'invité : station 1 sur 5');

    // L'hôte voit l'arrivée de l'invité (relecture toutes les 3 s) : même station.
    await hp.waitForSelector('#active-q', { timeout: 10000 });
    check((await text(hp, '#station-label')).includes('Station 1 sur 5'), 'hôte : même station que l\'invité');

    // 2.5.1 : conversation ouverte avant toute réponse ; le message de l'hôte arrive chez l'invité (relecture 5 s).
    check(await hp.locator('#chat').count() === 1 && await gp.locator('#chat').count() === 1, 'conversation proposée aux deux avant de répondre');
    await hp.fill('#chat-input', 'Bonjour, on commence ?');
    await hp.click('#chat-send');
    await gp.waitForFunction(() => /Bonjour, on commence/.test((document.getElementById('chat-list') || {}).innerText || ''), null, { timeout: 12000 })
      .then(() => check(true, ''), () => check(false, 'invité : message de l\'hôte reçu dans la conversation'));

    // DUO-04 : l'invité commence à écrire ; l'hôte voit « écrit… » ; la saisie de l'invité survit aux relectures.
    await gp.click('#f-answer');
    await gp.keyboard.type('كلمات تجريبية لم تُرسل', { delay: 30 });
    await hp.waitForFunction(() => /Écrit sa réponse/.test(document.querySelector('#partner-chip .st').textContent), null, { timeout: 10000 })
      .then(() => check(true, ''), () => check(false, 'hôte : « écrit sa réponse… » affiché pendant la frappe de l\'invité'));
    check(!/تجريبية/.test(await hp.evaluate(() => document.body.innerText)), 'hôte : jamais le brouillon de l\'invité');
    await shot(hp, '04-question-partenaire-ecrit-fr');
    await gp.waitForTimeout(7000); // plus de deux relectures
    check(await gp.inputValue('#f-answer') === 'كلمات تجريبية لم تُرسل' && await gp.evaluate(() => document.activeElement && document.activeElement.id) === 'f-answer',
      'invité : saisie et focus intacts après les relectures');
    await gp.fill('#f-answer', '');
    await gp.locator('#f-answer').blur();

    // Station 1 : l'hôte confirme une longue réponse arabe à paragraphes ; l'invité la garde privée.
    await hp.fill('#f-answer', LONG_AR);
    await hp.click('#f-confirm');
    await hp.waitForSelector('#waiting', { timeout: 10000 });
    check((await text(hp, '#waiting .ok')).includes('Votre réponse est enregistrée'), 'hôte : « réponse enregistrée » sur succès serveur');
    check(await hp.locator('#f-answer').count() === 0, 'hôte : plus de champ éditable après confirmation');
    check(await hp.locator('#waiting .ans.pa').count() === 0, 'hôte : rien de l\'autre avant les deux confirmations');
    await shot(hp, '05-attente-fr');
    await gp.waitForFunction(() => /تم تأكيد الإجابة/.test(document.querySelector('#partner-chip .st').textContent), null, { timeout: 10000 })
      .then(() => check(true, ''), () => check(false, 'invité : « تم تأكيد الإجابة » après la confirmation de l\'hôte'));
    check(!/رحلتنا الأولى/.test(await gp.evaluate(() => document.body.innerText)), 'invité : réponse de l\'hôte invisible avant sa propre confirmation');
    await gp.fill('#f-answer', 'جوابي الخاص');
    await gp.check('#f-private');
    await gp.click('#f-confirm');
    await gp.waitForSelector('#reveal', { timeout: 10000 });
    await hp.waitForSelector('#reveal', { timeout: 10000 });

    // Révélation : blocs empilés pleine largeur, texte intégral, réponse privée jamais transmise.
    const full = (await gp.locator('#reveal .ans.pa .txt').textContent());
    check(full === LONG_AR.trim(), 'invité : réponse longue de l\'hôte lue en entier, paragraphes conservés');
    const me = await gp.locator('#reveal .ans.me').boundingBox(), pa = await gp.locator('#reveal .ans.pa').boundingBox();
    check(me && pa && me.y + me.height <= pa.y && Math.abs(me.width - pa.width) < 1 && me.width > 300, 'révélation : ma réponse puis la sienne, empilées sur toute la largeur');
    check((await text(hp, '#reveal .ans.pa')).includes('Réponse gardée privée') && !/جوابي الخاص/.test(await hp.evaluate(() => document.body.innerText)), 'hôte : réponse privée de l\'invité jamais affichée');
    await hp.click('#reveal .reacts button:has-text("❤️")');
    await hp.waitForSelector('#reveal .reacts button[aria-pressed="true"]');
    await gp.waitForFunction(() => /❤️/.test((document.querySelector('#reveal .react-box') || {}).textContent || ''), null, { timeout: 10000 })
      .then(() => check(true, ''), () => check(false, 'invité : réaction privée de l\'hôte visible, sans compteur'));
    await shot(gp, '06-revelation-ar');
    await shot(hp, '06-revelation-fr');

    // « Prêt » : l'hôte attend l'invité, aucun passage seul.
    await hp.click('#f-ready');
    await hp.waitForSelector('#ready-wait');
    check((await text(hp, '#station-label')).includes('Station 1'), 'hôte prêt seul : reste à la station 1');
    await gp.waitForFunction(() => /على استعداد للمتابعة/.test(document.querySelector('#partner-chip .st').textContent), null, { timeout: 10000 })
      .then(() => check(true, ''), () => check(false, 'invité : « على استعداد للمتابعة » chez l\'hôte'));
    await gp.click('#f-ready');
    await gp.waitForSelector('#active-q', { timeout: 10000 });
    await hp.waitForSelector('#active-q', { timeout: 10000 });
    check((await text(hp, '#station-label')).includes('Station 2 sur 5') && (await text(gp, '#station-label')).includes('المحطة 2 من 5'), 'les deux prêts : station 2 ensemble');
    check(await hp.locator('details.moment').count() === 1 && await hp.locator('details.moment[open]').count() === 1, 'moments : station 1 découverte, ouverte');

    // Stations 2 à 5 : l'hôte passe la 3e (« station passée » chez l'invité).
    for (let n = 2; n <= 5; n++) {
      if (n === 3) { hp.once('dialog', d => d.accept()); await hp.click('#f-skip'); }
      else { await hp.fill('#f-answer', 'Réponse ' + n); await hp.click('#f-confirm'); }
      await hp.waitForSelector('#waiting', { timeout: 10000 });
      await gp.fill('#f-answer', 'إجابة ' + n);
      await gp.click('#f-confirm');
      await gp.waitForSelector('#reveal', { timeout: 10000 });
      await hp.waitForSelector('#reveal', { timeout: 10000 });
      if (n === 3) check((await text(gp, '#reveal .ans.pa')).includes('تم تخطي المحطة'), 'invité : « station passée », sans contenu');
      if (n === 4) {
        const ords = await gp.locator('details.moment summary .pill').allTextContents();
        check(ords.join('|') === '✓ المحطة 3|✓ المحطة 2|✓ المحطة 1', 'moments : ordre décroissant (3, 2, 1)');
        check(await gp.locator('details.moment[open]').count() === 1 && await gp.locator('details.moment').first().getAttribute('open') !== null, 'moments : le plus récent ouvert, les autres repliés');
        await shot(gp, '07-revelation-historique-ar');
      }
      if (n === 5) check((await text(hp, '#f-ready')).includes('terminer'), 'dernière station : « prêt·e à terminer »');
      await hp.click('#f-ready');
      await gp.click('#f-ready');
      if (n < 5) {
        await gp.waitForSelector('#active-q', { timeout: 10000 });
        await hp.waitForSelector('#active-q', { timeout: 10000 });
      }
    }
    await gp.waitForSelector('#done', { timeout: 10000 });
    await hp.waitForSelector('#done', { timeout: 10000 });
    check((await text(gp, '#done h2')).includes('أكملتما رحلتكما'), 'fin : « أكملتما رحلتكما »');
    check(await hp.locator('details.moment').count() === 5, 'fin : les 5 moments découverts');
    const fin = await hp.locator('details.moment summary .pill').allTextContents();
    check(fin[0] === '✓ Station 5' && fin[4] === '✓ Station 1', 'fin : récapitulatif du plus récent au plus ancien');
    check(!/compatib|score|%/i.test(await text(hp, '#done')), 'fin : aucune note ni score inventé');
    check(await hp.locator('#f-cancel').count() === 0, 'fin : plus d\'annulation possible');
    await shot(hp, '08-fin-fr');
    await shot(gp, '08-fin-ar');

    // Our Impact est reporté : aucune proposition en fin de parcours.
    check(await hp.getByRole('button', { name: /Our Impact/ }).count() === 0, 'fin : pas de proposition Our Impact (reporté)');

    // Hub : parcours terminé listé sans contenu, notifications ; un pseudonyme piégé reste du texte.
    await hp.goto(ON + 'go.php');
    await hp.waitForSelector('#mine .row');
    const row = hp.locator('#mine .row', { hasText: 'Zoé' });
    check(await row.count() === 1 && (await row.locator('.pill').first().textContent()) === 'Terminé', 'hub : parcours terminé listé avec le partenaire');
    check(!/Réponse 2|إجابة/.test(await text(hp, '#mine')), 'hub : aucun contenu de réponse dans la liste');
    await hp.waitForSelector('#notifs');
    check(await hp.evaluate(() => window.__x) === undefined && await gp.evaluate(() => window.__x) === undefined, 'aucun HTML injecté par le pseudonyme');
    await hp.selectOption('#lang', 'en');
    await hp.waitForSelector('text=My private journeys');
    check(await hp.evaluate(() => document.documentElement.lang) === 'en', 'hub : changement de langue');
    await shot(hp, '09-accueil-en');

    // 2.5.1 : l'hôte supprime le parcours terminé pour les deux, après confirmation ; il quitte la liste.
    const del = hp.locator('#mine .row', { hasText: 'Zoé' }).getByRole('button', { name: /^Delete/ });
    check(await del.count() === 1, 'hub : bouton « Delete » (hôte) avec un nom accessible');
    hp.once('dialog', d => d.accept());
    await del.click();
    await hp.waitForFunction(() => !/Zoé/.test((document.getElementById('mine') || {}).innerText || ''), null, { timeout: 10000 })
      .then(() => check(true, ''), () => check(false, 'hub : parcours supprimé retiré de la liste'));

    check(errors.length === 0, 'aucune erreur JavaScript (' + errors.join(' | ') + ')');
  } catch (e) {
    check(false, 'parcours interrompu : ' + (e && e.message ? e.message.split('\n')[0] : e));
  } finally {
    await browser.close();
  }
  console.log(failed.length ? `web.js : ${pass} ok, ${failed.length} en échec` : `web.js : ${pass} ok`);
  process.exit(failed.length ? 1 : 0);
})();
