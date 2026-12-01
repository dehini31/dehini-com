import Feather from '@expo/vector-icons/Feather';
import { Tabs } from 'expo-router';
import type { ColorValue } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { useFont } from '@/components/ui';
import { useApp } from '@/lib/store';
import { C } from '@/lib/theme';

type IconName = React.ComponentProps<typeof Feather>['name'];
const icon = (name: IconName) =>
  function TabIcon({ color, size }: { color: ColorValue; size: number }) {
    return <Feather name={name} size={size - 2} color={color as string} />;
  };

export default function TabLayout() {
  const { t, S } = useApp();
  const font = useFont();
  const insets = useSafeAreaInsets();
  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: C.pos600,
        tabBarInactiveTintColor: C.muted,
        // Hauteur explicite : les libellés ne sont pas coupés sur les téléphones sans marge en bas.
        tabBarStyle: { backgroundColor: '#fff', borderTopColor: C.paper200, height: 68 + insets.bottom, paddingTop: 6, paddingBottom: Math.max(insets.bottom, 8) },
        tabBarLabelStyle: { fontFamily: font('medium'), fontSize: 11, lineHeight: 15 },
      }}>
      <Tabs.Screen name="index" options={{ title: t('tab.home'), tabBarIcon: icon('home') }} />
      <Tabs.Screen name="defi" options={{ title: t('tab.quiz'), tabBarIcon: icon('play-circle'), tabBarButtonTestID: 'tab-defi' }} />
      <Tabs.Screen name="resultat" options={{ title: t('tab.results'), tabBarIcon: icon('pie-chart'), tabBarButtonTestID: 'tab-resultat' }} />
      <Tabs.Screen name="mur" options={{ title: t('tab.wall'), tabBarIcon: icon('message-square'), tabBarButtonTestID: 'tab-mur' }} />
      <Tabs.Screen
        name="compte"
        options={{ title: S.user ? S.user.name : t('tab.account'), tabBarIcon: icon('user'), tabBarButtonTestID: 'tab-compte' }}
      />
    </Tabs>
  );
}
