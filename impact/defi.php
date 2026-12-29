<?php
/**
 * Page des liens partagés par l'application Impact Challenge (et lisible sans elle) :
 *   defi.php?c=CODE        un défi « Do You Know Me? » : carte publique, puis participation dans le navigateur
 *   defi.php?cercle=CODE   une invitation à un cercle personnel : présentation, puis « Rejoindre le cercle »
 *   &lang=fr|ar|en         langue (sinon celle du défi, sinon le français)
 *
 * Le rendu serveur ne montre que la carte publique (titre, hôte en prénom + initiale, horaire, nombre de joueurs) :
 * jamais une question ni une réponse. La participation passe ensuite par l'API habituelle (api.php, mêmes comptes,
 * même cookie de session, même X-CSRF, mêmes règles côté serveur : consentement, âge, droits de discussion).
 * Sur Android, « Ouvrir dans l'application » ouvre directement le défi dans Impact Challenge (lien intent://,
 * repli vers Google Play) ; une fois assetlinks.json publié, ces liens s'ouvrent même sans passer par cette page.
 * Page non indexée : une invitation n'a rien à faire dans les moteurs de recherche.
 */
declare(strict_types=1);

// Verified Android App Links bypass HTTP. Never pass invitation tokens to the store.
if (in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)
    && stripos($_SERVER['HTTP_USER_AGENT'] ?? '', 'Android') !== false
    && !preg_match('/bot|crawler|preview|facebookexternalhit|WhatsApp|TelegramBot/i', $_SERVER['HTTP_USER_AGENT'] ?? '')
    && is_string($_GET['c'] ?? null)
    && preg_match('/^[A-Za-z0-9]{6,16}$/D', $_GET['c'])
    && !isset($_GET['web'])) {
    header('Cache-Control: private, no-store');
    header('Vary: User-Agent');
    header('Referrer-Policy: no-referrer');
    header('Location: https://play.google.com/store/apps/details?id=com.dehini.defiimpact', true, 302);
    exit;
}

require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/mailer.php'; // h()
require __DIR__ . '/lib/seo.php';    // seo_base()
require __DIR__ . '/lib/play.php';   // people(), count_status(), circle_count() : lecture seule ici

header('X-Content-Type-Options: nosniff');
header('Content-Type: text/html; charset=utf-8');
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow');

const APP_PACKAGE = 'com.dehini.defiimpact';
const APP_STORE = 'https://play.google.com/store/apps/details?id=' . APP_PACKAGE;

$code = strtoupper(trim((string) ($_GET['c'] ?? '')));
$ccode = strtoupper(trim((string) ($_GET['cercle'] ?? '')));
$isGame = preg_match('/^[A-Z0-9]{6,16}$/', $code) === 1;
$isCircle = !$isGame && preg_match('/^[A-Z0-9]{6,16}$/', $ccode) === 1;

$game = $isGame ? row1("SELECT * FROM games WHERE code = ? AND status != 'DRAFT' AND deleted = 0", [$code]) : null;
$circle = $isCircle ? row1("SELECT * FROM circles WHERE invite = ? AND kind = 'personal' AND deleted = 0", [$ccode]) : null;

$lang = impact_lang($_GET['lang'] ?? ($game['lang'] ?? 'fr'));
$dir = $lang === 'ar' ? 'rtl' : 'ltr';

/* ------------------------------------------------------------ textes (fr / ar / en) */
$T = [
    'fr' => [
        'brand' => 'Impact Challenge', 'by' => 'Proposé par {name}', 'invite_t' => '{name} vous défie !',
        'pitch' => 'Qui connaît le mieux {name} ? 5 manches, de plus en plus serrées : une erreur et vous continuez en spectateur.',
        'starts' => 'Début', 'players' => '{n} / {max} joueurs', 'rounds' => '{n} manches · {p} place(s) à gagner',
        'st_SCHEDULED' => 'Programmé', 'st_LOBBY' => "Salle d'attente", 'st_LIVE' => 'En direct', 'st_FINISHED' => 'Terminé', 'st_CANCELLED' => 'Annulé',
        'st_QUICK' => 'Rapide', 'q_pitch' => 'Défi rapide : répondez quand vous voulez. Les bonnes réponses et le classement s\'affichent après l\'envoi.', 'q_send' => 'Envoyer mes réponses', 'q_once' => 'Une seule participation par personne.', 'q_all' => 'Répondez à toutes les questions.', 'q_score' => '{g}/{t} bonnes réponses', 'q_rank' => 'Rang {r} sur {n}', 'q_answers' => 'Les réponses', 'q_board' => 'Classement', 'q_host' => 'Vous organisez ce défi : partagez le lien. Participations : {n}.', 'q_create' => 'Créer mon défi dans l\'application', 'err_already' => 'Vous avez déjà participé à ce défi.', 'err_quick' => 'Ce défi rapide se joue directement.',
        'private' => "Ce défi est réservé aux membres d'un cercle.",
        'nf_t' => 'Lien introuvable', 'nf' => "Ce défi ou cette invitation n'existe pas, ou n'est plus disponible.",
        'open_app' => "Ouvrir dans l'application", 'get_app' => 'Télécharger Impact Challenge',
        'app_note' => "Le défi se joue aussi ici, dans votre navigateur, avec votre compte (le même que dans l'application).",
        'noscript' => 'Activez JavaScript pour jouer dans le navigateur, ou ouvrez le lien dans l\'application.',
        'login_t' => 'Connectez-vous pour jouer', 'login' => 'Utilisez votre compte Impact Challenge, ou créez-le en quelques secondes.',
        'login_cta' => 'Se connecter ou créer un compte',
        'join' => 'Je participe', 'join_watch' => 'Suivre en spectateur', 'leave' => 'Quitter le défi', 'leave_q' => 'Quitter ce défi ?',
        'me_host' => "Vous organisez ce défi : suivez-le ici ou depuis l'application.",
        'consent_t' => "Avant de jouer avec d'autres",
        'consent_1' => "Votre prénom et l'initiale de votre nom, votre avatar et votre pseudo seront visibles par les personnes qui jouent avec vous.",
        'consent_2' => 'Vos réponses aux 1 000 expériences restent privées : rien n\'est partagé sans votre accord.',
        'consent_3' => "Vous ne serez mis en relation qu'avec des personnes de votre tranche d'âge.",
        'consent_4' => 'Vous pouvez signaler, bloquer, ou retirer votre accord à tout moment.',
        'date' => 'Date de naissance', 'date_bad' => 'Indiquez une date valide.',
        'date_why' => "Elle sert seulement à vérifier l'âge minimal (" . SOCIAL_MIN_AGE . " ans) et à séparer mineurs et majeurs. Elle ne pourra plus être modifiée et n'est jamais affichée.",
        'consent_cta' => "J'accepte et je continue",
        'lobby_t' => "SALLE D'ATTENTE", 'soon_t' => 'BIENTÔT', 'starts_in' => 'avant le début', 'lobby_in' => "avant l'ouverture de la salle d'attente",
        'nobody_yet' => "Personne n'est encore arrivé. Partagez le lien !",
        'spectator_late' => 'Le défi est complet ou a commencé : vous le suivez en spectateur.',
        'round_t' => 'MANCHE {n} / {max}', 'tie_t' => 'DÉPARTAGE', 'reading' => 'Lisez la question…', 'answering' => 'À vous de répondre !',
        'reveal' => 'La bonne réponse', 'reading_note' => 'Les réponses apparaissent dans un instant. {name} lit la question.',
        'answered_n' => '{n} réponse(s) sur {max}', 'sending' => 'Envoi de votre réponse…', 'sent' => 'Réponse enregistrée. Attendez la révélation…',
        'still_in' => 'Bravo, vous êtes toujours en jeu !', 'out_gentle' => 'Pas cette fois… mais vous en savez un peu plus.',
        'out_next' => 'Vous continuez en spectateur et pouvez discuter à la fin.', 'left_n' => 'Encore {n} en jeu',
        'pause_t' => 'PAUSE · MANCHE {n} / {max}', 'next_in' => 'Prochaine manche dans {t}',
        'spectating' => 'Vous regardez en spectateur. Merci de rester avec nous !',
        'opt_right' => 'bonne réponse', 'opt_mine' => 'votre réponse', 'votes' => '{n} vote(s)',
        'over_t' => 'Défi terminé', 'won_t' => 'Vous avez gagné !', 'won_sub' => 'Vous connaissez vraiment {name}.',
        'nobody_won' => "Personne n'a trouvé toutes les réponses sur {name} cette fois.", 'thanks' => "Merci d'avoir joué avec {name} !",
        'winners' => 'Gagnant·es', 'good_n' => '{n} bonne(s) réponse(s)',
        'your_turn_t' => 'À vous maintenant !', 'your_turn' => "Créez votre défi dans l'application et découvrez qui vous connaît vraiment.",
        'cancelled_t' => 'Défi annulé', 'cancelled_host' => "La personne qui organisait ce défi l'a annulé.",
        'cancelled_nobody' => "Personne n'était présent au début du défi.",
        'players_t' => 'Joueurs', 'p_in' => 'en jeu', 'p_out' => 'spectateur', 'p_winner' => 'gagnant·e', 'p_finalist' => 'finaliste', 'p_left' => 'parti·e',
        'chat_t' => 'Discussion', 'voice_soon' => 'Voix bientôt', 'chat_empty' => 'Pas encore de message.', 'chat_ph' => 'Écrire un message…',
        'chat_send' => 'Envoyer', 'chat_read_only' => 'Vous pouvez lire la discussion ; vous pourrez écrire plus tard.',
        'chat_off' => 'Discussion fermée pour le moment.', 'chat_closed_answer' => 'Discussion fermée pendant les réponses.', 'host' => 'hôte',
        'reconnecting' => 'Reconnexion…', 'gone' => "Ce défi n'est plus disponible.",
        'circle_t' => 'Invitation à un cercle', 'circle_by' => 'Cercle créé par {name}', 'members_n' => '{n} membre(s)',
        'circle_pitch' => 'Un cercle privé pour se lancer des défis et discuter entre proches.',
        'circle_join' => 'Rejoindre le cercle', 'circle_joined_t' => 'Bienvenue dans le cercle !',
        'circle_joined' => "Retrouvez ses membres, sa discussion et ses défis dans l'application Impact Challenge.",
        'circle_archived' => 'Ce cercle est archivé : on ne peut plus le rejoindre.',
        'days' => '{d} j {h} h', 'err_network' => 'Connexion impossible. Vérifiez votre réseau et réessayez.',
        'err_generic' => 'Une erreur est survenue. Réessayez.', 'err_auth' => 'Session expirée, reconnectez-vous.',
        'err_rate' => 'Trop de tentatives. Réessayez dans quelques minutes.', 'err_consent' => "Acceptez d'abord les conditions ci-dessus.",
        'err_age' => 'Les défis et les cercles sont réservés aux personnes de ' . SOCIAL_MIN_AGE . ' ans et plus.', 'err_closed' => 'Les inscriptions sont fermées.',
        'err_not_found' => 'Contenu introuvable.', 'err_host' => 'Vous organisez ce défi.', 'err_blocked' => 'Action impossible avec cette personne.',
        'err_full' => "C'est complet.", 'err_archived' => 'Ce cercle est archivé.', 'err_chat_closed' => 'La discussion est fermée à ce moment du défi.',
        'err_late' => 'Trop tard : le temps de réponse était écoulé.', 'err_phase' => "Ce n'est plus le moment pour cette action.",
        'err_spectator' => 'Vous regardez ce défi en spectateur.', 'err_limit' => 'Limite atteinte pour le moment.',
    ],
    'ar' => [
        'brand' => 'Impact Challenge', 'by' => 'يقترحه {name}', 'invite_t' => '{name} يتحداك!',
        'pitch' => 'من يعرف {name} أكثر؟ 5 جولات تضيق تدريجياً: خطأ واحد وتتابع كمشاهد.',
        'starts' => 'البداية', 'players' => '{n} / {max} لاعبين', 'rounds' => '{n} جولات · {p} مركز(مراكز) للفوز',
        'st_SCHEDULED' => 'مبرمج', 'st_LOBBY' => 'قاعة الانتظار', 'st_LIVE' => 'مباشر', 'st_FINISHED' => 'انتهى', 'st_CANCELLED' => 'أُلغي',
        'st_QUICK' => 'سريع', 'q_pitch' => 'تحدٍّ سريع: أجب متى شئت. تظهر الإجابات الصحيحة والترتيب بعد الإرسال.', 'q_send' => 'إرسال إجاباتي', 'q_once' => 'مشاركة واحدة لكلّ شخص.', 'q_all' => 'أجب عن كلّ الأسئلة.', 'q_score' => '{g}/{t} إجابات صحيحة', 'q_rank' => 'المرتبة {r} من {n}', 'q_answers' => 'الإجابات', 'q_board' => 'الترتيب', 'q_host' => 'أنت منظّم هذا التحدي: شارك الرابط. المشاركات: {n}.', 'q_create' => 'أنشئ تحدّيك في التطبيق', 'err_already' => 'لقد شاركت في هذا التحدي من قبل.', 'err_quick' => 'هذا التحدي السريع يُلعب مباشرة.',
        'private' => 'هذا التحدي مخصّص لأعضاء دائرة.',
        'nf_t' => 'الرابط غير موجود', 'nf' => 'هذا التحدي أو هذه الدعوة غير موجودة، أو لم تعد متاحة.',
        'open_app' => 'افتح في التطبيق', 'get_app' => 'حمّل Impact Challenge',
        'app_note' => 'يمكن لعب التحدي هنا أيضاً، في متصفحك، بحسابك (نفسه في التطبيق).',
        'noscript' => 'فعّل JavaScript للعب في المتصفح، أو افتح الرابط في التطبيق.',
        'login_t' => 'سجّل الدخول للعب', 'login' => 'استخدم حسابك في Impact Challenge، أو أنشئه في ثوانٍ.',
        'login_cta' => 'تسجيل الدخول أو إنشاء حساب',
        'join' => 'أشارك', 'join_watch' => 'المتابعة كمشاهد', 'leave' => 'مغادرة التحدي', 'leave_q' => 'مغادرة هذا التحدي؟',
        'me_host' => 'أنت منظّم هذا التحدي: تابعه هنا أو من التطبيق.',
        'consent_t' => 'قبل اللعب مع الآخرين',
        'consent_1' => 'سيظهر اسمك الأول والحرف الأول من اسم عائلتك وصورتك الرمزية واسمك المستعار لمن يلعب معك.',
        'consent_2' => 'تبقى إجاباتك عن التجارب الألف خاصة: لا يُشارك شيء دون موافقتك.',
        'consent_3' => 'لن يتم التوفيق بينك إلا مع أشخاص من فئتك العمرية.',
        'consent_4' => 'يمكنك الإبلاغ أو الحظر أو سحب موافقتك في أي وقت.',
        'date' => 'تاريخ الميلاد', 'date_bad' => 'أدخل تاريخاً صحيحاً.',
        'date_why' => 'يُستخدم فقط للتحقق من السن الأدنى (' . SOCIAL_MIN_AGE . ' عاماً) وللفصل بين القاصرين والبالغين. لن يمكن تعديله ولا يُعرض أبداً.',
        'consent_cta' => 'أوافق وأتابع',
        'lobby_t' => 'قاعة الانتظار', 'soon_t' => 'قريباً', 'starts_in' => 'قبل البداية', 'lobby_in' => 'قبل فتح قاعة الانتظار',
        'nobody_yet' => 'لم يصل أحد بعد. شارك الرابط!',
        'spectator_late' => 'التحدي مكتمل أو بدأ: أنت تتابعه كمشاهد.',
        'round_t' => 'الجولة {n} / {max}', 'tie_t' => 'ترجيح', 'reading' => 'اقرأ السؤال…', 'answering' => 'حان دورك للإجابة!',
        'reveal' => 'الإجابة الصحيحة', 'reading_note' => 'تظهر الإجابات بعد لحظة. {name} يقرأ السؤال.',
        'answered_n' => '{n} إجابة من {max}', 'sending' => 'جارٍ إرسال إجابتك…', 'sent' => 'سُجّلت إجابتك. انتظر الكشف…',
        'still_in' => 'أحسنت، ما زلت في اللعبة!', 'out_gentle' => 'ليس هذه المرة… لكنك عرفت أكثر قليلاً.',
        'out_next' => 'تتابع كمشاهد ويمكنك الدردشة في النهاية.', 'left_n' => 'ما زال {n} في اللعبة',
        'pause_t' => 'استراحة · الجولة {n} / {max}', 'next_in' => 'الجولة التالية بعد {t}',
        'spectating' => 'أنت تتابع كمشاهد. شكراً لبقائك معنا!',
        'opt_right' => 'الإجابة الصحيحة', 'opt_mine' => 'إجابتك', 'votes' => '{n} صوت',
        'over_t' => 'انتهى التحدي', 'won_t' => 'لقد فزت!', 'won_sub' => 'أنت تعرف {name} حقاً.',
        'nobody_won' => 'لم يجد أحد كل الإجابات عن {name} هذه المرة.', 'thanks' => 'شكراً للعب مع {name}!',
        'winners' => 'الفائزون', 'good_n' => '{n} إجابة صحيحة',
        'your_turn_t' => 'الآن دورك!', 'your_turn' => 'أنشئ تحديك في التطبيق واكتشف من يعرفك حقاً.',
        'cancelled_t' => 'أُلغي التحدي', 'cancelled_host' => 'ألغى منظّم هذا التحدي التحدي.',
        'cancelled_nobody' => 'لم يكن أحد حاضراً عند بداية التحدي.',
        'players_t' => 'اللاعبون', 'p_in' => 'في اللعبة', 'p_out' => 'مشاهد', 'p_winner' => 'فائز', 'p_finalist' => 'متأهّل للنهائي', 'p_left' => 'غادر',
        'chat_t' => 'المحادثة', 'voice_soon' => 'الصوت قريباً', 'chat_empty' => 'لا توجد رسائل بعد.', 'chat_ph' => 'اكتب رسالة…',
        'chat_send' => 'إرسال', 'chat_read_only' => 'يمكنك قراءة المحادثة؛ ستتمكن من الكتابة لاحقاً.',
        'chat_off' => 'المحادثة مغلقة حالياً.', 'chat_closed_answer' => 'المحادثة مغلقة أثناء الإجابة.', 'host' => 'المنظّم',
        'reconnecting' => 'إعادة الاتصال…', 'gone' => 'لم يعد هذا التحدي متاحاً.',
        'circle_t' => 'دعوة إلى دائرة', 'circle_by' => 'دائرة أنشأها {name}', 'members_n' => '{n} عضو',
        'circle_pitch' => 'دائرة خاصة لتبادل التحديات والحديث بين المقرّبين.',
        'circle_join' => 'الانضمام إلى الدائرة', 'circle_joined_t' => 'مرحباً بك في الدائرة!',
        'circle_joined' => 'تجد أعضاءها ومحادثتها وتحدياتها في تطبيق Impact Challenge.',
        'circle_archived' => 'هذه الدائرة مؤرشفة: لم يعد الانضمام إليها ممكناً.',
        'days' => '{d} ي {h} س', 'err_network' => 'تعذّر الاتصال. تحقّق من الشبكة وأعد المحاولة.',
        'err_generic' => 'حدث خطأ. أعد المحاولة.', 'err_auth' => 'انتهت الجلسة، سجّل الدخول من جديد.',
        'err_rate' => 'محاولات كثيرة. أعد المحاولة بعد دقائق.', 'err_consent' => 'وافق أولاً على الشروط أعلاه.',
        'err_age' => 'التحديات والدوائر مخصّصة لمن بلغوا ' . SOCIAL_MIN_AGE . ' عاماً فما فوق.', 'err_closed' => 'التسجيل مغلق.',
        'err_not_found' => 'المحتوى غير موجود.', 'err_host' => 'أنت منظّم هذا التحدي.', 'err_blocked' => 'لا يمكن القيام بهذا الإجراء مع هذا الشخص.',
        'err_full' => 'اكتمل العدد.', 'err_archived' => 'هذه الدائرة مؤرشفة.', 'err_chat_closed' => 'المحادثة مغلقة في هذه المرحلة من التحدي.',
        'err_late' => 'فات الأوان: انتهى وقت الإجابة.', 'err_phase' => 'لم يعد هذا وقت هذا الإجراء.',
        'err_spectator' => 'أنت تتابع هذا التحدي كمشاهد.', 'err_limit' => 'تم بلوغ الحد حالياً.',
    ],
    'en' => [
        'brand' => 'Impact Challenge', 'by' => 'Hosted by {name}', 'invite_t' => '{name} challenges you!',
        'pitch' => 'Who knows {name} best? 5 rounds, getting tighter: one mistake and you carry on as a spectator.',
        'starts' => 'Starts', 'players' => '{n} / {max} players', 'rounds' => '{n} rounds · {p} place(s) to win',
        'st_SCHEDULED' => 'Scheduled', 'st_LOBBY' => 'Lobby', 'st_LIVE' => 'Live', 'st_FINISHED' => 'Finished', 'st_CANCELLED' => 'Cancelled',
        'st_QUICK' => 'Quick', 'q_pitch' => 'Quick challenge: answer whenever you like. The right answers and the ranking show after you send.', 'q_send' => 'Send my answers', 'q_once' => 'One go per person.', 'q_all' => 'Answer every question.', 'q_score' => '{g}/{t} right answers', 'q_rank' => 'Rank {r} of {n}', 'q_answers' => 'The answers', 'q_board' => 'Ranking', 'q_host' => 'You host this challenge: share the link. Players so far: {n}.', 'q_create' => 'Create my challenge in the app', 'err_already' => 'You have already taken this challenge.', 'err_quick' => 'This quick challenge is played directly.',
        'private' => "This challenge is for a circle's members.",
        'nf_t' => 'Link not found', 'nf' => "This challenge or invitation doesn't exist, or is no longer available.",
        'open_app' => 'Open in the app', 'get_app' => 'Get Impact Challenge',
        'app_note' => 'You can also play right here, in your browser, with your account (the same as in the app).',
        'noscript' => 'Turn on JavaScript to play in your browser, or open the link in the app.',
        'login_t' => 'Sign in to play', 'login' => 'Use your Impact Challenge account, or create one in seconds.',
        'login_cta' => 'Sign in or create an account',
        'join' => "I'm in", 'join_watch' => 'Watch as a spectator', 'leave' => 'Leave the challenge', 'leave_q' => 'Leave this challenge?',
        'me_host' => "You're hosting this challenge: follow it here or in the app.",
        'consent_t' => 'Before playing with others',
        'consent_1' => 'Your first name and last initial, avatar and handle will be visible to people who play with you.',
        'consent_2' => 'Your answers to the 1,000 experiences stay private: nothing is shared without your consent.',
        'consent_3' => "You'll only be matched with people in your age group.",
        'consent_4' => 'You can report, block or withdraw your consent at any time.',
        'date' => 'Date of birth', 'date_bad' => 'Enter a valid date.',
        'date_why' => "It's only used to check the minimum age (" . SOCIAL_MIN_AGE . ") and to keep minors and adults apart. It can't be changed later and is never shown.",
        'consent_cta' => 'I agree, continue',
        'lobby_t' => 'LOBBY', 'soon_t' => 'SOON', 'starts_in' => 'until the start', 'lobby_in' => 'until the lobby opens',
        'nobody_yet' => "Nobody's here yet. Share the link!",
        'spectator_late' => "The challenge is full or has started: you're following as a spectator.",
        'round_t' => 'ROUND {n} / {max}', 'tie_t' => 'TIE-BREAKER', 'reading' => 'Read the question…', 'answering' => 'Your turn to answer!',
        'reveal' => 'The right answer', 'reading_note' => 'Answers appear in a moment. {name} is reading the question.',
        'answered_n' => '{n} of {max} answered', 'sending' => 'Sending your answer…', 'sent' => 'Answer saved. Wait for the reveal…',
        'still_in' => "Well done, you're still in!", 'out_gentle' => 'Not this time… but now you know a little more.',
        'out_next' => 'You carry on as a spectator and can chat at the end.', 'left_n' => '{n} still in',
        'pause_t' => 'BREAK · ROUND {n} / {max}', 'next_in' => 'Next round in {t}',
        'spectating' => "You're watching as a spectator. Thanks for staying with us!",
        'opt_right' => 'right answer', 'opt_mine' => 'your answer', 'votes' => '{n} vote(s)',
        'over_t' => 'Challenge over', 'won_t' => 'You won!', 'won_sub' => 'You really know {name}.',
        'nobody_won' => 'Nobody found all the answers about {name} this time.', 'thanks' => 'Thanks for playing with {name}!',
        'winners' => 'Winners', 'good_n' => '{n} right answer(s)',
        'your_turn_t' => "Now it's your turn!", 'your_turn' => 'Create your challenge in the app and find out who really knows you.',
        'cancelled_t' => 'Challenge cancelled', 'cancelled_host' => 'The host cancelled this challenge.',
        'cancelled_nobody' => 'Nobody was there when the challenge started.',
        'players_t' => 'Players', 'p_in' => 'in', 'p_out' => 'spectator', 'p_winner' => 'winner', 'p_finalist' => 'finalist', 'p_left' => 'left',
        'chat_t' => 'Chat', 'voice_soon' => 'Voice soon', 'chat_empty' => 'No messages yet.', 'chat_ph' => 'Write a message…',
        'chat_send' => 'Send', 'chat_read_only' => "You can read the chat; you'll be able to write later.",
        'chat_off' => 'Chat closed for now.', 'chat_closed_answer' => 'Chat closed while answering.', 'host' => 'host',
        'reconnecting' => 'Reconnecting…', 'gone' => 'This challenge is no longer available.',
        'circle_t' => 'Circle invitation', 'circle_by' => 'Circle created by {name}', 'members_n' => '{n} member(s)',
        'circle_pitch' => 'A private circle to challenge each other and talk with people close to you.',
        'circle_join' => 'Join the circle', 'circle_joined_t' => 'Welcome to the circle!',
        'circle_joined' => 'Find its members, chat and challenges in the Impact Challenge app.',
        'circle_archived' => "This circle is archived: it can't be joined any more.",
        'days' => '{d} d {h} h', 'err_network' => "Can't connect. Check your network and try again.",
        'err_generic' => 'Something went wrong. Please try again.', 'err_auth' => 'Session expired, please sign in again.',
        'err_rate' => 'Too many attempts. Try again in a few minutes.', 'err_consent' => 'Please accept the terms above first.',
        'err_age' => 'Challenges and circles are for people aged ' . SOCIAL_MIN_AGE . ' and over.', 'err_closed' => 'Registration is closed.',
        'err_not_found' => 'Not found.', 'err_host' => "You're hosting this challenge.", 'err_blocked' => "This isn't possible with this person.",
        'err_full' => "It's full.", 'err_archived' => 'This circle is archived.', 'err_chat_closed' => 'Chat is closed at this point of the challenge.',
        'err_late' => 'Too late: the answer time was over.', 'err_phase' => "This action isn't possible at this moment.",
        'err_spectator' => "You're watching this challenge as a spectator.", 'err_limit' => 'Limit reached for now.',
    ],
];
$t = $T[$lang];
function tr(array $t, string $k, array $v = []): string
{
    $s = $t[$k] ?? $k;
    foreach ($v as $kk => $vv) $s = str_replace('{' . $kk . '}', (string) $vv, $s);
    return (string) preg_replace('/\.\.(?=\s|$)/u', '.', $s); // « Samira B. » en fin de phrase : un seul point
}

/* ------------------------------------------------------------ données publiques (lecture seule) */
$view = ['kind' => 'none'];
$host = '';
if ($game) {
    $gid = (int) $game['id'];
    $host = (string) (people([(int) $game['host']])[(int) $game['host']]['name'] ?? '');
    $private = $game['visibility'] === 'circle' && $game['circle_id'] !== null;
    $st = (string) $game['status'];
    $view = [
        'kind' => 'game', 'code' => $game['code'], 'id' => $gid, 'title' => (string) $game['title'], 'host' => $host,
        'status' => $st, 'private' => $private, 'starts_at' => (int) $game['starts_at'],
        'players' => count_status($gid, ['registered', 'qualified', 'eliminated', 'left', 'winner', 'finalist']),
        'max' => (int) $game['max_players'], 'places' => (int) $game['places'], 'rounds' => PLAY_ROUNDS,
        'quick' => ($game['kind'] ?? 'live') === 'quick', // 2.3.0 : défi rapide, joué seul, sans rendez-vous
    ];
} elseif ($circle) {
    $owner = $circle['owner'] !== null ? (string) (people([(int) $circle['owner']])[(int) $circle['owner']]['name'] ?? '') : '';
    $view = [
        'kind' => 'circle', 'code' => $circle['invite'], 'name' => (string) $circle['name'], 'owner' => $owner,
        'members' => circle_count((int) $circle['id']), 'archived' => $circle['status'] !== 'active',
    ];
}
if ($view['kind'] === 'none') http_response_code(404);

$phase = function (string $st): string {
    if ($st === 'QUICK') return 'QUICK';
    if ($st === 'SCHEDULED' || $st === 'LOBBY' || $st === 'FINISHED' || $st === 'CANCELLED') return $st;
    return 'LIVE';
};
$selfUrl = seo_base() . 'defi.php?' . ($view['kind'] === 'circle' ? 'cercle=' : 'c=') . rawurlencode((string) ($view['code'] ?? ''));
$intent = 'intent://' . preg_replace('#^https?://#', '', $selfUrl) . '#Intent;scheme=https;package=' . APP_PACKAGE
    . ';S.browser_fallback_url=' . rawurlencode(APP_STORE) . ';end';
$title = $view['kind'] === 'game' ? ($view['private'] ? tr($t, 'invite_t', ['name' => $host]) : $view['title'] . ' · ' . tr($t, 'invite_t', ['name' => $host]))
    : ($view['kind'] === 'circle' ? tr($t, 'circle_t') . ' · ' . $view['name'] : tr($t, 'nf_t'));
$desc = $view['kind'] === 'game' ? tr($t, 'pitch', ['name' => $host]) : ($view['kind'] === 'circle' ? tr($t, 'circle_pitch') : tr($t, 'nf'));
$boot = ['lang' => $lang, 'view' => $view, 't' => $t, 'intent' => $intent, 'store' => APP_STORE];

?><!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= h($title) ?> · <?= h($t['brand']) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= h($t['brand']) ?>">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<meta property="og:image" content="<?= h(seo_base()) ?>assets/og-image.png">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" type="image/svg+xml" href="<?= h(seo_base()) ?>assets/favicon.svg">
<?= theme_head() ?><style>
  /* Thème de l'application : couleurs, police et formes viennent de assets/gouache.css. */
  :root{--line:var(--sand-deep)}
  *{box-sizing:border-box;margin:0;padding:0}
  [hidden]{display:none!important}
  body{font-family:var(--f);background:var(--cream);color:var(--ink);line-height:1.55;min-height:100vh}
  a{color:inherit}
  button{font:inherit;cursor:pointer}
  .wrap{max-width:640px;margin:0 auto;padding:0 16px}
  header{position:relative;background:var(--forest);color:var(--paper);padding-bottom:74px}
  header .hills{position:absolute;inset:auto 0 0;height:92px;--hills-h:92px;--sun:46px;--sun-x:80%;--sun-y:2px}
  :focus-visible{outline:3px solid var(--forest-btn);outline-offset:3px;border-radius:8px}
  header :focus-visible{outline-color:var(--mustard)}
  header .wrap{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:66px;flex-wrap:wrap;position:relative;z-index:2}
  .brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:1.06rem;text-decoration:none}
  .brand img{width:40px;height:40px;display:block}
  .langs{display:flex;padding:3px;border-radius:var(--r-btn-sm);background:var(--forest-deep);font-size:.85rem;font-weight:700}
  .langs a{padding:5px 11px;border-radius:var(--r-sm);text-decoration:none;color:var(--on-forest-muted)}
  .langs a[aria-current]{background:var(--plate);color:var(--forest)}
  main{position:relative;z-index:2;margin-top:-34px!important;padding-top:0;padding-bottom:56px;display:grid;grid-template-columns:minmax(0,1fr);gap:14px}
  .card{background:var(--paper);border:1px solid var(--hairline);border-radius:var(--r-xl);padding:22px}
  .chip{display:inline-flex;align-items:center;gap:6px;padding:3px 12px;border-radius:999px;font-size:.78rem;font-weight:700;background:var(--daub);color:var(--forest)}
  .chip.live{background:var(--neg-50);color:var(--terra)}.chip.live::before{content:"";width:8px;height:8px;border-radius:50%;background:var(--neg)}
  .chip.done{background:var(--mustard-pale);color:var(--ink)}.chip.off{background:var(--sand);color:var(--muted)}
  h1{font-size:clamp(1.45rem,5vw,2rem);line-height:1.2;margin:10px 0 6px}
  h2{font-size:1.1rem;margin-bottom:8px}.btn + h2,.winners + h2{margin-top:20px}
  .muted{color:var(--muted)}.small{font-size:.86rem}
  .meta{display:flex;flex-wrap:wrap;gap:6px 18px;margin-top:12px;font-size:.92rem;color:var(--ink-soft)}
  .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:52px;padding:0 22px;border-radius:var(--r-btn);border:0;
    font-weight:700;text-decoration:none;background:var(--forest);color:var(--paper)}
  .btn.gold{background:var(--mustard);color:var(--forest-deep)}.btn.ghost{background:transparent;color:var(--forest);border:2px solid var(--line)}
  .btn[disabled]{background:var(--off);color:var(--muted);cursor:default}
  .row{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}
  .note{background:var(--cream);border-radius:var(--r-sm);padding:10px 14px;font-size:.9rem;color:var(--ink-soft);margin-top:12px}
  .err{color:var(--terra);font-size:.9rem;margin-top:8px;min-height:1.2em}
  ul.consent{margin:10px 0;padding-inline-start:20px;display:grid;gap:6px;font-size:.93rem}
  label.f{display:grid;gap:4px;font-weight:600;font-size:.9rem;margin-top:10px}
  input,select{font:inherit;padding:10px 12px;border-radius:var(--r-sm);border:2px solid var(--line);background:var(--paper);color:var(--ink)}
  /* Partie */
  .phase{font-size:.78rem;font-weight:700;color:var(--muted)}
  .count{font-size:2.4rem;font-weight:700;font-variant-numeric:tabular-nums;line-height:1.1;margin-top:4px}
  .prompt{font-size:1.25rem;font-weight:700;margin:8px 0 12px}
  .timer{height:8px;border-radius:999px;background:var(--sand);overflow:hidden;margin:8px 0 12px}
  .timer i{display:block;height:100%;background:var(--sage);width:0;transition:width .25s linear}
  .timer.hot i{background:var(--neg)}
  .opts{display:grid;gap:8px}
  .opt{position:relative;display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:52px;padding:10px 16px;border-radius:var(--r);
    border:2px solid var(--line);background:var(--paper);text-align:start;color:var(--ink);overflow:hidden}
  .opt:not([disabled]):hover{border-color:var(--sage)}
  .opt .share{position:absolute;inset-block:0;inset-inline-start:0;background:var(--sand);z-index:0}
  .opt span,.opt small{position:relative;z-index:1}
  .opt.right{border-color:var(--sage);background:var(--daub)}.opt.wrong{border-color:var(--neg);background:var(--neg-50)}
  .opt.mine{border-color:var(--forest)}
  .opt[disabled]{cursor:default}
  /* Défi rapide : chaque réponse est un bouton entier, la case du navigateur reste pour le clavier */
  fieldset{border:0;min-width:0;margin-bottom:20px}
  legend{font-weight:700;font-size:1.05rem;line-height:1.4;padding:0;margin-bottom:10px}
  fieldset label{display:flex;align-items:center;gap:12px;min-height:48px;padding:10px 16px;margin-top:8px;border:1.5px solid var(--line);border-radius:var(--r);background:var(--paper);cursor:pointer}
  fieldset label:hover{border-color:var(--forest)}
  fieldset label:has(input:checked){background:var(--plate);border-color:var(--forest);font-weight:700}
  fieldset input{width:20px;height:20px;padding:0;flex:none;accent-color:var(--forest)}
  .verdict{margin-top:12px;font-weight:700}.verdict.ok{color:var(--forest)}.verdict.ko{color:var(--terra)}
  .people{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;list-style:none}
  .people li{display:flex;align-items:center;gap:6px;background:var(--cream);border-radius:999px;padding:4px 10px 4px 4px;font-size:.86rem}
  [dir=rtl] .people li{padding:4px 4px 4px 10px}
  .people li.out{opacity:.55}
  .av{width:28px;height:28px;border-radius:var(--pebble);display:inline-grid;place-items:center;background:var(--plate);color:var(--forest);font-weight:700;font-size:.78rem;flex:none}
  .trophy{font-size:2.6rem;line-height:1}
  .winners{list-style:none;display:grid;gap:8px;margin-top:10px}
  .winners li{display:flex;align-items:center;gap:10px;background:var(--mustard-pale);border-radius:var(--r-sm);padding:8px 12px}
  /* Discussion */
  .chat-h{display:flex;justify-content:space-between;align-items:center;gap:8px}
  .msgs{list-style:none;display:grid;gap:8px;max-height:320px;overflow:auto;margin:10px 0;padding-inline-end:4px}
  .msgs li{background:var(--cream);border-radius:var(--r-sm);padding:8px 12px;font-size:.93rem}
  .msgs li.mine{background:var(--daub)}
  .msgs b{font-size:.8rem;display:block;color:var(--ink-soft)}
  .msgs em{font-style:normal;font-size:.72rem;background:var(--mustard-pale);color:var(--ink);border-radius:999px;padding:0 6px;margin-inline-start:4px}
  .chat-f{display:flex;gap:8px}.chat-f input{flex:1;min-width:0}
  .pill{font-size:.75rem;background:var(--sand);color:var(--muted);border-radius:999px;padding:2px 10px}
  .toast{position:fixed;inset-inline:16px;bottom:16px;max-width:520px;margin:0 auto;background:var(--forest-deep);color:var(--paper);border-radius:var(--r-sm);padding:12px 16px;
    font-size:.92rem;box-shadow:0 10px 30px rgba(0,0,0,.25);z-index:9}
  @media (prefers-reduced-motion:reduce){.timer i{transition:none}}
</style>
</head>
<body>
<header><div class="wrap">
  <a class="brand" href="./<?= $lang === 'fr' ? '' : '?lang=' . $lang ?>"><img src="<?= h(asset_url('art/symbole-fond-fonce.svg')) ?>" alt="" width="40" height="40"><?= h($t['brand']) ?></a>
  <nav class="langs" aria-label="Langue / اللغة / Language">
    <?php foreach (['fr' => 'FR', 'ar' => 'ع', 'en' => 'EN'] as $l => $lab): ?>
    <a href="?<?= $view['kind'] === 'circle' ? 'cercle' : 'c' ?>=<?= h(rawurlencode((string) ($view['code'] ?? ($code ?: $ccode)))) ?>&amp;lang=<?= $l ?>" hreflang="<?= $l ?>"<?= $l === $lang ? ' aria-current="true"' : '' ?>><?= $lab ?></a>
    <?php endforeach ?>
  </nav>
</div><div class="hills" aria-hidden="true"></div></header>

<main class="wrap">
<?php if ($view['kind'] === 'game'): $ph = $phase($view['status']); ?>
  <section class="card" id="hero">
    <span class="chip<?= $ph === 'LIVE' || $ph === 'LOBBY' ? ' live' : ($ph === 'FINISHED' ? ' done' : ($ph === 'CANCELLED' ? ' off' : '')) ?>" id="chip"><?= h(tr($t, 'st_' . $ph)) ?></span>
    <h1 dir="auto"><?= h($view['private'] ? tr($t, 'invite_t', ['name' => $host]) : $view['title']) ?></h1>
    <p class="muted"><?= h(tr($t, 'by', ['name' => $host])) ?></p>
    <?php if ($view['private']): ?>
    <p class="note"><?= h($t['private']) ?></p>
    <?php else: ?>
    <?php if ($view['quick']): ?>
    <p style="margin-top:10px"><?= h($t['q_pitch']) ?></p>
    <?php else: ?>
    <p style="margin-top:10px"><?= h(tr($t, 'pitch', ['name' => $host])) ?></p>
    <div class="meta">
      <span><?= h($t['starts']) ?> : <time id="startsAt" datetime="<?= gmdate('c', intdiv($view['starts_at'], 1000)) ?>"><?= gmdate('Y-m-d H:i', intdiv($view['starts_at'], 1000)) ?> UTC</time></span>
      <span id="playersN"><?= h(tr($t, 'players', ['n' => $view['players'], 'max' => $view['max']])) ?></span>
      <span><?= h(tr($t, 'rounds', ['n' => $view['rounds'], 'p' => $view['places']])) ?></span>
    </div>
    <?php endif ?>
    <?php endif ?>
  </section>
  <section class="card" id="live" hidden aria-live="polite"></section>
  <section class="card" id="chat" hidden>
    <div class="chat-h"><h2><?= h($t['chat_t']) ?></h2><span class="pill"><?= h($t['voice_soon']) ?></span></div>
    <ol class="msgs" id="msgs"></ol>
    <form class="chat-f" id="chatForm" hidden>
      <input id="chatIn" maxlength="300" autocomplete="off" dir="auto" placeholder="<?= h($t['chat_ph']) ?>" aria-label="<?= h($t['chat_ph']) ?>">
      <button class="btn" type="submit"><?= h($t['chat_send']) ?></button>
    </form>
    <p class="small muted" id="chatNote"></p>
  </section>
<?php elseif ($view['kind'] === 'circle'): ?>
  <section class="card" id="hero">
    <span class="chip<?= $view['archived'] ? ' off' : '' ?>"><?= h($t['circle_t']) ?></span>
    <h1 dir="auto"><?= h($view['name']) ?></h1>
    <?php if ($view['owner'] !== ''): ?><p class="muted"><?= h(tr($t, 'circle_by', ['name' => $view['owner']])) ?></p><?php endif ?>
    <p style="margin-top:10px"><?= h($t['circle_pitch']) ?></p>
    <div class="meta"><span><?= h(tr($t, 'members_n', ['n' => $view['members']])) ?></span></div>
    <?php if ($view['archived']): ?><p class="note"><?= h($t['circle_archived']) ?></p><?php endif ?>
  </section>
<?php else: ?>
  <section class="card">
    <h1><?= h($t['nf_t']) ?></h1>
    <p class="muted"><?= h($t['nf']) ?></p>
  </section>
<?php endif ?>
<?php if ($view['kind'] !== 'none'): ?>
  <section class="card" id="gate">
    <noscript><p class="note"><?= h($t['noscript']) ?></p></noscript>
  </section>
<?php endif ?>
  <section class="card">
    <div class="row" style="margin-top:0">
      <a class="btn gold" id="openApp" href="<?= h(APP_STORE) ?>"><?= h($view['kind'] === 'none' ? $t['get_app'] : $t['open_app']) ?></a>
    </div>
    <?php if ($view['kind'] === 'game'): ?><p class="small muted" style="margin-top:10px"><?= h($t['app_note']) ?></p><?php endif ?>
  </section>
</main>

<script>
"use strict";
/* Participation dans le navigateur : mêmes actions et mêmes règles serveur que l'application. */
const B = <?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const T = B.t, V = B.view, L = B.lang;
const $ = s => document.querySelector(s);
const esc = s => String(s == null ? "" : s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
// « Samira B. » en fin de phrase : un seul point.
const tr = (k, v) => String(T[k] || k).replace(/\{(\w+)\}/g, (_, n) => (v && v[n] != null ? v[n] : "")).replace(/\.\.(?=\s|$)/g, ".");
const LOCALE = { fr: "fr-FR", ar: "ar-DZ", en: "en-GB" }[L] || "fr-FR";

// Sur Android : ouvrir le défi dans l'application si elle est installée, sinon Google Play.
if (/Android/i.test(navigator.userAgent) && V.kind !== "none") $("#openApp").href = B.intent;
const st0 = $("#startsAt");
if (st0) { try { st0.textContent = new Intl.DateTimeFormat(LOCALE, { dateStyle: "full", timeStyle: "short", numberingSystem: "latn" }).format(new Date(V.starts_at)); } catch (e) {} }

class ApiError extends Error { constructor(code, status) { super(code); this.code = code; this.status = status; } }
let csrf = null, user = null;
async function api(action, body, params) {
  const url = "api.php?action=" + action + (params ? "&" + new URLSearchParams(params) : "");
  const opt = { credentials: "same-origin", headers: {} };
  if (body !== undefined) {
    opt.method = "POST";
    opt.headers["Content-Type"] = "application/json";
    opt.headers["X-Requested-With"] = "impact";
    if (csrf) opt.headers["X-CSRF"] = csrf;
    opt.body = JSON.stringify(body);
  }
  let res, data;
  try { res = await fetch(url, opt); } catch (e) { throw new ApiError("network"); }
  try { data = await res.json(); } catch (e) { throw new ApiError("generic", res.status); }
  if (!res.ok || data.error) { const e = new ApiError(data.error || "generic", res.status); e.fields = data.fields || {}; throw e; }
  return data;
}
const errText = e => T["err_" + (e && e.code)] || T.err_generic;
let toastT = 0;
function toast(msg) {
  let n = $(".toast");
  if (!n) { n = document.createElement("div"); n.className = "toast"; n.setAttribute("role", "status"); document.body.append(n); }
  n.textContent = msg; n.hidden = false;
  clearTimeout(toastT); toastT = setTimeout(() => (n.hidden = true), 3500);
}
function avatar(p) {
  const name = (p && p.name) || "?";
  return `<span class="av" aria-hidden="true">${esc(name.trim().charAt(0).toUpperCase())}</span>`;
}

/* ------------------------------------------------------------ accès : compte, consentement */
const gate = $("#gate");
function backUrl() { return "./?retour=" + (V.kind === "circle" ? "cercle." : "c.") + encodeURIComponent(V.code) + "&lang=" + L; }
function showLogin() {
  gate.innerHTML = `<h2>${esc(T.login_t)}</h2><p class="muted">${esc(T.login)}</p>
    <div class="row"><a class="btn" href="${esc(backUrl())}">${esc(T.login_cta)}</a></div>`;
}
function showConsent(profile, then) {
  // Le navigateur affiche la date à la manière de la langue ; la valeur envoyée est toujours AAAA-MM-JJ.
  const dateField = profile.birth_date ? "" : `<label class="f">${esc(T.date)}
      <input type="date" name="d" required min="1900-01-01" max="${new Date().toISOString().slice(0, 10)}"></label>
    <p class="small muted">${esc(T.date_why)}</p>`;
  gate.innerHTML = `<h2>${esc(T.consent_t)}</h2>
    <ul class="consent"><li>${esc(T.consent_1)}</li><li>${esc(T.consent_2)}</li><li>${esc(T.consent_3)}</li><li>${esc(T.consent_4)}</li></ul>
    <form id="consentF">${dateField}<div class="row"><button class="btn" type="submit">${esc(T.consent_cta)}</button></div><p class="err" id="consentErr"></p></form>`;
  $("#consentF").addEventListener("submit", async e => {
    e.preventDefault();
    const btn = e.target.querySelector("button"), err = $("#consentErr");
    const body = { social_ok: true };
    if (!profile.birth_date) {
      const d = e.target.elements.d.value;
      if (!/^\d{4}-\d{2}-\d{2}$/.test(d)) { err.textContent = T.date_bad; return; }
      body.birth_date = d;
    }
    btn.disabled = true; err.textContent = "";
    try { await api("social_profile", body); then(); }
    catch (ex) {
      const f = (ex.fields || {}).birth_date;
      // Sous l'âge minimal, le serveur garde la date : pas de second essai, seulement l'explication.
      if (f === "age") { gate.innerHTML = `<p class="note">${esc(T.err_age)}</p>`; return; }
      err.textContent = ex.code === "invalid" ? T.date_bad : errText(ex);
      btn.disabled = false;
    }
  });
}
/** Compte connecté et profil social accepté (âge vérifié côté serveur) ; sinon, l'étape qui manque. */
async function ready(then) {
  try { const me = await api("me"); user = me.user; csrf = me.csrf; }
  catch (e) { gate.innerHTML = `<p class="err">${esc(errText(e))}</p>`; return; }
  if (!user) return showLogin();
  let sm;
  try { sm = await api("social_me"); } catch (e) { gate.innerHTML = `<p class="err">${esc(errText(e))}</p>`; return; }
  const p = sm.profile || {};
  if (p.band === "too_young") { gate.innerHTML = `<p class="note">${esc(T.err_age)}</p>`; return; }
  if (!p.social_ok || !p.birth_date) return showConsent(p, () => ready(then));
  then();
}

/* ------------------------------------------------------------ cercle : rejoindre */
function circleGate() {
  if (V.archived) { gate.hidden = true; return; }
  gate.innerHTML = `<div class="row" style="margin-top:0"><button class="btn" id="cJoin">${esc(T.circle_join)}</button></div><p class="err" id="cErr"></p>`;
  $("#cJoin").addEventListener("click", async e => {
    e.target.disabled = true;
    try {
      await api("circle_join", { code: V.code });
      gate.innerHTML = `<h2>${esc(T.circle_joined_t)}</h2><p class="muted">${esc(T.circle_joined)}</p>`;
    } catch (ex) { $("#cErr").textContent = errText(ex); e.target.disabled = false; }
  });
}

/* ------------------------------------------------------------ défi : rejoindre, puis suivre en direct */
const RUNNING = ["QUESTION_READING", "ANSWERING", "ANSWER_REVEAL", "INTERMISSION", "TIE_BREAKER"];
const ANSWERING = ["ANSWERING", "TIE_BREAKER"];
const OUT = ["eliminated", "spectator", "left"];
let S = null, skew = 0, lastMsg = 0, msgs = [], failures = 0, pollT = 0, pending = null, polling = false;
const srvNow = () => Date.now() + skew;

async function gameGate() {
  let card;
  try { card = (await api("play_get", undefined, { code: V.code })).game; }
  catch (e) { gate.innerHTML = `<p class="note">${esc(e.code === "not_found" ? T.gone : errText(e))}</p>`; return; }
  if (card.private) { gate.hidden = true; return; }
  if (card.kind === "quick") return quickGate();
  if (card.role !== "none" || ["FINISHED", "CANCELLED"].includes(card.status)) { V.id = card.id; return startLive(); }
  const late = !["SCHEDULED", "LOBBY"].includes(card.status) || card.players >= card.max_players;
  gate.innerHTML = `<div class="row" style="margin-top:0"><button class="btn" id="gJoin">${esc(late ? T.join_watch : T.join)}</button></div><p class="err" id="gErr"></p>`;
  $("#gJoin").addEventListener("click", async e => {
    e.target.disabled = true;
    try { const d = await api("play_join", { code: V.code }); V.id = d.state.id; take(d.state); startLive(); }
    catch (ex) { $("#gErr").textContent = errText(ex); e.target.disabled = false; }
  });
}
/* Défi rapide (2.3.0) : questions figées, réponses cachées jusqu'à l'envoi, une seule participation, classement. */
let quickT0 = 0;
const fill = (s, o) => s.replace(/\{(\w+)\}/g, (m, k) => (k in o ? o[k] : m));
async function quickGate() {
  let q;
  try { q = (await api("play_quick", undefined, { code: V.code })).quick; }
  catch (e) { gate.innerHTML = `<p class="note">${esc(e.code === "not_found" ? T.gone : errText(e))}</p>`; return; }
  quickRender(q);
}
function quickBoard(q) {
  if (!q.board || !q.board.length) return "";
  return `<h2>${esc(T.q_board)}</h2><ol class="msgs">${q.board.map(r => `<li><b>${r.rank}.</b> <span dir="auto">${esc(r.name)}</span> · ${r.good}/${r.total}</li>`).join("")}</ol>`;
}
function quickAnswers(q, mine) {
  return `<h2>${esc(T.q_answers)}</h2>` + q.questions.map((x, i) => `<p dir="auto"><b>${esc(x.prompt)}</b><br>${x.options.map((o, j) =>
    `<span dir="auto" style="${j === x.correct ? "font-weight:700;color:var(--forest-btn)" : (mine && mine[i] === j ? "text-decoration:line-through" : "")}">${esc(o)}</span>`).join(" · ")}</p>`).join("");
}
function quickRender(q) {
  if (q.is_host) { gate.innerHTML = `<p class="note">${esc(fill(T.q_host, { n: q.players }))}</p>${quickBoard(q)}${quickAnswers(q, null)}`; return; }
  if (q.me) {
    gate.innerHTML = `<h2>${esc(fill(T.q_score, { g: q.me.good, t: q.me.total }))}</h2><p class="muted">${esc(fill(T.q_rank, { r: q.me.rank, n: q.players }))}</p>
      <div class="row"><a class="btn" href="${esc(/Android/i.test(navigator.userAgent) ? B.intent : B.store)}">${esc(T.q_create)}</a></div>${quickBoard(q)}${quickAnswers(q, q.me.choices)}`;
    return;
  }
  if (q.status !== "QUICK") { gate.innerHTML = `<p class="note">${esc(T.gone)}</p>`; return; }
  quickT0 = Date.now();
  gate.innerHTML = `<form id="qF">${q.questions.map((x, i) => `<fieldset class="f"><legend dir="auto"><b>${i + 1}. ${esc(x.prompt)}</b></legend>${x.options.map((o, j) =>
    `<label><input type="radio" name="q${i}" value="${j}"> <span dir="auto">${esc(o)}</span></label>`).join("")}</fieldset>`).join("")}
    <div class="row"><button class="btn" type="submit">${esc(T.q_send)}</button></div><p class="small muted">${esc(T.q_once)}</p><p class="err" id="qErr"></p></form>`;
  $("#qF").addEventListener("submit", async ev => {
    ev.preventDefault();
    const choices = q.questions.map((x, i) => { const r = ev.target.querySelector(`input[name="q${i}"]:checked`); return r ? Number(r.value) : -1; });
    if (choices.includes(-1)) { $("#qErr").textContent = T.q_all; return; }
    const btn = ev.target.querySelector("button"); btn.disabled = true;
    try { quickRender((await api("play_quick_submit", { code: V.code, choices, ms: Date.now() - quickT0 })).quick); }
    catch (ex) { $("#qErr").textContent = errText(ex); btn.disabled = false; if (ex.code === "already") quickGate(); }
  });
}
function startLive() {
  gate.hidden = true;
  $("#live").hidden = false;
  if (!polling) { polling = true; poll(); }
  setInterval(tick, 250);
}
function take(s) {
  S = s;
  skew = s.now - Date.now();
  for (const m of (s.chat && s.chat.messages) || []) {
    if (m.id > lastMsg) { msgs.push(m); lastMsg = m.id; }
  }
  if (msgs.length > 120) msgs = msgs.slice(-120);
  if (pending && s.question && (s.question.ord !== pending.ord || s.question.my_choice != null)) pending = null;
}
function nextDelay() {
  if (failures > 0) return Math.min(8000, 1000 * 2 ** Math.min(failures - 1, 3));
  if (!S) return 1000;
  const until = S.phase_end - srvNow() + 150;
  if (RUNNING.includes(S.status)) return Math.max(250, Math.min(1000, until));
  if (S.status === "LOBBY") return Math.max(300, Math.min(2500, until));
  if (S.status === "SCHEDULED") return Math.max(500, Math.min(10000, until));
  return S.status === "FINISHED" ? 6000 : 15000;
}
async function poll() {
  clearTimeout(pollT);
  try {
    const d = await api("play_state", undefined, { id: V.id, after: lastMsg });
    failures = 0; take(d.state); render();
  } catch (e) {
    if (e.code === "not_found") { $("#live").innerHTML = `<p class="note">${esc(T.gone)}</p>`; return; }
    failures++; render();
  }
  if (S && S.status === "CANCELLED") return;
  pollT = setTimeout(poll, document.hidden ? Math.max(nextDelay(), 5000) : nextDelay());
}
document.addEventListener("visibilitychange", () => { if (!document.hidden && polling) poll(); });

function clock(ms) {
  const s = Math.max(0, Math.ceil(ms / 1000));
  const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
  if (d) return tr("days", { d, h });
  const p = n => String(n).padStart(2, "0");
  return h ? `${h}:${p(m)}:${p(x)}` : `${m}:${p(x)}`;
}
function tick() {
  if (!S) return;
  const left = S.phase_end - srvNow();
  document.querySelectorAll("[data-left]").forEach(n => (n.textContent = clock(left)));
  const bar = $("#timerBar");
  if (bar) {
    const span = Math.max(1, S.phase_end - S.phase_start);
    bar.style.width = (Math.min(1, Math.max(0, (srvNow() - S.phase_start) / span)) * 100).toFixed(1) + "%";
    bar.parentNode.classList.toggle("hot", left < 3000);
  }
  const canStill = $(".opts[data-can]");
  if (canStill && left < -400) render();
}
function chipFor(st) {
  const ph = ["SCHEDULED", "LOBBY", "FINISHED", "CANCELLED"].includes(st) ? st : "LIVE";
  const c = $("#chip");
  if (c) { c.textContent = T["st_" + ph]; c.className = "chip" + (ph === "LIVE" || ph === "LOBBY" ? " live" : ph === "FINISHED" ? " done" : ph === "CANCELLED" ? " off" : ""); }
  const pn = $("#playersN");
  if (pn) pn.textContent = tr("players", { n: S.players, max: S.max_players });
}
function peopleList(list) {
  if (!list || !list.length) return `<p class="small muted">${esc(T.nobody_yet)}</p>`;
  const lab = { qualified: T.p_in, registered: "", eliminated: T.p_out, left: T.p_left, winner: T.p_winner, finalist: T.p_finalist };
  return `<ul class="people">${list.map(p => `<li class="${OUT.includes(p.status) ? "out" : ""}">${avatar(p)}<span dir="auto">${esc(p.name)}</span>${lab[p.status] ? `<small class="muted">· ${esc(lab[p.status])}</small>` : ""}</li>`).join("")}</ul>`;
}
function hostName() { return (S && S.host && S.host.name) || V.host || ""; }

function render() {
  if (!S) return;
  chipFor(S.status);
  const box = $("#live"), me = S.me || {}, st = S.status;
  const offline = failures > 0 ? `<p class="pill" style="display:inline-block;margin-bottom:8px">${esc(T.reconnecting)}</p>` : "";
  let html = "";
  if (st === "SCHEDULED" || st === "LOBBY") {
    html = `<p class="phase">${esc(st === "LOBBY" ? T.lobby_t : T.soon_t)}</p>
      <p class="count" data-left>${clock(S.phase_end - srvNow())}</p>
      <p class="muted small">${esc(st === "LOBBY" ? T.starts_in : T.lobby_in)}</p>
      ${me.role === "host" ? `<p class="note">${esc(T.me_host)}</p>` : me.role === "spectator" ? `<p class="note">${esc(T.spectator_late)}</p>` : ""}
      <h2 style="margin-top:16px">${esc(T.players_t)} · ${esc(tr("players", { n: S.players, max: S.max_players }))}</h2>${peopleList(S.list)}
      ${["registered", "spectator"].includes(me.role) ? `<div class="row"><button class="btn ghost" id="leave">${esc(T.leave)}</button></div>` : ""}`;
  } else if (RUNNING.includes(st)) {
    html = roundHtml();
  } else if (st === "FINISHED") {
    html = resultsHtml();
  } else if (st === "CANCELLED") {
    html = `<h2>${esc(T.cancelled_t)}</h2><p class="muted">${esc(S.outcome === "nobody" ? T.cancelled_nobody : T.cancelled_host)}</p>`;
  }
  box.innerHTML = offline + html;
  const lv = $("#leave");
  if (lv) lv.addEventListener("click", leave);
  box.querySelectorAll(".opt[data-i]").forEach(b => b.addEventListener("click", () => answer(+b.dataset.i)));
  tick();
  renderChat();
}
function roundHtml() {
  const q = S.question, me = S.me || {}, st = S.status;
  if (!q) return `<p class="muted">…</p>`;
  const title = q.tie ? T.tie_t : st === "INTERMISSION" ? tr("pause_t", { n: S.ord, max: S.rounds }) : tr("round_t", { n: S.ord, max: S.rounds });
  const judged = st === "ANSWER_REVEAL" || st === "INTERMISSION";
  const mine = pending ? pending.choice : q.my_choice;
  const can = ANSWERING.includes(st) && me.role === "qualified" && q.my_choice == null && !pending && srvNow() <= S.phase_end && q.options.length > 0;
  const total = q.stats ? q.stats.reduce((a, b) => a + b, 0) : 0;
  let sub = "";
  if (st === "QUESTION_READING") sub = `<p class="muted">${esc(tr("reading_note", { name: hostName() }))}</p>`;
  const opts = q.options.length ? `<div class="opts"${can ? " data-can" : ""} role="group">${q.options.map((o, i) => {
    const right = judged && q.correct === i, wrong = judged && mine === i && q.correct !== i;
    const cls = right ? " right" : wrong ? " wrong" : mine === i ? " mine" : "";
    const share = q.stats && total ? `<i class="share" style="width:${Math.round(q.stats[i] / total * 100)}%"></i>` : "";
    const tag = right ? T.opt_right : mine === i ? T.opt_mine : q.stats ? tr("votes", { n: q.stats[i] }) : "";
    return `<button class="opt${cls}" ${can ? `data-i="${i}"` : "disabled"} type="button">${share}<span dir="auto">${esc(o)}</span>${tag ? `<small class="muted">${esc(tag)}</small>` : ""}</button>`;
  }).join("")}</div>` : "";
  let foot = "";
  if (ANSWERING.includes(st)) {
    if (pending) foot = `<p class="small muted" style="margin-top:10px">${esc(T.sending)}</p>`;
    else if (q.my_choice != null) foot = `<p class="small muted" style="margin-top:10px">${esc(T.sent)}</p>`;
    else if (OUT.includes(me.role)) foot = `<p class="small muted" style="margin-top:10px">${esc(T.spectating)}</p>`;
    foot += `<p class="small muted">${esc(tr("answered_n", { n: S.counts.answered, max: S.counts.qualified }))}</p>`;
  }
  if (judged) {
    if (me.role === "qualified") foot = `<p class="verdict ok">${esc(T.still_in)}</p>`;
    else if (me.role === "eliminated" && me.out_ord === S.ord) foot = `<p class="verdict ko">${esc(T.out_gentle)}</p><p class="small muted">${esc(T.out_next)}</p>`;
    else if (OUT.includes(me.role)) foot = `<p class="small muted">${esc(T.spectating)}</p>`;
    foot += `<p class="small muted">${esc(tr("left_n", { n: S.counts.qualified }))}</p>`;
    if (st === "INTERMISSION") foot += `<p class="small" style="margin-top:6px">${esc(tr("next_in", { t: "" }))}<b data-left></b></p>`;
  }
  const label = st === "QUESTION_READING" ? T.reading : ANSWERING.includes(st) ? T.answering : T.reveal;
  return `<p class="phase">${esc(title)}</p>
    <div class="timer"><i id="timerBar"></i></div>
    <p class="small muted">${esc(label)} · <span data-left></span></p>
    <p class="prompt" dir="auto">${esc(q.prompt)}</p>${sub}${opts}${foot}`;
}
function resultsHtml() {
  const r = S.results || { winners: [] }, me = S.me || {};
  const won = me.role === "winner";
  const head = won ? `<p class="trophy" aria-hidden="true">🏆</p><h2>${esc(T.won_t)}</h2><p class="muted">${esc(tr("won_sub", { name: hostName() }))}</p>`
    : `<h2>${esc(T.over_t)}</h2><p class="muted">${esc(r.outcome === "nobody" ? tr("nobody_won", { name: hostName() }) : tr("thanks", { name: hostName() }))}</p>`;
  const list = r.winners && r.winners.length ? `<h2 style="margin-top:14px">${esc(T.winners)}</h2><ul class="winners">${r.winners.map(w =>
    `<li>${avatar(w)}<span dir="auto"><b>${esc(w.name)}</b><br><small class="muted">${esc(tr("good_n", { n: w.good }))}</small></span></li>`).join("")}</ul>` : "";
  return head + list + `<div class="note"><b>${esc(T.your_turn_t)}</b><br>${esc(T.your_turn)}</div>`;
}
async function answer(i) {
  if (!S || !S.question || pending) return;
  pending = { ord: S.question.ord, choice: i };
  render();
  try {
    const d = await api("play_answer", { id: V.id, ord: pending.ord, choice: i });
    if (S.question) S.question.my_choice = d.choice;
  } catch (e) { toast(errText(e)); }
  pending = null;
  poll();
}
async function leave() {
  if (!confirm(T.leave_q)) return;
  try { await api("play_leave", { id: V.id }); location.reload(); } catch (e) { toast(errText(e)); }
}

/* ------------------------------------------------------------ discussion (droits décidés par le serveur) */
function renderChat() {
  const box = $("#chat"), c = S.chat || { text: "off" };
  box.hidden = false;
  const ol = $("#msgs");
  const atEnd = ol.scrollHeight - ol.scrollTop - ol.clientHeight < 40;
  ol.innerHTML = msgs.length ? msgs.map(m => `<li class="${m.mine ? "mine" : ""}"><b dir="auto">${esc(m.from ? m.from.name : "")}${m.host ? `<em>${esc(T.host)}</em>` : ""}</b><span dir="auto">${esc(m.body)}</span></li>`).join("")
    : `<li class="muted small">${esc(T.chat_empty)}</li>`;
  if (atEnd) ol.scrollTop = ol.scrollHeight;
  const form = $("#chatForm");
  form.hidden = c.text !== "on";
  $("#chatNote").textContent = c.text === "on" ? "" : c.text === "read" ? T.chat_read_only : ANSWERING.includes(S.status) ? T.chat_closed_answer : T.chat_off;
}
const chatForm = $("#chatForm");
if (chatForm) chatForm.addEventListener("submit", async e => {
  e.preventDefault();
  const inp = $("#chatIn"), body = inp.value.trim();
  if (!body || !V.id) return;
  inp.disabled = true;
  try { const d = await api("play_chat", { id: V.id, body, after: lastMsg }); inp.value = ""; take(d.state); render(); }
  catch (ex) { toast(errText(ex)); }
  inp.disabled = false; inp.focus();
});

if (V.kind === "game") ready(gameGate);
else if (V.kind === "circle") { if (V.archived) gate.hidden = true; else ready(circleGate); }
</script>
</body>
</html>
