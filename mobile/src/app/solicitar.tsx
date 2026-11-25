import Ionicons from '@expo/vector-icons/Ionicons';
import { router } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { useMemo, useRef, useState } from 'react';
import { Alert, Image, KeyboardAvoidingView, Platform, Pressable, ScrollView, Text, View, type ScrollViewInstance } from 'react-native';

import { Body, Button, Card, Choice, Field, FieldError, Heading, Notice } from '@/components/ui';
import { api, ValidationError } from '@/lib/api';
import { nextDays } from '@/lib/format';
import { pickPhotos, type Photo } from '@/lib/photos';
import { useStore } from '@/lib/store';
import { colors, fonts, radius } from '@/lib/theme';

type Errors = Record<string, string | undefined>;

export default function RequestScreen() {
  const store = useStore();
  const { bootstrap, selection, servicesById, categoriesById, profile } = store;
  const scrollRef = useRef<ScrollViewInstance>(null);

  const [form, setForm] = useState({
    segment: 'hogar',
    property_type: '',
    locality: profile.locality,
    address: '',
    urgency: '',
    preferred_date: '',
    time_slot: 'indistinto',
    description: '',
    contact_name: profile.name,
    phone: profile.phone,
    email: profile.email,
  });
  const [privacy, setPrivacy] = useState(false);
  const [remember, setRemember] = useState(true);
  const [photos, setPhotos] = useState<Photo[]>([]);
  const [errors, setErrors] = useState<Errors>({});
  const [sending, setSending] = useState(false);
  const [processingPhotos, setProcessingPhotos] = useState(false);

  const set = (key: keyof typeof form) => (value: string) => {
    setForm((current) => ({ ...current, [key]: value }));
    setErrors((current) => ({ ...current, [key]: undefined }));
  };

  const services = selection.services.map((id) => servicesById.get(id)).filter((s) => s !== undefined);
  const categories = selection.categories.map((id) => categoriesById.get(id)).filter((c) => c !== undefined);
  const warnings = useMemo(
    () =>
      [...new Set([
        ...services.map((s) => s.risk_warning ?? categoriesById.get(s.category_id)?.risk_warning),
        ...categories.map((c) => c.risk_warning),
      ].filter((w): w is string => !!w))],
    [services, categories, categoriesById],
  );
  const maxPhotos = bootstrap?.limits.max_photos ?? 5;
  const options = bootstrap?.options;

  async function addPhotos(source: 'library' | 'camera') {
    setProcessingPhotos(true);
    try {
      const picked = await pickPhotos(source, maxPhotos - photos.length);
      if (picked === 'denied') {
        Alert.alert('Permiso necesario', source === 'camera' ? 'Habilitá la cámara en los ajustes del celular.' : 'Habilitá el acceso a tus fotos en los ajustes del celular.');
      } else if (picked) {
        setPhotos((current) => [...current, ...picked].slice(0, maxPhotos));
      }
    } catch {
      Alert.alert('No pudimos usar esa foto', 'Probá con otra.');
    } finally {
      setProcessingPhotos(false);
    }
  }

  async function submit() {
    setSending(true);
    setErrors({});
    try {
      const order = await api.createRequest(
        {
          ...form,
          preferred_date: form.urgency === 'programable' ? form.preferred_date || null : null,
          privacy,
          services: selection.services,
          categories: selection.categories,
        },
        photos,
      );
      store.rememberOrder({ token: order.token, code: order.code, summary: order.summary });
      store.clearSelection();
      if (remember) {
        store.saveProfile({ name: form.contact_name.trim(), phone: form.phone.trim(), email: form.email.trim(), locality: form.locality.trim() });
      }
      router.replace({ pathname: '/pedido/[token]', params: { token: order.token, nueva: '1' } });
    } catch (error) {
      if (error instanceof ValidationError) {
        const mapped: Errors = {};
        for (const [key, messages] of Object.entries(error.errors)) {
          mapped[key.startsWith('photos') ? 'photos' : key] = messages[0];
        }
        setErrors(mapped);
        scrollRef.current?.scrollTo({ y: 0, animated: true });
      } else {
        setErrors({ form: error instanceof Error ? error.message : 'No pudimos enviar la solicitud.' });
      }
    } finally {
      setSending(false);
    }
  }

  if (services.length === 0 && categories.length === 0) {
    return (
      <View style={{ padding: 16, gap: 12 }}>
        <Card style={{ alignItems: 'center', gap: 10 }}>
          <Ionicons name="grid-outline" size={40} color="#B6BED6" />
          <Heading>Todavía no elegiste servicios</Heading>
          <Body muted style={{ textAlign: 'center' }}>Elegí uno o varios en «Servicios» y volvé para completar el pedido.</Body>
          <Button label="Elegir servicios" onPress={() => router.replace('/servicios')} style={{ alignSelf: 'stretch' }} />
        </Card>
      </View>
    );
  }

  const hasErrors = Object.values(errors).some(Boolean);

  return (
    <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined} keyboardVerticalOffset={90}>
      <ScrollView ref={scrollRef} contentContainerStyle={{ padding: 16, gap: 16, paddingBottom: 40 }} keyboardShouldPersistTaps="handled">
        {hasErrors ? <Notice icon="alert-circle-outline">{errors.form ?? 'Revisá los campos marcados en rojo.'}</Notice> : null}

        <Card style={{ gap: 10 }}>
          <Heading>Tu pedido</Heading>
          {services.map((service) => (
            <SelectedItem key={`s${service.id}`} label={service.name} note={!service.is_active ? 'A consultar' : undefined} onRemove={() => store.toggleService(service.id)} />
          ))}
          {categories.map((category) => (
            <SelectedItem key={`c${category.id}`} label={`Consulta: ${category.name}`} onRemove={() => store.toggleCategory(category.id)} />
          ))}
          <FieldError message={errors.services} />
          <Pressable onPress={() => router.back()} hitSlop={8}>
            <Text style={{ fontFamily: fonts.semibold, color: colors.brand }}>+ Sumar otro servicio</Text>
          </Pressable>
        </Card>

        {warnings.map((warning) => (
          <Notice key={warning}>{warning}</Notice>
        ))}

        {options ? (
          <Card style={{ gap: 16 }}>
            <Heading>¿Dónde?</Heading>
            <Choice label="¿Para quién es?" options={options.segments} value={form.segment} onChange={set('segment')} error={errors.segment} />
            <Choice label="Tipo de propiedad" options={options.property_types} value={form.property_type} onChange={set('property_type')} error={errors.property_type} />
            <Field label="Localidad o barrio" value={form.locality} onChangeText={set('locality')} placeholder="Ej.: Palermo, CABA" autoComplete="postal-address-locality" error={errors.locality} />
            <Field label="Dirección" optional value={form.address} onChangeText={set('address')} placeholder="Calle y altura" autoComplete="street-address" hint="Solo la usamos para coordinar la visita. No se comparte públicamente." error={errors.address} />
          </Card>
        ) : null}

        {options ? (
          <Card style={{ gap: 16 }}>
            <Heading>¿Cuándo?</Heading>
            <Choice label="¿Cuándo necesitás el servicio?" options={options.urgencies} value={form.urgency} onChange={set('urgency')} error={errors.urgency} />
            {form.urgency === 'urgente' ? (
              <Notice tone="info" icon="time-outline">Marcamos tu pedido como prioritario. La disponibilidad depende de los prestadores de tu zona: te confirmamos el horario cuando te contactemos.</Notice>
            ) : null}
            {form.urgency === 'programable' ? (
              <View style={{ gap: 6 }}>
                <Text style={{ fontFamily: fonts.semibold, fontSize: 14, color: colors.ink }}>
                  Fecha preferida <Text style={{ color: colors.muted, fontFamily: fonts.regular }}>(opcional)</Text>
                </Text>
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
                  {nextDays(21).map((day) => {
                    const selected = form.preferred_date === day.value;
                    return (
                      <Pressable
                        key={day.value}
                        accessibilityRole="radio"
                        accessibilityState={{ selected }}
                        onPress={() => set('preferred_date')(selected ? '' : day.value)}
                        style={{ minHeight: 44, paddingHorizontal: 14, justifyContent: 'center', borderRadius: radius.md, borderWidth: 1, borderColor: selected ? colors.brand : colors.line, backgroundColor: selected ? 'rgba(13,110,253,0.08)' : colors.white }}
                      >
                        <Text style={{ fontFamily: selected ? fonts.semibold : fonts.medium, fontSize: 14, color: selected ? colors.brandDeep : colors.ink }}>{day.label}</Text>
                      </Pressable>
                    );
                  })}
                </ScrollView>
                <FieldError message={errors.preferred_date} />
              </View>
            ) : null}
            <Choice label="Franja horaria" options={options.time_slots} value={form.time_slot} onChange={set('time_slot')} error={errors.time_slot} />
          </Card>
        ) : null}

        <Card style={{ gap: 16 }}>
          <Heading>¿Qué pasa?</Heading>
          <Field
            label="Contanos qué necesitás"
            value={form.description}
            onChangeText={set('description')}
            placeholder="Ej.: pierde agua la canilla de la cocina desde ayer, gotea aunque esté cerrada."
            multiline
            textAlignVertical="top"
            style={{ minHeight: 120, paddingTop: 14 }}
            maxLength={2000}
            error={errors.description}
          />
          <View style={{ gap: 8 }}>
            <Text style={{ fontFamily: fonts.semibold, fontSize: 14, color: colors.ink }}>
              Fotos <Text style={{ color: colors.muted, fontFamily: fonts.regular }}>(opcional, hasta {maxPhotos})</Text>
            </Text>
            <Body muted style={{ fontSize: 13 }}>Con fotos te podemos dar un presupuesto más preciso.</Body>
            <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
              {photos.map((photo, index) => (
                <View key={photo.uri} style={{ width: 80, height: 80 }}>
                  <Image source={{ uri: photo.uri }} style={{ width: 80, height: 80, borderRadius: 14 }} accessibilityLabel={`Foto ${index + 1}`} />
                  <Pressable
                    accessibilityRole="button"
                    accessibilityLabel={`Quitar foto ${index + 1}`}
                    onPress={() => setPhotos((current) => current.filter((p) => p.uri !== photo.uri))}
                    style={{ position: 'absolute', top: -6, right: -6, backgroundColor: colors.ink, borderRadius: 99, padding: 3 }}
                  >
                    <Ionicons name="close" size={14} color={colors.white} />
                  </Pressable>
                </View>
              ))}
            </View>
            {photos.length < maxPhotos ? (
              <View style={{ flexDirection: 'row', gap: 8 }}>
                {Platform.OS !== 'web' ? (
                  <Button variant="secondary" icon="camera-outline" label="Sacar foto" onPress={() => addPhotos('camera')} loading={processingPhotos} style={{ flex: 1 }} />
                ) : null}
                <Button variant="secondary" icon="images-outline" label="Galería" onPress={() => addPhotos('library')} loading={processingPhotos} style={{ flex: 1 }} />
              </View>
            ) : null}
            <FieldError message={errors.photos} />
          </View>
        </Card>

        <Card style={{ gap: 16 }}>
          <Heading>Tus datos</Heading>
          <Field label="Nombre" value={form.contact_name} onChangeText={set('contact_name')} autoComplete="name" textContentType="name" error={errors.contact_name} />
          <Field label="Teléfono / WhatsApp" value={form.phone} onChangeText={set('phone')} keyboardType="phone-pad" autoComplete="tel" textContentType="telephoneNumber" placeholder="Ej.: 11 2345-6789" error={errors.phone} />
          <Field label="Correo" optional value={form.email} onChangeText={set('email')} keyboardType="email-address" autoCapitalize="none" autoComplete="email" textContentType="emailAddress" error={errors.email} />

          <Pressable accessibilityRole="checkbox" accessibilityState={{ checked: remember }} onPress={() => setRemember(!remember)} style={{ flexDirection: 'row', gap: 12, alignItems: 'flex-start' }}>
            <View style={{ marginTop: 2, width: 22, height: 22, borderRadius: 6, borderWidth: 1.5, borderColor: remember ? colors.brand : '#94A3B8', backgroundColor: remember ? colors.brand : colors.white, alignItems: 'center', justifyContent: 'center' }}>
              {remember ? <Ionicons name="checkmark" size={16} color={colors.white} /> : null}
            </View>
            <Text style={{ flex: 1, fontFamily: fonts.regular, fontSize: 14, lineHeight: 20, color: colors.ink }}>Recordar mis datos en este celular para la próxima vez.</Text>
          </Pressable>

          <Pressable accessibilityRole="checkbox" accessibilityState={{ checked: privacy }} onPress={() => { setPrivacy(!privacy); setErrors((e) => ({ ...e, privacy: undefined })); }} style={{ flexDirection: 'row', gap: 12, alignItems: 'flex-start' }}>
            <View style={{ marginTop: 2, width: 22, height: 22, borderRadius: 6, borderWidth: 1.5, borderColor: privacy ? colors.brand : '#94A3B8', backgroundColor: privacy ? colors.brand : colors.white, alignItems: 'center', justifyContent: 'center' }}>
              {privacy ? <Ionicons name="checkmark" size={16} color={colors.white} /> : null}
            </View>
            <Text style={{ flex: 1, fontFamily: fonts.regular, fontSize: 14, lineHeight: 20, color: colors.ink }}>
              Acepto la{' '}
              <Text style={{ color: colors.brand, fontFamily: fonts.semibold, textDecorationLine: 'underline' }} onPress={() => bootstrap && WebBrowser.openBrowserAsync(bootstrap.links.privacy)}>
                política de privacidad
              </Text>{' '}
              y que me contacten por esta solicitud.
            </Text>
          </Pressable>
          <FieldError message={errors.privacy} />
        </Card>

        <Button label="Enviar solicitud" icon="send" onPress={submit} loading={sending} disabled={processingPhotos} />
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

function SelectedItem({ label, note, onRemove }: { label: string; note?: string; onRemove: () => void }) {
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, backgroundColor: colors.surface, borderRadius: radius.sm, paddingLeft: 12 }}>
      <Ionicons name="checkmark-circle" size={18} color={colors.brand} />
      <Text style={{ flex: 1, fontFamily: fonts.medium, fontSize: 14, color: colors.ink, paddingVertical: 10 }}>
        {label}
        {note ? <Text style={{ color: colors.muted, fontFamily: fonts.regular }}> · {note}</Text> : null}
      </Text>
      <Pressable accessibilityRole="button" accessibilityLabel={`Quitar ${label}`} onPress={onRemove} style={{ padding: 12 }}>
        <Ionicons name="close" size={18} color={colors.muted} />
      </Pressable>
    </View>
  );
}
