'use client';

import React, { useMemo, useState } from 'react';
import { MessageSquare, X } from 'lucide-react';
import type { ApiTeamwearItem } from '@/lib/api';
import { isValidPhone, PHONE_ERROR, sanitizePhoneInput } from '@/lib/phone';
import { buildWhatsAppUrl, getWhatsAppNumber } from '@/lib/whatsapp';

type TeamwearSectionProps = {
  items: ApiTeamwearItem[];
  loading?: boolean;
};

const WHATSAPP_NUMBER = getWhatsAppNumber();

export default function TeamwearSection({ items, loading }: TeamwearSectionProps) {
  const [selected, setSelected] = useState<ApiTeamwearItem | null>(null);
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [size, setSize] = useState('');
  const [color, setColor] = useState('');
  const [quantity, setQuantity] = useState('');
  const [eventName, setEventName] = useState('');
  const [notes, setNotes] = useState('');

  const openItem = (item: ApiTeamwearItem) => {
    setSelected(item);
    setSize(item.available_sizes[0] || '');
    setColor(item.color_options[0] || '');
    setQuantity(String(item.min_quantity || 10));
    setName('');
    setPhone('');
    setEventName('');
    setNotes('');
  };

  const message = useMemo(() => {
    if (!selected) return '';
    return [
      'Heyraki Teamwear Preorder',
      `Item: ${selected.name}`,
      size ? `Size: ${size}` : null,
      color ? `Color: ${color}` : null,
      quantity ? `Quantity: ${quantity}` : null,
      eventName ? `Event / crew: ${eventName}` : null,
      name ? `Name: ${name}` : null,
      phone ? `Phone: ${phone}` : null,
      notes ? `Notes: ${notes}` : null,
    ]
      .filter(Boolean)
      .join('\n');
  }, [selected, size, color, quantity, eventName, name, phone, notes]);

  const waUrl = buildWhatsAppUrl(message);

  const submitWhatsApp = (e: React.FormEvent) => {
    e.preventDefault();
    if (!waUrl) {
      window.alert('Set NEXT_PUBLIC_WHATSAPP_NUMBER to enable WhatsApp preorders.');
      return;
    }
    if (!name.trim() || !phone.trim() || !quantity.trim()) {
      window.alert('Please fill name, phone, and quantity.');
      return;
    }
    if (!isValidPhone(phone)) {
      window.alert(PHONE_ERROR);
      return;
    }
    window.open(waUrl, '_blank', 'noopener,noreferrer');
  };

  return (
    <>
      <div className="bg-zinc-950 text-white p-8 sm:p-12 rounded-3xl flex flex-col lg:flex-row items-start lg:items-center justify-between gap-8 shadow-xl">
        <div className="max-w-xl space-y-3">
          <p className="text-xs font-mono uppercase tracking-widest text-amber-400">
            HEYRAKI CUSTOM & EVENT T-SHIRT DIVISION
          </p>
          <h1 className="text-3xl sm:text-4xl font-extrabold tracking-tight">
            Custom Event T-Shirts & Crew Packs
          </h1>
          <p className="text-sm text-zinc-300 leading-relaxed">
            Preorder custom packs over WhatsApp. Minimum quantities, full fabric specs, and lead times
            managed separately from the online shop catalog.
          </p>
        </div>
        <a
          href={WHATSAPP_NUMBER ? `https://wa.me/${WHATSAPP_NUMBER}` : undefined}
          target="_blank"
          rel="noopener noreferrer"
          onClick={(e) => {
            if (!WHATSAPP_NUMBER) {
              e.preventDefault();
              window.alert('Set NEXT_PUBLIC_WHATSAPP_NUMBER in front/.env');
            }
          }}
          className="px-7 py-3.5 rounded-xl bg-white text-zinc-950 font-bold text-xs uppercase tracking-wider hover:bg-zinc-200 transition-colors shrink-0 inline-flex items-center gap-2"
        >
          <MessageSquare className="w-4 h-4" />
          WhatsApp us
        </a>
      </div>

      {loading ? (
        <p className="text-sm text-zinc-500">Loading teamwear packs…</p>
      ) : items.length === 0 ? (
        <p className="text-sm text-zinc-500">No teamwear packs published yet.</p>
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
          {items.map((item) => (
            <article
              key={item.id}
              className="group flex flex-col bg-white rounded-2xl border border-zinc-200/90 hover:border-zinc-900 overflow-hidden shadow-[0_8px_24px_rgba(15,15,20,0.04)] hover:shadow-[0_20px_40px_rgba(15,15,20,0.1)] transition-all duration-300"
            >
              <button
                type="button"
                onClick={() => openItem(item)}
                className="aspect-[4/5] w-full bg-[#F5F3EE] overflow-hidden relative cursor-pointer border-b border-zinc-100 text-left"
              >
                {item.image_url ? (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img src={item.image_url} alt={item.name} className="h-full w-full object-cover" />
                ) : (
                  <div className="h-full w-full flex items-center justify-center text-zinc-400 text-xs">
                    No image
                  </div>
                )}
              </button>
              <div className="p-5 flex-1 flex flex-col justify-between space-y-4">
                <div>
                  <p className="text-[11px] font-mono uppercase tracking-wider text-zinc-500 mb-1">
                    Min {item.min_quantity}
                    {item.lead_time_days ? ` · ${item.lead_time_days} days` : ''}
                  </p>
                  <h3 className="text-base font-bold text-zinc-950 leading-snug">{item.name}</h3>
                  {item.summary && <p className="text-xs text-zinc-500 mt-1">{item.summary}</p>}
                  {item.formatted_base_price && (
                    <p className="text-sm font-semibold text-zinc-800 mt-2 tabular-nums">
                      From {item.formatted_base_price}
                    </p>
                  )}
                </div>
                <button
                  type="button"
                  onClick={() => openItem(item)}
                  className="w-full py-2.5 rounded-xl bg-zinc-950 text-white text-xs font-bold hover:bg-zinc-800 transition-colors cursor-pointer"
                >
                  Preorder on WhatsApp
                </button>
              </div>
            </article>
          ))}
        </div>
      )}

      {selected && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
          <div className="bg-white border border-zinc-200 rounded-2xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-6 space-y-4">
            <div className="flex items-start justify-between gap-3 border-b border-zinc-200 pb-3">
              <div>
                <p className="text-[11px] font-mono uppercase tracking-wider text-zinc-500">Preorder</p>
                <h3 className="text-lg font-extrabold text-zinc-950">{selected.name}</h3>
              </div>
              <button
                type="button"
                onClick={() => setSelected(null)}
                className="p-1 text-zinc-600 hover:text-zinc-950 cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            {selected.description && (
              <p className="text-sm text-zinc-600 leading-relaxed">{selected.description}</p>
            )}
            <div className="grid grid-cols-2 gap-3 text-xs text-zinc-600">
              {selected.fabric_details && (
                <p>
                  <span className="font-bold text-zinc-950">Fabric:</span> {selected.fabric_details}
                </p>
              )}
              {selected.gsm && (
                <p>
                  <span className="font-bold text-zinc-950">GSM:</span> {selected.gsm}
                </p>
              )}
              {selected.fit && (
                <p>
                  <span className="font-bold text-zinc-950">Fit:</span> {selected.fit}
                </p>
              )}
              {selected.formatted_base_price && (
                <p>
                  <span className="font-bold text-zinc-950">From:</span> {selected.formatted_base_price}
                </p>
              )}
            </div>

            <form onSubmit={submitWhatsApp} className="space-y-3">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="text-[11px] font-bold uppercase tracking-wider text-zinc-500">
                    Your name
                  </label>
                  <input
                    required
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    className="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm"
                  />
                </div>
                <div>
                  <label className="text-[11px] font-bold uppercase tracking-wider text-zinc-500">
                    Phone / WhatsApp
                  </label>
                  <input
                    type="tel"
                    inputMode="numeric"
                    required
                    pattern="\d{10}"
                    maxLength={10}
                    title={PHONE_ERROR}
                    placeholder="0771234567"
                    value={phone}
                    onChange={(e) => setPhone(sanitizePhoneInput(e.target.value))}
                    className="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm"
                  />
                  <p className="mt-1 text-[11px] text-zinc-500">Exactly 10 digits</p>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                  <label className="text-[11px] font-bold uppercase tracking-wider text-zinc-500">
                    Size
                  </label>
                  <select
                    value={size}
                    onChange={(e) => setSize(e.target.value)}
                    className="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm"
                  >
                    {(selected.available_sizes.length ? selected.available_sizes : ['M']).map((sz) => (
                      <option key={sz} value={sz}>
                        {sz}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="text-[11px] font-bold uppercase tracking-wider text-zinc-500">
                    Color
                  </label>
                  {selected.color_options.length > 0 ? (
                    <select
                      value={color}
                      onChange={(e) => setColor(e.target.value)}
                      className="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm"
                    >
                      {selected.color_options.map((c) => (
                        <option key={c} value={c}>
                          {c}
                        </option>
                      ))}
                    </select>
                  ) : (
                    <input
                      value={color}
                      onChange={(e) => setColor(e.target.value)}
                      placeholder="Optional"
                      className="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm"
                    />
                  )}
                </div>
                <div>
                  <label className="text-[11px] font-bold uppercase tracking-wider text-zinc-500">
                    Qty (min {selected.min_quantity})
                  </label>
                  <input
                    required
                    type="number"
                    min={selected.min_quantity}
                    value={quantity}
                    onChange={(e) => setQuantity(e.target.value)}
                    className="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm"
                  />
                </div>
              </div>

              <div>
                <label className="text-[11px] font-bold uppercase tracking-wider text-zinc-500">
                  Event / crew name
                </label>
                <input
                  value={eventName}
                  onChange={(e) => setEventName(e.target.value)}
                  className="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm"
                />
              </div>

              <div>
                <label className="text-[11px] font-bold uppercase tracking-wider text-zinc-500">
                  Notes
                </label>
                <textarea
                  rows={3}
                  value={notes}
                  onChange={(e) => setNotes(e.target.value)}
                  className="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm"
                />
              </div>

              {!WHATSAPP_NUMBER && (
                <p className="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
                  Add NEXT_PUBLIC_WHATSAPP_NUMBER to front/.env (e.g. 94771234567).
                </p>
              )}

              <button
                type="submit"
                className="w-full py-3.5 rounded-xl bg-zinc-950 text-white text-sm font-bold hover:bg-zinc-800 transition-colors inline-flex items-center justify-center gap-2 cursor-pointer"
              >
                <MessageSquare className="w-4 h-4" />
                Send preorder on WhatsApp
              </button>
            </form>
          </div>
        </div>
      )}
    </>
  );
}
