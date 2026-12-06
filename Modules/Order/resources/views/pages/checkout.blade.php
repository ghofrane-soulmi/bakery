<x-layouts.app title="Réserver un créneau" description="Choisissez votre créneau de retrait et réservez vos produits Atelier Dorée.">
    <div class="mx-auto max-w-7xl px-4 pb-30 pt-16 md:px-8 md:pt-24">
        <nav aria-label="Étapes" class="text-sm text-roast-soft">
            <a href="{{ route('order.cart.show') }}" class="hover:text-caramel-dark">← Retour au panier</a>
        </nav>
        <header class="mt-6 max-w-2xl">
            <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">Click and collect</p>
            <h1 class="mt-3 font-serif text-h1 text-roast">Réserver un créneau</h1>
            <p class="mt-5 text-lg text-roast-soft">Créneaux de 30 minutes. Vos produits sont mis de côté dès la validation.</p>
        </header>
        <div class="mt-14">
            <livewire:order.checkout />
        </div>
    </div>
</x-layouts.app>
