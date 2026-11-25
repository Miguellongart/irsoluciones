import { Stack, useLocalSearchParams } from 'expo-router';
import { ScrollView, Text, View } from 'react-native';

import { SelectionBar } from '@/components/SelectionBar';
import { ConsultRow, ServiceRow } from '@/components/ServiceRow';
import { Body, Card, GradientBox, IconBadge, Notice } from '@/components/ui';
import { categoryIcon } from '@/lib/icons';
import { useStore } from '@/lib/store';
import { colors, fonts } from '@/lib/theme';

export default function CategoryScreen() {
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const { catalog } = useStore();
  const category = catalog.find((c) => c.slug === slug);

  if (!category) {
    return (
      <View style={{ padding: 16 }}>
        <Body>Esta categoría ya no está disponible.</Body>
      </View>
    );
  }

  const examples = category.services.filter((s) => s.is_active).slice(0, 4).map((s) => s.name);
  const intro =
    category.description ??
    `Pedí presupuesto de ${category.name.toLowerCase()}${examples.length ? `: ${examples.join(', ')} y más.` : '.'} Coordinamos un prestador verificado.`;

  return (
    <View style={{ flex: 1 }}>
      <Stack.Screen options={{ title: category.short_name }} />
      <ScrollView contentContainerStyle={{ padding: 16, gap: 12, paddingBottom: 120 }}>
        <Card padded={false}>
          <GradientBox style={{ flexDirection: 'row', gap: 14, padding: 20, alignItems: 'flex-start' }}>
            <IconBadge name={categoryIcon(category.icon)} size={56} inverted />
            <View style={{ flex: 1 }}>
              <Text accessibilityRole="header" style={{ fontFamily: fonts.displayHeavy, fontSize: 22, lineHeight: 27, color: colors.white }}>
                {category.name}
              </Text>
              <Text style={{ marginTop: 4, fontFamily: fonts.regular, fontSize: 14, color: 'rgba(255,255,255,0.8)' }}>Elegí uno o varios trabajos y pedí presupuesto.</Text>
            </View>
          </GradientBox>
          <Body style={{ padding: 16, color: 'rgba(11,22,64,0.85)' }}>{intro}</Body>
        </Card>

        {category.risk_warning ? <Notice>{category.risk_warning}</Notice> : null}

        <Card padded={false}>
          {category.services.map((service) => (
            <ServiceRow key={service.id} service={service} />
          ))}
          <ConsultRow category={category} />
        </Card>
      </ScrollView>
      <SelectionBar />
    </View>
  );
}
