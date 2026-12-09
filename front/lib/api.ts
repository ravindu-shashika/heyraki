const API_BASE = (process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api').replace(/\/$/, '');

export type ApiBanner = {
  id: number;
  title: string;
  subtitle: string | null;
  body: string | null;
  cta_label: string | null;
  cta_url: string | null;
  image_url: string | null;
  placement: 'announcement' | 'hero' | 'home_secondary' | 'home_featured' | 'teamwear' | string;
  sort_order: number;
};

export type ApiContentBlockStyles = {
  fontSize?: string;
  color?: string;
  backgroundColor?: string;
  fontWeight?: string;
  letterSpacing?: string;
};

export type ApiContentBlock = {
  id: number;
  key: string;
  label: string;
  group: string;
  body: string | null;
  url: string | null;
  styles: ApiContentBlockStyles;
  sort_order: number;
};

export type ApiSchool = {
  id: number;
  name: string;
  slug: string;
  logo_url: string | null;
  sort_order: number;
};

export type ApiTag = {
  id: number;
  name: string;
  slug: string;
  sort_order: number;
};

export type ApiTeamwearImage = {
  id: number;
  url: string;
  is_primary: boolean;
  sort_order: number;
};

export type ApiTeamwearCategory = {
  id: number;
  name: string;
  slug: string;
  type: 'category' | 'subcategory' | string;
  parent_id: number | null;
  sort_order: number;
  children?: ApiTeamwearCategory[];
};

export type ApiTeamwearItem = {
  id: number;
  name: string;
  slug: string;
  summary: string | null;
  description: string | null;
  image_url: string | null;
  images?: ApiTeamwearImage[];
  fabric_details: string | null;
  gsm: string | null;
  fit: string | null;
  base_price: number | null;
  formatted_base_price: string | null;
  min_quantity: number;
  available_sizes: string[];
  color_options: string[];
  size_chart?: {
    unit?: string;
    measures?: string[];
    rows?: Record<string, Record<string, string>>;
  } | null;
  lead_time_days: number | null;
  sort_order: number;
  show_on_catalog?: boolean;
  show_on_teamwear?: boolean;
  show_price?: boolean;
  show_preorder?: boolean;
  teamwear_category_id?: number | null;
  parent_category?: string | null;
  subcategory?: string | null;
  category?: {
    id: number;
    name: string;
    slug: string;
    parent?: { id: number; name: string; slug: string } | null;
  } | null;
  school_id?: number | null;
  school?: ApiSchool | null;
};

export type ApiTeamwearCollectField = {
  key: string;
  label: string;
};

export type ApiTeamwearPreorder = {
  id: number;
  status: 'open' | 'closed' | 'fulfilled' | string;
  quantity: number;
  members_count: number;
  slots_remaining: number;
  accepting_members: boolean;
  closed_reason: string | null;
  share_token: string;
  share_path: string;
  share_url: string;
  event_name: string | null;
  color: string | null;
  collect_fields: ApiTeamwearCollectField[];
  available_sizes: string[];
  color_options: string[];
  item: {
    id: number;
    name: string;
    slug: string;
    summary: string | null;
    description: string | null;
    image_url: string | null;
    images?: ApiTeamwearImage[];
    fabric_details: string | null;
    gsm: string | null;
    fit: string | null;
    size_chart?: ApiTeamwearItem['size_chart'];
    school?: ApiSchool | null;
  } | null;
};

export type CreateTeamwearPreorderPayload = {
  slug: string;
  organizer_name: string;
  organizer_phone: string;
  quantity: number;
  color?: string | null;
  event_name?: string | null;
  notes?: string | null;
};

export type JoinTeamwearPreorderPayload = {
  name: string;
  phone: string;
  [key: string]: string;
};

export type ApiCategory = {
  id: number;
  name: string;
  slug: string;
  type: 'category' | 'subcategory' | string;
  parent_id: number | null;
  sort_order: number;
  show_in_footer?: boolean;
  show_in_series?: boolean;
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
  size_chart?: {
    unit?: string;
    measures?: string[];
    rows?: Record<string, Record<string, string>>;
  } | null;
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
  created_at?: string | null;
};

export type ApiMember = {
  id: number;
  name: string;
  email: string;
  phone: string;
  whatsapp: string;
  address?: string | null;
  city?: string | null;
  created_at?: string | null;
};

export type UpdateMemberProfilePayload = {
  name: string;
  email: string;
  phone: string;
  whatsapp: string;
  address?: string | null;
  city?: string | null;
};

export type UpdateMemberPasswordPayload = {
  current_password: string;
  password: string;
  password_confirmation: string;
};

export type MemberAuthResponse = {
  token: string;
  member: ApiMember;
};

export type RegisterMemberPayload = {
  name: string;
  email: string;
  phone: string;
  whatsapp: string;
  password: string;
  password_confirmation: string;
};

export type LoginMemberPayload = {
  email: string;
  password: string;
};

const MEMBER_TOKEN_KEY = 'heyraki_member_token';

export function getMemberToken(): string | null {
  if (typeof window === 'undefined') return null;
  return window.localStorage.getItem(MEMBER_TOKEN_KEY);
}

export function setMemberToken(token: string | null): void {
  if (typeof window === 'undefined') return;
  if (!token) {
    window.localStorage.removeItem(MEMBER_TOKEN_KEY);
    return;
  }
  window.localStorage.setItem(MEMBER_TOKEN_KEY, token);
}

async function apiFetch<T>(path: string, init?: RequestInit): Promise<T> {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    ...(init?.headers as Record<string, string> | undefined),
  };

  const token = getMemberToken();
  if (token && !headers.Authorization) {
    headers.Authorization = `Bearer ${token}`;
  }

  const res = await fetch(`${API_BASE}${path}`, {
    ...init,
    headers,
  });

  if (!res.ok) {
    if (init?.signal?.aborted) {
      throw new DOMException('Aborted', 'AbortError');
    }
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

  if (res.status === 204) {
    return undefined as T;
  }

  return res.json() as Promise<T>;
}

export type ApiStorefront = {
  products: ApiProduct[];
  categories: ApiCategory[];
  banners: ApiBanner[];
  teamwear: ApiTeamwearItem[];
  teamwear_categories: ApiTeamwearCategory[];
  schools: ApiSchool[];
  content_blocks: ApiContentBlock[];
  tags: ApiTag[];
};

export async function fetchStorefront(init?: { signal?: AbortSignal }): Promise<ApiStorefront> {
  return apiFetch<ApiStorefront>('/storefront', {
    cache: 'no-store',
    signal: init?.signal,
  });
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

export async function fetchContentBlocks() {
  const json = await apiFetch<ApiContentBlock[] | { data: ApiContentBlock[] }>('/content-blocks', {
    cache: 'no-store',
  });
  return unwrapList(json);
}

export async function fetchSchools() {
  const json = await apiFetch<ApiSchool[] | { data: ApiSchool[] }>('/schools');
  return unwrapList(json);
}

export async function fetchTags() {
  const json = await apiFetch<ApiTag[] | { data: ApiTag[] }>('/tags');
  return unwrapList(json);
}

export async function fetchTeamwearCategories() {
  const json = await apiFetch<ApiTeamwearCategory[] | { data: ApiTeamwearCategory[] }>(
    '/teamwear-categories'
  );
  return unwrapList(json);
}

export async function fetchTeamwear(
  schoolOrOpts?: string | { school?: string; placement?: 'catalog' | 'teamwear' }
) {
  const opts =
    typeof schoolOrOpts === 'string' ? { school: schoolOrOpts } : schoolOrOpts || {};
  const params = new URLSearchParams();
  if (opts.school) params.set('school', opts.school);
  if (opts.placement) params.set('placement', opts.placement);
  const q = params.toString();
  const json = await apiFetch<ApiTeamwearItem[] | { data: ApiTeamwearItem[] }>(
    `/teamwear${q ? `?${q}` : ''}`
  );
  return unwrapList(json);
}

export async function fetchTeamwearItem(slug: string, init?: { signal?: AbortSignal }) {
  const json = await apiFetch<ApiTeamwearItem | { data: ApiTeamwearItem }>(
    `/teamwear/${encodeURIComponent(slug)}`,
    { signal: init?.signal }
  );
  return unwrapOne(json);
}

export async function createTeamwearPreorder(payload: CreateTeamwearPreorderPayload) {
  const json = await apiFetch<ApiTeamwearPreorder | { data: ApiTeamwearPreorder }>('/teamwear-preorders', {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  return unwrapOne(json);
}

export async function fetchTeamwearPreorder(token: string) {
  const json = await apiFetch<ApiTeamwearPreorder | { data: ApiTeamwearPreorder }>(
    `/teamwear-preorders/${encodeURIComponent(token)}`
  );
  return unwrapOne(json);
}

export async function joinTeamwearPreorder(token: string, payload: JoinTeamwearPreorderPayload) {
  const json = await apiFetch<
    | { member: { id: number; name: string }; preorder: ApiTeamwearPreorder }
    | { data: { member: { id: number; name: string }; preorder: ApiTeamwearPreorder } }
  >(`/teamwear-preorders/${encodeURIComponent(token)}/members`, {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  return unwrapOne(json);
}

export async function placeOrder(payload: PlaceOrderPayload) {
  const json = await apiFetch<ApiOrder | { data: ApiOrder }>('/orders', {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  return unwrapOne(json);
}

export async function registerMember(payload: RegisterMemberPayload) {
  const json = await apiFetch<MemberAuthResponse | { data: MemberAuthResponse }>('/members/register', {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  const data = unwrapOne(json);
  setMemberToken(data.token);
  return data;
}

export async function loginMember(payload: LoginMemberPayload) {
  const json = await apiFetch<MemberAuthResponse | { data: MemberAuthResponse }>('/members/login', {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  const data = unwrapOne(json);
  setMemberToken(data.token);
  return data;
}

export async function logoutMember() {
  try {
    await apiFetch<{ message?: string }>('/members/logout', { method: 'POST' });
  } finally {
    setMemberToken(null);
  }
}

export async function fetchMemberMe() {
  const json = await apiFetch<ApiMember | { data: ApiMember }>('/members/me');
  return unwrapOne(json);
}

export async function fetchMemberOrders() {
  const json = await apiFetch<ApiOrder[] | { data: ApiOrder[] }>('/members/orders');
  return unwrapList(json);
}

export async function updateMemberProfile(payload: UpdateMemberProfilePayload) {
  const json = await apiFetch<ApiMember | { data: ApiMember }>('/members/me', {
    method: 'PATCH',
    body: JSON.stringify(payload),
  });
  return unwrapOne(json);
}

export async function updateMemberPassword(payload: UpdateMemberPasswordPayload) {
  return apiFetch<{ message?: string }>('/members/password', {
    method: 'PUT',
    body: JSON.stringify(payload),
  });
}

export { API_BASE };
