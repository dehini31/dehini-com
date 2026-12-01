/**
 * Textes de l'application en français, arabe et anglais.
 * - site-strings.json : les textes du site, repris tels quels (npm run sync) ;
 * - APP : les quelques textes propres à l'application.
 * Les textes peuvent contenir <b>…</b> et <em>…</em>, rendus par le composant <Rich>.
 */
import SITE from '@/data/site-strings.json';

export type Lang = 'fr' | 'ar' | 'en';
export const LANGS: Lang[] = ['fr', 'ar', 'en'];
export const LANG_SHORT: Record<Lang, string> = { fr: 'FR', ar: 'ع', en: 'EN' };
export const LANG_NAMES: Record<Lang, string> = { fr: 'Français', ar: 'العربية', en: 'English' };

type Row = [string, string, string];

const APP: Record<string, Row> = {
  'tab.home': ['Accueil', 'الرئيسية', 'Home'],
  'tab.quiz': ['Défi', 'التحدي', 'Challenge'],
  'tab.results': ['Résultat', 'نتيجتي', 'Result'],
  'tab.wall': ['Le mur', 'الجدار', 'Wall'],
  'tab.account': ['Compte', 'حسابي', 'Account'],
  'app.loading': ['Chargement…', 'جارٍ التحميل…', 'Loading…'],
  'app.offline': ['Hors ligne : vos réponses sont gardées sur le téléphone et partiront au retour du réseau.', 'غير متصل: إجاباتك محفوظة على الهاتف وستُرسل عند عودة الشبكة.', "Offline: your answers are kept on this phone and will be sent once you're back online."],
  'app.retry': ['Réessayer', 'أعد المحاولة', 'Try again'],
  'app.back': ['Retour', 'رجوع', 'Back'],
  'app.close': ['Fermer', 'إغلاق', 'Close'],
  'app.pos.now': ['Raconter maintenant', 'احكِه الآن', 'Tell it now'],
  'app.others': ["Voir ce que d'autres en ont tiré", 'شاهد ما استخلصه الآخرون', 'See what others drew from it'],
  'app.write': ['Raconter mon impact', 'احكِ أثري', 'Tell my impact'],
  'app.world.title': ['Impact mondial', 'الأثر العالمي', 'World impact'],
  'app.world.see': ["Voir l'impact mondial", 'شاهد الأثر العالمي', 'See the world impact'],
  'app.latest': ['Derniers impacts partagés', 'آخر الآثار المشارَكة', 'Latest shared impacts'],
  'app.seeWall': ['Voir tout le mur', 'شاهد الجدار كاملاً', 'See the whole wall'],
  'app.website': ['Sur le site', 'على الموقع', 'On the website'],
  'app.site.pro': ['Espace pro : créer et gérer ma page', 'مساحة المحترفين: إنشاء صفحتي وإدارتها', 'Pro space: create and manage my page'],
  'app.site.msg': ['Mes messages privés', 'رسائلي الخاصة', 'My private messages'],
  'app.site.allq': ['Toutes les questions', 'كل الأسئلة', 'All questions'],
  'app.lang': ['Langue', 'اللغة', 'Language'],
  'app.myStories': ['Mes récits', 'قصصي', 'My stories'],
  'app.noStories': ["Vous n'avez pas encore raconté d'impact positif. Répondez « positif » à une question, puis racontez-le.", 'لم تحكِ أي أثر إيجابي بعد. أجب «إيجابي» عن سؤال ثم احكِه.', "You haven't told a positive impact yet. Answer “positive” to a question, then tell it."],
  'app.signedOut': ["Créez un compte pour sauvegarder vos réponses sur tous vos appareils et partager vos expériences.", 'أنشئ حساباً لحفظ إجاباتك على كل أجهزتك ومشاركة تجاربك.', 'Create an account to save your answers on all your devices and share your experiences.'],
  'app.answered': ['{n} réponses', '{n} إجابة', '{n} answers'],
  'app.version': ['Version {v}', 'الإصدار {v}', 'Version {v}'],
  'app.done.home': ["Retour à l'accueil", 'العودة إلى الرئيسية', 'Back to home'],
  'app.countries.none': ['Les pays apparaîtront dès les premières réponses.', 'ستظهر البلدان مع أولى الإجابات.', 'Countries will appear with the first answers.'],
  'app.stories.count': ['{n} récits', '{n} قصة', '{n} stories'],
  'app.question': ['Question', 'سؤال', 'Question'],
  'app.distribution': ['Ce que les participants ont répondu', 'بماذا أجاب المشاركون', 'What participants answered'],
  'app.story.forQ': ['Votre expérience pour cette question', 'تجربتك في هذا السؤال', 'Your experience for this question'],
  'app.story.posOnly': ["On raconte un impact positif : répondez d'abord « Impact positif » à cette question.", 'نحكي أثراً إيجابياً: أجب أولاً «أثر إيجابي» عن هذا السؤال.', 'We share positive impacts: first answer “Positive impact” to this question.'],
  'app.exp': ["L'expérience", 'التجربة', 'The experience'],
  'app.pass.confirm': ['Mot de passe pour confirmer', 'كلمة المرور للتأكيد', 'Password to confirm'],
  'app.google.note': ['Compte créé avec Google : dans l\'application, connectez-vous avec un mot de passe. Utilisez « Mot de passe oublié ? » pour en choisir un.', 'حساب أُنشئ عبر Google: في التطبيق، سجّل الدخول بكلمة مرور. استعمل «نسيت كلمة المرور؟» لاختيار واحدة.', 'Account created with Google: in the app, sign in with a password. Use “Forgot password?” to choose one.'],
  'app.restart.done': ['Vos réponses ont été effacées.', 'تم مسح إجاباتك.', 'Your answers have been cleared.'],
  'nt.title': ['Notifications', 'الإشعارات', 'Notifications'],
  'nt.p': ["Recevez la question du jour, et soyez prévenu d'un message, d'un j'aime ou d'une nouvelle expérience positive qui vous concerne.", 'استلم سؤال اليوم، وكن على علم برسالة أو إعجاب أو تجربة إيجابية جديدة تخصّك.', 'Get the question of the day, and be told about a message, a like or a new positive experience that concerns you.'],
  'nt.on': ['Activer les notifications', 'تفعيل الإشعارات', 'Turn on notifications'],
  'nt.off': ['Désactiver les notifications', 'إيقاف الإشعارات', 'Turn off notifications'],
  'nt.daily': ['La question du jour', 'سؤال اليوم', 'The question of the day'],
  'nt.activity': ["Messages, j'aime et nouvelles expériences positives", 'الرسائل والإعجابات والتجارب الإيجابية الجديدة', 'Messages, likes and new positive experiences'],
  'nt.ok': ['Notifications activées.', 'تم تفعيل الإشعارات.', 'Notifications are on.'],
  'nt.denied': ['Notifications refusées sur ce téléphone : autorisez-les dans ses réglages.', 'الإشعارات مرفوضة على هذا الهاتف: اسمح بها من إعداداته.', 'Notifications are blocked on this phone: allow them in its settings.'],
  'nt.settings': ['Ouvrir les réglages', 'افتح الإعدادات', 'Open settings'],
  'nt.unavailable': ["Les notifications marchent dans l'application installée (APK ou store), pas dans l'aperçu Expo Go sur Android.", 'تعمل الإشعارات في التطبيق المثبّت (APK أو المتجر)، وليس في معاينة Expo Go على أندرويد.', 'Notifications work in the installed app (APK or store), not in the Expo Go preview on Android.'],
  'nt.unsupported': ['Les notifications ne sont disponibles que sur un téléphone.', 'الإشعارات متاحة على الهاتف فقط.', 'Notifications are only available on a phone.'],
  'nt.ask.t': ['Recevoir la question du jour ?', 'هل تريد استلام سؤال اليوم؟', 'Get the question of the day?'],
  'nt.ask.p': ["Une notification par jour, et une alerte quand quelqu'un vous écrit ou aime votre récit. Vous réglez tout dans Compte.", 'إشعار واحد في اليوم، وتنبيه عندما يكتب لك أحدهم أو يُعجَب بقصتك. يمكنك ضبط كل شيء من «حسابي».', 'One notification a day, and an alert when someone writes to you or likes your story. You set it all in Account.'],
  'nt.later': ['Plus tard', 'لاحقاً', 'Later'],
  'nt.token': ['Identifiant de ce téléphone (pour un test)', 'معرّف هذا الهاتف (للاختبار)', "This phone's ID (for testing)"],
};

const DICT: Record<string, string[]> = { ...(SITE as Record<string, string[]>), ...APP };
DICT['err.use_google'] = APP['app.google.note'];

const idx = (l: Lang) => LANGS.indexOf(l);

/** Espaces insécables de la typographie française (« : ? ! ; » %). */
const frTypo = (s: string) => s.replace(/ ([:?!;»%])/g, ' $1').replace(/« /g, '« ');

export function translate(lang: Lang, key: string, vars?: Record<string, string | number>): string {
  const row = DICT[key];
  let s = row ? row[idx(lang)] ?? row[0] : key;
  if (vars) for (const [a, b] of Object.entries(vars)) s = s.split('{' + a + '}').join(String(b));
  return lang === 'fr' ? frTypo(s) : s;
}

/** Règles du pluriel (l'arabe en a six), sans dépendre d'Intl.PluralRules. */
export function pluralCat(lang: Lang, n: number): 'zero' | 'one' | 'two' | 'few' | 'many' | 'other' {
  if (lang === 'fr') return n === 0 || n === 1 ? 'one' : 'other';
  if (lang === 'en') return n === 1 ? 'one' : 'other';
  if (n === 0) return 'zero';
  if (n === 1) return 'one';
  if (n === 2) return 'two';
  const m = n % 100;
  if (m >= 3 && m <= 10) return 'few';
  if (m >= 11 && m <= 99) return 'many';
  return 'other';
}

export function fmtNumber(lang: Lang, n: number): string {
  try {
    return new Intl.NumberFormat(lang === 'ar' ? 'ar-DZ' : lang).format(n);
  } catch {
    return String(n);
  }
}

export function translatePlural(lang: Lang, key: string, n: number, vars?: Record<string, string | number>): string {
  const c = pluralCat(lang, n);
  const k = DICT[key + '.' + c] ? key + '.' + c : key;
  return translate(lang, k, { n: fmtNumber(lang, n), ...vars });
}

export const hasKey = (key: string) => key in DICT;

/** Langue du téléphone si elle est proposée, sinon le français. */
export function deviceLang(code: string | null | undefined): Lang {
  const c = (code || '').slice(0, 2).toLowerCase();
  return (LANGS as string[]).includes(c) ? (c as Lang) : 'fr';
}

/** Nom d'un pays : Intl.DisplayNames quand le téléphone le permet, sinon une petite table. */
const COUNTRY: Record<string, Row> = {
  DZ: ['Algérie', 'الجزائر', 'Algeria'], MA: ['Maroc', 'المغرب', 'Morocco'], TN: ['Tunisie', 'تونس', 'Tunisia'],
  LY: ['Libye', 'ليبيا', 'Libya'], EG: ['Égypte', 'مصر', 'Egypt'], MR: ['Mauritanie', 'موريتانيا', 'Mauritania'],
  FR: ['France', 'فرنسا', 'France'], BE: ['Belgique', 'بلجيكا', 'Belgium'], CH: ['Suisse', 'سويسرا', 'Switzerland'],
  CA: ['Canada', 'كندا', 'Canada'], US: ['États-Unis', 'الولايات المتحدة', 'United States'], GB: ['Royaume-Uni', 'المملكة المتحدة', 'United Kingdom'],
  DE: ['Allemagne', 'ألمانيا', 'Germany'], ES: ['Espagne', 'إسبانيا', 'Spain'], IT: ['Italie', 'إيطاليا', 'Italy'],
  NL: ['Pays-Bas', 'هولندا', 'Netherlands'], TR: ['Turquie', 'تركيا', 'Turkey'], SA: ['Arabie saoudite', 'السعودية', 'Saudi Arabia'],
  AE: ['Émirats arabes unis', 'الإمارات', 'United Arab Emirates'], QA: ['Qatar', 'قطر', 'Qatar'], JO: ['Jordanie', 'الأردن', 'Jordan'],
  LB: ['Liban', 'لبنان', 'Lebanon'], SN: ['Sénégal', 'السنغال', 'Senegal'], CI: ["Côte d'Ivoire", 'ساحل العاج', "Côte d'Ivoire"],
};
export function countryName(lang: Lang, cc: string): string {
  try {
    const DN = (Intl as unknown as { DisplayNames?: new (l: string[], o: { type: string }) => { of(c: string): string | undefined } }).DisplayNames;
    if (DN) {
      const n = new DN([lang], { type: 'region' }).of(cc);
      if (n && n !== cc) return n;
    }
  } catch {
    // table ci-dessous
  }
  const row = COUNTRY[cc];
  return row ? row[idx(lang)] : cc;
}
export const flag = (cc: string) => cc.replace(/./g, (ch) => String.fromCodePoint(127397 + ch.charCodeAt(0)));
