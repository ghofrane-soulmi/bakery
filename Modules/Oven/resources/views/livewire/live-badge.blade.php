<a href="{{ url('/#four') }}"
   class="live-badge inline-flex items-center gap-2 rounded-full bg-roast/5 px-3 py-1.5 text-sm text-roast transition-colors hover:bg-roast/10"
   aria-label="En direct du four : {{ $count }} {{ \Illuminate\Support\Str::plural('fournée', $count) }} en cuisson">
    <span class="live-dot" aria-hidden="true"></span>
    <span>En direct · {{ $count }} {{ \Illuminate\Support\Str::plural('fournée', $count) }}</span>
</a>
