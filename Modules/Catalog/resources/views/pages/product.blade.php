@php
    use Illuminate\Support\Number;
    use Modules\Catalog\Enums\Allergen;

    $allergens = collect($product->allergens ?? [])->map(fn ($a) => Allergen::tryFrom($a)?->getLabel())->filter();
    $photos = $product->getMedia('photos');
@endphp

<x-layouts.app :title="$product->name" :description="$product->short_description">
    <div class="mx-auto max-w-7xl px-4 pb-30 pt-10 md:px-8 md:pt-16">
        <nav aria-label="Fil d’Ariane" class="text-sm text-roast-soft">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ route('catalog.products.index') }}" class="hover:text-caramel-dark">La carte</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('catalog.products.index', $product->category) }}" class="hover:text-caramel-dark">{{ $product->category->name }}</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-roast">{{ $product->name }}</li>
            </ol>
        </nav>

        <div class="mt-8 grid gap-12 lg:grid-cols-[1.1fr_1fr] lg:gap-20">
            {{-- Visuels --}}
            <div x-data="{ active: 0 }">
                <div class="relative aspect-[4/5] overflow-hidden rounded-3xl bg-flour" data-reveal="clip">
                    @forelse ($photos as $i => $photo)
                        <img src="{{ $photo->getUrl('large') }}" alt="{{ $product->name }}{{ $i ? ' — vue '.($i + 1) : '' }}"
                             x-show="active === {{ $i }}" x-transition.opacity.duration.500ms
                             @if ($i) x-cloak loading="lazy" @endif
                             class="absolute inset-0 h-full w-full object-cover">
                    @empty
                        @if ($default = $product->defaultPhotoUrl())
                            <img src="{{ $default }}" alt="{{ $product->name }}" class="absolute inset-0 h-full w-full object-cover">
                        @else
                            <div class="product-placeholder flex h-full w-full items-end p-10" aria-hidden="true">
                                <span class="font-serif text-[10rem] leading-none text-caramel-dark/30">{{ mb_substr($product->name, 0, 1) }}</span>
                            </div>
                        @endif
                    @endforelse
                </div>
                @if ($photos->count() > 1)
                    <div class="mt-4 flex gap-3">
                        @foreach ($photos as $i => $photo)
                            <button type="button" @click="active = {{ $i }}" class="size-20 overflow-hidden rounded-xl ring-2 ring-offset-2 ring-offset-cream transition"
                                    :class="active === {{ $i }} ? 'ring-caramel' : 'ring-transparent opacity-70 hover:opacity-100'"
                                    aria-label="Voir la photo {{ $i + 1 }}">
                                <img src="{{ $photo->getUrl('thumb') }}" alt="" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Infos --}}
            <div class="lg:pt-6">
                <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">{{ $product->category->name }}</p>
                <h1 class="mt-3 font-serif text-h1 text-roast">{{ $product->name }}</h1>
                <p class="mt-4 text-2xl tabular-nums text-roast">{{ Number::currency($product->price, 'EUR', 'fr') }}</p>

                @if ($product->short_description)
                    <p class="mt-6 text-lg text-roast-soft">{{ $product->short_description }}</p>
                @endif

                {{-- Add to cart: quantity capped by the live stock (the server re-checks). --}}
                <div class="mt-8 flex flex-wrap items-center gap-4"
                     x-data="{ qty: 1, get quantity() { return this.$store.stock[@js($product->hashid)] ?? {{ (int) $product->available_quantity }} } }"
                     x-effect="qty = Math.max(1, Math.min(qty, quantity || 1))">
                    <div class="inline-flex items-center rounded-full border border-roast/15" x-show="quantity > 0">
                        <button type="button" @click="qty = Math.max(1, qty - 1)" class="grid size-11 place-items-center rounded-full hover:bg-roast/5" aria-label="Moins">−</button>
                        <span class="w-8 text-center tabular-nums" x-text="qty" aria-live="polite">1</span>
                        <button type="button" @click="qty = Math.min(quantity, qty + 1)" :disabled="qty >= quantity" class="grid size-11 place-items-center rounded-full hover:bg-roast/5 disabled:opacity-30" aria-label="Plus">+</button>
                    </div>
                    <button type="button" class="btn-primary" x-show="quantity > 0" @if ($product->available_quantity === 0) x-cloak @endif
                            @click="$dispatch('cart-add', { product: @js($product->hashid), quantity: qty })">
                        Ajouter au panier
                    </button>
                    <p x-show="quantity === 0" @if ($product->available_quantity > 0) x-cloak @endif class="text-roast-soft">
                        Épuisé pour le moment — la prochaine fournée arrive.
                    </p>
                </div>

                <div class="mt-8">
                    <livewire:catalog.product-availability :product="$product" />
                </div>

                <dl class="mt-10 divide-y divide-roast/10 border-y border-roast/10">
                    @if ($product->description)
                        <div class="py-6">
                            <dt class="font-medium text-roast">L’histoire</dt>
                            <dd class="mt-2 leading-relaxed text-roast-soft">{!! nl2br(e($product->description)) !!}</dd>
                        </div>
                    @endif
                    @if ($product->ingredients)
                        <div class="py-6">
                            <dt class="font-medium text-roast">Ingrédients</dt>
                            <dd class="mt-2 leading-relaxed text-roast-soft">{{ $product->ingredients }}</dd>
                        </div>
                    @endif
                    <div class="py-6">
                        <dt class="font-medium text-roast">Allergènes</dt>
                        <dd class="mt-3">
                            @if ($allergens->isNotEmpty())
                                <ul class="flex flex-wrap gap-2">
                                    @foreach ($allergens as $label)
                                        <li class="rounded-full bg-flour px-3 py-1 text-sm text-roast">{{ $label }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-roast-soft">Aucun des 14 allergènes réglementaires déclaré.</p>
                            @endif
                        </dd>
                    </div>
                    @if ($product->baking_minutes)
                        <div class="flex justify-between py-6">
                            <dt class="font-medium text-roast">Temps de cuisson</dt>
                            <dd class="text-roast-soft">{{ $product->baking_minutes }} min</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-30" aria-labelledby="related-title">
                <x-section-heading eyebrow="Dans la même vitrine" title="Vous aimerez aussi" id="related-title" />
                <div class="mt-10 grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
