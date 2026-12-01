import { useRouter } from 'expo-router';
import { useEffect, useState } from 'react';
import { Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { AnswerButtons, BrandMark, CatChip, LangSwitch, Ring, Spectrum } from '@/components/impact';
import { OfflineBanner } from '@/components/layout';
import { PushPrompt } from '@/components/Notifications';
import { StoryCard } from '@/components/StoryCard';
import { Btn, Card, Icon, Rich, Row, SectionTitle, Txt } from '@/components/ui';
import { api, type Story } from '@/lib/api';
import { useApp } from '@/lib/store';
import { C, CATS, CAT_STYLE, R } from '@/lib/theme';

export default function Home() {
  const app = useApp();
  const { t, tn, fmt, pct, qt, todayQ, ans, counts, stats, questions, S } = app;
  const router = useRouter();
  const insets = useSafeAreaInsets();
  const [latest, setLatest] = useState<Story[]>([]);
  const all = counts();
  const q = todayQ;
  const v = q ? ans(q.id) : undefined;

  useEffect(() => {
    api<{ items: Story[] }>('feed', { params: { offset: 0, limit: 3 } })
      .then((d) => setLatest(d.items))
      .catch(() => {});
  }, [S.user]);

  const world = { pos: 0, none: 0, neg: 0, n: 0 };
  if (stats) for (const qq of questions) {
    const c = stats.q[qq.id];
    if (c) {
      world.neg += c[0];
      world.none += c[1];
      world.pos += c[2];
      world.n += c[0] + c[1] + c[2];
    }
  }
  const same = q && v !== undefined && stats?.q[q.id] ? stats.q[q.id] : null;
  const sameTotal = same ? same[0] + same[1] + same[2] : 0;

  return (
    <ScrollView style={{ flex: 1, backgroundColor: C.paper50 }} contentContainerStyle={{ paddingBottom: 32 }}>
      {/* ------------------------------------------------------------ en-tête sombre */}
      <View style={[h.hero, { paddingTop: insets.top + 14 }]}>
        <Row style={{ justifyContent: 'space-between' }}>
          <Row gap={10}>
            <BrandMark size={38} />
            <View>
              <Txt w="display" size={17} color="#fff" lh={20}>
                {t('brand')}
              </Txt>
              <Txt size={12} color={C.muted2} lh={15}>
                dehini.com
              </Txt>
            </View>
          </Row>
          <LangSwitch dark />
        </Row>
        <View style={{ gap: 12, marginTop: 26 }}>
          <Txt w="bold" size={12} color="#5ef0a6" style={{ textTransform: 'uppercase', letterSpacing: 1 }}>
            {t('hero.kicker')}
          </Txt>
          <Rich text={tn('hero.title', questions.length)} w="display" size={36} color="#fff" emColor="#5ef0a6" />
          <Txt size={15} color={C.muted2} lh={22}>
            {t('hero.sub')}
          </Txt>
          <Btn
            testID="hero-cta"
            label={t(all.n ? 'hero.resume' : 'hero.cta')}
            kind="pos"
            iconEnd="arrow-right"
            onPress={() => router.push('/defi')}
            style={{ marginTop: 6, alignSelf: 'stretch' }}
          />
          {all.n ? (
            <Pressable onPress={() => router.push('/resultat')} style={h.resume} accessibilityRole="button">
              <Ring p={all.n / Math.max(1, all.total)} />
              <Rich text={t('hero.progress', { n: fmt(all.n), t: fmt(all.total) })} size={14} color="#fff" style={{ flex: 1 }} />
              <Icon name="chevron-right" color="#fff" flip />
            </Pressable>
          ) : null}
        </View>
      </View>

      <View style={{ padding: 16, gap: 18, marginTop: -28 }}>
        {/* -------------------------------------------------------- question du jour */}
        {q ? (
          <Card style={[h.qod]}>
            <Row style={{ justifyContent: 'space-between' }}>
              <Row gap={6} style={h.badge}>
                <View style={h.pulse} />
                <Txt w="bold" size={12} color={C.pos600}>
                  {t('qod.badge')}
                </Txt>
              </Row>
              <CatChip cat={q.cat} />
            </Row>
            <Txt w="display" size={22} lh={29} testID="qod-text">
              {qt(q)}
            </Txt>
            <AnswerButtons value={v} onPick={(nv) => app.setAnswer(q.id, nv)} />
            {v === undefined ? (
              <Row gap={6}>
                <Icon name="star" size={15} color={C.muted} />
                <Txt size={13} color={C.muted} style={{ flex: 1 }}>
                  {t('qod.foot')}
                </Txt>
              </Row>
            ) : (
              <View style={{ gap: 10 }}>
                <Row gap={6}>
                  <Icon name="check-circle" size={16} color={C.pos600} />
                  <Txt w="bold" size={14} color={C.pos600} style={{ flex: 1 }}>
                    {t('qod.done')}
                  </Txt>
                </Row>
                {same && sameTotal >= 5 ? (
                  <Rich size={14} color={C.inkSoft} text={t('qz.same', { p: Math.round((same[v + 1] / sameTotal) * 100), a: t('ans.' + ['neg', 'none', 'pos'][v + 1]) })} />
                ) : null}
                <Btn label={t('qod.continue')} kind="ink" iconEnd="arrow-right" onPress={() => router.push('/defi')} small />
              </View>
            )}
          </Card>
        ) : null}

        {v !== undefined ? <PushPrompt /> : null}
        <OfflineBanner />

        {/* ---------------------------------------------------------- compteurs */}
        {stats && stats.participants ? (
          <Row gap={10} style={{ alignItems: 'stretch' }}>
            {(['participants', 'answers', 'stories'] as const).map((k) => (
              <Card key={k} style={h.stat}>
                <Txt w="display" size={22} lh={26} center>
                  {fmt(stats[k] || 0)}
                </Txt>
                <Txt size={12} color={C.muted} center lh={16}>
                  {t('stat.' + k + (stats[k] === 1 ? '.1' : ''))}
                </Txt>
              </Card>
            ))}
          </Row>
        ) : null}

        {/* ------------------------------------------------------- trois univers */}
        <View>
          <SectionTitle kicker={t('uni.kicker')} title={t('uni.title')} />
          <View style={{ gap: 12 }}>
            {CATS.map((cat) => {
              const c = counts(cat);
              const open = c.total - c.n;
              const style = CAT_STYLE[cat];
              return (
                <Card key={cat} style={{ gap: 10 }}>
                  <Row style={{ justifyContent: 'space-between' }}>
                    <Row gap={10} style={{ flex: 1 }}>
                      <View style={[h.uniIc, { backgroundColor: style.bg }]}>
                        <Icon name={style.icon} color={style.color} />
                      </View>
                      <Txt w="display" size={19} style={{ flex: 1 }}>
                        {t('cat.' + cat)}
                      </Txt>
                    </Row>
                    <Txt size={12} color={C.muted}>
                      {t('cat.progress', { a: fmt(c.n), n: fmt(c.total) })}
                    </Txt>
                  </Row>
                  <Txt size={14} color={C.inkSoft}>
                    {t('cat.' + cat + '.d')}
                  </Txt>
                  <View style={h.bar}>
                    <View style={{ width: `${(c.n / Math.max(1, c.total)) * 100}%`, backgroundColor: style.color, height: '100%', borderRadius: R.pill }} />
                  </View>
                  <Btn
                    small
                    kind="line"
                    label={t(!c.n ? 'cat.start' : open ? 'cat.continue' : 'cat.review')}
                    iconEnd="arrow-right"
                    onPress={() => (open ? router.push({ pathname: '/defi', params: { cat } }) : router.push('/resultat'))}
                  />
                </Card>
              );
            })}
          </View>
        </View>

        {/* ------------------------------------------------------- impact mondial */}
        {world.n ? (
          <Pressable onPress={() => router.push('/monde')} accessibilityRole="button">
            <Card dark style={{ gap: 12 }}>
              <Rich text={t('wt.title')} w="display" size={22} color="#fff" emColor="#5ef0a6" />
              <Spectrum pos={world.pos} none={world.none} neg={world.neg} height={22} labels />
              <Rich text={t('w.pulse.p', { p: pct((world.pos / world.n) * 100) })} size={14} color={C.muted2} />
              <Row gap={6}>
                <Txt w="bold" size={15} color="#5ef0a6">
                  {t('app.world.see')}
                </Txt>
                <Icon name="arrow-right" size={18} color="#5ef0a6" flip />
              </Row>
            </Card>
          </Pressable>
        ) : null}

        {/* ------------------------------------------------------- derniers récits */}
        {latest.length ? (
          <View style={{ gap: 12 }}>
            <SectionTitle kicker={t('wall.kicker')} title={t('app.latest')} />
            {latest.filter((x) => !S.reported[x.id]).map((x) => (
              <StoryCard key={x.id} story={x} showQ />
            ))}
            <Btn label={t('app.seeWall')} kind="line" iconEnd="arrow-right" onPress={() => router.push('/mur')} />
          </View>
        ) : null}

        {/* ------------------------------------------------------- comment ça marche */}
        <View style={{ gap: 12 }}>
          <SectionTitle kicker={t('how.kicker')} title={t('how.title')} />
          {[1, 2, 3].map((i) => (
            <Row key={i} gap={12} style={{ alignItems: 'flex-start' }}>
              <View style={h.step}>
                <Txt w="display" size={16} color="#fff" center lh={20}>
                  {fmt(i)}
                </Txt>
              </View>
              <View style={{ flex: 1, gap: 2 }}>
                <Txt w="bold" size={16}>
                  {t(`how.${i}.t`)}
                </Txt>
                <Txt size={14} color={C.inkSoft}>
                  {t(`how.${i}.p`, { q: tn('cat.count', questions.length) })}
                </Txt>
              </View>
            </Row>
          ))}
        </View>

        <Txt size={12} color={C.muted} center style={{ marginTop: 8 }}>
          {t('ft.privacy')}
        </Txt>
      </View>
    </ScrollView>
  );
}

const h = StyleSheet.create({
  hero: { backgroundColor: C.ink, paddingHorizontal: 18, paddingBottom: 56, borderBottomLeftRadius: 28, borderBottomRightRadius: 28 },
  resume: { flexDirection: 'row', alignItems: 'center', gap: 12, backgroundColor: 'rgba(255,255,255,.07)', borderRadius: R.md, padding: 12, borderWidth: 1, borderColor: 'rgba(255,255,255,.1)' },
  qod: { gap: 14, borderRadius: 24, shadowColor: C.ink, shadowOpacity: 0.14, shadowRadius: 22, shadowOffset: { width: 0, height: 10 }, elevation: 4 },
  badge: { backgroundColor: C.pos50, paddingHorizontal: 10, paddingVertical: 4, borderRadius: R.pill },
  pulse: { width: 7, height: 7, borderRadius: 4, backgroundColor: C.pos },
  stat: { flex: 1, padding: 12, gap: 2, alignItems: 'center', justifyContent: 'center' },
  uniIc: { width: 40, height: 40, borderRadius: 20, alignItems: 'center', justifyContent: 'center' },
  bar: { height: 8, borderRadius: R.pill, backgroundColor: C.paper100, overflow: 'hidden' },
  step: { width: 34, height: 34, borderRadius: 17, backgroundColor: C.pos, alignItems: 'center', justifyContent: 'center' },
});
