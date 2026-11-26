export type Option = { value: string; label: string };

export type Service = {
  id: number;
  category_id: number;
  name: string;
  slug: string;
  description: string | null;
  is_active: boolean;
  risk_warning: string | null;
  url?: string;
};

export type Category = {
  id: number;
  name: string;
  short_name: string;
  slug: string;
  icon: string;
  description: string | null;
  risk_warning: string | null;
  url: string;
  services: Service[];
};

export type Bootstrap = {
  business: {
    name: string;
    tagline: string;
    whatsapp: string | null;
    whatsapp_message: string | null;
    /** Redes cargadas en el panel: { instagram: url, facebook: url, … } */
    socials: Partial<Record<'instagram' | 'facebook' | 'tiktok' | 'youtube' | 'linkedin' | 'x', string>>;
    email: string | null;
    coverage: string | null;
    hours: string | null;
    legal_reviewed: boolean;
  };
  links: { web: string; privacy: string; terms: string; companies: string; real_estate: string };
  limits: { max_photos: number; max_photo_kb: number };
  options: { segments: Option[]; property_types: Option[]; urgencies: Option[]; time_slots: Option[] };
  faqs: { question: string; answer: string }[];
};

export type Order = {
  code: string;
  token: string;
  first_name: string;
  created_at: string;
  summary: string;
  locality: string;
  segment: string;
  urgency: Option;
  status: { value: string; label: string; message: string; is_cancelled: boolean };
  steps: Option[];
  quote: { amount: number; url: string } | null;
  web_url: string;
  whatsapp_url: string | null;
};

/** Pedido guardado en el celular (como «Pedidos» en la web). */
export type SavedOrder = { token: string; code: string; summary: string };

export type Profile = { name: string; phone: string; email: string; locality: string };
