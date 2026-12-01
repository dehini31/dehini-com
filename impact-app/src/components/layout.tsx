/** Mise en page commune : écran avec en-tête, champs de formulaire, interrupteurs, messages. */
import { useRouter } from 'expo-router';
import { useEffect, useState, type ReactNode } from 'react';
import { Animated, Pressable, ScrollView, StyleSheet, Switch, TextInput, View, type ScrollViewProps, type TextInputProps } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { useApp } from '@/lib/store';
import { C, R } from '@/lib/theme';
import { onToast, type ToastMsg } from '@/lib/toast';

import { Icon, isArabic, Row, Txt, useFont } from './ui';

/** En-tête d'un écran secondaire : retour + titre. */
export function Header({ title, right }: { title?: string; right?: ReactNode }) {
  const router = useRouter();
  const { t } = useApp();
  const insets = useSafeAreaInsets();
  return (
    <View style={[l.head, { paddingTop: insets.top + 6 }]}>
      <Pressable
        accessibilityRole="button"
        accessibilityLabel={t('app.back')}
        onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))}
        style={l.back}
        hitSlop={8}>
        <Icon name="arrow-left" size={22} flip />
      </Pressable>
      <Txt w="display" size={18} numberOfLines={1} style={{ flex: 1 }}>
        {title || ''}
      </Txt>
      {right}
    </View>
  );
}

/** Écran qui défile, avec marges et zone de sécurité (encoche, barre du bas). */
export function Page({ children, header, top = true, refresh, ...rest }: ScrollViewProps & { header?: ReactNode; top?: boolean; refresh?: ReactNode }) {
  const insets = useSafeAreaInsets();
  return (
    <View style={{ flex: 1, backgroundColor: C.paper50 }}>
      {header}
      <ScrollView
        keyboardShouldPersistTaps="handled"
        contentContainerStyle={{ padding: 16, paddingTop: header || !top ? 16 : insets.top + 12, paddingBottom: 32, gap: 16 }}
        {...rest}>
        {children}
      </ScrollView>
    </View>
  );
}

export function Field({ label, hint, ...props }: TextInputProps & { label: string; hint?: string }) {
  const { rtl } = useApp();
  // Le texte s'aligne selon ce qui est écrit (un récit en français dans l'interface arabe reste à gauche).
  const v = typeof props.value === 'string' ? props.value : '';
  const right = v.trim() ? isArabic(v) : rtl;
  const font = useFont();
  const [focus, setFocus] = useState(false);
  return (
    <View style={{ gap: 6 }}>
      <Txt w="bold" size={14}>
        {label}
      </Txt>
      <TextInput
        placeholderTextColor={C.muted2}
        {...props}
        onFocus={(e) => {
          setFocus(true);
          props.onFocus?.(e);
        }}
        onBlur={(e) => {
          setFocus(false);
          props.onBlur?.(e);
        }}
        style={[
          l.input,
          { fontFamily: font('regular'), textAlign: right ? 'right' : 'left', writingDirection: right ? 'rtl' : 'ltr', borderColor: focus ? C.cobalt : C.paper200 },
          props.multiline && { minHeight: 110, textAlignVertical: 'top', paddingTop: 12 },
          props.style,
        ]}
      />
      {hint ? (
        <Txt size={12} color={C.muted}>
          {hint}
        </Txt>
      ) : null}
    </View>
  );
}

export function SwitchRow({ label, value, onChange, testID }: { label: string; value: boolean; onChange: (v: boolean) => void; testID?: string }) {
  return (
    <Pressable onPress={() => onChange(!value)} accessibilityRole="switch" accessibilityState={{ checked: value }} testID={testID}>
      <Row style={{ justifyContent: 'space-between', paddingVertical: 6 }} gap={12}>
        <Txt size={15} style={{ flex: 1 }}>
          {label}
        </Txt>
        {/* L'interrupteur garde le même dessin dans toutes les langues (en arabe, il débordait sur le texte). */}
        <View style={{ direction: 'ltr' }}>
          <Switch value={value} onValueChange={onChange} trackColor={{ true: C.pos, false: C.paper200 }} thumbColor="#fff" />
        </View>
      </Row>
    </Pressable>
  );
}

export function ErrorText({ text }: { text: string }) {
  if (!text) return null;
  return (
    <Row style={{ alignItems: 'flex-start' }} gap={6}>
      <Icon name="alert-circle" size={16} color={C.neg600} style={{ marginTop: 3 }} />
      <Txt size={14} color={C.neg600} style={{ flex: 1 }} testID="form-error">
        {text}
      </Txt>
    </Row>
  );
}

/** Bandeau « hors ligne ». */
export function OfflineBanner() {
  const { online, t } = useApp();
  if (online !== false) return null;
  return (
    <Row style={l.offline} gap={8}>
      <Icon name="wifi-off" size={16} color={C.inkSoft} />
      <Txt size={13} color={C.inkSoft} style={{ flex: 1 }}>
        {t('app.offline')}
      </Txt>
    </Row>
  );
}

/** Messages en bas de l'écran, au-dessus de la barre d'onglets. */
export function Toaster() {
  const insets = useSafeAreaInsets();
  const [msg, setMsg] = useState<ToastMsg | null>(null);
  const [op] = useState(() => new Animated.Value(0));
  useEffect(() => {
    let timer: ReturnType<typeof setTimeout>;
    const off = onToast((m) => {
      setMsg(m);
      op.setValue(0);
      Animated.timing(op, { toValue: 1, duration: 180, useNativeDriver: true }).start();
      clearTimeout(timer);
      timer = setTimeout(
        () => Animated.timing(op, { toValue: 0, duration: 220, useNativeDriver: true }).start(() => setMsg(null)),
        m.type === 'err' ? 5200 : 3600,
      );
    });
    return () => {
      off();
      clearTimeout(timer);
    };
  }, [op]);
  if (!msg) return null;
  const color = msg.type === 'err' ? C.neg : msg.type === 'info' ? C.cobalt : C.pos;
  return (
    <Animated.View pointerEvents="none" style={[l.toast, { bottom: insets.bottom + 74, opacity: op }]} testID="toast">
      <Icon name={msg.type === 'err' ? 'alert-circle' : msg.type === 'info' ? 'info' : 'check-circle'} size={18} color={color} />
      <Txt size={14} color="#fff" style={{ flex: 1 }}>
        {msg.text}
      </Txt>
    </Animated.View>
  );
}

const l = StyleSheet.create({
  head: { flexDirection: 'row', alignItems: 'center', gap: 10, paddingHorizontal: 12, paddingBottom: 10, backgroundColor: C.paper50, borderBottomWidth: 1, borderBottomColor: C.paper200 },
  back: { width: 40, height: 40, borderRadius: 20, alignItems: 'center', justifyContent: 'center', backgroundColor: '#fff', borderWidth: 1, borderColor: C.paper200 },
  input: { minHeight: 50, borderWidth: 1.5, borderRadius: 14, paddingHorizontal: 14, fontSize: 16, color: C.ink, backgroundColor: '#fff' },
  offline: { backgroundColor: C.paper100, borderRadius: R.md, padding: 12, alignItems: 'flex-start' },
  toast: {
    position: 'absolute',
    left: 16,
    right: 16,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: C.ink,
    borderRadius: R.md,
    paddingHorizontal: 16,
    paddingVertical: 14,
  },
});
