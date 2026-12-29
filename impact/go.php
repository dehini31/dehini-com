<?php
/**
 * « Between Us » dans le navigateur (docs/impact-2.2.0-spec.md § 2-3, parcours synchronisé 2.4.0 :
 * docs/impact-2.4.0-contrat.md), sans installation :
 *   go.php?duo=<jeton>   lien d'invitation : aperçu (qui invite, ce qui va se passer), puis rejoindre en invité
 *                        (pseudonyme, âge, conditions) ou, déjà connecté, accepter directement (duo_accept)
 *   go.php?s=<id>        un parcours : invitation prête, puis station par station (question, réponse
 *                        enregistrée, révélation, « prêt »), moments découverts, fin ; les sessions d'avant 2.4.0
 *                        (flow 0) gardent leur affichage historique
 *   go.php               accueil privé d'un compte connecté : concept, nouveau parcours, invitations reçues,
 *                        mes parcours (en cours / terminés), notifications
 * Tout le contenu est rendu côté client avec textContent (jamais innerHTML sur une donnée) : noms,
 * pseudonymes, réponses et notifications sont des textes saisis par des personnes. Rien n'est rendu côté
 * serveur à partir du jeton, seulement recopié dans le JS, qui le fait vérifier par l'API.
 */
declare(strict_types=1);

// Verified Android App Links bypass HTTP. Never pass invitation tokens to the store.
if (in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)
    && stripos($_SERVER['HTTP_USER_AGENT'] ?? '', 'Android') !== false
    && !preg_match('/bot|crawler|preview|facebookexternalhit|WhatsApp|TelegramBot/i', $_SERVER['HTTP_USER_AGENT'] ?? '')
    && is_string($_GET['duo'] ?? null)
    && preg_match('/^[A-Za-z0-9_-]{20,128}$/D', $_GET['duo'])
    && !isset($_GET['web'])) {
    header('Cache-Control: private, no-store');
    header('Vary: User-Agent');
    header('Referrer-Policy: no-referrer');
    header('Location: https://play.google.com/store/apps/details?id=com.dehini.defiimpact', true, 302);
    exit;
}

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
<meta name="theme-color" content="#104B31">
<link rel="stylesheet" href="assets/gouache.css?v=1">
<style>
  /* Couleurs, police et formes : assets/gouache.css (thème de l'application) */
  :root { --soft:var(--ink-soft); --gold:var(--mustard); --gold-pale:var(--mustard-pale); }
  * { box-sizing: border-box; }
  body { margin:0; background:var(--cream); color:var(--ink); font:16px/1.6 var(--f); }
  header { position:relative; background:var(--forest); color:var(--paper); padding:22px 20px 84px; }
  header .hills { position:absolute; inset:auto 0 0; height:92px; --hills-h:92px; --sun:44px; --sun-x:76%; --sun-y:6px; }
  :focus-visible { outline:3px solid var(--forest-btn); outline-offset:3px; }
  header :focus-visible { outline-color:var(--mustard); }
  header .in { max-width:560px; margin-inline:auto; }
  main { max-width:600px; margin-inline:auto; }
  header .in { position:relative; z-index:2; display:flex; align-items:center; justify-content:space-between; gap:12px; }
  header h1 { margin:0; font-size:1.3rem; }
  header h1 a { color:var(--paper); text-decoration:none; }
  header p { margin:4px 0 0; color:#E9E0C6; font-size:.9rem; }
  header select { background:transparent; color:var(--paper); border:1px solid var(--sage); border-radius:var(--r-sm); min-height:40px; padding:4px 10px; font:700 .9rem var(--f); }
  header option { color:var(--ink); }
  main { position:relative; z-index:2; padding:6px 20px 60px; }
  h2 { font-size:1.05rem; margin:0 0 10px; }
  .card { background:var(--paper); border:1px solid var(--hairline); border-radius:var(--r-lg); padding:22px; margin-bottom:16px; }
  .muted { color:var(--soft); font-size:.92rem; }
  label { display:block; margin:14px 0 6px; font-weight:700; }
  input[type=text], input[type=date], textarea, select.f { width:100%; padding:10px 12px; border:1.5px solid var(--sand-deep); border-radius:var(--r-sm); font-size:1rem; font-family:inherit; background:var(--paper); }
  textarea { resize:vertical; min-height:80px; }
  .terms { display:flex; align-items:flex-start; gap:8px; margin:16px 0; font-size:.92rem; }
  .terms input { margin-top:3px; }
  button, a.btn { display:inline-block; background:var(--forest); color:var(--paper); border:none; border-radius:var(--r-btn); padding:13px 20px; font-size:1rem; font-weight:700; cursor:pointer; text-decoration:none; font-family:inherit; }
  button:disabled { background:var(--off); color:var(--muted); cursor:default; }
  button.secondary, a.btn.secondary { background:var(--plate); color:var(--forest); }
  button.small { padding:7px 12px; font-size:.9rem; }
  .actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; }
  .opt { display:block; width:100%; text-align:start; background:var(--daub); color:var(--ink); border:none; border-radius:var(--r-sm); padding:12px 14px; margin:6px 0; cursor:pointer; font-size:1rem; font-weight:400; }
  .opt:hover { background:var(--plate); }
  .opt.picked { background:var(--gold); }
  .err { color:var(--terra); background:var(--terra-pale); border-radius:var(--r-sm); padding:10px 14px; margin:10px 0; }
  .ok { color:var(--forest); background:var(--daub); border-radius:var(--r-sm); padding:10px 14px; margin:10px 0; }
  .progress { height:6px; background:var(--daub); border-radius:99px; overflow:hidden; margin-bottom:6px; }
  .progress > div { height:100%; background:var(--gold); }
  .reveal { border-top:2px solid var(--daub); margin-top:14px; padding-top:14px; }
  .reveal .who { font-weight:700; font-size:.85rem; color:var(--soft); }
  .hist { opacity:.8; }
  .row { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 0; border-top:1px solid var(--daub); }
  .row:first-of-type { border-top:none; }
  .row .t { flex:1; min-width:0; }
  .row .t b { display:block; }
  .pill { display:inline-block; font-size:.78rem; padding:2px 8px; border-radius:99px; background:var(--daub); color:var(--forest); }
  .pill.gold { background:var(--gold); color:var(--ink); }
  .notif.unread { font-weight:700; }
  .link { word-break:break-all; background:var(--cream); border-radius:var(--r-sm); padding:10px 12px; font-size:.9rem; }
  .packs .opt small { display:block; color:var(--soft); }
  footer { color:var(--soft); font-size:.85rem; text-align:center; padding:0 20px 40px; }
  footer a { color:var(--soft); }
  /* 2.4.0 : parcours synchronisé (stations, binôme, réponses empilées, moments) */
  button, a.btn { min-height:50px; }
  button.small, a.btn.small { min-height:40px; }
  [hidden] { display:none !important; }
  .back { margin:0 0 10px; }
  .back a { color:var(--forest); font-weight:700; }
  .kicker { color:var(--soft); font-size:.85rem; font-weight:700; margin:0 0 4px; }
  .center { text-align:center; }
  h2.sec { margin:24px 0 10px; }
  h3.sub { font-size:.95rem; margin:14px 0 2px; color:var(--soft); }
  .notice { background:var(--gold-pale); }
  /* 2.5.1 : conversation du binôme */
  .chat-list { max-height:320px; overflow-y:auto; display:flex; flex-direction:column; gap:6px; margin:8px 0; }
  .chat-list .msg { max-width:85%; padding:8px 10px; border-radius:var(--r-sm); background:var(--daub); display:flex; flex-direction:column; gap:2px; white-space:pre-wrap; overflow-wrap:anywhere; }
  .chat-list .msg.mine { margin-inline-start:auto; background:var(--gold-pale); }
  .chat-list .msg .at { font-size:.75rem; }
  .chat-row { display:flex; gap:8px; align-items:flex-end; }
  .chat-row textarea { min-height:44px; }
  .ok-card { background:var(--gold); border-color:var(--gold); }
  .ok-card .muted, .ok-card .kicker { color:var(--ink); }
  .stepper { display:flex; align-items:center; justify-content:center; margin:2px 0 4px; }
  .stepper .dot { flex:none; width:34px; height:34px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:.9rem; background:var(--daub); color:var(--soft); }
  .stepper .dot.done { background:var(--forest); color:var(--paper); }
  .stepper .dot.cur { background:var(--gold); color:var(--ink); box-shadow:0 0 0 4px var(--gold-pale); }
  .stepper .bar { flex:1 1 auto; max-width:40px; min-width:8px; height:3px; background:var(--daub); }
  .stepper .bar.done { background:var(--forest); }
  .stepper.small .dot { width:26px; height:26px; font-size:.78rem; }
  .stepper.small .dot.cur { box-shadow:0 0 0 3px var(--gold-pale); }
  .stepper.small .bar { min-width:3px; }
  .segs { display:flex; gap:3px; margin:6px 0; }
  .segs .seg { flex:1; height:10px; border-radius:99px; background:var(--daub); }
  .segs .seg.done { background:var(--forest); }
  .segs .seg.cur { background:var(--gold); }
  .head p { margin:6px 0 0; }
  .pair { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:12px; }
  .chip { background:var(--cream); border-radius:var(--r-sm); padding:8px 12px; min-width:0; border:2px solid transparent; }
  .chip b { display:block; overflow-wrap:anywhere; }
  .chip .st { display:block; font-size:.86rem; }
  .chip .pres { display:block; font-size:.78rem; color:var(--soft); }
  .chip.locked { border-color:var(--sage-bright); }
  .chip.typing .st { font-style:italic; }
  .ans { border-radius:var(--r-sm); padding:10px 14px; margin:12px 0 0; }
  .ans .lbl { display:block; font-size:.8rem; font-weight:700; color:var(--soft); margin-bottom:2px; }
  .ans p { margin:4px 0; }
  .ans.me { background:var(--daub); }
  .ans.pa { background:var(--gold-pale); }
  .txt { white-space:pre-wrap; overflow-wrap:anywhere; }
  .note { font-style:italic; color:var(--soft); }
  .react-box { margin-top:12px; }
  .react-box p { margin:6px 0; }
  .reacts { display:flex; flex-wrap:wrap; gap:8px; }
  .reacts button { background:var(--paper); color:var(--ink); border:1px solid var(--sage-bright); min-width:52px; min-height:48px; padding:4px 10px; font-size:1.3rem; font-weight:400; }
  .reacts button[aria-pressed="true"] { background:var(--gold); border-color:var(--gold); }
  details.moment { background:var(--paper); border-radius:var(--r-lg); padding:14px 18px; border:1px solid var(--hairline); margin-bottom:10px; }
  details.moment summary { cursor:pointer; line-height:1.5; }
  details.moment summary b { font-weight:700; }
  .row .t .who { display:block; }
  .row .t .tags { display:flex; flex-wrap:wrap; align-items:center; gap:6px; margin-top:2px; }
  .cancel { margin-top:22px; }
  textarea#f-answer { min-height:120px; }
  @media (max-width:360px) { .pair { grid-template-columns:1fr; } }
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
</div><div class="hills" aria-hidden="true"></div></header>
<main id="app"><div class="card muted">…</div></main>
<footer><a href="./" id="t-home">Impact Challenge</a></footer>
<script>
(function () {
  var TOKEN = <?= json_encode($token, JSON_UNESCAPED_SLASHES) ?>;
  var SID = <?= json_encode($sid) ?>;
  var API = './api.php';
  var POLL_MS = 4000;
  // 2.4.0 : relecture toutes les 3 s pendant un parcours (premier plan seulement), présence toutes les 20 s,
  // signal « écrit… » au plus toutes les 2,5 s, considéré terminé après 8 s sans frappe (le serveur l'oublie
  // de lui-même après 12 s).
  var CHAT_POLL_MS = 5000, SYNC_POLL_MS = 3000, HEARTBEAT_MS = 20000, TYPING_EVERY_MS = 2500, TYPING_IDLE_MS = 8000;
  // Our Impact est reporté après 2.2.0 : sa proposition reste codée (proposeCard) mais n'est pas affichée.
  var OUR_IMPACT = false;
  var state = { lang: 'fr', csrf: null, user: null, sessionId: null, poll: null };
  // État du parcours synchronisé affiché : dernière réponse appliquée, clé de la vue (quand elle change,
  // la vue est reconstruite ; sinon seuls les états du binôme sont mis à jour, sans toucher à la saisie,
  // au focus ni au défilement), numéro de requête (une réponse plus ancienne que la dernière demandée est
  // ignorée), battement de présence et dernier signal « écrit… ».
  var J = { data: null, key: null, seq: 0, hb: null, lastInput: 0, lastTyping: 0, notice: null };

  var MODES = ['impact_compare', 'impact_guess'];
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
  // 2.4.0 : parcours synchronisé (docs/impact-2.4.0-contrat.md). Ajoutés aux textes 2.3.0 ci-dessus ;
  // « privé » veut dire accès réservé aux deux personnes, jamais une promesse de chiffrement.
  var STR24 = {
    fr: { bu_title: 'Between Us — un parcours à deux',
      bu_intro1: 'Un espace privé entre deux personnes : amis, collègues, famille, binôme de défi…',
      bu_intro2: 'Vous répondez aux mêmes questions, une station à la fois, et découvrez vos réponses ensemble.',
      private_note: "Privé : personne d'autre que vous deux n'y a accès. Rien n'est publié sur un profil, un groupe ou un fil.",
      start_journey: 'Commencer un nouveau parcours', my_journeys: 'Mes parcours privés', ongoing: 'En cours', finished: 'Terminés',
      no_journeys: "Vous n'avez pas encore de parcours.", resume: 'Reprendre', view: 'Revoir',
      with_name: function (n) { return 'Avec ' + n; }, not_joined_yet: "Votre compagnon de route n'a pas encore rejoint",
      station_of: function (a, b) { return 'Station ' + a + ' sur ' + b; }, station_n: function (n) { return 'Station ' + n; },
      stations_done: function (a, b) { return 'Découvertes ensemble : ' + a + ' sur ' + b; },
      phase: { invite: 'Invitation en attente', answer: 'À vous de répondre', waiting: 'Réponse enregistrée', reveal: 'Révélation à voir', done: 'Terminé', closed: 'Fermé' },
      legacy_pill: 'Avant la mise à jour', legacy_note: 'Parcours commencé avant la mise à jour : chacun y avance à son rythme, comme avant.',
      choose_theme: 'Thème du parcours',
      invite_ready: "L'invitation est prête",
      share_p24: "Envoyez ce lien à la personne de votre choix : elle peut rejoindre depuis l'application ou son navigateur, sans rien installer. Le lien sert une seule fois et reste valable 7 jours.",
      waiting_companion: 'En attente que votre compagnon de route rejoigne', link_state: "Lien créé. Personne ne l'a encore utilisé.",
      link_state_other: 'Lien créé depuis un autre appareil. Personne ne l’a encore utilisé.',
      no_need_stay: 'Inutile de rester ici. Votre parcours est enregistré, vous pourrez revenir plus tard.',
      notif_hint: 'Quand ce sera à vous, un avis apparaîtra dans vos notifications Impact Challenge.',
      chat_title: 'Conversation', chat_placeholder: 'Écrire un message…', chat_send: 'Envoyer', chat_empty: "Aucun message pour l'instant.",
      chat_note: "Visible seulement par vous deux. Vos réponses restent cachées jusqu'à la révélation ; ce que vous écrivez ici se voit tout de suite.",
      chat_sending: 'Envoi…', chat_failed: "Échec de l'envoi", chat_retry: 'Réessayer', unread_n: function (n) { return n + (n > 1 ? ' messages non lus' : ' message non lu'); },
      delete_j: 'Supprimer', hide_j: 'Retirer', action_failed: 'Action impossible pour le moment. Réessayez.',
      confirm_delete_j: 'Supprimer ce parcours pour vous deux ? Il disparaîtra aussi de la liste de votre partenaire.',
      confirm_hide_j: 'Retirer ce parcours de votre historique ? Votre partenaire le garde.',
      back_journeys: 'Retour à mes parcours', cancel_journey: 'Annuler ce parcours', confirm_cancel_j: 'Annuler ce parcours pour vous deux ? Ce ne sera plus possible de le reprendre.',
      journey_invite: function (n) { return n + ' vous invite à un parcours à deux'; },
      how_it_goes: "Vous répondrez aux mêmes questions, une station à la fois. Les réponses ne se dévoilent que lorsque vous avez confirmé tous les deux, et personne ne passe seul à la suite.",
      companion: 'Votre compagnon de route', journey_progress: 'Progression du parcours', step_done: 'découverte', step_current: 'en cours', step_next: 'à venir',
      me_not_confirmed: 'Pas encore confirmé', me_confirmed: 'Réponse confirmée', me_ready: 'Prêt·e à continuer',
      st_not_joined: "N'a pas encore rejoint", st_not_confirmed: "N'a pas encore confirmé", st_typing: 'Écrit sa réponse…',
      st_confirmed: 'A confirmé sa réponse', st_ready: 'Prêt·e à continuer',
      pres_online: 'En ligne en ce moment', pres_offline: 'Hors ligne pour le moment', pres_unknown: 'État de connexion inconnu',
      q_hint: 'Répondez sincèrement : votre compagnon découvrira votre réponse quand vous aurez confirmé tous les deux.',
      hint_self: 'Répondez pour vous-même : votre compagnon essaie de deviner.', hint_guess: 'Devinez ce que votre compagnon a répondu pour lui-même.',
      answer_ph: 'Écrivez votre réponse ici…', confirm: 'Confirmer ma réponse', saving: 'Enregistrement…',
      skip_station: 'Passer cette station', confirm_skip: 'Passer cette station ? Votre compagnon verra seulement que vous l’avez passée.',
      net_err: 'Pas de connexion. Votre saisie est conservée : réessayez.', net_retry: 'Connexion perdue, nouvel essai en cours… Rien de ce que vous avez écrit n’est perdu.',
      moved_on: 'Le parcours a avancé : voici la station actuelle.',
      saved_title: 'Votre réponse est enregistrée', reveal_after: 'Vos réponses apparaîtront quand vous aurez confirmé tous les deux.',
      my_answer: 'Ma réponse', my_guess: 'Ma devinette', partner_answer: function (n) { return 'Réponse de ' + n; }, partner_guess: function (n) { return 'Devinette de ' + n; },
      mine_private: 'Gardée pour vous : votre compagnon ne la voit pas.', kept_private: 'Réponse gardée privée', skipped: 'Station passée',
      reveal_title: 'Moment de découverte', react_q: 'Une réaction ? (facultatif, vous pouvez continuer sans)',
      your_reaction: 'Votre réaction :', partner_reacted: function (n, e) { return n + ' a réagi ' + e; },
      ready_btn: 'Je suis prêt·e à continuer', ready_last: 'Je suis prêt·e à terminer',
      you_ready_wait: function (n) { return 'Vous êtes prêt·e. On attend ' + n + ' pour passer ensemble à la suite.'; },
      moments: 'Moments découverts ensemble',
      done_title: 'Vous avez terminé votre parcours ensemble', done_p: 'Toutes les stations sont derrière vous. Ce récapitulatif reste privé, entre vous deux.',
      new_journey: 'Nouveau parcours', closed_title: "Ce parcours n'est plus ouvert",
      closed_p: "Il a été annulé ou n'est plus accessible. Son contenu n'est plus affiché.",
      update_required: "Ce parcours demande la dernière version d'Impact Challenge. Mettez l'application à jour ou continuez dans le navigateur.",
      not_revealed: 'Attendez que vous ayez confirmé tous les deux.', rate: 'Trop de tentatives : réessayez dans un instant.',
      react_label: function (e) { return 'Réagir ' + e; } },
    ar: { bu_title: 'Between Us — رحلة مشتركة',
      bu_intro1: 'مساحة خاصة بين شخصين: أصدقاء، زملاء، عائلة، شركاء تحدٍّ…',
      bu_intro2: 'تجيبان عن الأسئلة نفسها، محطة بعد محطة، وتكتشفان إجابتيكما معاً.',
      private_note: 'خاصة: لا يطّلع عليها أحد غيركما. لا يُنشر شيء في ملف شخصي أو مجموعة أو صفحة عامة.',
      start_journey: 'بدء رحلة جديدة', my_journeys: 'رحلاتي الخاصة', ongoing: 'جارية', finished: 'منتهية',
      no_journeys: 'ليست لديك رحلة بعد.', resume: 'متابعة', view: 'عرض',
      with_name: function (n) { return 'مع ' + n; }, not_joined_yet: 'لم ينضم رفيقك بعد',
      station_of: function (a, b) { return 'المحطة ' + a + ' من ' + b; }, station_n: function (n) { return 'المحطة ' + n; },
      stations_done: function (a, b) { return 'اكتشفتماها معاً: ' + a + ' من ' + b; },
      phase: { invite: 'الدعوة في الانتظار', answer: 'دورك للإجابة', waiting: 'إجابتك محفوظة', reveal: 'لحظة الاكتشاف بانتظارك', done: 'منتهية', closed: 'مغلقة' },
      legacy_pill: 'قبل التحديث', legacy_note: 'رحلة بدأت قبل التحديث: يتقدم فيها كل واحد بوتيرته كما في السابق.',
      choose_theme: 'موضوع الرحلة',
      invite_ready: 'الدعوة جاهزة',
      share_p24: 'أرسل هذا الرابط إلى الشخص الذي تختاره: يمكنه الانضمام من التطبيق أو من المتصفح دون تثبيت أي شيء. يُستخدم الرابط مرة واحدة ويبقى صالحاً 7 أيام.',
      waiting_companion: 'في انتظار انضمام رفيقك', link_state: 'تم إنشاء الرابط. لم يستخدمه أحد بعد.',
      link_state_other: 'أُنشئ الرابط من جهاز آخر. لم يستخدمه أحد بعد.',
      no_need_stay: 'لا تحتاج إلى البقاء هنا. رحلتك محفوظة ويمكنك العودة لاحقاً.',
      notif_hint: 'عندما يحين دورك، سيظهر تنبيه في إشعارات Impact Challenge.',
      chat_title: 'المحادثة', chat_placeholder: 'اكتب رسالة…', chat_send: 'إرسال', chat_empty: 'لا توجد رسائل بعد.',
      chat_note: 'لا يراها إلا أنتما. تبقى إجاباتكما مخفية حتى الكشف، أما ما تكتبانه هنا فيظهر فوراً.',
      chat_sending: 'جارٍ الإرسال…', chat_failed: 'تعذّر الإرسال', chat_retry: 'إعادة المحاولة', unread_n: function (n) { return 'رسائل غير مقروءة: ' + n; },
      delete_j: 'حذف', hide_j: 'إزالة', action_failed: 'تعذّر تنفيذ الإجراء الآن. حاول مرة أخرى.',
      confirm_delete_j: 'حذف هذه الرحلة لكليكما؟ ستختفي أيضاً من قائمة شريكك.',
      confirm_hide_j: 'إزالة هذه الرحلة من سجلّك؟ سيحتفظ بها شريكك.',
      back_journeys: 'العودة إلى رحلاتي', cancel_journey: 'إلغاء هذه الرحلة', confirm_cancel_j: 'إلغاء هذه الرحلة لكليكما؟ لن يمكن استئنافها بعد ذلك.',
      journey_invite: function (n) { return 'دعوة من ' + n + ' إلى رحلة مشتركة'; },
      how_it_goes: 'ستجيبان عن الأسئلة نفسها، محطة واحدة في كل مرة. لا تظهر الإجابات إلا بعد أن تؤكداها معاً، ولا ينتقل أحد إلى المحطة التالية وحده.',
      companion: 'رفيقك', journey_progress: 'تقدّم الرحلة', step_done: 'مكتملة', step_current: 'الحالية', step_next: 'قادمة',
      me_not_confirmed: 'إجابتك لم تُؤكَّد بعد', me_confirmed: 'أكدت إجابتك', me_ready: 'أنت على استعداد للمتابعة',
      st_not_joined: 'بانتظار الانضمام', st_not_confirmed: 'الإجابة لم تُؤكَّد بعد', st_typing: 'جارٍ كتابة الإجابة…',
      st_confirmed: 'تم تأكيد الإجابة', st_ready: 'على استعداد للمتابعة',
      pres_online: 'متصل الآن', pres_offline: 'غير متصل حالياً', pres_unknown: 'حالة الاتصال غير معروفة',
      q_hint: 'اكتب إجابتك بصدق، سيكتشفها رفيقك بعد أن تؤكداها معاً.',
      hint_self: 'أجب عن نفسك: رفيقك يحاول التخمين.', hint_guess: 'خمّن ما أجاب به رفيقك عن نفسه.',
      answer_ph: 'اكتب إجابتك هنا…', confirm: 'تأكيد إجابتي', saving: 'جارٍ الحفظ…',
      skip_station: 'تخطي هذه المحطة', confirm_skip: 'تخطي هذه المحطة؟ سيرى رفيقك فقط أنك تخطيتها.',
      net_err: 'لا يوجد اتصال. ما كتبته محفوظ: أعد المحاولة.', net_retry: 'انقطع الاتصال، جارٍ إعادة المحاولة… لم يضع شيء مما كتبته.',
      moved_on: 'تقدمت الرحلة: هذه هي المحطة الحالية.',
      saved_title: 'إجابتك محفوظة', reveal_after: 'ستظهر إجابتكما بعد تأكيدكما معاً.',
      my_answer: 'إجابتي', my_guess: 'تخميني', partner_answer: function (n) { return 'إجابة ' + n; }, partner_guess: function (n) { return 'تخمين ' + n; },
      mine_private: 'محتفظ بها لك: لا يراها رفيقك.', kept_private: 'إجابة محتفظ بها', skipped: 'تم تخطي المحطة',
      reveal_title: 'لحظة الاكتشاف', react_q: 'هل تريد التفاعل؟ (اختياري، يمكنك المتابعة دونه)',
      your_reaction: 'تفاعلك:', partner_reacted: function (n, e) { return 'تفاعل ' + n + ' ' + e; },
      ready_btn: 'أنا على استعداد للمتابعة', ready_last: 'أنا على استعداد لإنهاء الرحلة',
      you_ready_wait: function (n) { return 'أنت على استعداد. في انتظار ' + n + ' لتنتقلا معاً إلى المحطة التالية.'; },
      moments: 'لحظات اكتشفناها معاً',
      done_title: 'أكملتما رحلتكما', done_p: 'أنهيتما كل المحطات. يبقى هذا الملخص خاصاً بينكما.',
      new_journey: 'رحلة جديدة', closed_title: 'لم تعد هذه الرحلة مفتوحة',
      closed_p: 'أُلغيت أو لم تعد متاحة. لم يعد محتواها معروضاً.',
      update_required: 'تتطلب هذه الرحلة أحدث إصدار من Impact Challenge. حدّث التطبيق أو تابع من المتصفح.',
      not_revealed: 'انتظر حتى تؤكدا إجابتيكما معاً.', rate: 'محاولات كثيرة: أعد المحاولة بعد لحظة.',
      react_label: function (e) { return 'تفاعل ' + e; } },
    en: { bu_title: 'Between Us — a shared journey',
      bu_intro1: 'A private space between two people: friends, colleagues, family, challenge partners…',
      bu_intro2: 'You answer the same questions, one station at a time, and discover your answers together.',
      private_note: 'Private: only the two of you can access it. Nothing is posted to a profile, group or feed.',
      start_journey: 'Start a new journey', my_journeys: 'My private journeys', ongoing: 'Ongoing', finished: 'Finished',
      no_journeys: "You don't have a journey yet.", resume: 'Resume', view: 'View',
      with_name: function (n) { return 'With ' + n; }, not_joined_yet: "Your companion hasn't joined yet",
      station_of: function (a, b) { return 'Station ' + a + ' of ' + b; }, station_n: function (n) { return 'Station ' + n; },
      stations_done: function (a, b) { return 'Discovered together: ' + a + ' of ' + b; },
      phase: { invite: 'Invitation pending', answer: 'Your turn to answer', waiting: 'Answer saved', reveal: 'Reveal ready', done: 'Finished', closed: 'Closed' },
      legacy_pill: 'Before the update', legacy_note: 'Journey started before the update: each of you goes at your own pace, as before.',
      choose_theme: 'Journey theme',
      invite_ready: 'Your invitation is ready',
      share_p24: 'Send this link to the person of your choice: they can join from the app or their browser, nothing to install. The link works once and stays valid for 7 days.',
      waiting_companion: 'Waiting for your companion to join', link_state: 'Link created. Nobody has used it yet.',
      link_state_other: 'Link created from another device. Nobody has used it yet.',
      no_need_stay: "You don't need to stay here. Your journey is saved and you can come back later.",
      notif_hint: "When it's your turn, a notice will appear in your Impact Challenge notifications.",
      chat_title: 'Conversation', chat_placeholder: 'Write a message…', chat_send: 'Send', chat_empty: 'No messages yet.',
      chat_note: 'Only the two of you can see it. Your answers stay hidden until the reveal; what you write here is visible right away.',
      chat_sending: 'Sending…', chat_failed: 'Not sent', chat_retry: 'Retry', unread_n: function (n) { return n + (n > 1 ? ' unread messages' : ' unread message'); },
      delete_j: 'Delete', hide_j: 'Remove', action_failed: 'This action is not possible right now. Please try again.',
      confirm_delete_j: "Delete this journey for both of you? It will also disappear from your partner's list.",
      confirm_hide_j: 'Remove this journey from your history? Your partner keeps it.',
      back_journeys: 'Back to my journeys', cancel_journey: 'Cancel this journey', confirm_cancel_j: 'Cancel this journey for both of you? It cannot be resumed afterwards.',
      journey_invite: function (n) { return n + ' invites you to a shared journey'; },
      how_it_goes: 'You will answer the same questions, one station at a time. Answers are revealed only once you have both confirmed, and nobody moves on alone.',
      companion: 'Your companion', journey_progress: 'Journey progress', step_done: 'discovered', step_current: 'current', step_next: 'upcoming',
      me_not_confirmed: 'Not confirmed yet', me_confirmed: 'Answer confirmed', me_ready: 'Ready to continue',
      st_not_joined: "Hasn't joined yet", st_not_confirmed: "Hasn't confirmed yet", st_typing: 'Is writing their answer…',
      st_confirmed: 'Confirmed their answer', st_ready: 'Ready to continue',
      pres_online: 'Online now', pres_offline: 'Offline at the moment', pres_unknown: 'Connection status unknown',
      q_hint: 'Answer honestly: your companion will discover your answer once you have both confirmed.',
      hint_self: 'Answer for yourself: your companion tries to guess.', hint_guess: 'Guess what your companion answered about themselves.',
      answer_ph: 'Write your answer here…', confirm: 'Confirm my answer', saving: 'Saving…',
      skip_station: 'Skip this station', confirm_skip: 'Skip this station? Your companion will only see that you skipped it.',
      net_err: 'No connection. What you wrote is kept: try again.', net_retry: 'Connection lost, retrying… Nothing you wrote is lost.',
      moved_on: 'The journey moved on: here is the current station.',
      saved_title: 'Your answer is saved', reveal_after: 'Your answers will appear once you have both confirmed.',
      my_answer: 'My answer', my_guess: 'My guess', partner_answer: function (n) { return n + "'s answer"; }, partner_guess: function (n) { return n + "'s guess"; },
      mine_private: 'Kept for you: your companion cannot see it.', kept_private: 'Answer kept private', skipped: 'Station skipped',
      reveal_title: 'Moment of discovery', react_q: 'React? (optional, you can continue without)',
      your_reaction: 'Your reaction:', partner_reacted: function (n, e) { return n + ' reacted ' + e; },
      ready_btn: "I'm ready to continue", ready_last: "I'm ready to finish",
      you_ready_wait: function (n) { return "You're ready. Waiting for " + n + ' so you move on together.'; },
      moments: 'Moments we discovered together',
      done_title: 'You completed your journey together', done_p: 'Every station is behind you. This recap stays private between the two of you.',
      new_journey: 'New journey', closed_title: 'This journey is no longer open',
      closed_p: 'It was canceled or is no longer accessible. Its content is no longer shown.',
      update_required: 'This journey needs the latest Impact Challenge version. Update the app or continue in your browser.',
      not_revealed: 'Wait until you have both confirmed.', rate: 'Too many attempts: try again in a moment.',
      react_label: function (e) { return 'React ' + e; } }
  };
  ['fr', 'ar', 'en'].forEach(function (l) { for (var k in STR24[l]) STR[l][k] = STR24[l][k]; });

  ['ar','fr','en'].forEach(function (lang,i) {
    var x = STR[lang];
    Object.assign(x.modes, {
      impact_compare:['بين تجربتين','Deux vécus','Two perspectives'][i],
      impact_guess:['خمّن أثري','Devine mon ressenti','Guess my impact'][i],
      impact_letters:['أثرك فيّ','Ton empreinte en moi','Your impact on me'][i]
    });
    Object.assign(x.mode_desc, {
      impact_compare:['كل واحد يختار أثر التجربة عليه.','Chacun choisit son ressenti.','Compare how the experience affected you.'][i],
      impact_guess:['صاحب الدعوة يجيب والضيف يخمّن، ثم تتبدّل الأدوار.','Devinez à tour de rôle.','Take turns guessing the other person’s impact.'][i],
      impact_letters:['اكتبا عن موقف جمعكما وأثره.','Écrivez un mot sur un moment partagé.','Write about a moment together and its impact.'][i]
    });
    x.bayRule=['إذا تخطّى أحدكما أو احتفظ بإجابته، لن تنكشف أي إجابة.','Si l’un passe ou garde sa réponse privée, rien ne sera dévoilé.','If either skips or keeps an answer private, neither answer is shared.'][i];
  });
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
  function schedule(fn, ms) { stopPoll(); state.poll = setTimeout(function () { if (!document.hidden) fn(); else schedule(fn, ms); }, ms || POLL_MS); }

  // Chaque appel annonce le protocole Between Us 2.4.0 (X-Impact-Duo: 2) : les nouvelles sessions sont
  // synchronisées, et le serveur refuse ces sessions aux clients qui ne l'envoient pas (426 update_required).
  function call(action, body, query, keepalive) {
    var qs = 'action=' + encodeURIComponent(action);
    for (var k in (query || {})) qs += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(query[k]);
    var headers = { 'X-Requested-With': 'impact', 'X-Impact-Duo': '2' };
    var opts = { method: body ? 'POST' : 'GET', credentials: 'same-origin', headers: headers };
    if (keepalive) opts.keepalive = true;
    if (body) {
      headers['Content-Type'] = 'application/json';
      if (state.csrf) headers['X-CSRF'] = state.csrf;
      opts.body = JSON.stringify(body);
    }
    return fetch(API + '?' + qs, opts)
      .then(function (r) { return r.json().then(function (j) { j.httpStatus = r.status; return j; }, function () { return { error: 'offline', httpStatus: r.status }; }); })
      .catch(function () { return { error: 'network', httpStatus: 0 }; });
  }
  function isNetErr(r) { return !r || r.httpStatus === 0 || r.error === 'network' || r.error === 'offline'; }
  function errText(r) {
    var s = t();
    if (r && r.fields) return Object.values(r.fields)[0];
    if (r && r.error === 'blocked') return s.blocked;
    if (r && r.error === 'full') return s.full;
    if (r && r.error === 'exists') return s.exists;
    // 2.3.0 : codes d'invitation explicites (sa propre invitation, déjà utilisée, retirée, session fermée).
    if (r && ['own_invite', 'invite_used', 'invite_closed', 'session_closed', 'already_joined'].indexOf(r.error) !== -1) return s[r.error];
    // 2.4.0 : parcours synchronisé.
    if (r && r.error === 'update_required') return s.update_required;
    if (r && r.error === 'not_revealed') return s.not_revealed;
    if (r && r.error === 'not_current') return s.moved_on;
    if (r && r.error === 'rate') return s.rate;
    if (isNetErr(r)) return s.net_err;
    if (r && r.error === 'not_found') return s.expired;
    return s.error;
  }
  function showError(msg) { stopPoll(); stopHeartbeat(); render([el('div', { class: 'card err', text: msg }), journeysLink()]); }
  function sessionUrl(id) { return 'go.php?s=' + encodeURIComponent(id); }
  function modeLabel(m) { return t().modes[m] || m; }

  // Le lien d'invitation n'est renvoyé qu'à sa création (le serveur ne garde que son empreinte) : on le
  // conserve sur cet appareil pour pouvoir le re-partager tant que la personne n'a pas rejoint.
  function saveLink(id, link) { try { localStorage.setItem('duo_link_' + id, link); } catch (e) {} }
  function loadLink(id) { try { return localStorage.getItem('duo_link_' + id); } catch (e) { return null; } }

  // Brouillon d'une réponse non confirmée : gardé dans cet onglet seulement (sessionStorage, effacé à sa
  // fermeture : rien ne reste sur un ordinateur partagé) et jamais envoyé au serveur avant « Confirmer ».
  function draftKey(ord) { return 'duo_draft_' + state.sessionId + '_' + ord; }
  function loadDraft(ord) { try { return JSON.parse(sessionStorage.getItem(draftKey(ord)) || 'null') || {}; } catch (e) { return {}; } }
  function saveDraft(ord, d) { try { sessionStorage.setItem(draftKey(ord), JSON.stringify(d)); } catch (e) {} }
  function clearDraft(ord) { try { sessionStorage.removeItem(draftKey(ord)); } catch (e) {} }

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
    J.key = null;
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

  /** En-tête d'une invitation : qui invite, le thème, et ce qui se passe ensuite (parcours synchronisé). */
  function peekIntro(peek) {
    var s = t();
    var sync = peek.flow >= 1;
    return [
      sync && peek.host_name ? el('p', { class: 'kicker', text: s.journey_invite(peek.host_name) }) : null,
      el('h2', { text: modeLabel(peek.mode) }),
      el('p', { class: 'muted', text: s.mode_desc[peek.mode] || '' }),
      sync ? el('p', { text: s.how_it_goes }) : el('p', { class: 'muted', text: s.play_modes[peek.play_mode] || '' }),
      sync ? el('p', { class: 'muted', text: s.private_note }) : null,
    ];
  }

  function showAcceptAsUser(peek) {
    var s = t();
    var err = el('div', { class: 'err', role: 'alert', style: 'display:none' });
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
    render([el('div', { class: 'card' }, peekIntro(peek).concat([err, el('div', { class: 'actions' }, [btn, no])]))]);
  }

  function showJoin(peek) {
    var s = t();
    var pseudo = el('input', { type: 'text', id: 'f-pseudo', maxlength: '40', autocomplete: 'nickname' });
    var birth = el('input', { type: 'date', id: 'f-birth' });
    var termsBox = el('input', { type: 'checkbox', id: 'f-terms' });
    var err = el('div', { class: 'err', role: 'alert', style: 'display:none' });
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
    render([el('div', { class: 'card' }, peekIntro(peek).concat([
      el('label', { for: 'f-pseudo', text: s.pseudonym }), pseudo,
      el('label', { for: 'f-birth', text: s.birth }), birth,
      el('div', { class: 'terms' }, [termsBox, el('label', { for: 'f-terms', style: 'margin:0;font-weight:400' }, [s.terms_pre, el('a', { href: 'conditions.html', target: '_blank', rel: 'noopener', text: s.terms_link })])]),
      err,
      el('div', { class: 'actions' }, [btn]),
    ]))]);
  }

  /* ------------------------------------------------------------------------- accueil */

  function showHub() {
    var s = t();
    stopHeartbeat(); J.data = null; J.key = null;
    document.getElementById('t-sub').textContent = 'Impact Challenge';
    if (!state.user) {
      render([introCard(false), el('div', { class: 'card' }, [
        el('p', { text: s.need_login }),
        el('div', { class: 'actions' }, [el('a', { class: 'btn', href: './#rejoindre', text: s.login })]),
      ])]);
      return;
    }
    Promise.all([call('notify_list', null, { lang: state.lang, limit: 8 }), call('duo_invites_pending'), call('duo_my')]).then(function (res) {
      var n = res[0], inv = res[1], my = res[2];
      if (my.httpStatus === 404) { showError(s.disabled); return; }
      var items = my.items || [];
      render([introCard(true), newGameCard(!items.length), invitesCard(inv.items || []), mineCard(items), notifsCard(n)]);
      if (location.hash === '#new') openNew();
    });
  }

  /** Le concept en deux lignes, la confidentialité en une, et l'action principale. */
  function introCard(withAction) {
    var s = t();
    return el('div', { class: 'card', id: 'intro' }, [
      el('h2', { text: s.bu_title }),
      el('p', { text: s.bu_intro1 }),
      el('p', { text: s.bu_intro2 }),
      el('p', { class: 'muted', text: s.private_note }),
      withAction ? el('div', { class: 'actions' }, [el('button', { id: 'start-journey', text: s.start_journey, onclick: openNew })]) : null,
    ]);
  }
  function openNew() {
    var c = document.getElementById('new');
    if (!c) return;
    c.hidden = false;
    c.scrollIntoView({ block: 'start' });
    var f = document.getElementById('f-mode');
    if (f) f.focus({ preventScroll: true });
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

  /** Mes parcours : en cours puis terminés ; jamais le contenu d'une réponse dans la liste. */
  function mineCard(items) {
    var s = t();
    var card = el('div', { class: 'card', id: 'mine' }, [el('h2', { text: s.my_journeys })]);
    if (!items.length) { card.appendChild(el('p', { class: 'muted', text: s.no_journeys })); return card; }
    var closed = function (it) { return it.phase === 'done' || it.phase === 'closed'; };
    var groups = [[s.ongoing, items.filter(function (it) { return !closed(it); })], [s.finished, items.filter(closed)]];
    groups.forEach(function (g) {
      if (!g[1].length) return;
      card.appendChild(el('h3', { class: 'sub', text: g[0] }));
      g[1].forEach(function (it) { card.appendChild(journeyRow(it)); });
    });
    return card;
  }
  function journeyRow(it) {
    var s = t();
    var legacy = !it.flow;
    var over = it.phase === 'done' || it.phase === 'closed';
    var who = it.partner_name ? s.with_name(it.partner_name) : (it.phase === 'invite' ? s.not_joined_yet : '');
    var prog = '';
    if (legacy) prog = s.progress(it.my_progress, it.total);
    else if (it.phase === 'done') prog = s.stations_done(it.total, it.total);
    else if (!over && it.phase !== 'invite') prog = s.station_of(it.ord, it.total);
    var label = legacy && !over ? (s.status[it.status] || it.status) : (s.phase[it.phase] || it.phase);
    var action = it.phase === 'answer' || it.phase === 'reveal';
    return el('div', { class: 'row', 'data-session': String(it.id) }, [
      el('div', { class: 't' }, [
        el('b', { text: modeLabel(it.mode) }),
        who ? el('span', { class: 'who muted', text: who }) : null,
        el('span', { class: 'tags' }, [
          el('span', { class: 'pill' + (action ? ' gold' : ''), text: label }),
          legacy ? el('span', { class: 'pill', text: s.legacy_pill }) : null,
          prog ? el('span', { class: 'muted', dir: legacy ? 'ltr' : null, text: prog }) : null,
          it.unread ? el('span', { class: 'pill gold unread', 'aria-label': s.unread_n(it.unread), text: '💬 ' + it.unread }) : null,
        ]),
      ]),
      el('div', { class: 'actions', style: 'margin:0' }, [
        el('a', { class: 'btn secondary small', href: sessionUrl(it.id), text: over ? s.view : s.resume }),
        manageButton(it),
      ]),
    ]);
  }
  /** 2.5.1 : l'hôte supprime pour les deux (duo_delete) ; l'autre retire une session close de son historique
   * (duo_hide). Le serveur vérifie les droits ; ici, confirmation puis liste rechargée depuis le serveur. */
  function manageButton(it) {
    var s = t();
    var del = !!it.can_delete, hide = !del && !!it.can_hide;
    if (!del && !hide) return null;
    var label = del ? s.delete_j : s.hide_j;
    return el('button', { class: 'small secondary', type: 'button', 'aria-label': label + ' — ' + modeLabel(it.mode), text: label, onclick: function (ev) {
      if (!confirm(del ? s.confirm_delete_j : s.confirm_hide_j)) return;
      var b = ev.currentTarget; b.disabled = true;
      call(del ? 'duo_delete' : 'duo_hide', { session: it.id }).then(function (r) {
        if (r && r.ok) { showHub(); return; }
        b.disabled = false;
        alert(s.action_failed);
      });
    } });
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

  /** Nouveau parcours : thème, série de questions (ou au hasard), lien facultatif. La « façon de jouer »
   * n'est plus demandée : un parcours synchronisé se vit au rythme des deux (le serveur garde « async »). */
  function newGameCard(open) {
    var s = t();
    var modeSel = el('select', { class: 'f', id: 'f-mode' }, MODES.map(function (m) { return el('option', { value: m, text: modeLabel(m) }); }));
    var desc = el('p', { class: 'muted' });
    var packsBox = el('div', { class: 'packs', id: 'f-packs' });
    var relation = el('input', { type: 'text', id: 'f-relation', maxlength: '40' });
    var err = el('div', { class: 'err', role: 'alert', style: 'display:none' });
    var picked = null;
    var btn = el('button', { text: s.create, id: 'f-create', disabled: true, onclick: function () {
      if (!picked) return;
      btn.disabled = true; btn.textContent = s.creating; err.style.display = 'none';
      var body = { mode: modeSel.value, play_mode: 'async', relation: relation.value, lang: state.lang };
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
      var requestedMode = modeSel.value;
      call('lib_packs', null, { mode: requestedMode, lang: state.lang }).then(function (r) {
        if (requestedMode !== modeSel.value) return;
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
    return el('div', { class: 'card', id: 'new', hidden: !open }, [
      el('h2', { text: s.start_journey }),
      el('label', { for: 'f-mode', text: s.choose_theme }), modeSel, desc,
      el('label', { text: s.choose_pack }), packsBox,
      el('label', { for: 'f-relation', text: s.relation }), relation,
      err, el('div', { class: 'actions' }, [btn]),
    ]);
  }

  /* ------------------------------------------------------------- partie : chargement */


  function openSession() {
    var my = ++J.seq;
    call('duo_state', null, { session: state.sessionId, lang: state.lang }).then(function (r) {
      if (my !== J.seq) return;
      if (!r.ok) {
        if (r.httpStatus === 401) { showHub(); return; }
        // Réseau coupé pendant un parcours : garder l'écran (et la saisie), prévenir, réessayer.
        if (isNetErr(r) && J.data) { netNotice(true); schedule(openSession, SYNC_POLL_MS); return; }
        showError(r.error === 'disabled' ? t().disabled : errText(r));
        return;
      }
      netNotice(false);
      if (r.journey) applyJourney(r);
      else { stopHeartbeat(); J.data = null; renderSession(r); }
    });
  }

  function netNotice(on) {
    var n = document.getElementById('net-notice');
    if (!on) { if (n) n.remove(); return; }
    if (n) return;
    var app = document.getElementById('app');
    app.insertBefore(el('div', { class: 'card err', id: 'net-notice', role: 'status', text: t().net_retry }), app.firstChild);
  }

  function journeysLink() {
    return state.user ? el('div', { class: 'actions' }, [el('a', { class: 'btn secondary', href: 'go.php', id: 'back-journeys', text: t().back_journeys })]) : null;
  }
  function backLink() {
    return state.user ? el('p', { class: 'back' }, [el('a', { href: 'go.php', text: (state.lang === 'ar' ? '→ ' : '← ') + t().back_journeys })]) : null;
  }
  function partnerName(r) { return (r.journey && r.journey.partner.name) || r.session.partner_name || t().companion; }

  /* ---------------------------------------------------------- présence et « écrit… » */

  // Uniquement des drapeaux (rang, en train d'écrire oui/non, départ) : jamais le texte ni sa longueur.
  function ping(typing, leave) {
    var d = J.data;
    if (!d || !d.journey || d.session.status !== 'in_progress') return;
    call('duo_ping', { session: state.sessionId, ord: d.journey.ord, typing: !!typing, leave: !!leave }, null, !!leave);
  }
  function typingNow() { return !!(J.data && J.data.journey.phase === 'answer' && Date.now() - J.lastInput < TYPING_IDLE_MS); }
  function onTyping() {
    J.lastInput = Date.now();
    if (Date.now() - J.lastTyping > TYPING_EVERY_MS) { J.lastTyping = Date.now(); ping(true); }
  }
  function stopTyping() { if (J.lastInput) { J.lastInput = 0; J.lastTyping = 0; ping(false); } }
  function startHeartbeat() { stopHeartbeat(); J.hb = setInterval(function () { if (!document.hidden) ping(typingNow()); }, HEARTBEAT_MS); }
  function stopHeartbeat() { if (J.hb) { clearInterval(J.hb); J.hb = null; } }
  document.addEventListener('visibilitychange', function () {
    if (!J.data || !J.data.journey) return;
    if (document.hidden) { ping(false, true); return; }
    ping(typingNow());
    openSession();
  });
  window.addEventListener('pagehide', function () { if (J.data && J.data.journey) ping(false, true); });

  /* -------------------------------------------------------- partie synchronisée (2.4.0) */

  function viewKey(r) {
    var j = r.journey, cur = r.current || {}, re = cur.reactions || {};
    return [state.lang, r.session.status, j.phase, j.ord, j.me.locked, j.me.ready, j.partner.joined,
      (r.history || []).length, re.mine || '', re.partner || ''].join('|');
  }

  function applyJourney(r) {
    var first = !J.data || !J.data.journey;
    var prev = J.data && J.data.journey ? J.data.journey : null;
    J.data = r;
    var key = viewKey(r);
    if (key !== J.key) {
      J.key = key;
      // Même station et même phase (ex. une réaction) : garder le défilement. Nouvelle phase : revenir en
      // haut, où se trouvent la station et l'action suivante.
      var same = prev && prev.ord === r.journey.ord && prev.phase === r.journey.phase;
      var y = window.scrollY;
      renderJourney(r);
      if (same) window.scrollTo(0, y); else if (!first) window.scrollTo(0, 0);
    } else {
      updateLive(r);
    }
    if (first && r.session.status === 'in_progress') { ping(false); startHeartbeat(); }
    if (r.session.status === 'in_progress' || r.journey.phase === 'invite') schedule(openSession, SYNC_POLL_MS);
    else { stopPoll(); stopHeartbeat(); }
  }

  function renderJourney(r) {
    var s = t(), j = r.journey, sess = r.session;
    document.getElementById('t-sub').textContent = modeLabel(sess.mode);
    var nodes = [backLink()];
    if (j.phase === 'invite') { render(nodes.concat(inviteRoom(sess))); return; }
    if (j.phase === 'closed') {
      render(nodes.concat([el('div', { class: 'card', id: 'closed' }, [el('h2', { text: s.closed_title }), el('p', { class: 'muted', text: s.closed_p })]), journeysLink()]));
      return;
    }
    nodes.push(headCard(r));
    if (J.notice) { nodes.push(el('div', { class: 'card notice', role: 'status', text: J.notice })); J.notice = null; }
    if (j.phase === 'answer') nodes.push(questionCard(r));
    else if (j.phase === 'waiting') nodes.push(waitingCard(r));
    else if (j.phase === 'reveal') nodes.push(revealCard(r));
    else if (j.phase === 'done') nodes.push(doneCard(r));
    if (sess.chat) nodes.push(chatCard());
    var hist = r.history || [];
    if (hist.length) nodes.push(el('h2', { class: 'sec', id: 'moments', text: s.moments }));
    hist.forEach(function (q, i) { nodes.push(momentCard(q, i === 0, r)); });
    if (sess.status === 'in_progress') nodes.push(cancelButton(true));
    render(nodes);
  }

  /* ------------------------------------------------ conversation du binôme (2.5.1) */

  // Séparée des réponses (décision I15) : ouverte avant de répondre, pendant l'attente et après la fin ; le
  // serveur décide (session.chat). Texte seulement sur le web ; les notes vocales sont dans l'application.
  // Brouillon et messages gardés dans J : un nouveau rendu du parcours ne perd jamais la saisie.
  function chatCard() {
    var s = t();
    if (J.chatSession !== state.sessionId) { J.chatSession = state.sessionId; J.chat = []; J.chatAfter = 0; J.chatDraft = ''; }
    var input = el('textarea', { id: 'chat-input', rows: '2', maxlength: '1000', 'aria-label': s.chat_placeholder, placeholder: s.chat_placeholder });
    input.value = J.chatDraft || '';
    input.addEventListener('input', function () { J.chatDraft = input.value; });
    var card = el('div', { class: 'card', id: 'chat' }, [
      el('h2', { text: s.chat_title }), el('p', { class: 'muted', text: s.chat_note }),
      el('div', { class: 'chat-list', id: 'chat-list', role: 'log', 'aria-live': 'polite', 'aria-label': s.chat_title }),
      el('div', { class: 'chat-row' }, [input, el('button', { class: 'small', type: 'button', id: 'chat-send', text: s.chat_send, onclick: function () { chatSend(input); } })]),
    ]);
    setTimeout(function () { drawChat(); chatPoll(); }, 0);
    return card;
  }
  function drawChat() {
    var list = document.getElementById('chat-list');
    if (!list) return;
    var s = t();
    list.innerHTML = '';
    if (!J.chat.length) list.appendChild(el('p', { class: 'muted', text: s.chat_empty }));
    J.chat.forEach(function (m) {
      var at = m.failed ? s.chat_failed : m.pending ? s.chat_sending : new Date(m.at).toLocaleTimeString(state.lang, { hour: '2-digit', minute: '2-digit' });
      list.appendChild(el('div', { class: 'msg' + (m.mine ? ' mine' : '') }, [
        el('span', { class: 'body', text: m.body }), el('span', { class: 'muted at', text: at }),
        m.failed ? el('button', { class: 'small secondary', type: 'button', text: s.chat_retry, onclick: function () { chatPost(m); } }) : null,
      ]));
    });
    list.scrollTop = list.scrollHeight;
  }
  function chatPoll() {
    clearTimeout(J.chatTimer);
    if (!document.getElementById('chat-list')) return;
    var sid = state.sessionId;
    if (document.hidden) { J.chatTimer = setTimeout(chatPoll, CHAT_POLL_MS); return; }
    call('duo_msgs', null, { session: sid, after: J.chatAfter || 0, read: 1 }).then(function (r) {
      if (sid !== state.sessionId) return;
      if (r && r.ok) {
        (r.items || []).forEach(function (m) {
          J.chatAfter = Math.max(J.chatAfter || 0, m.id);
          var i = J.chat.findIndex(function (x) { return (m.mine && x.nonce === m.nonce) || x.id === m.id; });
          if (i >= 0) J.chat[i] = m; else J.chat.push(m);
        });
        drawChat();
      }
      J.chatTimer = setTimeout(chatPoll, CHAT_POLL_MS);
    });
  }
  function chatSend(input) {
    var body = input.value.trim();
    if (!body) return;
    var b = new Uint8Array(16);
    crypto.getRandomValues(b);
    var nonce = Array.prototype.map.call(b, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
    var m = { nonce: nonce, body: body, mine: true, pending: true, at: Date.now() };
    J.chat.push(m);
    input.value = ''; J.chatDraft = '';
    chatPost(m);
  }
  /** Envoi idempotent (même nonce en cas de nouvel essai) : « Envoi… », puis l'heure, ou « Échec » + Réessayer. */
  function chatPost(m) {
    m.failed = false; drawChat();
    call('duo_msg_send', { session: state.sessionId, body: m.body, nonce: m.nonce }).then(function (r) {
      var i = J.chat.indexOf(m);
      if (r && r.ok && r.msg) { if (i >= 0) J.chat[i] = r.msg; }
      else m.failed = true;
      drawChat();
    });
  }

  /** En-tête compact : stations (terminées ✓, actuelle, à venir), « Station N sur T », états du binôme. */
  function headCard(r) {
    var s = t(), j = r.journey, active = r.session.status === 'in_progress';
    // Jusqu'à 10 stations : pastilles numérotées (plus petites au-delà de 7) ; au-delà (séries de 20) : une
    // barre segmentée, pour ne jamais déborder d'un écran de téléphone.
    var size = j.total > 10 ? 'segs' : j.total > 7 ? 'stepper small' : 'stepper';
    var steps = el('div', { class: size, role: 'list', 'aria-label': s.journey_progress });
    for (var i = 1; i <= j.total; i++) {
      var done = i <= j.done, cur = active && !done && i === j.ord;
      var label = s.station_n(i) + ' : ' + (done ? s.step_done : cur ? s.step_current : s.step_next);
      if (j.total > 10) {
        steps.appendChild(el('span', { class: 'seg' + (done ? ' done' : cur ? ' cur' : ''), role: 'listitem', 'aria-current': cur ? 'step' : null, 'aria-label': label }));
        continue;
      }
      if (i > 1) steps.appendChild(el('span', { class: 'bar' + (i <= j.done + 1 && (active || done) ? ' done' : ''), 'aria-hidden': 'true' }));
      steps.appendChild(el('span', { class: 'dot' + (done ? ' done' : cur ? ' cur' : ''), role: 'listitem',
        'aria-current': cur ? 'step' : null, 'aria-label': label, text: done ? '✓' : String(i) }));
    }
    var label = active ? s.station_of(j.ord, j.total) : s.stations_done(j.done, j.total);
    var card = el('div', { class: 'card head' }, [steps, el('p', { class: 'center muted', id: 'station-label', text: label })]);
    if (active) card.appendChild(pairRow(r));
    return card;
  }

  function pairRow(r) {
    var wrap = el('div', { class: 'pair' }, [
      el('div', { class: 'chip me', id: 'me-chip' }, [el('b', { text: t().you }), el('span', { class: 'st' })]),
      el('div', { class: 'chip pa', id: 'partner-chip', 'aria-live': 'polite' }, [el('b', { class: 'nm' }), el('span', { class: 'st' }), el('span', { class: 'pres' })]),
    ]);
    fillPair(wrap, r);
    return wrap;
  }
  /** États réels seulement : confirmation et « prêt » persistants, « écrit… » et présence éphémères. */
  function fillPair(root, r) {
    var s = t(), j = r.journey, p = j.partner;
    var me = j.me.ready ? '★ ' + s.me_ready : j.me.locked ? '✓ ' + s.me_confirmed : '○ ' + s.me_not_confirmed;
    var ps = !p.joined ? s.st_not_joined : p.ready ? '★ ' + s.st_ready : p.locked ? '✓ ' + s.st_confirmed : p.typing ? '✎ ' + s.st_typing : '○ ' + s.st_not_confirmed;
    var pres = !p.joined ? '' : p.presence === 'online' ? '● ' + s.pres_online : p.presence === 'offline' ? '○ ' + s.pres_offline : s.pres_unknown;
    root.querySelector('#me-chip .st').textContent = me;
    root.querySelector('#partner-chip .nm').textContent = partnerName(r);
    root.querySelector('#partner-chip .st').textContent = ps;
    root.querySelector('#partner-chip .pres').textContent = pres;
    root.querySelector('#partner-chip').className = 'chip pa' + (p.typing && !p.locked ? ' typing' : '') + (p.locked ? ' locked' : '');
  }
  /** Relecture sans changement de vue : seuls les états du binôme et l'attente du « prêt » bougent. */
  function updateLive(r) {
    var pair = document.querySelector('.pair');
    if (pair) fillPair(pair, r);
    var w = document.getElementById('ready-wait');
    if (w) w.textContent = readyWaitText(r);
  }
  function readyWaitText(r) { return t().you_ready_wait(partnerName(r)); }

  function hintFor(r) {
    var s = t(), sess = r.session;
    if (sess.mode === 'impact_guess') return (sess.role === (r.current.ord % 2 ? 'B' : 'A') ? s.hint_guess : s.hint_self) + ' ' + s.bayRule;
    if (MODES.indexOf(sess.mode) >= 0) return s.mode_desc[sess.mode] + ' ' + s.bayRule;
    if (sess.mode === 'how_well_do_you_know_me') return sess.role === 'B' ? s.hint_guess : s.hint_self;
    return s.q_hint;
  }

  /** Une seule question active : choix, mot facultatif ou texte libre ; garder pour moi ; passer ; confirmer. */
  function questionCard(r) {
    var s = t(), q = r.current, ord = q.ord;
    var d = loadDraft(ord);
    var card = el('div', { class: 'card', id: 'active-q' }, [
      el('p', { class: 'kicker', text: s.station_n(ord) }),
      el('h2', { text: q.text }),
      el('p', { class: 'muted', text: hintFor(r) }),
    ]);
    var picked = d.option || null, ta = null, optButtons = [];
    var privateBox = el('input', { type: 'checkbox', id: 'f-private' });
    privateBox.checked = !!d.priv;
    var confirmBtn = el('button', { type: 'button', id: 'f-confirm', text: s.confirm });
    var skipBtn = el('button', { type: 'button', class: 'secondary', id: 'f-skip', text: s.skip_station });
    var err = el('div', { class: 'err', role: 'alert', style: 'display:none' });
    var needsOption = q.type === 'single_choice' || q.type === 'impact';
    function persist() { saveDraft(ord, { option: picked, text: ta ? ta.value : '', priv: privateBox.checked }); }
    function refresh() { confirmBtn.disabled = needsOption ? !picked : !(ta && ta.value.trim()); }
    if (needsOption) {
      var group = el('div', { role: 'radiogroup', 'aria-label': q.text });
      (q.options || []).forEach(function (o) {
        var b = el('button', { type: 'button', class: 'opt' + (picked === o.id ? ' picked' : ''), role: 'radio', 'aria-checked': picked === o.id ? 'true' : 'false', text: o.text, onclick: function () {
          picked = o.id;
          optButtons.forEach(function (x) { x.classList.toggle('picked', x === b); x.setAttribute('aria-checked', x === b ? 'true' : 'false'); });
          persist(); refresh();
        } });
        optButtons.push(b); group.appendChild(b);
      });
      card.appendChild(group);
    }
    if (q.type !== 'single_choice' || r.session.mode === 'impact_compare') { // texte libre, ou mot facultatif du type « impact »
      ta = el('textarea', { id: 'f-answer', maxlength: '2000', rows: '5', 'aria-label': q.text, placeholder: q.type === 'impact' ? s.optional_text : s.answer_ph });
      ta.value = d.text || '';
      ta.addEventListener('input', function () { persist(); refresh(); onTyping(); });
      ta.addEventListener('blur', stopTyping);
      card.appendChild(ta);
    }
    privateBox.addEventListener('change', persist);
    card.appendChild(el('div', { class: 'terms' }, [privateBox, el('label', { for: 'f-private', style: 'margin:0;font-weight:400', text: s.keep_private })]));
    card.appendChild(err);
    card.appendChild(el('div', { class: 'actions' }, [confirmBtn, skipBtn]));
    confirmBtn.addEventListener('click', function () {
      var share = privateBox.checked ? 'private' : 'shared';
      var body = { share: share };
      if (needsOption) body.option_key = picked;
      if (ta && ta.value.trim()) body.text = ta.value.trim();
      lockStation('duo_answer', body, [confirmBtn, skipBtn], err, refresh);
    });
    skipBtn.addEventListener('click', function () {
      if (!confirm(s.confirm_skip)) return;
      lockStation('duo_skip', {}, [confirmBtn, skipBtn], err, refresh);
    });
    refresh();
    return card;
  }

  /** Confirmer ou passer : « enregistré » seulement sur succès serveur ; la saisie reste en cas d'échec. */
  function lockStation(action, payload, btns, err, refresh) {
    var s = t(), ord = J.data.current.ord;
    btns.forEach(function (b) { b.disabled = true; });
    btns[0].textContent = s.saving;
    err.style.display = 'none';
    stopPoll();
    var my = ++J.seq;
    call(action, Object.assign({ session: state.sessionId, ord: ord, lang: state.lang }, payload)).then(function (r) {
      if (r.ok || r.error === 'locked') { // « locked » : déjà confirmée (autre onglet, double clic) = enregistrée
        clearDraft(ord); J.lastInput = 0;
        if (r.ok && my === J.seq) applyJourney(r); else openSession();
        return;
      }
      if (r.error === 'not_current') { clearDraft(ord); J.notice = s.moved_on; J.key = null; openSession(); return; }
      btns.forEach(function (b) { b.disabled = false; });
      btns[0].textContent = s.confirm;
      refresh();
      err.textContent = errText(r);
      err.style.display = '';
      schedule(openSession, SYNC_POLL_MS);
    });
  }

  function waitingCard(r) {
    var s = t(), q = r.current;
    return el('div', { class: 'card', id: 'waiting' }, [
      el('p', { class: 'kicker', text: s.station_n(q.ord) }),
      el('h2', { text: q.text }),
      el('div', { class: 'ok', role: 'status', text: '✓ ' + s.saved_title }),
      answerBlock('me', q, (q.mine || [])[0], r),
      el('p', { text: s.reveal_after }),
      el('p', { class: 'muted', text: s.no_need_stay + ' ' + s.notif_hint }),
      journeysLink(),
    ]);
  }

  /** Révélation : ma réponse puis celle de mon compagnon, empilées sur toute la largeur. */
  function revealCard(r) {
    var s = t(), q = r.current, j = r.journey;
    var card = el('div', { class: 'card', id: 'reveal' }, [
      el('p', { class: 'kicker', text: s.station_n(q.ord) + ' · ' + s.reveal_title }),
      el('h2', { text: q.text }),
      answerBlock('me', q, (q.mine || [])[0], r),
      answerBlock('partner', q, (q.partner || [])[0], r),
      reactionsBox(q, r, true),
    ]);
    if (j.me.ready) {
      card.appendChild(el('p', { class: 'ok', id: 'ready-wait', role: 'status', text: readyWaitText(r) }));
    } else {
      var err = el('div', { class: 'err', role: 'alert', style: 'display:none' });
      var label = q.ord >= j.total ? s.ready_last : s.ready_btn;
      var btn = el('button', { type: 'button', id: 'f-ready', text: label, onclick: function () {
        btn.disabled = true; err.style.display = 'none';
        stopPoll();
        var my = ++J.seq;
        call('duo_ready', { session: state.sessionId, ord: q.ord, lang: state.lang }).then(function (x) {
          if (x.ok && my === J.seq) { applyJourney(x); return; }
          if (x.ok || x.error === 'not_revealed' || x.error === 'not_current') { J.key = null; openSession(); return; }
          btn.disabled = false; err.textContent = errText(x); err.style.display = '';
          schedule(openSession, SYNC_POLL_MS);
        });
      } });
      card.appendChild(err);
      card.appendChild(el('div', { class: 'actions' }, [btn]));
    }
    return card;
  }

  function answerBlock(who, q, row, r) {
    var s = t(), isMe = who === 'me', name = partnerName(r);
    var guess = row && row.kind === 'guess';
    var lbl = isMe ? (guess ? s.my_guess : s.my_answer) : (guess ? s.partner_guess(name) : s.partner_answer(name));
    var body;
    if (isMe) {
      if (!row) body = [el('p', { class: 'note', text: '—' })];
      else if (row.share === 'skip') body = [el('p', { class: 'note', text: s.skipped })];
      else body = [el('p', { class: 'txt', text: answerText(q, row) }), row.share === 'private' ? el('p', { class: 'note', text: s.mine_private }) : null];
    } else if (row && row.share !== 'private' && row.share !== 'skip') {
      body = [el('p', { class: 'txt', text: answerText(q, row) })];
    } else {
      var st = row ? row.share : q.partner_share;
      body = [el('p', { class: 'note', text: st === 'skip' ? s.skipped : st === 'private' ? s.kept_private : '—' })];
    }
    return el('div', { class: 'ans ' + (isMe ? 'me' : 'pa') }, [el('span', { class: 'lbl', text: lbl })].concat(body));
  }

  /** Réaction privée et facultative : la mienne, celle de l'autre ; jamais un compteur. */
  function reactionsBox(q, r, interactive) {
    var s = t(), re = q.reactions || {}, box = el('div', { class: 'react-box' });
    if (interactive) {
      box.appendChild(el('p', { class: 'muted', text: s.react_q }));
      var row = el('div', { class: 'reacts', role: 'group', 'aria-label': s.react_q });
      (r.journey.reactions || []).forEach(function (e) {
        var on = re.mine === e;
        row.appendChild(el('button', { type: 'button', 'aria-pressed': on ? 'true' : 'false', 'aria-label': s.react_label(e), text: e, onclick: function (ev) {
          ev.currentTarget.disabled = true;
          call('duo_react', { session: state.sessionId, ord: q.ord, emoji: on ? '' : e }).then(function () { openSession(); });
        } }));
      });
      box.appendChild(row);
    } else if (re.mine) {
      box.appendChild(el('p', { class: 'muted', text: s.your_reaction + ' ' + re.mine }));
    }
    if (re.partner) box.appendChild(el('p', { class: 'muted', text: s.partner_reacted(partnerName(r), re.partner) }));
    return box;
  }

  /** Station déjà découverte : la plus récente ouverte, les autres repliables. */
  function momentCard(q, open, r) {
    var s = t();
    return el('details', { class: 'moment', open: open }, [
      el('summary', {}, [el('span', { class: 'pill' }, ['✓ ' + s.station_n(q.ord)]), ' ', el('b', { text: q.text })]),
      answerBlock('me', q, (q.mine || [])[0], r),
      answerBlock('partner', q, (q.partner || [])[0], r),
      reactionsBox(q, r, false),
    ]);
  }

  function doneCard(r) {
    var s = t();
    return el('div', { class: 'card ok-card', id: 'done' }, [
      el('h2', { text: s.done_title }),
      el('p', { text: s.done_p }),
      el('div', { class: 'actions' }, [
        el('a', { class: 'btn', href: 'go.php', text: s.back_journeys }),
        el('a', { class: 'btn secondary', href: 'go.php#new', text: s.new_journey }),
      ]),
    ]);
  }

  /** Invitation prête, en attente du compagnon : partager, revenir plus tard, annuler séparément. */
  function inviteRoom(sess) {
    var s = t();
    var share = shareCard(sess, s.invite_ready, s.share_p24);
    return [
      share.card,
      el('div', { class: 'card', id: 'invite-state', role: 'status' }, [
        el('h2', { text: s.waiting_companion }),
        el('p', { class: 'muted', text: share.link ? s.link_state : s.link_state_other }),
        el('p', { text: s.no_need_stay }),
        journeysLink(),
      ]),
      cancelButton(true),
    ];
  }

  /* --------------------------------------------- partie historique (flow 0, avant 2.4.0) */

  function renderSession(r) {
    var s = t();
    var sess = r.session;
    document.getElementById('t-sub').textContent = modeLabel(sess.mode);
    var head = [backLink()];
    if (sess.status === 'canceled') { render(head.concat([el('div', { class: 'card', text: s.canceled })])); stopPoll(); return; }
    if (sess.status === 'draft' || sess.status === 'invited') { renderWaitingRoom(sess, head); return; }
    head.push(el('div', { class: 'card notice', id: 'legacy-note', text: s.legacy_note }));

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
    if (sess.status !== 'completed') nodes.push(cancelButton(false));
    render(nodes);
    // Relire régulièrement seulement quand rien n'attend une saisie (sinon le rendu effacerait la réponse
    // en cours) : on attend l'autre personne, pour une révélation ou pour sa prochaine question.
    if (sess.status === 'in_progress' && !active) schedule(openSession); else stopPoll();
  }

  /** Carte de partage du lien d'invitation (gardé sur cet appareil à sa création). */
  function shareCard(sess, title, text) {
    var s = t();
    var link = loadLink(sess.id);
    var card = el('div', { class: 'card', id: 'share' }, [el('h2', { text: title }), el('p', { class: 'muted', text: text })]);
    if (link) {
      var msg = el('div', { class: 'ok', role: 'status', style: 'display:none', text: s.copied });
      card.appendChild(el('div', { class: 'link', id: 'invite-link', dir: 'ltr', text: link }));
      var actions = el('div', { class: 'actions' }, [
        el('button', { class: 'small', text: s.copy, onclick: function () {
          (navigator.clipboard ? navigator.clipboard.writeText(link) : Promise.reject()).then(function () { msg.style.display = ''; }, function () {
            var rg = document.createRange(); rg.selectNodeContents(document.getElementById('invite-link'));
            var sel = getSelection(); sel.removeAllRanges(); sel.addRange(rg);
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
        call('duo_invite_external', { session: sess.id }).then(function (x) { if (x.ok) saveLink(sess.id, x.link); J.key = null; openSession(); });
      } })]));
    } else {
      card.appendChild(el('p', { class: 'muted', text: s.no_link }));
    }
    return { card: card, link: link };
  }

  function renderWaitingRoom(sess, head) {
    var s = t();
    var nodes = head.slice();
    if (sess.is_host) nodes.push(shareCard(sess, s.share_title, s.share_p).card);
    nodes.push(el('div', { class: 'card muted', text: s.wait_join }));
    nodes.push(cancelButton(false));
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
      wrap.appendChild(el('p', { class: 'txt', text: row ? answerText(q, row) : s.kept }));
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

  function cancelButton(sync) {
    var s = t();
    return el('div', { class: 'actions cancel' }, [el('button', { class: 'small secondary', id: 'f-cancel', text: sync ? s.cancel_journey : s.cancel, onclick: function () {
      if (!confirm(sync ? s.confirm_cancel_j : s.confirm_cancel)) return;
      call('duo_cancel', { session: state.sessionId }).then(function () { J.key = null; openSession(); });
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
