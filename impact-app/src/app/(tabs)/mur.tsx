import { useCallback, useEffect, useRef, useState } from 'react';
import { ActivityIndicator, FlatList, RefreshControl, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { OfflineBanner } from '@/components/layout';
import { StoryCard } from '@/components/StoryCard';
import { Card, Icon, Rich, Txt } from '@/components/ui';
import { api, type Story } from '@/lib/api';
import { useApp } from '@/lib/store';
import { C } from '@/lib/theme';

const PAGE = 10;

/** Le mur : les derniers impacts positifs partagés, chargés par pages en descendant. */
export default function Mur() {
  const { t, S, online } = useApp();
  const insets = useSafeAreaInsets();
  const [items, setItems] = useState<Story[]>([]);
  const [total, setTotal] = useState(0);
  const [loading, setLoading] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [failed, setFailed] = useState(false);
  const busy = useRef(false);
  const itemsRef = useRef<Story[]>([]);
  useEffect(() => {
    itemsRef.current = items;
  }, [items]);

  const load = useCallback(async (more: boolean) => {
    if (busy.current) return;
    busy.current = true;
    try {
      const d = await api<{ items: Story[]; total: number }>('feed', { params: { offset: more ? itemsRef.current.length : 0, limit: PAGE } });
      setItems((cur) => {
        const base = more ? cur : [];
        return [...base, ...d.items.filter((x) => !base.some((y) => y.id === x.id))];
      });
      setTotal(d.total);
      setFailed(false);
    } catch {
      setFailed(true);
    } finally {
      busy.current = false;
      setLoading(false);
      setRefreshing(false);
    }
  }, []);
  useEffect(() => {
    load(false);
  }, [load, S.user]);

  const shown = items.filter((x) => !S.reported[x.id]);
  return (
    <FlatList
      testID="wall-list"
      style={{ flex: 1, backgroundColor: C.paper50 }}
      contentContainerStyle={{ padding: 16, paddingTop: insets.top + 12, gap: 12, paddingBottom: 32 }}
      data={shown}
      keyExtractor={(x) => String(x.id)}
      renderItem={({ item }) => <StoryCard story={item} showQ />}
      refreshControl={
        <RefreshControl
          refreshing={refreshing}
          tintColor={C.pos}
          colors={[C.pos]}
          onRefresh={() => {
            setRefreshing(true);
            load(false);
          }}
        />
      }
      onEndReachedThreshold={0.4}
      onEndReached={() => {
        if (items.length < total && !busy.current) {
          setLoading(true);
          load(true);
        }
      }}
      ListHeaderComponent={
        <View style={{ gap: 8, marginBottom: 4 }}>
          <Txt w="bold" size={12} color={C.pos600} style={{ textTransform: 'uppercase', letterSpacing: 0.8 }}>
            {t('wall.kicker')}
          </Txt>
          <Rich text={t('wall.title')} w="display" size={26} />
          <Txt size={15} color={C.inkSoft}>
            {t('wall.sub')}
          </Txt>
          <OfflineBanner />
        </View>
      }
      ListEmptyComponent={
        refreshing || (!failed && online === null) ? (
          <ActivityIndicator color={C.pos} style={{ marginTop: 30 }} />
        ) : (
          <Card style={{ alignItems: 'center', gap: 10, paddingVertical: 28 }}>
            <Icon name="message-square" size={28} color={C.muted2} />
            <Txt size={15} color={C.inkSoft} center>
              {t(failed ? 'err.network' : 'wall.empty')}
            </Txt>
          </Card>
        )
      }
      ListFooterComponent={loading ? <ActivityIndicator color={C.pos} style={{ marginVertical: 16 }} /> : undefined}
    />
  );
}
