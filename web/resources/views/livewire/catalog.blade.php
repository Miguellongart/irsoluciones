<div x-data="{ all: @js($startOpen) }" class="space-y-4">
    @if ($category)
        <section class="card overflow-hidden">
            <div class="bg-brand-gradient relative isolate flex items-start gap-4 overflow-hidden px-5 pt-6 pb-7 text-white md:px-8 md:pt-8 md:pb-9">
                <div class="brand-ring -top-20 -right-20 size-56 border-[24px]"></div>
                <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-white/15">
                    <x-dynamic-component :component="'heroicon-o-'.($category->icon ?: 'wrench')" class="size-7" />
                </span>
                <div class="min-w-0">
                    <nav aria-label="Ruta" class="text-xs text-white/75">
                        <a href="{{ route('services') }}" wire:navigate class="underline-offset-2 hover:underline">Servicios</a> ›
                    </nav>
                    <h1 class="page-title">{{ $category->name }}</h1>
                    <p class="mt-1 text-sm text-white/90">Elegí uno o varios trabajos y pedí presupuesto.</p>
                </div>
            </div>
            @if ($intro)
                <p class="border-b border-line px-5 py-4 text-[15px] text-ink/85">{{ $intro }}</p>
            @endif
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                <a href="{{ route('services') }}" wire:navigate class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-brand">
                    <x-heroicon-o-squares-2x2 class="size-4" /> Ver las {{ $totalCategories }} categorías
                </a>
                <a href="{{ route('services', ['q' => '']) }}" wire:navigate class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-muted">
                    <x-heroicon-o-magnifying-glass class="size-4" /> Buscar otro servicio
                </a>
            </div>
        </section>
    @else
        <section class="card overflow-hidden">
            <div class="bg-brand-gradient relative isolate overflow-hidden px-5 pt-6 pb-8 text-white md:px-8 md:pt-8 md:pb-10">
                <div class="brand-ring -top-20 -right-20 size-56 border-[24px]"></div>
                <h1 class="page-title">¿Qué necesitás resolver?</h1>
                <p class="mt-1 text-sm text-white/90">{{ $totalCategories }} categorías · elegí uno o varios servicios</p>
            </div>

            <div class="-mt-3 px-4 pb-4">
                <label for="buscar" class="sr-only">Buscar un servicio</label>
                <div class="relative">
                    <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted" />
                    <input id="buscar" type="search" wire:model.live.debounce.300ms="search" autocomplete="off" enterkeyhint="search"
                           placeholder="Ej.: canilla, gotera, enchufe, pintor…"
                           class="field rounded-2xl pl-12 shadow-lg shadow-brand-deep/5">
                    <div wire:loading.delay wire:target="search" class="absolute top-1/2 right-4 -translate-y-1/2">
                        <span class="block size-5 animate-spin rounded-full border-2 border-brand/30 border-t-brand" role="status" aria-label="Buscando"></span>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between gap-3">
                    <p class="text-sm text-muted" aria-live="polite">
                        @if ($isSearching)
                            {{ $matchCount }} {{ $matchCount === 1 ? 'coincidencia' : 'coincidencias' }}
                            <button type="button" wire:click="clearSearch" class="ml-1 font-semibold text-brand underline-offset-2 hover:underline">Limpiar</button>
                        @else
                            {{ $totalServices }} servicios disponibles
                        @endif
                    </p>
                    <button type="button" @click="all = ! all" class="inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-xl border border-line bg-white px-3 text-sm font-semibold whitespace-nowrap text-brand-deep">
                        <span x-text="all ? 'Plegar todas' : 'Desplegar todas'">Desplegar todas</span>
                        <x-heroicon-o-chevron-double-down class="size-4 transition" ::class="all && 'rotate-180'" />
                    </button>
                </div>
            </div>
        </section>
    @endif

    <div class="space-y-3" wire:loading.class="opacity-60" wire:target="search">
        @forelse ($categories as $cat)
            @php
                $services = $servicesByCategory->get($cat->id, collect());
                $consulting = in_array($cat->id, $selectedCategories, true);
            @endphp
            <section wire:key="cat-{{ $cat->id }}-{{ $startOpen ? 'o' : 'c' }}"
                     x-data="{ open: @js($startOpen) }"
                     x-init="$watch('all', value => open = value)"
                     class="card overflow-hidden">
                <h2 @class(['sr-only' => $category])>
                    <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="cat-panel-{{ $cat->id }}"
                            class="flex w-full items-center gap-4 px-4 py-4 text-left">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand/10 text-brand">
                            <x-dynamic-component :component="'heroicon-o-'.($cat->icon ?: 'wrench')" class="size-6" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-base leading-snug font-bold text-ink">{{ $cat->name }}</span>
                            <span class="block text-sm text-muted">
                                @if ($services->isEmpty())
                                    Consulta general del rubro
                                @else
                                    {{ $services->count() }} {{ $services->count() === 1 ? 'servicio' : 'servicios' }}
                                @endif
                            </span>
                        </span>
                        <x-heroicon-o-chevron-down class="size-5 shrink-0 text-muted transition" ::class="open && 'rotate-180'" />
                    </button>
                </h2>

                <div id="cat-panel-{{ $cat->id }}" x-show="open" x-collapse @unless ($startOpen) x-cloak @endunless @class(['border-t border-line' => ! $category])>
                    @if ($cat->risk_warning)
                        <div class="mx-4 mt-4 flex gap-3 rounded-2xl bg-amber-50 p-3 text-sm text-amber-900" role="note">
                            <x-heroicon-o-exclamation-triangle class="size-5 shrink-0" />
                            <p>{{ $cat->risk_warning }}</p>
                        </div>
                    @endif

                    <ul class="divide-y divide-line">
                        @foreach ($services as $service)
                            <li wire:key="srv-{{ $service->id }}" class="flex items-center has-[:checked]:bg-brand/5">
                                <label class="flex min-h-14 min-w-0 flex-1 cursor-pointer items-center gap-3 py-3 pl-4">
                                    <input type="checkbox" value="{{ $service->id }}" wire:model.live="selected"
                                           class="size-5 shrink-0 rounded-md border-line accent-brand focus:ring-brand/30">
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[15px] leading-snug">{{ $service->name }}</span>
                                        @if ($service->description)
                                            <span class="mt-0.5 line-clamp-1 block text-xs text-muted">{{ $service->description }}</span>
                                        @endif
                                    </span>
                                    @unless ($service->is_active)
                                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">A consultar</span>
                                    @endunless
                                </label>
                                <a href="{{ route('services.show', [$cat, $service]) }}" wire:navigate class="grid size-12 shrink-0 place-items-center text-muted hover:text-brand" aria-label="Más información sobre {{ $service->name }}">
                                    <x-heroicon-o-information-circle class="size-5" />
                                </a>
                            </li>
                        @endforeach

                        {{-- Consulta general del rubro: nunca un callejón sin salida --}}
                        <li wire:key="consulta-{{ $cat->id }}" @class(['bg-brand/5' => $consulting])>
                            <button type="button" wire:click="toggleCategory({{ $cat->id }})" aria-pressed="{{ $consulting ? 'true' : 'false' }}"
                                    class="flex min-h-14 w-full items-center gap-3 px-4 py-3 text-left">
                                <span @class([
                                    'grid size-5 shrink-0 place-items-center rounded-md border',
                                    'border-brand bg-brand text-white' => $consulting,
                                    'border-slate-400 bg-white' => ! $consulting,
                                ])>
                                    @if ($consulting) <x-heroicon-s-check class="size-3.5" /> @endif
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[15px] leading-snug font-medium">
                                        {{ $services->isEmpty() ? 'Consultar por un trabajo de este rubro' : 'Otro trabajo / no encuentro mi servicio' }}
                                    </span>
                                    <span class="block text-xs text-muted">
                                        {{ $services->isEmpty() ? 'Estamos sumando el detalle de este rubro: contanos qué necesitás y te respondemos.' : 'Describilo en el formulario y lo evaluamos.' }}
                                    </span>
                                </span>
                            </button>
                        </li>
                    </ul>

                    @unless ($category)
                        <a href="{{ route('services.category', $cat) }}" wire:navigate class="flex min-h-12 items-center justify-center gap-1 border-t border-line text-sm font-semibold text-brand">
                            Ver todo sobre {{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::before($cat->name, ',')) }} <x-heroicon-o-arrow-right class="size-4" />
                        </a>
                    @endunless
                </div>
            </section>
        @empty
            <div class="card p-6 text-center">
                <x-heroicon-o-magnifying-glass class="mx-auto size-10 text-muted/50" />
                <p class="mt-3 font-semibold">No encontramos «{{ $search }}»</p>
                <p class="mt-1 text-sm text-muted">Probá con otra palabra o elegí la categoría más cercana y marcá «Otro trabajo».</p>
                <button type="button" wire:click="clearSearch" class="btn-secondary mt-4">Ver todas las categorías</button>
            </div>
        @endforelse
    </div>

    @if ($selectedCount > 0)
        <div class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-30 px-4 pb-3 md:bottom-4">
            <div class="mx-auto flex max-w-md items-center gap-3 rounded-3xl bg-ink p-3 pl-5 text-white shadow-2xl">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold">{{ $selectedCount }} {{ $selectedCount === 1 ? 'elegido' : 'elegidos' }}</p>
                    <button type="button" wire:click="clearSelection" class="text-xs text-white/70 underline-offset-2 hover:underline">Quitar todos</button>
                </div>
                <a href="{{ route('request.create') }}" wire:navigate class="btn-primary min-h-11 shrink-0 px-4">
                    Continuar <x-heroicon-o-arrow-right class="size-4" />
                </a>
            </div>
        </div>
    @endif
</div>
