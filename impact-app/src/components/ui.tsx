import Feather from '@expo/vector-icons/Feather';
import { type ComponentProps, type ReactNode } from 'react';
import { ActivityIndicator, Pressable, StyleSheet, Text, View, type StyleProp, type TextProps, type TextStyle, type ViewStyle } from 'react-native';

import { useApp } from '@/lib/store';
import { C, F, R } from '@/lib/theme';

export type IconName = ComponentProps<typeof Feather>['name'];

/** Texte écrit en arabe (pour aligner les récits selon leur propre langue, pas celle de l'interface). */
export const isArabic = (s: string) => /[؀-ۿ]/.test(s);

type Weight = 'regular' | 'medium' | 'bold' | 'display';
export type TxtProps = TextProps & {
  w?: Weight;
  size?: number;
  color?: string;
  center?: boolean;
  /** aligne selon la langue du texte lui-même (contenu écrit par les participants) */
  auto?: boolean;
  lh?: number;
};

export function useFont() {
  const { lang } = useApp();
  return (w: Weight = 'regular'): string => {
    if (lang === 'ar') return w === 'regular' ? F.ar : w === 'medium' ? F.arMedium : F.arBold;
    return w === 'display' ? F.display : w === 'bold' ? F.bold : w === 'medium' ? F.medium : F.body;
  };
}

export function Txt({ w = 'regular', size = 16, color = C.ink, center, auto, lh, style, children, ...rest }: TxtProps) {
  const { rtl, lang } = useApp();
  const font = useFont();
  const text = typeof children === 'string' ? children : '';
  const right = auto ? isArabic(text) : rtl;
  const lineHeight = lh ?? Math.round(size * (w === 'display' ? (lang === 'ar' ? 1.4 : 1.15) : lang === 'ar' ? 1.7 : 1.5));
  return (
    <Text
      {...rest}
      style={[
        { fontFamily: font(w), fontSize: size, color, lineHeight, textAlign: center ? 'center' : right ? 'right' : 'left', writingDirection: right ? 'rtl' : 'ltr' },
        w === 'display' && lang !== 'ar' ? { letterSpacing: -0.4 } : null,
        style,
      ]}>
      {children}
    </Text>
  );
}

/** Texte traduit contenant <b>…</b> (gras) et <em>…</em> (mis en valeur en vert). */
export function Rich({ text, emColor = C.pos, ...props }: TxtProps & { text: string; emColor?: string }) {
  const font = useFont();
  const parts: ReactNode[] = [];
  const re = /<(b|em)>(.*?)<\/\1>/g;
  let last = 0;
  let m: RegExpExecArray | null;
  let i = 0;
  const clean = (s: string) => s.replace(/<[^>]+>/g, '');
  while ((m = re.exec(text))) {
    if (m.index > last) parts.push(clean(text.slice(last, m.index)));
    parts.push(
      <Text key={i++} style={m[1] === 'b' ? { fontFamily: font(props.w === 'display' ? 'display' : 'bold') } : { color: emColor }}>
        {clean(m[2])}
      </Text>,
    );
    last = m.index + m[0].length;
  }
  if (last < text.length) parts.push(clean(text.slice(last)));
  return <Txt {...props}>{parts}</Txt>;
}

/** Icônes qui indiquent une direction : retournées en arabe (lecture de droite à gauche). */
const DIRECTIONAL = new Set<IconName>(['arrow-left', 'arrow-right', 'chevron-left', 'chevron-right', 'chevrons-left', 'chevrons-right', 'log-out', 'send']);

/** Icône Feather ; les flèches se retournent en arabe (flip force le choix). */
export function Icon({ name, size = 20, color = C.ink, flip, style }: { name: IconName; size?: number; color?: string; flip?: boolean; style?: StyleProp<TextStyle> }) {
  const { rtl } = useApp();
  const turn = rtl && (flip ?? DIRECTIONAL.has(name));
  return <Feather name={name} size={size} color={color} style={[turn ? { transform: [{ scaleX: -1 }] } : null, style]} />;
}

type BtnKind = 'pos' | 'ink' | 'white' | 'line' | 'ghost' | 'danger';
const BTN: Record<BtnKind, { bg: string; fg: string; border?: string }> = {
  pos: { bg: C.pos, fg: '#fff' },
  ink: { bg: C.ink, fg: '#fff' },
  white: { bg: '#fff', fg: C.ink },
  line: { bg: '#fff', fg: C.ink, border: C.paper200 },
  ghost: { bg: 'transparent', fg: C.ink },
  danger: { bg: '#fff', fg: C.neg600, border: C.neg },
};

export function Btn({
  label,
  onPress,
  kind = 'ink',
  icon,
  iconEnd,
  loading,
  disabled,
  small,
  style,
  testID,
}: {
  label: string;
  onPress?: () => void;
  kind?: BtnKind;
  icon?: IconName;
  iconEnd?: IconName;
  loading?: boolean;
  disabled?: boolean;
  small?: boolean;
  style?: StyleProp<ViewStyle>;
  testID?: string;
}) {
  const k = BTN[kind];
  const off = disabled || loading;
  return (
    <Pressable
      testID={testID}
      accessibilityRole="button"
      accessibilityState={{ disabled: !!off, busy: !!loading }}
      onPress={off ? undefined : onPress}
      style={({ pressed }) => [
        s.btn,
        small && s.btnSmall,
        { backgroundColor: k.bg, borderColor: k.border || k.bg, opacity: off ? 0.55 : pressed ? 0.85 : 1 },
        kind === 'ghost' && { borderColor: 'transparent' },
        style,
      ]}>
      {loading ? <ActivityIndicator color={k.fg} size="small" /> : icon ? <Icon name={icon} size={small ? 16 : 18} color={k.fg} /> : null}
      <Txt w="bold" size={small ? 14 : 16} color={k.fg} numberOfLines={2} style={{ flexShrink: 1 }} center>
        {label}
      </Txt>
      {iconEnd && !loading ? <Icon name={iconEnd} size={small ? 16 : 18} color={k.fg} flip /> : null}
    </Pressable>
  );
}

export function Card({ children, style, dark }: { children: ReactNode; style?: StyleProp<ViewStyle>; dark?: boolean }) {
  return <View style={[s.card, dark && { backgroundColor: C.ink, borderColor: C.ink2 }, style]}>{children}</View>;
}

/** Pastille cliquable (filtres). */
export function Pill({ label, on, onPress, icon, color = C.ink }: { label: string; on: boolean; onPress: () => void; icon?: IconName; color?: string }) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ selected: on }}
      onPress={onPress}
      style={[s.pill, on ? { backgroundColor: color, borderColor: color } : null]}>
      {icon ? <Icon name={icon} size={15} color={on ? '#fff' : color} /> : null}
      <Txt w="bold" size={14} color={on ? '#fff' : C.ink}>
        {label}
      </Txt>
    </Pressable>
  );
}

export function Row({ children, style, gap = 8 }: { children: ReactNode; style?: StyleProp<ViewStyle>; gap?: number }) {
  return <View style={[{ flexDirection: 'row', alignItems: 'center', gap }, style]}>{children}</View>;
}

export function SectionTitle({ kicker, title }: { kicker?: string; title: string }) {
  return (
    <View style={{ gap: 4, marginBottom: 12 }}>
      {kicker ? (
        <Txt w="bold" size={12} color={C.pos600} style={{ textTransform: 'uppercase', letterSpacing: 0.8 }}>
          {kicker}
        </Txt>
      ) : null}
      <Rich text={title} w="display" size={24} />
    </View>
  );
}

export const s = StyleSheet.create({
  btn: {
    minHeight: 50,
    paddingHorizontal: 20,
    paddingVertical: 12,
    borderRadius: R.pill,
    borderWidth: 1.5,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  btnSmall: { minHeight: 40, paddingHorizontal: 14, paddingVertical: 8 },
  card: {
    backgroundColor: '#fff',
    borderRadius: R.lg,
    borderWidth: 1,
    borderColor: C.paper200,
    padding: 18,
  },
  pill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: R.pill,
    borderWidth: 1.5,
    borderColor: C.paper200,
    backgroundColor: '#fff',
  },
});
