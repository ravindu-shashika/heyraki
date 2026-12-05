const API_BASE = (process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api').replace(/\/$/, '');

export type ApiBanner = {
  id: number;
  title: string;
  subtitle: string | null;
  body: string | null;
  cta_label: string | null;
  cta_url: string | null;
  image_url: string | null;
  placement: 'announcement' | 'hero' | 'home_secondary' | string;
  sort_order: number;
};

export type ApiTeamwearItem = {
  id: number;
  name: string;
  slug: string;
  summary: string | null;
  description: string | null;
  image_url: string | null;
  fabric_details: string | null;
  gsm: string | null;
  fit: string | null;
  base_price: number | null;
  formatted_base_price: string | null;
  min_quantity: number;
  available_sizes: string[];
  color_options: string[];
  lead_time_days: number | null;
  sort_order: number;
};

export type ApiCategory = {
  id: number;
  name: string;
  slug: string;
  type: 'category' | 'subcategory' | string;
  parent_id: number | null;
  sort_order: number;
  children?: ApiCategory[];
};

export type ApiProductImage = {
  id: number;
  url: string;
  is_primary: boolean;
  sort_order: number;
};

export type ApiProduct = {
  id: number;
  name: string;
  slug: string;
  price: number;
  formatted_price: string;
  description: string | null;
  fabric_details: string | null;
  gsm: string | null;
  fit: string | null;
  tag: 'STREET' | 'ACTIVE' | 'LIMITED' | string;
  color_name: string | null;
  primary_color: string | null;
  secondary_color: string | null;
  accent_color: string | null;
  sizes: string[];
  size_stocks?: Record<string, number>;
  online_size_stocks?: Record<string, number>;
  store_stocks?: Array<{
    store_id: number;
    store_name: string;
    city?: string | null;
    address?: string | null;
    is_online: boolean;
    sizes: Record<string, number>;
  }>;
  stock: number;
  drop_label: string | null;
  series_label: string | null;
  is_featured: boolean;
  image_url: string;
  brand?: { id: number; name: string; slug: string; logo_url: string | null } | null;
  category?: {
    id: number;
    name: string;
    slug: string;
    parent?: { id: number; name: string; slug: string } | null;
  } | null;
  images?: ApiProductImage[];
  parent_category?: string | null;
  subcategory?: string | null;
  availableSizes?: string[];
  fabricDetails?: string | null;
  colorName?: string | null;
  primaryColor?: string | null;
  secondaryColor?: string | null;
  accentColor?: string | null;
};

export type PlaceOrderPayload = {
  first_name: string;
  last_name: string;
  email: string;
  phone: string;
  address: string;
  city: string;
  notes?: string;
  items: Array<{ product_id: number; size: string; quantity: number }>;
};

export type ApiOrder = {
  id: number;
  order_number: string;
  payment_method: string;
  status: string;
  total: number;
  formatted_total: string;
  customer: {
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
    address: string;
    city: string;
  };
  items?: Array<{
    product_id: number | null;
    product_name: string;
    size: string;
    quantity: number;
    unit_price: number;
    line_total: number;
  }>;
};

async function apiFetch<T>(path: string, init?: RequestInit): Promise<T> {
  const res = await fetch(`${API_BASE}${path}`, {
    ...init,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(init?.headers || {}),
    },
  });

  if (!res.ok) {
    let message = `API ${res.status}`;
    try {
      const body = await res.json();
      message = body.message || body.error || message;
      if (body.errors) {
        message = Object.values(body.errors).flat().join(' ');
      }
    } catch {
      // ignore
    }
    throw new Error(message);
  }

  return res.json() as Promise<T>;
}

function unwrapList<T>(payload: T[] | { data: T[] }): T[] {
  return Array.isArray(payload) ? payload : payload.data;
}

function unwrapOne<T>(payload: T | { data: T }): T {
  return payload && typeof payload === 'object' && 'data' in (payload as object)
    ? (payload as { data: T }).data
    : (payload as T);
}

export async function fetchProducts(params: Record<string, string | undefined> = {}) {
  const qs = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value) qs.set(key, value);
  });
  const suffix = qs.toString() ? `?${qs}` : '';
  const json = await apiFetch<ApiProduct[] | { data: ApiProduct[] }>(`/products${suffix}`);
  return unwrapList(json);
}

export async function fetchProduct(slug: string) {
  const json = await apiFetch<ApiProduct | { data: ApiProduct }>(`/products/${slug}`);
  return unwrapOne(json);
}

export async function fetchCategories() {
  const json = await apiFetch<ApiCategory[] | { data: ApiCategory[] }>('/categories');
  return unwrapList(json);
}

export async function fetchBanners(placement?: string) {
  const suffix = placement ? `?placement=${encodeURIComponent(placement)}` : '';
  const json = await apiFetch<ApiBanner[] | { data: ApiBanner[] }>(`/banners${suffix}`);
  return unwrapList(json);
}

export async function fetchTeamwear() {
  const json = await apiFetch<ApiTeamwearItem[] | { data: ApiTeamwearItem[] }>('/teamwear');
  return unwrapList(json);
}

export async function placeOrder(payload: PlaceOrderPayload) {
  const json = await apiFetch<ApiOrder | { data: ApiOrder }>('/orders', {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  return unwrapOne(json);
}

export { API_BASE };
