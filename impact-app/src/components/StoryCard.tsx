import { useRouter } from 'expo-router';
import { useState } from 'react';
import { Alert, Image, Platform, Pressable, StyleSheet, View } from 'react-native';

import { siteFile, type Story } from '@/lib/api';
import { errText, useApp } from '@/lib/store';
import { C, R } from '@/lib/theme';
import { toast } from '@/lib/toast';

import { haptic } from './impact';
import { Icon, Row, Txt } from './ui';

/** Demande une confirmation (Alert natif, ou confirm() dans l'aperçu web). */
export function confirmBox(message: string, okLabel: string, onOk: () => void, cancelLabel = 'Annuler') {
  if (Platform.OS === 'web') {
    if (window.confirm(message)) onOk();
    return;
  }
  Alert.alert('', message, [
    { text: cancelLabel, style: 'cancel' },
    { text: okLabel, style: 'destructive', onPress: onOk },
  ]);
}

/** Un récit publié : l'expérience, son impact positif, l'auteur, j'aime / je n'aime pas, signaler. */
export function StoryCard({ story, showQ, onChange }: { story: Story; showQ?: boolean; onChange?: (s: Story) => void }) {
  const app = useApp();
  const { t, fmt, qt, QBY, S } = app;
  const router = useRouter();
  const [open, setOpen] = useState(false);
  // Copie locale pour les compteurs (les listes affichent chaque récit avec key={id}).
  const [st, setSt] = useState(story);
  const mine = S.react[st.id] || 0;

  const toggle = async (v: 1 | -1) => {
    const next = mine === v ? 0 : v;
    const L = st.likes || 0;
    const D = st.dislikes || 0;
    const opt = { ...st, likes: Math.max(0, L + Number(next === 1) - Number(mine === 1)), dislikes: Math.max(0, D + Number(next === -1) - Number(mine === -1)) };
    setSt(opt);
    if (next === 1) haptic(1);
    try {
      const d = await app.react(st, next);
      const done = { ...st, likes: d.likes, dislikes: d.dislikes };
      setSt(done);
      onChange?.(done);
    } catch (e) {
      setSt(st);
      toast(errText(t, e), 'err');
    }
  };

  const report = () =>
    confirmBox(t('story.report.confirm'), t('story.report'), () => {
      app.report(st.id);
      toast(t('story.reported'));
    });

  const q = QBY[st.qid];
  return (
    <View style={sc.card} testID={'story-' + st.id}>
      {showQ && q ? (
        <Pressable onPress={() => router.push({ pathname: '/question/[id]', params: { id: String(st.qid) } })} accessibilityRole="link">
          <Row style={{ alignItems: 'flex-start' }}>
            <View style={sc.dot} />
            <Txt w="medium" size={14} color={C.inkSoft} style={{ flex: 1 }}>
              {qt(q)}
            </Txt>
          </Row>
        </Pressable>
      ) : null}
      <Pressable onPress={() => setOpen(!open)} accessibilityHint={t('story.more')}>
        <View style={sc.quote}>
          <Txt auto size={16} lh={24} numberOfLines={open ? undefined : 5}>
            {st.exp}
          </Txt>
        </View>
        <View style={{ gap: 2, marginTop: 10 }}>
          <Txt w="bold" size={13} color={C.pos600}>
            {t('story.impact')}
          </Txt>
          <Txt auto size={15} lh={22} color={C.ink3} numberOfLines={open ? undefined : 4}>
            {st.imp}
          </Txt>
        </View>
      </Pressable>
      <Row style={{ marginTop: 14, justifyContent: 'space-between' }}>
        <Row style={{ flex: 1 }}>
          {st.pro ? (
            st.pro.logo ? (
              <Image source={{ uri: siteFile(st.pro.logo) }} style={sc.av} accessibilityIgnoresInvertColors />
            ) : (
              <View style={[sc.av, { backgroundColor: C.social50 }]}>
                <Txt w="bold" size={13} color={C.social} center>
                  {st.pro.name.charAt(0).toUpperCase()}
                </Txt>
              </View>
            )
          ) : (
            <View style={sc.av}>
              <Txt w="bold" size={13} color="#fff" center>
                {(st.author || '·').trim().charAt(0).toUpperCase() || '·'}
              </Txt>
            </View>
          )}
          <Txt w="bold" size={14} numberOfLines={1} style={{ flexShrink: 1 }}>
            {st.pro ? st.pro.name : st.author || t('story.anon')}
          </Txt>
          {st.pro ? (
            <View style={sc.proTag}>
              {st.pro.verified ? <Icon name="check-circle" size={11} color={C.social} /> : null}
              <Txt w="bold" size={11} color={C.social} lh={14}>
                {t('story.pro')}
              </Txt>
            </View>
          ) : null}
        </Row>
        <Row gap={4}>
          {([1, -1] as const).map((v) => {
            const on = mine === v;
            const n = v === 1 ? st.likes : st.dislikes;
            const label = t(v === 1 ? 'story.like' : 'story.dislike');
            const color = v === 1 ? C.pos600 : C.neg600;
            if (st.self)
              return (
                <Row key={v} gap={4} style={sc.react}>
                  <Icon name={v === 1 ? 'thumbs-up' : 'thumbs-down'} size={15} color={C.muted} />
                  <Txt size={13} color={C.muted}>
                    {fmt(n || 0)}
                  </Txt>
                </Row>
              );
            return (
              <Pressable
                key={v}
                testID={(v === 1 ? 'like-' : 'dislike-') + st.id}
                accessibilityRole="button"
                accessibilityLabel={label}
                accessibilityState={{ selected: on }}
                onPress={() => toggle(v)}
                style={[sc.react, on && { backgroundColor: v === 1 ? C.pos50 : C.neg50, borderColor: color }]}>
                <Icon name={v === 1 ? 'thumbs-up' : 'thumbs-down'} size={15} color={on ? color : C.muted} />
                <Txt w={on ? 'bold' : 'regular'} size={13} color={on ? color : C.muted}>
                  {fmt(n || 0)}
                </Txt>
              </Pressable>
            );
          })}
          {st.self ? null : (
            <Pressable accessibilityRole="button" accessibilityLabel={t('story.report')} onPress={report} style={sc.flag} hitSlop={6}>
              <Icon name="flag" size={15} color={C.muted2} />
            </Pressable>
          )}
        </Row>
      </Row>
    </View>
  );
}

const sc = StyleSheet.create({
  card: { backgroundColor: '#fff', borderRadius: R.lg, borderWidth: 1, borderColor: C.paper200, padding: 18, gap: 10 },
  dot: { width: 8, height: 8, borderRadius: 4, backgroundColor: C.pos, marginTop: 8 },
  quote: { borderStartWidth: 3, borderStartColor: C.pos, paddingStart: 12 },
  av: { width: 28, height: 28, borderRadius: 14, backgroundColor: C.ink3, alignItems: 'center', justifyContent: 'center', overflow: 'hidden' },
  proTag: { flexDirection: 'row', alignItems: 'center', gap: 3, backgroundColor: C.social50, paddingHorizontal: 7, paddingVertical: 2, borderRadius: R.pill },
  react: { flexDirection: 'row', alignItems: 'center', gap: 4, paddingHorizontal: 9, paddingVertical: 6, borderRadius: R.pill, borderWidth: 1, borderColor: C.paper200 },
  flag: { padding: 6 },
});
