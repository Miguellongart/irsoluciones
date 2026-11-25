@php
    $isRealEstate = $segment === 'inmobiliaria';
    $content = $isRealEstate ? [
        'title' => 'Servicios para inmobiliarias',
        'eyebrow' => 'Para inmobiliarias y administraciones',
        'headline' => 'Tus propiedades, listas para alquilar o vender.',
        'lead' => 'Arreglos entre inquilinos, puesta a punto para la entrega y reparaciones durante el contrato. Un solo contacto para todos los rubros.',
        'benefits' => [
            ['icon' => 'key', 'title' => 'Puesta a punto entre inquilinos', 'text' => 'Pintura, plomería, electricidad, cerrajería y limpieza coordinadas en un mismo pedido.'],
            ['icon' => 'user-group', 'title' => 'Un solo contacto', 'text' => 'Nos pasás el pedido y coordinamos al prestador de cada rubro.'],
            ['icon' => 'shield-check', 'title' => 'Prestadores verificados', 'text' => 'Cada prestador pasa una ficha de 8 controles: identidad, CUIT, experiencia, referencias, matrículas y seguros.'],
            ['icon' => 'clipboard-document-check', 'title' => 'Seguimiento por propiedad', 'text' => 'Cada pedido tiene su número para que sepas en qué estado está.'],
        ],
    ] : [
        'title' => 'Mantenimiento para empresas',
        'eyebrow' => 'Para empresas, comercios y oficinas',
        'headline' => 'El mantenimiento de tu empresa, con un solo contacto.',
        'lead' => 'Trabajos puntuales o mantenimiento recurrente para oficinas, locales y sucursales: electricidad, plomería, climatización, pintura y más.',
        'benefits' => [
            ['icon' => 'calendar-days', 'title' => 'Mantenimiento programado', 'text' => 'Armamos un plan de revisiones periódicas para evitar urgencias.'],
            ['icon' => 'user-group', 'title' => 'Un solo proveedor, todos los rubros', 'text' => 'Dejás de buscar un técnico distinto para cada problema.'],
            ['icon' => 'shield-check', 'title' => 'Prestadores verificados', 'text' => 'Cada prestador pasa una ficha de 8 controles: identidad, CUIT, experiencia, referencias, matrículas y seguros.'],
            ['icon' => 'clipboard-document-check', 'title' => 'Seguimiento de cada pedido', 'text' => 'Cada trabajo tiene su número y su estado: nuevo, cotizado, confirmado y cerrado.'],
        ],
    ];
@endphp
<x-layouts::app :title="$content['title']" :description="$content['lead']" :canonical="route($isRealEstate ? 'business.real-estate' : 'business.companies')">
    <section class="bg-brand-gradient relative isolate -mx-4 -mt-5 overflow-hidden px-5 pt-10 pb-12 text-white md:mx-0 md:mt-0 md:rounded-[2rem] md:px-12 md:py-16">
        <div class="brand-ring -top-28 -right-28 size-80 border-[32px] md:-top-32 md:-right-20 md:size-[26rem] md:border-[40px]"></div>
        <div class="relative max-w-2xl">
            <h1 class="font-display text-[2.4rem] leading-[1.04] font-extrabold tracking-tight text-balance md:text-6xl">{{ $content['headline'] }}</h1>
            <p class="mt-4 max-w-xl text-[17px] text-white md:text-lg">{{ $content['lead'] }}</p>
            <a href="#propuesta" class="btn-light mt-7">Pedir una propuesta <x-heroicon-o-arrow-down class="size-4" /></a>
        </div>
    </section>

    <x-promise-list class="mt-10" :title="$content['eyebrow']" :items="$content['benefits']" />

    <x-how-it-works class="mt-12" title="Cómo trabajamos" :steps="[
        ['Nos contás qué necesitan', 'Cantidad de '.($isRealEstate ? 'propiedades' : 'locales').', zonas y rubros.'],
        ['Te enviamos una propuesta', 'Por trabajo puntual o como plan de mantenimiento.'],
        ['Coordinamos todo', 'Asignamos prestadores verificados y seguís cada pedido con su número.'],
    ]" />

    <section id="propuesta" class="mx-auto mt-12 max-w-2xl scroll-mt-20">
        <livewire:business-form :segment="$segment" />
    </section>

    <p class="mt-6 text-center text-sm text-muted">
        ¿Es para tu casa? <a href="{{ route('services') }}" class="font-semibold text-brand">Pedí un servicio para el hogar</a>
    </p>
</x-layouts::app>
