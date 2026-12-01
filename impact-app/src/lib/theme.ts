/** Couleurs et polices du site dehini.com/impact, reprises telles quelles. */
export const C = {
  ink: '#0b1020',
  ink2: '#141a2e',
  ink3: '#20283f',
  ink4: '#2d3756',
  inkSoft: '#4b5470',
  paper: '#ffffff',
  paper50: '#f7f7f9',
  paper100: '#f0f1f4',
  paper200: '#e3e5ea',
  muted: '#6b7185',
  muted2: '#9aa3b5',
  neg: '#ff5d5d',
  neg600: '#d93b3b',
  neg50: '#fff1f1',
  none: '#8b93a7',
  none600: '#5f677c',
  none50: '#f2f4f8',
  pos: '#17b26a',
  pos600: '#07854b',
  pos50: '#eafaf2',
  pos100: '#c6f1db',
  perso: '#7c5cff',
  perso50: '#f2efff',
  social: '#2f5bff',
  social50: '#eef2ff',
  pro: '#e8860c',
  pro50: '#fff5e6',
  cobalt: '#2f5bff',
  sun: '#ffc53d',
} as const;

export type Val = -1 | 0 | 1;
export type ValKey = 'neg' | 'none' | 'pos';
export const KEY: Record<Val, ValKey> = { [-1]: 'neg', 0: 'none', 1: 'pos' } as Record<Val, ValKey>;

/** Les trois réponses : couleur, fond clair et icône (Feather). */
export const VALS: { v: Val; key: ValKey; color: string; dark: string; bg: string; icon: 'frown' | 'meh' | 'smile' }[] = [
  { v: -1, key: 'neg', color: C.neg, dark: C.neg600, bg: C.neg50, icon: 'frown' },
  { v: 0, key: 'none', color: C.none, dark: C.none600, bg: C.none50, icon: 'meh' },
  { v: 1, key: 'pos', color: C.pos, dark: C.pos600, bg: C.pos50, icon: 'smile' },
];
export const valInfo = (v: Val) => VALS[v + 1];

export type Cat = 'perso' | 'social' | 'pro';
export const CATS: Cat[] = ['perso', 'social', 'pro'];
export const CAT_STYLE: Record<Cat | 'all', { color: string; bg: string; icon: 'heart' | 'users' | 'briefcase' | 'star' }> = {
  all: { color: C.ink, bg: C.paper100, icon: 'star' },
  perso: { color: C.perso, bg: C.perso50, icon: 'heart' },
  social: { color: C.social, bg: C.social50, icon: 'users' },
  pro: { color: C.pro, bg: C.pro50, icon: 'briefcase' },
};

/** Polices chargées dans app/_layout.tsx. L'arabe utilise Readex Pro partout, comme sur le site. */
export const F = {
  display: 'BricolageGrotesque_800ExtraBold',
  displaySemi: 'BricolageGrotesque_600SemiBold',
  body: 'DMSans_400Regular',
  medium: 'DMSans_500Medium',
  bold: 'DMSans_700Bold',
  ar: 'ReadexPro_400Regular',
  arMedium: 'ReadexPro_500Medium',
  arBold: 'ReadexPro_700Bold',
} as const;

export const R = { sm: 10, md: 16, lg: 22, xl: 30, pill: 999 } as const;

export const shadow = {
  shadowColor: C.ink,
  shadowOpacity: 0.12,
  shadowRadius: 18,
  shadowOffset: { width: 0, height: 8 },
  elevation: 3,
} as const;
