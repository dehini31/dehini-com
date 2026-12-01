/**
 * Client de l'API du site (impact/api.php) : mêmes comptes, mêmes réponses, même mur.
 * L'application s'annonce avec X-Impact-App: 1 ; après connexion, la session voyage dans
 * l'en-tête X-Impact-Token (pas de cookie), et chaque écriture porte le jeton X-CSRF.
 */
import Constants from 'expo-constants';

import type { Cat } from './theme';

const extra = (Constants.expoConfig?.extra ?? {}) as { apiUrl?: string; siteUrl?: string };
/** EXPO_PUBLIC_API_URL permet de viser un serveur de test (voir README). */
export const API_URL: string = process.env.EXPO_PUBLIC_API_URL || extra.apiUrl || 'https://dehini.com/impact/api.php';
export const SITE_URL: string = API_URL.replace(/api\.php$/, '') || extra.siteUrl || 'https://dehini.com/impact/';

export type Question = { id: number; cat: Cat; fr: string; ar: string; en: string };
export type ProPublic = { id: number; slug: string; name: string; logo: string; verified: boolean; featured: boolean };
export type Story = {
  id: number;
  qid: number;
  author: string;
  exp: string;
  imp: string;
  lang: string;
  likes: number;
  dislikes: number;
  created: number;
  pro?: ProPublic;
  dm?: boolean;
  self?: boolean;
  status?: 'published' | 'pending' | 'private' | 'hidden';
};
export type User = {
  name: string;
  email: string;
  lang: string;
  verified: boolean;
  opt_daily: boolean;
  opt_digest: boolean;
  opt_msg: boolean;
  opt_tips: boolean;
  opt_pro: boolean;
  google: boolean;
  has_pass: boolean;
};
/** Réponses d'un compte : { qid: [valeur, horodatage ms] }. */
export type AnswerMap = Record<string, [number, number]>;
export type Stats = {
  participants: number;
  answers: number;
  stories: number;
  countries: number;
  /** [pays, participants, positif, aucun, négatif] */
  world: [string, number, number, number, number][];
  /** participants par tranche de 10 % d'impacts positifs */
  profiles: number[];
  /** par question : [négatif, aucun, positif, récits publiés] */
  q: Record<string, [number, number, number, number]>;
};
export type SignedIn = {
  user: User;
  csrf: string;
  token?: string;
  answers: AnswerMap;
  stories: Story[];
  reactions: Record<string, number>;
  unread: number;
  mailed?: boolean;
};

export class ApiError extends Error {
  code: string;
  status: number;
  constructor(code: string, status = 0) {
    super(code);
    this.code = code;
    this.status = status;
  }
}

type Auth = { token: string | null; csrf: string | null };
let auth: Auth = { token: null, csrf: null };
/** Appelé quand le serveur dit que la session n'est plus valable. */
let onExpired: (() => void) | null = null;

export function setAuth(a: Auth) {
  auth = a;
}
export function setOnExpired(f: (() => void) | null) {
  onExpired = f;
}

function headers(post: boolean, extraHeaders?: Record<string, string>): Record<string, string> {
  const h: Record<string, string> = { Accept: 'application/json', 'X-Impact-App': '1', ...extraHeaders };
  if (auth.token) h['X-Impact-Token'] = auth.token;
  if (post) {
    h['Content-Type'] = 'application/json';
    h['X-Requested-With'] = 'impact';
    if (auth.csrf) h['X-CSRF'] = auth.csrf;
  }
  return h;
}

async function request(url: string, init: RequestInit, timeoutMs = 15000): Promise<Response> {
  const ctl = new AbortController();
  const timer = setTimeout(() => ctl.abort(), timeoutMs);
  try {
    return await fetch(url, { ...init, credentials: 'omit', signal: ctl.signal });
  } catch {
    throw new ApiError('network');
  } finally {
    clearTimeout(timer);
  }
}

export async function api<T = Record<string, unknown>>(
  action: string,
  opts: { body?: unknown; params?: Record<string, string | number> } = {},
): Promise<T> {
  const qs = opts.params ? '&' + new URLSearchParams(Object.entries(opts.params).map(([k, v]) => [k, String(v)])).toString() : '';
  const post = opts.body !== undefined;
  const res = await request(API_URL + '?action=' + action + qs, {
    method: post ? 'POST' : 'GET',
    headers: headers(post),
    body: post ? JSON.stringify(opts.body) : undefined,
  });
  let data: Record<string, unknown>;
  try {
    data = await res.json();
  } catch {
    throw new ApiError('offline', res.status);
  }
  if (!res.ok || data.error) {
    const err = new ApiError(String(data.error || 'generic'), res.status);
    if (err.code === 'auth' && auth.token && onExpired) onExpired();
    throw err;
  }
  return data as T;
}

/** Questions actives, avec l'ETag du serveur : null si rien n'a changé depuis la version v. */
export async function fetchQuestions(v: number | null): Promise<{ v: number; items: Question[] } | null> {
  const res = await request(API_URL + '?action=questions', {
    method: 'GET',
    headers: headers(false, v ? { 'If-None-Match': '"q' + v + '"' } : undefined),
  });
  if (res.status === 304) return null;
  if (!res.ok) throw new ApiError('offline', res.status);
  const d = (await res.json()) as { v: number; items: Question[] };
  if (!Array.isArray(d.items) || !d.items.length) throw new ApiError('generic');
  return d;
}

/** Adresse complète d'un fichier du site (logos des pros : « uploads/pros/… »). */
export const siteFile = (path: string) => (/^https?:/.test(path) ? path : SITE_URL + path.replace(/^\//, ''));
