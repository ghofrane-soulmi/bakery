<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}Atelier Dorée — Boulangerie-pâtisserie</title>
    <meta name="description" content="{{ $description ?? 'Atelier Dorée, boulangerie-pâtisserie artisanale : suivez en direct ce qui sort du four et réservez en click and collect.' }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500&family=Inter:wght@400;500&display=swap&subset=latin" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-cream">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-roast focus:px-4 focus:py-2 focus:text-cream">
        Aller au contenu
    </a>

    <header class="sticky top-0 z-40 border-b border-roast/10 bg-cream/90 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-4 py-4 md:px-8">
            <a href="{{ url('/') }}" class="font-serif text-2xl text-roast">Atelier <span class="text-caramel">Dorée</span></a>

            <nav aria-label="Navigation principale" class="hidden items-center gap-8 text-sm md:flex">
                <a href="{{ url('/#four') }}" class="hover:text-caramel-dark">En direct</a>
                <a href="{{ url('/menu') }}" class="hover:text-caramel-dark">La carte</a>
                <a href="{{ url('/custom-cake') }}" class="hover:text-caramel-dark">Gâteau sur mesure</a>
                <a href="{{ url('/about') }}" class="hover:text-caramel-dark">Notre histoire</a>
            </nav>

            <livewire:oven.live-badge />
        </div>
    </header>

    <main id="contenu">
        {{ $slot }}
    </main>

    <footer class="border-t border-roast/10 bg-flour">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-10 text-sm text-roast-soft md:flex-row md:justify-between md:px-8">
            <p>© {{ date('Y') }} Atelier Dorée — Boulangerie-pâtisserie artisanale</p>
            <p>Projet portfolio · Laravel, Livewire, Reverb</p>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
