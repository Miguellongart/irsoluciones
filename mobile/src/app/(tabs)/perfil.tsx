import Constants from 'expo-constants';
import * as WebBrowser from 'expo-web-browser';
import { useState } from 'react';
import { Alert, KeyboardAvoidingView, Platform, ScrollView, Text } from 'react-native';

import { Body, Button, Card, Field, Heading, Notice } from '@/components/ui';
import { useStore } from '@/lib/store';
import { colors, fonts } from '@/lib/theme';

/** Datos guardados solo en este celular para completar las solicitudes más rápido (sin cuenta). */
export default function ProfileScreen() {
  const { profile, saveProfile, bootstrap } = useStore();
  const [draft, setDraft] = useState(profile);
  const [saved, setSaved] = useState(false);

  // Si el perfil cambia desde otra pantalla (al enviar una solicitud), se refleja acá.
  const [lastProfile, setLastProfile] = useState(profile);
  if (profile !== lastProfile) {
    setLastProfile(profile);
    setDraft(profile);
  }

  const set = (key: keyof typeof draft) => (value: string) => {
    setDraft((current) => ({ ...current, [key]: value }));
    setSaved(false);
  };

  const clear = () => {
    const wipe = () => {
      saveProfile({ name: '', phone: '', email: '', locality: '' });
      setSaved(false);
    };
    if (Platform.OS === 'web') wipe();
    else Alert.alert('Borrar mis datos', 'Se borran del celular. Tus solicitudes enviadas no cambian.', [{ text: 'Cancelar', style: 'cancel' }, { text: 'Borrar', style: 'destructive', onPress: wipe }]);
  };

  return (
    <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <ScrollView contentContainerStyle={{ padding: 16, gap: 16 }} keyboardShouldPersistTaps="handled">
        <Card style={{ gap: 14 }}>
          <Heading>Mis datos</Heading>
          <Body muted style={{ fontSize: 14 }}>Se guardan solo en este celular y completan el formulario por vos. No hace falta crear una cuenta.</Body>
          <Field label="Nombre" value={draft.name} onChangeText={set('name')} autoComplete="name" />
          <Field label="Teléfono / WhatsApp" value={draft.phone} onChangeText={set('phone')} keyboardType="phone-pad" autoComplete="tel" placeholder="Ej.: 11 2345-6789" />
          <Field label="Correo" optional value={draft.email} onChangeText={set('email')} keyboardType="email-address" autoCapitalize="none" autoComplete="email" />
          <Field label="Localidad o barrio" value={draft.locality} onChangeText={set('locality')} placeholder="Ej.: Palermo, CABA" />
          {saved ? <Notice tone="success" icon="checkmark-circle-outline">Datos guardados.</Notice> : null}
          <Button label="Guardar" onPress={() => { saveProfile(draft); setSaved(true); }} />
          <Button variant="secondary" label="Borrar mis datos" onPress={clear} />
        </Card>

        {bootstrap ? (
          <Card style={{ gap: 10 }}>
            <Heading>Legales</Heading>
            <Button variant="secondary" icon="shield-checkmark-outline" label="Política de privacidad" onPress={() => WebBrowser.openBrowserAsync(bootstrap.links.privacy)} />
            <Button variant="secondary" icon="document-text-outline" label="Términos y condiciones" onPress={() => WebBrowser.openBrowserAsync(bootstrap.links.terms)} />
          </Card>
        ) : null}

        <Text style={{ textAlign: 'center', fontFamily: fonts.regular, fontSize: 12, color: colors.muted }}>
          {bootstrap?.business.name ?? 'IR Soluciones'} · versión {Constants.expoConfig?.version}
        </Text>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}
