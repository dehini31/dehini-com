import { useRouter } from 'expo-router';
import { useEffect } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';

import { CatChip, Spectrum } from '@/components/impact';
import { Header, OfflineBanner, Page } from '@/components/layout';
import { Card, Icon, Rich, Row, Txt, type IconName } from '@/components/ui';
import { countryName, flag } from '@/lib/i18n';
import { useApp } from '@/lib/store';
import { C, CATS, R } from '@/lib/theme';

/** Impact mondial : les réponses de tous les participants, réunies (anonymes et agrégées). */
export default function Monde() {
  const app = useApp();
  const { t, tn, fmt, pct, qt, stats, questions, qStat, counts, lang } = app;
  const router = useRouter();
  useEffect(() => {
    app.refreshStats();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const totals = (cat?: string) => {
    const c = { pos: 0, none: 0, neg: 0, n: 0 };
    for (const q of questions) {
      if (cat && q.cat !== cat) continue;
      const s = qStat(q.id);
      c.pos += s.pos;
      c.none += s.none;
      c.neg += s.neg;
      c.n += s.n;
    }
    return c;
  };
  const all = totals();

  // Vous et le monde : votre part d'impacts positifs parmi celles des participants.
  const prof = stats?.profiles || [];
  const ptotal = prof.reduce((a, b) => a + b, 0);
  const pmax = Math.max(1, ...prof);
  const me = counts();
  const mine = me.n >= 5 ? me.pos / me.n : null;
  const bin = mine === null ? -1 : Math.min(9, Math.floor(mine * 10));
  let you = t('w.you.need');
  if (mine !== null && ptotal < 3) you = t('w.you.few');
  else if (mine !== null) {
    const below = prof.slice(0, bin).reduce((a, b) => a + b, 0) + prof[bin] / 2;
    you = t('w.you.p', { me: pct(mine * 100), p: pct((below / ptotal) * 100) });
  }

  const rows = questions.map((q) => ({ q, ...qStat(q.id) })).filter((r) => r.n >= 3);
  const top = (f: (r: (typeof rows)[number]) => number) =>
    rows
      .filter((r) => f(r) > 0)
      .sort((a, b) => f(b) - f(a) || b.n - a.n)
      .slice(0, 5);
  const ranks: [string, IconName, (r: (typeof rows)[number]) => number, string][] = [
    ['w.top.pos', 'smile', (r) => r.pos / r.n, C.pos600],
    ['w.top.neg', 'frown', (r) => r.neg / r.n, C.neg600],
    ['w.top.split', 'shuffle', (r) => Math.min(r.pos, r.neg) / r.n, C.cobalt],
  ];

  return (
    <Page header={<Header title={t('app.world.title')} />}>
      <OfflineBanner />
      <View style={{ gap: 6 }}>
        <Rich text={t('w.title')} w="display" size={28} />
        <Txt size={15} color={C.inkSoft}>
          {t('w.sub')}
        </Txt>
      </View>

      {!stats ? (
        <Card>
          <Txt color={C.muted}>{t('app.loading')}</Txt>
        </Card>
      ) : (
        <>
          <Row gap={10} style={{ flexWrap: 'wrap' }}>
            {(['participants', 'answers', 'stories', 'countries'] as const).map((k) => (
              <Card key={k} style={m.stat}>
                <Txt w="display" size={22} center lh={26}>
                  {fmt(stats[k] || 0)}
                </Txt>
                <Txt size={12} color={C.muted} center lh={16}>
                  {t('stat.' + k + (stats[k] === 1 ? '.1' : ''))}
                </Txt>
              </Card>
            ))}
          </Row>

          <Card dark style={{ gap: 12 }}>
            <Txt w="bold" size={13} color="#5ef0a6">
              {t('w.pulse')}
            </Txt>
            {all.n ? (
              <>
                <Txt w="display" size={44} color="#fff" lh={50}>
                  {pct((all.pos / all.n) * 100)}
                </Txt>
                <Rich text={t('w.pulse.p', { p: pct((all.pos / all.n) * 100) })} size={15} color={C.muted2} />
                <Spectrum pos={all.pos} none={all.none} neg={all.neg} height={24} labels />
              </>
            ) : (
              <Txt color={C.muted2}>{t('w.empty')}</Txt>
            )}
          </Card>

          <Card style={{ gap: 12 }}>
            <Txt w="display" size={20}>
              {t('w.you')}
            </Txt>
            <View style={m.hist} accessibilityLabel={t('w.hist')}>
              {prof.map((v, i) => (
                <View key={i} style={{ flex: 1, alignItems: 'center', justifyContent: 'flex-end', gap: 4 }}>
                  {i === bin ? (
                    <Txt w="bold" size={10} color={C.pos600} lh={12}>
                      {t('w.hist.you')}
                    </Txt>
                  ) : null}
                  <View style={{ width: '78%', height: `${Math.max(3, (v / pmax) * 100) * 0.8}%`, borderRadius: 6, backgroundColor: i === bin ? C.pos : C.paper200 }} />
                </View>
              ))}
            </View>
            <Row style={{ justifyContent: 'space-between' }}>
              <Txt size={11} color={C.muted}>
                {pct(0)}
              </Txt>
              <Txt size={11} color={C.muted}>
                {pct(100)}
              </Txt>
            </Row>
            <Txt size={12} color={C.muted}>
              {t('w.hist')}
            </Txt>
            <Rich text={you} size={15} />
          </Card>

          <Card style={{ gap: 14 }}>
            <Txt w="display" size={20}>
              {t('w.unis')}
            </Txt>
            {CATS.map((cat) => {
              const c = totals(cat);
              return (
                <View key={cat} style={{ gap: 6 }}>
                  <Row style={{ justifyContent: 'space-between' }}>
                    <CatChip cat={cat} />
                    <Txt w="bold" size={15}>
                      {c.n ? pct((c.pos / c.n) * 100) : '—'}
                    </Txt>
                  </Row>
                  <Spectrum pos={c.pos} none={c.none} neg={c.neg} height={10} />
                  <Txt size={12} color={C.muted}>
                    {tn('w.answers', c.n)}
                  </Txt>
                </View>
              );
            })}
          </Card>

          {rows.length < 3 ? (
            <Card>
              <Txt size={14} color={C.muted}>
                {t('w.ranks.empty')}
              </Txt>
            </Card>
          ) : (
            ranks.map(([k, icon, f, color]) => (
              <Card key={k} style={{ gap: 10 }}>
                <Row gap={8}>
                  <Icon name={icon} color={color} />
                  <Txt w="display" size={18}>
                    {t(k)}
                  </Txt>
                </Row>
                {top(f).map((r, i) => (
                  <Pressable
                    key={r.q.id}
                    onPress={() => router.push({ pathname: '/question/[id]', params: { id: String(r.q.id) } })}
                    accessibilityRole="button"
                    style={m.rank}>
                    <Txt w="bold" size={14} color={C.muted} style={{ width: 22 }}>
                      {fmt(i + 1)}
                    </Txt>
                    <Txt size={14} style={{ flex: 1 }} numberOfLines={3}>
                      {qt(r.q)}
                    </Txt>
                    <Txt w="bold" size={14} color={color}>
                      {pct(f(r) * 100)}
                    </Txt>
                  </Pressable>
                ))}
              </Card>
            ))
          )}

          <Card style={{ gap: 10 }}>
            <Txt w="display" size={20}>
              {t('w.countries')}
            </Txt>
            {stats.world.length ? (
              stats.world.slice(0, 20).map(([cc, n, pos, non, neg]) => (
                <View key={cc} style={{ gap: 6 }}>
                  <Row style={{ justifyContent: 'space-between' }}>
                    <Txt size={15} style={{ flex: 1 }} numberOfLines={1}>
                      {flag(cc) + '  ' + countryName(lang, cc)}
                    </Txt>
                    <Txt size={13} color={C.muted}>
                      {tn('w.part', n)}
                    </Txt>
                  </Row>
                  <Spectrum pos={pos} none={non} neg={neg} height={8} />
                </View>
              ))
            ) : (
              <Txt size={14} color={C.muted}>
                {t('app.countries.none')}
              </Txt>
            )}
            <Txt size={12} color={C.muted}>
              {t('w.countries.p')}
            </Txt>
          </Card>
        </>
      )}
    </Page>
  );
}

const m = StyleSheet.create({
  stat: { flexBasis: '46%', flexGrow: 1, padding: 12, gap: 2 },
  hist: { height: 120, flexDirection: 'row', alignItems: 'stretch', gap: 4 },
  rank: { flexDirection: 'row', alignItems: 'center', gap: 10, paddingVertical: 8, borderTopWidth: 1, borderTopColor: C.paper100, borderRadius: R.sm },
});
