import Ionicons from '@expo/vector-icons/Ionicons';
import { Pressable, Text, View } from 'react-native';

import { useStore } from '@/lib/store';
import { colors, fonts } from '@/lib/theme';
import type { Category, Service } from '@/lib/types';

/** Fila con casilla para elegir un servicio. */
export function ServiceRow({ service }: { service: Service }) {
  const { selection, toggleService } = useStore();
  const checked = selection.services.includes(service.id);

  return (
    <Pressable
      accessibilityRole="checkbox"
      accessibilityState={{ checked }}
      onPress={() => toggleService(service.id)}
      style={[rowStyle, checked && { backgroundColor: 'rgba(13,110,253,0.05)' }]}
    >
      <Box checked={checked} />
      <View style={{ flex: 1 }}>
        <Text style={{ fontFamily: fonts.regular, fontSize: 15, color: colors.ink }}>{service.name}</Text>
        {service.description ? (
          <Text numberOfLines={1} style={{ fontFamily: fonts.regular, fontSize: 12, color: colors.muted }}>
            {service.description}
          </Text>
        ) : null}
      </View>
      {!service.is_active ? (
        <Text style={{ fontFamily: fonts.semibold, fontSize: 11, color: '#475569', backgroundColor: '#F1F5F9', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 99, overflow: 'hidden' }}>
          A consultar
        </Text>
      ) : null}
    </Pressable>
  );
}

/** «Otro trabajo / no encuentro mi servicio»: consulta general del rubro. */
export function ConsultRow({ category }: { category: Category }) {
  const { selection, toggleCategory } = useStore();
  const checked = selection.categories.includes(category.id);
  const empty = category.services.length === 0;

  return (
    <Pressable
      accessibilityRole="checkbox"
      accessibilityState={{ checked }}
      onPress={() => toggleCategory(category.id)}
      style={[rowStyle, checked && { backgroundColor: 'rgba(13,110,253,0.05)' }]}
    >
      <Box checked={checked} />
      <View style={{ flex: 1 }}>
        <Text style={{ fontFamily: fonts.medium, fontSize: 15, color: colors.ink }}>
          {empty ? 'Consultar por un trabajo de este rubro' : 'Otro trabajo / no encuentro mi servicio'}
        </Text>
        <Text style={{ fontFamily: fonts.regular, fontSize: 12, color: colors.muted }}>
          {empty ? 'Estamos sumando el detalle de este rubro: contanos qué necesitás y te respondemos.' : 'Describilo en el formulario y lo evaluamos.'}
        </Text>
      </View>
    </Pressable>
  );
}

function Box({ checked }: { checked: boolean }) {
  return (
    <View
      style={{
        width: 22,
        height: 22,
        borderRadius: 6,
        borderWidth: 1.5,
        borderColor: checked ? colors.brand : '#94A3B8',
        backgroundColor: checked ? colors.brand : colors.white,
        alignItems: 'center',
        justifyContent: 'center',
      }}
    >
      {checked ? <Ionicons name="checkmark" size={16} color={colors.white} /> : null}
    </View>
  );
}

const rowStyle = {
  flexDirection: 'row' as const,
  alignItems: 'center' as const,
  gap: 12,
  minHeight: 56,
  paddingVertical: 10,
  paddingHorizontal: 16,
  borderTopWidth: 1,
  borderTopColor: colors.line,
};
