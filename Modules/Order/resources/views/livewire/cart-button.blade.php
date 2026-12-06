<a href="{{ route('order.cart.show') }}" class="relative inline-flex rounded-full p-2 transition-colors hover:bg-current/10"
   aria-label="Panier : {{ $count }} {{ \Illuminate\Support\Str::plural('article', $count) }}">
    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
    </svg>
    @if ($count > 0)
        <span wire:key="count-{{ $count }}" x-data x-init="$el.animate([{ transform: 'scale(1.5)' }, { transform: 'scale(1)' }], { duration: 400, easing: 'cubic-bezier(.2,.8,.2,1)' })"
              class="absolute -right-0.5 -top-0.5 grid min-w-5 place-items-center rounded-full bg-ember px-1 text-[11px] font-medium leading-5 text-cream tabular-nums">
            {{ $count }}
        </span>
    @endif
</a>
