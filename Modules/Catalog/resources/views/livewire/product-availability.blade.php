<div class="rounded-2xl bg-flour p-6" aria-live="polite">
    <div class="flex items-center justify-between gap-4">
        <p class="flex items-center gap-2 text-sm font-medium uppercase tracking-[0.15em] text-ember">
            <span class="live-dot" aria-hidden="true"></span> En direct
        </p>
        <x-availability :product="$product" wire:key="avail-{{ $product->available_quantity }}" />
    </div>

    @if ($baking)
        <div class="mt-5" x-data="batchTimer" data-started="{{ $baking->started_at?->toIso8601String() }}" data-ready="{{ $baking->ready_at?->toIso8601String() }}" wire:key="baking-{{ $baking->id }}-{{ $baking->status->value }}">
            <p class="text-roast">Une fournée de {{ $baking->quantity }} est au four.</p>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-roast/10" role="progressbar" aria-label="Progression de la cuisson" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="Math.round(progress * 100)">
                <div class="h-full rounded-full bg-ember transition-[width] duration-1000 ease-linear" :style="`width: ${progress * 100}%`"></div>
            </div>
            <p class="mt-2 text-sm text-roast-soft" x-text="label"></p>
        </div>
    @elseif ($lastOut)
        <p class="mt-5 text-sm text-roast-soft" x-data="sinceTimer" data-ready="{{ $lastOut->ready_at->toIso8601String() }}" wire:key="out-{{ $lastOut->id }}">
            <span x-text="label">Sorti du four aujourd’hui</span>.
        </p>
    @else
        <p class="mt-5 text-sm text-roast-soft">Pas encore sorti du four aujourd’hui.</p>
    @endif

    @if ($product->available_quantity === 0 || $baking)
        <button type="button" class="link-notify mt-5 text-sm"
                x-on:click="$store.notify.toggle(@js($product->slug), @js($product->name))"
                x-text="$store.notify.has(@js($product->slug)) ? 'Vous serez prévenu·e à la sortie du four' : 'Me prévenir de la prochaine fournée'">
            Me prévenir de la prochaine fournée
        </button>
    @endif
</div>
