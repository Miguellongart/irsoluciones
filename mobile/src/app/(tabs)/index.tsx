import Ionicons from '@expo/vector-icons/Ionicons';
import { router } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { useState } from 'react';
import { Image, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { SelectionBar } from '@/components/SelectionBar';
import { Body, Card, GradientBox, Heading, IconBadge, Notice } from '@/components/ui';
import { categoryIcon } from '@/lib/icons';
import { useStore } from '@/lib/store';
import { colors, fonts, radius } from '@/lib/theme';

const steps = [
  { icon: 'grid-outline', title: 'Elegí los servicios', text: 'Podés sumar varios de distintas categorías en un mismo pedido.' },
  { icon: 'camera-outline', title: 'Contanos y mandá fotos', text: 'Con una descripción y fotos te damos un presupuesto más preciso.' },
  { icon: 'chatbubbles-outline', title: 'Coordinamos por WhatsApp', text: 'Te pasamos el presupuesto y, si lo aceptás, coordinamos la visita.' },
] as const;

export default function HomeScreen() {
  const insets = useSafeAreaInsets();
  const { catalog, bootstrap } = useStore();
  const [query, setQuery] = useState('');

  const search = () => router.push({ pathname: '/servicios', params: query.trim() ? { q: query.trim() } : {} });

  return (
    <View style={{ flex: 1 }}>
      <ScrollView contentContainerStyle={{ paddingBottom: 110 }} keyboardShouldPersistTaps="handled">
        <GradientBox style={{ paddingTop: insets.top + 16, paddingHorizontal: 20, paddingBottom: 28, borderBottomLeftRadius: 28, borderBottomRightRadius: 28 }}>
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
            <View style={{ backgroundColor: colors.white, borderRadius: 12, padding: 4 }}>
              <Image source={require('../../../assets/isotipo.png')} style={{ width: 42, height: 28 }} resizeMode="contain" accessible={false} />
            </View>
            <Text style={{ fontFamily: fonts.displayHeavy, fontSize: 18, color: colors.white, letterSpacing: 0.3 }}>IR SOLUCIONES</Text>
          </View>
          <Text style={{ marginTop: 20, fontFamily: fonts.semibold, fontSize: 11, letterSpacing: 2, color: colors.cyan, textTransform: 'uppercase' }}>
            {bootstrap?.business.tagline ?? 'Personas · Procesos · Resultados'}
          </Text>
          <Text accessibilityRole="header" style={{ marginTop: 8, fontFamily: fonts.displayHeavy, fontSize: 30, lineHeight: 34, color: colors.white }}>
            Resolvemos lo que tu casa necesita.
          </Text>
          <Text style={{ marginTop: 8, fontFamily: fonts.regular, fontSize: 15, lineHeight: 22, color: 'rgba(255,255,255,0.85)' }}>
            Plomería, electricidad, gas, pintura, techos y mucho más. Contanos qué pasa y coordinamos un prestador.
          </Text>

          <View style={{ marginTop: 20, flexDirection: 'row', alignItems: 'center', backgroundColor: colors.white, borderRadius: radius.md, paddingLeft: 14 }}>
            <Ionicons name="search" size={20} color={colors.muted} />
            <TextInput
              value={query}
              onChangeText={setQuery}
              onSubmitEditing={search}
              returnKeyType="search"
              placeholder="Ej.: canilla, gotera"
              placeholderTextColor="#8F98B5"
              accessibilityLabel="¿Qué necesitás?"
              style={{ flex: 1, minHeight: 54, paddingHorizontal: 10, fontFamily: fonts.regular, fontSize: 16, color: colors.ink }}
            />
            <Pressable accessibilityRole="button" onPress={search} style={{ margin: 5, backgroundColor: colors.brand, borderRadius: 12, paddingHorizontal: 16, minHeight: 44, justifyContent: 'center' }}>
              <Text style={{ color: colors.white, fontFamily: fonts.semibold }}>Buscar</Text>
            </Pressable>
          </View>
        </GradientBox>

        <View style={{ padding: 16, gap: 28 }}>
          <View>
            <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-end' }}>
              <Heading style={{ fontSize: 20 }}>Categorías</Heading>
              <Pressable onPress={() => router.push('/servicios')} hitSlop={8}>
                <Text style={{ fontFamily: fonts.semibold, color: colors.brand }}>Ver las {catalog.length}</Text>
              </Pressable>
            </View>
            <View style={{ marginTop: 14, flexDirection: 'row', flexWrap: 'wrap', rowGap: 16 }}>
              {catalog.slice(0, 12).map((category) => (
                <Pressable
                  key={category.id}
                  accessibilityRole="link"
                  accessibilityLabel={category.name}
                  onPress={() => router.push({ pathname: '/categoria/[slug]', params: { slug: category.slug } })}
                  style={{ width: '25%', alignItems: 'center', gap: 6, paddingHorizontal: 2 }}
                >
                  <View style={{ width: 62, height: 62, borderRadius: 22, backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line, alignItems: 'center', justifyContent: 'center' }}>
                    <Ionicons name={categoryIcon(category.icon)} size={26} color={colors.brand} />
                  </View>
                  <Text numberOfLines={2} style={{ textAlign: 'center', fontFamily: fonts.medium, fontSize: 11, lineHeight: 14, color: colors.ink }}>
                    {category.short_name}
                  </Text>
                </Pressable>
              ))}
            </View>
          </View>

          <View style={{ gap: 12 }}>
            <Heading style={{ fontSize: 20 }}>Cómo funciona</Heading>
            {steps.map((step, index) => (
              <Card key={step.title} style={{ flexDirection: 'row', gap: 14, alignItems: 'center' }}>
                <GradientBox style={{ width: 44, height: 44, borderRadius: 14, alignItems: 'center', justifyContent: 'center' }}>
                  <Text style={{ fontFamily: fonts.displayHeavy, fontSize: 18, color: colors.white }}>{index + 1}</Text>
                </GradientBox>
                <View style={{ flex: 1 }}>
                  <Text style={{ fontFamily: fonts.bold, fontSize: 15, color: colors.ink }}>{step.title}</Text>
                  <Body muted style={{ fontSize: 14 }}>{step.text}</Body>
                </View>
              </Card>
            ))}
          </View>

          {bootstrap ? (
            <View style={{ gap: 12 }}>
              <Heading style={{ fontSize: 20 }}>¿Sos empresa o inmobiliaria?</Heading>
              {[
                { title: 'Empresas y comercios', text: 'Mantenimiento recurrente o trabajos puntuales.', icon: 'business-outline' as const, url: bootstrap.links.companies },
                { title: 'Inmobiliarias', text: 'Puesta a punto de propiedades y arreglos entre inquilinos.', icon: 'key-outline' as const, url: bootstrap.links.real_estate },
              ].map((item) => (
                <Pressable key={item.title} accessibilityRole="link" onPress={() => WebBrowser.openBrowserAsync(item.url)}>
                  <Card style={{ flexDirection: 'row', gap: 14, alignItems: 'center' }}>
                    <IconBadge name={item.icon} />
                    <View style={{ flex: 1 }}>
                      <Text style={{ fontFamily: fonts.bold, fontSize: 15, color: colors.ink }}>{item.title}</Text>
                      <Body muted style={{ fontSize: 14 }}>{item.text}</Body>
                    </View>
                    <Ionicons name="open-outline" size={18} color={colors.muted} />
                  </Card>
                </Pressable>
              ))}
            </View>
          ) : null}

          <Pressable accessibilityRole="link" onPress={() => router.push('/ayuda')}>
            <Notice>
              <Text style={{ fontFamily: fonts.bold }}>¿Olor a gas, chispas o una pérdida grande de agua? </Text>
              Primero ponete a salvo. Tocá acá para ver qué hacer en una emergencia.
            </Notice>
          </Pressable>
        </View>
      </ScrollView>
      <SelectionBar />
    </View>
  );
}
