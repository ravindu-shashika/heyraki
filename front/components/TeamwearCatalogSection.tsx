'use client';

import React, { useEffect, useMemo, useState } from 'react';
import type { ApiTeamwearCategory, ApiTeamwearItem } from '@/lib/api';
import { formatLKR } from '@/lib/catalog-data';
import PaginationControls from '@/components/PaginationControls';

const PAGE_SIZE = 12;

type TeamwearCatalogSectionProps = {
  items: ApiTeamwearItem[];
  categories: ApiTeamwearCategory[];
  loading?: boolean;
  onOpenItem: (item: ApiTeamwearItem) => void;
};

export default function TeamwearCatalogSection({
  items,
  categories,
  loading,
  onOpenItem,
}: TeamwearCatalogSectionProps) {
  const [categoryName, setCategoryName] = useState<string>('All');
  const [subcategoryName, setSubcategoryName] = useState<string>('All');
  const [page, setPage] = useState(1);

  const taxonomy = useMemo(
    () =>
      [...categories]
        .filter((c) => c.type === 'category')
        .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0))
        .map((c) => ({
          name: c.name,
          subcategories: [...(c.children || [])]
            .filter((s) => s.type === 'subcategory')
            .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0))
            .map((s) => s.name),
        })),
    [categories]
  );

  useEffect(() => {
    setPage(1);
  }, [categoryName, subcategoryName]);

  const filtered = useMemo(() => {
    return items.filter((item) => {
      if (!item.show_on_catalog) return false;
      const parent = item.parent_category || item.category?.parent?.name || '';
      const sub = item.subcategory || item.category?.name || '';
      if (categoryName !== 'All' && parent !== categoryName) return false;
      if (subcategoryName !== 'All' && sub !== subcategoryName) return false;
      return true;
    });
  }, [items, categoryName, subcategoryName]);

  const totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
  const safePage = Math.min(page, totalPages);
  const pageItems = filtered.slice((safePage - 1) * PAGE_SIZE, safePage * PAGE_SIZE);

  const activeSubs =
    categoryName === 'All'
      ? []
      : taxonomy.find((t) => t.name === categoryName)?.subcategories || [];

  return (
    <div className="grid grid-cols-1 lg:grid-cols-[240px_minmax(0,1fr)] gap-8 lg:gap-10">
      <aside className="space-y-6">
        <div>
          <p className="text-[11px] font-mono uppercase tracking-[0.22em] text-zinc-500 mb-3">
            Categories
          </p>
          <div className="space-y-1">
            <button
              type="button"
              onClick={() => {
                setCategoryName('All');
                setSubcategoryName('All');
              }}
              className={`block w-full text-left px-3 py-2 rounded-xl text-sm font-bold transition cursor-pointer ${
                categoryName === 'All'
                  ? 'bg-zinc-950 text-white'
                  : 'text-zinc-700 hover:bg-zinc-100'
              }`}
            >
              All
            </button>
            {taxonomy.map((cat) => (
              <button
                key={cat.name}
                type="button"
                onClick={() => {
                  setCategoryName(cat.name);
                  setSubcategoryName('All');
                }}
                className={`block w-full text-left px-3 py-2 rounded-xl text-sm font-bold transition cursor-pointer ${
                  categoryName === cat.name
                    ? 'bg-zinc-950 text-white'
                    : 'text-zinc-700 hover:bg-zinc-100'
                }`}
              >
                {cat.name}
              </button>
            ))}
          </div>
        </div>

        {activeSubs.length > 0 && (
          <div>
            <p className="text-[11px] font-mono uppercase tracking-[0.22em] text-zinc-500 mb-3">
              Subcategories
            </p>
            <div className="space-y-1">
              <button
                type="button"
                onClick={() => setSubcategoryName('All')}
                className={`block w-full text-left px-3 py-2 rounded-xl text-sm transition cursor-pointer ${
                  subcategoryName === 'All'
                    ? 'bg-zinc-100 font-bold text-zinc-950'
                    : 'text-zinc-600 hover:bg-zinc-50'
                }`}
              >
                All in {categoryName}
              </button>
              {activeSubs.map((sub) => (
                <button
                  key={sub}
                  type="button"
                  onClick={() => setSubcategoryName(sub)}
                  className={`block w-full text-left px-3 py-2 rounded-xl text-sm transition cursor-pointer ${
                    subcategoryName === sub
                      ? 'bg-zinc-100 font-bold text-zinc-950'
                      : 'text-zinc-600 hover:bg-zinc-50'
                  }`}
                >
                  {sub}
                </button>
              ))}
            </div>
          </div>
        )}
      </aside>

      <section className="space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-3 border-b border-zinc-200 pb-4">
          <div>
            <p className="text-[11px] font-mono uppercase tracking-[0.22em] text-zinc-500">
              Teamwear Catalog
            </p>
            <h2 className="text-2xl sm:text-3xl font-extrabold tracking-tight text-zinc-950">
              {categoryName === 'All'
                ? 'All packs'
                : subcategoryName === 'All'
                  ? categoryName
                  : `${categoryName} · ${subcategoryName}`}
            </h2>
          </div>
          <p className="text-xs text-zinc-500 font-mono">
            {filtered.length} {filtered.length === 1 ? 'item' : 'items'}
          </p>
        </div>

        {loading && items.length === 0 ? (
          <p className="text-sm text-zinc-500 py-16 text-center">Loading catalog…</p>
        ) : pageItems.length === 0 ? (
          <p className="text-sm text-zinc-500 py-16 text-center">
            No teamwear packs in this category yet.
          </p>
        ) : (
          <div className="grid grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
            {pageItems.map((item) => (
              <button
                key={item.id}
                type="button"
                onClick={() => onOpenItem(item)}
                className="group text-left bg-white rounded-2xl border border-zinc-200/90 hover:border-zinc-900 overflow-hidden shadow-[0_8px_24px_rgba(15,15,20,0.04)] hover:shadow-[0_20px_40px_rgba(15,15,20,0.1)] transition-all cursor-pointer"
              >
                <div className="aspect-[4/5] bg-[#F3F0EA] overflow-hidden border-b border-zinc-100">
                  {item.image_url ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img
                      src={item.image_url}
                      alt={item.name}
                      className="h-full w-full object-cover group-hover:scale-[1.03] transition-transform duration-500"
                    />
                  ) : (
                    <div className="h-full w-full bg-gradient-to-br from-zinc-200 to-zinc-100" />
                  )}
                </div>
                <div className="p-3.5 sm:p-4 space-y-1.5">
                  <p className="text-[10px] font-mono uppercase tracking-wider text-zinc-500">
                    {item.parent_category && item.subcategory
                      ? `${item.parent_category} · ${item.subcategory}`
                      : 'Teamwear'}
                  </p>
                  <h3 className="text-sm font-bold text-zinc-950 line-clamp-2 group-hover:text-[#E11D48]">
                    {item.name}
                  </h3>
                  {item.summary && (
                    <p className="text-xs text-zinc-500 line-clamp-2">{item.summary}</p>
                  )}
                  {item.show_price !== false && (
                    <p className="text-sm font-extrabold font-mono tabular-nums text-zinc-950 pt-1">
                      {item.base_price != null
                        ? `From ${formatLKR(item.base_price)}`
                        : 'Quote on request'}
                    </p>
                  )}
                </div>
              </button>
            ))}
          </div>
        )}

        <PaginationControls page={safePage} totalPages={totalPages} onPageChange={setPage} />
      </section>
    </div>
  );
}
