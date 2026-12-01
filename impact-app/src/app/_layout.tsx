import { BricolageGrotesque_600SemiBold } from '@expo-google-fonts/bricolage-grotesque/600SemiBold';
import { BricolageGrotesque_800ExtraBold } from '@expo-google-fonts/bricolage-grotesque/800ExtraBold';
import { DMSans_400Regular } from '@expo-google-fonts/dm-sans/400Regular';
import { DMSans_500Medium } from '@expo-google-fonts/dm-sans/500Medium';
import { DMSans_700Bold } from '@expo-google-fonts/dm-sans/700Bold';
import { ReadexPro_400Regular } from '@expo-google-fonts/readex-pro/400Regular';
import { ReadexPro_500Medium } from '@expo-google-fonts/readex-pro/500Medium';
import { ReadexPro_700Bold } from '@expo-google-fonts/readex-pro/700Bold';
import { useFonts } from 'expo-font';
import { Stack, useRouter, type Href } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import * as WebBrowser from 'expo-web-browser';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';
import { I18nManager, Platform, View } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';

import { Toaster } from '@/components/layout';
import { SITE_URL } from '@/lib/api';
import { onNotificationTap } from '@/lib/push';
import { AppProvider, useApp } from '@/lib/store';
import { C } from '@/lib/theme';

SplashScreen.preventAutoHideAsync().catch(() => {});

// Le sens de lecture est géré par l'application (langue choisie), jamais par celle du téléphone :
// dans Expo Go, un téléphone en arabe retournerait sinon toute l'interface une deuxième fois.
if (Platform.OS !== 'web') {
  if (I18nManager.isRTL) {
    I18nManager.allowRTL(false);
    I18nManager.forceRTL(false);
  }
  I18nManager.swapLeftAndRightInRTL(false);
}

/** Toucher une notification ouvre l'écran visé (ou, pour les messages, la page du site). */
function NotificationRouter() {
  const router = useRouter();
  const { lang } = useApp();
  useEffect(
    () =>
      onNotificationTap((target) => {
        if (target.url) router.push(target.url as Href);
        else if (target.web) WebBrowser.openBrowserAsync(SITE_URL + (lang === 'fr' ? '' : '?lang=' + lang) + '#' + target.web).catch(() => {});
      }),
    [router, lang],
  );
  return null;
}

function Root() {
  const { ready, rtl } = useApp();
  const [fonts, fontError] = useFonts({
    BricolageGrotesque_600SemiBold,
    BricolageGrotesque_800ExtraBold,
    DMSans_400Regular,
    DMSans_500Medium,
    DMSans_700Bold,
    ReadexPro_400Regular,
    ReadexPro_500Medium,
    ReadexPro_700Bold,
  });
  const go = ready && (fonts || !!fontError);
  useEffect(() => {
    if (go) SplashScreen.hideAsync().catch(() => {});
  }, [go]);
  if (!go) return null;
  return (
    // Le sens de lecture suit la langue choisie dans l'application (arabe : de droite à gauche).
    <View style={{ flex: 1, direction: rtl ? 'rtl' : 'ltr', backgroundColor: C.paper50 }}>
      <StatusBar style="dark" />
      <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: C.paper50 } }}>
        <Stack.Screen name="(tabs)" />
        <Stack.Screen name="question/[id]" />
        <Stack.Screen name="story/[qid]" />
        <Stack.Screen name="monde" />
        <Stack.Screen name="auth" options={{ presentation: 'modal' }} />
      </Stack>
      <Toaster />
      <NotificationRouter />
    </View>
  );
}

export default function RootLayout() {
  return (
    <SafeAreaProvider>
      <AppProvider>
        <Root />
      </AppProvider>
    </SafeAreaProvider>
  );
}
