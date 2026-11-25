import { Platform } from 'react-native';

import { API_URL } from './config';
import type { Bootstrap, Category, Order } from './types';

/** Error de validación de Laravel (422): mensajes por campo, en castellano. */
export class ValidationError extends Error {
  constructor(public errors: Record<string, string[]>, message: string) {
    super(message);
  }
}

export class NetworkError extends Error {}

async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
  let response: Response;
  try {
    response = await fetch(`${API_URL}/api/v1${path}`, {
      ...init,
      headers: { Accept: 'application/json', ...(init.headers ?? {}) },
    });
  } catch {
    throw new NetworkError('No pudimos conectarnos. Revisá tu conexión e intentá de nuevo.');
  }

  const body = await response.json().catch(() => null);

  if (response.status === 422 && body?.errors) {
    throw new ValidationError(body.errors, body.message ?? 'Revisá los datos.');
  }
  if (response.status === 404) {
    throw new Error('No encontramos lo que buscabas.');
  }
  if (response.status === 429) {
    throw new Error('Hiciste muchos intentos seguidos. Esperá un momento y probá de nuevo.');
  }
  if (!response.ok) {
    throw new Error('Tuvimos un problema. Probá de nuevo en unos minutos.');
  }
  return body as T;
}

export const api = {
  bootstrap: () => request<{ data: Bootstrap }>('/bootstrap').then((r) => r.data),
  categories: () => request<{ data: Category[] }>('/categories').then((r) => r.data),
  search: (q: string) =>
    request<{ data: { services: number[]; categories: number[] } }>(`/search?q=${encodeURIComponent(q)}`).then((r) => r.data),
  order: (token: string) => request<{ data: Order }>(`/requests/${token}`).then((r) => r.data),
  lookup: (code: string, phone: string) =>
    request<{ data: Order }>('/requests/lookup', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ code, phone }),
    }).then((r) => r.data),

  /** Envía la solicitud. Con fotos va como multipart (el servidor recibe photos[]). */
  async createRequest(fields: Record<string, string | number | boolean | number[] | null>, photos: { uri: string; name: string }[]) {
    const form = new FormData();
    for (const [key, value] of Object.entries(fields)) {
      if (value === null || value === '') continue;
      if (Array.isArray(value)) value.forEach((item) => form.append(`${key}[]`, String(item)));
      else form.append(key, typeof value === 'boolean' ? (value ? '1' : '0') : String(value));
    }
    for (const photo of photos) {
      if (Platform.OS === 'web') {
        const blob = await fetch(photo.uri).then((r) => r.blob());
        form.append('photos[]', blob, photo.name);
      } else {
        // React Native acepta { uri, name, type } como archivo en FormData.
        form.append('photos[]', { uri: photo.uri, name: photo.name, type: 'image/jpeg' } as unknown as Blob);
      }
    }
    return request<{ data: Order }>('/requests', { method: 'POST', body: form }).then((r) => r.data);
  },
};
