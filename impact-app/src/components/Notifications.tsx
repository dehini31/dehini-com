import { useState } from 'react';
import { Linking, View } from 'react-native';

import { SwitchRow } from '@/components/layout';
import { Btn, Card, Icon, Row, Txt } from '@/components/ui';
import { PUSH_SUPPORTED, type PushError } from '@/lib/push';
import { useApp } from '@/lib/store';
import { C } from '@/lib/theme';
import { toast } from '@/lib/toast';

const ERR: Record<PushError, string> = { unsupported: 'nt.unsupported', denied: 'nt.denied', unavailable: 'nt.unavailable' };

/** Activer les notifications ; renvoie le message d'erreur à afficher (ou ''). */
export function useEnablePush() {
  const app = useApp();
  const [error, setError] = useState<PushError | null>(null);
  const [busy, setBusy] = useState(false);
  const enable = async () => {
    setBusy(true);
    const r = await app.enablePush();
    setBusy(false);
    if ('token' in r) {
      setError(null);
      toast(app.t('nt.ok'));
      return true;
    }
    setError(r.error);
    return false;
  };
  return { enable, error, busy };
}

function ErrorBox({ error }: { error: PushError }) {
  const { t } = useApp();
  return (
    <View style={{ gap: 8 }}>
      <Row gap={6} style={{ alignItems: 'flex-start' }}>
        <Icon name="alert-circle" size={16} color={C.pro} style={{ marginTop: 3 }} />
        <Txt size={13} color={C.inkSoft} style={{ flex: 1 }} testID="push-error">
          {t(ERR[error])}
        </Txt>
      </Row>
      {error === 'denied' ? <Btn small kind="line" icon="settings" label={t('nt.settings')} onPress={() => Linking.openSettings().catch(() => {})} /> : null}
    </View>
  );
}

/** Carte « Notifications » de l'onglet Compte : activer, choisir quoi recevoir, désactiver. */
export function NotificationsCard() {
  const app = useApp();
  const { t, S } = app;
  const { enable, error, busy } = useEnablePush();
  const p = S.push;
  return (
    <Card style={{ gap: 10 }}>
      <Row gap={8}>
        <Icon name="bell" color={C.pos600} />
        <Txt w="bold" size={16}>
          {t('nt.title')}
        </Txt>
      </Row>
      {!PUSH_SUPPORTED ? (
        <Txt size={14} color={C.muted}>
          {t('nt.unsupported')}
        </Txt>
      ) : p.on ? (
        <>
          <SwitchRow label={t('nt.daily')} value={p.daily} onChange={(v) => app.setPushPrefs({ daily: v })} testID="push-daily" />
          <SwitchRow label={t('nt.activity')} value={p.activity} onChange={(v) => app.setPushPrefs({ activity: v })} testID="push-activity" />
          <Btn small kind="ghost" icon="bell-off" label={t('nt.off')} onPress={app.disablePush} />
          {p.token ? (
            <View style={{ gap: 2 }}>
              <Txt size={11} color={C.muted2}>
                {t('nt.token')}
              </Txt>
              <Txt size={11} color={C.muted} selectable style={{ writingDirection: 'ltr', textAlign: 'left' }}>
                {p.token}
              </Txt>
            </View>
          ) : null}
        </>
      ) : (
        <>
          <Txt size={14} color={C.inkSoft}>
            {t('nt.p')}
          </Txt>
          <Btn kind="pos" icon="bell" label={t('nt.on')} onPress={enable} loading={busy} testID="push-enable" />
          {error ? <ErrorBox error={error} /> : null}
        </>
      )}
    </Card>
  );
}

/** Proposition sur l'accueil, une seule fois, après la première réponse. */
export function PushPrompt() {
  const app = useApp();
  const { t, S } = app;
  const { enable, error, busy } = useEnablePush();
  if (!PUSH_SUPPORTED || S.push.on || (S.push.asked && !error)) return null;
  return (
    <Card style={{ gap: 10, borderColor: C.pos100, backgroundColor: C.pos50 }}>
      <Row gap={8}>
        <Icon name="bell" color={C.pos600} />
        <Txt w="bold" size={16} style={{ flex: 1 }}>
          {t('nt.ask.t')}
        </Txt>
      </Row>
      <Txt size={14} color={C.ink3}>
        {t('nt.ask.p')}
      </Txt>
      {error ? (
        <ErrorBox error={error} />
      ) : (
        <Row gap={8}>
          <Btn small kind="pos" label={t('nt.on')} icon="bell" onPress={enable} loading={busy} style={{ flex: 1 }} />
          <Btn small kind="ghost" label={t('nt.later')} onPress={() => app.setPushPrefs({ asked: true })} />
        </Row>
      )}
    </Card>
  );
}
