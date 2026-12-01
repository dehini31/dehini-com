import Constants from 'expo-constants';
import { useRouter } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { useState } from 'react';
import { Pressable, RefreshControl, StyleSheet, View } from 'react-native';

import { BrandMark, CatChip, LangSwitch } from '@/components/impact';
import { ErrorText, Field, OfflineBanner, Page, SwitchRow } from '@/components/layout';
import { NotificationsCard } from '@/components/Notifications';
import { confirmBox } from '@/components/StoryCard';
import { Btn, Card, Icon, Rich, Row, Txt, type IconName } from '@/components/ui';
import { api, SITE_URL, type User } from '@/lib/api';
import { errText, useApp } from '@/lib/store';
import { C, R } from '@/lib/theme';
import { toast } from '@/lib/toast';

const PREFS: [keyof User, string][] = [
  ['opt_daily', 'au.optDaily'],
  ['opt_digest', 'au.optDigest'],
  ['opt_msg', 'au.optMsg'],
  ['opt_tips', 'au.optTips'],
  ['opt_pro', 'au.optPro'],
];

export default function Compte() {
  const app = useApp();
  const { t, S, lang, unread } = app;
  const router = useRouter();
  const u = S.user;
  const [refreshing, setRefreshing] = useState(false);
  const site = (hash: string) => SITE_URL + (lang === 'fr' ? '' : '?lang=' + lang) + hash;
  const open = (url: string) => WebBrowser.openBrowserAsync(url).catch(() => {});

  const links: [IconName, string, string][] = [
    ['briefcase', t('app.site.pro'), site('#pro')],
    ...(u ? ([['message-circle', t('app.site.msg') + (unread ? ' (' + unread + ')' : ''), site('#messages')]] as [IconName, string, string][]) : []),
    ['list', t('app.site.allq'), SITE_URL + (lang === 'fr' ? '' : lang + '/') + 'questions'],
  ];

  return (
    <Page
      refreshControl={
        u ? (
          <RefreshControl
            refreshing={refreshing}
            tintColor={C.pos}
            onRefresh={async () => {
              setRefreshing(true);
              await app.pull();
              setRefreshing(false);
            }}
          />
        ) : undefined
      }>
      <OfflineBanner />
      {u ? <Account /> : <Join onSignup={() => router.push({ pathname: '/auth', params: { mode: 'signup' } })} onLogin={() => router.push({ pathname: '/auth', params: { mode: 'login' } })} />}

      <NotificationsCard />

      <Card style={{ gap: 12 }}>
        <Row style={{ justifyContent: 'space-between' }}>
          <Txt w="bold" size={16}>
            {t('app.lang')}
          </Txt>
          <LangSwitch />
        </Row>
      </Card>

      <Card style={{ gap: 4 }}>
        <Txt w="bold" size={13} color={C.muted} style={{ marginBottom: 4 }}>
          {t('app.website')}
        </Txt>
        {links.map(([icon, label, url]) => (
          <Pressable key={label} onPress={() => open(url)} accessibilityRole="link" style={({ pressed }) => [a.link, pressed && { opacity: 0.7 }]}>
            <Icon name={icon} size={18} color={C.inkSoft} />
            <Txt size={15} style={{ flex: 1 }}>
              {label}
            </Txt>
            <Icon name="external-link" size={16} color={C.muted2} />
          </Pressable>
        ))}
      </Card>

      <Row gap={8} style={{ justifyContent: 'center', marginTop: 6 }}>
        <BrandMark size={22} />
        <Txt size={12} color={C.muted}>
          {t('brand') + ' · dehini.com · ' + t('app.version', { v: Constants.expoConfig?.version || '1.0.0' })}
        </Txt>
      </Row>
    </Page>
  );
}

function Join({ onSignup, onLogin }: { onSignup: () => void; onLogin: () => void }) {
  const { t } = useApp();
  return (
    <Card dark style={{ gap: 14 }}>
      <Txt w="bold" size={12} color="#5ef0a6" style={{ textTransform: 'uppercase', letterSpacing: 1 }}>
        {t('join.kicker')}
      </Txt>
      <Rich text={t('join.title')} w="display" size={26} color="#fff" emColor="#5ef0a6" />
      {[1, 2, 3].map((i) => (
        <Row key={i} gap={10} style={{ alignItems: 'flex-start' }}>
          <Icon name="check" size={18} color="#5ef0a6" style={{ marginTop: 3 }} />
          <Txt size={15} color="#d6dae4" style={{ flex: 1 }}>
            {t('join.' + i)}
          </Txt>
        </Row>
      ))}
      <Btn label={t('join.cta')} kind="pos" onPress={onSignup} testID="join-signup" />
      <Btn label={t('join.login')} kind="white" onPress={onLogin} testID="join-login" />
    </Card>
  );
}

function Account() {
  const app = useApp();
  const { t, S, QBY, qt } = app;
  const router = useRouter();
  const u = S.user!;
  const [saving, setSaving] = useState<string | null>(null);
  const [delOpen, setDelOpen] = useState(false);
  const [pass, setPass] = useState('');
  const [err, setErr] = useState('');
  const [busy, setBusy] = useState(false);
  const stories = Object.values(S.stories).sort((x, y) => y.created - x.created);

  const setPref = async (k: keyof User, v: boolean) => {
    setSaving(k);
    try {
      await app.savePrefs({ [k]: v });
    } catch (e) {
      toast(errText(t, e), 'err');
    }
    setSaving(null);
  };
  const resend = async () => {
    try {
      await api('resend_verify', { body: { lang: app.lang } });
      toast(t('me.resent'));
    } catch (e) {
      toast(errText(t, e), 'err');
    }
  };
  const logout = async () => {
    await app.logout();
    toast(t('me.loggedout'), 'info');
  };
  const del = () =>
    confirmBox(t('me.delete.confirm'), t('me.delete.btn'), async () => {
      setBusy(true);
      setErr('');
      try {
        await app.deleteAccount(pass);
        toast(t('me.deleted'), 'info');
      } catch (e) {
        setErr(errText(t, e));
      }
      setBusy(false);
    });

  return (
    <>
      <Card style={{ gap: 12 }}>
        <Row gap={12}>
          <View style={a.avatar}>
            <Txt w="display" size={22} color="#fff" center lh={26}>
              {u.name.charAt(0).toUpperCase()}
            </Txt>
          </View>
          <View style={{ flex: 1 }}>
            <Txt w="display" size={20} numberOfLines={1} testID="account-name">
              {u.name}
            </Txt>
            <Txt size={14} color={C.muted} numberOfLines={1}>
              {u.email}
            </Txt>
          </View>
        </Row>
        {u.verified ? (
          <Row gap={6}>
            <Icon name="check-circle" size={16} color={C.pos600} />
            <Txt size={13} color={C.pos600}>
              {t('me.verified')}
            </Txt>
          </Row>
        ) : (
          <View style={{ gap: 8 }}>
            <Txt size={13} color={C.pro}>
              {t('me.unverified')}
            </Txt>
            <Btn small kind="line" label={t('me.resend')} icon="mail" onPress={resend} />
          </View>
        )}
        {u.google ? (
          <Txt size={13} color={C.muted}>
            {t('me.google')}
          </Txt>
        ) : null}
      </Card>

      <Card style={{ gap: 4 }}>
        <Txt w="bold" size={16} style={{ marginBottom: 4 }}>
          {t('me.emails')}
        </Txt>
        {PREFS.map(([k, label]) => (
          <SwitchRow key={k} label={t(label)} value={!!u[k]} onChange={(v) => setPref(k, v)} testID={'pref-' + k} />
        ))}
        {saving ? (
          <Txt size={12} color={C.muted}>
            {t('app.loading')}
          </Txt>
        ) : null}
      </Card>

      <Card style={{ gap: 12 }}>
        <Txt w="bold" size={16}>
          {t('app.myStories')}
        </Txt>
        {stories.length ? (
          stories.map((st) => (
            <Pressable
              key={st.id}
              onPress={() => router.push({ pathname: '/story/[qid]', params: { qid: String(st.qid) } })}
              accessibilityRole="button"
              style={a.story}>
              <Row style={{ justifyContent: 'space-between' }}>
                {QBY[st.qid] ? <CatChip cat={QBY[st.qid].cat} /> : <View />}
                <Txt size={12} color={st.status === 'published' ? C.pos600 : C.muted}>
                  {t('st.status.' + (st.status || 'published'))}
                </Txt>
              </Row>
              <Txt w="medium" size={14} color={C.inkSoft} numberOfLines={2}>
                {qt(QBY[st.qid])}
              </Txt>
              <Txt auto size={15} numberOfLines={3}>
                {st.exp}
              </Txt>
            </Pressable>
          ))
        ) : (
          <Txt size={14} color={C.muted}>
            {t('app.noStories')}
          </Txt>
        )}
      </Card>

      <Btn kind="line" label={t('me.logout')} icon="log-out" onPress={logout} testID="logout" />

      <Card style={{ gap: 10, borderColor: C.neg50 }}>
        <Pressable onPress={() => setDelOpen(!delOpen)} accessibilityRole="button">
          <Row style={{ justifyContent: 'space-between' }}>
            <Txt w="bold" size={15} color={C.neg600}>
              {t('me.delete')}
            </Txt>
            <Icon name={delOpen ? 'chevron-up' : 'chevron-down'} color={C.neg600} />
          </Row>
        </Pressable>
        {delOpen ? (
          <View style={{ gap: 10 }}>
            <Txt size={14} color={C.inkSoft}>
              {t(u.has_pass ? 'me.delete.p' : 'me.delete.g')}
            </Txt>
            {u.has_pass ? <Field label={t('app.pass.confirm')} value={pass} onChangeText={setPass} secureTextEntry autoCapitalize="none" /> : null}
            <ErrorText text={err} />
            <Btn kind="danger" label={t('me.delete.btn')} icon="trash-2" onPress={del} loading={busy} disabled={u.has_pass && !pass} />
          </View>
        ) : null}
      </Card>
    </>
  );
}

const a = StyleSheet.create({
  link: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingVertical: 12 },
  avatar: { width: 52, height: 52, borderRadius: 26, backgroundColor: C.pos, alignItems: 'center', justifyContent: 'center' },
  story: { gap: 6, padding: 12, borderRadius: R.md, backgroundColor: C.paper50, borderWidth: 1, borderColor: C.paper200 },
});
