export type GenderCategory = 'Men' | 'Women';
export type DivisionCategory = 'Streetwear' | 'Activewear' | 'Event Tees';
export type GarmentSilhouette =
  | 'oversized-tee'
  | 'hoodie'
  | 'sweater'
  | 'shorts'
  | 'cargo-pants'
  | 'gym-shirt'
  | 'sleeveless'
  | 'leggings'
  | 'varsity-jersey';

export type SizeOption = 'XS' | 'S' | 'M' | 'L' | 'XL' | '2XL';

export interface Product {
  id: string;
  /** Laravel product primary key for API cart/orders */
  numericId?: number;
  slug?: string;
  name: string;
  price: number; // in LKR (Rs.)
  gender: GenderCategory;
  division: DivisionCategory;
  tag: 'STREET' | 'ACTIVE' | 'LIMITED';
  subcategory: string;
  silhouette: GarmentSilhouette;
  description: string;
  fabricDetails: string;
  gsm: string;
  fit: string;
  availableSizes: SizeOption[];
  primaryColor: string;
  secondaryColor: string;
  accentColor: string;
  colorName: string;
  graphicCode: string;
  dropId?: string;
  seriesId?: string;
  storeStock: {
    colomboFlagship: number;
    kandyCityCentre: number;
    galleFortStudio: number;
  };
  imageUrl?: string;
  images?: Array<{ id: number; url: string; isPrimary: boolean }>;
  brandName?: string;
}

export interface DropCollection {
  id: string;
  title: string;
  tag: 'STREET' | 'ACTIVE';
  subtitle: string;
  description: string;
  releaseCode: string;
  primaryColor: string;
  accentColor: string;
  silhouette: GarmentSilhouette;
  filterGender?: GenderCategory;
  filterDivision?: DivisionCategory;
}

export interface TeeSeriesCollection {
  id: string;
  seriesName: string;
  shortCode: string;
  fabricSpec: string;
  fitProfile: string;
  primaryColor: string;
  secondaryColor: string;
  itemCount: number;
}

export const SIDEBAR_TAXONOMY: {
  gender: GenderCategory;
  divisions: {
    name: 'Streetwear' | 'Activewear';
    subcategories: string[];
  }[];
}[] = [
  {
    gender: 'Men',
    divisions: [
      {
        name: 'Streetwear',
        subcategories: ['Shirts', 'Hoodies', 'Sweaters', 'Shorts', 'Pants'],
      },
      {
        name: 'Activewear',
        subcategories: ['GYM Shirt', 'Sleeveless', 'Shorts', 'Pants'],
      },
    ],
  },
];

export const LATEST_DROPS: DropCollection[] = [
  {
    id: 'drop-monolith-04',
    title: 'Monolith 280 GSM Box-Fit Tee Drop 04',
    tag: 'STREET',
    subtitle: '280 GSM Enzyme-Washed Jersey',
    description:
      'Engineered with drop-shoulder architectural seams, thick 1.2-inch ribbed crew collars, and high-density puff-ink back prints.',
    releaseCode: 'HRK-T04',
    primaryColor: '#18181B',
    accentColor: '#E11D48',
    silhouette: 'oversized-tee',
    filterGender: 'Men',
    filterDivision: 'Streetwear',
  },
  {
    id: 'drop-mineral-wash',
    title: 'Acid & Mineral Wash Vintage Tees',
    tag: 'STREET',
    subtitle: '265 GSM Custom Pigment Dyed Cotton',
    description:
      'Hand-treated vintage wash t-shirts with distressed tonal embroidery, double-needle hem construction, and sun-faded charcoal hues.',
    releaseCode: 'HRK-T05',
    primaryColor: '#334155',
    accentColor: '#F59E0B',
    silhouette: 'oversized-tee',
    filterGender: 'Men',
    filterDivision: 'Streetwear',
  },
  {
    id: 'drop-aerogrid-pro',
    title: 'AeroGrid Kinetic Performance Tees',
    tag: 'ACTIVE',
    subtitle: '175 GSM Laser-Perforated Moisture Matrix',
    description:
      'Zero-distraction athletic training t-shirts with bonded flatlock seams and 4-way micro-ripstop stretch for high-output workouts.',
    releaseCode: 'HRK-A02',
    primaryColor: '#1E3A8A',
    accentColor: '#38BDF8',
    silhouette: 'gym-shirt',
    filterGender: 'Men',
    filterDivision: 'Activewear',
  },
];

export const TEE_FIT_SERIES: TeeSeriesCollection[] = [
  {
    id: 'series-box-fit',
    seriesName: '280 GSM Heavy Box-Fit Tees',
    shortCode: '280 GSM',
    fabricSpec: '100% Combed Ring-Spun',
    fitProfile: 'Drop-Shoulder Box Cut',
    primaryColor: '#18181B',
    secondaryColor: '#E11D48',
    itemCount: 6,
  },
  {
    id: 'series-acid-wash',
    seriesName: 'Mineral & Acid-Wash Tees',
    shortCode: '265 GSM',
    fabricSpec: 'Enzyme Vintage Wash',
    fitProfile: 'Relaxed Street Fit',
    primaryColor: '#334155',
    secondaryColor: '#38BDF8',
    itemCount: 4,
  },
  {
    id: 'series-graphic-back',
    seriesName: 'Puff-Ink Graphic Street Tees',
    shortCode: '275 GSM',
    fabricSpec: 'High-Density Screenprint',
    fitProfile: 'Oversized Architecture',
    primaryColor: '#7F1D1D',
    secondaryColor: '#FBBF24',
    itemCount: 5,
  },
  {
    id: 'series-aerogrid-gym',
    seriesName: 'AeroGrid Performance Gym Tees',
    shortCode: '175 GSM',
    fabricSpec: '4-Way Stretch AeroMesh',
    fitProfile: 'Athletic Contour Fit',
    primaryColor: '#1E3A8A',
    secondaryColor: '#38BDF8',
    itemCount: 4,
  },
  {
    id: 'series-event-pack',
    seriesName: 'Custom Event & Crew T-Shirts',
    shortCode: '260 GSM',
    fabricSpec: 'Pique & Jersey Editions',
    fitProfile: 'Unisex Event Fit',
    primaryColor: '#14532D',
    secondaryColor: '#F59E0B',
    itemCount: 4,
  },
];

export const PRODUCTS: Product[] = [
  // MEN -> STREETWEAR -> SHIRTS (T-SHIRTS FOCUS)
  {
    id: 'hrk-m-st-shirt-01',
    name: 'Monolith Box-Fit Heavy Tee — Obsidian',
    price: 3800,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'STREET',
    subcategory: 'Shirts',
    silhouette: 'oversized-tee',
    description:
      'Signature box-cut streetwear t-shirt crafted from 280 GSM combed single-jersey cotton. Features a thick 1.2-inch ribbed crew collar, dropped shoulders, and high-density chest typography.',
    fabricDetails: '100% Cotton (280 GSM Heavyweight Combed Ring-Spun Cotton). Pre-shrunk enzyme wash.',
    gsm: '280 GSM',
    fit: 'Relaxed Box Fit',
    availableSizes: ['S', 'M', 'L', 'XL', '2XL'],
    primaryColor: '#18181B',
    secondaryColor: '#27272A',
    accentColor: '#E11D48',
    colorName: 'Obsidian Black',
    graphicCode: 'HRK // 01',
    dropId: 'drop-monolith-04',
    seriesId: 'series-box-fit',
    storeStock: { colomboFlagship: 14, kandyCityCentre: 8, galleFortStudio: 5 },
  },
  {
    id: 'hrk-m-st-shirt-02',
    name: 'Atelier Crest Acid-Wash Tee — Slate',
    price: 4200,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'STREET',
    subcategory: 'Shirts',
    silhouette: 'oversized-tee',
    description:
      'Vintage mineral-washed oversized tee with tonal embroidery along the chest and architectural seam paneling across the shoulder blade.',
    fabricDetails: '100% Organic Cotton (265 GSM Custom Mineral Wash).',
    gsm: '265 GSM',
    fit: 'Oversized Drop-Shoulder',
    availableSizes: ['XS', 'S', 'M', 'L', 'XL'],
    primaryColor: '#334155',
    secondaryColor: '#1E293B',
    accentColor: '#38BDF8',
    colorName: 'Mineral Slate',
    graphicCode: 'ATELIER 04',
    dropId: 'drop-mineral-wash',
    seriesId: 'series-acid-wash',
    storeStock: { colomboFlagship: 9, kandyCityCentre: 4, galleFortStudio: 6 },
  },
  {
    id: 'hrk-m-st-shirt-03',
    name: 'Raw Stone Architectural Tee — Chalk',
    price: 3500,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'STREET',
    subcategory: 'Shirts',
    silhouette: 'oversized-tee',
    description:
      'Clean off-white heavyweight daily essential t-shirt featuring micro-puff back print and reinforced double-needle hem stitching.',
    fabricDetails: '100% Cotton (280 GSM Unbleached Combed Jersey).',
    gsm: '280 GSM',
    fit: 'Boxy Street Fit',
    availableSizes: ['S', 'M', 'L', 'XL', '2XL'],
    primaryColor: '#E7E5E4',
    secondaryColor: '#D6D3D1',
    accentColor: '#18181B',
    colorName: 'Travertine Chalk',
    graphicCode: 'STUDIO 07',
    dropId: 'drop-monolith-04',
    seriesId: 'series-box-fit',
    storeStock: { colomboFlagship: 18, kandyCityCentre: 11, galleFortStudio: 7 },
  },
  {
    id: 'hrk-m-st-shirt-04',
    name: 'District 07 Puff-Ink Graphic Tee — Crimson',
    price: 3900,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'LIMITED',
    subcategory: 'Shirts',
    silhouette: 'oversized-tee',
    description:
      'Limited release graphic back-print T-shirt featuring raised 3D puff-ink typography and breathable tropical heavyweight weave.',
    fabricDetails: '100% Cotton (275 GSM Custom Dyed Crimson Jersey).',
    gsm: '275 GSM',
    fit: 'Relaxed Street Fit',
    availableSizes: ['M', 'L', 'XL', '2XL'],
    primaryColor: '#881337',
    secondaryColor: '#4C0519',
    accentColor: '#FBBF24',
    colorName: 'Deep Crimson',
    graphicCode: 'DROP 26',
    dropId: 'drop-monolith-04',
    seriesId: 'series-graphic-back',
    storeStock: { colomboFlagship: 6, kandyCityCentre: 3, galleFortStudio: 2 },
  },
  {
    id: 'hrk-m-st-shirt-05',
    name: 'Pine Archive Heavy Rib-Collar Tee — Forest',
    price: 3700,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'STREET',
    subcategory: 'Shirts',
    silhouette: 'oversized-tee',
    description:
      'Deep forest green heavyweight t-shirt with high-tension mock-neck rib collar and minimalist chest coordinates print.',
    fabricDetails: '100% Combed Ring-Spun Cotton (280 GSM).',
    gsm: '280 GSM',
    fit: 'Boxy Street Fit',
    availableSizes: ['S', 'M', 'L', 'XL', '2XL'],
    primaryColor: '#14532D',
    secondaryColor: '#052E16',
    accentColor: '#F59E0B',
    colorName: 'Forest Pine',
    graphicCode: 'PINE // 05',
    dropId: 'drop-monolith-04',
    seriesId: 'series-box-fit',
    storeStock: { colomboFlagship: 15, kandyCityCentre: 9, galleFortStudio: 6 },
  },
  {
    id: 'hrk-m-st-shirt-06',
    name: 'Cobalt Horizon Graphic Back-Print Tee — Navy',
    price: 4100,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'STREET',
    subcategory: 'Shirts',
    silhouette: 'oversized-tee',
    description:
      'Oversized midnight navy street t-shirt featuring multi-layer plastisol architectural blueprint graphics across the back.',
    fabricDetails: '100% Cotton (275 GSM Heavy Single Jersey).',
    gsm: '275 GSM',
    fit: 'Oversized Drop-Shoulder',
    availableSizes: ['S', 'M', 'L', 'XL'],
    primaryColor: '#1E3A8A',
    secondaryColor: '#172554',
    accentColor: '#38BDF8',
    colorName: 'Cobalt Navy',
    graphicCode: 'BLUEPRINT',
    dropId: 'drop-monolith-04',
    seriesId: 'series-graphic-back',
    storeStock: { colomboFlagship: 12, kandyCityCentre: 7, galleFortStudio: 5 },
  },
  {
    id: 'hrk-m-st-shirt-07',
    name: 'Desert Sun Pigment-Dyed Pocket Tee — Mocha',
    price: 3950,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'STREET',
    subcategory: 'Shirts',
    silhouette: 'oversized-tee',
    description:
      'Garment-dyed mocha brown t-shirt with reinforced utility chest pocket and vintage washed seam highs and lows.',
    fabricDetails: '100% Organic Cotton (265 GSM Pigment Dyed).',
    gsm: '265 GSM',
    fit: 'Relaxed Box Fit',
    availableSizes: ['S', 'M', 'L', 'XL', '2XL'],
    primaryColor: '#432818',
    secondaryColor: '#2B180D',
    accentColor: '#FDE68A',
    colorName: 'Roasted Mocha',
    graphicCode: 'POCKET 04',
    dropId: 'drop-mineral-wash',
    seriesId: 'series-acid-wash',
    storeStock: { colomboFlagship: 11, kandyCityCentre: 6, galleFortStudio: 4 },
  },
  {
    id: 'hrk-m-st-shirt-08',
    name: 'Event Edition Custom Crew Jersey Tee — Onyx & Gold',
    price: 3600,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'LIMITED',
    subcategory: 'Shirts',
    silhouette: 'varsity-jersey',
    description:
      'Contrast trim event edition t-shirt engineered for festival crews, studio launches, and custom team drops.',
    fabricDetails: '100% Combed Pique Cotton (260 GSM Breathable Weave).',
    gsm: '260 GSM',
    fit: 'Unisex Box Fit',
    availableSizes: ['XS', 'S', 'M', 'L', 'XL', '2XL'],
    primaryColor: '#18181B',
    secondaryColor: '#09090B',
    accentColor: '#F59E0B',
    colorName: 'Onyx / Amber Gold',
    graphicCode: 'EVENT PRO',
    seriesId: 'series-event-pack',
    storeStock: { colomboFlagship: 30, kandyCityCentre: 15, galleFortStudio: 12 },
  },

  // MEN -> ACTIVEWEAR -> GYM SHIRT
  {
    id: 'hrk-m-ac-gym-01',
    name: 'AeroGrid Pro Compression Gym T-Shirt — Cobalt',
    price: 3600,
    gender: 'Men',
    division: 'Activewear',
    tag: 'ACTIVE',
    subcategory: 'GYM Shirt',
    silhouette: 'gym-shirt',
    description:
      'Ergonomic raglan-sleeve training t-shirt engineered with laser-mapped spinal ventilation zones and silver-ion anti-odor treatment.',
    fabricDetails: '88% Micro-Polyester, 12% Elastane AeroMesh (175 GSM).',
    gsm: '175 GSM',
    fit: 'Athletic Contour Fit',
    availableSizes: ['XS', 'S', 'M', 'L', 'XL', '2XL'],
    primaryColor: '#1E3A8A',
    secondaryColor: '#172554',
    accentColor: '#38BDF8',
    colorName: 'Electric Cobalt',
    graphicCode: 'AERO-PRO',
    dropId: 'drop-aerogrid-pro',
    seriesId: 'series-aerogrid-gym',
    storeStock: { colomboFlagship: 22, kandyCityCentre: 14, galleFortStudio: 9 },
  },
  {
    id: 'hrk-m-ac-gym-02',
    name: 'StealthDry Seamless Gym T-Shirt — Carbon',
    price: 3750,
    gender: 'Men',
    division: 'Activewear',
    tag: 'ACTIVE',
    subcategory: 'GYM Shirt',
    silhouette: 'gym-shirt',
    description:
      'Ultra-light seamless knit gym t-shirt with chest and underarm mesh zones designed for high-intensity training.',
    fabricDetails: '90% Polyamide Seamless Matrix, 10% Elastane (170 GSM).',
    gsm: '170 GSM',
    fit: 'Muscle Contour Fit',
    availableSizes: ['S', 'M', 'L', 'XL', '2XL'],
    primaryColor: '#18181B',
    secondaryColor: '#09090B',
    accentColor: '#22C55E',
    colorName: 'Carbon Black',
    graphicCode: 'STEALTH',
    dropId: 'drop-aerogrid-pro',
    seriesId: 'series-aerogrid-gym',
    storeStock: { colomboFlagship: 19, kandyCityCentre: 11, galleFortStudio: 8 },
  },

  // COMPLEMENTARY STREET & ACTIVE ESSENTIALS FOR SIDEBAR CATEGORIES
  {
    id: 'hrk-m-st-hoodie-01',
    name: 'Concrete Territory Heavy Pullover Hoodie — Charcoal',
    price: 7500,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'STREET',
    subcategory: 'Hoodies',
    silhouette: 'hoodie',
    description:
      'Structured double-lined hood with zero-drawstring minimalist collar, kangaroo utility pocket, and 420 GSM loopback French terry body.',
    fabricDetails: '100% Cotton French Terry (420 GSM Heavy Loopback).',
    gsm: '420 GSM',
    fit: 'Boxy Cropped Waist',
    availableSizes: ['S', 'M', 'L', 'XL', '2XL'],
    primaryColor: '#27272A',
    secondaryColor: '#18181B',
    accentColor: '#F59E0B',
    colorName: 'Asphalt Charcoal',
    graphicCode: 'TERRITORY',
    storeStock: { colomboFlagship: 10, kandyCityCentre: 7, galleFortStudio: 4 },
  },
  {
    id: 'hrk-m-st-sweater-01',
    name: 'Brutalist Crewneck Knit Sweater — Oatmeal',
    price: 6400,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'STREET',
    subcategory: 'Sweaters',
    silhouette: 'sweater',
    description:
      'Heavy-gauge fisherman rib crewneck sweater with contrast saddle shoulders and woven lower-left spec label.',
    fabricDetails: '100% Combed Cotton Knit (380 GSM Breathable Gauge).',
    gsm: '380 GSM',
    fit: 'Relaxed Drop Shoulder',
    availableSizes: ['S', 'M', 'L', 'XL'],
    primaryColor: '#D6D3D1',
    secondaryColor: '#A8A29E',
    accentColor: '#18181B',
    colorName: 'Raw Oatmeal',
    graphicCode: 'KNIT // 02',
    storeStock: { colomboFlagship: 12, kandyCityCentre: 6, galleFortStudio: 5 },
  },
  {
    id: 'hrk-m-st-shorts-01',
    name: 'Studio Loopback Heavy Shorts — Jet Black',
    price: 4500,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'STREET',
    subcategory: 'Shorts',
    silhouette: 'shorts',
    description:
      'Above-the-knee heavyweight sweat shorts to pair with our 280 GSM box-fit tees, featuring deep zippered welt pockets.',
    fabricDetails: '100% Cotton Loopback Terry (360 GSM).',
    gsm: '360 GSM',
    fit: '7-Inch Relaxed Cut',
    availableSizes: ['S', 'M', 'L', 'XL', '2XL'],
    primaryColor: '#18181B',
    secondaryColor: '#27272A',
    accentColor: '#E11D48',
    colorName: 'Jet Black',
    graphicCode: 'HRK-SH01',
    storeStock: { colomboFlagship: 16, kandyCityCentre: 9, galleFortStudio: 8 },
  },
  {
    id: 'hrk-m-st-pants-01',
    name: 'Tactical Ripstop 6-Pocket Cargo Pants — Olive',
    price: 7900,
    gender: 'Men',
    division: 'Streetwear',
    tag: 'STREET',
    subcategory: 'Pants',
    silhouette: 'cargo-pants',
    description:
      'Wide-leg utility cargo trousers with pleated bellow pockets, adjustable ankle toggles, and reinforced knee panels.',
    fabricDetails: '98% Cotton Ripstop, 2% Elastane (310 GSM).',
    gsm: '310 GSM',
    fit: 'Wide Utility Fit',
    availableSizes: ['S', 'M', 'L', 'XL'],
    primaryColor: '#3F4E3C',
    secondaryColor: '#2A3528',
    accentColor: '#F59E0B',
    colorName: 'Tactical Olive',
    graphicCode: 'CARGO-07',
    storeStock: { colomboFlagship: 11, kandyCityCentre: 5, galleFortStudio: 4 },
  },
  {
    id: 'hrk-m-ac-sleeveless-01',
    name: 'Kinetic Drop-Armhole Stringer Tank — Onyx',
    price: 3100,
    gender: 'Men',
    division: 'Activewear',
    tag: 'ACTIVE',
    subcategory: 'Sleeveless',
    silhouette: 'sleeveless',
    description:
      'High-mobility sleeveless training top with bonded chafe-free armholes and quick-dry moisture evaporation weave.',
    fabricDetails: '90% Recycled Performance Poly, 10% Spandex.',
    gsm: '165 GSM',
    fit: 'Mobility Athletic Cut',
    availableSizes: ['S', 'M', 'L', 'XL'],
    primaryColor: '#09090B',
    secondaryColor: '#27272A',
    accentColor: '#22C55E',
    colorName: 'Carbon Onyx',
    graphicCode: 'KINETIC',
    dropId: 'drop-aerogrid-pro',
    storeStock: { colomboFlagship: 15, kandyCityCentre: 8, galleFortStudio: 6 },
  },
  {
    id: 'hrk-m-ac-shorts-01',
    name: 'Apex 2-in-1 Liner Training Shorts — Graphite',
    price: 4400,
    gender: 'Men',
    division: 'Activewear',
    tag: 'ACTIVE',
    subcategory: 'Shorts',
    silhouette: 'shorts',
    description:
      '5-inch perforated outer shell paired with an inner compression liner featuring a bounce-free phone sleeve.',
    fabricDetails: '86% Nylon 4-Way Stretch, 14% Lycra Elastane.',
    gsm: '155 GSM',
    fit: '5-Inch Performance Split',
    availableSizes: ['S', 'M', 'L', 'XL', '2XL'],
    primaryColor: '#374151',
    secondaryColor: '#1F2937',
    accentColor: '#38BDF8',
    colorName: 'Titanium Graphite',
    graphicCode: 'APEX-5"',
    dropId: 'drop-aerogrid-pro',
    storeStock: { colomboFlagship: 19, kandyCityCentre: 10, galleFortStudio: 7 },
  },
  {
    id: 'hrk-m-ac-pants-01',
    name: 'Velocity Tapered Track Joggers — Midnight',
    price: 5800,
    gender: 'Men',
    division: 'Activewear',
    tag: 'ACTIVE',
    subcategory: 'Pants',
    silhouette: 'cargo-pants',
    description:
      'Streamlined athletic track pants with ankle zip gussets, laser-cut ventilation behind the knee, and reflective calf striping.',
    fabricDetails: '84% Technical Polyamide, 16% Elastane Warp Knit.',
    gsm: '220 GSM',
    fit: 'Tapered Athletic Fit',
    availableSizes: ['S', 'M', 'L', 'XL'],
    primaryColor: '#0F172A',
    secondaryColor: '#1E293B',
    accentColor: '#38BDF8',
    colorName: 'Midnight Navy',
    graphicCode: 'VELOCITY',
    dropId: 'drop-aerogrid-pro',
    storeStock: { colomboFlagship: 13, kandyCityCentre: 7, galleFortStudio: 5 },
  },
];

// Pre-configured PayHere Sandbox Dummy Customer & Test Cards
export const PAYHERE_DUMMY_CONFIG = {
  merchantId: '1211149',
  merchantSecretPreview: 'MjI1NDI4MDE5Mz...Nzg5NjE=',
  environment: 'PayHere Sandbox (Pre-Configured Test Mode)',
  notifyUrl: 'https://api.heyraki.lk/webhooks/payhere-notify',
  customer: {
    firstName: 'Kavindu',
    lastName: 'Perera',
    email: 'kavindu.perera@testmail.lk',
    phone: '+94 77 123 4567',
    address: 'No. 42, Horton Place, Cinnamon Gardens',
    city: 'Colombo 07',
    country: 'Sri Lanka',
  },
  testCards: [
    {
      brand: 'Visa Sandbox',
      number: '4916 2175 0161 1292',
      expiry: '12/28',
      cvv: '123',
      otp: '123456',
      status: 'Instant Approval',
    },
    {
      brand: 'Mastercard Sandbox',
      number: '5307 7321 2553 1191',
      expiry: '08/29',
      cvv: '456',
      otp: '123456',
      status: 'Instant Approval',
    },
    {
      brand: 'Helakuru / Frimi / Genie QR',
      number: 'SANDBOX-LANKAQR-94771234567',
      expiry: 'N/A',
      cvv: 'N/A',
      otp: '123456',
      status: 'Mobile Wallet Approval',
    },
  ],
};

export function formatLKR(amount: number): string {
  return `Rs. ${amount.toLocaleString('en-LK', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;
}
