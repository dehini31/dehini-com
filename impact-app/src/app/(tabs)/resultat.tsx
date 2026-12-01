import { useRouter } from 'expo-router';
import { useMemo, useState } from 'react';
import { FlatList, Share, StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { AnswerButtons, CatChip, Donut, Spectrum } from '@/components/impact';
import { OfflineBanner } from '@/components/layout';
import { confirmBox } from '@/components/StoryCard';
import { Btn, Card, Icon, Pill, Rich, Row, Txt } from '@/components/ui';
import { SITE_URL, type Question } from '@/lib/api';
import { useApp } from '@/lib/store';
import { C, CATS, CAT_STYLE, KEY, VALS, type Cat, type ValKey } from '@/lib/theme';
import { toast } from '@/lib/toast';

type Tab = 'all' | ValKey;

export default function Resultat() {
  const app = useApp();
  const { t, fmt, pct, ans, counts, questions, S, lang } = app;
  const router = useRouter();
  const insets = useSafeAreaInsets();
  const [tab, setTab] = useState<Tab>('all');
  const [cat, setCat] = useState<Cat | 'all'>('all');
  const c = counts();
  const p = c.n ? Math.round((c.pos / c.n) * 100) : 0;

  const items = useMemo(
    () =>
      questions.filter((q) => {
        const v = ans(q.id);
        return v !== undefined && (tab === 'all' || KEY[v] === tab) && (cat === 'all' || q.cat === cat);
      }),
    [questions, ans, tab, cat],
  );

  const share = () => {
    const url = SITE_URL + (lang === 'fr' ? '' : '?lang=' + lang);
    Share.share({ message: t('rs.share.text', { p }) + '\n' + url }).catch(() => {});
  };
  const restart = () =>
    confirmBox(t('rs.restart.confirm'), t('rs.restart'), () => {
      app.resetAnswers();
      toast(t('app.restart.done'));
    });

  const header = (
    <View style={{ gap: 16, paddingTop: insets.top + 12 }}>
      <View style={{ gap: 4 }}>
        <Txt w="bold" size={12} color={C.pos600} style={{ textTransform: 'uppercase', letterSpacing: 0.8 }}>
          {t('rs.kicker')}
        </Txt>
        <Rich text={t('rs.title')} w="display" size={28} />
      </View>
      <OfflineBanner />
      {!c.n ? (
        <Card style={{ alignItems: 'center', gap: 14, paddingVertical: 30 }}>
          <Icon name="feather" size={30} color={C.pos600} />
          <Txt size={16} center>
            {t('rs.empty')}
          </Txt>
          <Btn label={t('hero.cta')} kind="pos" iconEnd="arrow-right" onPress={() => router.push('/defi')} />
        </Card>
      ) : (
        <>
          <Card style={{ alignItems: 'center', gap: 14 }}>
            <Donut pos={c.pos} none={c.none} neg={c.neg} />
            <Txt size={14} color={C.muted} center>
              {t('rs.answered', { n: fmt(c.n), t: fmt(c.total) })}
            </Txt>
            <Row gap={14} style={{ flexWrap: 'wrap', justifyContent: 'center' }}>
              {VALS.slice()
                .reverse()
                .map((x) => (
                  <Row key={x.key} gap={6}>
                    <View style={[r.dot, { backgroundColor: x.color }]} />
                    <Txt size={13}>{fmt(c[x.key]) + ' · ' + t('ans.' + x.key + '.s')}</Txt>
                  </Row>
                ))}
            </Row>
            <Txt size={15} color={C.ink3} center lh={23} testID="result-read">
              {t(c.n < 5 ? 'read.none' : p >= 65 ? 'read.high' : p >= 35 ? 'read.mid' : 'read.low')}
            </Txt>
          </Card>

          <Card style={{ gap: 14 }}>
            {CATS.map((k) => {
              const cc = counts(k);
              return (
                <View key={k} style={{ gap: 6 }}>
                  <Row style={{ justifyContent: 'space-between' }}>
                    <CatChip cat={k} />
                    <Txt size={13} color={C.muted}>
                      {cc.n ? pct((cc.pos / cc.n) * 100) + ' ' + t('rs.pos.label') : '—'}
                    </Txt>
                  </Row>
                  <Spectrum pos={cc.pos} none={cc.none} neg={cc.neg} height={10} />
                </View>
              );
            })}
          </Card>

          {S.user ? (
            <Row gap={6}>
              <Icon name="cloud" size={16} color={C.pos600} />
              <Txt size={13} color={C.pos600}>
                {t('rs.saved')}
              </Txt>
            </Row>
          ) : (
            <Card style={{ gap: 10, borderColor: C.cobalt }}>
              <Txt w="bold" size={15}>
                {t('rs.save.t')}
              </Txt>
              <Txt size={14} color={C.inkSoft}>
                {t('rs.save.p')}
              </Txt>
              <Btn small kind="ink" label={t('au.signup')} onPress={() => router.push({ pathname: '/auth', params: { mode: 'signup' } })} />
            </Card>
          )}

          <Row gap={8} style={{ flexWrap: 'wrap' }}>
            <Btn small kind="pos" label={t('rs.continue')} iconEnd="arrow-right" onPress={() => router.push('/defi')} style={{ flexGrow: 1 }} />
            <Btn small kind="line" label={t('rs.share')} icon="share-2" onPress={share} style={{ flexGrow: 1 }} />
            <Btn small kind="line" label={t('app.world.title')} icon="globe" onPress={() => router.push('/monde')} style={{ flexGrow: 1 }} />
          </Row>

          <View style={{ gap: 10 }}>
            <Row gap={8} style={{ flexWrap: 'wrap' }}>
              {(['all', 'pos', 'none', 'neg'] as Tab[]).map((k) => (
                <Pill
                  key={k}
                  on={tab === k}
                  onPress={() => setTab(k)}
                  color={k === 'all' ? C.ink : C[k]}
                  label={(k === 'all' ? t('cat.all') : t('ans.' + k + '.s')) + ' · ' + fmt(k === 'all' ? c.n : c[k])}
                />
              ))}
            </Row>
            <Row gap={8} style={{ flexWrap: 'wrap' }}>
              {(['all', ...CATS] as (Cat | 'all')[]).map((k) => (
                <Pill key={k} on={cat === k} onPress={() => setCat(k)} color={CAT_STYLE[k].color} label={t('cat.' + k)} />
              ))}
            </Row>
          </View>
        </>
      )}
    </View>
  );

  return (
    <FlatList
      testID="result-list"
      style={{ flex: 1, backgroundColor: C.paper50 }}
      contentContainerStyle={{ padding: 16, gap: 12, paddingBottom: 32 }}
      data={c.n ? items : []}
      keyExtractor={(q) => String(q.id)}
      ListHeaderComponent={header}
      ListEmptyComponent={c.n ? <Txt color={C.muted} center>{t('rs.empty.filter')}</Txt> : undefined}
      ListFooterComponent={
        c.n ? <Btn kind="danger" small label={t('rs.restart')} icon="trash-2" onPress={restart} style={{ marginTop: 18, alignSelf: 'center' }} /> : undefined
      }
      initialNumToRender={12}
      windowSize={7}
      renderItem={({ item }) => <ResultItem q={item} />}
    />
  );
}

function ResultItem({ q }: { q: Question }) {
  const app = useApp();
  const { t, qt, ans, S } = app;
  const router = useRouter();
  const v = ans(q.id);
  const mine = S.stories[q.id];
  const info = v !== undefined ? VALS[v + 1] : VALS[1];
  return (
    <Card style={{ gap: 12, borderStartWidth: 4, borderStartColor: info.color }}>
      <Row style={{ justifyContent: 'space-between' }}>
        <CatChip cat={q.cat} />
        <Txt size={12} color={C.muted2}>
          #{q.id}
        </Txt>
      </Row>
      <Txt w="bold" size={16} lh={23}>
        {qt(q)}
      </Txt>
      <AnswerButtons compact value={v} onPick={(nv) => app.setAnswer(q.id, nv)} />
      {v === 1 ? (
        mine ? (
          <View style={r.mine}>
            <Row gap={6}>
              <Icon name="feather" size={15} color={C.pos600} />
              <Txt w="bold" size={13} color={C.pos600} style={{ flex: 1 }}>
                {t('st.yours') + ' · ' + t('st.status.' + (mine.status || 'published'))}
              </Txt>
            </Row>
            <Txt auto size={14} color={C.ink3} numberOfLines={3}>
              {mine.exp}
            </Txt>
            <Btn small kind="line" label={t('st.edit')} icon="edit-3" onPress={() => router.push({ pathname: '/story/[qid]', params: { qid: String(q.id) } })} />
          </View>
        ) : (
          <Btn small kind="pos" label={t('app.write')} icon="edit-3" onPress={() => router.push({ pathname: '/story/[qid]', params: { qid: String(q.id) } })} />
        )
      ) : (
        <Btn small kind="line" label={t('app.others')} iconEnd="arrow-right" onPress={() => router.push({ pathname: '/question/[id]', params: { id: String(q.id) } })} />
      )}
    </Card>
  );
}

const r = StyleSheet.create({
  dot: { width: 10, height: 10, borderRadius: 5 },
  mine: { backgroundColor: C.pos50, borderRadius: 14, padding: 12, gap: 8 },
});
