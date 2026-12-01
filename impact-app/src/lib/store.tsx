/**
 * État de l'application, comme sur le site : les réponses vivent d'abord sur le téléphone
 * (le défi marche sans compte et hors ligne), puis partent au serveur par petits lots.
 * Avec un compte, tout est rattaché au compte et retrouvé sur le site et les autres appareils.
 */
import * as Crypto from 'expo-crypto';
import { getCalendars, getLocales } from 'expo-localization';
import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { AppState, Platform } from 'react-native';

import FALLBACK_Q from '@/data/questions.json';

import {
  api,
  ApiError,
  fetchQuestions,
  setAuth,
  setOnExpired,
  type AnswerMap,
  type Question,
  type SignedIn,
  type Stats,
  type Story,
  type User,
} from './api';
import { deviceLang, fmtNumber, translate, translatePlural, type Lang } from './i18n';
import { getPushToken, type PushResult } from './push';
import { readJSON, readSession, writeJSON, writeSession } from './storage';
import { CATS, KEY, type Cat, type Val } from './theme';
import { toast } from './toast';

type Pair = [number, number];
export type Persisted = {
  lang: Lang | null;
  device: string;
  answers: AnswerMap;
  /** réponses pas encore envoyées (null = réponse effacée) */
  pending: Record<string, Pair | null>;
  /** tout effacer au prochain envoi (« Recommencer » hors ligne) */
  resetPending: boolean;
  /** mes récits, par question */
  stories: Record<string, Story>;
  /** mes « j'aime » (1) et « je n'aime pas » (-1), par récit */
  react: Record<string, number>;
  reported: Record<string, 1>;
  drafts: Record<string, { exp: string; imp: string }>;
  user: User | null;
  nudged: number;
  /** notifications : activées sur ce téléphone, jeton Expo, réglages, proposition déjà faite */
  push: PushPrefs;
};
export type PushPrefs = { on: boolean; token: string | null; daily: boolean; activity: boolean; asked: boolean };
const PUSH_DEFAULT: PushPrefs = { on: false, token: null, daily: true, activity: true, asked: false };

const STATE_KEY = 'impact.state.v1';
const Q_KEY = 'impact.questions.v1';
const STATS_KEY = 'impact.stats.v1';

const dayNumber = () => Math.floor(Date.now() / 864e5);
const newDevice = () => Array.from(Crypto.getRandomBytes(16), (b) => b.toString(16).padStart(2, '0')).join('');
const fresh = (device = newDevice()): Persisted => ({
  lang: null,
  device,
  answers: {},
  pending: {},
  resetPending: false,
  stories: {},
  react: {},
  reported: {},
  drafts: {},
  user: null,
  nudged: 0,
  push: PUSH_DEFAULT,
});

const timeZone = () => {
  try {
    return getCalendars()[0]?.timeZone || '';
  } catch {
    return '';
  }
};

/** Ordre « Tout » du site : une question de chaque univers à tour de rôle. */
function interleave(qs: Question[]): Question[] {
  const by = CATS.map((c) => qs.filter((q) => q.cat === c));
  const out: Question[] = [];
  const max = Math.max(0, ...by.map((b) => b.length));
  for (let i = 0; i < max; i++) by.forEach((b) => b[i] && out.push(b[i]));
  return out;
}

export type Counts = { neg: number; none: number; pos: number; n: number; total: number };

function useAppState() {
  const [ready, setReady] = useState(false);
  const [S, setS] = useState<Persisted>(() => fresh('0'.repeat(32)));
  const ref = useRef(S);
  const [questions, setQuestions] = useState<Question[]>(FALLBACK_Q as Question[]);
  const [stats, setStats] = useState<Stats | null>(null);
  const statsAt = useRef(0);
  const [online, setOnline] = useState<boolean | null>(null);
  const [unread, setUnread] = useState(0);
  const flushTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const flushing = useRef(false);

  /** Modifie l'état (copie), le garde sur le téléphone et rafraîchit l'écran. */
  const update = useCallback((f: (s: Persisted) => Persisted | void) => {
    const next = { ...ref.current };
    const r = f(next);
    ref.current = r || next;
    setS(ref.current);
    writeJSON(STATE_KEY, ref.current);
  }, []);

  /* ------------------------------------------------------------ langue et textes */
  const lang: Lang = S.lang || 'fr';
  const rtl = lang === 'ar';
  const t = useCallback((k: string, vars?: Record<string, string | number>) => translate(lang, k, vars), [lang]);
  const tn = useCallback((k: string, n: number, vars?: Record<string, string | number>) => translatePlural(lang, k, n, vars), [lang]);
  const fmt = useCallback((n: number) => fmtNumber(lang, n), [lang]);
  const pct = useCallback((x: number) => fmtNumber(lang, Math.round(x)) + (lang === 'fr' ? ' %' : '%'), [lang]);
  const setLang = useCallback(
    (l: Lang) => {
      update((s) => {
        s.lang = l;
      });
      if (ref.current.user) api('prefs', { body: { lang: l } }).catch(() => {});
    },
    [update],
  );

  /* ------------------------------------------------------------------- questions */
  const QBY = useMemo(() => Object.fromEntries(questions.map((q) => [q.id, q])) as Record<number, Question>, [questions]);
  const INTER = useMemo(() => interleave(questions), [questions]);
  const qt = useCallback((q?: Question) => (q ? q[lang] || q.fr || q.en || q.ar || '' : ''), [lang]);
  const seqFor = useCallback((cat: Cat | 'all') => (cat === 'all' ? INTER : questions.filter((q) => q.cat === cat)), [INTER, questions]);
  const ans = useCallback((id: number): Val | undefined => {
    const a = S.answers[id];
    return a ? (a[0] as Val) : undefined;
  }, [S.answers]);
  const counts = useCallback(
    (cat?: Cat | 'all'): Counts => {
      const c: Counts = { neg: 0, none: 0, pos: 0, n: 0, total: 0 };
      for (const q of questions) {
        if (cat && cat !== 'all' && q.cat !== cat) continue;
        c.total++;
        const a = S.answers[q.id];
        if (!a) continue;
        c[KEY[a[0] as Val]]++;
        c.n++;
      }
      return c;
    },
    [questions, S.answers],
  );
  /** Question du jour : la même que sur le site, le même jour (le jour est relu au retour dans l'application). */
  const [day, setDay] = useState(dayNumber);
  const todayQ = INTER.length ? INTER[day % INTER.length] : undefined;

  /* ------------------------------------------------------------------- envoi */
  const flush = useCallback(async () => {
    const s = ref.current;
    if (flushing.current || (!Object.keys(s.pending).length && !s.resetPending)) return;
    flushing.current = true;
    const set = { ...s.pending };
    const reset = s.resetPending;
    try {
      await api('answers', { body: { device: s.device, set, tz: timeZone(), ...(reset ? { reset: 1 } : {}) } });
      setOnline(true);
      update((n) => {
        const p = { ...n.pending };
        // On ne retire que ce qui est parti tel quel (une réponse a pu changer pendant l'envoi).
        for (const [k, v] of Object.entries(set)) if (JSON.stringify(p[k]) === JSON.stringify(v)) delete p[k];
        n.pending = p;
        if (reset) n.resetPending = false;
      });
    } catch (e) {
      if (e instanceof ApiError && (e.code === 'network' || e.code === 'offline')) setOnline(false);
    } finally {
      flushing.current = false;
    }
  }, [update]);

  const scheduleFlush = useCallback(() => {
    if (flushTimer.current) clearTimeout(flushTimer.current);
    flushTimer.current = setTimeout(flush, 700);
  }, [flush]);

  const setAnswer = useCallback(
    (id: number, v: Val) => {
      const pair: Pair = [v, Date.now()];
      update((s) => {
        s.answers = { ...s.answers, [id]: pair };
        s.pending = { ...s.pending, [id]: pair };
      });
      scheduleFlush();
    },
    [update, scheduleFlush],
  );

  const resetAnswers = useCallback(() => {
    update((s) => {
      s.answers = {};
      s.pending = {};
      s.resetPending = true;
    });
    flush();
  }, [update, flush]);

  /* ----------------------------------------------------------- compteurs publics */
  const refreshStats = useCallback(async (force = false) => {
    if (!force && Date.now() - statsAt.current < 60000) return;
    try {
      const d = await api<Stats & { ok: boolean }>('stats');
      statsAt.current = Date.now();
      setStats(d);
      setOnline(true);
      writeJSON(STATS_KEY, d);
    } catch (e) {
      if (e instanceof ApiError && e.code === 'network') setOnline(false);
    }
  }, []);
  const qStat = useCallback(
    (id: number) => {
      const c = stats?.q?.[id] || [0, 0, 0, 0];
      return { neg: c[0], none: c[1], pos: c[2], n: c[0] + c[1] + c[2], stories: c[3] };
    },
    [stats],
  );

  /* ------------------------------------------------------------------ comptes */
  const signedOut = useCallback(
    (expired: boolean) => {
      setAuth({ token: null, csrf: null });
      writeSession(null);
      setUnread(0);
      // Comme sur le site : les réponses du compte ne restent pas sur l'appareil après déconnexion.
      // Les réglages de notification restent ceux du téléphone (le jeton est alors détaché du compte).
      update((s) => ({ ...fresh(), lang: s.lang, push: s.push }));
      if (expired) toast(translate(ref.current.lang || 'fr', 'err.auth'), 'info');
    },
    [update],
  );

  /** État renvoyé par le serveur après connexion ou synchronisation. */
  const applyServer = useCallback(
    (d: Partial<SignedIn>) => {
      update((s) => {
        if (d.user) s.user = d.user;
        if (d.answers) {
          const next: AnswerMap = { ...d.answers };
          for (const [k, v] of Object.entries(s.pending)) {
            if (v) next[k] = v;
            else delete next[k];
          }
          s.answers = next;
        }
        if (d.stories) s.stories = Object.fromEntries(d.stories.map((st) => [String(st.qid), st]));
        if (d.reactions) s.react = { ...d.reactions };
      });
      if (typeof d.unread === 'number') setUnread(d.unread);
    },
    [update],
  );

  const signedIn = useCallback(
    async (d: SignedIn) => {
      if (!d.token) throw new ApiError('generic');
      setAuth({ token: d.token, csrf: d.csrf });
      await writeSession({ token: d.token, csrf: d.csrf });
      applyServer(d);
      setOnline(true);
    },
    [applyServer],
  );

  const signup = useCallback(
    async (f: { name: string; email: string; password: string; opt_daily: boolean; opt_digest: boolean }) => {
      await flush(); // les réponses déjà données rejoignent le nouveau compte
      const d = await api<SignedIn>('signup', { body: { ...f, lang: ref.current.lang || 'fr', device: ref.current.device, stories: [] } });
      await signedIn(d);
      return d;
    },
    [flush, signedIn],
  );
  const login = useCallback(
    async (f: { email: string; password: string }) => {
      await flush();
      const d = await api<SignedIn>('login', { body: { ...f, device: ref.current.device, stories: [] } });
      await signedIn(d);
      return d;
    },
    [flush, signedIn],
  );
  const logout = useCallback(async () => {
    await flush();
    try {
      await api('logout', { body: {} });
    } catch {
      // déconnecté localement quoi qu'il arrive
    }
    signedOut(false);
  }, [flush, signedOut]);
  const deleteAccount = useCallback(
    async (password: string) => {
      const u = ref.current.user;
      await api('delete_account', { body: u && !u.has_pass ? { confirm: 1 } : { password } });
      signedOut(false);
    },
    [signedOut],
  );
  const savePrefs = useCallback(
    async (p: Partial<Pick<User, 'name' | 'opt_daily' | 'opt_digest' | 'opt_msg' | 'opt_tips' | 'opt_pro'>>) => {
      const d = await api<{ user: User }>('prefs', { body: p });
      update((s) => {
        s.user = d.user;
      });
    },
    [update],
  );
  const pull = useCallback(async () => {
    if (!ref.current.user) return;
    try {
      applyServer(await api<SignedIn>('pull'));
      setOnline(true);
    } catch (e) {
      if (e instanceof ApiError && e.code === 'network') setOnline(false);
    }
  }, [applyServer]);

  /* ------------------------------------------------------------------- récits */
  const saveStory = useCallback(
    async (f: { qid: number; exp: string; imp: string; author: string; anon: boolean; public: boolean }) => {
      const d = await api<{ story: Story }>('story_save', { body: { ...f, lang: ref.current.lang || 'fr' } });
      update((s) => {
        s.stories = { ...s.stories, [f.qid]: d.story };
        const dr = { ...s.drafts };
        delete dr[f.qid];
        s.drafts = dr;
      });
      return d.story;
    },
    [update],
  );
  const deleteStory = useCallback(
    async (st: Story) => {
      await api('story_delete', { body: { id: st.id } });
      update((s) => {
        const n = { ...s.stories };
        delete n[st.qid];
        s.stories = n;
      });
    },
    [update],
  );
  const setDraft = useCallback(
    (qid: number, d: { exp: string; imp: string } | null) =>
      update((s) => {
        const n = { ...s.drafts };
        if (d && (d.exp || d.imp)) n[qid] = d;
        else delete n[qid];
        s.drafts = n;
      }),
    [update],
  );
  /** « J'aime » / « Je n'aime pas » : renvoie les nouveaux compteurs. */
  const react = useCallback(
    async (st: Story, v: -1 | 0 | 1) => {
      const before = ref.current.react[st.id] || 0;
      update((s) => {
        const r = { ...s.react };
        if (v) r[st.id] = v;
        else delete r[st.id];
        s.react = r;
      });
      try {
        return await api<{ likes: number; dislikes: number; v: number }>('react', { body: { id: st.id, v, device: ref.current.device } });
      } catch (e) {
        update((s) => {
          const r = { ...s.react };
          if (before) r[st.id] = before;
          else delete r[st.id];
          s.react = r;
        });
        throw e;
      }
    },
    [update],
  );
  const report = useCallback(
    (id: number) => {
      update((s) => {
        s.reported = { ...s.reported, [id]: 1 };
      });
      api('report', { body: { id } }).catch(() => {});
    },
    [update],
  );
  const nudgeSeen = useCallback((n: number) => update((s) => void (s.nudged = n)), [update]);

  /* ----------------------------------------------------------- notifications */
  /** Active les notifications (demande l'autorisation au téléphone). */
  const enablePush = useCallback(async (): Promise<PushResult> => {
    const r = await getPushToken(true);
    update((s) => {
      s.push = { ...s.push, asked: true, ...('token' in r ? { on: true, token: r.token } : {}) };
    });
    return r;
  }, [update]);
  const disablePush = useCallback(() => {
    const tok = ref.current.push.token;
    if (tok) api('push_unregister', { body: { token: tok } }).catch(() => {});
    update((s) => {
      s.push = { ...s.push, on: false, token: null, asked: true };
    });
  }, [update]);
  const setPushPrefs = useCallback(
    (p: Partial<Pick<PushPrefs, 'daily' | 'activity' | 'asked'>>) =>
      update((s) => {
        s.push = { ...s.push, ...p };
      }),
    [update],
  );

  /* --------------------------------------------------------------- démarrage */
  const appStart = useRef(0);
  useEffect(() => {
    let alive = true;
    (async () => {
      const saved = await readJSON<Persisted>(STATE_KEY);
      const base = fresh();
      const s: Persisted = saved && /^[a-f0-9]{32}$/.test(saved.device || '') ? { ...base, ...saved } : base;
      if (!s.lang) s.lang = deviceLang(getLocales()[0]?.languageCode);
      ref.current = s;
      setS(s);
      writeJSON(STATE_KEY, s);
      const cachedQ = await readJSON<{ v: number; items: Question[] }>(Q_KEY);
      if (cachedQ?.items?.length) setQuestions(cachedQ.items);
      const cachedStats = await readJSON<Stats>(STATS_KEY);
      if (cachedStats) setStats(cachedStats);
      const session = await readSession();
      setAuth(session ? { token: session.token, csrf: session.csrf } : { token: null, csrf: null });
      if (!alive) return;
      setReady(true);

      // Puis, en arrière-plan : questions à jour, session, réponses en attente, compteurs.
      fetchQuestions(cachedQ?.v ?? null)
        .then((d) => {
          if (d) {
            setQuestions(d.items);
            writeJSON(Q_KEY, d);
          }
        })
        .catch(() => {});
      try {
        const me = await api<{ user: User | null; csrf: string | null; unread: number }>('me');
        setOnline(true);
        if (session && !me.user) signedOut(true);
        else if (me.user) {
          if (me.csrf) setAuth({ token: session!.token, csrf: me.csrf });
          applyServer({ user: me.user, unread: me.unread });
          pull();
        }
      } catch (e) {
        if (e instanceof ApiError && (e.code === 'network' || e.code === 'offline')) setOnline(false);
      }
      flush();
      refreshStats(true);
      appStart.current = Date.now();
      api('track', { body: { device: ref.current.device, ev: [['pv', 'app']] } }).catch(() => {});
    })();
    return () => {
      alive = false;
    };
  }, [applyServer, flush, pull, refreshStats, signedOut]);

  useEffect(() => {
    setOnExpired(() => signedOut(true));
    return () => setOnExpired(null);
  }, [signedOut]);

  /* Premier plan / arrière-plan : envoi des réponses, compteurs, présence (« en ligne » dans l'admin). */
  useEffect(() => {
    if (!ready) return;
    let lastBg = 0;
    const ping = () => api('ping', { body: { device: ref.current.device, view: 'app' } }).catch(() => {});
    let timer: ReturnType<typeof setInterval> | null = setInterval(ping, 45000);
    ping();
    const sub = AppState.addEventListener('change', (st) => {
      if (st === 'active') {
        setDay(dayNumber());
        flush();
        refreshStats();
        pull();
        ping();
        if (!timer) timer = setInterval(ping, 45000);
        // Une nouvelle ouverture de l'application (après 30 minutes ailleurs) compte dans les statistiques.
        if (lastBg && Date.now() - lastBg > 30 * 60000) {
          api('track', { body: { device: ref.current.device, ev: [['pv', 'app']] } }).catch(() => {});
        }
      } else {
        lastBg = Date.now();
        flush();
        if (timer) clearInterval(timer);
        timer = null;
      }
    });
    return () => {
      sub.remove();
      if (timer) clearInterval(timer);
    };
  }, [ready, flush, refreshStats, pull]);

  /* Notifications : le jeton suit le compte (connexion, déconnexion), la langue et les réglages. */
  const userKey = S.user ? S.user.email : '';
  useEffect(() => {
    if (!ready || !S.push.on) return;
    let alive = true;
    (async () => {
      // Le jeton peut changer (réinstallation, restauration) : relu sans redemander l'autorisation.
      const r = await getPushToken(false);
      if (!alive) return;
      if (!('token' in r)) {
        if (r.error === 'denied') update((s) => void (s.push = { ...s.push, on: false, token: null }));
        return;
      }
      if (r.token !== ref.current.push.token) update((s) => void (s.push = { ...s.push, token: r.token }));
      const p = ref.current.push;
      api('push_register', {
        body: { token: r.token, device: ref.current.device, platform: Platform.OS, lang, daily: p.daily, activity: p.activity },
      }).catch(() => {});
    })();
    return () => {
      alive = false;
    };
  }, [ready, S.push.on, S.push.daily, S.push.activity, lang, userKey, update]);

  return {
    ready,
    S,
    lang,
    rtl,
    t,
    tn,
    fmt,
    pct,
    setLang,
    questions,
    QBY,
    INTER,
    qt,
    seqFor,
    ans,
    counts,
    todayQ,
    stats,
    qStat,
    refreshStats,
    online,
    unread,
    setAnswer,
    resetAnswers,
    flush,
    signup,
    login,
    logout,
    deleteAccount,
    savePrefs,
    pull,
    saveStory,
    deleteStory,
    setDraft,
    react,
    report,
    nudgeSeen,
    enablePush,
    disablePush,
    setPushPrefs,
  };
}

export type App = ReturnType<typeof useAppState>;
const Ctx = createContext<App | null>(null);

export function AppProvider({ children }: { children: ReactNode }) {
  const value = useAppState();
  return <Ctx.Provider value={value}>{children}</Ctx.Provider>;
}

export function useApp(): App {
  const v = useContext(Ctx);
  if (!v) throw new Error('useApp hors de <AppProvider>');
  return v;
}

/** Message d'erreur traduit pour un code de l'API. */
export function errText(t: App['t'], e: unknown): string {
  const code = e instanceof ApiError ? e.code : 'generic';
  const msg = t('err.' + code);
  return msg === 'err.' + code ? t('err.generic') : msg;
}
