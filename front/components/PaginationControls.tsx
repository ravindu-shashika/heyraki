'use client';

import React from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

type PaginationControlsProps = {
  page: number;
  totalPages: number;
  onPageChange: (page: number) => void;
  className?: string;
};

export default function PaginationControls({
  page,
  totalPages,
  onPageChange,
  className = '',
}: PaginationControlsProps) {
  if (totalPages <= 1) return null;

  const safePage = Math.min(Math.max(1, page), totalPages);
  const pages = Array.from({ length: totalPages }, (_, i) => i + 1);
  const visible =
    totalPages <= 7
      ? pages
      : pages.filter(
          (p) => p === 1 || p === totalPages || Math.abs(p - safePage) <= 1
        );

  const withEllipsis: Array<number | '…'> = [];
  visible.forEach((p, idx) => {
    if (idx > 0 && p - (visible[idx - 1] as number) > 1) {
      withEllipsis.push('…');
    }
    withEllipsis.push(p);
  });

  return (
    <nav
      className={`flex flex-wrap items-center justify-center gap-1.5 pt-2 ${className}`}
      aria-label="Pagination"
    >
      <button
        type="button"
        disabled={safePage <= 1}
        onClick={() => onPageChange(Math.max(1, safePage - 1))}
        className="inline-flex items-center justify-center w-10 h-10 rounded-xl border border-zinc-200 bg-white disabled:opacity-40 cursor-pointer hover:border-zinc-900"
        aria-label="Previous page"
      >
        <ChevronLeft className="w-4 h-4" />
      </button>

      {withEllipsis.map((item, idx) =>
        item === '…' ? (
          <span key={`e-${idx}`} className="px-2 text-xs text-zinc-400">
            …
          </span>
        ) : (
          <button
            key={item}
            type="button"
            onClick={() => onPageChange(item)}
            className={`min-w-10 h-10 px-3 rounded-xl text-xs font-bold cursor-pointer ${
              item === safePage
                ? 'bg-zinc-950 text-white'
                : 'border border-zinc-200 bg-white text-zinc-700 hover:border-zinc-900'
            }`}
            aria-current={item === safePage ? 'page' : undefined}
          >
            {item}
          </button>
        )
      )}

      <button
        type="button"
        disabled={safePage >= totalPages}
        onClick={() => onPageChange(Math.min(totalPages, safePage + 1))}
        className="inline-flex items-center justify-center w-10 h-10 rounded-xl border border-zinc-200 bg-white disabled:opacity-40 cursor-pointer hover:border-zinc-900"
        aria-label="Next page"
      >
        <ChevronRight className="w-4 h-4" />
      </button>
    </nav>
  );
}
