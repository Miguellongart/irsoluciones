import AsyncStorage from '@react-native-async-storage/async-storage';
import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';

import { api } from './api';
import type { Bootstrap, Category, Profile, SavedOrder, Service } from './types';

const KEYS = {
  catalog: 'irs.catalog',
  bootstrap: 'irs.bootstrap',
  selection: 'irs.selection',
  profile: 'irs.profile',
  orders: 'irs.orders',
};

type Selection = { services: number[]; categories: number[] };

type Store = {
  ready: boolean;
  loadError: string | null;
  catalog: Category[];
  bootstrap: Bootstrap | null;
  servicesById: Map<number, Service>;
  categoriesById: Map<number, Category>;
  selection: Selection;
  selectedCount: number;
  toggleService: (id: number) => void;
  toggleCategory: (id: number) => void;
  clearSelection: () => void;
  profile: Profile;
  saveProfile: (profile: Profile) => void;
  orders: SavedOrder[];
  rememberOrder: (order: SavedOrder) => void;
  forgetOrder: (token: string) => void;
  refresh: () => Promise<void>;
};

const emptyProfile: Profile = { name: '', phone: '', email: '', locality: '' };
const StoreContext = createContext<Store | null>(null);

async function readJson<T>(key: string, fallback: T): Promise<T> {
  try {
    const raw = await AsyncStorage.getItem(key);
    return raw ? (JSON.parse(raw) as T) : fallback;
  } catch {
    return fallback;
  }
}

function writeJson(key: string, value: unknown) {
  AsyncStorage.setItem(key, JSON.stringify(value)).catch(() => {});
}

/**
 * Estado de la app. El catálogo y los datos del negocio se guardan en el celular:
 * la app abre al instante y sigue mostrando el catálogo sin conexión.
 */
export function StoreProvider({ children }: { children: ReactNode }) {
  const [ready, setReady] = useState(false);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [catalog, setCatalog] = useState<Category[]>([]);
  const [bootstrap, setBootstrap] = useState<Bootstrap | null>(null);
  const [selection, setSelection] = useState<Selection>({ services: [], categories: [] });
  const [profile, setProfile] = useState<Profile>(emptyProfile);
  const [orders, setOrders] = useState<SavedOrder[]>([]);

  const refresh = useCallback(async () => {
    try {
      const [freshBootstrap, freshCatalog] = await Promise.all([api.bootstrap(), api.categories()]);
      setBootstrap(freshBootstrap);
      setCatalog(freshCatalog);
      writeJson(KEYS.bootstrap, freshBootstrap);
      writeJson(KEYS.catalog, freshCatalog);
      setLoadError(null);
    } catch (error) {
      setLoadError(error instanceof Error ? error.message : 'No pudimos actualizar el catálogo.');
    }
  }, []);

  useEffect(() => {
    (async () => {
      const [cachedCatalog, cachedBootstrap, savedSelection, savedProfile, savedOrders] = await Promise.all([
        readJson<Category[]>(KEYS.catalog, []),
        readJson<Bootstrap | null>(KEYS.bootstrap, null),
        readJson<Selection>(KEYS.selection, { services: [], categories: [] }),
        readJson<Profile>(KEYS.profile, emptyProfile),
        readJson<SavedOrder[]>(KEYS.orders, []),
      ]);
      setCatalog(cachedCatalog);
      setBootstrap(cachedBootstrap);
      setSelection(savedSelection);
      setProfile({ ...emptyProfile, ...savedProfile });
      setOrders(savedOrders);

      if (cachedCatalog.length > 0) {
        setReady(true);
        refresh();
      } else {
        await refresh();
        setReady(true);
      }
    })();
  }, [refresh]);

  const servicesById = useMemo(() => new Map(catalog.flatMap((c) => c.services.map((s) => [s.id, s] as const))), [catalog]);
  const categoriesById = useMemo(() => new Map(catalog.map((c) => [c.id, c] as const)), [catalog]);

  // Si el catálogo cambió (servicio dado de baja), se limpia la selección de IDs que ya no existen.
  const validSelection = useMemo<Selection>(
    () => ({
      services: selection.services.filter((id) => servicesById.has(id)),
      categories: selection.categories.filter((id) => categoriesById.has(id)),
    }),
    [selection, servicesById, categoriesById],
  );

  const updateSelection = useCallback((updater: (current: Selection) => Selection) => {
    setSelection((current) => {
      const next = updater(current);
      writeJson(KEYS.selection, next);
      return next;
    });
  }, []);

  const toggle = (list: number[], id: number) => (list.includes(id) ? list.filter((item) => item !== id) : [...list, id]);

  const value: Store = {
    ready,
    loadError,
    catalog,
    bootstrap,
    servicesById,
    categoriesById,
    selection: validSelection,
    selectedCount: validSelection.services.length + validSelection.categories.length,
    toggleService: (id) => updateSelection((s) => ({ ...s, services: toggle(s.services, id) })),
    toggleCategory: (id) => updateSelection((s) => ({ ...s, categories: toggle(s.categories, id) })),
    clearSelection: () => updateSelection(() => ({ services: [], categories: [] })),
    profile,
    saveProfile: (next) => {
      setProfile(next);
      writeJson(KEYS.profile, next);
    },
    orders,
    rememberOrder: (order) =>
      setOrders((current) => {
        const next = [order, ...current.filter((o) => o.token !== order.token)].slice(0, 20);
        writeJson(KEYS.orders, next);
        return next;
      }),
    forgetOrder: (token) =>
      setOrders((current) => {
        const next = current.filter((o) => o.token !== token);
        writeJson(KEYS.orders, next);
        return next;
      }),
    refresh,
  };

  return <StoreContext.Provider value={value}>{children}</StoreContext.Provider>;
}

export function useStore(): Store {
  const store = useContext(StoreContext);
  if (!store) throw new Error('useStore debe usarse dentro de StoreProvider');
  return store;
}
