import Constants from 'expo-constants';
import { Platform } from 'react-native';

/**
 * Dirección de la API. Se define en .env con EXPO_PUBLIC_API_URL (ver README).
 * Sin definir, en desarrollo se usa la compu donde corre Expo (mismo IP que Metro) en el puerto 8010.
 */
function devFallback(): string {
  const host = Constants.expoConfig?.hostUri?.split(':')[0];
  if (Platform.OS === 'web') return 'http://127.0.0.1:8010';
  return `http://${host ?? '10.0.2.2'}:8010`;
}

export const API_URL = (process.env.EXPO_PUBLIC_API_URL || devFallback()).replace(/\/$/, '');
