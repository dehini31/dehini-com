/**
 * Notifications push (expo-notifications). Le serveur les envoie par le service push d'Expo
 * (impact/lib/push.php) : question du jour, nouveau message, j'aime, nouvelle expérience positive.
 *
 * À savoir : sur Android, Expo Go ne reçoit plus les notifications push (depuis le SDK 53). Il faut
 * l'application installée (APK « preview » ou version du store), et sur Android le fichier Firebase
 * google-services.json (voir README).
 */
import Constants from 'expo-constants';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import { Platform } from 'react-native';

export const PUSH_SUPPORTED = Platform.OS !== 'web';

// Notification reçue pendant que l'application est ouverte : affichée en bandeau, sans son.
if (PUSH_SUPPORTED) {
  Notifications.setNotificationHandler({
    handleNotification: async () => ({ shouldPlaySound: false, shouldSetBadge: false, shouldShowBanner: true, shouldShowList: true }),
  });
}

export type PushError = 'unsupported' | 'denied' | 'unavailable';
export type PushResult = { token: string } | { error: PushError };

/**
 * Jeton Expo de ce téléphone. ask = true : demande l'autorisation si elle n'a pas encore été refusée.
 * - unsupported : pas un vrai téléphone (web, simulateur) ;
 * - denied      : notifications refusées (à autoriser dans les réglages du téléphone) ;
 * - unavailable : pas de jeton (Expo Go sur Android, projet pas encore relié à Expo, réseau…).
 */
export async function getPushToken(ask: boolean): Promise<PushResult> {
  if (!PUSH_SUPPORTED || !Device.isDevice) return { error: 'unsupported' };
  try {
    if (Platform.OS === 'android') {
      await Notifications.setNotificationChannelAsync('default', {
        name: 'Défi Impact',
        // eslint-disable-next-line import/namespace -- réexporté par expo-notifications (vérifié par TypeScript)
        importance: Notifications.AndroidImportance.HIGH,
        lightColor: '#17b26a',
      });
    }
    let perm = await Notifications.getPermissionsAsync();
    if (!perm.granted && ask && perm.canAskAgain) perm = await Notifications.requestPermissionsAsync();
    if (!perm.granted) return { error: 'denied' };
    const extra = Constants.expoConfig?.extra as { eas?: { projectId?: string } } | undefined;
    const projectId = extra?.eas?.projectId ?? Constants.easConfig?.projectId;
    if (!projectId) return { error: 'unavailable' };
    const t = await Notifications.getExpoPushTokenAsync({ projectId });
    return { token: t.data };
  } catch {
    return { error: 'unavailable' };
  }
}

/** Ce qu'une notification demande d'ouvrir : un écran de l'application ou une page du site. */
export type PushTarget = { url?: string; web?: string };
export function targetOf(n: Notifications.Notification): PushTarget {
  const d = (n.request.content.data ?? {}) as Record<string, unknown>;
  return {
    url: typeof d.url === 'string' && d.url.startsWith('/') ? d.url : undefined,
    web: typeof d.web === 'string' && /^[a-z-]+$/.test(d.web) ? d.web : undefined,
  };
}

/** Appelle f pour la notification qui a ouvert l'application, puis pour chaque notification touchée. */
export function onNotificationTap(f: (t: PushTarget) => void): () => void {
  if (!PUSH_SUPPORTED) return () => {};
  // Application ouverte par une notification : on laisse d'abord la navigation se monter.
  const last = Notifications.getLastNotificationResponse();
  const timer = last?.notification
    ? setTimeout(() => {
        f(targetOf(last.notification));
        Notifications.clearLastNotificationResponse();
      }, 300)
    : null;
  const sub = Notifications.addNotificationResponseReceivedListener((r) => {
    f(targetOf(r.notification));
    Notifications.clearLastNotificationResponse();
  });
  return () => {
    if (timer) clearTimeout(timer);
    sub.remove();
  };
}
