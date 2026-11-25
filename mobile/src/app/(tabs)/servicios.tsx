import Ionicons from '@expo/vector-icons/Ionicons';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { ActivityIndicator, FlatList, Pressable, Text, TextInput, View } from 'react-native';

import { SelectionBar } from '@/components/SelectionBar';
import { ConsultRow, ServiceRow } from '@/components/ServiceRow';
import { Body, Card, IconBadge, Notice } from '@/components/ui';
import { categoryIcon } from '@/lib/icons';
import { useStore } from '@/lib/store';
import { colors, fonts, radius } from '@/lib/theme';
import type { Category } from '@/lib/types';
import { useCatalogSearch } from '@/lib/useCatalogSearch';

export default function ServicesScreen() {
  const params = useLocalSearchParams<{ q?: string }>();
  const { catalog } = useStore();
  const [query, setQuery] = useState(params.q ?? '');
  const [open, setOpen] = useState<Set<number>>(new Set());
  const { results, isSearching, loading, matchCount } = useCatalogSearch(catalog, query);

  // Si llega una búsqueda nueva desde Inicio, reemplaza la actual.
  const [lastParam, setLastParam] = useState(params.q);
  if (params.q !== lastParam) {
    setLastParam(params.q);
    if (params.q !== undefined) setQuery(params.q);
  }

  const allOpen = isSearching || (open.size === catalog.length && catalog.length > 0);
  const toggleAll = () => setOpen(allOpen ? new Set() : new Set(catalog.map((c) => c.id)));
  const toggle = (id: number) =>
    setOpen((current) => {
      const next = new Set(current);
      if (next.has(id)) next.delete(id);
      else next.add(id);
      return next;
    });
  const totalServices = catalog.reduce((sum, c) => sum + c.services.length, 0);

  return (
    <View style={{ flex: 1 }}>
      <FlatList
        data={results}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={{ padding: 16, gap: 12, paddingBottom: 120 }}
        keyboardShouldPersistTaps="handled"
        keyboardDismissMode="on-drag"
        ListHeaderComponent={
          <View style={{ gap: 10, marginBottom: 4 }}>
            <View style={{ flexDirection: 'row', alignItems: 'center', backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line, borderRadius: radius.md, paddingHorizontal: 14 }}>
              <Ionicons name="search" size={20} color={colors.muted} />
              <TextInput
                value={query}
                onChangeText={setQuery}
                placeholder="Ej.: canilla, gotera, enchufe, pintor…"
                placeholderTextColor="#8F98B5"
                returnKeyType="search"
                accessibilityLabel="Buscar un servicio"
                style={{ flex: 1, minHeight: 52, paddingHorizontal: 10, fontFamily: fonts.regular, fontSize: 16, color: colors.ink }}
              />
              {loading ? <ActivityIndicator color={colors.brand} /> : null}
              {query && !loading ? (
                <Pressable accessibilityLabel="Limpiar búsqueda" onPress={() => setQuery('')} hitSlop={10}>
                  <Ionicons name="close-circle" size={20} color={colors.muted} />
                </Pressable>
              ) : null}
            </View>
            <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
              <Body muted style={{ fontSize: 14 }} accessibilityLiveRegion="polite">
                {isSearching ? `${matchCount} ${matchCount === 1 ? 'coincidencia' : 'coincidencias'}` : `${catalog.length} categorías · ${totalServices} servicios`}
              </Body>
              {!isSearching ? (
                <Pressable accessibilityRole="button" onPress={toggleAll} style={{ minHeight: 40, justifyContent: 'center', paddingHorizontal: 12, borderRadius: 12, borderWidth: 1, borderColor: colors.line, backgroundColor: colors.white }}>
                  <Text style={{ fontFamily: fonts.semibold, fontSize: 13, color: colors.brandDeep }}>{allOpen ? 'Plegar todas' : 'Desplegar todas'}</Text>
                </Pressable>
              ) : null}
            </View>
          </View>
        }
        ListEmptyComponent={
          <Card style={{ alignItems: 'center', gap: 8 }}>
            <Ionicons name="search" size={36} color="#B6BED6" />
            <Text style={{ fontFamily: fonts.semibold, fontSize: 15, color: colors.ink }}>No encontramos «{query}»</Text>
            <Body muted style={{ textAlign: 'center', fontSize: 14 }}>Probá con otra palabra o elegí la categoría más cercana y marcá «Otro trabajo».</Body>
          </Card>
        }
        renderItem={({ item }) => <CategoryAccordion category={item} open={isSearching || open.has(item.id)} onToggle={() => toggle(item.id)} />}
      />
      <SelectionBar />
    </View>
  );
}

function CategoryAccordion({ category, open, onToggle }: { category: Category; open: boolean; onToggle: () => void }) {
  return (
    <Card padded={false}>
      <Pressable accessibilityRole="button" accessibilityState={{ expanded: open }} onPress={onToggle} style={{ flexDirection: 'row', alignItems: 'center', gap: 14, padding: 16 }}>
        <IconBadge name={categoryIcon(category.icon)} />
        <View style={{ flex: 1 }}>
          <Text style={{ fontFamily: fonts.display, fontSize: 15, color: colors.ink }}>{category.name}</Text>
          <Text style={{ fontFamily: fonts.regular, fontSize: 13, color: colors.muted }}>
            {category.services.length} {category.services.length === 1 ? 'servicio' : 'servicios'}
          </Text>
        </View>
        <Ionicons name={open ? 'chevron-up' : 'chevron-down'} size={20} color={colors.muted} />
      </Pressable>
      {open ? (
        <View>
          {category.risk_warning ? (
            <View style={{ paddingHorizontal: 16, paddingBottom: 12 }}>
              <Notice>{category.risk_warning}</Notice>
            </View>
          ) : null}
          {category.services.map((service) => (
            <ServiceRow key={service.id} service={service} />
          ))}
          <ConsultRow category={category} />
          <Pressable
            accessibilityRole="link"
            onPress={() => router.push({ pathname: '/categoria/[slug]', params: { slug: category.slug } })}
            style={{ minHeight: 48, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 4, borderTopWidth: 1, borderTopColor: colors.line }}
          >
            <Text style={{ fontFamily: fonts.semibold, fontSize: 14, color: colors.brand }}>Ver todo sobre {category.short_name.toLowerCase()}</Text>
            <Ionicons name="arrow-forward" size={16} color={colors.brand} />
          </Pressable>
        </View>
      ) : null}
    </Card>
  );
}
