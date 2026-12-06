<x-layouts.app title="Panier" description="Votre panier Atelier Dorée : click and collect, paiement en boutique.">
    <div class="mx-auto max-w-7xl px-4 pb-30 pt-16 md:px-8 md:pt-24">
        <header class="max-w-2xl">
            <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">Click and collect</p>
            <h1 class="mt-3 font-serif text-h1 text-roast">Votre panier</h1>
        </header>
        <div class="mt-12">
            <livewire:order.cart />
        </div>
    </div>
</x-layouts.app>
