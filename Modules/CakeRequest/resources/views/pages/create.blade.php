<x-layouts.app title="Gâteau sur mesure" description="Commandez un gâteau sur mesure chez Atelier Dorée : anniversaire, mariage, baptême. Devis sous 48 heures.">
    <div class="mx-auto max-w-7xl px-4 pb-30 pt-16 md:px-8 md:pt-24">
        <div class="grid gap-16 lg:grid-cols-[1fr_1.5fr]">
            <header class="lg:sticky lg:top-28 lg:h-fit" data-reveal="fade-up">
                <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">Gâteau sur mesure</p>
                <h1 class="mt-3 font-serif text-h1 text-roast">Racontez-nous votre gâteau</h1>
                <p class="mt-5 text-lg text-roast-soft">
                    Un anniversaire, un mariage, un simple dimanche qui mérite mieux : notre pâtissière imagine le gâteau avec vous.
                </p>
                <ol class="mt-10 space-y-5 text-roast-soft">
                    @foreach ([
                        ['Vous décrivez l’occasion et vos envies', 'Une photo d’inspiration aide beaucoup.'],
                        ['Nous vous envoyons un devis sous 48 h', 'Par e-mail, avec les options possibles.'],
                        ['Vous venez le chercher le jour J', 'Au moins 3 jours après votre demande.'],
                    ] as $i => [$title, $text])
                        <li class="flex gap-4">
                            <span class="font-serif text-3xl leading-none text-caramel">{{ $i + 1 }}</span>
                            <span><span class="block font-medium text-roast">{{ $title }}</span>{{ $text }}</span>
                        </li>
                    @endforeach
                </ol>
                <div class="story-visual mt-12 hidden aspect-[4/3] rounded-3xl lg:block" aria-hidden="true"></div>
            </header>

            <livewire:cake-request.cake-request-form />
        </div>
    </div>
</x-layouts.app>
