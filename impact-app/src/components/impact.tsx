/** Composants propres au défi : réponses, univers, barres de répartition, anneau du résultat, logo. */
import * as Haptics from 'expo-haptics';
import { Platform, Pressable, StyleSheet, View } from 'react-native';
import Svg, { Circle } from 'react-native-svg';

import { LANGS, LANG_NAMES, LANG_SHORT } from '@/lib/i18n';
import { useApp } from '@/lib/store';
import { C, CAT_STYLE, R, VALS, type Cat, type Val } from '@/lib/theme';

import { Icon, Row, Txt } from './ui';

export function haptic(v?: Val) {
  if (Platform.OS === 'web') return;
  if (v === 1) Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success).catch(() => {});
  else Haptics.impactAsync(v === -1 ? Haptics.ImpactFeedbackStyle.Medium : Haptics.ImpactFeedbackStyle.Light).catch(() => {});
}

/** Les trois réponses : négatif, aucun, positif (dans cet ordre, comme sur le site). */
export function AnswerButtons({ value, onPick, compact }: { value?: Val; onPick: (v: Val) => void; compact?: boolean }) {
  const { t } = useApp();
  return (
    <Row gap={compact ? 6 : 10} style={{ alignItems: 'stretch' }}>
      {VALS.map((x) => {
        const on = value === x.v;
        return (
          <Pressable
            key={x.v}
            testID={'ans-' + x.key}
            accessibilityRole="button"
            accessibilityState={{ selected: on }}
            accessibilityLabel={t('ans.' + x.key)}
            onPress={() => {
              haptic(x.v);
              onPick(x.v);
            }}
            style={({ pressed }) => [
              st.ans,
              compact && st.ansCompact,
              { borderColor: on ? x.color : C.paper200, backgroundColor: on ? x.color : pressed ? x.bg : '#fff' },
            ]}>
            <View style={[st.ansIc, compact && { width: 30, height: 30 }, { backgroundColor: on ? 'rgba(255,255,255,.22)' : x.bg }]}>
              <Icon name={x.icon} size={compact ? 17 : 22} color={on ? '#fff' : x.dark} />
            </View>
            <Txt w="bold" size={compact ? 12 : 14} color={on ? '#fff' : C.ink} center numberOfLines={2}>
              {t(compact ? 'ans.' + x.key + '.s' : 'ans.' + x.key)}
            </Txt>
          </Pressable>
        );
      })}
    </Row>
  );
}

export function CatChip({ cat }: { cat: Cat | 'all' }) {
  const { t } = useApp();
  const c = CAT_STYLE[cat];
  return (
    <View style={[st.chip, { backgroundColor: c.bg }]}>
      <Icon name={c.icon} size={13} color={c.color} />
      <Txt w="bold" size={12} color={c.color}>
        {t('cat.' + cat)}
      </Txt>
    </View>
  );
}

/** Barre positif · aucun · négatif, avec les pourcentages écrits dedans quand il y a la place. */
export function Spectrum({ pos, none, neg, height = 14, labels }: { pos: number; none: number; neg: number; height?: number; labels?: boolean }) {
  const { pct } = useApp();
  const n = pos + none + neg;
  const parts: [string, number][] = [
    [C.pos, pos],
    [C.none, none],
    [C.neg, neg],
  ];
  return (
    <View style={[st.spec, { height }]}>
      {n === 0 ? <View style={{ flex: 1, backgroundColor: C.paper100 }} /> : null}
      {parts.map(([color, v], i) =>
        v > 0 ? (
          <View key={i} style={{ flexGrow: v, flexBasis: 0, backgroundColor: color, alignItems: 'center', justifyContent: 'center' }}>
            {labels && v / n >= 0.12 ? (
              <Txt w="bold" size={11} color="#fff" lh={14}>
                {pct((v / n) * 100)}
              </Txt>
            ) : null}
          </View>
        ) : null,
      )}
    </View>
  );
}

/** Anneau du résultat : la part de chaque réponse, le pourcentage positif au centre. */
export function Donut({ pos, none, neg, size = 168 }: { pos: number; none: number; neg: number; size?: number }) {
  const { pct } = useApp();
  const n = pos + none + neg;
  const r = 52;
  const Cf = 2 * Math.PI * r;
  let off = 0;
  const arcs = (
    [
      [C.pos, pos],
      [C.none, none],
      [C.neg, neg],
    ] as [string, number][]
  ).map(([color, v]) => {
    const len = n ? (v / n) * Cf : 0;
    const a = { color, len, off };
    off += len;
    return a;
  });
  return (
    <View style={{ width: size, height: size, alignItems: 'center', justifyContent: 'center' }}>
      <Svg width={size} height={size} viewBox="0 0 120 120" style={{ position: 'absolute', transform: [{ rotate: '-90deg' }] }}>
        <Circle cx={60} cy={60} r={r} stroke={C.paper100} strokeWidth={14} fill="none" />
        {arcs.map((a, i) =>
          a.len > 0 ? (
            <Circle key={i} cx={60} cy={60} r={r} stroke={a.color} strokeWidth={14} fill="none" strokeDasharray={`${a.len} ${Cf}`} strokeDashoffset={-a.off} />
          ) : null,
        )}
      </Svg>
      <Txt w="display" size={34} lh={40}>
        {n ? pct((pos / n) * 100) : '—'}
      </Txt>
    </View>
  );
}

/** Les trois cercles du logo Défi Impact. */
export function BrandMark({ size = 36 }: { size?: number }) {
  return (
    <Svg width={size} height={size} viewBox="0 0 40 40">
      <Circle cx={20} cy={20} r={18.5} fill="none" stroke={C.pos} strokeWidth={1.5} opacity={0.35} />
      <Circle cx={20} cy={20} r={12.5} fill="none" stroke={C.pos} strokeWidth={1.5} opacity={0.65} />
      <Circle cx={12.5} cy={20} r={3.2} fill={C.neg} />
      <Circle cx={20} cy={20} r={3.2} fill={C.none} />
      <Circle cx={27.5} cy={20} r={3.2} fill={C.pos} />
    </Svg>
  );
}

export function LangSwitch({ dark }: { dark?: boolean }) {
  const { lang, setLang, t } = useApp();
  return (
    <Row gap={4} style={[st.langs, dark && { backgroundColor: 'rgba(255,255,255,.08)', borderColor: 'rgba(255,255,255,.14)' }]}>
      {LANGS.map((l) => {
        const on = l === lang;
        return (
          <Pressable
            key={l}
            testID={'lang-' + l}
            accessibilityRole="button"
            accessibilityLabel={t('app.lang') + ' : ' + LANG_NAMES[l]}
            accessibilityState={{ selected: on }}
            onPress={() => setLang(l)}
            style={[st.lang, on && { backgroundColor: dark ? '#fff' : C.ink }]}>
            <Txt w="bold" size={13} lh={16} color={on ? (dark ? C.ink : '#fff') : dark ? '#fff' : C.ink} center>
              {LANG_SHORT[l]}
            </Txt>
          </Pressable>
        );
      })}
    </Row>
  );
}

/** Anneau de progression (« Reprendre le défi »). */
export function Ring({ p, size = 44, color = C.pos }: { p: number; size?: number; color?: string }) {
  const r = 18;
  const Cf = 2 * Math.PI * r;
  return (
    <Svg width={size} height={size} viewBox="0 0 44 44" style={{ transform: [{ rotate: '-90deg' }] }}>
      <Circle cx={22} cy={22} r={r} stroke="rgba(255,255,255,.18)" strokeWidth={5} fill="none" />
      <Circle cx={22} cy={22} r={r} stroke={color} strokeWidth={5} fill="none" strokeLinecap="round" strokeDasharray={`${Math.max(0.01, p) * Cf} ${Cf}`} />
    </Svg>
  );
}

const st = StyleSheet.create({
  ans: {
    flex: 1,
    minHeight: 96,
    borderRadius: R.md,
    borderWidth: 2,
    paddingVertical: 12,
    paddingHorizontal: 6,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  ansCompact: { minHeight: 70, paddingVertical: 8, gap: 4, borderRadius: 14 },
  ansIc: { width: 40, height: 40, borderRadius: 20, alignItems: 'center', justifyContent: 'center' },
  chip: { flexDirection: 'row', alignItems: 'center', gap: 5, paddingHorizontal: 10, paddingVertical: 4, borderRadius: R.pill, alignSelf: 'flex-start' },
  spec: { flexDirection: 'row', borderRadius: R.pill, overflow: 'hidden', width: '100%' },
  langs: { padding: 3, borderRadius: R.pill, borderWidth: 1, borderColor: C.paper200, backgroundColor: '#fff' },
  lang: { minWidth: 36, height: 30, borderRadius: R.pill, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 6 },
});
