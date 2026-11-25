import Ionicons from '@expo/vector-icons/Ionicons';
import { router } from 'expo-router';
import { Pressable, Text, View } from 'react-native';

import { useStore } from '@/lib/store';
import { colors, fonts, radius } from '@/lib/theme';

/** Barra flotante con lo elegido y «Continuar» al formulario (igual que en la web). */
export function SelectionBar({ bottom = 12 }: { bottom?: number }) {
  const { selectedCount, clearSelection } = useStore();
  if (selectedCount === 0) return null;

  return (
    <View style={{ position: 'absolute', left: 16, right: 16, bottom }} pointerEvents="box-none">
      <View
        style={{
          flexDirection: 'row',
          alignItems: 'center',
          gap: 12,
          backgroundColor: colors.ink,
          borderRadius: radius.lg,
          padding: 10,
          paddingLeft: 18,
          shadowColor: '#000',
          shadowOpacity: 0.25,
          shadowRadius: 16,
          shadowOffset: { width: 0, height: 8 },
          elevation: 10,
        }}
      >
        <View style={{ flex: 1 }}>
          <Text style={{ color: colors.white, fontFamily: fonts.semibold, fontSize: 14 }}>
            {selectedCount} {selectedCount === 1 ? 'elegido' : 'elegidos'}
          </Text>
          <Pressable accessibilityRole="button" onPress={clearSelection} hitSlop={8}>
            <Text style={{ color: 'rgba(255,255,255,0.7)', fontFamily: fonts.regular, fontSize: 12, textDecorationLine: 'underline' }}>Quitar todos</Text>
          </Pressable>
        </View>
        <Pressable
          accessibilityRole="button"
          onPress={() => router.push('/solicitar')}
          style={{ flexDirection: 'row', alignItems: 'center', gap: 6, backgroundColor: colors.brand, borderRadius: radius.md, minHeight: 46, paddingHorizontal: 18 }}
        >
          <Text style={{ color: colors.white, fontFamily: fonts.semibold, fontSize: 15 }}>Continuar</Text>
          <Ionicons name="arrow-forward" size={18} color={colors.white} />
        </Pressable>
      </View>
    </View>
  );
}
