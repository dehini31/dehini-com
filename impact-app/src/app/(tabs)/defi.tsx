import { useLocalSearchParams, useRouter } from 'expo-router';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Animated, PanResponder, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { AnswerButtons, CatChip, haptic } from '@/components/impact';
import { OfflineBanner } from '@/components/layout';
import { Btn, Card, Icon, Pill, Rich, Row, Txt } from '@/components/ui';
import { useApp } from '@/lib/store';
import { C, CATS, CAT_STYLE, KEY, R, type Cat, type Val } from '@/lib/theme';

type Filter = Cat | 'all';
const FILTERS: Filter[] = ['all', ...CATS];

export default function Defi() {
  const app = useApp();
  const { t, fmt, qt, seqFor, ans, stats, S, rtl } = app;
  const router = useRouter();
  const insets = useSafeAreaInsets();
  const params = useLocalSearchParams<{ cat?: string }>();
  const [cat, setCat] = useState<Filter>('all');
  const seq = useMemo(() => seqFor(cat), [seqFor, cat]);
  const firstOpen = (list = seq) => list.findIndex((q) => ans(q.id) === undefined);
  const [i, setI] = useState(() => firstOpen());
  const [last, setLast] = useState<{ id: number; v: Val } | null>(null);
  const [nudge, setNudge] = useState(0);

  const choose = (c: Filter) => {
    const list = seqFor(c);
    setCat(c);
    setI(list.findIndex((q) => ans(q.id) === undefined));
    setLast(null);
  };
  // Ouvert depuis un univers (?cat=perso) : on se place sur sa première question sans réponse.
  const [fromParam, setFromParam] = useState<string | undefined>(undefined);
  if (params.cat !== fromParam) {
    setFromParam(params.cat);
    const c = params.cat as Filter | undefined;
    if (c && FILTERS.includes(c) && c !== cat) choose(c);
  }

  const done = i < 0 || i >= seq.length;
  const q = done ? undefined : seq[i];
  const answered = seq.filter((x) => ans(x.id) !== undefined).length;

  /* --------------------------------------------------------------- carte qui glisse */
  const [pos] = useState(() => new Animated.ValueXY());
  const [fade] = useState(() => new Animated.Value(1));
  const busy = useRef(false);
  // Dernières versions des fonctions, pour le geste (créé une seule fois).
  const latest = useRef<{ answer: (v: Val) => void; rtl: boolean }>({ answer: () => {}, rtl: false });

  const enter = () => {
    pos.setValue({ x: 0, y: 24 });
    fade.setValue(0);
    Animated.parallel([
      Animated.spring(pos, { toValue: { x: 0, y: 0 }, useNativeDriver: true, friction: 8 }),
      Animated.timing(fade, { toValue: 1, duration: 200, useNativeDriver: true }),
    ]).start();
  };
  const leave = (dx: number, dy: number, then: () => void) => {
    busy.current = true;
    Animated.parallel([
      Animated.timing(pos, { toValue: { x: dx, y: dy }, duration: 220, useNativeDriver: true }),
      Animated.timing(fade, { toValue: 0, duration: 220, useNativeDriver: true }),
    ]).start(() => {
      busy.current = false;
      then();
      enter();
    });
  };

  const nextIndex = (from: number) => (from + 1 < seq.length ? from + 1 : -1);
  const answer = (v: Val) => {
    if (!q || busy.current) return;
    app.setAnswer(q.id, v);
    setLast({ id: q.id, v });
    const n = Object.keys(S.answers).length + (S.answers[q.id] ? 0 : 1);
    const step = [10, 50, 200].find((x) => n >= x && S.nudged < x);
    if (!S.user && step) {
      app.nudgeSeen(step);
      setNudge(n);
    }
    const dir = rtl ? -1 : 1;
    leave(v === 0 ? 0 : v * dir * 420, v === 0 ? -360 : 0, () => setI((cur) => nextIndex(cur)));
  };
  const skip = () => {
    if (!q || busy.current) return;
    setLast(null);
    leave(0, 300, () => setI((cur) => nextIndex(cur)));
  };
  const prev = () => {
    if (busy.current || i <= 0) return;
    setLast(null);
    setI(i - 1);
    enter();
  };
  useEffect(() => {
    latest.current = { answer, rtl };
  });

  // Les gestionnaires lisent la ref au moment du geste, jamais pendant l'affichage.
  // eslint-disable-next-line react-hooks/refs
  const [pan] = useState(() =>
    PanResponder.create({
      onMoveShouldSetPanResponder: (_e, g) => Math.abs(g.dx) > 8 || Math.abs(g.dy) > 8,
      onPanResponderMove: (_e, g) => pos.setValue({ x: g.dx, y: Math.min(g.dy, 40) }),
      onPanResponderRelease: (_e, g) => {
        const far = Math.abs(g.dx) > 110 || g.dy < -110;
        if (far) {
          // droite = positif, gauche = négatif (inversé en arabe), vers le haut = aucun impact
          let v: Val = 0;
          if (Math.abs(g.dx) > Math.abs(g.dy)) v = (g.dx > 0) !== latest.current.rtl ? 1 : -1;
          haptic(v);
          latest.current.answer(v);
        } else Animated.spring(pos, { toValue: { x: 0, y: 0 }, useNativeDriver: true }).start();
      },
    }),
  );

  const rotate = pos.x.interpolate({ inputRange: [-300, 0, 300], outputRange: ['-12deg', '0deg', '12deg'] });
  const stampPos = pos.x.interpolate({ inputRange: rtl ? [-120, -20] : [20, 120], outputRange: rtl ? [1, 0] : [0, 1], extrapolate: 'clamp' });
  const stampNeg = pos.x.interpolate({ inputRange: rtl ? [20, 120] : [-120, -20], outputRange: rtl ? [0, 1] : [1, 0], extrapolate: 'clamp' });
  const stampNone = pos.y.interpolate({ inputRange: [-120, -20], outputRange: [1, 0], extrapolate: 'clamp' });

  const lastStat = last && stats?.q[last.id];
  const lastTotal = lastStat ? lastStat[0] + lastStat[1] + lastStat[2] : 0;
  const c = { pos: 0, none: 0, neg: 0 };
  for (const x of seq) {
    const a = ans(x.id);
    if (a !== undefined) c[KEY[a]]++;
  }
  const skipped = seq.length - answered;

  return (
    <View style={{ flex: 1, backgroundColor: C.paper50 }}>
      <View style={[d.top, { paddingTop: insets.top + 10 }]}>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingHorizontal: 16 }}>
          {FILTERS.map((f) => (
            <Pill key={f} label={t('cat.' + f)} icon={CAT_STYLE[f].icon} color={CAT_STYLE[f].color} on={cat === f} onPress={() => choose(f)} />
          ))}
        </ScrollView>
        <View style={{ paddingHorizontal: 16, gap: 8 }}>
          <Row style={{ justifyContent: 'space-between' }}>
            <Rich size={14} color={C.inkSoft} text={t('qz.of', { i: fmt(done ? seq.length : i + 1), n: fmt(seq.length) })} />
            <Txt size={13} color={C.muted}>
              {t('cat.progress', { a: fmt(answered), n: fmt(seq.length) })}
            </Txt>
          </Row>
          <View style={d.track}>
            {(['pos', 'none', 'neg'] as const).map((k) => (
              <View key={k} style={{ width: `${(c[k] / Math.max(1, seq.length)) * 100}%`, backgroundColor: C[k] }} />
            ))}
          </View>
        </View>
      </View>

      <ScrollView contentContainerStyle={{ padding: 16, gap: 14, paddingBottom: 28 }} keyboardShouldPersistTaps="handled">
        <OfflineBanner />
        {q ? (
          <>
            <Animated.View
              {...pan.panHandlers}
              style={[d.card, { opacity: fade, transform: [{ translateX: pos.x }, { translateY: pos.y }, { rotate }] }]}
              testID="quiz-card">
              <Row style={{ justifyContent: 'space-between' }}>
                <CatChip cat={q.cat} />
                <Txt size={13} color={C.muted2}>
                  #{q.id}
                </Txt>
              </Row>
              <Txt w="display" size={26} lh={34} testID="quiz-question" style={{ marginVertical: 18 }}>
                {qt(q)}
              </Txt>
              <AnswerButtons value={ans(q.id)} onPick={answer} />
              <Animated.View pointerEvents="none" style={[d.stamp, { borderColor: C.pos, opacity: stampPos, transform: [{ rotate: '-12deg' }] }]}>
                <Txt w="display" size={20} color={C.pos}>
                  {t('ans.pos.s')}
                </Txt>
              </Animated.View>
              <Animated.View pointerEvents="none" style={[d.stamp, { borderColor: C.neg, opacity: stampNeg, transform: [{ rotate: '12deg' }] }]}>
                <Txt w="display" size={20} color={C.neg}>
                  {t('ans.neg.s')}
                </Txt>
              </Animated.View>
              <Animated.View pointerEvents="none" style={[d.stamp, { borderColor: C.none, opacity: stampNone }]}>
                <Txt w="display" size={20} color={C.none}>
                  {t('ans.none.s')}
                </Txt>
              </Animated.View>
            </Animated.View>

            <Row style={{ justifyContent: 'space-between' }}>
              <Btn small kind="ghost" icon="arrow-left" label={t('qz.prev')} onPress={prev} disabled={i <= 0} testID="quiz-prev" />
              <Btn small kind="line" label={t('qz.skip')} iconEnd="chevrons-right" onPress={skip} testID="quiz-skip" />
            </Row>
            <Txt size={12} color={C.muted} center>
              {t('qz.hint.swipe')}
            </Txt>
          </>
        ) : (
          <Card style={{ gap: 12, alignItems: 'center', paddingVertical: 28 }}>
            <View style={d.doneIc}>
              <Icon name="award" size={30} color={C.pos600} />
            </View>
            <Txt w="display" size={24} center>
              {t(skipped ? 'qz.end.t' : 'qz.done.t')}
            </Txt>
            <Txt size={15} color={C.inkSoft} center>
              {skipped ? t('qz.end.p', { n: fmt(skipped) }) : t('qz.done.p')}
            </Txt>
            <Btn label={t('qz.results')} kind="pos" iconEnd="arrow-right" onPress={() => router.push('/resultat')} style={{ alignSelf: 'stretch' }} />
            {skipped ? (
              <Btn label={t('qz.done.back')} kind="line" icon="rotate-ccw" onPress={() => choose(cat)} style={{ alignSelf: 'stretch' }} />
            ) : null}
            <Txt size={13} color={C.muted} center>
              {t('qz.done.other')}
            </Txt>
          </Card>
        )}

        {/* Après une réponse : ce qu'ont répondu les autres, et l'invitation à raconter un impact positif. */}
        {last ? (
          <View style={{ gap: 10 }}>
            <Rich
              size={14}
              color={C.inkSoft}
              center
              testID="quiz-last"
              text={lastTotal >= 5 && lastStat ? t('qz.same', { p: Math.round((lastStat[last.v + 1] / lastTotal) * 100), a: t('ans.' + KEY[last.v]) }) : t('qz.first')}
            />
            {last.v === 1 ? (
              <Card style={d.posCard}>
                <Row gap={10} style={{ alignItems: 'flex-start' }}>
                  <Icon name="sun" color={C.pos600} />
                  <Txt size={14} color={C.ink3} style={{ flex: 1 }}>
                    {t('qz.posToast')}
                  </Txt>
                </Row>
                <Btn small kind="pos" label={t('app.pos.now')} icon="edit-3" onPress={() => router.push({ pathname: '/story/[qid]', params: { qid: String(last.id) } })} />
              </Card>
            ) : null}
          </View>
        ) : null}

        {nudge ? (
          <Card style={{ gap: 10, borderColor: C.cobalt }}>
            <Txt size={14}>{t('qz.nudge', { n: fmt(nudge) })}</Txt>
            <Row>
              <Btn small kind="ink" label={t('au.signup')} onPress={() => router.push({ pathname: '/auth', params: { mode: 'signup' } })} style={{ flex: 1 }} />
              <Pressable onPress={() => setNudge(0)} accessibilityRole="button" accessibilityLabel={t('app.close')} style={{ padding: 8 }}>
                <Icon name="x" color={C.muted} />
              </Pressable>
            </Row>
          </Card>
        ) : null}
      </ScrollView>
    </View>
  );
}

const d = StyleSheet.create({
  top: { backgroundColor: '#fff', borderBottomWidth: 1, borderBottomColor: C.paper200, paddingBottom: 12, gap: 12 },
  track: { height: 6, borderRadius: R.pill, backgroundColor: C.paper100, flexDirection: 'row', overflow: 'hidden' },
  card: {
    backgroundColor: '#fff',
    borderRadius: 26,
    borderWidth: 1,
    borderColor: C.paper200,
    padding: 20,
    shadowColor: C.ink,
    shadowOpacity: 0.12,
    shadowRadius: 22,
    shadowOffset: { width: 0, height: 12 },
    elevation: 4,
  },
  stamp: { position: 'absolute', top: 54, alignSelf: 'center', borderWidth: 3, borderRadius: 12, paddingHorizontal: 14, paddingVertical: 4, backgroundColor: 'rgba(255,255,255,.92)' },
  doneIc: { width: 64, height: 64, borderRadius: 32, backgroundColor: C.pos50, alignItems: 'center', justifyContent: 'center' },
  posCard: { gap: 12, backgroundColor: C.pos50, borderColor: C.pos100 },
});
