<x-layouts.app :transparent-header="true">
    {{-- 1. Hero cinématographique : photo plein écran qui se dézoome, titre révélé ligne par ligne, parallaxe --}}
    <section data-hero class="relative flex min-h-svh items-end overflow-hidden bg-roast text-cream" aria-labelledby="hero-title">
        <div class="absolute inset-0" aria-hidden="true">
            <div data-hero-media class="hero-visual absolute inset-[-6%] will-change-transform"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-roast via-roast/40 to-roast/10"></div>
        </div>

        <div class="relative mx-auto w-full max-w-7xl px-4 pb-18 pt-40 md:px-8 md:pb-30">
            <p data-hero-fade class="text-sm font-medium uppercase tracking-[0.25em] text-caramel">
                Boulangerie-pâtisserie · Lyon 2<sup>e</sup>
            </p>
            <h1 id="hero-title" class="mt-6 max-w-4xl text-[3.25rem] leading-[1.02] md:text-[6.5rem]">
                <span class="line-mask"><span data-hero-line>Le pain se</span></span>
                <span class="line-mask"><span data-hero-line>regarde <em class="text-caramel">cuire.</em></span></span>
            </h1>
            <div class="mt-10 flex flex-col gap-8 md:flex-row md:items-end md:justify-between">
                <p data-hero-fade class="max-w-md text-cream/80">
                    Suivez en direct ce qui sort de notre four, voyez ce qu’il reste en vitrine
                    et réservez avant de passer la porte.
                </p>
                <div data-hero-fade class="flex flex-wrap gap-4">
                    <a href="#four" class="btn-primary">Voir le four en direct <span aria-hidden="true" class="transition-transform group-hover:translate-x-1">→</span></a>
                    <a href="{{ route('catalog.products.index') }}" class="btn-secondary border-cream/60 text-cream hover:bg-cream hover:text-roast">Découvrir la carte</a>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. En direct du four --}}
    <livewire:oven.live-oven />

    {{-- 3. Bandeau défilant --}}
    <section class="overflow-hidden border-y border-roast/10 bg-cream py-8" aria-hidden="true">
        <div class="marquee">
            @foreach ([0, 1] as $copy)
                <div class="flex shrink-0 items-center">
                    @foreach ($marquee as $name)
                        <span class="px-8 font-serif text-4xl italic text-roast md:text-5xl">{{ $name }}</span>
                        <span class="text-2xl text-caramel">✦</span>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>

    {{-- 4. Produits vedettes --}}
    <section class="py-18 md:py-30" aria-labelledby="featured-title">
        <div class="mx-auto max-w-7xl px-4 md:px-8">
            <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                <x-section-heading id="featured-title" eyebrow="Nos incontournables" title="Les préférés du quartier">
                    Ce que nos habitués réservent chaque semaine, façonné à la main et cuit sur place.
                </x-section-heading>
                <a href="{{ route('catalog.products.index') }}" class="link-notify shrink-0" data-reveal="fade-up">Toute la carte →</a>
            </div>

            <div class="mt-14 grid gap-x-6 gap-y-14 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($featured as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Catégories --}}
    <section class="bg-flour py-18 md:py-30" aria-labelledby="categories-title">
        <div class="mx-auto max-w-7xl px-4 md:px-8">
            <x-section-heading id="categories-title" eyebrow="La carte" title="Quatre savoir-faire, un seul fournil" />

            <div class="mt-14 grid gap-6 sm:grid-cols-2">
                @foreach ($categories as $category)
                    <a href="{{ route('catalog.products.index', $category) }}" data-tilt data-reveal="fade-up"
                       class="category-tile category-tile--{{ $loop->index % 4 }} group relative flex aspect-[16/10] flex-col justify-end overflow-hidden rounded-3xl p-8 text-cream">
                        <span class="text-sm uppercase tracking-[0.2em] text-cream/70">{{ $category->products_count }} produits</span>
                        <span class="mt-2 flex items-center justify-between font-serif text-5xl md:text-6xl">
                            {{ $category->name }}
                            <span aria-hidden="true" class="text-3xl transition-transform duration-700 group-hover:translate-x-2">→</span>
                        </span>
                        @if ($category->description)
                            <span class="mt-3 max-w-sm text-sm text-cream/80">{{ $category->description }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6. Notre histoire --}}
    <section class="relative overflow-hidden py-18 md:py-30" aria-labelledby="story-title">
        <div class="mx-auto grid max-w-7xl items-center gap-14 px-4 md:grid-cols-12 md:px-8">
            <div class="relative aspect-[4/5] overflow-hidden rounded-[2rem] md:col-span-5">
                <div data-parallax="0.2" class="story-visual absolute inset-[-10%]" role="img" aria-label="Le boulanger façonne les pâtons au petit matin"></div>
            </div>
            <div class="md:col-span-6 md:col-start-7">
                <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark" data-reveal="fade-up">Notre histoire · depuis {{ $story['founded'] ?? 2019 }}</p>
                <h2 id="story-title" class="mt-3 text-h2 text-roast" data-reveal="fade-up">{{ $story['title'] ?? 'Notre histoire' }}</h2>
                <p data-words class="mt-8 font-serif text-2xl leading-snug text-roast md:text-3xl">{{ $story['quote'] ?? '' }}</p>
                <p class="mt-8 text-roast-soft" data-reveal="fade-up">{{ $story['body'] ?? '' }}</p>
                <a href="{{ route('content.pages.about') }}" class="btn-secondary mt-10" data-reveal="fade-up">Découvrir l’atelier</a>
            </div>
        </div>
    </section>

    {{-- 7. Avis clients : fondu croisé lent --}}
    @if ($testimonials->isNotEmpty())
        <section class="bg-roast py-18 text-cream md:py-30" aria-labelledby="reviews-title"
                 x-data="{ current: 0, total: {{ $testimonials->count() }}, timer: null,
                           start() { this.timer = setInterval(() => this.current = (this.current + 1) % this.total, 7000) },
                           go(i) { this.current = i; clearInterval(this.timer); this.start() } }"
                 x-init="start()">
            <div class="mx-auto max-w-4xl px-4 text-center md:px-8">
                <p id="reviews-title" class="text-sm font-medium uppercase tracking-[0.2em] text-caramel">Ils en parlent</p>

                <div class="relative mt-10 grid">
                    @foreach ($testimonials as $review)
                        <figure class="col-start-1 row-start-1 transition-opacity duration-[1600ms] ease-in-out"
                                :class="current === {{ $loop->index }} ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                                :aria-hidden="current !== {{ $loop->index }}">
                            <blockquote class="font-serif text-3xl leading-snug md:text-4xl">« {{ $review->text }} »</blockquote>
                            <figcaption class="mt-8 text-sm text-cream/70">
                                <span class="text-caramel" aria-label="{{ $review->rating }} sur 5">{{ str_repeat('★', $review->rating) }}</span>
                                · {{ $review->author }}
                            </figcaption>
                        </figure>
                    @endforeach
                </div>

                <div class="mt-10 flex justify-center gap-3" role="tablist" aria-label="Choisir un avis">
                    @foreach ($testimonials as $review)
                        <button type="button" role="tab" @click="go({{ $loop->index }})"
                                :aria-selected="current === {{ $loop->index }}"
                                class="h-1.5 rounded-full transition-all duration-700"
                                :class="current === {{ $loop->index }} ? 'w-10 bg-caramel' : 'w-4 bg-cream/30'">
                            <span class="sr-only">Avis de {{ $review->author }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 8. Horaires et carte --}}
    <section id="horaires" class="py-18 md:py-30" aria-labelledby="hours-title">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 md:grid-cols-2 md:px-8">
            <div>
                <x-section-heading id="hours-title" eyebrow="Venir nous voir" title="Horaires & adresse" />

                <dl class="mt-10 divide-y divide-roast/10" data-reveal="fade-up">
                    @foreach ($week as $day)
                        <div @class(['flex justify-between py-3', 'font-medium text-caramel-dark' => $day['is_today']])>
                            <dt>{{ $day['day'] }} @if ($day['is_today'])<span class="text-xs">(aujourd’hui)</span>@endif</dt>
                            <dd class="tabular-nums">{{ $day['periods'] ? implode(' · ', $day['periods']) : 'Fermé' }}</dd>
                        </div>
                    @endforeach
                </dl>

                <address class="mt-10 not-italic text-roast-soft" data-reveal="fade-up">
                    <span class="block text-roast">{{ $contact['address'] ?? '' }}, {{ $contact['postcode'] ?? '' }} {{ $contact['city'] ?? '' }}</span>
                    <a href="tel:{{ preg_replace('/\s+/', '', $contact['phone'] ?? '') }}" class="mt-1 block hover:text-caramel-dark">{{ $contact['phone'] ?? '' }}</a>
                    <a href="mailto:{{ $contact['email'] ?? '' }}" class="block hover:text-caramel-dark">{{ $contact['email'] ?? '' }}</a>
                </address>
            </div>

            <div class="min-h-80 overflow-hidden rounded-3xl bg-flour" data-reveal="fade-up">
                @if (isset($contact['lat'], $contact['lng']))
                    <iframe title="Plan d’accès à Atelier Dorée" loading="lazy" class="h-full min-h-80 w-full grayscale-[40%] sepia-[20%]"
                            src="https://www.openstreetmap.org/export/embed.html?bbox={{ $contact['lng'] - 0.006 }}%2C{{ $contact['lat'] - 0.003 }}%2C{{ $contact['lng'] + 0.006 }}%2C{{ $contact['lat'] + 0.003 }}&amp;layer=mapnik&amp;marker={{ $contact['lat'] }}%2C{{ $contact['lng'] }}"></iframe>
                @endif
            </div>
        </div>
    </section>
</x-layouts.app>
