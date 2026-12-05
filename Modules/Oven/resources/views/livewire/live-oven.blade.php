<section id="four" x-data="ovenLive" class="relative bg-flour py-18 md:py-30" aria-labelledby="four-title">
    <div class="mx-auto max-w-7xl px-4 md:px-8">
        <header class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="flex items-center gap-2 text-sm font-medium uppercase tracking-[0.2em] text-ember">
                    <span class="live-dot" aria-hidden="true"></span>
                    En direct du four
                </p>
                <h2 id="four-title" class="mt-3 font-serif text-h2 text-roast">Ce qui cuit en ce moment</h2>
            </div>
            <p class="text-sm text-roast-soft" aria-live="polite">
                <span x-show="polling" x-cloak>Mise à jour toutes les 30 s</span>
                <span x-show="!polling">Actualisé en temps réel</span>
            </p>
        </header>

        {{-- Fournées en cuisson --}}
        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($state['baking'] as $batch)
                <article wire:key="baking-{{ $batch['id'] }}"
                         x-data="batchTimer"
                         data-started="{{ $batch['started_at'] }}"
                         data-ready="{{ $batch['ready_at'] }}"
                         class="oven-card group">
                    <div class="relative aspect-[4/5] overflow-hidden rounded-2xl bg-cream">
                        @if ($batch['image'])
                            <img src="{{ $batch['image'] }}" alt="{{ $batch['product']['name'] }}" loading="lazy"
                                 class="h-full w-full object-cover transition-transform duration-[1200ms] group-hover:scale-105">
                        @else
                            <div class="product-placeholder h-full w-full" aria-hidden="true"></div>
                        @endif
                        <span class="absolute left-4 top-4 rounded-full bg-ember px-3 py-1 text-xs font-medium text-cream">
                            En cuisson
                        </span>
                    </div>

                    <div class="mt-5 flex items-baseline justify-between gap-4">
                        <h3 class="font-serif text-h3 text-roast">{{ $batch['product']['name'] }}</h3>
                        <span class="text-sm text-roast-soft">{{ $batch['quantity'] }} pièces</span>
                    </div>

                    <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-roast/10"
                         role="progressbar" aria-label="Progression de la cuisson"
                         aria-valuemin="0" aria-valuemax="100" :aria-valuenow="Math.round(progress * 100)">
                        <div class="h-full rounded-full bg-ember transition-[width] duration-1000 ease-linear"
                             :style="`width: ${progress * 100}%`"></div>
                    </div>

                    <div class="mt-3 flex items-center justify-between text-sm">
                        <p class="text-roast-soft" x-text="label">Prêt bientôt</p>
                        <button type="button" class="link-notify"
                                x-on:click="$store.notify.toggle(@js($batch['product']['slug']), @js($batch['product']['name']))"
                                x-text="$store.notify.has(@js($batch['product']['slug'])) ? 'Je serai prévenu·e' : 'Me prévenir'">
                            Me prévenir
                        </button>
                    </div>
                </article>
            @empty
                <p class="col-span-full rounded-2xl border border-dashed border-roast/20 p-10 text-center text-roast-soft">
                    Le four se repose. Prochaine fournée très bientôt.
                </p>
            @endforelse
        </div>

        <div class="mt-16 grid gap-12 lg:grid-cols-2">
            {{-- Sorties récentes --}}
            <div>
                <h3 class="font-serif text-h3 text-roast">Tout juste sortis</h3>
                <ul class="mt-6 divide-y divide-roast/10" role="list">
                    @forelse ($state['recent'] as $batch)
                        <li wire:key="recent-{{ $batch['id'] }}" x-data="sinceTimer" data-ready="{{ $batch['ready_at'] }}"
                            class="flex items-center justify-between gap-4 py-4">
                            <div class="flex items-center gap-4">
                                <span class="steam" aria-hidden="true"></span>
                                <div>
                                    <a href="{{ url('/products/'.$batch['product']['slug']) }}" class="font-medium text-roast hover:text-caramel-dark">
                                        {{ $batch['product']['name'] }}
                                    </a>
                                    <p class="text-sm text-roast-soft" x-text="label">Sorti du four</p>
                                </div>
                            </div>
                            @if ($batch['status'] === 'sold_out' || $batch['product']['available_quantity'] === 0)
                                <span class="badge badge-soldout">Épuisé</span>
                            @endif
                        </li>
                    @empty
                        <li class="py-4 text-roast-soft">Aucune sortie pour l’instant aujourd’hui.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Quantités restantes --}}
            <div>
                <h3 class="font-serif text-h3 text-roast">En vitrine</h3>
                <ul class="mt-6 grid grid-cols-2 gap-3" role="list">
                    @forelse ($state['showcase'] as $product)
                        <li wire:key="stock-{{ $product['id'] }}" class="flex items-center justify-between rounded-xl bg-cream px-4 py-3">
                            <span class="text-sm text-roast">{{ $product['name'] }}</span>
                            <span class="text-sm font-medium tabular-nums"
                                  x-data="counter" data-target="{{ $product['available_quantity'] }}"
                                  :class="value < 5 ? 'text-ember' : 'text-sage'">
                                <span x-text="value < 5 ? `Plus que ${value}` : value">{{ $product['available_quantity'] }}</span>
                            </span>
                        </li>
                    @empty
                        <li class="col-span-full text-roast-soft">La vitrine se remplit dès la prochaine fournée.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</section>
