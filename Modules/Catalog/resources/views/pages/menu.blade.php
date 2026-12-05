<x-layouts.app :title="$category?->name ?? 'La carte'"
               :description="'La carte d’Atelier Dorée : pains au levain, viennoiseries, pâtisseries et gâteaux, avec la disponibilité en direct.'">
    <div class="mx-auto max-w-7xl px-4 pb-30 pt-16 md:px-8 md:pt-24">
        <header class="max-w-2xl" data-reveal="fade-up">
            <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">La carte</p>
            <h1 class="mt-3 font-serif text-h1 text-roast">Ce qui sort de nos fours</h1>
            <p class="mt-5 text-lg text-roast-soft">
                Tout est façonné ici, chaque jour. La disponibilité se met à jour en direct à chaque fournée.
            </p>
        </header>

        <div class="mt-12">
            <livewire:catalog.product-catalog :initial-category="$category?->slug" />
        </div>
    </div>
</x-layouts.app>
