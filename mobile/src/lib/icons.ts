import type Ionicons from '@expo/vector-icons/Ionicons';
import type { ComponentProps } from 'react';

export type IconName = ComponentProps<typeof Ionicons>['name'];

/** Los íconos del catálogo usan nombres de Heroicons (web): acá se traducen a Ionicons. */
const map: Record<string, IconName> = {
  'archive-box': 'archive-outline',
  'arrow-down-circle': 'arrow-down-circle-outline',
  'bars-3': 'reorder-three-outline',
  beaker: 'flask-outline',
  bolt: 'flash-outline',
  'bug-ant': 'bug-outline',
  'building-office': 'business-outline',
  'clipboard-document-check': 'clipboard-outline',
  cloud: 'cloud-outline',
  'cog-6-tooth': 'settings-outline',
  cube: 'cube-outline',
  fire: 'flame-outline',
  home: 'home-outline',
  key: 'key-outline',
  lifebuoy: 'help-buoy-outline',
  'light-bulb': 'bulb-outline',
  'paint-brush': 'brush-outline',
  'pencil-square': 'create-outline',
  'question-mark-circle': 'help-circle-outline',
  'rectangle-stack': 'layers-outline',
  scissors: 'cut-outline',
  'shield-check': 'shield-checkmark-outline',
  sparkles: 'sparkles-outline',
  'squares-2x2': 'grid-outline',
  sun: 'sunny-outline',
  swatch: 'color-palette-outline',
  truck: 'car-outline',
  tv: 'tv-outline',
  window: 'browsers-outline',
  wrench: 'construct-outline',
  'wrench-screwdriver': 'hammer-outline',
};

export function categoryIcon(name: string | null | undefined): IconName {
  return (name && map[name]) || 'construct-outline';
}
