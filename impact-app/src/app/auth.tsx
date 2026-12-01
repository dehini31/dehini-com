import { useLocalSearchParams, useRouter, type Href } from 'expo-router';
import { useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, View } from 'react-native';

import { ErrorText, Field, Header, Page, SwitchRow } from '@/components/layout';
import { Btn, Card, Pill, Row, Txt } from '@/components/ui';
import { api } from '@/lib/api';
import { errText, useApp } from '@/lib/store';
import { C } from '@/lib/theme';
import { toast } from '@/lib/toast';

type Mode = 'login' | 'signup' | 'forgot';

/** Connexion, création de compte et mot de passe oublié (mêmes comptes que le site). */
export default function Auth() {
  const app = useApp();
  const { t } = app;
  const router = useRouter();
  const params = useLocalSearchParams<{ mode?: string; next?: string }>();
  const [mode, setMode] = useState<Mode>(params.mode === 'login' || params.mode === 'forgot' ? params.mode : 'signup');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [optDaily, setOptDaily] = useState(true);
  const [optDigest, setOptDigest] = useState(true);
  const [err, setErr] = useState('');
  const [busy, setBusy] = useState(false);
  const [sent, setSent] = useState(false);

  const finish = () => {
    // Après connexion : retour à l'écran qui l'a demandée (par ex. l'écriture d'un récit).
    if (params.next && params.next.startsWith('/')) router.replace(params.next as Href);
    else if (router.canGoBack()) router.back();
    else router.replace('/');
  };

  const submit = async () => {
    setErr('');
    setBusy(true);
    try {
      if (mode === 'signup') {
        const d = await app.signup({ name: name.trim(), email: email.trim(), password, opt_daily: optDaily, opt_digest: optDigest });
        toast(t('au.welcome', { name: d.user.name }) + (d.user.verified ? '' : ' ' + t('au.verifyHint')));
        finish();
      } else if (mode === 'login') {
        const d = await app.login({ email: email.trim(), password });
        toast(t('au.hello', { name: d.user.name }));
        finish();
      } else {
        await api('forgot', { body: { email: email.trim(), lang: app.lang } });
        setSent(true);
      }
    } catch (e) {
      setErr(errText(t, e));
    }
    setBusy(false);
  };

  return (
    <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <Page header={<Header title={t(mode === 'signup' ? 'au.signup' : mode === 'login' ? 'au.login' : 'au.forgot.t')} />}>
        {mode !== 'forgot' ? (
          <Row gap={8}>
            <Pill label={t('au.signup')} on={mode === 'signup'} onPress={() => setMode('signup')} />
            <Pill label={t('au.login')} on={mode === 'login'} onPress={() => setMode('login')} />
          </Row>
        ) : null}

        <Card style={{ gap: 14 }}>
          {mode === 'signup' ? (
            <Txt size={14} color={C.inkSoft}>
              {t(params.next ? 'au.toPublish' : 'au.intro')}
            </Txt>
          ) : null}
          {mode === 'forgot' ? (
            <Txt size={14} color={C.inkSoft}>
              {t('au.forgot.p')}
            </Txt>
          ) : null}

          {mode === 'signup' ? <Field label={t('au.name')} value={name} onChangeText={setName} autoComplete="given-name" maxLength={40} testID="f-name" /> : null}
          <Field
            label={t('au.email')}
            value={email}
            onChangeText={setEmail}
            autoCapitalize="none"
            autoComplete="email"
            keyboardType="email-address"
            textContentType="emailAddress"
            testID="f-email"
          />
          {mode !== 'forgot' ? (
            <Field
              label={t('au.pass')}
              hint={mode === 'signup' ? t('au.pass.hint') : undefined}
              value={password}
              onChangeText={setPassword}
              secureTextEntry
              autoCapitalize="none"
              autoComplete={mode === 'signup' ? 'new-password' : 'current-password'}
              textContentType={mode === 'signup' ? 'newPassword' : 'password'}
              onSubmitEditing={submit}
              testID="f-pass"
            />
          ) : null}
          {mode === 'signup' ? (
            <View>
              <SwitchRow label={t('au.optDaily')} value={optDaily} onChange={setOptDaily} />
              <SwitchRow label={t('au.optDigest')} value={optDigest} onChange={setOptDigest} />
            </View>
          ) : null}

          <ErrorText text={err} />
          {sent ? (
            <Txt size={14} color={C.pos600} testID="forgot-sent">
              {t('au.forgot.sent')}
            </Txt>
          ) : (
            <Btn
              kind={mode === 'signup' ? 'pos' : 'ink'}
              label={t(mode === 'signup' ? 'au.submit.signup' : mode === 'login' ? 'au.submit.login' : 'au.forgot.submit')}
              onPress={submit}
              loading={busy}
              testID="auth-submit"
            />
          )}

          {mode === 'login' ? (
            <Pressable onPress={() => setMode('forgot')} accessibilityRole="button">
              <Txt w="bold" size={14} color={C.cobalt} center>
                {t('au.forgot')}
              </Txt>
            </Pressable>
          ) : null}
          {mode === 'forgot' ? (
            <Pressable
              onPress={() => {
                setSent(false);
                setMode('login');
              }}
              accessibilityRole="button">
              <Txt w="bold" size={14} color={C.cobalt} center>
                {t('au.back')}
              </Txt>
            </Pressable>
          ) : null}
        </Card>

        {mode === 'signup' ? (
          <Txt size={12} color={C.muted} center>
            {t('au.terms')}
          </Txt>
        ) : null}
      </Page>
    </KeyboardAvoidingView>
  );
}
