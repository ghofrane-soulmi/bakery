<x-filament-panels::page>
    <div wire:poll.10s class="grid gap-6 lg:grid-cols-3">
        @foreach ($this->columns as $status => $batches)
            @php($state = \Modules\Oven\Enums\BatchStatus::from($status))
            <section class="flex flex-col gap-4">
                <header class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">{{ $state->getLabel() }}</h2>
                    <x-filament::badge :color="$state->getColor()">{{ $batches->count() }}</x-filament::badge>
                </header>

                @forelse ($batches as $batch)
                    <article wire:key="batch-{{ $batch->id }}"
                             class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xl font-semibold leading-tight">{{ $batch->product->name }}</p>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $batch->remaining_quantity }} / {{ $batch->quantity }} pièces · {{ $batch->baking_minutes }} min
                                </p>
                            </div>

                            @if ($batch->status === \Modules\Oven\Enums\BatchStatus::Baking)
                                <p class="text-right text-sm">
                                    <span class="block text-2xl font-semibold tabular-nums">{{ $batch->ready_at->format('H:i') }}</span>
                                    <span class="text-gray-500">prévue</span>
                                </p>
                            @elseif ($batch->status === \Modules\Oven\Enums\BatchStatus::Ready)
                                <p class="text-right text-sm text-gray-500">sortie à {{ $batch->ready_at->format('H:i') }}</p>
                            @endif
                        </div>

                        @if ($batch->status === \Modules\Oven\Enums\BatchStatus::Baking)
                            <div class="mt-4 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                <div class="h-full rounded-full bg-warning-500 transition-[width] duration-1000"
                                     style="width: {{ round($batch->progress() * 100) }}%"></div>
                            </div>
                        @endif

                        <div class="mt-5 flex flex-wrap items-center gap-3">
                            @switch($batch->status)
                                @case(\Modules\Oven\Enums\BatchStatus::Scheduled)
                                    <x-filament::button size="xl" color="warning" icon="heroicon-o-fire" class="flex-1"
                                                        wire:click="start({{ $batch->id }})" wire:loading.attr="disabled">
                                        Lancer la cuisson
                                    </x-filament::button>
                                    @break
                                @case(\Modules\Oven\Enums\BatchStatus::Baking)
                                    <x-filament::button size="xl" color="success" icon="heroicon-o-check-circle" class="flex-1"
                                                        wire:click="ready({{ $batch->id }})" wire:loading.attr="disabled">
                                        Marquer prête
                                    </x-filament::button>
                                    @break
                                @case(\Modules\Oven\Enums\BatchStatus::Ready)
                                    <x-filament::button size="xl" color="gray" icon="heroicon-m-minus" aria-label="Retirer une pièce"
                                                        wire:click="adjust({{ $batch->id }}, -1)" />
                                    <span class="min-w-12 text-center text-3xl font-semibold tabular-nums">{{ $batch->remaining_quantity }}</span>
                                    <x-filament::button size="xl" color="gray" icon="heroicon-m-plus" aria-label="Ajouter une pièce"
                                                        wire:click="adjust({{ $batch->id }}, 1)" />
                                    <x-filament::button size="xl" color="danger" outlined class="ms-auto"
                                                        wire:click="soldOut({{ $batch->id }})"
                                                        wire:confirm="Marquer « {{ $batch->product->name }} » comme épuisé ?">
                                        Épuisé
                                    </x-filament::button>
                                    @break
                            @endswitch
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500 dark:border-white/10">
                        Aucune fournée
                    </p>
                @endforelse
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
