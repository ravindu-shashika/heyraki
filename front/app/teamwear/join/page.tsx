'use client';

import React, { useEffect, useMemo, useState } from 'react';
import {
  fetchTeamwearPreorder,
  joinTeamwearPreorder,
  type ApiTeamwearPreorder,
} from '@/lib/api';
import { isValidPhone, PHONE_ERROR, sanitizePhoneInput } from '@/lib/phone';
import SizeChartTable, { hasSizeChart } from '@/components/SizeChartTable';

export default function TeamwearJoinPage() {
  const [token, setToken] = useState<string | null>(null);
  const [hydrated, setHydrated] = useState(false);
  const [preorder, setPreorder] = useState<ApiTeamwearPreorder | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [doneName, setDoneName] = useState<string | null>(null);

  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [answers, setAnswers] = useState<Record<string, string>>({});
  const [activeImageIndex, setActiveImageIndex] = useState(0);

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const t = params.get('t')?.trim() || null;
    setToken(t);
    setHydrated(true);
    if (!t) setLoading(false);
  }, []);

  useEffect(() => {
    if (!hydrated) return;
    if (!token) {
      setLoading(false);
      setError(null);
      return;
    }

    let cancelled = false;
    setLoading(true);
    setError(null);

    fetchTeamwearPreorder(token)
      .then((data) => {
        if (cancelled) return;
        setPreorder(data);
        setActiveImageIndex(0);
        const initial: Record<string, string> = {};
        for (const field of data.collect_fields || []) {
          if (field.key === 'size') {
            initial[field.key] = data.available_sizes[0] || '';
          } else if (field.key === 'color') {
            initial[field.key] = data.color_options[0] || '';
          } else {
            initial[field.key] = '';
          }
        }
        setAnswers(initial);
      })
      .catch((err) => {
        if (cancelled) return;
        setError(err instanceof Error ? err.message : 'Preorder not found.');
        setPreorder(null);
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });

    return () => {
      cancelled = true;
    };
  }, [token, hydrated]);

  const sizeChart = preorder?.item?.size_chart;
  const chartReady = useMemo(() => hasSizeChart(sizeChart), [sizeChart]);

  const galleryUrls = useMemo(() => {
    const images = preorder?.item?.images || [];
    if (images.length > 0) {
      return [...images]
        .sort((a, b) => {
          if (a.is_primary === b.is_primary) return a.sort_order - b.sort_order;
          return a.is_primary ? -1 : 1;
        })
        .map((img) => img.url)
        .filter(Boolean);
    }
    return preorder?.item?.image_url ? [preorder.item.image_url] : [];
  }, [preorder]);

  const activeImage = galleryUrls[Math.min(activeImageIndex, Math.max(galleryUrls.length - 1, 0))] || null;

  const onSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!token || !preorder) return;
    if (!name.trim() || !phone.trim()) {
      window.alert('Please fill name and phone.');
      return;
    }
    if (!isValidPhone(phone)) {
      window.alert(PHONE_ERROR);
      return;
    }
    for (const field of preorder.collect_fields) {
      if (!String(answers[field.key] || '').trim()) {
        window.alert(`Please fill ${field.label}.`);
        return;
      }
    }

    setSubmitting(true);
    try {
      const payload = {
        name: name.trim(),
        phone: phone.trim(),
        ...Object.fromEntries(
          preorder.collect_fields.map((field) => [
            field.key,
            String(answers[field.key] || '').trim(),
          ])
        ),
      };
      const result = await joinTeamwearPreorder(token, payload);
      setPreorder(result.preorder);
      setDoneName(result.member.name);
    } catch (err) {
      window.alert(err instanceof Error ? err.message : 'Could not submit.');
      try {
        const refreshed = await fetchTeamwearPreorder(token);
        setPreorder(refreshed);
      } catch {
        /* ignore */
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <main className="min-h-screen bg-[#FAF9F6] text-zinc-950">
      <header className="border-b border-zinc-200 bg-white/90 backdrop-blur sticky top-0 z-10">
        <div className="max-w-3xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between">
          <a href="/" className="text-lg font-extrabold tracking-tight">
            HEYRAKI
          </a>
          <p className="text-[11px] font-mono uppercase tracking-[0.18em] text-zinc-500">
            Teamwear join
          </p>
        </div>
      </header>

      <div className="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-8">
        {(!hydrated || loading) && (
          <p className="text-sm text-zinc-500 text-center py-16">Loading pack…</p>
        )}

        {hydrated && !loading && !token && (
          <p className="text-sm text-zinc-600 text-center py-16">
            Open your invite link (it includes <span className="font-mono">?t=…</span>).
          </p>
        )}

        {!loading && error && (
          <p className="text-sm text-rose-600 text-center py-16">{error}</p>
        )}

        {!loading && preorder && preorder.item && (
          <>
            <section className="grid grid-cols-1 sm:grid-cols-12 gap-6 items-start">
              <div className="sm:col-span-5 space-y-3">
                <div className="aspect-[4/5] rounded-2xl overflow-hidden border border-zinc-200 bg-[#F3F0EA]">
                  {activeImage ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img
                      src={activeImage}
                      alt={preorder.item.name}
                      className="h-full w-full object-cover"
                    />
                  ) : (
                    <div className="h-full w-full bg-gradient-to-br from-zinc-200 to-zinc-100" />
                  )}
                </div>
                {galleryUrls.length > 1 && (
                  <div
                    className={`grid gap-2 ${
                      galleryUrls.length <= 4 ? 'grid-cols-4' : 'grid-cols-5'
                    }`}
                  >
                    {galleryUrls.map((url, idx) => (
                      <button
                        key={`${url}-${idx}`}
                        type="button"
                        onClick={() => setActiveImageIndex(idx)}
                        className={`aspect-square rounded-xl overflow-hidden border bg-[#F3F0EA] cursor-pointer ${
                          activeImageIndex === idx
                            ? 'border-zinc-950 ring-2 ring-zinc-950/15'
                            : 'border-zinc-200 opacity-80 hover:opacity-100'
                        }`}
                      >
                        {/* eslint-disable-next-line @next/next/no-img-element */}
                        <img src={url} alt="" className="h-full w-full object-cover" />
                      </button>
                    ))}
                  </div>
                )}
              </div>
              <div className="sm:col-span-7 space-y-3">
                <p className="text-[11px] font-mono uppercase tracking-[0.2em] text-zinc-500">
                  {preorder.item.school?.name || 'Teamwear'}
                  {preorder.event_name ? ` · ${preorder.event_name}` : ''}
                </p>
                <h1 className="text-2xl sm:text-3xl font-extrabold tracking-tight">
                  {preorder.item.name}
                </h1>
                {preorder.item.summary && (
                  <p className="text-sm text-zinc-600 leading-relaxed">{preorder.item.summary}</p>
                )}
                {preorder.item.description && (
                  <p className="text-sm text-zinc-600 leading-relaxed">{preorder.item.description}</p>
                )}
                {(preorder.item.fabric_details || preorder.item.gsm || preorder.item.fit) && (
                  <p className="text-xs text-zinc-500">
                    {[preorder.item.fabric_details, preorder.item.gsm, preorder.item.fit]
                      .filter(Boolean)
                      .join(' · ')}
                  </p>
                )}
                <p className="text-sm font-mono font-bold tabular-nums pt-1">
                  {preorder.members_count} / {preorder.quantity} filled
                  {preorder.accepting_members
                    ? ` · ${preorder.slots_remaining} slots left`
                    : preorder.closed_reason
                      ? ` · ${preorder.closed_reason}`
                      : ''}
                </p>
              </div>
            </section>

            <section className="bg-white rounded-2xl border border-zinc-200 p-5 sm:p-6 space-y-3">
              <h2 className="text-sm font-extrabold uppercase tracking-wider">Size guide</h2>
              {chartReady ? (
                <SizeChartTable chart={sizeChart} />
              ) : preorder.available_sizes.length > 0 ? (
                <div className="flex flex-wrap gap-2">
                  {preorder.available_sizes.map((sz) => (
                    <span
                      key={sz}
                      className="min-w-11 h-10 px-3 inline-flex items-center justify-center rounded-xl border border-zinc-200 text-xs font-bold"
                    >
                      {sz}
                    </span>
                  ))}
                </div>
              ) : (
                <p className="text-xs text-zinc-500">Ask your organizer for sizing help.</p>
              )}
            </section>

            {doneName ? (
              <section className="bg-emerald-50 border border-emerald-100 rounded-2xl p-6 text-center space-y-2">
                <p className="text-sm font-extrabold text-emerald-900">Thanks, {doneName}!</p>
                <p className="text-xs text-emerald-800">
                  Your details were saved for this teamwear preorder.
                </p>
              </section>
            ) : !preorder.accepting_members ? (
              <section className="bg-zinc-100 border border-zinc-200 rounded-2xl p-6 text-center">
                <p className="text-sm font-bold text-zinc-800">
                  {preorder.closed_reason || 'This form is closed.'}
                </p>
              </section>
            ) : (
              <section className="bg-white rounded-2xl border border-zinc-200 p-5 sm:p-6 space-y-4">
                <h2 className="text-sm font-extrabold uppercase tracking-wider">Your details</h2>
                <form onSubmit={onSubmit} className="space-y-4">
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label className="space-y-1.5 text-xs font-bold text-zinc-800">
                      Name
                      <input
                        value={name}
                        onChange={(e) => setName(e.target.value)}
                        className="w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-normal"
                        required
                      />
                    </label>
                    <label className="space-y-1.5 text-xs font-bold text-zinc-800">
                      Mobile
                      <input
                        value={phone}
                        onChange={(e) => setPhone(sanitizePhoneInput(e.target.value))}
                        className="w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-normal"
                        inputMode="tel"
                        required
                      />
                    </label>
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    {preorder.collect_fields.map((field) => {
                      if (field.key === 'size') {
                        return (
                          <label key={field.key} className="space-y-1.5 text-xs font-bold text-zinc-800">
                            {field.label}
                            <select
                              value={answers[field.key] || ''}
                              onChange={(e) =>
                                setAnswers((prev) => ({ ...prev, [field.key]: e.target.value }))
                              }
                              className="w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-normal"
                              required
                            >
                              {preorder.available_sizes.map((sz) => (
                                <option key={sz} value={sz}>
                                  {sz}
                                </option>
                              ))}
                            </select>
                          </label>
                        );
                      }
                      if (field.key === 'color') {
                        return (
                          <label key={field.key} className="space-y-1.5 text-xs font-bold text-zinc-800">
                            {field.label}
                            <select
                              value={answers[field.key] || ''}
                              onChange={(e) =>
                                setAnswers((prev) => ({ ...prev, [field.key]: e.target.value }))
                              }
                              className="w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-normal"
                              required
                            >
                              {preorder.color_options.map((c) => (
                                <option key={c} value={c}>
                                  {c}
                                </option>
                              ))}
                            </select>
                          </label>
                        );
                      }
                      if (field.key === 'notes') {
                        return (
                          <label
                            key={field.key}
                            className="space-y-1.5 text-xs font-bold text-zinc-800 sm:col-span-2"
                          >
                            {field.label}
                            <textarea
                              value={answers[field.key] || ''}
                              onChange={(e) =>
                                setAnswers((prev) => ({ ...prev, [field.key]: e.target.value }))
                              }
                              rows={3}
                              className="w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-normal resize-y"
                              required
                            />
                          </label>
                        );
                      }
                      return (
                        <label key={field.key} className="space-y-1.5 text-xs font-bold text-zinc-800">
                          {field.label}
                          <input
                            value={answers[field.key] || ''}
                            onChange={(e) =>
                              setAnswers((prev) => ({ ...prev, [field.key]: e.target.value }))
                            }
                            className="w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-normal"
                            required
                          />
                        </label>
                      );
                    })}
                  </div>

                  <button
                    type="submit"
                    disabled={submitting}
                    className="w-full rounded-xl bg-zinc-950 text-white py-3.5 text-xs font-bold uppercase tracking-wider hover:bg-zinc-800 disabled:opacity-60 cursor-pointer"
                  >
                    {submitting ? 'Submitting…' : 'Submit details'}
                  </button>
                </form>
              </section>
            )}
          </>
        )}
      </div>
    </main>
  );
}
