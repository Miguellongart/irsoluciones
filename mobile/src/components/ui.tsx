import Ionicons from '@expo/vector-icons/Ionicons';
import { LinearGradient } from 'expo-linear-gradient';
import type { ReactNode } from 'react';
import {
  ActivityIndicator,
  Pressable,
  StyleSheet,
  Text,
  TextInput,
  View,
  type StyleProp,
  type TextInputProps,
  type TextProps,
  type ViewStyle,
} from 'react-native';

import type { IconName } from '@/lib/icons';
import { colors, fonts, gradient, radius } from '@/lib/theme';

export function Title({ style, ...props }: TextProps) {
  return <Text accessibilityRole="header" style={[styles.title, style]} {...props} />;
}

export function Heading({ style, ...props }: TextProps) {
  return <Text accessibilityRole="header" style={[styles.heading, style]} {...props} />;
}

export function Body({ style, muted, ...props }: TextProps & { muted?: boolean }) {
  return <Text style={[styles.body, muted && { color: colors.muted }, style]} {...props} />;
}

export function Card({ children, style, padded = true }: { children: ReactNode; style?: StyleProp<ViewStyle>; padded?: boolean }) {
  return <View style={[styles.card, padded && { padding: 16 }, style]}>{children}</View>;
}

export function GradientBox({ children, style }: { children: ReactNode; style?: StyleProp<ViewStyle> }) {
  return (
    <LinearGradient colors={gradient} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={style}>
      {children}
    </LinearGradient>
  );
}

type ButtonProps = {
  label: string;
  onPress: () => void;
  variant?: 'primary' | 'secondary' | 'whatsapp';
  icon?: IconName;
  loading?: boolean;
  disabled?: boolean;
  style?: StyleProp<ViewStyle>;
};

export function Button({ label, onPress, variant = 'primary', icon, loading, disabled, style }: ButtonProps) {
  const color = variant === 'secondary' ? colors.brandDeep : colors.white;
  const content = (
    <View style={styles.buttonInner}>
      {loading ? <ActivityIndicator color={color} /> : icon ? <Ionicons name={icon} size={20} color={color} /> : null}
      <Text style={[styles.buttonText, { color }]}>{label}</Text>
    </View>
  );

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ disabled: disabled || loading, busy: loading }}
      onPress={onPress}
      disabled={disabled || loading}
      style={({ pressed }) => [
        styles.button,
        variant === 'secondary' && styles.buttonSecondary,
        variant === 'whatsapp' && { backgroundColor: colors.whatsapp },
        (disabled || loading) && { opacity: 0.6 },
        pressed && { transform: [{ scale: 0.98 }] },
        style,
      ]}
    >
      {variant === 'primary' ? (
        <LinearGradient colors={gradient} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.buttonGradient}>
          {content}
        </LinearGradient>
      ) : (
        content
      )}
    </Pressable>
  );
}

type FieldProps = TextInputProps & { label: string; error?: string; hint?: string; optional?: boolean };

export function Field({ label, error, hint, optional, style, ...props }: FieldProps) {
  return (
    <View style={{ gap: 6 }}>
      <Text style={styles.label}>
        {label}
        {optional ? <Text style={{ color: colors.muted, fontFamily: fonts.regular }}> (opcional)</Text> : null}
      </Text>
      <TextInput
        placeholderTextColor="#8F98B5"
        accessibilityLabel={label}
        style={[styles.input, !!error && { borderColor: colors.danger }, style]}
        {...props}
      />
      {hint && !error ? <Text style={styles.hint}>{hint}</Text> : null}
      {error ? <FieldError message={error} /> : null}
    </View>
  );
}

export function FieldError({ message }: { message?: string }) {
  if (!message) return null;
  return (
    <Text accessibilityLiveRegion="polite" style={styles.error}>
      {message}
    </Text>
  );
}

type ChoiceProps = { label: string; options: { value: string; label: string }[]; value: string; onChange: (value: string) => void; error?: string };

/** Opciones como botones grandes (más fácil con el pulgar que un menú desplegable). */
export function Choice({ label, options, value, onChange, error }: ChoiceProps) {
  return (
    <View style={{ gap: 6 }} accessibilityRole="radiogroup" accessibilityLabel={label}>
      <Text style={styles.label}>{label}</Text>
      <View style={styles.chips}>
        {options.map((option) => {
          const selected = option.value === value;
          return (
            <Pressable
              key={option.value}
              accessibilityRole="radio"
              accessibilityState={{ selected }}
              onPress={() => onChange(option.value)}
              style={[styles.chip, selected && styles.chipSelected]}
            >
              <Text style={[styles.chipText, selected && { color: colors.brandDeep, fontFamily: fonts.semibold }]}>{option.label}</Text>
            </Pressable>
          );
        })}
      </View>
      <FieldError message={error} />
    </View>
  );
}

export function Notice({ children, tone = 'warning', icon = 'warning-outline' }: { children: ReactNode; tone?: 'warning' | 'info' | 'success'; icon?: IconName }) {
  const palette = {
    warning: { bg: colors.warningBg, fg: colors.warningText },
    info: { bg: '#EEF4FF', fg: colors.brandDeep },
    success: { bg: colors.successBg, fg: colors.successText },
  }[tone];
  return (
    <View style={[styles.notice, { backgroundColor: palette.bg }]} accessibilityRole="alert">
      <Ionicons name={icon} size={20} color={palette.fg} />
      <Text style={[styles.body, { flex: 1, color: palette.fg, fontSize: 14 }]}>{children}</Text>
    </View>
  );
}

export function IconBadge({ name, size = 48, inverted }: { name: IconName; size?: number; inverted?: boolean }) {
  return (
    <View
      style={{
        width: size,
        height: size,
        borderRadius: size / 3,
        alignItems: 'center',
        justifyContent: 'center',
        backgroundColor: inverted ? 'rgba(255,255,255,0.15)' : 'rgba(13,110,253,0.1)',
      }}
    >
      <Ionicons name={name} size={size / 2} color={inverted ? colors.white : colors.brand} />
    </View>
  );
}

export const styles = StyleSheet.create({
  title: { fontFamily: fonts.displayHeavy, fontSize: 26, lineHeight: 31, color: colors.ink },
  heading: { fontFamily: fonts.display, fontSize: 17, color: colors.ink },
  body: { fontFamily: fonts.regular, fontSize: 15, lineHeight: 22, color: colors.ink },
  card: { backgroundColor: colors.white, borderRadius: radius.lg, borderWidth: 1, borderColor: colors.line, overflow: 'hidden' },
  button: { minHeight: 52, borderRadius: radius.md, overflow: 'hidden', justifyContent: 'center' },
  buttonGradient: { minHeight: 52, justifyContent: 'center', paddingHorizontal: 20 },
  buttonSecondary: { backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line, paddingHorizontal: 20 },
  buttonInner: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, paddingHorizontal: 4 },
  buttonText: { fontFamily: fonts.semibold, fontSize: 16 },
  label: { fontFamily: fonts.semibold, fontSize: 14, color: colors.ink },
  input: {
    minHeight: 52,
    borderWidth: 1,
    borderColor: colors.line,
    borderRadius: radius.md,
    backgroundColor: colors.white,
    paddingHorizontal: 16,
    fontFamily: fonts.regular,
    fontSize: 16,
    color: colors.ink,
  },
  hint: { fontFamily: fonts.regular, fontSize: 13, color: colors.muted },
  error: { fontFamily: fonts.medium, fontSize: 13, color: colors.danger },
  chips: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: { minHeight: 44, paddingHorizontal: 16, justifyContent: 'center', borderRadius: radius.md, borderWidth: 1, borderColor: colors.line, backgroundColor: colors.white },
  chipSelected: { borderColor: colors.brand, backgroundColor: 'rgba(13,110,253,0.08)' },
  chipText: { fontFamily: fonts.medium, fontSize: 14, color: colors.ink },
  notice: { flexDirection: 'row', gap: 10, padding: 12, borderRadius: radius.md, alignItems: 'flex-start' },
});
