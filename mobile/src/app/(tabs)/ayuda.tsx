import Ionicons from '@expo/vector-icons/Ionicons';
import { router } from 'expo-router';
import { useState } from 'react';
import { Linking, Pressable, ScrollView, Text, View } from 'react-native';

import { Body, Button, Card, Heading } from '@/components/ui';
import { useStore } from '@/lib/store';
import { colors, fonts } from '@/lib/theme';

/** Mismo contenido que /ayuda en la web. Las preguntas llegan de la API (una sola fuente). */
export default function HelpScreen() {
  const { bootstrap } = useStore();
  const [open, setOpen] = useState<number | null>(null);
  const business = bootstrap?.business;
  const name = business?.name ?? 'IR Soluciones';

  return (
    <ScrollView contentContainerStyle={{ padding: 16, gap: 16 }}>
      <Card style={{ gap: 12 }}>
        <Heading>Contacto</Heading>
        {business?.whatsapp ? (
          <Button
            variant="whatsapp"
            icon="logo-whatsapp"
            label="Escribinos por WhatsApp"
            onPress={() => Linking.openURL(`https://wa.me/${business.whatsapp}?text=${encodeURIComponent('Hola, tengo una consulta.')}`)}
          />
        ) : null}
        {business?.email ? <Button variant="secondary" icon="mail-outline" label={business.email} onPress={() => Linking.openURL(`mailto:${business.email}`)} /> : null}
        {!business?.whatsapp && !business?.email ? (
          <>
            <Body muted style={{ fontSize: 14 }}>La forma más rápida de contactarnos es enviando una solicitud: te respondemos al teléfono que nos dejes.</Body>
            <Button label="Hacer una solicitud" onPress={() => router.push('/servicios')} />
          </>
        ) : null}
        {business?.hours ? <Body muted style={{ fontSize: 14 }}><Text style={{ fontFamily: fonts.semibold, color: colors.ink }}>Horario de atención: </Text>{business.hours}</Body> : null}
        {business?.coverage ? <Body muted style={{ fontSize: 14 }}><Text style={{ fontFamily: fonts.semibold, color: colors.ink }}>Zonas de cobertura: </Text>{business.coverage}</Body> : null}
      </Card>

      <View style={{ backgroundColor: colors.warningBg, borderRadius: 24, padding: 16, gap: 10 }}>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
          <Ionicons name="warning-outline" size={20} color={colors.warningText} />
          <Heading style={{ color: colors.warningText }}>En una emergencia</Heading>
        </View>
        {[
          ['Olor a gas:', 'no prendas ni apagues luces ni artefactos, cerrá la llave de paso, abrí puertas y ventanas y salí. Llamá a la línea de emergencias de tu distribuidora de gas.'],
          ['Chispas, humo u olor a quemado en la instalación eléctrica:', 'cortá la luz desde el tablero y no toques cables. Si hay fuego, llamá a Bomberos (100).'],
          ['Pérdida grande de agua:', 'cerrá la llave de paso general y, si el agua llega a enchufes o artefactos, cortá la luz.'],
          ['Riesgo para personas:', 'llamá al 911.'],
        ].map(([title, text]) => (
          <Text key={title} style={{ fontFamily: fonts.regular, fontSize: 14, lineHeight: 20, color: colors.warningText }}>
            <Text style={{ fontFamily: fonts.bold }}>{title}</Text> {text}
          </Text>
        ))}
        <View style={{ flexDirection: 'row', gap: 8 }}>
          <Button variant="secondary" icon="call-outline" label="911" onPress={() => Linking.openURL('tel:911')} style={{ flex: 1 }} />
          <Button variant="secondary" icon="flame-outline" label="Bomberos 100" onPress={() => Linking.openURL('tel:100')} style={{ flex: 1 }} />
        </View>
        <Text style={{ fontFamily: fonts.regular, fontSize: 12, color: colors.warningText }}>{name} coordina servicios pero no es un servicio de emergencias.</Text>
      </View>

      <Card padded={false}>
        <Heading style={{ padding: 16 }}>Preguntas frecuentes</Heading>
        {(bootstrap?.faqs ?? []).map((faq, index) => {
          const expanded = open === index;
          return (
            <View key={faq.question} style={{ borderTopWidth: 1, borderTopColor: colors.line }}>
              <Pressable
                accessibilityRole="button"
                accessibilityState={{ expanded }}
                onPress={() => setOpen(expanded ? null : index)}
                style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 56, paddingHorizontal: 16, paddingVertical: 12 }}
              >
                <Text style={{ flex: 1, fontFamily: fonts.semibold, fontSize: 15, color: colors.ink }}>{faq.question}</Text>
                <Ionicons name={expanded ? 'chevron-up' : 'chevron-down'} size={20} color={colors.muted} />
              </Pressable>
              {expanded ? <Body muted style={{ paddingHorizontal: 16, paddingBottom: 16, fontSize: 14 }}>{faq.answer}</Body> : null}
            </View>
          );
        })}
      </Card>
    </ScrollView>
  );
}
