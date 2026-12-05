<div>
    {{-- Filtres --}}
    <div class="sticky top-[4.5rem] z-30 -mx-4 border-b border-roast/10 bg-cream/90 px-4 py-4 backdrop-blur md:-mx-8 md:px-8">
        <div class="flex flex-wrap items-center gap-3" role="group" aria-label="Filtrer par catégorie">
            <button type="button" wire:click="$set('category', '')"
                    @class(['filter-chip', 'filter-chip--active' => $category === ''])
                    aria-pressed="{{ $category === '' ? 'true' : 'false' }}">
                Tout
            </button>
            @foreach ($this->categories as $item)
                <button type="button" wire:click="selectCategory('{{ $item->slug }}')"
                        @class(['filter-chip', 'filter-chip--active' => $category === $item->slug])
                        aria-pressed="{{ $category === $item->slug ? 'true' : 'false' }}">
                    {{ $item->name }}
                </button>
            @endforeach

            <label class="ms-auto inline-flex cursor-pointer items-center gap-2 text-sm text-roast-soft">
                <input type="checkbox" wire:model.live="availableOnly" class="size-4 rounded accent-caramel-dark">
                Disponible maintenant
            </label>
        </div>
    </div>

    <div wire:loading.class="opacity-50" class="transition-opacity duration-300">
        @forelse ($this->sections as $section)
            <section class="pt-14" wire:key="section-{{ $section['category']->id }}" aria-labelledby="cat-{{ $section['category']->slug }}">
                <div class="flex items-baseline justify-between gap-4">
                    <h2 id="cat-{{ $section['category']->slug }}" class="text-h2 text-roast">{{ $section['category']->name }}</h2>
                    <span class="text-sm text-roast-soft">{{ $section['products']->count() }} produits</span>
                </div>
                @if ($section['category']->description)
                    <p class="mt-2 max-w-xl text-roast-soft">{{ $section['category']->description }}</p>
                @endif

                <div class="mt-8 grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($section['products'] as $product)
                        <x-product-card :product="$product" :reveal="false" wire:key="product-{{ $product->id }}" />
                    @endforeach
                </div>
            </section>
        @empty
            <p class="py-24 text-center text-roast-soft">
                Rien en vitrine pour ce filtre pour l’instant. Le prochain passage au four arrive vite !
            </p>
        @endforelse
    </div>
</div>
