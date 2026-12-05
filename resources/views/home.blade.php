<x-layouts.app>
    {{-- Hero — version semaine 1 ; la version cinématographique (GSAP, Lenis) arrive en semaine 2. --}}
    <section class="relative overflow-hidden">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-18 md:grid-cols-2 md:items-center md:px-8 md:py-30">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">Boulangerie-pâtisserie artisanale</p>
                <h1 class="mt-4 text-h1 text-roast">Le pain se regarde cuire.</h1>
                <p class="mt-6 max-w-md text-roast-soft">
                    Suivez en direct ce qui sort de notre four, voyez ce qu’il reste en vitrine
                    et réservez avant de passer la porte.
                </p>
                <div class="mt-10 flex flex-wrap gap-4">
                    <a href="#four" class="btn-primary">Voir le four en direct <span aria-hidden="true">→</span></a>
                    <a href="{{ url('/menu') }}" class="btn-secondary">Découvrir la carte</a>
                </div>
            </div>
            <div class="product-placeholder aspect-[4/5] rounded-[2rem]" role="img" aria-label="Fournée de pains dorés"></div>
        </div>
    </section>

    <livewire:oven.live-oven />
</x-layouts.app>
