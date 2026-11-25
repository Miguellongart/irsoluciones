<x-layouts::app>
    <section class="bg-brand-gradient relative isolate -mx-4 -mt-5 overflow-hidden px-5 pt-10 pb-12 text-white md:mx-0 md:mt-0 md:rounded-[2rem] md:px-12 md:py-16">
        <div class="brand-ring -top-28 -right-28 size-80 border-[32px] md:-top-32 md:-right-20 md:size-[26rem] md:border-[40px]"></div>
        <div class="relative grid items-center gap-10 lg:grid-cols-[1.15fr_1fr]">
            <div>
                <h1 class="font-display text-[2.6rem] leading-[1.02] font-extrabold tracking-tight text-balance md:text-6xl">Resolvemos lo que tu casa necesita.</h1>
                <p class="mt-4 max-w-lg text-[17px] text-white md:text-lg">Plomería, electricidad, gas, pintura, techos y mucho más. Contanos qué pasa y coordinamos un prestador para tu hogar, empresa o inmobiliaria.</p>

                <form action="{{ route('services') }}" method="get" class="mt-7 max-w-lg" role="search">
                    <label for="home-search" class="sr-only">¿Qué necesitás?</label>
                    <div class="relative">
                        <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted" />
                        <input id="home-search" name="q" type="search" enterkeyhint="search" placeholder="Ej.: canilla, gotera" class="field min-h-15 rounded-[1.25rem] pr-28 pl-12 text-[17px] shadow-2xl shadow-brand-deep/40">
                        <button type="submit" class="btn-primary absolute top-2 right-2 min-h-11 px-5 text-sm">Buscar</button>
                    </div>
                </form>

                <ul class="mt-4 flex flex-wrap gap-2" aria-label="Rubros frecuentes">
                    @foreach ($categories->take(4) as $category)
                        <li>
                            <a href="{{ route('services.category', $category) }}" class="inline-flex min-h-10 items-center rounded-full bg-white/12! px-4 text-sm font-medium text-white ring-1 ring-white/20 transition hover:bg-white/20!">
                                {{ \Illuminate\Support\Str::before($category->name, ',') }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Muestra cómo se ve el seguimiento: es la pantalla real de «Pedidos», con un número de ejemplo. --}}
            <figure class="relative hidden lg:block" aria-label="Ejemplo de seguimiento de un pedido">
                <div class="rotate-[1.5deg] rounded-[1.75rem] bg-white p-6 text-ink shadow-2xl shadow-brand-deep/40">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium text-muted">Tu solicitud</p>
                            <p class="font-display text-xl font-extrabold tracking-wide text-brand-deep tabular-nums">SOL-{{ now()->format('Y') }}-000001</p>
                        </div>
                        <span class="rounded-full bg-brand/10 px-3 py-1 text-xs font-semibold text-brand-deep">Cotizado</span>
                    </div>
                    <ol class="mt-6 space-y-4">
                        @foreach (['Nuevo' => 'done', 'Cotizado' => 'current', 'Confirmado' => 'next', 'Cerrado' => 'next'] as $state => $step)
                            <li class="flex items-center gap-3">
                                <span @class([
                                    'grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold',
                                    'bg-brand text-white' => $step === 'done',
                                    'bg-brand-gradient text-white ring-4 ring-brand/15' => $step === 'current',
                                    'border border-line text-muted' => $step === 'next',
                                ])>
                                    @if ($step === 'done') <x-heroicon-s-check class="size-4" /> @else {{ $loop->iteration }} @endif
                                </span>
                                <span @class(['text-[15px]', 'font-semibold text-ink' => $step !== 'next', 'text-muted' => $step === 'next'])>{{ $state }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
                <figcaption class="mt-4 text-center text-sm text-white/90">Seguís tu pedido con su número y tu teléfono.</figcaption>
            </figure>
        </div>
    </section>

    <section class="mt-12">
        <div class="flex items-end justify-between gap-3">
            <h2 class="section-title">Categorías</h2>
            <a href="{{ route('services') }}" class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-brand-deep hover:underline">
                Ver las {{ $categories->count() }} <x-heroicon-o-arrow-right class="size-4" />
            </a>
        </div>
        <ul class="mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-3xl border border-line bg-line sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($categories->take(12) as $category)
                <li class="bg-white">
                    <a href="{{ route('services.category', $category) }}" class="group flex h-full min-h-16 items-center gap-3 px-4 py-3 transition hover:bg-brand/5!">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                            <x-dynamic-component :component="'heroicon-o-'.($category->icon ?: 'wrench')" class="size-5" />
                        </span>
                        <span class="text-sm leading-snug font-semibold text-ink">{{ \Illuminate\Support\Str::before($category->name, ',') }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    <x-how-it-works class="mt-12" title="Cómo funciona" :steps="[
        ['Elegí los servicios', 'Podés sumar varios de distintas categorías en un mismo pedido.'],
        ['Contanos y mandá fotos', 'Con una descripción y fotos te damos un presupuesto más preciso.'],
        ['Coordinamos por WhatsApp', 'Te pasamos el presupuesto y, si lo aceptás, coordinamos la visita.'],
    ]" />

    <section class="mt-12">
        <h2 class="section-title">¿Sos empresa o inmobiliaria?</h2>
        <div class="mt-5 grid gap-3 sm:grid-cols-2">
            @foreach ([
                ['route' => 'business.companies', 'icon' => 'building-office-2', 'title' => 'Empresas y comercios', 'text' => 'Mantenimiento recurrente o trabajos puntuales.', 'tone' => 'bg-brand/8! text-brand', 'chip' => 'bg-brand! text-white'],
                ['route' => 'business.real-estate', 'icon' => 'key', 'title' => 'Inmobiliarias', 'text' => 'Puesta a punto de propiedades y arreglos entre inquilinos.', 'tone' => 'bg-brand-violet/8! text-brand-violet', 'chip' => 'bg-brand-violet! text-white'],
            ] as $segment)
                <a href="{{ route($segment['route']) }}" @class(['group flex min-h-40 flex-col justify-between gap-6 rounded-3xl p-6 transition hover:-translate-y-0.5', $segment['tone']])>
                    <x-dynamic-component :component="'heroicon-o-'.$segment['icon']" class="size-8" />
                    <span class="flex items-end justify-between gap-4">
                        <span>
                            <span class="block font-display text-xl font-extrabold text-ink">{{ $segment['title'] }}</span>
                            <span class="mt-1 block text-[15px] text-muted">{{ $segment['text'] }}</span>
                        </span>
                        <span @class(['grid size-11 shrink-0 place-items-center rounded-full transition group-hover:translate-x-1', $segment['chip']])>
                            <x-heroicon-o-arrow-right class="size-5" />
                        </span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <x-promise-list class="mt-12" title="Nuestro compromiso" :items="[
        ['icon' => 'shield-check', 'title' => 'Prestadores verificados', 'text' => 'Cada prestador pasa una ficha de 8 controles: identidad, CUIT, experiencia, referencias, matrículas y seguros.'],
        ['icon' => 'document-text', 'title' => 'Presupuesto antes de empezar', 'text' => 'Nadie empieza a trabajar sin que apruebes el presupuesto por escrito.'],
        ['icon' => 'clipboard-document-check', 'title' => 'Seguimiento de tu pedido', 'text' => 'Con tu número de solicitud consultás el estado cuando quieras.'],
        ['icon' => 'lifebuoy', 'title' => 'Un solo contacto', 'text' => 'Si algo sale mal, nos ocupamos nosotros de resolverlo con el prestador.'],
    ]" />

    <section class="mt-10 flex gap-4 rounded-3xl bg-amber-50 p-5 text-amber-950 ring-1 ring-amber-200/70 md:p-6">
        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-amber-100 text-amber-700">
            <x-heroicon-o-exclamation-triangle class="size-5" />
        </span>
        <div>
            <p class="font-display text-lg font-bold">¿Olor a gas, chispas o una pérdida grande de agua?</p>
            <p class="mt-1 text-[15px]">Primero ponete a salvo: cerrá la llave de paso o cortá la luz desde el tablero. <a href="{{ route('help') }}#emergencias" class="font-semibold underline">Qué hacer en una emergencia</a>.</p>
        </div>
    </section>

    <section class="bg-brand-gradient relative isolate mt-12 overflow-hidden rounded-[2rem] px-6 py-10 text-white md:flex md:items-center md:justify-between md:gap-10 md:px-12">
        <div class="brand-ring -right-20 -bottom-28 size-72 border-[28px]"></div>
        <div class="relative max-w-lg">
            <h2 class="section-title">¿No sabés qué servicio elegir?</h2>
            <p class="mt-2 text-white">Buscá con tus palabras o elegí «Otros y asesoramiento» y contanos qué pasa.</p>
        </div>
        <a href="{{ route('services') }}" class="btn-light relative mt-6 shrink-0 md:mt-0">
            Ver todos los servicios <x-heroicon-o-arrow-right class="size-4" />
        </a>
    </section>
</x-layouts::app>
