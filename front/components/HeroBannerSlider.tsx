'use client';

import React, { useCallback, useEffect, useState } from 'react';
import { AnimatePresence, motion } from 'motion/react';
import { ArrowRight, ChevronLeft, ChevronRight } from 'lucide-react';
import type { ApiBanner } from '@/lib/api';

type HeroBannerSliderProps = {
  banners: ApiBanner[];
  onShopFallback: () => void;
  loading?: boolean;
  /** `hero` = full-viewport home/teamwear; `section` = shorter mid-page carousel */
  variant?: 'hero' | 'section';
};

const AUTOPLAY_MS = 5000;

const HEIGHT = {
  hero: 'min-h-[52vh] sm:min-h-[62vh] lg:min-h-[70vh]',
  section: 'min-h-[36vh] sm:min-h-[40vh] lg:min-h-[44vh]',
} as const;

const TITLE = {
  hero: 'text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-[1.05] text-white',
  section: 'text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight leading-[1.08] text-white',
} as const;

const CONTENT_PAD = {
  hero: 'pb-14 sm:pb-16 lg:pb-20',
  section: 'pb-12 sm:pb-14',
} as const;

function HeroLoadingSkeleton({ variant }: { variant: 'hero' | 'section' }) {
  const height = HEIGHT[variant];
  const shell =
    variant === 'section'
      ? 'relative w-full bg-zinc-950 text-white overflow-hidden rounded-2xl'
      : 'relative w-full bg-zinc-950 text-white overflow-hidden';

  return (
    <section className={shell} aria-busy="true" aria-label="Loading banners">
      <div className={`relative ${height} flex items-end ${CONTENT_PAD[variant]}`}>
        <div className="absolute inset-0 bg-gradient-to-br from-zinc-900 via-zinc-950 to-black" />
        <div className="absolute inset-0 overflow-hidden">
          <motion.div
            className="absolute inset-y-0 w-1/2 bg-gradient-to-r from-transparent via-white/10 to-transparent skew-x-12"
            initial={{ x: '-60%' }}
            animate={{ x: '180%' }}
            transition={{ duration: 1.4, repeat: Infinity, ease: 'easeInOut' }}
          />
        </div>

        <div
          className={`relative z-10 w-full space-y-4 sm:space-y-5 ${
            variant === 'section' ? 'px-5 sm:px-8' : 'max-w-[1380px] mx-auto px-4 sm:px-8'
          }`}
        >
          <div className="h-3 w-36 rounded-full bg-white/15" />
          <div className="space-y-3">
            <div className="h-10 sm:h-14 w-[min(100%,28rem)] rounded-xl bg-white/15" />
            <div className="h-10 sm:h-14 w-[min(85%,22rem)] rounded-xl bg-white/10" />
          </div>
          <div className="h-4 w-[min(100%,24rem)] rounded-full bg-white/10" />
          <div className="h-4 w-[min(70%,18rem)] rounded-full bg-white/10" />
          <div className="h-11 w-36 rounded-full bg-white/20 mt-2" />
        </div>

        <div className="absolute bottom-6 left-1/2 -translate-x-1/2 z-10 flex items-center gap-2">
          <span className="h-1.5 w-8 rounded-full bg-white/35" />
          <span className="h-1.5 w-2.5 rounded-full bg-white/20" />
          <span className="h-1.5 w-2.5 rounded-full bg-white/20" />
        </div>
      </div>
    </section>
  );
}

export default function HeroBannerSlider({
  banners,
  onShopFallback,
  loading = false,
  variant = 'hero',
}: HeroBannerSliderProps) {
  const [index, setIndex] = useState(0);
  const [direction, setDirection] = useState(1);
  const [autoplayToken, setAutoplayToken] = useState(0);
  const count = banners.length;
  const height = HEIGHT[variant];
  const isSection = variant === 'section';

  const goTo = useCallback(
    (next: number, dir?: number) => {
      if (count === 0) return;
      const normalized = ((next % count) + count) % count;
      setDirection(dir ?? (normalized > index ? 1 : -1));
      setIndex(normalized);
      setAutoplayToken((token) => token + 1);
    },
    [count, index]
  );

  const goNext = useCallback(() => {
    if (count === 0) return;
    setDirection(1);
    setIndex((current) => (current + 1) % count);
    setAutoplayToken((token) => token + 1);
  }, [count]);

  const goPrev = useCallback(() => {
    if (count === 0) return;
    setDirection(-1);
    setIndex((current) => (current - 1 + count) % count);
    setAutoplayToken((token) => token + 1);
  }, [count]);

  useEffect(() => {
    if (count <= 1) return;
    const timer = window.setInterval(() => {
      setDirection(1);
      setIndex((current) => (current + 1) % count);
    }, AUTOPLAY_MS);
    return () => window.clearInterval(timer);
  }, [count, autoplayToken]);

  useEffect(() => {
    if (index >= count && count > 0) {
      setIndex(0);
    }
  }, [count, index]);

  useEffect(() => {
    if (count <= 1) return;
    const urls = [banners[(index + 1) % count]?.image_url, banners[(index - 1 + count) % count]?.image_url];
    for (const url of urls) {
      if (!url) continue;
      const img = new window.Image();
      img.src = url;
    }
  }, [banners, count, index]);

  if (loading && count === 0) {
    return <HeroLoadingSkeleton variant={variant} />;
  }

  if (count === 0) {
    if (isSection) return null;
    return (
      <section className="relative w-full bg-zinc-950 overflow-hidden">
        <div className={`${height} bg-gradient-to-br from-zinc-900 via-zinc-950 to-black`} />
      </section>
    );
  }

  const active = banners[index] ?? banners[0];

  const handleCta = () => {
    const url = active.cta_url?.trim();
    if (url) {
      if (url.startsWith('http://') || url.startsWith('https://')) {
        window.open(url, '_blank', 'noopener,noreferrer');
        return;
      }
      if (url.startsWith('/')) {
        window.location.assign(url);
        return;
      }
    }
    onShopFallback();
  };

  const shell = isSection
    ? 'relative w-full bg-zinc-950 text-white overflow-hidden rounded-2xl'
    : 'relative w-full bg-zinc-950 text-white overflow-hidden';

  const contentWrap = isSection
    ? `relative z-10 w-full px-5 sm:px-8 ${height} flex items-end ${CONTENT_PAD[variant]}`
    : `relative z-10 max-w-[1380px] mx-auto px-4 sm:px-8 ${height} flex items-end ${CONTENT_PAD[variant]}`;

  return (
    <section className={shell} aria-roledescription="carousel">
      <div className={`relative ${height}`}>
        <AnimatePresence mode="wait" initial={false} custom={direction}>
          <motion.div
            key={active.id}
            custom={direction}
            initial={{ opacity: 0, x: direction > 0 ? 48 : -48 }}
            animate={{ opacity: 1, x: 0 }}
            exit={{ opacity: 0, x: direction > 0 ? -48 : 48 }}
            transition={{ duration: 0.5, ease: [0.22, 1, 0.36, 1] }}
            className="absolute inset-0"
          >
            {active.image_url ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img
                src={active.image_url}
                alt={active.title}
                className="absolute inset-0 h-full w-full object-cover"
              />
            ) : (
              <div className="absolute inset-0 bg-gradient-to-br from-zinc-900 via-zinc-950 to-black" />
            )}
            <div className="absolute inset-0 bg-gradient-to-t from-black/75 via-black/25 to-black/10" />
          </motion.div>
        </AnimatePresence>

        <div className={contentWrap}>
          <div className="max-w-2xl space-y-3 sm:space-y-4">
            {active.subtitle && (
              <p className="text-[11px] sm:text-xs font-mono uppercase tracking-[0.22em] text-amber-300">
                {active.subtitle}
              </p>
            )}
            {isSection ? (
              <h2 className={TITLE.section} style={{ textWrap: 'balance' }}>
                {active.title}
              </h2>
            ) : (
              <h1 className={TITLE.hero} style={{ textWrap: 'balance' }}>
                {active.title}
              </h1>
            )}
            {active.body && (
              <p className="text-sm sm:text-base text-zinc-200/90 max-w-xl leading-relaxed">
                {active.body}
              </p>
            )}
            <button
              type="button"
              onClick={handleCta}
              className="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full bg-white text-zinc-950 font-bold text-sm hover:bg-zinc-100 transition-colors cursor-pointer shadow-[0_12px_28px_rgba(0,0,0,0.25)]"
            >
              <span>{active.cta_label || 'Shop Now'}</span>
              <ArrowRight className="w-4 h-4 stroke-[2.5]" />
            </button>
          </div>
        </div>

        {count > 1 && (
          <>
            <button
              type="button"
              aria-label="Previous banner"
              onClick={goPrev}
              className="absolute left-3 sm:left-5 top-1/2 -translate-y-1/2 z-20 inline-flex items-center justify-center w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-black/55 hover:bg-black/75 border border-white/30 text-white backdrop-blur-sm cursor-pointer transition-colors"
            >
              <ChevronLeft className="w-6 h-6" strokeWidth={2.25} />
            </button>
            <button
              type="button"
              aria-label="Next banner"
              onClick={goNext}
              className="absolute right-3 sm:right-5 top-1/2 -translate-y-1/2 z-20 inline-flex items-center justify-center w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-black/55 hover:bg-black/75 border border-white/30 text-white backdrop-blur-sm cursor-pointer transition-colors"
            >
              <ChevronRight className="w-6 h-6" strokeWidth={2.25} />
            </button>

            <div className="absolute bottom-5 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2">
              {banners.map((banner, i) => (
                <button
                  key={banner.id}
                  type="button"
                  aria-label={`Go to slide ${i + 1}`}
                  aria-current={i === index}
                  onClick={() => goTo(i)}
                  className={`h-1.5 rounded-full transition-all cursor-pointer ${
                    i === index ? 'w-8 bg-white' : 'w-2.5 bg-white/40 hover:bg-white/70'
                  }`}
                />
              ))}
            </div>
          </>
        )}
      </div>
    </section>
  );
}
