import Ionicons from '@expo/vector-icons/Ionicons';
import { router } from 'expo-router';
import { useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, ScrollView, Text, View } from 'react-native';

import { Body, Button, Card, Field, Heading } from '@/components/ui';
import { api, ValidationError } from '@/lib/api';
import { useStore } from '@/lib/store';
import { colors, fonts } from '@/lib/theme';

export default function OrdersScreen() {
  const { orders, rememberOrder, profile } = useStore();
  const [code, setCode] = useState('');
  const [phone, setPhone] = useState(profile.phone);
  const [errors, setErrors] = useState<{ code?: string; phone?: string }>({});
  const [loading, setLoading] = useState(false);

  async function find() {
    setLoading(true);
    setErrors({});
    try {
      const order = await api.lookup(code, phone);
      rememberOrder({ token: order.token, code: order.code, summary: order.summary });
      setCode('');
      router.push({ pathname: '/pedido/[token]', params: { token: order.token } });
    } catch (error) {
      if (error instanceof ValidationError) setErrors({ code: error.errors.code?.[0], phone: error.errors.phone?.[0] });
      else setErrors({ code: error instanceof Error ? error.message : 'No pudimos buscar la solicitud.' });
    } finally {
      setLoading(false);
    }
  }

  return (
    <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <ScrollView contentContainerStyle={{ padding: 16, gap: 16 }} keyboardShouldPersistTaps="handled">
        {orders.length > 0 ? (
          <View style={{ gap: 10 }}>
            <Heading>En este celular</Heading>
            {orders.map((order) => (
              <Pressable key={order.token} accessibilityRole="link" onPress={() => router.push({ pathname: '/pedido/[token]', params: { token: order.token } })}>
                <Card style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
                  <View style={{ flex: 1 }}>
                    <Text style={{ fontFamily: fonts.display, fontSize: 15, color: colors.ink }}>{order.code}</Text>
                    <Body muted numberOfLines={2} style={{ fontSize: 14 }}>{order.summary}</Body>
                  </View>
                  <Ionicons name="chevron-forward" size={20} color={colors.muted} />
                </Card>
              </Pressable>
            ))}
          </View>
        ) : null}

        <Card style={{ gap: 14 }}>
          <Heading>Consultar una solicitud</Heading>
          <Body muted style={{ fontSize: 14 }}>Usá el número que te dimos al enviarla y el teléfono que dejaste.</Body>
          <Field label="Número de solicitud" value={code} onChangeText={setCode} autoCapitalize="characters" placeholder="Ej.: SOL-2026-000012 o 12" error={errors.code} />
          <Field label="Teléfono" value={phone} onChangeText={setPhone} keyboardType="phone-pad" autoComplete="tel" placeholder="Ej.: 11 2345-6789" error={errors.phone} />
          <Button label="Ver estado" icon="search" onPress={find} loading={loading} />
        </Card>

        {orders.length === 0 ? (
          <Card style={{ alignItems: 'center', gap: 8 }}>
            <Ionicons name="clipboard-outline" size={36} color="#B6BED6" />
            <Body muted style={{ textAlign: 'center', fontSize: 14 }}>Cuando envíes una solicitud desde la app, va a aparecer acá.</Body>
            <Button variant="secondary" label="Pedir un servicio" onPress={() => router.push('/servicios')} style={{ alignSelf: 'stretch' }} />
          </Card>
        ) : null}
      </ScrollView>
    </KeyboardAvoidingView>
  );
}
