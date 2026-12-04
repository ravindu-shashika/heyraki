import type { Metadata } from 'next';
import './globals.css';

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
    <html lang="en">
      <head>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossOrigin="anonymous" />
        <link
          href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;0,800;1,600;1,700;1,800&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          rel="stylesheet"
        />
      </head>
      <body
        suppressHydrationWarning
        className="min-h-screen bg-[#FAF9F6] text-zinc-950 antialiased selection:bg-zinc-950 selection:text-white font-sans"
      >
        {children}
      </body>
    </html>
  );
}
