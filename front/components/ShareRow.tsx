'use client';

import React from 'react';
import { Link2, Share2 } from 'lucide-react';
import { FacebookIcon, WhatsAppIcon } from '@/components/SocialShareIcons';

type ShareRowProps = {
  onWhatsApp: () => void;
  onFacebook: () => void;
  onCopy: () => void;
  copied?: boolean;
};

export default function ShareRow({ onWhatsApp, onFacebook, onCopy, copied }: ShareRowProps) {
  return (
    <div className="space-y-3 pt-1">
      <p className="text-xs font-bold uppercase tracking-wider text-zinc-900 inline-flex items-center gap-1.5">
        <Share2 className="w-3.5 h-3.5" />
        Share
      </p>
      <div className="flex flex-wrap gap-2">
        <button
          type="button"
          onClick={onWhatsApp}
          className="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-zinc-200 text-xs font-bold hover:border-[#25D366] hover:text-[#25D366] cursor-pointer"
        >
          <WhatsAppIcon className="w-4 h-4 text-[#25D366]" />
          WhatsApp
        </button>
        <button
          type="button"
          onClick={onFacebook}
          className="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-zinc-200 text-xs font-bold hover:border-[#1877F2] hover:text-[#1877F2] cursor-pointer"
        >
          <FacebookIcon className="w-4 h-4 text-[#1877F2]" />
          Facebook
        </button>
        <button
          type="button"
          onClick={onCopy}
          className="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-zinc-200 text-xs font-bold hover:border-zinc-900 cursor-pointer"
        >
          <Link2 className="w-3.5 h-3.5" />
          {copied ? 'Copied' : 'Copy link'}
        </button>
      </div>
    </div>
  );
}
