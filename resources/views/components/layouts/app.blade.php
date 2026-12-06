@props(['title' => null, 'description' => null, 'transparentHeader' => false])

@php($site = app(\Modules\Content\Services\SettingService::class)->get('contact', []))

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Atelier Dorée — Boulangerie-pâtisserie à Lyon</title>
    <meta name="description" content="{{ $description ?? 'Atelier Dorée, boulangerie-pâtisserie artisanale à Lyon : suivez en direct ce qui sort du four et réservez en click and collect.' }}">
    <meta property="og:title" content="{{ $title ?? 'Atelier Dorée' }}">
    <meta property="og:description" content="{{ $description ?? 'Le pain se regarde cuire. Suivez notre four en direct.' }}">
    <meta property="og:type" content="website">
    <meta name="theme-color" content="#2B1D14">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Hide animated elements before first paint (motion.js takes over; 3 s safety net). --}}
    <script>
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('motion');
            setTimeout(() => window.__motionReady || document.documentElement.classList.remove('motion'), 3000);
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;1,500&family=Inter:wght@400;500&display=swap&subset=latin" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-cream">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-roast focus:px-4 focus:py-2 focus:text-cream">
        Aller au contenu
    </a>

    <header x-data="{ open: false, scrolled: false }"
            x-init="scrolled = window.scrollY > 40"
            @scroll.window="scrolled = window.scrollY > 40"
            @keydown.escape.window="open = false"
            @class(['z-40 transition-colors duration-500', 'fixed inset-x-0 top-0' => $transparentHeader, 'sticky top-0' => ! $transparentHeader])
            :class="(scrolled || open || {{ $transparentHeader ? 'false' : 'true' }}) ? 'bg-cream/90 backdrop-blur border-b border-roast/10 text-roast' : 'text-cream border-b border-transparent'">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-4 py-4 md:px-8">
            <a href="{{ route('home') }}" class="whitespace-nowrap font-serif text-2xl">Atelier <span class="text-caramel">Dorée</span></a>

            <nav aria-label="Navigation principale" class="hidden items-center gap-8 text-sm lg:flex">
                <a href="{{ route('home') }}#four" class="nav-link">En direct</a>
                <a href="{{ route('catalog.products.index') }}" @class(['nav-link', 'nav-link--active' => request()->routeIs('catalog.*')])>La carte</a>
                <a href="{{ route('cake-request.requests.create') }}" @class(['nav-link', 'nav-link--active' => request()->routeIs('cake-request.*')])>Gâteau sur mesure</a>
                <a href="{{ route('content.pages.about') }}" @class(['nav-link', 'nav-link--active' => request()->routeIs('content.pages.about')])>Notre histoire</a>
                <a href="{{ route('content.pages.contact') }}" @class(['nav-link', 'nav-link--active' => request()->routeIs('content.pages.contact')])>Contact</a>
            </nav>

            <div class="flex items-center gap-3">
                <livewire:oven.live-badge />
                <livewire:order.cart-button />
                <button type="button" class="rounded-full p-2 lg:hidden" @click="open = !open"
                        :aria-expanded="open" aria-controls="mobile-menu" aria-label="Menu">
                    <svg x-show="!open" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" d="M4 8h16M4 16h16"/></svg>
                    <svg x-show="open" x-cloak class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
        </div>

        <nav id="mobile-menu" x-show="open" x-cloak x-transition.opacity.duration.400ms aria-label="Navigation mobile"
             class="border-t border-roast/10 bg-cream px-4 pb-8 pt-4 lg:hidden">
            <ul class="flex flex-col gap-1 font-serif text-3xl text-roast">
                <li><a href="{{ route('home') }}#four" @click="open = false" class="block py-2">En direct</a></li>
                <li><a href="{{ route('catalog.products.index') }}" class="block py-2">La carte</a></li>
                <li><a href="{{ route('cake-request.requests.create') }}" class="block py-2">Gâteau sur mesure</a></li>
                <li><a href="{{ route('content.pages.about') }}" class="block py-2">Notre histoire</a></li>
                <li><a href="{{ route('content.pages.contact') }}" class="block py-2">Contact</a></li>
            </ul>
        </nav>
    </header>

    <main id="contenu">
        {{ $slot }}
    </main>

    <footer class="bg-roast text-cream/80">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 py-18 md:grid-cols-4 md:px-8">
            <div class="md:col-span-2">
                <p class="font-serif text-4xl text-cream">Atelier <span class="text-caramel">Dorée</span></p>
                <p class="mt-4 max-w-sm text-sm">Boulangerie-pâtisserie artisanale. Levain naturel, beurre AOP, farines de moulins locaux — et un four que l’on peut suivre en direct.</p>
            </div>
            <div class="text-sm">
                <p class="font-medium text-cream">Nous trouver</p>
                <address class="mt-4 not-italic leading-relaxed">
                    {{ $site['address'] ?? '' }}<br>{{ $site['postcode'] ?? '' }} {{ $site['city'] ?? '' }}<br>
                    <a href="tel:{{ preg_replace('/\s+/', '', $site['phone'] ?? '') }}" class="hover:text-caramel">{{ $site['phone'] ?? '' }}</a>
                </address>
            </div>
            <nav class="text-sm" aria-label="Liens utiles">
                <p class="font-medium text-cream">Infos</p>
                <ul class="mt-4 space-y-2">
                    <li><a href="{{ route('content.pages.faq') }}" class="hover:text-caramel">FAQ</a></li>
                    <li><a href="{{ route('content.pages.contact') }}" class="hover:text-caramel">Contact</a></li>
                    <li><a href="{{ route('content.pages.legal-notice') }}" class="hover:text-caramel">Mentions légales & confidentialité</a></li>
                </ul>
            </nav>
        </div>
        <div class="border-t border-cream/10">
            <p class="mx-auto max-w-7xl px-4 py-6 text-xs text-cream/50 md:px-8">© {{ date('Y') }} Atelier Dorée · Projet portfolio — Laravel, Livewire, Reverb</p>
        </div>
    </footer>

    {{-- Toasts (cart feedback…): any `toast` event with { message, type, action } --}}
    <div x-data="{ toasts: [] }"
         @toast.window="const t = { id: Date.now(), ...$event.detail }; toasts.push(t); setTimeout(() => toasts = toasts.filter(x => x.id !== t.id), 4500)"
         class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end"
         role="status" aria-live="polite">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-transition.opacity.duration.300ms
                 class="pointer-events-auto flex max-w-sm items-center gap-4 rounded-2xl px-5 py-3 text-sm shadow-lg"
                 :class="toast.type === 'error' ? 'bg-ember text-cream' : 'bg-roast text-cream'">
                <span x-text="toast.message"></span>
                <a x-show="toast.action" :href="toast.action" class="shrink-0 font-medium text-caramel underline-offset-4 hover:underline">Voir le panier</a>
            </div>
        </template>
    </div>

    @livewireScripts
</body>
</html>
