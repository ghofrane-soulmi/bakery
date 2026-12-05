<x-layouts.app title="Contact" description="Écrire à Atelier Dorée, boulangerie-pâtisserie à Lyon : adresse, téléphone, horaires et formulaire de contact.">
    <div class="mx-auto max-w-7xl px-4 pb-30 pt-16 md:px-8 md:pt-24">
        <header class="max-w-2xl" data-reveal="fade-up">
            <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">Contact</p>
            <h1 class="mt-3 font-serif text-h1 text-roast">Un mot pour le fournil</h1>
            <p class="mt-5 text-lg text-roast-soft">
                Une question sur un produit, une commande pour un événement, un allergène ? Écrivez-nous, ou passez simplement nous voir.
            </p>
        </header>

        <div class="mt-16 grid gap-16 lg:grid-cols-[1.4fr_1fr]">
            <livewire:content.contact-form />

            <aside class="space-y-10 text-roast-soft" aria-label="Coordonnées">
                <div>
                    <h2 class="font-medium text-roast">Adresse</h2>
                    <address class="mt-3 not-italic leading-relaxed">
                        {{ $contact['address'] ?? '' }}<br>{{ $contact['postcode'] ?? '' }} {{ $contact['city'] ?? '' }}
                    </address>
                </div>
                <div>
                    <h2 class="font-medium text-roast">Téléphone & e-mail</h2>
                    <p class="mt-3 leading-relaxed">
                        <a href="tel:{{ preg_replace('/\s+/', '', $contact['phone'] ?? '') }}" class="hover:text-caramel-dark">{{ $contact['phone'] ?? '' }}</a><br>
                        <a href="mailto:{{ $contact['email'] ?? '' }}" class="hover:text-caramel-dark">{{ $contact['email'] ?? '' }}</a>
                    </p>
                </div>
                <div>
                    <h2 class="font-medium text-roast">Horaires</h2>
                    <dl class="mt-3 space-y-1.5 text-sm">
                        @foreach ($week as $day)
                            <div @class(['flex justify-between gap-4', 'font-medium text-caramel-dark' => $day['is_today']])>
                                <dt>{{ $day['day'] }}</dt>
                                <dd class="tabular-nums">{{ $day['periods'] ? implode(' · ', $day['periods']) : 'Fermé' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
                @if ($socials)
                    <div>
                        <h2 class="font-medium text-roast">Nous suivre</h2>
                        <ul class="mt-3 flex gap-6 text-sm">
                            @foreach ($socials as $network => $url)
                                <li><a href="{{ $url }}" target="_blank" rel="noopener" class="nav-link capitalize">{{ $network }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.app>
