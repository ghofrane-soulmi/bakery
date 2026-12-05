<a href="{{ url('/#four') }}"
   class="live-badge inline-flex whitespace-nowrap items-center gap-2 rounded-full bg-current/10 px-3 py-1.5 text-sm transition-colors hover:bg-current/15"
   aria-label="En direct du four : {{ $count }} {{ \Illuminate\Support\Str::plural('fournée', $count) }} en cuisson">
    <span class="live-dot" aria-hidden="true"></span>
    <span><span class="hidden sm:inline">En direct · </span>{{ $count }} {{ \Illuminate\Support\Str::plural('fournée', $count) }}</span>
</a>
