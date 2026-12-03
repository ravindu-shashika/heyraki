'use client';

import GarmentVisual from '@/components/GarmentVisual';
import type { Product } from '@/lib/catalog-data';

type View = 'front' | 'back' | 'detail';

export default function ProductMedia({
  product,
  view = 'front',
  className = '',
  showSpecTag = true,
}: {
  product: Product;
  view?: View;
  className?: string;
  showSpecTag?: boolean;
}) {
  // Always prefer images uploaded/served from Laravel backend.
  const gallery = product.images?.length
    ? product.images.map((img) => img.url)
    : product.imageUrl
      ? [product.imageUrl]
      : [];

  if (gallery.length > 0) {
    const index =
      view === 'back'
        ? Math.min(1, gallery.length - 1)
        : view === 'detail'
          ? Math.min(2, gallery.length - 1)
          : 0;
    const src = gallery[index] || gallery[0];

    return (
      <div className={`w-full h-full bg-[#F3F0EA] ${className}`}>
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={src} alt={product.name} className="w-full h-full object-cover" />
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
