'use client';

import React, { useEffect, useMemo, useState } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import type { ApiSchool, ApiTeamwearItem } from '@/lib/api';
import { formatLKR } from '@/lib/catalog-data';

const PAGE_SIZE = 8;

type TeamwearSectionProps = {
  items: ApiTeamwearItem[];
  schools: ApiSchool[];
  loading?: boolean;
  onOpenItem: (item: ApiTeamwearItem) => void;
};

export default function TeamwearSection({
  items,
  schools,
  loading,
  onOpenItem,
}: TeamwearSectionProps) {
  const [schoolSlug, setSchoolSlug] = useState<string>('');
  const [page, setPage] = useState(1);

  useEffect(() => {
    if (!schoolSlug && schools.length > 0) {
      setSchoolSlug(schools[0].slug);
    }
  }, [schools, schoolSlug]);

  useEffect(() => {
    setPage(1);
  }, [schoolSlug]);

  const selectedSchool = useMemo(
    () => schools.find((s) => s.slug === schoolSlug) || schools[0] || null,
    [schools, schoolSlug]
  );

  const filtered = useMemo(() => {
    if (!selectedSchool) return items;
    return items.filter(
      (item) =>
        item.school?.slug === selectedSchool.slug || item.school_id === selectedSchool.id
    );
  }, [items, selectedSchool]);

  const totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
  const safePage = Math.min(page, totalPages);
  const pageItems = filtered.slice((safePage - 1) * PAGE_SIZE, safePage * PAGE_SIZE);

  return (
    <div className="space-y-10">
      {schools.length > 0 && (
        <section className="space-y-4">
          <p className="text-[11px] font-mono uppercase tracking-[0.22em] text-zinc-500">
            Select school
          </p>
          <div className="flex flex-wrap gap-3">
            {schools.map((school) => {
              const active = selectedSchool?.slug === school.slug;
              return (
                <button
                  key={school.id}
                  type="button"
                  onClick={() => setSchoolSlug(school.slug)}
                  className={`inline-flex items-center gap-2.5 rounded-2xl border px-3.5 py-2.5 text-left transition cursor-pointer ${
                    active
                      ? 'border-zinc-950 bg-zinc-950 text-white'
                      : 'border-zinc-200 bg-white text-zinc-950 hover:border-zinc-400'
                  }`}
                >
                  {school.logo_url ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img
                      src={school.logo_url}
                      alt=""
                      className="h-9 w-9 rounded-xl object-cover bg-white"
                    />
                  ) : (
                    <span
                      className={`h-9 w-9 rounded-xl inline-flex items-center justify-center text-xs font-bold ${
                        active ? 'bg-white/15' : 'bg-zinc-100 text-zinc-600'
                      }`}
                    >
                      {school.name.slice(0, 1).toUpperCase()}
                    </span>
                  )}
                  <span className="text-sm font-bold pr-1">{school.name}</span>
                </button>
              );
            })}
          </div>
        </section>
      )}

      <section className="space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-3 border-b border-zinc-200 pb-4">
          <div>
            <p className="text-[11px] font-mono uppercase tracking-[0.22em] text-zinc-500">
              Teamwear packs
            </p>
            <h2 className="text-2xl sm:text-3xl font-extrabold tracking-tight text-zinc-950">
              {selectedSchool?.name || 'All schools'}
            </h2>
          </div>
          <p className="text-xs text-zinc-500 font-mono">
            {filtered.length} {filtered.length === 1 ? 'item' : 'items'}
          </p>
        </div>

        {loading && items.length === 0 ? (
          <p className="text-sm text-zinc-500 py-16 text-center">Loading teamwear…</p>
        ) : pageItems.length === 0 ? (
          <p className="text-sm text-zinc-500 py-16 text-center">
            No teamwear packs for this school yet.
          </p>
        ) : (
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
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
                    Teamwear
                  </p>
                  <h3 className="text-sm font-bold text-zinc-950 line-clamp-2 group-hover:text-[#E11D48]">
                    {item.name}
                  </h3>
                  {item.summary && (
                    <p className="text-xs text-zinc-500 line-clamp-2">{item.summary}</p>
                  )}
                  <p className="text-sm font-extrabold font-mono tabular-nums text-zinc-950 pt-1">
                    {item.base_price != null
                      ? `From ${formatLKR(item.base_price)}`
                      : 'Quote on request'}
                  </p>
                </div>
              </button>
            ))}
          </div>
        )}

        {filtered.length > PAGE_SIZE && (
          <div className="flex items-center justify-center gap-3 pt-2">
            <button
              type="button"
              disabled={safePage <= 1}
              onClick={() => setPage((p) => Math.max(1, p - 1))}
              className="inline-flex items-center justify-center w-10 h-10 rounded-xl border border-zinc-200 bg-white disabled:opacity-40 cursor-pointer"
              aria-label="Previous page"
            >
              <ChevronLeft className="w-4 h-4" />
            </button>
            <span className="text-xs font-mono font-bold tabular-nums text-zinc-700">
              {safePage} / {totalPages}
            </span>
            <button
              type="button"
              disabled={safePage >= totalPages}
              onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
              className="inline-flex items-center justify-center w-10 h-10 rounded-xl border border-zinc-200 bg-white disabled:opacity-40 cursor-pointer"
              aria-label="Next page"
            >
              <ChevronRight className="w-4 h-4" />
            </button>
          </div>
        )}
      </section>
    </div>
  );
}
