{{-- Botón flotante de WhatsApp. Número, mensaje y visibilidad se editan en «Configuración → Datos del negocio».
     Se oculta mientras el cliente arma el pedido (ahí la barra inferior tiene su propio botón) y en el presupuesto imprimible. --}}
@php
    $link = config('irsoluciones.whatsapp_button') ? \App\Support\WhatsApp::link(config('irsoluciones.whatsapp'), (string) config('irsoluciones.whatsapp_message')) : null;
    $hidden = request()->routeIs('services', 'services.category', 'request.*', 'orders.quote');
@endphp
@if ($link && ! $hidden)
    <a href="{{ $link }}" target="_blank" rel="noopener"
       class="group fixed right-4 bottom-[calc(5rem+env(safe-area-inset-bottom))] z-40 flex size-14 items-center justify-center gap-2 rounded-full bg-[#25d366]! text-white shadow-xl shadow-emerald-900/25 ring-4 ring-white transition hover:scale-105 focus-visible:scale-105 md:right-6 md:bottom-6 md:size-auto md:min-h-14 md:px-5 print:hidden">
        <x-brand-icon name="whatsapp" class="size-7 md:size-6" />
        <span class="sr-only font-semibold md:not-sr-only">Escribinos</span>
    </a>
@endif
