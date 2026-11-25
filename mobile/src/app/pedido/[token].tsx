import Ionicons from '@expo/vector-icons/Ionicons';
import { router, Stack, useFocusEffect, useLocalSearchParams } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { useCallback, useState } from 'react';
import { ActivityIndicator, Linking, Pressable, RefreshControl, ScrollView, Text, View } from 'react-native';

import { Body, Button, Card, GradientBox, Heading, IconBadge } from '@/components/ui';
import { api } from '@/lib/api';
import { date, money } from '@/lib/format';
import { useStore } from '@/lib/store';
import { colors, fonts } from '@/lib/theme';
import type { Order } from '@/lib/types';

export default function OrderScreen() {
  const { token, nueva } = useLocalSearchParams<{ token: string; nueva?: string }>();
  const { rememberOrder } = useStore();
  const [order, setOrder] = useState<Order | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [refreshing, setRefreshing] = useState(false);
  const isNew = nueva === '1';

  const load = useCallback(async () => {
    try {
      const fresh = await api.order(token);
      setOrder(fresh);
      setError(null);
      rememberOrder({ token: fresh.token, code: fresh.code, summary: fresh.summary });
    } catch (e) {
      setError(e instanceof Error ? e.message : 'No pudimos cargar la solicitud.');
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [token]);

  // Se actualiza cada vez que se vuelve a esta pantalla (el estado cambia desde el panel).
  useFocusEffect(
    useCallback(() => {
      load();
    }, [load]),
  );

  if (!order) {
    return (
      <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', padding: 24, gap: 12 }}>
        {error ? (
          <>
            <Body muted style={{ textAlign: 'center' }}>{error}</Body>
            <Button label="Reintentar" icon="refresh" onPress={load} />
          </>
        ) : (
          <ActivityIndicator color={colors.brand} size="large" />
        )}
      </View>
    );
  }

  const currentIndex = order.steps.findIndex((step) => step.value === order.status.value);

  return (
    <ScrollView
      contentContainerStyle={{ padding: 16, gap: 12, paddingBottom: 40 }}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={async () => { setRefreshing(true); await load(); setRefreshing(false); }} />}
    >
      <Stack.Screen options={{ title: order.code, headerBackVisible: !isNew, gestureEnabled: !isNew }} />

      {isNew ? (
        <GradientBox style={{ borderRadius: 24, padding: 24, alignItems: 'center' }}>
          <Ionicons name="checkmark-circle" size={56} color={colors.cyan} />
          <Text accessibilityRole="header" style={{ marginTop: 8, textAlign: 'center', fontFamily: fonts.displayHeavy, fontSize: 22, color: colors.white }}>
            ¡Recibimos tu solicitud, {order.first_name}!
          </Text>
          <Text style={{ marginTop: 4, textAlign: 'center', fontFamily: fonts.regular, fontSize: 15, color: 'rgba(255,255,255,0.85)' }}>
            Te vamos a contactar por WhatsApp o teléfono para coordinar.
          </Text>
          <View style={{ marginTop: 18, alignSelf: 'stretch', backgroundColor: 'rgba(255,255,255,0.1)', borderRadius: 16, padding: 16, alignItems: 'center' }}>
            <Text style={{ fontFamily: fonts.medium, fontSize: 11, letterSpacing: 1.5, color: 'rgba(255,255,255,0.7)' }}>TU NÚMERO DE SOLICITUD</Text>
            <Text selectable style={{ marginTop: 4, fontFamily: fonts.displayHeavy, fontSize: 24, letterSpacing: 1, color: colors.white }}>{order.code}</Text>
            <Text style={{ marginTop: 4, textAlign: 'center', fontFamily: fonts.regular, fontSize: 12, color: 'rgba(255,255,255,0.7)' }}>
              Queda guardado en «Pedidos» en este celular.
            </Text>
          </View>
        </GradientBox>
      ) : (
        <Body muted>Enviada el {date(order.created_at)}</Body>
      )}

      <Card style={{ gap: 14 }}>
        <Heading>Estado</Heading>
        {order.status.is_cancelled ? (
          <Body style={{ backgroundColor: '#F1F5F9', padding: 12, borderRadius: 14, fontSize: 14 }}>{order.status.message}</Body>
        ) : (
          <View>
            {order.steps.map((step, index) => {
              const done = index <= currentIndex;
              const last = index === order.steps.length - 1;
              return (
                <View key={step.value} style={{ flexDirection: 'row', gap: 12, paddingBottom: last ? 0 : 18 }}>
                  {!last ? <View style={{ position: 'absolute', left: 15, top: 32, bottom: 0, width: 2, backgroundColor: index < currentIndex ? colors.brand : colors.line }} /> : null}
                  <View style={{ width: 32, height: 32, borderRadius: 16, alignItems: 'center', justifyContent: 'center', backgroundColor: done ? colors.brand : colors.white, borderWidth: done ? 0 : 2, borderColor: colors.line }}>
                    {done ? <Ionicons name="checkmark" size={18} color={colors.white} /> : <Text style={{ fontFamily: fonts.bold, color: colors.muted }}>{index + 1}</Text>}
                  </View>
                  <View style={{ flex: 1, paddingTop: 4 }}>
                    <Text style={{ fontFamily: fonts.semibold, fontSize: 15, color: done ? colors.ink : colors.muted }}>{step.label}</Text>
                    {index === currentIndex ? <Body muted style={{ fontSize: 14 }}>{order.status.message}</Body> : null}
                  </View>
                </View>
              );
            })}
          </View>
        )}
      </Card>

      <Card style={{ gap: 12 }}>
        <Heading>Detalle</Heading>
        <View>
          <Body muted style={{ fontSize: 13 }}>Servicios</Body>
          <Body style={{ fontFamily: fonts.medium }}>{order.summary}</Body>
        </View>
        <View style={{ flexDirection: 'row', gap: 12 }}>
          <View style={{ flex: 1 }}>
            <Body muted style={{ fontSize: 13 }}>Localidad</Body>
            <Body style={{ fontFamily: fonts.medium }}>{order.locality}</Body>
          </View>
          <View style={{ flex: 1 }}>
            <Body muted style={{ fontSize: 13 }}>Urgencia</Body>
            <Body style={{ fontFamily: fonts.medium }}>{order.urgency.label}</Body>
          </View>
        </View>
      </Card>

      {order.quote ? (
        <Pressable accessibilityRole="link" onPress={() => WebBrowser.openBrowserAsync(order.quote!.url)}>
          <Card style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
            <IconBadge name="document-text-outline" size={44} />
            <View style={{ flex: 1 }}>
              <Text style={{ fontFamily: fonts.semibold, fontSize: 15, color: colors.ink }}>Ver presupuesto</Text>
              <Body muted style={{ fontSize: 14 }}>{money(order.quote.amount)} · se puede descargar en PDF</Body>
            </View>
            <Ionicons name="chevron-forward" size={20} color={colors.muted} />
          </Card>
        </Pressable>
      ) : null}

      {order.whatsapp_url ? (
        <Button variant="whatsapp" icon="logo-whatsapp" label="Consultar por WhatsApp" onPress={() => Linking.openURL(order.whatsapp_url!)} />
      ) : null}
      <Button
        variant="secondary"
        label={isNew ? 'Volver al inicio' : 'Pedir otro servicio'}
        onPress={() => (isNew ? router.dismissTo('/') : router.push('/servicios'))}
      />
    </ScrollView>
  );
}
