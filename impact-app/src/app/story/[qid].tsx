import { useLocalSearchParams, useRouter } from 'expo-router';
import { useEffect, useState } from 'react';
import { KeyboardAvoidingView, Platform, View } from 'react-native';

import { AnswerButtons, CatChip } from '@/components/impact';
import { ErrorText, Field, Header, Page, SwitchRow } from '@/components/layout';
import { confirmBox } from '@/components/StoryCard';
import { Btn, Card, Txt } from '@/components/ui';
import { errText, useApp } from '@/lib/store';
import { C } from '@/lib/theme';
import { toast } from '@/lib/toast';

const MIN_EXP = 15;
const MIN_IMP = 10;

/** Raconter (ou modifier) son impact positif sur une question. Un compte est nécessaire, comme sur le site. */
export default function StoryEditor() {
  const app = useApp();
  const { t, fmt, qt, QBY, ans, S } = app;
  const router = useRouter();
  const { qid } = useLocalSearchParams<{ qid: string }>();
  const q = QBY[Number(qid)];
  const existing = q ? S.stories[q.id] : undefined;
  const draft = q ? S.drafts[q.id] : undefined;
  const [exp, setExp] = useState(existing?.exp ?? draft?.exp ?? '');
  const [imp, setImp] = useState(existing?.imp ?? draft?.imp ?? '');
  const [author, setAuthor] = useState(existing ? existing.author : S.user?.name ?? '');
  const [anon, setAnon] = useState(existing ? !existing.author : false);
  const [pub, setPub] = useState(existing ? existing.status !== 'private' : true);
  const [err, setErr] = useState('');
  const [busy, setBusy] = useState(false);

  // Le texte est gardé en brouillon sur le téléphone tant qu'il n'est pas enregistré.
  useEffect(() => {
    if (!q || existing) return;
    const timer = setTimeout(() => app.setDraft(q.id, { exp, imp }), 600);
    return () => clearTimeout(timer);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [exp, imp]);

  if (!q) {
    return (
      <Page header={<Header />}>
        <Txt color={C.muted}>{t('err.not_found')}</Txt>
      </Page>
    );
  }
  const v = ans(q.id);

  const save = async () => {
    setErr('');
    if (exp.trim().length < MIN_EXP || imp.trim().length < MIN_IMP) {
      setErr(t('err.too_short'));
      return;
    }
    setBusy(true);
    try {
      const st = await app.saveStory({ qid: q.id, exp: exp.trim(), imp: imp.trim(), author: author.trim(), anon, public: pub });
      toast(t(st.status === 'published' ? 'st.sent' : st.status === 'pending' ? 'st.sentPending' : 'st.sentPrivate'));
      router.back();
    } catch (e) {
      setErr(errText(t, e));
    }
    setBusy(false);
  };
  const remove = () =>
    confirmBox(t('st.delete.confirm'), t('st.delete'), async () => {
      if (!existing) return;
      try {
        await app.deleteStory(existing);
        toast(t('st.deleted'));
        router.back();
      } catch (e) {
        setErr(errText(t, e));
      }
    });

  return (
    <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <Page header={<Header title={t('st.title')} />}>
        <Card style={{ gap: 10 }}>
          <CatChip cat={q.cat} />
          <Txt w="display" size={20} lh={27}>
            {qt(q)}
          </Txt>
          {existing ? (
            <Txt size={13} color={existing.status === 'published' ? C.pos600 : C.muted}>
              {t('st.yours') + ' · ' + t('st.status.' + (existing.status || 'published'))}
            </Txt>
          ) : null}
        </Card>

        {!S.user ? (
          <Card style={{ gap: 12 }}>
            <Txt size={15}>{t('st.authNote')}</Txt>
            <Btn
              kind="pos"
              label={t('st.publishAuth')}
              onPress={() => router.push({ pathname: '/auth', params: { mode: 'signup', next: '/story/' + q.id } })}
            />
            <Btn kind="line" label={t('au.login')} onPress={() => router.push({ pathname: '/auth', params: { mode: 'login', next: '/story/' + q.id } })} />
          </Card>
        ) : null}

        {v !== 1 ? (
          <Card style={{ gap: 12, backgroundColor: C.pos50, borderColor: C.pos100 }}>
            <Txt size={14}>{t('app.story.posOnly')}</Txt>
            <AnswerButtons compact value={v} onPick={(nv) => app.setAnswer(q.id, nv)} />
          </Card>
        ) : null}

        <Card style={{ gap: 14, opacity: S.user && v === 1 ? 1 : 0.55 }} >
          <Field
            label={t('app.exp')}
            placeholder={t('st.exp.ph')}
            value={exp}
            onChangeText={setExp}
            multiline
            maxLength={1500}
            editable={!!S.user && v === 1}
            hint={exp.trim().length < MIN_EXP ? t('st.min', { n: fmt(MIN_EXP) }) : undefined}
            testID="f-exp"
          />
          <Field
            label={t('st.imp')}
            placeholder={t('st.imp.ph')}
            value={imp}
            onChangeText={setImp}
            multiline
            maxLength={1000}
            editable={!!S.user && v === 1}
            hint={imp.trim().length < MIN_IMP ? t('st.min', { n: fmt(MIN_IMP) }) : undefined}
            testID="f-imp"
          />
          {!anon ? (
            <Field label={t('au.name')} placeholder={t('st.name.ph')} value={author} onChangeText={setAuthor} maxLength={40} editable={!!S.user && v === 1} />
          ) : null}
          <View>
            <SwitchRow label={t('st.anon')} value={anon} onChange={setAnon} />
            <SwitchRow label={t('st.public')} value={pub} onChange={setPub} testID="f-public" />
          </View>
          <ErrorText text={err} />
          <Btn
            kind="pos"
            icon="send"
            label={t(pub ? 'st.publish' : 'st.savePrivate')}
            onPress={save}
            loading={busy}
            disabled={!S.user || v !== 1}
            testID="story-save"
          />
          {existing ? <Btn kind="danger" small icon="trash-2" label={t('st.delete')} onPress={remove} /> : null}
        </Card>
      </Page>
    </KeyboardAvoidingView>
  );
}
