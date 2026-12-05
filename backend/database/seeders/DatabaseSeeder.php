<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Models\TeamwearItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@heyraki.com'],
            [
                'name' => 'Heyraki Admin',
                'password' => Hash::make('password'),
            ]
        );

        $brand = Brand::query()->updateOrCreate(
            ['slug' => 'heyraki'],
            [
                'name' => 'Heyraki',
                'is_active' => true,
            ]
        );

        $taxonomy = $this->seedTaxonomy();
        $stores = $this->seedStores();
        $this->seedBanners();
        $this->seedTeamwear();
        $this->seedProducts($brand, $taxonomy, $stores);
    }

    private function seedTeamwear(): void
    {
        $packs = [
            [
                'slug' => 'festival-crew-pack',
                'name' => 'Festival Crew Pack',
                'summary' => 'Heavyweight event tees for stage + ground crew',
                'description' => 'Custom-printed 280 GSM box-fit tees for festivals and multi-day events. Bulk preorder with shared artwork and size runs.',
                'fabric_details' => '100% Combed Ring-Spun Cotton',
                'gsm' => '280 GSM',
                'fit' => 'Drop-Shoulder Box Fit',
                'base_price' => 3200,
                'min_quantity' => 24,
                'available_sizes' => ['S', 'M', 'L', 'XL', '2XL'],
                'color_options' => ['Obsidian', 'Bone', 'Navy'],
                'lead_time_days' => 14,
                'sort_order' => 1,
            ],
            [
                'slug' => 'corporate-launch-tees',
                'name' => 'Corporate Launch Tees',
                'summary' => 'Clean branded tees for product launches',
                'description' => 'Premium 265 GSM tees with tonal embroidery or single-hit screen print. Ideal for launch crews and brand ambassadors.',
                'fabric_details' => 'Enzyme-washed cotton jersey',
                'gsm' => '265 GSM',
                'fit' => 'Relaxed Street Fit',
                'base_price' => 2900,
                'min_quantity' => 20,
                'available_sizes' => ['S', 'M', 'L', 'XL'],
                'color_options' => ['Black', 'White', 'Charcoal'],
                'lead_time_days' => 10,
                'sort_order' => 2,
            ],
            [
                'slug' => 'athletic-club-kit',
                'name' => 'Athletic Club Kit',
                'summary' => 'AeroGrid performance tees for teams',
                'description' => 'Moisture-wicking training tees with club marks. Sized for squads with optional number prints.',
                'fabric_details' => '4-way stretch AeroMesh',
                'gsm' => '175 GSM',
                'fit' => 'Athletic Contour',
                'base_price' => 3500,
                'min_quantity' => 16,
                'available_sizes' => ['XS', 'S', 'M', 'L', 'XL'],
                'color_options' => ['Royal', 'Black', 'White'],
                'lead_time_days' => 12,
                'sort_order' => 3,
            ],
        ];

        foreach ($packs as $pack) {
            TeamwearItem::query()->updateOrCreate(
                ['slug' => $pack['slug']],
                array_merge($pack, ['is_active' => true])
            );
        }
    }

    /**
     * @return array{online: Store, physical: list<Store>}
     */
    private function seedStores(): array
    {
        $online = Store::query()->updateOrCreate(
            ['slug' => 'online-warehouse'],
            [
                'name' => 'Online Warehouse',
                'address' => null,
                'city' => null,
                'is_online' => true,
                'is_active' => true,
                'sort_order' => 0,
            ]
        );

        $physical = [
            Store::query()->updateOrCreate(
                ['slug' => 'colombo-flagship'],
                [
                    'name' => 'Colombo 07 Flagship Studio',
                    'address' => 'Horton Place, Cinnamon Gardens',
                    'city' => 'Colombo',
                    'is_online' => false,
                    'is_active' => true,
                    'sort_order' => 1,
                ]
            ),
            Store::query()->updateOrCreate(
                ['slug' => 'kandy-city-centre'],
                [
                    'name' => 'Kandy City Centre (KCC)',
                    'address' => 'Level 3, Dalada Veediya',
                    'city' => 'Kandy',
                    'is_online' => false,
                    'is_active' => true,
                    'sort_order' => 2,
                ]
            ),
            Store::query()->updateOrCreate(
                ['slug' => 'galle-fort'],
                [
                    'name' => 'Galle Fort Concept Store',
                    'address' => 'Pedlar Street, Galle Fort',
                    'city' => 'Galle',
                    'is_online' => false,
                    'is_active' => true,
                    'sort_order' => 3,
                ]
            ),
        ];

        return ['online' => $online, 'physical' => $physical];
    }

    private function seedTaxonomy(): array
    {
        Category::query()->where('type', 'gender')->delete();

        $streetwear = Category::query()->updateOrCreate(
            ['slug' => 'category-streetwear'],
            ['name' => 'Streetwear', 'type' => 'category', 'sort_order' => 1, 'is_active' => true, 'parent_id' => null]
        );

        $activewear = Category::query()->updateOrCreate(
            ['slug' => 'category-activewear'],
            ['name' => 'Activewear', 'type' => 'category', 'sort_order' => 2, 'is_active' => true, 'parent_id' => null]
        );

        $streetSubs = ['Shirts', 'Hoodies', 'Sweaters', 'Shorts', 'Pants'];
        $activeSubs = ['GYM Shirt', 'Sleeveless', 'Shorts', 'Pants'];
        $map = [];

        foreach ($streetSubs as $i => $name) {
            $cat = Category::query()->updateOrCreate(
                ['slug' => 'streetwear-'.Str::slug($name)],
                [
                    'name' => $name,
                    'type' => 'subcategory',
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'parent_id' => $streetwear->id,
                ]
            );
            $map['Streetwear|'.$name] = $cat->id;
        }

        foreach ($activeSubs as $i => $name) {
            $cat = Category::query()->updateOrCreate(
                ['slug' => 'activewear-'.Str::slug($name)],
                [
                    'name' => $name,
                    'type' => 'subcategory',
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'parent_id' => $activewear->id,
                ]
            );
            $map['Activewear|'.$name] = $cat->id;
        }

        return $map;
    }

    private function seedBanners(): void
    {
        $heroPath = $this->storePlaceholder('banners/hero-placeholder.svg', 'placeholder-banner.svg');

        Banner::query()->updateOrCreate(
            ['title' => 'Event T-shirts Out now!', 'placement' => 'announcement'],
            [
                'subtitle' => null,
                'body' => null,
                'cta_label' => 'see more',
                'cta_url' => '/shop?subcategory=Shirts',
                'image_path' => null,
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        Banner::query()->updateOrCreate(
            ['title' => 'Engineered for the Street', 'placement' => 'hero'],
            [
                'subtitle' => 'New Season Drop',
                'body' => 'Heavyweight box-fit tees, performance gym layers, and custom event packs — built in Sri Lanka for everyday motion.',
                'cta_label' => 'Shop Now',
                'cta_url' => '/shop',
                'image_path' => $heroPath,
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        Banner::query()->updateOrCreate(
            ['title' => 'Train Harder. Move Freer.', 'placement' => 'hero'],
            [
                'subtitle' => 'Performance Layer',
                'body' => 'Breathable gym tops and stretch bottoms built for reps, runs, and recovery — all-day comfort without the bulk.',
                'cta_label' => 'Shop Gym',
                'cta_url' => '/shop',
                'image_path' => $heroPath,
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        Banner::query()->updateOrCreate(
            ['title' => 'Custom Packs for Your Crew', 'placement' => 'hero'],
            [
                'subtitle' => 'Teamwear',
                'body' => 'Event kits, school kits, and squad drops with your colours — request a pack on WhatsApp and we build it.',
                'cta_label' => 'View Teamwear',
                'cta_url' => '/#teamwear',
                'image_path' => $heroPath,
                'sort_order' => 3,
                'is_active' => true,
            ]
        );

        Banner::query()->updateOrCreate(
            ['title' => 'Latest Drops', 'placement' => 'home_secondary'],
            [
                'subtitle' => 'Editorial Capsule',
                'body' => 'Explore Monolith, Mineral Wash, and AeroGrid releases.',
                'cta_label' => 'Explore Drops',
                'cta_url' => '/shop',
                'image_path' => null,
                'sort_order' => 1,
                'is_active' => true,
            ]
        );
    }

    /**
     * @param  array<string, int>  $taxonomy
     * @param  array{online: Store, physical: list<Store>}  $stores
     */
    private function seedProducts(Brand $brand, array $taxonomy, array $stores): void
    {
        $products = [
            [
                'name' => 'Monolith Box-Fit Heavy Tee — Obsidian',
                'price' => 3800,
                'division' => 'Streetwear',
                'subcategory' => 'Shirts',
                'tag' => 'STREET',
                'description' => 'Signature box-cut streetwear t-shirt crafted from 280 GSM combed single-jersey cotton. Features a thick 1.2-inch ribbed crew collar, dropped shoulders, and high-density chest typography.',
                'fabric_details' => '100% Cotton (280 GSM Heavyweight Combed Ring-Spun Cotton). Pre-shrunk enzyme wash.',
                'gsm' => '280 GSM',
                'fit' => 'Relaxed Box Fit',
                'sizes' => ['S', 'M', 'L', 'XL', '2XL'],
                'color_name' => 'Obsidian Black',
                'primary_color' => '#18181B',
                'secondary_color' => '#27272A',
                'accent_color' => '#E11D48',
                'drop_label' => 'Monolith 04',
                'series_label' => '280 GSM Heavy Box-Fit',
                'stock' => 27,
                'is_featured' => true,
            ],
            [
                'name' => 'Atelier Crest Acid-Wash Tee — Slate',
                'price' => 4200,
                'division' => 'Streetwear',
                'subcategory' => 'Shirts',
                'tag' => 'STREET',
                'description' => 'Vintage mineral-washed oversized tee with tonal embroidery along the chest and architectural seam paneling across the shoulder blade.',
                'fabric_details' => '100% Organic Cotton (265 GSM Custom Mineral Wash).',
                'gsm' => '265 GSM',
                'fit' => 'Oversized Drop-Shoulder',
                'sizes' => ['XS', 'S', 'M', 'L', 'XL'],
                'color_name' => 'Mineral Slate',
                'primary_color' => '#334155',
                'secondary_color' => '#1E293B',
                'accent_color' => '#38BDF8',
                'drop_label' => 'Mineral Wash',
                'series_label' => 'Mineral & Acid-Wash',
                'stock' => 19,
                'is_featured' => true,
            ],
            [
                'name' => 'Raw Stone Architectural Tee — Chalk',
                'price' => 3500,
                'division' => 'Streetwear',
                'subcategory' => 'Shirts',
                'tag' => 'STREET',
                'description' => 'Clean off-white heavyweight daily essential t-shirt featuring micro-puff back print and reinforced double-needle hem stitching.',
                'fabric_details' => '100% Cotton (280 GSM Unbleached Combed Jersey).',
                'gsm' => '280 GSM',
                'fit' => 'Boxy Street Fit',
                'sizes' => ['S', 'M', 'L', 'XL', '2XL'],
                'color_name' => 'Travertine Chalk',
                'primary_color' => '#E7E5E4',
                'secondary_color' => '#D6D3D1',
                'accent_color' => '#18181B',
                'drop_label' => 'Monolith 04',
                'series_label' => '280 GSM Heavy Box-Fit',
                'stock' => 36,
                'is_featured' => true,
            ],
            [
                'name' => 'District 07 Puff-Ink Graphic Tee — Crimson',
                'price' => 3900,
                'division' => 'Streetwear',
                'subcategory' => 'Shirts',
                'tag' => 'LIMITED',
                'description' => 'Limited release graphic back-print T-shirt featuring raised 3D puff-ink typography and breathable tropical heavyweight weave.',
                'fabric_details' => '100% Cotton (275 GSM Custom Dyed Crimson Jersey).',
                'gsm' => '275 GSM',
                'fit' => 'Relaxed Street Fit',
                'sizes' => ['M', 'L', 'XL', '2XL'],
                'color_name' => 'Deep Crimson',
                'primary_color' => '#881337',
                'secondary_color' => '#4C0519',
                'accent_color' => '#FBBF24',
                'drop_label' => 'Monolith 04',
                'series_label' => 'Puff-Ink Graphic',
                'stock' => 11,
                'is_featured' => true,
            ],
            [
                'name' => 'Pine Archive Heavy Rib-Collar Tee — Forest',
                'price' => 3700,
                'division' => 'Streetwear',
                'subcategory' => 'Shirts',
                'tag' => 'STREET',
                'description' => 'Deep forest green heavyweight t-shirt with high-tension mock-neck rib collar and minimalist chest coordinates print.',
                'fabric_details' => '100% Combed Ring-Spun Cotton (280 GSM).',
                'gsm' => '280 GSM',
                'fit' => 'Boxy Street Fit',
                'sizes' => ['S', 'M', 'L', 'XL', '2XL'],
                'color_name' => 'Forest Pine',
                'primary_color' => '#14532D',
                'secondary_color' => '#052E16',
                'accent_color' => '#F59E0B',
                'drop_label' => 'Monolith 04',
                'series_label' => '280 GSM Heavy Box-Fit',
                'stock' => 30,
                'is_featured' => false,
            ],
            [
                'name' => 'Cobalt Horizon Graphic Back-Print Tee — Navy',
                'price' => 4100,
                'division' => 'Streetwear',
                'subcategory' => 'Shirts',
                'tag' => 'STREET',
                'description' => 'Oversized midnight navy street t-shirt featuring multi-layer plastisol architectural blueprint graphics across the back.',
                'fabric_details' => '100% Cotton (275 GSM Heavy Single Jersey).',
                'gsm' => '275 GSM',
                'fit' => 'Oversized Drop-Shoulder',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'color_name' => 'Cobalt Navy',
                'primary_color' => '#1E3A8A',
                'secondary_color' => '#172554',
                'accent_color' => '#38BDF8',
                'drop_label' => 'Monolith 04',
                'series_label' => 'Puff-Ink Graphic',
                'stock' => 24,
                'is_featured' => true,
            ],
            [
                'name' => 'Desert Sun Pigment-Dyed Pocket Tee — Mocha',
                'price' => 3950,
                'division' => 'Streetwear',
                'subcategory' => 'Shirts',
                'tag' => 'STREET',
                'description' => 'Garment-dyed mocha brown t-shirt with reinforced utility chest pocket and vintage washed seam highs and lows.',
                'fabric_details' => '100% Organic Cotton (265 GSM Pigment Dyed).',
                'gsm' => '265 GSM',
                'fit' => 'Relaxed Box Fit',
                'sizes' => ['S', 'M', 'L', 'XL', '2XL'],
                'color_name' => 'Roasted Mocha',
                'primary_color' => '#432818',
                'secondary_color' => '#2B180D',
                'accent_color' => '#FDE68A',
                'drop_label' => 'Mineral Wash',
                'series_label' => 'Mineral & Acid-Wash',
                'stock' => 21,
                'is_featured' => false,
            ],
            [
                'name' => 'Event Edition Custom Crew Jersey Tee — Onyx & Gold',
                'price' => 3600,
                'division' => 'Streetwear',
                'subcategory' => 'Shirts',
                'tag' => 'LIMITED',
                'description' => 'Contrast trim event edition t-shirt engineered for festival crews, studio launches, and custom team drops.',
                'fabric_details' => '100% Combed Pique Cotton (260 GSM Breathable Weave).',
                'gsm' => '260 GSM',
                'fit' => 'Unisex Box Fit',
                'sizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
                'color_name' => 'Onyx / Amber Gold',
                'primary_color' => '#18181B',
                'secondary_color' => '#09090B',
                'accent_color' => '#F59E0B',
                'drop_label' => null,
                'series_label' => 'Custom Event Pack',
                'stock' => 57,
                'is_featured' => true,
            ],
            [
                'name' => 'AeroGrid Pro Compression Gym T-Shirt — Cobalt',
                'price' => 3600,
                'division' => 'Activewear',
                'subcategory' => 'GYM Shirt',
                'tag' => 'ACTIVE',
                'description' => 'Ergonomic raglan-sleeve training t-shirt engineered with laser-mapped spinal ventilation zones and silver-ion anti-odor treatment.',
                'fabric_details' => '88% Micro-Polyester, 12% Elastane AeroMesh (175 GSM).',
                'gsm' => '175 GSM',
                'fit' => 'Athletic Contour Fit',
                'sizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
                'color_name' => 'Electric Cobalt',
                'primary_color' => '#1E3A8A',
                'secondary_color' => '#172554',
                'accent_color' => '#38BDF8',
                'drop_label' => 'AeroGrid Pro',
                'series_label' => 'AeroGrid Gym',
                'stock' => 45,
                'is_featured' => true,
            ],
            [
                'name' => 'StealthDry Seamless Gym T-Shirt — Carbon',
                'price' => 3750,
                'division' => 'Activewear',
                'subcategory' => 'GYM Shirt',
                'tag' => 'ACTIVE',
                'description' => 'Ultra-light seamless knit gym t-shirt with chest and underarm mesh zones designed for high-intensity training.',
                'fabric_details' => '90% Polyamide Seamless Matrix, 10% Elastane (170 GSM).',
                'gsm' => '170 GSM',
                'fit' => 'Muscle Contour Fit',
                'sizes' => ['S', 'M', 'L', 'XL', '2XL'],
                'color_name' => 'Carbon Black',
                'primary_color' => '#18181B',
                'secondary_color' => '#09090B',
                'accent_color' => '#22C55E',
                'drop_label' => 'AeroGrid Pro',
                'series_label' => 'AeroGrid Gym',
                'stock' => 38,
                'is_featured' => false,
            ],
            [
                'name' => 'Concrete Territory Heavy Pullover Hoodie — Charcoal',
                'price' => 7500,
                'division' => 'Streetwear',
                'subcategory' => 'Hoodies',
                'tag' => 'STREET',
                'description' => 'Structured double-lined hood with zero-drawstring minimalist collar, kangaroo utility pocket, and 420 GSM loopback French terry body.',
                'fabric_details' => '100% Cotton French Terry (420 GSM Heavy Loopback).',
                'gsm' => '420 GSM',
                'fit' => 'Boxy Cropped Waist',
                'sizes' => ['S', 'M', 'L', 'XL', '2XL'],
                'color_name' => 'Asphalt Charcoal',
                'primary_color' => '#27272A',
                'secondary_color' => '#18181B',
                'accent_color' => '#F59E0B',
                'drop_label' => null,
                'series_label' => null,
                'stock' => 21,
                'is_featured' => false,
            ],
            [
                'name' => 'Brutalist Crewneck Knit Sweater — Oatmeal',
                'price' => 6400,
                'division' => 'Streetwear',
                'subcategory' => 'Sweaters',
                'tag' => 'STREET',
                'description' => 'Heavy-gauge fisherman rib crewneck sweater with contrast saddle shoulders and woven lower-left spec label.',
                'fabric_details' => '100% Combed Cotton Knit (380 GSM Breathable Gauge).',
                'gsm' => '380 GSM',
                'fit' => 'Relaxed Drop Shoulder',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'color_name' => 'Raw Oatmeal',
                'primary_color' => '#D6D3D1',
                'secondary_color' => '#A8A29E',
                'accent_color' => '#18181B',
                'drop_label' => null,
                'series_label' => null,
                'stock' => 23,
                'is_featured' => false,
            ],
            [
                'name' => 'Studio Loopback Heavy Shorts — Jet Black',
                'price' => 4500,
                'division' => 'Streetwear',
                'subcategory' => 'Shorts',
                'tag' => 'STREET',
                'description' => 'Above-the-knee heavyweight sweat shorts to pair with our 280 GSM box-fit tees, featuring deep zippered welt pockets.',
                'fabric_details' => '100% Cotton Loopback Terry (360 GSM).',
                'gsm' => '360 GSM',
                'fit' => '7-Inch Relaxed Cut',
                'sizes' => ['S', 'M', 'L', 'XL', '2XL'],
                'color_name' => 'Jet Black',
                'primary_color' => '#18181B',
                'secondary_color' => '#27272A',
                'accent_color' => '#E11D48',
                'drop_label' => null,
                'series_label' => null,
                'stock' => 33,
                'is_featured' => false,
            ],
            [
                'name' => 'Tactical Ripstop 6-Pocket Cargo Pants — Olive',
                'price' => 7900,
                'division' => 'Streetwear',
                'subcategory' => 'Pants',
                'tag' => 'STREET',
                'description' => 'Wide-leg utility cargo trousers with pleated bellow pockets, adjustable ankle toggles, and reinforced knee panels.',
                'fabric_details' => '98% Cotton Ripstop, 2% Elastane (310 GSM).',
                'gsm' => '310 GSM',
                'fit' => 'Wide Utility Fit',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'color_name' => 'Tactical Olive',
                'primary_color' => '#3F4E3C',
                'secondary_color' => '#2A3528',
                'accent_color' => '#F59E0B',
                'drop_label' => null,
                'series_label' => null,
                'stock' => 20,
                'is_featured' => false,
            ],
            [
                'name' => 'Kinetic Drop-Armhole Stringer Tank — Onyx',
                'price' => 3100,
                'division' => 'Activewear',
                'subcategory' => 'Sleeveless',
                'tag' => 'ACTIVE',
                'description' => 'High-mobility sleeveless training top with bonded chafe-free armholes and quick-dry moisture evaporation weave.',
                'fabric_details' => '90% Recycled Performance Poly, 10% Spandex.',
                'gsm' => '165 GSM',
                'fit' => 'Mobility Athletic Cut',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'color_name' => 'Carbon Onyx',
                'primary_color' => '#09090B',
                'secondary_color' => '#27272A',
                'accent_color' => '#22C55E',
                'drop_label' => 'AeroGrid Pro',
                'series_label' => null,
                'stock' => 29,
                'is_featured' => false,
            ],
            [
                'name' => 'Apex 2-in-1 Liner Training Shorts — Graphite',
                'price' => 4400,
                'division' => 'Activewear',
                'subcategory' => 'Shorts',
                'tag' => 'ACTIVE',
                'description' => '5-inch perforated outer shell paired with an inner compression liner featuring a bounce-free phone sleeve.',
                'fabric_details' => '86% Nylon 4-Way Stretch, 14% Lycra Elastane.',
                'gsm' => '155 GSM',
                'fit' => '5-Inch Performance Split',
                'sizes' => ['S', 'M', 'L', 'XL', '2XL'],
                'color_name' => 'Titanium Graphite',
                'primary_color' => '#374151',
                'secondary_color' => '#1F2937',
                'accent_color' => '#38BDF8',
                'drop_label' => 'AeroGrid Pro',
                'series_label' => null,
                'stock' => 36,
                'is_featured' => false,
            ],
            [
                'name' => 'Velocity Tapered Track Joggers — Midnight',
                'price' => 5800,
                'division' => 'Activewear',
                'subcategory' => 'Pants',
                'tag' => 'ACTIVE',
                'description' => 'Streamlined athletic track pants with ankle zip gussets, laser-cut ventilation behind the knee, and reflective calf striping.',
                'fabric_details' => '84% Technical Polyamide, 16% Elastane Warp Knit.',
                'gsm' => '220 GSM',
                'fit' => 'Tapered Athletic Fit',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'color_name' => 'Midnight Navy',
                'primary_color' => '#0F172A',
                'secondary_color' => '#1E293B',
                'accent_color' => '#38BDF8',
                'drop_label' => 'AeroGrid Pro',
                'series_label' => null,
                'stock' => 25,
                'is_featured' => false,
            ],
        ];

        foreach ($products as $index => $data) {
            $categoryId = $taxonomy[$data['division'].'|'.$data['subcategory']] ?? null;
            if (! $categoryId) {
                continue;
            }

            $slug = Str::slug($data['name']);
            $sizeStocks = $this->sizeStocksFrom($data['sizes'], (int) $data['stock']);
            $product = Product::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'brand_id' => $brand->id,
                    'category_id' => $categoryId,
                    'name' => $data['name'],
                    'price' => $data['price'],
                    'description' => $data['description'],
                    'fabric_details' => $data['fabric_details'],
                    'gsm' => $data['gsm'],
                    'fit' => $data['fit'],
                    'tag' => $data['tag'],
                    'color_name' => $data['color_name'],
                    'primary_color' => $data['primary_color'],
                    'secondary_color' => $data['secondary_color'],
                    'accent_color' => $data['accent_color'],
                    'size_stocks' => $sizeStocks,
                    'drop_label' => $data['drop_label'],
                    'series_label' => $data['series_label'],
                    'is_active' => true,
                    'is_featured' => $data['is_featured'],
                ]
            );

            // Split stock across online + physical so aggregates match seed totals.
            $matrix = [];
            $physicalCount = max(1, count($stores['physical']));
            foreach ($sizeStocks as $size => $qty) {
                $qty = (int) $qty;
                $onlineQty = (int) ceil($qty * 0.6);
                $remain = max(0, $qty - $onlineQty);
                $matrix[$stores['online']->id][$size] = $onlineQty;
                foreach ($stores['physical'] as $i => $physical) {
                    $base = intdiv($remain, $physicalCount);
                    $extra = $i === 0 ? $remain % $physicalCount : 0;
                    $matrix[$physical->id][$size] = $base + $extra;
                }
            }
            $product->syncStoreStocks($matrix, array_keys($sizeStocks));

            if ($product->images()->count() === 0) {
                $main = $this->storeColoredPlaceholder($product->slug.'-main.svg', $data['primary_color'], $data['accent_color'], $data['name']);
                $alt = $this->storeColoredPlaceholder($product->slug.'-alt.svg', $data['secondary_color'], $data['accent_color'], $data['name'].' Alt');

                ProductImage::query()->create([
                    'product_id' => $product->id,
                    'path' => $main,
                    'is_primary' => true,
                    'sort_order' => 0,
                ]);
                ProductImage::query()->create([
                    'product_id' => $product->id,
                    'path' => $alt,
                    'is_primary' => false,
                    'sort_order' => 1,
                ]);
            }
        }
    }

    private function storePlaceholder(string $target, string $sourceFile): string
    {
        $source = public_path('images/'.$sourceFile);
        Storage::disk('public')->put($target, File::get($source));

        return $target;
    }

    private function storeColoredPlaceholder(string $filename, string $primary, string $accent, string $label): string
    {
        $safeLabel = htmlspecialchars($label, ENT_QUOTES);
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="1000" viewBox="0 0 800 1000" fill="none">
  <rect width="800" height="1000" fill="#F3F0EA"/>
  <rect x="200" y="160" width="400" height="560" rx="32" fill="{$primary}"/>
  <rect x="250" y="210" width="300" height="60" rx="12" fill="{$accent}" opacity="0.85"/>
  <text x="400" y="820" text-anchor="middle" fill="#3F3F46" font-family="Arial, sans-serif" font-size="22">{$safeLabel}</text>
</svg>
SVG;
        $path = 'products/'.$filename;
        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    /**
     * @param  list<string>  $sizes
     * @return array<string, int>
     */
    private function sizeStocksFrom(array $sizes, int $total): array
    {
        if ($sizes === []) {
            return [];
        }

        $count = count($sizes);
        $base = intdiv($total, $count);
        $remainder = $total % $count;
        $out = [];

        foreach (array_values($sizes) as $index => $size) {
            $out[$size] = max(0, $base + ($index === $count - 1 ? $remainder : 0));
        }

        return $out;
    }
}
