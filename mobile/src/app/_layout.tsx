import { Montserrat_700Bold, Montserrat_800ExtraBold } from '@expo-google-fonts/montserrat';
import { Poppins_400Regular, Poppins_500Medium, Poppins_600SemiBold, Poppins_700Bold } from '@expo-google-fonts/poppins';
import { useFonts } from 'expo-font';
import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';
import { ActivityIndicator, View } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';

import { Body, Button, Title } from '@/components/ui';
import { StoreProvider, useStore } from '@/lib/store';
import { colors, fonts } from '@/lib/theme';

SplashScreen.preventAutoHideAsync().catch(() => {});

export default function RootLayout() {
  const [fontsLoaded] = useFonts({
    Poppins_400Regular,
    Poppins_500Medium,
    Poppins_600SemiBold,
    Poppins_700Bold,
    Montserrat_700Bold,
    Montserrat_800ExtraBold,
  });

  return (
    <SafeAreaProvider>
      <StoreProvider>
        <StatusBar style="dark" />
        {fontsLoaded ? <Gate /> : null}
      </StoreProvider>
    </SafeAreaProvider>
  );
}

function Gate() {
  const { ready, catalog, loadError, refresh } = useStore();

  useEffect(() => {
    if (ready) SplashScreen.hideAsync().catch(() => {});
  }, [ready]);

  if (!ready) {
    return (
      <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: colors.surface }}>
        <ActivityIndicator color={colors.brand} size="large" />
      </View>
    );
  }

  // Primera apertura sin conexión: no hay catálogo guardado todavía.
  if (catalog.length === 0) {
    return (
      <View style={{ flex: 1, justifyContent: 'center', padding: 24, gap: 12, backgroundColor: colors.surface }}>
        <Title>Sin conexión</Title>
        <Body muted>{loadError ?? 'No pudimos cargar los servicios.'} La primera vez necesitamos internet para descargar el catálogo.</Body>
        <Button label="Reintentar" icon="refresh" onPress={refresh} />
      </View>
    );
  }

  return (
    <Stack
      screenOptions={{
        headerShadowVisible: false,
        headerStyle: { backgroundColor: colors.surface },
        headerTitleStyle: { fontFamily: fonts.display, color: colors.ink },
        headerTintColor: colors.brandDeep,
        headerBackTitle: 'Volver',
        contentStyle: { backgroundColor: colors.surface },
      }}
    >
      <Stack.Screen name="(tabs)" options={{ headerShown: false }} />
      <Stack.Screen name="categoria/[slug]" options={{ title: '' }} />
      <Stack.Screen name="solicitar" options={{ title: 'Solicitar servicio' }} />
      <Stack.Screen name="pedido/[token]" options={{ title: 'Solicitud' }} />
    </Stack>
  );
}
