@php
    /** @var \Illuminate\Support\Collection<string, \App\Models\ContentBlock> $blocksByKey */
    $editable = function (string $key, string $extraClass = '') use ($blocksByKey) {
        $block = $blocksByKey->get($key);
        if (! $block) {
            return;
        }
        $styles = $block->normalizedStyles();
        $styleAttr = collect([
            'font-size' => $styles['fontSize'] ?? null,
            'font-weight' => $styles['fontWeight'] ?? null,
            'color' => $styles['color'] ?? null,
            'background-color' => $styles['backgroundColor'] ?? null,
            'letter-spacing' => $styles['letterSpacing'] ?? null,
        ])->filter()->map(fn ($v, $k) => $k.':'.$v)->implode(';');

        $class = trim('designer-editable outline-none rounded-md transition '.$extraClass);
        echo '<div class="'.$class.'" contenteditable="true" role="textbox" spellcheck="true" data-preview-key="'.e($block->key).'" data-block-id="'.$block->id.'" data-block-label="'.e($block->label).'" style="'.$styleAttr.'">'.e($block->body).'</div>';
    };

    $rendered = match ($group) {
        'header' => ['header.utility'],
        'home' => ['home.drops_eyebrow', 'home.drops_title', 'home.featured_eyebrow', 'home.featured_title', 'home.featured_body'],
        'about' => [
            'about.hero_eyebrow', 'about.hero_title', 'about.hero_body',
            'about.pillar1_eyebrow', 'about.pillar1_title', 'about.pillar1_body',
            'about.pillar2_eyebrow', 'about.pillar2_title', 'about.pillar2_body',
            'about.pillar3_eyebrow', 'about.pillar3_title', 'about.pillar3_body',
        ],
        'contact' => [
            'contact.eyebrow', 'contact.title', 'contact.body',
            'contact.email_label', 'contact.email_value', 'contact.email_body',
            'contact.phone_label', 'contact.phone_value', 'contact.phone_body',
            'contact.hours_label', 'contact.hours_value', 'contact.hours_body',
            'contact.form_title',
        ],
        'footer' => ['footer.blurb', 'footer.facebook', 'footer.instagram', 'footer.tiktok'],
        'teamwear' => ['teamwear.school_eyebrow', 'teamwear.packs_eyebrow', 'teamwear.empty'],
        default => [],
    };
@endphp

@if ($group === 'header')
    {{-- Storefront utility bar --}}
    <div class="bg-zinc-950 text-zinc-300">
        <div class="max-w-[1380px] mx-auto px-4 sm:px-8 py-2.5 flex items-center justify-center text-center">
            @php $editable('header.utility', 'font-mono text-[11px] uppercase tracking-[0.18em] text-zinc-400 w-full'); @endphp
        </div>
    </div>
    <div class="bg-white border-b border-zinc-200 px-4 sm:px-8 h-14 flex items-center justify-between opacity-60 pointer-events-none select-none">
        <span class="font-['Barlow_Condensed'] italic font-extrabold text-2xl tracking-tight text-zinc-950">heyraki</span>
        <span class="text-xs text-zinc-400">Nav preview</span>
    </div>

@elseif ($group === 'home')
    <div class="bg-[#FAF9F6] px-4 sm:px-8 py-10 space-y-14">
        <section class="max-w-[1380px] mx-auto space-y-3">
            @php $editable('home.drops_eyebrow', 'font-mono text-[11px] uppercase tracking-[0.22em] text-zinc-500'); @endphp
            @php $editable('home.drops_title', 'text-3xl sm:text-4xl font-extrabold tracking-tight text-zinc-950'); @endphp
            <div class="grid grid-cols-3 gap-4 pt-4 opacity-40 pointer-events-none select-none">
                @foreach ([1,2,3] as $i)
                    <div class="aspect-[4/5] rounded-2xl bg-zinc-200"></div>
                @endforeach
            </div>
        </section>
        <section class="max-w-[1380px] mx-auto space-y-3 border-t border-zinc-200 pt-10">
            @php $editable('home.featured_eyebrow', 'font-mono text-[11px] uppercase tracking-[0.22em] text-zinc-500'); @endphp
            @php $editable('home.featured_title', 'text-3xl sm:text-4xl font-extrabold tracking-tight text-zinc-950'); @endphp
            @php $editable('home.featured_body', 'text-sm text-zinc-600 max-w-2xl leading-relaxed'); @endphp
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-4 opacity-40 pointer-events-none select-none">
                @foreach ([1,2,3,4] as $i)
                    <div class="aspect-[4/5] rounded-2xl bg-zinc-200"></div>
                @endforeach
            </div>
        </section>
    </div>

@elseif ($group === 'about')
    <div class="bg-[#FAF9F6] px-4 sm:px-8 py-10 space-y-10 max-w-[1240px] mx-auto">
        <div class="rounded-3xl bg-zinc-950 text-white p-8 sm:p-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center shadow-xl">
            <div class="lg:col-span-7 space-y-4">
                @php $editable('about.hero_eyebrow', 'text-xs font-mono uppercase tracking-[0.22em] text-amber-400'); @endphp
                @php $editable('about.hero_title', 'text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.08] text-white'); @endphp
                @php $editable('about.hero_body', 'text-sm sm:text-base text-zinc-300 leading-relaxed max-w-2xl'); @endphp
                <div class="pt-3 flex flex-wrap gap-3 opacity-50 pointer-events-none select-none">
                    <span class="px-6 py-3 rounded-xl bg-white text-zinc-950 text-xs font-bold">Explore T-Shirt Collection</span>
                    <span class="px-6 py-3 rounded-xl border border-white/25 text-white text-xs font-bold">Contact Our Team</span>
                </div>
            </div>
            <div class="lg:col-span-5 aspect-square max-h-[280px] w-full rounded-2xl bg-[#F5F3EE] opacity-70 pointer-events-none select-none flex items-center justify-center text-zinc-400 text-xs font-mono">
                Garment visual
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach ([1, 2, 3] as $n)
                <div class="p-6 sm:p-7 rounded-2xl bg-white border border-zinc-200/90 shadow-[0_8px_24px_rgba(15,15,20,0.04)] space-y-2.5">
                    @php $editable("about.pillar{$n}_eyebrow", 'text-xs font-mono text-[#E11D48] font-bold uppercase tracking-wider'); @endphp
                    @php $editable("about.pillar{$n}_title", 'text-lg font-extrabold text-zinc-950'); @endphp
                    @php $editable("about.pillar{$n}_body", 'text-xs sm:text-sm text-zinc-600 leading-relaxed'); @endphp
                </div>
            @endforeach
        </div>
    </div>

@elseif ($group === 'contact')
    <div class="bg-[#FAF9F6] px-4 sm:px-8 py-12 max-w-[1240px] mx-auto space-y-8">
        <div class="space-y-2">
            @php $editable('contact.eyebrow', 'text-xs font-mono uppercase tracking-[0.22em] text-zinc-500'); @endphp
            @php $editable('contact.title', 'text-3xl sm:text-4xl font-extrabold tracking-tight text-zinc-950'); @endphp
            @php $editable('contact.body', 'text-sm text-zinc-600 leading-relaxed max-w-xl'); @endphp
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-5 space-y-4">
                <div class="p-6 rounded-2xl bg-white border border-zinc-200/90 shadow-[0_8px_24px_rgba(15,15,20,0.04)] space-y-1">
                    @php $editable('contact.email_label', 'text-xs font-mono uppercase tracking-wider text-zinc-500'); @endphp
                    @php $editable('contact.email_value', 'text-sm font-extrabold text-zinc-950'); @endphp
                    @php $editable('contact.email_body', 'text-xs text-zinc-600'); @endphp
                </div>
                <div class="p-6 rounded-2xl bg-white border border-zinc-200/90 shadow-[0_8px_24px_rgba(15,15,20,0.04)] space-y-1">
                    @php $editable('contact.phone_label', 'text-xs font-mono uppercase tracking-wider text-zinc-500'); @endphp
                    @php $editable('contact.phone_value', 'text-sm font-extrabold text-zinc-950'); @endphp
                    @php $editable('contact.phone_body', 'text-xs text-zinc-600'); @endphp
                </div>
                <div class="p-6 rounded-2xl bg-white border border-zinc-200/90 shadow-[0_8px_24px_rgba(15,15,20,0.04)] space-y-1">
                    @php $editable('contact.hours_label', 'text-xs font-mono uppercase tracking-wider text-zinc-500'); @endphp
                    @php $editable('contact.hours_value', 'text-sm font-extrabold text-zinc-950'); @endphp
                    @php $editable('contact.hours_body', 'text-xs text-zinc-600'); @endphp
                </div>
            </div>
            <div class="lg:col-span-7 bg-white rounded-2xl border border-zinc-200/90 p-6 sm:p-8 shadow-[0_12px_32px_rgba(15,15,20,0.04)] space-y-4">
                @php $editable('contact.form_title', 'text-sm font-extrabold uppercase tracking-wider text-zinc-950'); @endphp
                <div class="space-y-3 opacity-40 pointer-events-none select-none">
                    <div class="h-10 rounded-xl bg-zinc-100 border border-zinc-200"></div>
                    <div class="h-10 rounded-xl bg-zinc-100 border border-zinc-200"></div>
                    <div class="h-24 rounded-xl bg-zinc-100 border border-zinc-200"></div>
                    <div class="h-10 w-36 rounded-xl bg-zinc-950"></div>
                </div>
            </div>
        </div>
    </div>

@elseif ($group === 'footer')
    <div class="bg-[#EFECE6] border-t border-zinc-200/80 pt-14 pb-8 px-4 sm:px-8">
        <div class="max-w-[1380px] mx-auto space-y-10">
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                <div class="space-y-3">
                    <span class="font-['Barlow_Condensed'] italic font-extrabold text-2xl tracking-tight text-zinc-950 pointer-events-none select-none">heyraki</span>
                    @php $editable('footer.blurb', 'text-sm text-zinc-600 leading-relaxed'); @endphp
                </div>
                <div class="opacity-40 pointer-events-none select-none text-xs text-zinc-500 space-y-2">
                    <p class="font-bold text-zinc-950 uppercase tracking-wider">Shop Categories</p>
                    <p>Links…</p>
                </div>
                <div class="opacity-40 pointer-events-none select-none text-xs text-zinc-500 space-y-2">
                    <p class="font-bold text-zinc-950 uppercase tracking-wider">Shop Sub Categories</p>
                    <p>Links…</p>
                </div>
                <div class="opacity-40 pointer-events-none select-none text-xs text-zinc-500 space-y-2">
                    <p class="font-bold text-zinc-950 uppercase tracking-wider">Company</p>
                    <p>Links…</p>
                </div>
            </div>
            <div class="pt-8 border-t border-zinc-300/80 flex flex-wrap items-center justify-center gap-8 sm:gap-14 text-xs font-bold text-zinc-900">
                @php $editable('footer.facebook', 'underline'); @endphp
                @php $editable('footer.instagram', 'underline'); @endphp
                @php $editable('footer.tiktok', 'underline'); @endphp
            </div>
        </div>
    </div>

@elseif ($group === 'teamwear')
    <div class="bg-[#FAF9F6] px-4 sm:px-8 py-10 max-w-[1380px] mx-auto space-y-10">
        <section class="space-y-4">
            @php $editable('teamwear.school_eyebrow', 'font-mono uppercase text-[11px] tracking-[0.22em] text-zinc-950 font-extrabold'); @endphp
            <div class="flex flex-wrap gap-3 opacity-50 pointer-events-none select-none">
                @foreach (['Team A', 'Team B', 'Team C'] as $name)
                    <span class="inline-flex items-center gap-2 rounded-2xl border border-zinc-200 bg-white px-3.5 py-2.5 text-sm font-bold">{{ $name }}</span>
                @endforeach
            </div>
        </section>
        <section class="space-y-4 border-t border-zinc-200 pt-6">
            @php $editable('teamwear.packs_eyebrow', 'font-mono uppercase text-[11px] tracking-[0.22em] text-zinc-500'); @endphp
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-zinc-950 pointer-events-none select-none opacity-60">Selected school</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 opacity-40 pointer-events-none select-none">
                @foreach ([1,2,3,4] as $i)
                    <div class="aspect-[4/5] rounded-2xl bg-zinc-200 border border-zinc-200"></div>
                @endforeach
            </div>
        </section>
        <section class="border-t border-zinc-200 pt-6">
            @php $editable('teamwear.empty', 'text-sm text-zinc-500 py-8 text-center'); @endphp
        </section>
    </div>

@else
    <div class="p-8 space-y-3 bg-[#FAF9F6]">
        @foreach ($blocks as $block)
            @php $editable($block->key, 'text-sm text-zinc-800'); @endphp
        @endforeach
    </div>
@endif

@php
    $extras = $blocks->filter(fn ($b) => ! in_array($b->key, $rendered, true));
@endphp
@if ($extras->isNotEmpty())
    <div class="mt-8 px-6 pb-8 pt-6 border-t border-dashed border-zinc-300 space-y-2 bg-[#FAF9F6]">
        <p class="text-[10px] uppercase tracking-[0.2em] text-zinc-400 mb-2 pointer-events-none">Other blocks</p>
        @foreach ($extras as $block)
            @php $editable($block->key, 'text-sm text-zinc-800'); @endphp
        @endforeach
    </div>
@endif
