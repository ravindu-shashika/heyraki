import type { Metadata } from 'next';
import { Plus_Jakarta_Sans, Barlow_Condensed, JetBrains_Mono } from 'next/font/google';
import './globals.css';

const plusJakarta = Plus_Jakarta_Sans({
  subsets: ['latin'],
  weight: ['400', '500', '600', '700', '800'],
  variable: '--font-jakarta',
});

const barlowCondensed = Barlow_Condensed({
  subsets: ['latin'],
  weight: ['600', '700', '800'],
  style: ['normal', 'italic'],
  variable: '--font-barlow',
});

const jetbrainsMono = JetBrains_Mono({
  subsets: ['latin'],
  weight: ['400', '500', '600', '700'],
  variable: '--font-mono',
});

export const metadata: Metadata = {
  title: 'Heyraki — Streetwear, Activewear & College Apparel Store',
  description:
    'Mobile-responsive Sri Lankan streetwear, activewear, and collegiate teamwear e-commerce platform with pre-configured PayHere Sandbox payment gateway integration.',
  openGraph: {
    title: 'Heyraki — Streetwear, Activewear & College Apparel Store',
    description:
      'Mobile-responsive Sri Lankan streetwear, activewear, and collegiate teamwear e-commerce platform with pre-configured PayHere Sandbox payment gateway integration.',
    type: 'website',
  },
  twitter: {
    card: 'summary_large_image',
    title: 'Heyraki — Streetwear, Activewear & College Apparel Store',
    description:
      'Mobile-responsive Sri Lankan streetwear, activewear, and collegiate teamwear e-commerce platform with pre-configured PayHere Sandbox payment gateway integration.',
  },
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html
      lang="en"
      className={`${plusJakarta.variable} ${barlowCondensed.variable} ${jetbrainsMono.variable}`}
    >
      <body
        suppressHydrationWarning
        className="min-h-screen bg-[#FAF9F6] text-zinc-950 antialiased selection:bg-zinc-950 selection:text-white font-sans"
      >
        {children}
      </body>
    </html>
  );
}
