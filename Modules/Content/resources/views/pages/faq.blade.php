<x-layouts.app title="Questions fréquentes" description="Click and collect, four en direct, allergènes, gâteaux sur mesure : les réponses aux questions fréquentes d’Atelier Dorée.">
    <div class="mx-auto max-w-3xl px-4 pb-30 pt-16 md:px-8 md:pt-24">
        <header data-reveal="fade-up">
            <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">FAQ</p>
            <h1 class="mt-3 font-serif text-h1 text-roast">Questions fréquentes</h1>
        </header>

        <div class="mt-14 divide-y divide-roast/10 border-y border-roast/10" x-data="{ open: 0 }">
            @foreach ($faq as $i => $item)
                <div>
                    <h2>
                        <button type="button" id="faq-q-{{ $i }}" aria-controls="faq-a-{{ $i }}"
                                :aria-expanded="open === {{ $i }}"
                                @click="open = open === {{ $i }} ? null : {{ $i }}"
                                class="flex w-full items-center justify-between gap-6 py-6 text-left font-serif text-h3 text-roast transition-colors hover:text-caramel-dark">
                            {{ $item['q'] }}
                            <svg class="size-6 shrink-0 text-caramel transition-transform duration-500" :class="open === {{ $i }} && 'rotate-45'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        </button>
                    </h2>
                    <div id="faq-a-{{ $i }}" role="region" aria-labelledby="faq-q-{{ $i }}" x-show="open === {{ $i }}" x-collapse @if ($i) x-cloak @endif>
                        <p class="pb-8 leading-relaxed text-roast-soft">{{ $item['a'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <p class="mt-12 text-roast-soft">
            Pas trouvé votre réponse ? <a href="{{ route('content.pages.contact') }}" class="link-notify">Écrivez-nous</a>.
        </p>
    </div>

    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($faq)->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->all(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>
</x-layouts.app>
