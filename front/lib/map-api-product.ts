import type { ApiCategory, ApiProduct } from '@/lib/api';
import type {
  GarmentSilhouette,
  Product,
  SizeOption,
} from '@/lib/catalog-data';

const ALL_SIZES: SizeOption[] = ['XS', 'S', 'M', 'L', 'XL', '2XL'];

function asSizeOptions(sizes: string[] | undefined): SizeOption[] {
  return (sizes || []).filter((s): s is SizeOption => ALL_SIZES.includes(s as SizeOption));
}

function asSizeStockMap(raw?: Record<string, number> | null): Partial<Record<SizeOption, number>> {
  return Object.fromEntries(
    Object.entries(raw || {}).filter(([size]) => ALL_SIZES.includes(size as SizeOption))
  ) as Partial<Record<SizeOption, number>>;
}

function guessSilhouette(
  name?: string | null,
  subcategory?: string | null,
  tag?: string | null
): GarmentSilhouette {
  const hay = `${name || ''} ${subcategory || ''}`.toLowerCase();
  if (hay.includes('hoodie')) return 'hoodie';
  if (hay.includes('sweater') || hay.includes('crewneck')) return 'sweater';
  if (hay.includes('sleeveless') || hay.includes('stringer') || hay.includes('tank')) return 'sleeveless';
  if (hay.includes('jersey') || hay.includes('event edition')) return 'varsity-jersey';
  if (hay.includes('short')) return 'shorts';
  if (hay.includes('cargo') || hay.includes('pant') || hay.includes('jogger')) return 'cargo-pants';
  if (hay.includes('gym') || hay.includes('compression') || tag === 'ACTIVE') return 'gym-shirt';
  return 'oversized-tee';
}

export function mapApiProduct(p: ApiProduct): Product {
  const category =
    p.parent_category ||
    p.category?.parent?.name ||
    'Tops';
  const subcategory = p.subcategory || p.category?.name || 'T-Shirts';
  const tag = (p.tag === 'ACTIVE' || p.tag === 'LIMITED' || p.tag === 'STREET' ? p.tag : 'STREET') as Product['tag'];
  const onlineSizeStocks = asSizeStockMap(p.online_size_stocks);
  const sizeStocks = asSizeStockMap(p.size_stocks);

  return {
    id: String(p.id),
    numericId: p.id,
    slug: p.slug,
    name: p.name,
    price: p.price,
    category,
    tag,
    subcategory,
    silhouette: guessSilhouette(p.name, subcategory, tag),
    description: p.description || '',
    fabricDetails: p.fabric_details || p.fabricDetails || '',
    gsm: p.gsm || '',
    fit: p.fit || '',
    availableSizes: asSizeOptions(
      p.availableSizes ||
        Object.entries(onlineSizeStocks)
          .filter(([, qty]) => (qty || 0) > 0)
          .map(([size]) => size)
    ),
    sizeStocks,
    onlineSizeStocks,
    primaryColor: p.primary_color || p.primaryColor || '#18181B',
    secondaryColor: p.secondary_color || p.secondaryColor || '#27272A',
    accentColor: p.accent_color || p.accentColor || '#E11D48',
    colorName: p.color_name || p.colorName || '',
    graphicCode: (p.name.split('—')[0] || p.brand?.name || 'HEYRAKI').trim().slice(0, 14).toUpperCase(),
    dropId: p.drop_label || undefined,
    seriesId: p.series_label || undefined,
    sizeChart: p.size_chart
      ? {
          unit: p.size_chart.unit || 'in',
          measures: Array.isArray(p.size_chart.measures) ? p.size_chart.measures : [],
          rows: p.size_chart.rows || {},
        }
      : null,
    storeStocks: (p.store_stocks || []).map((row) => ({
      storeId: row.store_id,
      storeName: row.store_name,
      city: row.city,
      address: row.address,
      isOnline: row.is_online,
      sizes: asSizeStockMap(row.sizes),
    })),
    imageUrl: p.image_url,
    images: (p.images || []).map((img) => ({
      id: img.id,
      url: img.url,
      isPrimary: img.is_primary,
    })),
    brandName: p.brand?.name,
  };
}

export function mapApiTaxonomy(categories: ApiCategory[]) {
  const byKey = new Map<
    string,
    { name: string; slug: string; subcategories: string[] }
  >();

  for (const category of categories) {
    if (category.type !== 'category') continue;
    // Dedupe duplicate category rows (same name or slug) from Admin
    const key = (category.slug || category.name).trim().toLowerCase();
    const nameKey = category.name.trim().toLowerCase();
    const existing = byKey.get(key) || byKey.get(nameKey);
    const subs = (category.children || [])
      .filter((s) => s.type === 'subcategory')
      .map((s) => s.name);

    if (!existing) {
      const entry = {
        name: category.name,
        slug: category.slug || category.name,
        subcategories: [...new Set(subs)],
      };
      byKey.set(key, entry);
      byKey.set(nameKey, entry);
      continue;
    }

    existing.subcategories = [...new Set([...existing.subcategories, ...subs])];
    byKey.set(key, existing);
    byKey.set(nameKey, existing);
  }

  // Unique by object identity (nameKey + slugKey may point to same entry)
  return Array.from(new Set(byKey.values()));
}
