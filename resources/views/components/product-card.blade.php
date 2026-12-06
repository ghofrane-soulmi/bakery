@props(['product', 'reveal' => true])

<article {{ $attributes->class('group relative') }}>
    <a href="{{ route('catalog.products.show', $product) }}" class="block focus-visible:outline-none">
        <div class="relative aspect-[4/5] overflow-hidden rounded-2xl bg-flour" @if ($reveal) data-reveal="clip" @endif>
            @if ($url = $product->coverUrl('card'))
                <img src="{{ $url }}" alt="{{ $product->name }}" loading="lazy" decoding="async"
                     class="h-full w-full object-cover transition-transform duration-[1200ms] ease-[var(--ease-cinematic)] group-hover:scale-105">
            @else
                <div class="product-placeholder flex h-full w-full items-end p-6 transition-transform duration-[1200ms] ease-[var(--ease-cinematic)] group-hover:scale-105" aria-hidden="true">
                    <span class="font-serif text-6xl leading-none text-caramel-dark/40">{{ mb_substr($product->name, 0, 1) }}</span>
                </div>
            @endif
            <x-availability :product="$product" class="absolute left-4 top-4 backdrop-blur" />
        </div>

        <div class="mt-4 flex items-baseline justify-between gap-4">
            <h3 class="font-serif text-h3 text-roast transition-colors group-hover:text-caramel-dark">{{ $product->name }}</h3>
            <p class="shrink-0 tabular-nums text-roast">{{ \Illuminate\Support\Number::currency($product->price, 'EUR', 'fr') }}</p>
        </div>
        @if ($product->short_description)
            <p class="mt-1 line-clamp-2 text-sm text-roast-soft">{{ $product->short_description }}</p>
        @endif
    </a>

    {{-- Quick add: outside the link (no button inside <a>), shown only while there is stock. --}}
    <div class="pointer-events-none absolute inset-x-0 top-0 aspect-[4/5]" x-data="availability(@js($product->hashid), {{ (int) $product->available_quantity }})">
        <button type="button" x-show="quantity > 0" @if ($product->available_quantity === 0) x-cloak @endif
                x-transition.opacity
                @click="$dispatch('cart-add', { product: @js($product->hashid), quantity: 1 })"
                class="pointer-events-auto absolute bottom-4 right-4 grid size-11 place-items-center rounded-full bg-cream/90 text-roast shadow-sm backdrop-blur transition duration-300 hover:scale-110 hover:bg-caramel hover:text-cream focus-visible:outline-2 focus-visible:outline-caramel"
                aria-label="Ajouter {{ $product->name }} au panier">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
        </button>
    </div>
</article>
