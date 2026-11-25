@php
    $coverage = config('irsoluciones.coverage');
    $description = $service->description
        ?: 'Pedí presupuesto de '.mb_strtolower($service->name).' ('.mb_strtolower($category->name).'). Coordinamos un prestador verificado'.($coverage ? ' en '.$coverage : '').'.';
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => $service->name,
        'serviceType' => $category->name,
        'description' => $description,
        'url' => route('services.show', [$category, $service]),
        'provider' => ['@type' => 'HomeAndConstructionBusiness', '@id' => \App\Support\StructuredData::organizationId(), 'name' => config('irsoluciones.name'), 'url' => route('home')],
        'availableChannel' => ['@type' => 'ServiceChannel', 'serviceUrl' => route('services.show', [$category, $service])],
    ];
    if ($coverage) {
        $jsonLd['areaServed'] = $coverage;
    }
    $faqs = \App\Support\Faq::forService($service, $category);
    $jsonLd = ['@context' => 'https://schema.org', '@graph' => [\Illuminate\Support\Arr::except($jsonLd, '@context'), \Illuminate\Support\Arr::except(\App\Support\StructuredData::faqPage($faqs), '@context')]];
@endphp
<x-layouts::app :title="$service->name.($coverage ? ' en '.$coverage : '')" :description="$description"
                :canonical="route('services.show', [$category, $service])" :json-ld="$jsonLd"
                :breadcrumbs="[
                    ['name' => 'Servicios', 'url' => route('services')],
                    ['name' => $category->name, 'url' => route('services.category', $category)],
                    ['name' => $service->name, 'url' => route('services.show', [$category, $service])],
                ]">
    <div class="mx-auto max-w-xl space-y-4">
        <nav aria-label="Ruta" class="flex flex-wrap items-center gap-1 text-sm text-muted">
            <a href="{{ route('services') }}" class="hover:text-brand">Servicios</a>
            <x-heroicon-o-chevron-right class="size-3.5" />
            <a href="{{ route('services.category', $category) }}" class="hover:text-brand">{{ $category->name }}</a>
        </nav>

        <section class="card overflow-hidden">
            <div class="bg-brand-gradient relative isolate flex items-start gap-4 overflow-hidden p-5 pt-6 pb-7 text-white">
                <div class="brand-ring -top-20 -right-20 size-56 border-[24px]"></div>
                <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-white/15">
                    <x-dynamic-component :component="'heroicon-o-'.($category->icon ?: 'wrench')" class="size-7" />
                </span>
                <div>
                    <h1 class="page-title">{{ $service->name }}</h1>
                    <p class="mt-1 text-sm text-white/90">{{ $category->name }}</p>
                </div>
            </div>
            <div class="space-y-4 p-5">
                <p class="text-[15px] text-ink/85">{{ $description }}</p>

                @unless ($service->is_active)
                    <p class="rounded-2xl bg-slate-100 p-3 text-sm text-slate-700">Este servicio está <strong>sujeto a disponibilidad</strong>. Podés pedirlo y te confirmamos si lo podemos realizar en tu zona.</p>
                @endunless

                @if ($service->risk_warning ?: $category->risk_warning)
                    <div class="flex gap-3 rounded-2xl bg-amber-50 p-3 text-sm text-amber-900" role="note">
                        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0" />
                        <p>{{ $service->risk_warning ?: $category->risk_warning }}</p>
                    </div>
                @endif

                <form method="post" action="{{ route('services.select', $service) }}" class="grid gap-2 sm:grid-cols-2">
                    @csrf
                    <button type="submit" name="then" value="request" class="btn-primary">
                        {{ $isSelected ? 'Continuar con el pedido' : 'Solicitar este servicio' }}
                    </button>
                    <button type="submit" name="then" value="browse" class="btn-secondary">
                        <x-heroicon-o-plus class="size-4" /> Sumar otro servicio
                    </button>
                </form>
            </div>
        </section>

        <section class="card p-5">
            <h2 class="font-display text-base font-bold">Cómo funciona</h2>
            <ol class="mt-3 space-y-2 text-sm text-ink/85">
                <li><strong>1.</strong> Contanos qué necesitás y, si podés, mandá fotos.</li>
                <li><strong>2.</strong> Te enviamos un presupuesto por WhatsApp.</li>
                <li><strong>3.</strong> Si lo aceptás, coordinamos la visita con un prestador verificado.</li>
            </ol>
        </section>

        <section class="card divide-y divide-line">
            <h2 class="p-5 pb-3 font-display text-base font-bold">Preguntas frecuentes sobre {{ mb_strtolower($service->name) }}</h2>
            @foreach ($faqs as [$question, $answer])
                <details class="group" @if ($loop->first) open @endif>
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-5 py-3 text-[15px] font-semibold">
                        {{ $question }}
                        <x-heroicon-o-chevron-down class="size-5 shrink-0 text-muted transition group-open:rotate-180" />
                    </summary>
                    <p class="px-5 pb-4 text-sm text-ink/80">{{ $answer }}</p>
                </details>
            @endforeach
        </section>

        @if ($related->isNotEmpty())
            <section class="card p-5">
                <h2 class="font-display text-base font-bold">Otros servicios de {{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::before($category->name, ',')) }}</h2>
                <ul class="mt-2 divide-y divide-line">
                    @foreach ($related as $item)
                        <li>
                            <a href="{{ route('services.show', [$category, $item]) }}" class="flex min-h-12 items-center justify-between gap-3 text-[15px] hover:text-brand">
                                {{ $item->name }} <x-heroicon-o-chevron-right class="size-4 shrink-0 text-muted" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('services.category', $category) }}" class="mt-2 inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-brand">Ver todos <x-heroicon-o-arrow-right class="size-4" /></a>
            </section>
        @endif
    </div>
</x-layouts::app>
