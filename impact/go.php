<?php
/**
 * « Between Us » dans le navigateur (docs/impact-2.2.0-spec.md § 2-3), sans installation :
 *   go.php?duo=<jeton>   lien d'invitation : aperçu, puis rejoindre en invité (pseudonyme, âge, conditions)
 *                        ou, déjà connecté, accepter directement (duo_accept par jeton)
 *   go.php?s=<id>        une partie : attente du partenaire (lien à partager), jeu, révélation, fin
 *   go.php               accueil d'un compte connecté : notifications, invitations reçues, mes parties,
 *                        nouvelle partie depuis un pack de la bibliothèque (lien externe à partager)
 * Tout le contenu est rendu côté client avec textContent (jamais innerHTML sur une donnée) : noms,
 * pseudonymes, réponses et notifications sont des textes saisis par des personnes. Rien n'est rendu côté
 * serveur à partir du jeton, seulement recopié dans le JS, qui le fait vérifier par l'API.
 */
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');
$token = (string) ($_GET['duo'] ?? '');
$sid = (int) ($_GET['s'] ?? 0);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Between Us — Impact Challenge</title>
<meta name="robots" content="noindex">
<link rel="icon" href="assets/favicon.svg">
<style>
  :root { --forest:#073C26; --ink:#13261A; --soft:#475A4D; --cream:#FDF6ED; --sage:#E7EED6; --gold:#F9B134; }
  * { box-sizing: border-box; }
  body { margin:0; background:var(--cream); color:var(--ink); font:16px/1.6 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
  [dir="rtl"] body { font-family: "Readex Pro", Tahoma, system-ui, sans-serif; }
  header { background:var(--forest); color:#fff; padding:22px 20px; }
  header .in, main { max-width:560px; margin:0 auto; }
  header .in { display:flex; align-items:center; justify-content:space-between; gap:12px; }
  header h1 { margin:0; font-size:1.3rem; }
  header h1 a { color:#fff; text-decoration:none; }
  header p { margin:4px 0 0; color:#CFDCC8; font-size:.9rem; }
  header select { background:transparent; color:#fff; border:1px solid #CFDCC8; border-radius:6px; padding:4px 6px; }
  header option { color:var(--ink); }
  main { padding:22px 20px 60px; }
  h2 { font-size:1.05rem; margin:0 0 10px; }
  .card { background:#fff; border-radius:14px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,.08); margin-bottom:16px; }
  .muted { color:var(--soft); font-size:.92rem; }
  label { display:block; margin:14px 0 6px; font-weight:600; }
  input[type=text], input[type=date], textarea, select.f { width:100%; padding:10px 12px; border:1px solid var(--sage); border-radius:8px; font-size:1rem; font-family:inherit; background:#fff; }
  textarea { resize:vertical; min-height:80px; }
  .terms { display:flex; align-items:flex-start; gap:8px; margin:16px 0; font-size:.92rem; }
  .terms input { margin-top:3px; }
  button, a.btn { display:inline-block; background:var(--forest); color:#fff; border:none; border-radius:8px; padding:11px 18px; font-size:1rem; font-weight:600; cursor:pointer; text-decoration:none; font-family:inherit; }
  button:disabled { opacity:.5; cursor:default; }
  button.secondary, a.btn.secondary { background:var(--sage); color:var(--forest); }
  button.small { padding:7px 12px; font-size:.9rem; }
  .actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; }
  .opt { display:block; width:100%; text-align:start; background:var(--sage); color:var(--ink); border:none; border-radius:8px; padding:12px 14px; margin:6px 0; cursor:pointer; font-size:1rem; font-weight:400; }
  .opt:hover { background:#d8e4c4; }
  .opt.picked { background:var(--gold); }
  .err { color:#9b2c2c; background:#fde8e8; border-radius:8px; padding:10px 14px; margin:10px 0; }
  .ok { color:var(--forest); background:var(--sage); border-radius:8px; padding:10px 14px; margin:10px 0; }
  .progress { height:6px; background:var(--sage); border-radius:99px; overflow:hidden; margin-bottom:6px; }
  .progress > div { height:100%; background:var(--gold); }
  .reveal { border-top:2px solid var(--sage); margin-top:14px; padding-top:14px; }
  .reveal .who { font-weight:600; font-size:.85rem; color:var(--soft); }
  .hist { opacity:.8; }
  .row { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 0; border-top:1px solid var(--sage); }
  .row:first-of-type { border-top:none; }
  .row .t { flex:1; min-width:0; }
  .row .t b { display:block; }
  .pill { display:inline-block; font-size:.78rem; padding:2px 8px; border-radius:99px; background:var(--sage); color:var(--forest); }
  .pill.gold { background:var(--gold); color:var(--ink); }
  .notif.unread { font-weight:600; }
  .link { word-break:break-all; background:var(--cream); border-radius:8px; padding:10px 12px; font-size:.9rem; }
  .packs .opt small { display:block; color:var(--soft); }
  footer { color:var(--soft); font-size:.85rem; text-align:center; padding:0 20px 40px; }
  footer a { color:var(--soft); }
</style>
</head>
<body>
<header><div class="in">
  <div>
    <h1><a href="go.php" id="t-title">Between Us</a></h1>
    <p id="t-sub">Impact Challenge</p>
  </div>
  <select id="lang" aria-label="Langue / Language / اللغة">
    <option value="fr">FR</option><option value="ar">ع</option><option value="en">EN</option>
  </select>
</div></header>
<main id="app"><div class="card muted">…</div></main>
<footer><a href="./" id="t-home">Impact Challenge</a></footer>
<script>
(function () {
  var TOKEN = <?= json_encode($token, JSON_UNESCAPED_SLASHES) ?>;
  var SID = <?= json_encode($sid) ?>;
  var API = './api.php';
  var POLL_MS = 4000;
  // Our Impact est reporté après 2.2.0 : sa proposition reste codée (proposeCard) mais n'est pas affichée.
  var OUR_IMPACT = false;
  var state = { lang: 'fr', csrf: null, user: null, sessionId: null, poll: null };

  var MODES = ['how_well_do_you_know_me', 'what_connects_us', 'do_you_remember', 'things_i_never_told_you', 'our_impact_on_each_other'];
  var STR = {
    fr: { bad_token: "Lien invalide.", expired: "Ce lien d'invitation a expiré ou a déjà été utilisé.",
      own_invite: "C'est votre propre invitation : envoyez ce lien à la personne de votre choix.", invite_used: 'Cette invitation a déjà été utilisée.', invite_closed: "Cette invitation a été retirée ou refusée.", session_closed: "Cette expérience n'est plus ouverte (annulée ou déjà commencée).", already_joined: 'Vous participez déjà à cette expérience.', random_pack: 'Au hasard',
      pseudonym: 'Votre prénom ou pseudonyme', birth: 'Date de naissance', terms_pre: "J'ai au moins 16 ans et j'accepte les ",
      terms_link: "conditions d'utilisation", join: 'Rejoindre', joining: 'Un instant…', accept: 'Accepter', decline: 'Refuser',
      modes: { how_well_do_you_know_me: 'À quel point me connais-tu ?', what_connects_us: 'Ce qui nous rapproche',
        do_you_remember: 'Tu te souviens ?', things_i_never_told_you: "Ce que je ne t'ai jamais dit",
        our_impact_on_each_other: "Notre impact l'un sur l'autre", mixed: 'Mix de thèmes' },
      mode_desc: { how_well_do_you_know_me: "L'un répond pour lui-même, l'autre devine.", what_connects_us: 'Vos goûts, vos valeurs, vos points communs.',
        do_you_remember: 'Vos souvenirs partagés.', things_i_never_told_you: 'Ce qui ne se dit pas tous les jours.',
        our_impact_on_each_other: 'Ce que vous vous apportez.' },
      play_modes: { direct: 'En direct (en même temps)', async: 'À son rythme (asynchrone)', single_phone: 'Sur un seul téléphone' },
      status: { draft: 'Brouillon', invited: 'Invitation envoyée', in_progress: 'En cours', completed: 'Terminée', canceled: 'Annulée' },
      invited_by: 'Vous avez été invité·e à jouer à :', invited_by_name: function (n) { return n + ' vous invite'; },
      skip: 'Passer', answer: 'Votre réponse', send: 'Envoyer', optional_text: 'Un mot en plus (facultatif)',
      keep_private: 'Garder pour moi (ne pas montrer ma réponse)',
      waiting: "En attente de l'autre personne…", revealed: 'Révélé !', you: 'Vous', partner: "L'autre personne", kept: '(gardé pour soi)',
      done: 'Partie terminée. Merci !', canceled: 'Cette partie a été annulée.', progress: function (a, b) { return a + ' / ' + b; },
      need_login: 'Connectez-vous à votre compte Impact Challenge pour créer une partie et retrouver vos invitations.', login: 'Se connecter',
      disabled: "Between Us n'est pas encore disponible.", notifs: 'Notifications', no_notifs: 'Aucune notification pour le moment.',
      mark_read: 'Tout marquer comme lu', invites: 'Invitations reçues', no_invites: 'Aucune invitation en attente.',
      mine: 'Mes parties', no_mine: "Vous n'avez pas encore de partie.", open: 'Ouvrir', new_game: 'Nouvelle partie',
      choose_mode: 'Expérience', choose_pack: 'Série de questions', choose_play: 'Façon de jouer', relation: 'Votre lien (facultatif, ex. ami, sœur)',
      questions: function (n) { return n + ' questions'; }, create: 'Créer et obtenir le lien', creating: 'Création…',
      share_title: 'Invitez quelqu’un', share_p: "Envoyez ce lien à la personne de votre choix. Elle pourra jouer dans son navigateur, sans rien installer. Le lien est valable 7 jours.",
      copy: 'Copier le lien', copied: 'Lien copié.', share: 'Partager', whatsapp: 'WhatsApp', share_text: 'Joue avec moi à Between Us :',
      wait_join: 'En attente que la personne invitée rejoigne la partie…', no_link: 'Le lien a été envoyé depuis un autre appareil.',
      new_link: 'Créer un lien', cancel: 'Annuler la partie', confirm_cancel: 'Annuler cette partie pour vous deux ?',
      propose: 'Créer notre espace Our Impact', proposed: "Proposition envoyée. L'espace sera créé quand l'autre personne acceptera.",
      exists: 'Un espace Our Impact existe déjà entre vous.', back: '← Mes parties', error: 'Une erreur est survenue. Réessayez.',
      blocked: 'Cette invitation ne peut pas être acceptée.', full: 'Cette partie a déjà ses deux joueurs.' },
    ar: { bad_token: 'الرابط غير صالح.', expired: 'انتهت صلاحية رابط الدعوة أو تم استخدامه من قبل.',
      own_invite: 'هذه دعوتك أنت: أرسل هذا الرابط إلى الشخص الذي تختاره.', invite_used: 'استُخدمت هذه الدعوة من قبل.', invite_closed: 'سُحبت هذه الدعوة أو رُفضت.', session_closed: 'لم تعد هذه التجربة مفتوحة (أُلغيت أو بدأت بالفعل).', already_joined: 'أنت مشارك في هذه التجربة بالفعل.', random_pack: 'عشوائي',
      pseudonym: 'اسمك أو لقبك', birth: 'تاريخ الميلاد', terms_pre: 'عمري 16 سنة فأكثر وأوافق على ',
      terms_link: 'شروط الاستخدام', join: 'انضم', joining: 'لحظة...', accept: 'قبول', decline: 'رفض',
      modes: { how_well_do_you_know_me: 'واش تعرفني مليح؟', what_connects_us: 'واش يجمعنا؟',
        do_you_remember: 'تتفكر؟', things_i_never_told_you: 'حوايج ما قلتهمش ليك',
        our_impact_on_each_other: 'أثرنا على بعضنا', mixed: 'مزيج من المواضيع' },
      mode_desc: { how_well_do_you_know_me: 'واحد يجاوب على روحو والآخر يخمّن.', what_connects_us: 'أذواقكم، قيمكم، واش يجمعكم.',
        do_you_remember: 'ذكرياتكم المشتركة.', things_i_never_told_you: 'حوايج ما تتقالش كل يوم.',
        our_impact_on_each_other: 'واش تزيدو لبعضكم.' },
      play_modes: { direct: 'مباشرة (في نفس الوقت)', async: 'على راحتك', single_phone: 'على هاتف واحد' },
      status: { draft: 'مسودة', invited: 'تم إرسال الدعوة', in_progress: 'جارية', completed: 'منتهية', canceled: 'ملغاة' },
      invited_by: 'تمت دعوتك للعب:', invited_by_name: function (n) { return n + ' يدعوك'; },
      skip: 'تخطي', answer: 'إجابتك', send: 'إرسال', optional_text: 'كلمة إضافية (اختياري)',
      keep_private: 'خليها ليا (ما تبينش إجابتي)',
      waiting: 'في انتظار الطرف الآخر…', revealed: 'تم الكشف!', you: 'أنت', partner: 'الطرف الآخر', kept: '(محتفظ بها)',
      done: 'انتهت اللعبة. شكراً!', canceled: 'تم إلغاء هذه اللعبة.', progress: function (a, b) { return a + ' / ' + b; },
      need_login: 'سجّل الدخول إلى حسابك في Impact Challenge لإنشاء لعبة واسترجاع دعواتك.', login: 'تسجيل الدخول',
      disabled: 'Between Us غير متاح بعد.', notifs: 'الإشعارات', no_notifs: 'لا توجد إشعارات حالياً.',
      mark_read: 'تعليم الكل كمقروء', invites: 'الدعوات المستلمة', no_invites: 'لا توجد دعوات في الانتظار.',
      mine: 'ألعابي', no_mine: 'ليس لديك أي لعبة بعد.', open: 'فتح', new_game: 'لعبة جديدة',
      choose_mode: 'التجربة', choose_pack: 'مجموعة الأسئلة', choose_play: 'طريقة اللعب', relation: 'علاقتكما (اختياري، مثلاً صديق، أخت)',
      questions: function (n) { return n + ' أسئلة'; }, create: 'إنشاء والحصول على الرابط', creating: 'جارٍ الإنشاء…',
      share_title: 'ادعُ شخصاً', share_p: 'أرسل هذا الرابط لمن تريد. يمكنه اللعب من المتصفح دون تثبيت أي شيء. الرابط صالح 7 أيام.',
      copy: 'نسخ الرابط', copied: 'تم نسخ الرابط.', share: 'مشاركة', whatsapp: 'واتساب', share_text: 'العب معي Between Us:',
      wait_join: 'في انتظار انضمام الشخص المدعو…', no_link: 'تم إرسال الرابط من جهاز آخر.',
      new_link: 'إنشاء رابط', cancel: 'إلغاء اللعبة', confirm_cancel: 'إلغاء هذه اللعبة لكليكما؟',
      propose: 'إنشاء مساحتنا Our Impact', proposed: 'تم إرسال الاقتراح. ستُنشأ المساحة عندما يقبل الطرف الآخر.',
      exists: 'توجد مساحة Our Impact بينكما.', back: 'ألعابي →', error: 'حدث خطأ. أعد المحاولة.',
      blocked: 'لا يمكن قبول هذه الدعوة.', full: 'هذه اللعبة مكتملة.' },
    en: { bad_token: 'Invalid link.', expired: 'This invitation link has expired or was already used.',
      own_invite: 'This is your own invitation: send this link to the person of your choice.', invite_used: 'This invitation has already been used.', invite_closed: 'This invitation was withdrawn or declined.', session_closed: 'This experience is no longer open (cancelled or already started).', already_joined: 'You are already part of this experience.', random_pack: 'Surprise me',
      pseudonym: 'Your first name or nickname', birth: 'Date of birth', terms_pre: 'I am at least 16 and I accept the ',
      terms_link: 'terms of use', join: 'Join', joining: 'One moment…', accept: 'Accept', decline: 'Decline',
      modes: { how_well_do_you_know_me: 'How Well Do You Know Me?', what_connects_us: 'What Connects Us?',
        do_you_remember: 'Do You Remember?', things_i_never_told_you: 'Things I Never Told You',
        our_impact_on_each_other: 'Our Impact on Each Other', mixed: 'Mixed Themes' },
      mode_desc: { how_well_do_you_know_me: 'One answers for themselves, the other guesses.', what_connects_us: 'Your tastes, your values, what you share.',
        do_you_remember: 'Your shared memories.', things_i_never_told_you: "What doesn't get said every day.",
        our_impact_on_each_other: 'What you bring each other.' },
      play_modes: { direct: 'Live (at the same time)', async: 'At your own pace', single_phone: 'On a single phone' },
      status: { draft: 'Draft', invited: 'Invitation sent', in_progress: 'In progress', completed: 'Finished', canceled: 'Canceled' },
      invited_by: "You've been invited to play:", invited_by_name: function (n) { return n + ' invites you'; },
      skip: 'Skip', answer: 'Your answer', send: 'Send', optional_text: 'A few more words (optional)',
      keep_private: 'Keep it to myself (do not show my answer)',
      waiting: 'Waiting for the other person…', revealed: 'Revealed!', you: 'You', partner: 'The other person', kept: '(kept private)',
      done: 'Session finished. Thank you!', canceled: 'This session was canceled.', progress: function (a, b) { return a + ' / ' + b; },
      need_login: 'Sign in to your Impact Challenge account to create a game and see your invitations.', login: 'Sign in',
      disabled: 'Between Us is not available yet.', notifs: 'Notifications', no_notifs: 'No notifications yet.',
      mark_read: 'Mark all as read', invites: 'Invitations', no_invites: 'No pending invitation.',
      mine: 'My games', no_mine: "You don't have any game yet.", open: 'Open', new_game: 'New game',
      choose_mode: 'Experience', choose_pack: 'Question set', choose_play: 'How to play', relation: 'Your relationship (optional, e.g. friend, sister)',
      questions: function (n) { return n + ' questions'; }, create: 'Create and get the link', creating: 'Creating…',
      share_title: 'Invite someone', share_p: 'Send this link to the person of your choice. They can play in their browser, nothing to install. The link is valid for 7 days.',
      copy: 'Copy link', copied: 'Link copied.', share: 'Share', whatsapp: 'WhatsApp', share_text: 'Play Between Us with me:',
      wait_join: 'Waiting for the invited person to join…', no_link: 'The link was sent from another device.',
      new_link: 'Create a link', cancel: 'Cancel the game', confirm_cancel: 'Cancel this game for both of you?',
      propose: 'Create our Our Impact space', proposed: 'Proposal sent. The space will be created when the other person accepts.',
      exists: 'An Our Impact space already exists between you.', back: '← My games', error: 'Something went wrong. Please try again.',
      blocked: 'This invitation cannot be accepted.', full: 'This game already has its two players.' }
  };
  function t() { return STR[state.lang] || STR.fr; }

  function el(tag, attrs, children) {
    var e = document.createElement(tag);
    for (var k in (attrs || {})) {
      if (attrs[k] === null || attrs[k] === undefined || attrs[k] === false) continue;
      if (k === 'class') e.className = attrs[k];
      else if (k === 'text') e.textContent = attrs[k];
      else if (k.indexOf('on') === 0) e.addEventListener(k.slice(2), attrs[k]);
      else e.setAttribute(k, attrs[k] === true ? '' : attrs[k]);
    }
    (children || []).forEach(function (c) { if (c) e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return e;
  }
  function render(nodes) {
    var app = document.getElementById('app');
    app.innerHTML = '';
    nodes.forEach(function (n) { if (n) app.appendChild(n); });
  }
  function applyLang() {
    document.documentElement.lang = state.lang;
    document.documentElement.dir = state.lang === 'ar' ? 'rtl' : 'ltr';
    document.getElementById('lang').value = state.lang;
  }
  function stopPoll() { if (state.poll) { clearTimeout(state.poll); state.poll = null; } }
  function schedule(fn) { stopPoll(); state.poll = setTimeout(function () { if (!document.hidden) fn(); else schedule(fn); }, POLL_MS); }

  function call(action, body, query) {
    var qs = 'action=' + encodeURIComponent(action);
    for (var k in (query || {})) qs += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(query[k]);
    var headers = { 'X-Requested-With': 'impact' };
    var opts = { method: body ? 'POST' : 'GET', credentials: 'same-origin', headers: headers };
    if (body) {
      headers['Content-Type'] = 'application/json';
      if (state.csrf) headers['X-CSRF'] = state.csrf;
      opts.body = JSON.stringify(body);
    }
    return fetch(API + '?' + qs, opts)
      .then(function (r) { return r.json().then(function (j) { j.httpStatus = r.status; return j; }, function () { return { error: 'offline', httpStatus: r.status }; }); })
      .catch(function () { return { error: 'network', httpStatus: 0 }; });
  }
  function errText(r) {
    var s = t();
    if (r && r.fields) return Object.values(r.fields)[0];
    if (r && r.error === 'blocked') return s.blocked;
    if (r && r.error === 'full') return s.full;
    if (r && r.error === 'exists') return s.exists;
    // 2.3.0 : codes d'invitation explicites (sa propre invitation, déjà utilisée, retirée, session fermée).
    if (r && ['own_invite', 'invite_used', 'invite_closed', 'session_closed', 'already_joined'].indexOf(r.error) !== -1) return s[r.error];
    if (r && r.error === 'not_found') return s.expired;
    return s.error;
  }
  function showError(msg) { stopPoll(); render([el('div', { class: 'card err', text: msg })]); }
  function sessionUrl(id) { return 'go.php?s=' + encodeURIComponent(id); }
  function modeLabel(m) { return t().modes[m] || m; }

  // Le lien d'invitation n'est renvoyé qu'à sa création (le serveur ne garde que son empreinte) : on le
  // conserve sur cet appareil pour pouvoir le re-partager tant que la personne n'a pas rejoint.
  function saveLink(id, link) { try { localStorage.setItem('duo_link_' + id, link); } catch (e) {} }
  function loadLink(id) { try { return localStorage.getItem('duo_link_' + id); } catch (e) { return null; } }

  document.getElementById('lang').addEventListener('change', function (e) {
    state.lang = e.target.value;
    try { localStorage.setItem('duo_lang', state.lang); } catch (x) {}
    applyLang();
    start();
  });

  /* ------------------------------------------------------------------ démarrage */

  var booted = false;
  function boot() {
    call('me').then(function (m) {
      state.user = m.user || null;
      state.csrf = m.csrf || null;
      var saved = null;
      try { saved = localStorage.getItem('duo_lang'); } catch (e) {}
      state.lang = saved || (state.user && state.user.lang) || (navigator.language || 'fr').slice(0, 2);
      if (!STR[state.lang]) state.lang = 'fr';
      applyLang();
      booted = true;
      start();
    });
  }
  function start() {
    if (!booted) return;
    stopPoll();
    if (TOKEN) return startInvite();
    if (SID) { state.sessionId = SID; return openSession(); }
    showHub();
  }

  /* --------------------------------------------------------------- lien d'invitation */

  function startInvite() {
    call('duo_invite_peek', null, { token: TOKEN }).then(function (p) {
      if (p.httpStatus === 404 && p.error === 'disabled') { showError(t().disabled); return; }
      if (!p.ok) {
        // Lien déjà utilisé par ce navigateur (rechargement après avoir rejoint) : reprendre la partie.
        if (state.user) return call('duo_my').then(function (r) {
          var item = (r.items || [])[0];
          if (item && item.has_partner) { location.replace(sessionUrl(item.id)); return; }
          showError(errText(p));
        });
        showError(errText(p));
        return;
      }
      if (!localStorage.getItem('duo_lang') && p.lang && STR[p.lang]) { state.lang = p.lang; applyLang(); }
      document.getElementById('t-sub').textContent = t().invited_by + ' ' + modeLabel(p.mode);
      if (p.own) { showError(t().own_invite); return; } // l'hôte ouvre son propre lien
      if (state.user) showAcceptAsUser(p); else showJoin(p);
    });
  }

  function showAcceptAsUser(peek) {
    var s = t();
    var err = el('div', { class: 'err', style: 'display:none' });
    var btn = el('button', { text: s.accept, onclick: function () {
      btn.disabled = true;
      call('duo_accept', { token: TOKEN }).then(function (r) {
        if (!r.ok) { btn.disabled = false; err.textContent = errText(r); err.style.display = ''; return; }
        location.replace(sessionUrl(r.session.id));
      });
    } });
    var no = el('button', { class: 'secondary', text: s.decline, onclick: function () {
      call('duo_decline', { token: TOKEN }).then(function () { location.replace('go.php'); });
    } });
    render([el('div', { class: 'card' }, [
      el('h2', { text: modeLabel(peek.mode) }),
      el('p', { class: 'muted', text: s.mode_desc[peek.mode] || '' }),
      el('p', { class: 'muted', text: s.play_modes[peek.play_mode] || '' }),
      err, el('div', { class: 'actions' }, [btn, no]),
    ])]);
  }

  function showJoin(peek) {
    var s = t();
    var pseudo = el('input', { type: 'text', id: 'f-pseudo', maxlength: '40', autocomplete: 'nickname' });
    var birth = el('input', { type: 'date', id: 'f-birth' });
    var termsBox = el('input', { type: 'checkbox', id: 'f-terms' });
    var err = el('div', { class: 'err', style: 'display:none' });
    var btn = el('button', { text: s.join, id: 'f-join', onclick: function () {
      err.style.display = 'none';
      btn.disabled = true; btn.textContent = s.joining;
      call('duo_guest_join', {
        token: TOKEN, lang: state.lang, pseudonym: pseudo.value,
        birth_date: birth.value, terms: termsBox.checked,
      }).then(function (r) {
        if (!r.ok) {
          btn.disabled = false; btn.textContent = s.join;
          err.textContent = r.error === 'invalid' && !r.fields ? s.expired : errText(r);
          err.style.display = '';
          return;
        }
        state.csrf = r.csrf;
        state.user = r.user;
        // duo_guest_join ne renvoie pas la partie : l'invité n'en a qu'une, celle qu'il vient de rejoindre.
        call('duo_my').then(function (m) {
          var item = (m.items || [])[0];
          if (!item) { showError(s.expired); return; }
          location.replace(sessionUrl(item.id));
        });
      });
    } });
    render([el('div', { class: 'card' }, [
      el('h2', { text: modeLabel(peek.mode) }),
      el('p', { class: 'muted', text: s.mode_desc[peek.mode] || '' }),
      el('label', { for: 'f-pseudo', text: s.pseudonym }), pseudo,
      el('label', { for: 'f-birth', text: s.birth }), birth,
      el('div', { class: 'terms' }, [termsBox, el('label', { for: 'f-terms', style: 'margin:0;font-weight:400' }, [s.terms_pre, el('a', { href: 'conditions.html', target: '_blank', rel: 'noopener', text: s.terms_link })])]),
      err,
      el('div', { class: 'actions' }, [btn]),
    ])]);
  }

  /* ------------------------------------------------------------------------- accueil */

  function showHub() {
    var s = t();
    document.getElementById('t-sub').textContent = 'Impact Challenge';
    if (!state.user) {
      render([el('div', { class: 'card' }, [
        el('p', { text: s.need_login }),
        el('div', { class: 'actions' }, [el('a', { class: 'btn', href: './#rejoindre', text: s.login })]),
      ])]);
      return;
    }
    Promise.all([call('notify_list', null, { lang: state.lang, limit: 8 }), call('duo_invites_pending'), call('duo_my')]).then(function (res) {
      var n = res[0], inv = res[1], my = res[2];
      if (my.httpStatus === 404) { showError(s.disabled); return; }
      render([newGameCard(), invitesCard(inv.items || []), mineCard(my.items || []), notifsCard(n)]);
    });
  }

  function invitesCard(items) {
    var s = t();
    var card = el('div', { class: 'card', id: 'invites' }, [el('h2', { text: s.invites })]);
    if (!items.length) { card.appendChild(el('p', { class: 'muted', text: s.no_invites })); return card; }
    items.forEach(function (it) {
      var acc = el('button', { class: 'small', text: s.accept, onclick: function () {
        acc.disabled = true;
        call('duo_accept', { invite_id: it.invite_id }).then(function (r) {
          if (!r.ok) { acc.disabled = false; alert(errText(r)); return; }
          location.href = sessionUrl(r.session.id);
        });
      } });
      var dec = el('button', { class: 'small secondary', text: s.decline, onclick: function () {
        call('duo_decline', { invite_id: it.invite_id }).then(showHub);
      } });
      card.appendChild(el('div', { class: 'row' }, [
        el('div', { class: 't' }, [el('b', { text: modeLabel(it.mode) }), el('span', { class: 'muted', text: s.invited_by_name(it.host_name) })]),
        el('div', { class: 'actions', style: 'margin:0' }, [acc, dec]),
      ]));
    });
    return card;
  }

  function mineCard(items) {
    var s = t();
    var card = el('div', { class: 'card', id: 'mine' }, [el('h2', { text: s.mine })]);
    if (!items.length) { card.appendChild(el('p', { class: 'muted', text: s.no_mine })); return card; }
    items.forEach(function (it) {
      card.appendChild(el('div', { class: 'row' }, [
        el('div', { class: 't' }, [
          el('b', { text: modeLabel(it.mode) }),
          el('span', { class: 'pill' + (it.status === 'in_progress' ? ' gold' : ''), text: s.status[it.status] || it.status }),
          ' ',
          el('span', { class: 'muted', dir: 'ltr', text: s.progress(it.my_progress, it.total) }),
        ]),
        el('a', { class: 'btn secondary small', href: sessionUrl(it.id), text: s.open }),
      ]));
    });
    return card;
  }

  function notifsCard(r) {
    var s = t();
    var card = el('div', { class: 'card', id: 'notifs' }, [el('h2', {}, [s.notifs, r.unread ? ' ' : null, r.unread ? el('span', { class: 'pill gold', text: String(r.unread) }) : null])]);
    var items = r.items || [];
    if (!items.length) { card.appendChild(el('p', { class: 'muted', text: s.no_notifs })); return card; }
    items.forEach(function (it) {
      var target = it.ref && it.ref.session_id ? sessionUrl(it.ref.session_id) : null;
      var line = el('div', { class: 'row notif' + (it.read ? '' : ' unread') }, [
        el('div', { class: 't', text: it.text }),
        el('span', { class: 'muted', text: new Date(it.created * 1000).toLocaleDateString(state.lang) }),
      ]);
      if (target) { line.style.cursor = 'pointer'; line.addEventListener('click', function () {
        call('notify_mark_read', { id: it.id }).then(function () { location.href = target; });
      }); }
      card.appendChild(line);
    });
    if (r.unread) card.appendChild(el('div', { class: 'actions' }, [el('button', { class: 'small secondary', text: s.mark_read, onclick: function () {
      call('notify_mark_read', { all: true }).then(showHub);
    } })]));
    return card;
  }

  function newGameCard() {
    var s = t();
    var modeSel = el('select', { class: 'f', id: 'f-mode' }, MODES.map(function (m) { return el('option', { value: m, text: modeLabel(m) }); }));
    var desc = el('p', { class: 'muted' });
    var packsBox = el('div', { class: 'packs', id: 'f-packs' });
    var playSel = el('select', { class: 'f', id: 'f-play' }, ['async', 'direct', 'single_phone'].map(function (m) { return el('option', { value: m, text: s.play_modes[m] }); }));
    var relation = el('input', { type: 'text', id: 'f-relation', maxlength: '40' });
    var err = el('div', { class: 'err', style: 'display:none' });
    var picked = null;
    var btn = el('button', { text: s.create, id: 'f-create', disabled: true, onclick: function () {
      if (!picked) return;
      btn.disabled = true; btn.textContent = s.creating; err.style.display = 'none';
      var body = { mode: modeSel.value, play_mode: playSel.value, relation: relation.value, lang: state.lang };
      if (picked === 'random') body.random = true; else body.pack_id = picked; // 2.3.0 : pack tiré au sort côté serveur
      call('duo_create', body).then(function (r) {
        if (!r.ok) { btn.disabled = false; btn.textContent = s.create; err.textContent = errText(r); err.style.display = ''; return; }
        var id = r.session.id;
        call('duo_invite_external', { session: id }).then(function (x) {
          if (x.ok) saveLink(id, x.link);
          location.href = sessionUrl(id);
        });
      });
    } });
    function loadPacks() {
      desc.textContent = s.mode_desc[modeSel.value] || '';
      picked = null; btn.disabled = true;
      packsBox.innerHTML = '';
      call('lib_packs', null, { mode: modeSel.value, lang: state.lang }).then(function (r) {
        var items = r.items || [];
        if (items.length > 1) items = items.concat([{ id: 'random', name: s.random_pack, size: '' }]);
        items.forEach(function (p, i) {
          var b = el('button', { type: 'button', class: 'opt', onclick: function () {
            picked = p.id; btn.disabled = false;
            Array.prototype.forEach.call(packsBox.children, function (c) { c.classList.remove('picked'); });
            b.classList.add('picked');
          } }, [p.name, p.size !== '' && p.name.indexOf(String(p.size)) === -1 ? el('small', { text: s.questions(p.size) }) : null]);
          packsBox.appendChild(b);
          if (i === 0) b.click();
        });
      });
    }
    modeSel.addEventListener('change', loadPacks);
    loadPacks();
    return el('div', { class: 'card', id: 'new' }, [
      el('h2', { text: s.new_game }),
      el('label', { for: 'f-mode', text: s.choose_mode }), modeSel, desc,
      el('label', { text: s.choose_pack }), packsBox,
      el('label', { for: 'f-play', text: s.choose_play }), playSel,
      el('label', { for: 'f-relation', text: s.relation }), relation,
      err, el('div', { class: 'actions' }, [btn]),
    ]);
  }

  /* -------------------------------------------------------------------------- partie */

  function openSession() {
    call('duo_state', null, { session: state.sessionId, lang: state.lang }).then(function (r) {
      if (!r.ok) {
        if (r.httpStatus === 401) { showHub(); return; }
        showError(r.error === 'disabled' ? t().disabled : t().error);
        return;
      }
      renderSession(r);
    });
  }

  function backLink() {
    return state.user ? el('p', {}, [el('a', { href: 'go.php', text: t().back })]) : null;
  }

  function renderSession(r) {
    var s = t();
    var sess = r.session;
    document.getElementById('t-sub').textContent = modeLabel(sess.mode);
    var head = [backLink()];
    if (sess.status === 'canceled') { render(head.concat([el('div', { class: 'card', text: s.canceled })])); stopPoll(); return; }
    if (sess.status === 'draft' || sess.status === 'invited') { renderWaitingRoom(sess, head); return; }

    var bar = el('div', { class: 'progress' }, [el('div', { style: 'width:' + Math.round(100 * sess.my_progress / Math.max(1, sess.total)) + '%' })]);
    // dir=ltr : en RTL, l'algorithme bidi afficherait « 0 / 5 » en « 5 / 0 ».
    var nodes = head.concat([bar, el('p', { class: 'muted', dir: 'ltr', text: s.progress(sess.my_progress, sess.total) })]);
    var questions = r.questions || [];
    var active = questions.length && !questions[0].mine.length ? questions[0] : null;
    if (active) nodes.push(renderActive(active));
    questions.slice(active ? 1 : 0).reverse().forEach(function (q) { nodes.push(renderPast(q)); });
    if (sess.status === 'completed') {
      nodes.splice(head.length + 2, 0, el('div', { class: 'card ok', text: s.done }));
      if (OUR_IMPACT) nodes.push(proposeCard());
    } else if (!active) {
      nodes.splice(head.length + 2, 0, el('div', { class: 'card muted', text: s.waiting }));
    }
    if (sess.status !== 'completed') nodes.push(cancelButton());
    render(nodes);
    // Relire régulièrement seulement quand rien n'attend une saisie (sinon le rendu effacerait la réponse
    // en cours) : on attend l'autre personne, pour une révélation ou pour sa prochaine question.
    if (sess.status === 'in_progress' && !active) schedule(openSession); else stopPoll();
  }

  function renderWaitingRoom(sess, head) {
    var s = t();
    var nodes = head.slice();
    if (sess.is_host) {
      var link = loadLink(sess.id);
      var card = el('div', { class: 'card', id: 'share' }, [el('h2', { text: s.share_title }), el('p', { class: 'muted', text: s.share_p })]);
      if (link) {
        var msg = el('div', { class: 'ok', style: 'display:none', text: s.copied });
        card.appendChild(el('div', { class: 'link', id: 'invite-link', text: link }));
        var actions = el('div', { class: 'actions' }, [
          el('button', { class: 'small', text: s.copy, onclick: function () {
            (navigator.clipboard ? navigator.clipboard.writeText(link) : Promise.reject()).then(function () { msg.style.display = ''; }, function () {
              var r = document.createRange(); r.selectNodeContents(document.getElementById('invite-link'));
              var sel = getSelection(); sel.removeAllRanges(); sel.addRange(r);
            });
          } }),
          el('a', { class: 'btn small secondary', target: '_blank', rel: 'noopener', href: 'https://wa.me/?text=' + encodeURIComponent(s.share_text + ' ' + link), text: s.whatsapp }),
        ]);
        if (navigator.share) actions.appendChild(el('button', { class: 'small secondary', text: s.share, onclick: function () {
          navigator.share({ title: 'Between Us', text: s.share_text, url: link }).catch(function () {});
        } }));
        card.appendChild(actions);
        card.appendChild(msg);
      } else if (sess.status === 'draft') {
        card.appendChild(el('div', { class: 'actions' }, [el('button', { text: s.new_link, onclick: function () {
          call('duo_invite_external', { session: sess.id }).then(function (x) { if (x.ok) saveLink(sess.id, x.link); openSession(); });
        } })]));
      } else {
        card.appendChild(el('p', { class: 'muted', text: s.no_link }));
      }
      nodes.push(card);
    }
    nodes.push(el('div', { class: 'card muted', text: s.wait_join }));
    nodes.push(cancelButton());
    render(nodes);
    schedule(openSession);
  }

  function renderActive(q) {
    var s = t();
    var card = el('div', { class: 'card', id: 'active-q' });
    card.appendChild(el('h2', { text: q.text }));
    var privateBox = el('input', { type: 'checkbox', id: 'f-private' });
    function share() { return privateBox.checked ? 'private' : 'shared'; }
    if (q.type === 'single_choice') {
      q.options.forEach(function (o) {
        card.appendChild(el('button', { class: 'opt', text: o.text, onclick: function () { submitAnswer(q, { option_key: o.id, share: share() }); } }));
      });
    } else if (q.type === 'impact') {
      // Catégorie obligatoire, texte facultatif (§ 2) : envoi au clic sur « Envoyer ».
      var picked = null, sendBtn;
      var optButtons = q.options.map(function (o) {
        var b = el('button', { class: 'opt', text: o.text, onclick: function () {
          picked = o.id; sendBtn.disabled = false;
          optButtons.forEach(function (ob) { ob.classList.remove('picked'); });
          b.classList.add('picked');
        } });
        return b;
      });
      optButtons.forEach(function (b) { card.appendChild(b); });
      var extra = el('textarea', { placeholder: s.optional_text, maxlength: '2000' });
      card.appendChild(extra);
      sendBtn = el('button', { text: s.send, disabled: true, onclick: function () {
        if (picked) submitAnswer(q, { option_key: picked, text: extra.value.trim(), share: share() });
      } });
      card.appendChild(el('div', { class: 'actions' }, [sendBtn]));
    } else {
      var ta = el('textarea', { placeholder: s.answer, maxlength: '2000', id: 'f-answer' });
      card.appendChild(ta);
      card.appendChild(el('div', { class: 'actions' }, [el('button', { text: s.send, onclick: function () {
        if (ta.value.trim()) submitAnswer(q, { text: ta.value.trim(), share: share() });
      } })]));
    }
    card.appendChild(el('div', { class: 'terms' }, [privateBox, el('label', { for: 'f-private', style: 'margin:0;font-weight:400', text: s.keep_private })]));
    card.appendChild(el('div', { class: 'actions' }, [el('button', { class: 'secondary small', text: s.skip, onclick: function () {
      call('duo_skip', { session: state.sessionId, ord: q.ord }).then(openSession);
    } })]));
    return card;
  }

  function submitAnswer(q, extra) {
    stopPoll();
    call('duo_answer', Object.assign({ session: state.sessionId, ord: q.ord, lang: state.lang }, extra)).then(function (r) {
      if (!r.ok && r.fields) { alert(errText(r)); }
      openSession();
    });
  }

  function renderPast(q) {
    var s = t();
    var card = el('div', { class: 'card hist' }, [el('p', { text: q.text })]);
    if (!q.revealed) { card.appendChild(el('p', { class: 'muted', text: s.waiting })); return card; }
    var wrap = el('div', { class: 'reveal' }, [el('span', { class: 'pill gold', text: s.revealed })]);
    [['mine', s.you], ['partner', s.partner]].forEach(function (pair) {
      var row = (q[pair[0]] || [])[0];
      wrap.appendChild(el('div', { class: 'who', text: pair[1] }));
      wrap.appendChild(el('p', { text: row ? answerText(q, row) : s.kept }));
    });
    card.appendChild(wrap);
    return card;
  }
  function answerText(q, row) {
    var s = t();
    if (row.share === 'skip') return s.skip;
    var opt = row.option_key ? ((q.options || []).filter(function (o) { return o.id === row.option_key; })[0] || {}).text || row.option_key : '';
    return [opt, row.text].filter(Boolean).join(' — ') || '—';
  }

  function cancelButton() {
    var s = t();
    return el('div', { class: 'actions' }, [el('button', { class: 'small secondary', text: s.cancel, onclick: function () {
      if (!confirm(s.confirm_cancel)) return;
      call('duo_cancel', { session: state.sessionId }).then(openSession);
    } })]);
  }

  function proposeCard() {
    var s = t();
    var msg = el('div', { style: 'display:none' });
    var btn = el('button', { class: 'secondary', text: s.propose, onclick: function () {
      btn.disabled = true;
      call('ourimpact_propose', { session: state.sessionId }).then(function (r) {
        msg.className = r.ok ? 'ok' : 'err';
        msg.textContent = r.ok ? s.proposed : errText(r);
        msg.style.display = '';
      });
    } });
    return el('div', { class: 'card' }, [btn, msg]);
  }

  boot();
})();
</script>
</body>
</html>
