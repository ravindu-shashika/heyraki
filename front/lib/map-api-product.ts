import type { ApiCategory, ApiProduct } from '@/lib/api';
import type {
  DivisionCategory,
  GenderCategory,
  GarmentSilhouette,
  Product,
  SizeOption,
} from '@/lib/catalog-data';

const ALL_SIZES: SizeOption[] = ['XS', 'S', 'M', 'L', 'XL', '2XL'];

function asSizeOptions(sizes: string[] | undefined): SizeOption[] {
  return (sizes || []).filter((s): s is SizeOption => ALL_SIZES.includes(s as SizeOption));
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
  const gender = (p.gender || p.category?.gender?.name || 'Men') as GenderCategory;
  const division = (p.division || p.category?.division?.name || 'Streetwear') as DivisionCategory;
  const subcategory = p.subcategory || p.category?.name || 'Shirts';
  const tag = (p.tag === 'ACTIVE' || p.tag === 'LIMITED' || p.tag === 'STREET' ? p.tag : 'STREET') as Product['tag'];

  return {
    id: String(p.id),
    numericId: p.id,
    slug: p.slug,
    name: p.name,
    price: p.price,
    gender,
    division,
    tag,
    subcategory,
    silhouette: guessSilhouette(p.name, subcategory, tag),
    description: p.description || '',
    fabricDetails: p.fabric_details || p.fabricDetails || '',
    gsm: p.gsm || '',
    fit: p.fit || '',
    availableSizes: asSizeOptions(p.availableSizes || p.sizes),
    primaryColor: p.primary_color || p.primaryColor || '#18181B',
    secondaryColor: p.secondary_color || p.secondaryColor || '#27272A',
    accentColor: p.accent_color || p.accentColor || '#E11D48',
    colorName: p.color_name || p.colorName || '',
    graphicCode: (p.name.split('—')[0] || p.brand?.name || 'HEYRAKI').trim().slice(0, 14).toUpperCase(),
    dropId: p.drop_label || undefined,
    seriesId: p.series_label || undefined,
    storeStock: { colomboFlagship: p.stock || 0, kandyCityCentre: 0, galleFortStudio: 0 },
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
  return categories
    .filter((g) => g.type === 'gender')
    .map((gender) => ({
      gender: gender.name as GenderCategory,
      slug: gender.slug,
      divisions: (gender.children || [])
        .filter((d) => d.type === 'division')
        .map((division) => ({
          name: division.name as 'Streetwear' | 'Activewear',
          slug: division.slug,
          subcategories: (division.children || []).map((s) => s.name),
        })),
    }));
}
