import { useEffect, useMemo, useState } from 'react';

import { api } from './api';
import { normalize } from './format';
import type { Category } from './types';

type Matches = { term: string; services: Set<number>; categories: Set<number> } | null;

/**
 * Búsqueda del catálogo: usa la API (sin tildes, con sinónimos, igual que la web).
 * Sin conexión filtra en el celular por nombre, así nunca queda en blanco.
 */
export function useCatalogSearch(catalog: Category[], query: string) {
  const term = query.trim();
  const [found, setFound] = useState<Matches>(null);
  const searching = term.length >= 2;
  // Solo se usan los resultados del término actual; mientras llega la respuesta se muestra «buscando».
  const matches = searching && found?.term === term ? found : null;
  const loading = searching && found?.term !== term;

  useEffect(() => {
    if (term.length < 2) return;
    let cancelled = false;
    const timer = setTimeout(async () => {
      try {
        const result = await api.search(term);
        if (!cancelled) setFound({ term, services: new Set(result.services), categories: new Set(result.categories) });
      } catch {
        if (cancelled) return;
        const words = normalize(term).split(/\s+/);
        const hit = (text: string) => words.every((word) => normalize(text).includes(word));
        const services = new Set(catalog.flatMap((c) => c.services).filter((s) => hit(s.name)).map((s) => s.id));
        const categories = new Set(catalog.filter((c) => hit(c.name) || c.services.some((s) => services.has(s.id))).map((c) => c.id));
        setFound({ term, services, categories });
      }
    }, 300);
    return () => {
      cancelled = true;
      clearTimeout(timer);
    };
  }, [term, catalog]);

  const results = useMemo(() => {
    if (!matches) return catalog;
    return catalog
      .filter((category) => matches.categories.has(category.id))
      .map((category) => {
        const hits = category.services.filter((service) => matches.services.has(service.id));
        // Si coincide el rubro pero ningún servicio (ej.: «pintor»), se muestran todos los del rubro.
        return { ...category, services: hits.length > 0 ? hits : category.services };
      });
  }, [catalog, matches]);

  return {
    results,
    isSearching: matches !== null,
    loading,
    matchCount: matches ? matches.services.size : null,
  };
}
