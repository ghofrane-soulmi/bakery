@props(['eyebrow' => null, 'title', 'id' => null, 'align' => 'left'])

<header {{ $attributes->class(['max-w-2xl', 'mx-auto text-center' => $align === 'center']) }} data-reveal="fade-up">
    @if ($eyebrow)
        <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">{{ $eyebrow }}</p>
    @endif
    <h2 @if ($id) id="{{ $id }}" @endif class="mt-3 text-h2 text-roast">{{ $title }}</h2>
    @if ($slot->isNotEmpty())
        <p class="mt-5 text-roast-soft">{{ $slot }}</p>
    @endif
</header>
