@php
    use App\Enums\RequestStatus;
    $steps = [RequestStatus::Nuevo, RequestStatus::Cotizado, RequestStatus::Confirmado, RequestStatus::Cerrado];
    $currentIndex = array_search($order->status, $steps, true);
    $isCancelled = $order->status === RequestStatus::Cancelado;
    $firstName = \Illuminate\Support\Str::before($order->contact_name, ' ');
@endphp
<x-layouts::app title="Solicitud {{ $order->code }}" :noindex="true">
    <div class="mx-auto max-w-xl space-y-4"
         x-data
         x-init="try {
            const list = JSON.parse(localStorage.getItem('irs.orders') || '[]').filter(o => o.token !== @js($order->public_token));
            list.unshift({ token: @js($order->public_token), code: @js($order->code), summary: @js($order->summary()) });
            localStorage.setItem('irs.orders', JSON.stringify(list.slice(0, 20)));
         } catch (e) {}">

        @if ($isNew)
            <script>
                (function () {
                    const key = 'irs.lead.' + @js($order->public_token);
                    try { if (sessionStorage.getItem(key)) { return; } sessionStorage.setItem(key, '1'); } catch (e) {}
                    window.irsTrack?.('lead', { segment: @js($order->segment->value), urgency: @js($order->urgency->value) });
                })();
            </script>
            <section class="bg-brand-gradient rounded-3xl p-6 text-center text-white">
                <x-heroicon-s-check-circle class="mx-auto size-14 text-brand-cyan" />
                <h1 class="mt-2 text-2xl font-extrabold">¡Recibimos tu solicitud, {{ $firstName }}!</h1>
                <p class="mt-1 text-white/85">Te vamos a contactar por WhatsApp o teléfono para coordinar.</p>
                <div class="mt-5 rounded-2xl bg-white/10 p-4">
                    <p class="text-xs tracking-wider text-white/70 uppercase">Tu número de solicitud</p>
                    <p class="mt-1 font-display text-2xl font-extrabold tracking-wide">{{ $order->code }}</p>
                    <p class="mt-1 text-xs text-white/70">Guardalo para consultar el estado. También queda en «Pedidos» en este celular.</p>
                </div>
            </section>
        @else
            <div>
                <a href="{{ route('orders') }}" class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-brand">
                    <x-heroicon-o-arrow-left class="size-4" /> Mis pedidos
                </a>
                <h1 class="page-title mt-1">Solicitud {{ $order->code }}</h1>
                <p class="text-sm text-muted">Enviada el {{ $order->created_at->format('d/m/Y') }}</p>
            </div>
        @endif

        <section class="card p-4">
            <h2 class="font-display text-base font-bold">Estado</h2>
            @if ($isCancelled)
                <p class="mt-3 rounded-2xl bg-slate-100 p-3 text-sm">{{ $order->status->clientMessage() }}</p>
            @else
                <ol class="mt-4 space-y-0">
                    @foreach ($steps as $index => $step)
                        @php($done = $index <= $currentIndex)
                        <li class="relative flex gap-3 pb-5 last:pb-0">
                            @unless ($loop->last)
                                <span @class(['absolute top-8 left-[15px] h-[calc(100%-2rem)] w-0.5', 'bg-brand' => $index < $currentIndex, 'bg-line' => $index >= $currentIndex])></span>
                            @endunless
                            <span @class([
                                'grid size-8 shrink-0 place-items-center rounded-full text-sm font-bold',
                                'bg-brand text-white' => $done,
                                'border-2 border-line bg-white text-muted' => ! $done,
                            ])>
                                @if ($done) <x-heroicon-s-check class="size-4" /> @else {{ $index + 1 }} @endif
                            </span>
                            <div class="pt-1">
                                <p @class(['font-semibold', 'text-muted' => ! $done])>{{ $step->getLabel() }}</p>
                                @if ($index === $currentIndex)
                                    <p class="text-sm text-muted">{{ $step->clientMessage() }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="card p-4">
            <h2 class="font-display text-base font-bold">Detalle</h2>
            <dl class="mt-3 space-y-3 text-sm">
                <div>
                    <dt class="text-muted">Servicios</dt>
                    <dd class="font-medium">{{ $order->summary() }}</dd>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <dt class="text-muted">Localidad</dt>
                        <dd class="font-medium">{{ $order->locality }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Urgencia</dt>
                        <dd class="font-medium">{{ $order->urgency->getLabel() }}</dd>
                    </div>
                </div>
            </dl>
        </section>

        @if ($order->hasQuote())
            <a href="{{ route('orders.quote', $order->public_token) }}" class="card flex items-center gap-3 p-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-brand/10 text-brand">
                    <x-heroicon-o-document-text class="size-6" />
                </span>
                <span class="flex-1">
                    <span class="block font-semibold">Ver presupuesto</span>
                    <span class="block text-sm text-muted">{{ \Illuminate\Support\Number::currency((float) $order->quoted_amount, 'ARS', 'es_AR', 0) }} · se puede descargar en PDF</span>
                </span>
                <x-heroicon-o-chevron-right class="size-5 text-muted" />
            </a>
        @endif

        <div class="grid gap-3 sm:grid-cols-2">
            @if (config('irsoluciones.whatsapp'))
                <a href="{{ \App\Support\WhatsApp::link(config('irsoluciones.whatsapp'), 'Hola, consulto por mi solicitud '.$order->code.'.') }}" target="_blank" rel="noopener" class="btn-whatsapp">
                    <x-heroicon-o-chat-bubble-left-right class="size-5" /> Consultar por WhatsApp
                </a>
            @endif
            <a href="{{ route('services') }}" class="btn-secondary">Pedir otro servicio</a>
        </div>
    </div>
</x-layouts::app>
