import { useLocalSearchParams, useRouter } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { useEffect, useState } from 'react';
import { ActivityIndicator, View } from 'react-native';

import { AnswerButtons, CatChip, Spectrum } from '@/components/impact';
import { Header, OfflineBanner, Page } from '@/components/layout';
import { StoryCard } from '@/components/StoryCard';
import { Btn, Card, Icon, Row, Txt } from '@/components/ui';
import { api, SITE_URL, type Story } from '@/lib/api';
import { useApp } from '@/lib/store';
import { C, KEY, VALS } from '@/lib/theme';

/** Une question : votre réponse, ce que le monde a répondu, et ce que d'autres en ont tiré de positif. */
export default function QuestionScreen() {
  const app = useApp();
  const { t, tn, fmt, pct, qt, QBY, ans, qStat, S, lang } = app;
  const router = useRouter();
  const { id } = useLocalSearchParams<{ id: string }>();
  const q = QBY[Number(id)];
  const v = q ? ans(q.id) : undefined;
  const st = q ? qStat(q.id) : { neg: 0, none: 0, pos: 0, n: 0, stories: 0 };
  const mine = q ? S.stories[q.id] : undefined;

  const [items, setItems] = useState<Story[]>([]);
  const [left, setLeft] = useState(0);
  const [loading, setLoading] = useState(true);
  const [failed, setFailed] = useState(false);

  const qid = q?.id;
  const ask = (exclude: number[]) =>
    api<{ items: Story[]; left: number }>('stories', {
      params: { q: qid ?? 0, limit: 3, lang, ...(exclude.length ? { exclude: exclude.join(',') } : {}) },
    });
  useEffect(() => {
    if (!qid) return;
    let alive = true;
    api<{ items: Story[]; left: number }>('stories', { params: { q: qid, limit: 3, lang } })
      .then((d) => {
        if (!alive) return;
        setItems(d.items);
        setLeft(d.left);
        setFailed(false);
      })
      .catch(() => alive && setFailed(true))
      .finally(() => alive && setLoading(false));
    return () => {
      alive = false;
    };
  }, [qid, lang]);
  const more = async () => {
    const exclude = items.map((x) => x.id);
    setLoading(true);
    try {
      const d = await ask(exclude);
      setItems((cur) => [...cur, ...d.items.filter((x) => !exclude.includes(x.id))]);
      setLeft(d.left);
    } catch {
      setFailed(true);
    }
    setLoading(false);
  };

  if (!q) {
    return (
      <Page header={<Header />}>
        <Txt color={C.muted}>{t('err.not_found')}</Txt>
      </Page>
    );
  }

  const shown = items.filter((x) => !S.reported[x.id]);
  return (
    <Page header={<Header title={t('app.question') + ' #' + q.id} />}>
      <OfflineBanner />
      <Card style={{ gap: 14 }}>
        <CatChip cat={q.cat} />
        <Txt w="display" size={24} lh={31} testID="question-text">
          {qt(q)}
        </Txt>
        <Txt size={13} color={C.muted}>
          {v !== undefined ? t('qd.mine', { a: t('ans.' + KEY[v]) }) : t('qd.answer')}
        </Txt>
        <AnswerButtons value={v} onPick={(nv) => app.setAnswer(q.id, nv)} />
      </Card>

      <Card style={{ gap: 12 }}>
        <Txt w="bold" size={16}>
          {t('app.distribution')}
        </Txt>
        {st.n ? (
          <>
            <Spectrum pos={st.pos} none={st.none} neg={st.neg} height={24} labels />
            <Row gap={14} style={{ flexWrap: 'wrap' }}>
              {VALS.slice()
                .reverse()
                .map((x) => (
                  <Row key={x.key} gap={6}>
                    <View style={{ width: 10, height: 10, borderRadius: 5, backgroundColor: x.color }} />
                    <Txt size={13}>{t('ans.' + x.key + '.s') + ' · ' + pct((st[x.key] / st.n) * 100)}</Txt>
                  </Row>
                ))}
            </Row>
            <Txt size={13} color={C.muted}>
              {tn('w.answers', st.n)}
            </Txt>
          </>
        ) : (
          <Txt size={14} color={C.muted}>
            {t('qd.none')}
          </Txt>
        )}
      </Card>

      {v === 1 ? (
        <Card style={{ gap: 10, backgroundColor: C.pos50, borderColor: C.pos100 }}>
          <Txt w="bold" size={15} color={C.pos600}>
            {mine ? t('st.yours') + ' · ' + t('st.status.' + (mine.status || 'published')) : t('st.title')}
          </Txt>
          {mine ? (
            <Txt auto size={15} numberOfLines={4}>
              {mine.exp}
            </Txt>
          ) : null}
          <Btn
            small
            kind="pos"
            icon="edit-3"
            label={mine ? t('st.edit') : t('app.write')}
            onPress={() => router.push({ pathname: '/story/[qid]', params: { qid: String(q.id) } })}
          />
        </Card>
      ) : null}

      <View style={{ gap: 12 }}>
        <Txt w="display" size={20}>
          {t('ot.title')}
        </Txt>
        {shown.map((x) => (
          <StoryCard key={x.id} story={x} />
        ))}
        {loading ? <ActivityIndicator color={C.pos} /> : null}
        {!loading && !shown.length ? (
          <Card style={{ gap: 8 }}>
            <Icon name="sunrise" color={C.muted2} />
            <Txt size={14} color={C.inkSoft}>
              {t(failed ? 'err.network' : 'ot.empty')}
            </Txt>
          </Card>
        ) : null}
        {!loading && left > 0 ? (
          <Btn
            kind="line"
            label={t('ot.more', { n: fmt(left) })}
            icon="chevron-down"
            onPress={more}
          />
        ) : null}
        {!loading && shown.length && !left ? (
          <Txt size={13} color={C.muted} center>
            {t('ot.end')}
          </Txt>
        ) : null}
      </View>

      <Btn
        kind="ghost"
        small
        icon="external-link"
        label={t('qd.page')}
        onPress={() => WebBrowser.openBrowserAsync(SITE_URL + (lang === 'fr' ? '' : lang + '/') + 'q/' + q.id).catch(() => {})}
      />
    </Page>
  );
}
