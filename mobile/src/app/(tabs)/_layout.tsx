import Ionicons from '@expo/vector-icons/Ionicons';
import { Tabs } from 'expo-router';

import type { IconName } from '@/lib/icons';
import { colors, fonts } from '@/lib/theme';

/** Las mismas cinco secciones que la barra inferior de la web. */
const tabs: { name: string; title: string; icon: IconName; activeIcon: IconName }[] = [
  { name: 'index', title: 'Inicio', icon: 'home-outline', activeIcon: 'home' },
  { name: 'servicios', title: 'Servicios', icon: 'grid-outline', activeIcon: 'grid' },
  { name: 'pedidos', title: 'Pedidos', icon: 'clipboard-outline', activeIcon: 'clipboard' },
  { name: 'ayuda', title: 'Ayuda', icon: 'chatbubble-outline', activeIcon: 'chatbubble' },
  { name: 'perfil', title: 'Perfil', icon: 'person-outline', activeIcon: 'person' },
];

export default function TabLayout() {
  return (
    <Tabs
      screenOptions={{
        tabBarActiveTintColor: colors.brandDeep,
        tabBarInactiveTintColor: colors.muted,
        tabBarLabelStyle: { fontFamily: fonts.medium, fontSize: 11 },
        tabBarStyle: { borderTopColor: colors.line },
        headerShadowVisible: false,
        headerStyle: { backgroundColor: colors.surface },
        headerTitleStyle: { fontFamily: fonts.display, color: colors.ink },
        sceneStyle: { backgroundColor: colors.surface },
      }}
    >
      {tabs.map((tab) => (
        <Tabs.Screen
          key={tab.name}
          name={tab.name}
          options={{
            title: tab.title,
            headerShown: tab.name !== 'index',
            tabBarIcon: ({ color, focused, size }) => <Ionicons name={focused ? tab.activeIcon : tab.icon} size={size} color={color as string} />,
          }}
        />
      ))}
    </Tabs>
  );
}
