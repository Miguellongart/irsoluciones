@props(['title' => null, 'description' => null, 'canonical' => null, 'breadcrumbs' => null, 'jsonLd' => null, 'noindex' => false])
@php
    $nav = [
        ['route' => 'home', 'label' => 'Inicio', 'icon' => 'home'],
        ['route' => 'services', 'label' => 'Servicios', 'icon' => 'squares-2x2'],
        ['route' => 'orders', 'label' => 'Pedidos', 'icon' => 'clipboard-document-list'],
        ['route' => 'help', 'label' => 'Ayuda', 'icon' => 'chat-bubble-oval-left'],
        ['route' => 'profile', 'label' => 'Perfil', 'icon' => 'user'],
    ];
    $pageTitle = ($title ? $title.' · ' : '').config('irsoluciones.name');
    $pageDescription = $description ?? 'Pedí servicios para tu hogar, empresa o inmobiliaria: plomería, electricidad, gas, pintura, techos y mucho más. Coordinamos prestadores verificados.';
    $canonicalUrl = $canonical ?? url()->current();
    $structuredData = array_values(array_filter([
        request()->routeIs('home') ? [
            '@context' => 'https://schema.org',
            '@graph' => [
                \App\Support\StructuredData::organization(),
                [
                    '@type' => 'WebSite',
                    '@id' => \App\Support\StructuredData::websiteId(),
                    'name' => config('irsoluciones.name'),
                    'url' => route('home'),
                    'inLanguage' => 'es-AR',
                    'publisher' => ['@id' => \App\Support\StructuredData::organizationId()],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('services').'?q={search_term_string}'],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ] : null,
        $breadcrumbs ? [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($breadcrumbs)->values()->map(fn ($crumb, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb['name'], 'item' => $crumb['url'],
            ])->all(),
        ] : null,
        $jsonLd,
    ]));
    $isActive = fn (string $route): bool => request()->routeIs($route, $route.'.*') || ($route === 'services' && request()->routeIs('request.*'));
@endphp
<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0a2e8a">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @else
        <link rel="canonical" href="{{ $canonicalUrl }}">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:locale" content="es_AR">
    <meta property="og:site_name" content="{{ config('irsoluciones.name') }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ asset('brand/og-image.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ config('irsoluciones.name') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <link rel="alternate" type="text/markdown" href="{{ route('llms') }}" title="Resumen para asistentes de IA">
    @foreach ($structuredData as $data)
        <script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach
    <link rel="icon" type="image/png" href="{{ asset('brand/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/fonts/poppins-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/fonts/montserrat-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <x-analytics />
</head>
<body class="min-h-dvh">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-2">Saltar al contenido</a>

    <header class="sticky top-0 z-30 border-b border-line/70 bg-white/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-4 px-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2" aria-label="{{ config('irsoluciones.name') }}, inicio">
                <picture>
                    <source srcset="{{ asset('brand/isotipo-sm.webp') }}" type="image/webp">
                    <img src="{{ asset('brand/isotipo-sm.png') }}" alt="" width="54" height="36" class="h-9 w-auto" fetchpriority="high">
                </picture>
                <span class="font-display text-lg font-extrabold tracking-tight text-brand-deep">IR SOLUCIONES</span>
            </a>
            <nav class="hidden items-center gap-1 md:flex" aria-label="Principal">
                @foreach ($nav as $item)
                    <a href="{{ route($item['route']) }}" @class([
                        'rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand/10 text-brand-deep' => $isActive($item['route']),
                        'text-muted hover:text-ink' => ! $isActive($item['route']),
                    ]) @if ($isActive($item['route'])) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>
            <a href="{{ route('services') }}" class="btn-primary hidden min-h-10 px-4 text-sm md:inline-flex">Pedir un servicio</a>
        </div>
    </header>

    <main id="contenido" class="mx-auto max-w-5xl px-4 pt-5 pb-12 md:pb-16">
        @if (session('status'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition
                 class="mb-4 flex items-center gap-3 rounded-2xl bg-emerald-50 p-3 text-sm text-emerald-900" role="status">
                <x-heroicon-s-check-circle class="size-5 shrink-0" />
                <p class="flex-1">{{ session('status') }}</p>
                <a href="{{ route('request.create') }}" class="shrink-0 font-semibold underline">Ir al pedido</a>
            </div>
        @endif
        {{ $slot }}
    </main>

    {{-- Pie visible también en el celular: enlaza todas las categorías (rastreo y navegación). --}}
    <footer class="mx-auto max-w-5xl border-t border-line px-4 pt-10 pb-40 text-sm text-muted md:pb-10">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-6">
            <p class="flex flex-col font-display text-[1.9rem] leading-[1.1] font-extrabold tracking-tight text-brand-deep md:flex-row md:gap-3 md:text-4xl" aria-label="{{ config('irsoluciones.tagline') }}">
                @foreach (array_map('trim', explode('·', config('irsoluciones.tagline'))) as $word)
                    <span class="whitespace-nowrap" aria-hidden="true">@unless ($loop->first)<span class="hidden text-brand-violet md:inline">·</span> @endunless{{ $word }}</span>
                @endforeach
            </p>
            <a href="{{ route('services') }}" class="btn-primary">Pedir un servicio <x-heroicon-o-arrow-right class="size-4" /></a>
        </div>
        <nav aria-label="Categorías de servicios">
            <h2 class="font-display text-sm font-bold text-ink">Servicios</h2>
            <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 sm:grid-cols-3 lg:grid-cols-4">
                @foreach (\App\Models\Category::active()->ordered()->get(['id', 'name', 'slug']) as $footerCategory)
                    <li><a href="{{ route('services.category', $footerCategory) }}" class="hover:text-ink">{{ \Illuminate\Support\Str::before($footerCategory->name, ',') }}</a></li>
                @endforeach
            </ul>
        </nav>
        <x-social-links class="mt-8" />
        <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-6">
            <p>© {{ date('Y') }} {{ config('irsoluciones.name') }}</p>
            <div class="flex flex-wrap gap-x-4 gap-y-2">
                <a href="{{ route('business.companies') }}" class="hover:text-ink">Empresas</a>
                <a href="{{ route('business.real-estate') }}" class="hover:text-ink">Inmobiliarias</a>
                <a href="{{ route('help') }}" class="hover:text-ink">Ayuda</a>
                <a href="{{ route('legal.privacy') }}" class="hover:text-ink">Privacidad</a>
                <a href="{{ route('legal.terms') }}" class="hover:text-ink">Términos</a>
            </div>
        </div>
    </footer>

    <x-whatsapp-float />

    {{-- Barra de navegación inferior (celular) --}}
    <nav class="pb-safe fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 backdrop-blur md:hidden" aria-label="Principal">
        <ul class="mx-auto grid max-w-md grid-cols-5">
            @foreach ($nav as $item)
                <li>
                    <a href="{{ route($item['route']) }}" @class([
                        'flex h-16 flex-col items-center justify-center gap-1 text-[11px] font-medium transition',
                        'text-brand-deep' => $isActive($item['route']),
                        'text-muted' => ! $isActive($item['route']),
                    ]) @if ($isActive($item['route'])) aria-current="page" @endif>
                        <x-dynamic-component :component="'heroicon-'.($isActive($item['route']) ? 's' : 'o').'-'.$item['icon']" class="size-6" />
                        <span @class(['font-semibold' => $isActive($item['route'])])>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Precarga la página siguiente al apoyar el dedo o pasar el mouse por un enlace (Chrome/Edge). --}}
    <script type="speculationrules">
        {"prefetch": [{"where": {"and": [{"href_matches": "/*"}, {"not": {"href_matches": "/admin*"}}, {"not": {"href_matches": "/livewire*"}}, {"not": {"href_matches": "/pedidos/*"}}]}, "eagerness": "moderate"}]}
    </script>
    @livewireScripts
</body>
</html>
