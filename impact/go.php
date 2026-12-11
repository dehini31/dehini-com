<?php
/**
 * Point d'entrée des liens d'invitation « Between Us » (docs/impact-2.2.0-spec.md § 3) :
 *   go.php?duo=<jeton>
 * Participation navigateur sans installation : la page appelle duo_invite_peek, duo_guest_join puis
 * duo_state/duo_answer/duo_skip/duo_cancel côté client (fetch, session par cookie). Rien n'est rendu
 * côté serveur à partir du jeton lui-même — il est seulement recopié dans le JS, qui fait tout le travail
 * de vérification en appelant l'API (jamais cru sur parole ici).
 */
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
$token = (string) ($_GET['duo'] ?? '');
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
  header { background:var(--forest); color:#fff; padding:28px 20px; }
  header .in, main { max-width:560px; margin:0 auto; }
  header h1 { margin:0; font-size:1.3rem; }
  header p { margin:4px 0 0; color:#CFDCC8; font-size:.9rem; }
  main { padding:22px 20px 60px; }
  .card { background:#fff; border-radius:14px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,.08); margin-bottom:16px; }
  .muted { color:var(--soft); font-size:.92rem; }
  label { display:block; margin:14px 0 6px; font-weight:600; }
  input[type=text], input[type=date], textarea { width:100%; padding:10px 12px; border:1px solid var(--sage); border-radius:8px; font-size:1rem; font-family:inherit; }
  textarea { resize:vertical; min-height:80px; }
  .terms { display:flex; align-items:flex-start; gap:8px; margin:16px 0; font-size:.92rem; }
  .terms input { margin-top:3px; }
  button { background:var(--forest); color:#fff; border:none; border-radius:8px; padding:11px 18px; font-size:1rem; font-weight:600; cursor:pointer; }
  button:disabled { opacity:.5; cursor:default; }
  button.secondary { background:var(--sage); color:var(--forest); }
  .opt { display:block; width:100%; text-align:start; background:var(--sage); color:var(--ink); border:none; border-radius:8px; padding:12px 14px; margin:6px 0; cursor:pointer; font-size:1rem; }
  .opt:hover { background:#d8e4c4; }
  .opt.picked { background:var(--gold); }
  .err { color:#9b2c2c; background:#fde8e8; border-radius:8px; padding:10px 14px; margin:10px 0; }
  .progress { height:6px; background:var(--sage); border-radius:99px; overflow:hidden; margin-bottom:16px; }
  .progress > div { height:100%; background:var(--gold); }
  .reveal { border-top:2px solid var(--sage); margin-top:14px; padding-top:14px; }
  .reveal .who { font-weight:600; font-size:.85rem; color:var(--soft); }
  .hist { opacity:.75; margin-top:10px; }
  footer { color:var(--soft); font-size:.85rem; text-align:center; padding:0 20px 40px; }
</style>
</head>
<body>
<header><div class="in">
  <h1 id="t-title">Between Us</h1>
  <p id="t-sub">Impact Challenge — dehini.com</p>
</div></header>
<main id="app"><div class="card muted" id="loading">…</div></main>
<footer id="t-footer"></footer>
<script>
(function () {
  var TOKEN = <?= json_encode($token, JSON_UNESCAPED_SLASHES) ?>;
  var API = './api.php';
  var state = { lang: 'fr', csrf: null, sessionId: null };

  var STR = {
    fr: { bad_token: "Lien invalide.", expired: "Ce lien d'invitation a expiré ou a déjà été utilisé.",
      pseudonym: 'Votre prénom ou pseudonyme', birth: 'Date de naissance', terms_pre: "J'ai au moins 16 ans et j'accepte les ",
      terms_link: "conditions d'utilisation", join: 'Rejoindre', joining: 'Un instant…',
      modes: { how_well_do_you_know_me: 'À quel point me connais-tu ?', what_connects_us: 'Ce qui nous rapproche',
        do_you_remember: 'Tu te souviens ?', things_i_never_told_you: "Ce que je ne t'ai jamais dit",
        our_impact_on_each_other: "Notre impact l'un sur l'autre", mixed: 'Mix de thèmes' },
      invited_by: 'Vous avez été invité·e à jouer à :', skip: 'Passer', answer: 'Répondre', send: 'Envoyer',
      optional_text: 'Un mot en plus (facultatif)', waiting: "En attente de l'autre personne…",
      revealed: 'Révélé !', you: 'Vous', partner: "L'autre personne", done: 'Partie terminée. Merci !',
      canceled: 'Cette partie a été annulée.', progress: function (a, b) { return a + ' / ' + b; } },
    ar: { bad_token: 'الرابط غير صالح.', expired: 'انتهت صلاحية رابط الدعوة أو تم استخدامه من قبل.',
      pseudonym: 'اسمك أو لقبك', birth: 'تاريخ الميلاد', terms_pre: 'عمري 16 سنة فأكثر وأوافق على ',
      terms_link: 'شروط الاستخدام', join: 'انضم', joining: 'لحظة...',
      modes: { how_well_do_you_know_me: 'واش تعرفني مليح؟', what_connects_us: 'واش يجمعنا؟',
        do_you_remember: 'تتفكر؟', things_i_never_told_you: 'حوايج ما قلتهمش ليك',
        our_impact_on_each_other: 'أثرنا على بعضنا', mixed: 'مزيج من المواضيع' },
      invited_by: 'تمت دعوتك للعب:', skip: 'تخطي', answer: 'إجابة', send: 'إرسال',
      optional_text: 'كلمة إضافية (اختياري)', waiting: 'في انتظار الطرف الآخر…',
      revealed: 'تم الكشف!', you: 'أنت', partner: 'الطرف الآخر', done: 'انتهت اللعبة. شكراً!',
      canceled: 'تم إلغاء هذه اللعبة.', progress: function (a, b) { return a + ' / ' + b; } },
    en: { bad_token: 'Invalid link.', expired: 'This invitation link has expired or was already used.',
      pseudonym: 'Your first name or nickname', birth: 'Date of birth', terms_pre: 'I am at least 16 and I accept the ',
      terms_link: 'terms of use', join: 'Join', joining: 'One moment…',
      modes: { how_well_do_you_know_me: 'How Well Do You Know Me?', what_connects_us: 'What Connects Us?',
        do_you_remember: 'Do You Remember?', things_i_never_told_you: 'Things I Never Told You',
        our_impact_on_each_other: 'Our Impact on Each Other', mixed: 'Mixed Themes' },
      invited_by: "You've been invited to play:", skip: 'Skip', answer: 'Answer', send: 'Send',
      optional_text: 'A few more words (optional)', waiting: 'Waiting for the other person…',
      revealed: 'Revealed!', you: 'You', partner: 'The other person', done: 'Session finished. Thank you!',
      canceled: 'This session was canceled.', progress: function (a, b) { return a + ' / ' + b; } }
  };
  function t() { return STR[state.lang] || STR.fr; }

  function el(tag, attrs, children) {
    var e = document.createElement(tag);
    for (var k in (attrs || {})) {
      if (k === 'class') e.className = attrs[k];
      else if (k === 'text') e.textContent = attrs[k];
      else if (k.indexOf('on') === 0) e.addEventListener(k.slice(2), attrs[k]);
      else e.setAttribute(k, attrs[k]);
    }
    (children || []).forEach(function (c) { e.appendChild(c); });
    return e;
  }
  function render(nodes) {
    var app = document.getElementById('app');
    app.innerHTML = '';
    nodes.forEach(function (n) { app.appendChild(n); });
  }
  function applyLang() {
    document.documentElement.lang = state.lang;
    document.documentElement.dir = state.lang === 'ar' ? 'rtl' : 'ltr';
  }

  function call(action, body, query) {
    var qs = 'action=' + encodeURIComponent(action);
    for (var k in (query || {})) qs += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(query[k]);
    var headers = { 'X-Requested-With': 'impact' };
    var opts = { method: body ? 'POST' : 'GET', credentials: 'include', headers: headers };
    if (body) {
      headers['Content-Type'] = 'application/json';
      if (state.csrf) headers['X-CSRF'] = state.csrf;
      opts.body = JSON.stringify(body);
    }
    return fetch(API + '?' + qs, opts).then(function (r) { return r.json().then(function (j) { j.httpStatus = r.status; return j; }); });
  }

  function showError(msg) {
    render([el('div', { class: 'card err', text: msg })]);
  }

  // Recharger la page (l'invité revient plus tard, ou actualise) : le jeton externe est déjà consommé
  // à ce stade — on reprend la session déjà rejointe via le cookie plutôt que de rejouer le jeton.
  call('duo_my').then(function (r) {
    if (r.ok && (r.items || []).length) {
      state.sessionId = r.items[0].id;
      state.lang = r.items[0].lang || 'fr';
      applyLang();
      refresh();
      return;
    }
    if (!TOKEN) { showError(t().bad_token); return; }
    call('duo_invite_peek', null, { token: TOKEN }).then(function (p) {
      if (!p.ok) { showError(t().expired); return; }
      state.lang = p.lang || 'fr';
      applyLang();
      showJoin(p);
    });
  });

  function showJoin(peek) {
    var s = t();
    document.getElementById('t-sub').textContent = s.invited_by + ' ' + (s.modes[peek.mode] || peek.mode);
    var pseudo = el('input', { type: 'text', placeholder: s.pseudonym, id: 'f-pseudo' });
    var birth = el('input', { type: 'date', id: 'f-birth' });
    var termsBox = el('input', { type: 'checkbox', id: 'f-terms' });
    var err = el('div', { class: 'err', style: 'display:none' });
    var btn = el('button', { text: s.join, onclick: function () {
      err.style.display = 'none';
      btn.disabled = true; btn.textContent = s.joining;
      call('duo_guest_join', {
        token: TOKEN, lang: state.lang, pseudonym: pseudo.value,
        birth_date: birth.value, terms: termsBox.checked,
      }).then(function (r) {
        if (!r.ok) {
          btn.disabled = false; btn.textContent = s.join;
          err.textContent = Object.values(r.fields || {})[0] || s.expired;
          err.style.display = '';
          return;
        }
        state.csrf = r.csrf;
        afterJoin();
      });
    } });
    render([el('div', { class: 'card' }, [
      el('label', { text: s.pseudonym }), pseudo,
      el('label', { text: s.birth }), birth,
      el('div', { class: 'terms' }, [termsBox, el('span', { text: s.terms_pre }), el('a', { href: 'conditions.html', target: '_blank', text: s.terms_link })]),
      err,
      el('div', { style: 'margin-top:14px' }, [btn]),
    ])]);
  }

  // duo_guest_join ne renvoie pas l'identifiant de session : on le retrouve via duo_my (un seul appel,
  // l'invité n'a que cette session-ci).
  function afterJoin() {
    call('duo_my').then(function (r) {
      var item = (r.items || [])[0];
      if (!item) { showError(t().expired); return; }
      state.sessionId = item.id;
      refresh();
    });
  }

  function refresh() {
    call('duo_state', null, { session: state.sessionId, lang: state.lang }).then(renderPlay);
  }

  function renderPlay(r) {
    var s = t();
    var sess = r.session;
    var bar = el('div', { class: 'progress' }, [el('div', { style: 'width:' + Math.round(100 * sess.my_progress / Math.max(1, sess.total)) + '%' })]);
    // dir=ltr forcé : en contexte RTL, le navigateur réordonne visuellement « 0 / 5 » en « 5 / 0 »
    // (algorithme bidi sur un texte neutre entre deux chiffres) ; le sens de lecture des chiffres est
    // toujours de gauche à droite, quelle que soit la langue de la page.
    var nodes = [bar, el('div', { class: 'muted', dir: 'ltr', text: s.progress(sess.my_progress, sess.total) })];

    if (sess.status === 'canceled') { nodes.push(el('div', { class: 'card', text: s.canceled })); render(nodes); return; }
    if (sess.status === 'completed' && !r.questions.length) { nodes.push(el('div', { class: 'card', text: s.done })); render(nodes); return; }

    r.questions.forEach(function (q, i) {
      nodes.push(renderQuestion(q, i === 0 && !q.revealed && !q.mine.length));
    });
    if (!r.questions.length) nodes.push(el('div', { class: 'card', text: s.done }));
    render(nodes);
  }

  function renderQuestion(q, active) {
    var s = t();
    var card = el('div', { class: 'card' + (active ? '' : ' hist') });
    card.appendChild(el('p', { text: q.text }));
    var answered = q.mine.length > 0;

    if (active) {
      if (q.type === 'single_choice') {
        q.options.forEach(function (o) {
          card.appendChild(el('button', { class: 'opt', text: o.text, onclick: function () { submitAnswer(q, { option_key: o.id }); } }));
        });
      } else if (q.type === 'impact') {
        // Catégorie obligatoire, texte facultatif (§ 2) : le choix met en évidence le bouton, l'envoi
        // n'a lieu qu'au clic sur « Envoyer », avec le texte éventuel saisi entre-temps.
        var picked = null;
        var optButtons = q.options.map(function (o) {
          var b = el('button', { class: 'opt', text: o.text, onclick: function () {
            picked = o.id;
            optButtons.forEach(function (ob) { ob.classList.remove('picked'); });
            b.classList.add('picked');
          } });
          return b;
        });
        optButtons.forEach(function (b) { card.appendChild(b); });
        var extra = el('textarea', { placeholder: s.optional_text });
        card.appendChild(extra);
        card.appendChild(el('div', { style: 'margin-top:10px' }, [el('button', { text: s.send, onclick: function () {
          if (!picked) return;
          submitAnswer(q, { option_key: picked, text: extra.value.trim() });
        } })]));
      } else {
        var ta = el('textarea', { placeholder: s.answer });
        card.appendChild(ta);
        card.appendChild(el('div', { style: 'margin-top:10px' }, [el('button', { text: s.send, onclick: function () {
          if (!ta.value.trim()) return;
          submitAnswer(q, { text: ta.value.trim() });
        } })]));
      }
      card.appendChild(el('div', { style: 'margin-top:10px' }, [el('button', { class: 'secondary', text: s.skip, onclick: function () {
        call('duo_skip', { session: state.sessionId, ord: q.ord }).then(refresh);
      } })]));
    } else if (answered && !q.revealed) {
      card.appendChild(el('p', { class: 'muted', text: s.waiting }));
    } else if (q.revealed) {
      card.appendChild(revealBlock(q));
    }
    return card;
  }

  function submitAnswer(q, extra) {
    var body = Object.assign({ session: state.sessionId, ord: q.ord }, extra);
    call('duo_answer', body).then(refresh);
  }

  function revealBlock(q) {
    var s = t();
    var wrap = el('div', { class: 'reveal' });
    [['mine', s.you], ['partner', s.partner]].forEach(function (pair) {
      var rows = q[pair[0]] || [];
      if (!rows.length) return;
      var row = rows[0];
      var label = row.share === 'skip' ? s.skip
        : row.option_key ? ((findOptionText(q, row.option_key) || row.option_key) + (row.text ? ' — ' + row.text : ''))
        : row.text;
      wrap.appendChild(el('div', { class: 'who', text: pair[1] }));
      wrap.appendChild(el('p', { text: label || '—' }));
    });
    return wrap;
  }
  function findOptionText(q, key) {
    var found = (q.options || []).filter(function (o) { return o.id === key; })[0];
    return found ? found.text : null;
  }

})();
</script>
</body>
</html>
