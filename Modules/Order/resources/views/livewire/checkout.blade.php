@php($money = fn ($v) => \Illuminate\Support\Number::currency($v, 'EUR', 'fr'))

<div>
    @if ($lines->isEmpty())
        <div class="rounded-3xl bg-flour px-6 py-20 text-center">
            <p class="font-serif text-h3 text-roast">Votre panier est vide.</p>
            <a href="{{ route('catalog.products.index') }}" class="btn-primary mt-8">Voir la carte</a>
        </div>
    @else
        <form wire:submit="placeOrder" class="grid gap-12 lg:grid-cols-[1.6fr_1fr]" novalidate>
            <div class="space-y-14">
                {{-- 1. Créneau --}}
                <fieldset>
                    <legend class="font-serif text-h3 text-roast"><span class="text-caramel">1.</span> Quand passez-vous ?</legend>

                    @if ($this->days === [])
                        <p class="mt-6 text-roast-soft">Aucun créneau disponible pour les prochains jours. Appelez-nous, on trouvera une solution.</p>
                    @else
                        <div class="mt-6 flex gap-3 overflow-x-auto pb-2" role="radiogroup" aria-label="Jour de retrait">
                            @foreach ($this->days as $day)
                                <label wire:key="day-{{ $day['date'] }}" @class([
                                    'shrink-0 cursor-pointer rounded-2xl border px-5 py-3 text-center transition-colors',
                                    'border-roast bg-roast text-cream' => $date === $day['date'],
                                    'border-roast/15 text-roast hover:border-caramel' => $date !== $day['date'],
                                ])>
                                    <input type="radio" wire:model.live="date" value="{{ $day['date'] }}" class="sr-only">
                                    <span class="block text-sm font-medium">{{ $day['label'] }}</span>
                                    <span @class(['block text-xs', 'text-cream/70' => $date === $day['date'], 'text-roast-soft' => $date !== $day['date']])>
                                        {{ count($day['slots']) }} créneaux
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4" role="radiogroup" aria-label="Créneau de retrait" wire:loading.class="opacity-50" wire:target="date">
                            @foreach ($this->timeSlots as $item)
                                <label wire:key="slot-{{ $item['start'] }}" @class([
                                    'cursor-pointer rounded-xl border px-3 py-2.5 text-center text-sm tabular-nums transition-colors',
                                    'border-caramel bg-caramel text-cream' => $slot === $item['start'],
                                    'border-roast/15 text-roast hover:border-caramel' => $slot !== $item['start'],
                                ])>
                                    <input type="radio" wire:model.live="slot" value="{{ $item['start'] }}" class="sr-only">
                                    {{ $item['label'] }}
                                    @if ($item['remaining'] <= 2)
                                        <span @class(['block text-[11px]', 'text-cream/80' => $slot === $item['start'], 'text-ember' => $slot !== $item['start']])>
                                            {{ $item['remaining'] === 1 ? 'Dernière place' : 'Plus que 2 places' }}
                                        </span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                        @error('slot') <p class="mt-3 text-sm text-ember" role="alert">{{ $message }}</p> @enderror

                        @if ($date && ! ($this->days[0]['is_today'] && $this->days[0]['date'] === $date))
                            <p class="mt-4 text-sm text-roast-soft">Précommande : nous préparons votre commande dans la fournée du jour choisi.</p>
                        @endif
                    @endif
                </fieldset>

                {{-- 2. Coordonnées --}}
                <fieldset class="space-y-6">
                    <legend class="font-serif text-h3 text-roast"><span class="text-caramel">2.</span> Vos coordonnées</legend>
                    <div class="grid gap-6 sm:grid-cols-2">
                        <div>
                            <label for="checkout-name" class="text-sm font-medium text-roast">Nom</label>
                            <input id="checkout-name" type="text" wire:model.blur="name" autocomplete="name" maxlength="100" class="field" @error('name') aria-invalid="true" @enderror>
                            @error('name') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="checkout-phone" class="text-sm font-medium text-roast">Téléphone</label>
                            <input id="checkout-phone" type="tel" wire:model.blur="phone" autocomplete="tel" class="field" @error('phone') aria-invalid="true" @enderror>
                            @error('phone') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label for="checkout-email" class="text-sm font-medium text-roast">E-mail <span class="font-normal text-roast-soft">— pour la confirmation</span></label>
                        <input id="checkout-email" type="email" wire:model.blur="email" autocomplete="email" class="field" @error('email') aria-invalid="true" @enderror>
                        @error('email') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="checkout-notes" class="text-sm font-medium text-roast">Une précision ? <span class="font-normal text-roast-soft">(facultatif)</span></label>
                        <textarea id="checkout-notes" rows="3" wire:model.blur="notes" maxlength="500" class="field resize-y" placeholder="Baguette bien cuite, bougies pour le gâteau…"></textarea>
                        @error('notes') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                    </div>
                </fieldset>
            </div>

            {{-- Récapitulatif --}}
            <aside class="h-fit rounded-3xl bg-flour p-8 lg:sticky lg:top-28" aria-label="Récapitulatif de la commande">
                <h2 class="font-serif text-h3 text-roast">Votre commande</h2>
                <ul class="mt-6 space-y-3 text-sm">
                    @foreach ($lines as $line)
                        <li class="flex justify-between gap-4" wire:key="sum-{{ $line['product']->id }}">
                            <span class="text-roast">{{ $line['quantity'] }} × {{ $line['product']->name }}</span>
                            <span class="shrink-0 tabular-nums text-roast-soft">{{ $money($line['subtotal']) }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-6 flex justify-between border-t border-roast/10 pt-4 text-lg text-roast">
                    <span>Total</span><span class="tabular-nums">{{ $money($total) }}</span>
                </div>
                <p class="mt-2 text-sm text-roast-soft">À régler en boutique au retrait.</p>

                @error('order') <p class="mt-6 rounded-xl bg-ember/10 p-4 text-sm text-ember" role="alert">{{ $message }}</p> @enderror

                <button type="submit" class="btn-primary mt-8 w-full justify-center" wire:loading.attr="disabled" wire:target="placeOrder" @disabled($this->days === [])>
                    <span wire:loading.remove wire:target="placeOrder">Valider ma commande</span>
                    <span wire:loading wire:target="placeOrder">Réservation…</span>
                </button>
                <p class="mt-4 text-center text-xs text-roast-soft">
                    En validant, vous acceptez notre <a href="{{ route('content.pages.legal-notice') }}#confidentialite" class="underline">politique de confidentialité</a>.
                </p>
            </aside>
        </form>
    @endif
</div>
