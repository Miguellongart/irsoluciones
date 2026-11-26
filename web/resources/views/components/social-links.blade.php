@props(['tone' => 'muted'])
{{-- Perfiles cargados en «Configuración → Datos del negocio». Si no hay ninguno, no se muestra nada. --}}
@php($socials = config('irsoluciones.socials', []))
@if ($socials)
    <ul {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }} aria-label="Redes sociales">
        @foreach ($socials as $network => $url)
            <li>
                <a href="{{ $url }}" target="_blank" rel="noopener me" @class([
                    'grid size-11 place-items-center rounded-full transition',
                    'bg-white! text-brand-deep ring-1 ring-line hover:text-brand hover:ring-brand/40' => $tone === 'muted',
                    'bg-brand/10! text-brand-deep hover:bg-brand! hover:text-white' => $tone === 'brand',
                ])>
                    <x-brand-icon :name="$network" />
                    <span class="sr-only">{{ \App\Support\BusinessInfo::SOCIAL_NETWORKS[$network] ?? $network }}</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
