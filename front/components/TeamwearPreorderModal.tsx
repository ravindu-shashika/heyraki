'use client';

import React, { useState, useEffect } from 'react';
import { CheckCircle2, Link2, MessageSquare, X } from 'lucide-react';
import { createTeamwearPreorder, type ApiTeamwearItem, type ApiTeamwearPreorder } from '@/lib/api';
import { isValidPhone, PHONE_ERROR, sanitizePhoneInput } from '@/lib/phone';
import { openWhatsApp } from '@/lib/whatsapp';

type TeamwearPreorderModalProps = {
  item: ApiTeamwearItem;
  onClose: () => void;
};

function memberLinkAbsolute(preorder: ApiTeamwearPreorder): string {
  if (typeof window === 'undefined') return preorder.share_path;
  return `${window.location.origin}${preorder.share_path}`;
}

export default function TeamwearPreorderModal({ item, onClose }: TeamwearPreorderModalProps) {
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [color, setColor] = useState('');
  const [quantity, setQuantity] = useState('');
  const [eventName, setEventName] = useState('');
  const [notes, setNotes] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [created, setCreated] = useState<ApiTeamwearPreorder | null>(null);
  const [copied, setCopied] = useState(false);

  useEffect(() => {
    setColor(item.color_options[0] || '');
    setQuantity(String(item.min_quantity || 10));
    setName('');
    setPhone('');
    setEventName('');
    setNotes('');
    setCreated(null);
    setCopied(false);
  }, [item]);

  const submitPreorder = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!name.trim() || !phone.trim() || !quantity.trim()) {
      window.alert('Please fill name, phone, and quantity.');
      return;
    }
    if (!isValidPhone(phone)) {
      window.alert(PHONE_ERROR);
      return;
    }

    const qty = Number(quantity);
    if (!Number.isFinite(qty) || qty < (item.min_quantity || 1)) {
      window.alert(`Quantity must be at least ${item.min_quantity}.`);
      return;
    }

    setSubmitting(true);
    try {
      const preorder = await createTeamwearPreorder({
        slug: item.slug,
        organizer_name: name.trim(),
        organizer_phone: phone.trim(),
        quantity: qty,
        color: color || null,
        event_name: eventName.trim() || null,
        notes: notes.trim() || null,
      });
      setCreated(preorder);

      const link = memberLinkAbsolute(preorder);
      const message = [
        'Heyraki Teamwear Preorder',
        `Item: ${item.name}`,
        item.school?.name ? `School: ${item.school.name}` : null,
        color ? `Color: ${color}` : null,
        `Quantity (member slots): ${qty}`,
        eventName ? `Event / crew: ${eventName}` : null,
        `Name: ${name.trim()}`,
        `Phone: ${phone.trim()}`,
        notes ? `Notes: ${notes.trim()}` : null,
        `Member link: ${link}`,
      ]
        .filter(Boolean)
        .join('\n');

      if (!openWhatsApp(message)) {
        window.alert(
          'Preorder saved. Set NEXT_PUBLIC_WHATSAPP_NUMBER to open WhatsApp, or copy the member link below.'
        );
      }
    } catch (err) {
      window.alert(err instanceof Error ? err.message : 'Failed to create preorder.');
    } finally {
      setSubmitting(false);
    }
  };

  const copyLink = async () => {
    if (!created) return;
    const link = memberLinkAbsolute(created);
    try {
      await navigator.clipboard.writeText(link);
      setCopied(true);
      window.setTimeout(() => setCopied(false), 2000);
    } catch {
      window.prompt('Copy this member link:', link);
    }
  };

  return (
    <div className="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-0 sm:p-6">
      <button
        type="button"
        aria-label="Close preorder form"
        className="absolute inset-0 bg-zinc-950/50"
        onClick={onClose}
      />
      <div className="relative w-full sm:max-w-lg bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-zinc-200 max-h-[92vh] overflow-y-auto">
        <div className="sticky top-0 bg-white border-b border-zinc-100 px-5 py-4 flex items-start justify-between gap-3">
          <div>
            <p className="text-[11px] font-mono uppercase tracking-[0.2em] text-zinc-500">
              Teamwear preorder
            </p>
            <h3 className="text-lg font-extrabold text-zinc-950 mt-1">{item.name}</h3>
            <p className="text-xs text-zinc-500 mt-1">
              Min {item.min_quantity} member slots
              {item.lead_time_days ? ` · ${item.lead_time_days} days lead time` : ''}
            </p>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="w-9 h-9 rounded-xl border border-zinc-200 inline-flex items-center justify-center hover:bg-zinc-50 cursor-pointer"
            aria-label="Close"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {created ? (
          <div className="p-5 space-y-4">
            <div className="rounded-2xl bg-emerald-50 border border-emerald-100 p-4 flex gap-3">
              <CheckCircle2 className="w-5 h-5 text-emerald-700 shrink-0 mt-0.5" />
              <div>
                <p className="text-sm font-bold text-emerald-900">Preorder saved</p>
                <p className="text-xs text-emerald-800 mt-1 leading-relaxed">
                  Share this link with your crew. Up to {created.quantity} members can submit
                  name, mobile, and size details.
                </p>
              </div>
            </div>
            <div className="space-y-2">
              <p className="text-xs font-bold text-zinc-800">Member link</p>
              <p className="text-xs font-mono break-all bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2.5">
                {memberLinkAbsolute(created)}
              </p>
              <button
                type="button"
                onClick={copyLink}
                className="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-zinc-200 py-3 text-xs font-bold hover:bg-zinc-50 cursor-pointer"
              >
                <Link2 className="w-4 h-4" />
                {copied ? 'Copied' : 'Copy member link'}
              </button>
            </div>
            <button
              type="button"
              onClick={onClose}
              className="w-full rounded-xl bg-zinc-950 text-white py-3.5 text-xs font-bold uppercase tracking-wider cursor-pointer"
            >
              Done
            </button>
          </div>
        ) : (
          <form onSubmit={submitPreorder} className="p-5 space-y-4">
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
                Phone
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
              {item.color_options.length > 0 && (
                <label className="space-y-1.5 text-xs font-bold text-zinc-800">
                  Preferred color
                  <select
                    value={color}
                    onChange={(e) => setColor(e.target.value)}
                    className="w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-normal"
                  >
                    {item.color_options.map((c) => (
                      <option key={c} value={c}>
                        {c}
                      </option>
                    ))}
                  </select>
                </label>
              )}
              <label className="space-y-1.5 text-xs font-bold text-zinc-800">
                Member slots (min {item.min_quantity})
                <input
                  type="number"
                  min={item.min_quantity}
                  value={quantity}
                  onChange={(e) => setQuantity(e.target.value)}
                  className="w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-normal"
                  required
                />
              </label>
            </div>

            <label className="block space-y-1.5 text-xs font-bold text-zinc-800">
              Event / crew
              <input
                value={eventName}
                onChange={(e) => setEventName(e.target.value)}
                className="w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-normal"
              />
            </label>

            <label className="block space-y-1.5 text-xs font-bold text-zinc-800">
              Notes
              <textarea
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                rows={3}
                className="w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-normal resize-y"
              />
            </label>

            <p className="text-[11px] text-zinc-500 leading-relaxed">
              After you submit, you get a link to send members. They fill their own details —
              your contact does not use a slot.
            </p>

            <button
              type="submit"
              disabled={submitting}
              className="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-zinc-950 text-white py-3.5 text-xs font-bold uppercase tracking-wider hover:bg-zinc-800 disabled:opacity-60 cursor-pointer"
            >
              <MessageSquare className="w-4 h-4" />
              {submitting ? 'Saving…' : 'Create preorder & WhatsApp'}
            </button>
          </form>
        )}
      </div>
    </div>
  );
}
