'use client';

import GarmentVisual from '@/components/GarmentVisual';
import type { Product } from '@/lib/catalog-data';

type View = 'front' | 'back' | 'detail';

/** All uploaded product image URLs (primary first when flagged). */
export function getProductGalleryUrls(product: Product): string[] {
  if (product.images?.length) {
    const sorted = [...product.images].sort((a, b) => {
      if (a.isPrimary === b.isPrimary) return 0;
      return a.isPrimary ? -1 : 1;
    });
    return sorted.map((img) => img.url).filter(Boolean);
  }
  if (product.imageUrl) return [product.imageUrl];
  return [];
}

export function resolveProductMediaSrc(
  product: Product,
  view: View = 'front',
  imageIndex?: number
): string | null {
  const gallery = getProductGalleryUrls(product);
  if (gallery.length === 0) return null;

  if (typeof imageIndex === 'number' && imageIndex >= 0) {
    return gallery[Math.min(imageIndex, gallery.length - 1)] || gallery[0];
  }

  const index =
    view === 'back'
      ? Math.min(1, gallery.length - 1)
      : view === 'detail'
        ? Math.min(2, gallery.length - 1)
        : 0;

  return gallery[index] || gallery[0] || null;
}

export default function ProductMedia({
  product,
  view = 'front',
  imageIndex,
  className = '',
  showSpecTag = true,
  objectFit = 'cover',
}: {
  product: Product;
  view?: View;
  /** When set, picks that gallery image (all uploaded images). */
  imageIndex?: number;
  className?: string;
  showSpecTag?: boolean;
  objectFit?: 'cover' | 'contain';
}) {
  const src = resolveProductMediaSrc(product, view, imageIndex);

  if (src) {
    return (
      <div className={`w-full h-full bg-[#F3F0EA] ${className}`}>
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img
          src={src}
          alt={product.name}
          className={`w-full h-full ${objectFit === 'contain' ? 'object-contain' : 'object-cover'}`}
        />
      </div>
    );
  }

  return (
    <div className={`w-full h-full ${className}`}>
      <GarmentVisual
        silhouette={product.silhouette}
        primaryColor={product.primaryColor}
        secondaryColor={product.secondaryColor}
        accentColor={product.accentColor}
        graphicCode={product.graphicCode}
        view={view}
        gsm={product.gsm}
        showSpecTag={showSpecTag}
      />
    </div>
  );
}
