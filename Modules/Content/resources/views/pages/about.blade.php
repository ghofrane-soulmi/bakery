<x-layouts.app title="Notre histoire" description="L’histoire d’Atelier Dorée : levain naturel, farines locales, beurre AOP et un fournil ouvert au regard.">
    <section class="mx-auto max-w-7xl px-4 pb-24 pt-16 md:px-8 md:pt-24">
        <header class="max-w-3xl" data-reveal="fade-up">
            <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">Notre histoire · depuis {{ $story['founded'] ?? '' }}</p>
            <h1 class="mt-3 font-serif text-h1 text-roast">{{ $story['title'] ?? 'Notre histoire' }}</h1>
        </header>

        <div class="mt-16 grid items-start gap-16 lg:grid-cols-2">
            <div class="story-visual aspect-[4/5] overflow-hidden rounded-3xl" data-parallax data-reveal="clip" aria-hidden="true"></div>
            <div class="lg:pt-12">
                @if (! empty($story['quote']))
                    <blockquote class="font-serif text-3xl leading-snug text-roast md:text-4xl" data-words>
                        {{ $story['quote'] }}
                    </blockquote>
                @endif
                <p class="mt-10 leading-relaxed text-roast-soft" data-reveal="fade-up">{{ $story['body'] ?? '' }}</p>
            </div>
        </div>
    </section>

    <section class="bg-flour py-24" aria-labelledby="values-title">
        <div class="mx-auto max-w-7xl px-4 md:px-8">
            <x-section-heading eyebrow="Ce qui ne change pas" title="Trois engagements" id="values-title" />
            <div class="mt-14 grid gap-10 md:grid-cols-3" data-reveal-group>
                @foreach ([
                    ['n' => '01', 't' => 'Le temps', 'd' => 'Levain naturel et fermentation de 18 heures : la pâte décide, pas l’horloge.'],
                    ['n' => '02', 't' => 'La proximité', 'd' => 'Farines de moulins à moins de 100 km, fruits de saison, beurre AOP Charentes-Poitou.'],
                    ['n' => '03', 't' => 'La transparence', 'd' => 'Notre four est en direct sur ce site : vous voyez ce qui cuit, ce qui sort et ce qu’il reste.'],
                ] as $value)
                    <article data-reveal="fade-up">
                        <p class="font-serif text-5xl text-caramel">{{ $value['n'] }}</p>
                        <h3 class="mt-4 font-serif text-h3 text-roast">{{ $value['t'] }}</h3>
                        <p class="mt-3 leading-relaxed text-roast-soft">{{ $value['d'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    @if ($testimonials->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-24 md:px-8" aria-labelledby="reviews-title">
            <x-section-heading eyebrow="Ils en parlent" title="Les mots de nos habitués" id="reviews-title" />
            <div class="mt-14 grid gap-6 md:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($testimonials as $review)
                    <figure class="rounded-2xl bg-flour p-8" data-reveal="fade-up">
                        <p class="text-caramel" aria-label="{{ $review->rating }} sur 5">{{ str_repeat('★', $review->rating) }}</p>
                        <blockquote class="mt-4 font-serif text-xl leading-snug text-roast">« {{ $review->text }} »</blockquote>
                        <figcaption class="mt-6 text-sm text-roast-soft">{{ $review->author }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    <section class="bg-roast py-24 text-center text-cream">
        <div class="mx-auto max-w-2xl px-4" data-reveal="fade-up">
            <h2 class="font-serif text-h2">Venez voir le four tourner</h2>
            <p class="mt-4 text-cream/70">Ou suivez-le d’ici, en direct.</p>
            <div class="mt-10 flex flex-wrap justify-center gap-4">
                <a href="{{ route('home') }}#four" class="btn-primary">Le four en direct</a>
                <a href="{{ route('content.pages.contact') }}" class="btn-secondary border-cream/60 text-cream hover:bg-cream hover:text-roast">Nous trouver</a>
            </div>
        </div>
    </section>
</x-layouts.app>
