@php($money = fn ($v) => \Illuminate\Support\Number::currency($v, 'EUR', 'fr'))

<div>
    @if ($lines->isEmpty())
        <div class="rounded-3xl bg-flour px-6 py-20 text-center">
            <p class="font-serif text-h3 text-roast">Votre panier est vide.</p>
            <p class="mt-3 text-roast-soft">Faites un tour en vitrine : la carte se met à jour à chaque fournée.</p>
            <a href="{{ route('catalog.products.index') }}" class="btn-primary mt-8">Voir la carte</a>
        </div>
    @else
        <div class="grid gap-12 lg:grid-cols-[1.6fr_1fr]">
            <ul class="divide-y divide-roast/10 border-y border-roast/10" aria-label="Articles du panier">
                @foreach ($lines as $line)
                    @php($product = $line['product'])
                    <li class="flex gap-5 py-6" wire:key="line-{{ $product->id }}">
                        <a href="{{ route('catalog.products.show', $product) }}" class="block size-24 shrink-0 overflow-hidden rounded-xl bg-flour">
                            @if ($url = $product->coverUrl('thumb'))
                                <img src="{{ $url }}" alt="" class="h-full w-full object-cover">
                            @else
                                <div class="product-placeholder flex h-full w-full items-end p-3" aria-hidden="true">
                                    <span class="font-serif text-3xl text-caramel-dark/40">{{ mb_substr($product->name, 0, 1) }}</span>
                                </div>
                            @endif
                        </a>

                        <div class="flex min-w-0 flex-1 flex-col justify-between gap-3">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <a href="{{ route('catalog.products.show', $product) }}" class="font-serif text-xl text-roast hover:text-caramel-dark">{{ $product->name }}</a>
                                    <p class="text-sm text-roast-soft">{{ $money($product->price) }} l’unité</p>
                                </div>
                                <p class="shrink-0 tabular-nums text-roast">{{ $money($line['subtotal']) }}</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-4">
                                <div class="inline-flex items-center rounded-full border border-roast/15">
                                    <button type="button" wire:click="decrement('{{ $product->hashid }}')" class="grid size-9 place-items-center rounded-full hover:bg-roast/5" aria-label="Retirer un {{ $product->name }}">−</button>
                                    <span class="w-8 text-center tabular-nums" aria-live="polite">{{ $line['quantity'] }}</span>
                                    <button type="button" wire:click="increment('{{ $product->hashid }}')" @disabled($line['quantity'] >= $line['max'])
                                            class="grid size-9 place-items-center rounded-full hover:bg-roast/5 disabled:opacity-30" aria-label="Ajouter un {{ $product->name }}">+</button>
                                </div>
                                <button type="button" wire:click="remove('{{ $product->hashid }}')" class="text-sm text-roast-soft underline-offset-4 hover:text-ember hover:underline">Retirer</button>

                                @if ($line['quantity'] > $line['max'])
                                    <p class="w-full text-sm text-ember" role="alert">
                                        {{ $line['max'] === 0 ? 'Épuisé entre-temps' : "Il n’en reste que {$line['max']} pour aujourd’hui" }} — possible en précommande pour un autre jour.
                                    </p>
                                @elseif ($line['quantity'] >= $line['max'])
                                    <p class="text-xs text-roast-soft">Tout le stock du moment est dans votre panier.</p>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <aside class="h-fit rounded-3xl bg-flour p-8 lg:sticky lg:top-28" aria-label="Récapitulatif">
                <dl class="space-y-3 text-roast-soft">
                    <div class="flex justify-between"><dt>Articles</dt><dd class="tabular-nums">{{ $lines->sum('quantity') }}</dd></div>
                    <div class="flex justify-between border-t border-roast/10 pt-3 text-lg text-roast"><dt>Total</dt><dd class="tabular-nums">{{ $money($total) }}</dd></div>
                </dl>
                <p class="mt-4 text-sm text-roast-soft">Paiement en boutique, au retrait. Aucun compte nécessaire.</p>
                <a href="{{ route('order.checkout.show') }}" class="btn-primary mt-8 w-full justify-center">Choisir un créneau <span aria-hidden="true">→</span></a>
                <a href="{{ route('catalog.products.index') }}" class="mt-4 block text-center text-sm text-roast-soft hover:text-caramel-dark">Continuer mes achats</a>
            </aside>
        </div>
    @endif
</div>
