@php($money = fn ($v) => \Illuminate\Support\Number::currency($v, 'EUR', 'fr'))

<x-layouts.app :title="'Commande '.$order->number" description="Confirmation de votre commande Atelier Dorée.">
    <div class="mx-auto max-w-3xl px-4 pb-30 pt-16 md:px-8 md:pt-24">
        <div class="text-center" data-reveal="fade-up">
            <div class="mx-auto grid size-16 place-items-center rounded-full bg-sage/15 text-sage" aria-hidden="true">
                <svg class="size-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
            </div>
            <p class="mt-6 text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">Commande {{ $order->number }}</p>
            <h1 class="mt-3 font-serif text-h1 text-roast">Merci {{ \Illuminate\Support\Str::before($order->customer->name, ' ') }}, c’est réservé.</h1>
            <p class="mt-5 text-lg text-roast-soft">Un e-mail de confirmation part à {{ $order->customer->email }}.</p>
        </div>

        <div class="mt-14 rounded-3xl bg-flour p-8 md:p-10">
            <dl class="grid gap-6 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-roast-soft">Retrait</dt>
                    <dd class="mt-1 font-serif text-2xl text-roast">{{ $order->pickupLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-roast-soft">Statut</dt>
                    <dd class="mt-2"><span class="badge bg-roast/5 text-roast">{{ $order->status->getLabel() }}</span></dd>
                </div>
            </dl>

            <ul class="mt-8 divide-y divide-roast/10 border-y border-roast/10 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4 py-3">
                        <span class="text-roast">{{ $item->quantity }} × {{ $item->product->name }}</span>
                        <span class="tabular-nums text-roast-soft">{{ $money($item->lineTotal()) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 flex justify-between text-lg text-roast">
                <span>Total à régler en boutique</span><span class="tabular-nums">{{ $money($order->total) }}</span>
            </div>
            @if ($order->notes)
                <p class="mt-6 text-sm text-roast-soft">Votre précision : « {{ $order->notes }} »</p>
            @endif
        </div>

        <p class="mt-10 text-center text-sm text-roast-soft">
            Un empêchement ? Appelez-nous au moins deux heures avant votre créneau.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-4">
            <a href="{{ route('home') }}#four" class="btn-primary">Suivre le four en direct</a>
            <a href="{{ route('catalog.products.index') }}" class="btn-secondary">Retour à la carte</a>
        </div>
    </div>
</x-layouts.app>
