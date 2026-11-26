@php
    $whatsapp = config('irsoluciones.whatsapp');
    $email = config('irsoluciones.email');
    $faqs = \App\Support\Faq::general();
@endphp
<x-layouts::app title="Ayuda y preguntas frecuentes" description="Cómo pedir un servicio, quién hace el trabajo, cómo seguir tu pedido y qué hacer en una emergencia." :json-ld="\App\Support\StructuredData::faqPage($faqs)">
    <div class="mx-auto max-w-xl space-y-4">
        <div>
            <h1 class="page-title">Ayuda</h1>
            <p class="text-sm text-muted">Respuestas rápidas y cómo comunicarte con nosotros.</p>
        </div>

        <section class="card space-y-3 p-4">
            <h2 class="font-display text-base font-bold">Contacto</h2>
            @if ($whatsapp)
                <a href="{{ \App\Support\WhatsApp::link($whatsapp, (string) config('irsoluciones.whatsapp_message')) }}" target="_blank" rel="noopener" class="btn-whatsapp w-full">
                    <x-brand-icon name="whatsapp" class="size-5" /> Escribinos por WhatsApp
                </a>
            @endif
            @if ($email)
                <a href="mailto:{{ $email }}" class="btn-secondary w-full">
                    <x-heroicon-o-envelope class="size-5" /> {{ $email }}
                </a>
            @endif
            @if (! $whatsapp && ! $email)
                <p class="text-sm text-muted">La forma más rápida de contactarnos es enviando una solicitud: te respondemos al teléfono que nos dejes.</p>
                <a href="{{ route('services') }}" class="btn-primary w-full">Hacer una solicitud</a>
            @endif
            @if (config('irsoluciones.hours'))
                <p class="text-sm text-muted"><strong class="text-ink">Horario de atención:</strong> {{ config('irsoluciones.hours') }}</p>
            @endif
            @if (config('irsoluciones.coverage'))
                <p class="text-sm text-muted"><strong class="text-ink">Zonas de cobertura:</strong> {{ config('irsoluciones.coverage') }}</p>
            @endif
            @if (config('irsoluciones.socials'))
                <div class="border-t border-line pt-3">
                    <p class="text-sm font-semibold text-ink">Seguinos</p>
                    <x-social-links tone="brand" class="mt-2" />
                </div>
            @endif
        </section>

        <section id="emergencias" class="scroll-mt-20 rounded-3xl bg-amber-50 p-4 text-amber-950">
            <h2 class="flex items-center gap-2 font-display text-base font-bold"><x-heroicon-o-exclamation-triangle class="size-5" /> En una emergencia</h2>
            <ul class="mt-3 space-y-3 text-sm">
                <li><strong>Olor a gas:</strong> no prendas ni apagues luces ni artefactos, cerrá la llave de paso, abrí puertas y ventanas y salí. Llamá a la línea de emergencias de tu distribuidora de gas.</li>
                <li><strong>Chispas, humo u olor a quemado en la instalación eléctrica:</strong> cortá la luz desde el tablero y no toques cables. Si hay fuego, llamá a Bomberos (100).</li>
                <li><strong>Pérdida grande de agua:</strong> cerrá la llave de paso general y, si el agua llega a enchufes o artefactos, cortá la luz.</li>
                <li><strong>Riesgo para personas:</strong> llamá al 911.</li>
            </ul>
            <p class="mt-3 text-xs">IR Soluciones coordina servicios pero no es un servicio de emergencias.</p>
        </section>

        <section class="card divide-y divide-line">
            <h2 class="p-4 font-display text-base font-bold">Preguntas frecuentes</h2>
            @foreach ($faqs as [$question, $answer])
                <details class="group">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-[15px] font-semibold">
                        {{ $question }}
                        <x-heroicon-o-chevron-down class="size-5 shrink-0 text-muted transition group-open:rotate-180" />
                    </summary>
                    <p class="px-4 pb-4 text-sm text-muted">{{ $answer }}</p>
                </details>
            @endforeach
        </section>
    </div>
</x-layouts::app>
