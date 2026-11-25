@php
    use Illuminate\Support\Number;
    $money = fn ($value): string => Number::currency((float) $value, 'ARS', 'es_AR', 0);
    $items = collect($order->quote_items ?? [])->filter(fn ($item) => filled($item['concept'] ?? null));
    $issuedAt = $order->quoted_at ?? $order->updated_at;
    $validity = config('irsoluciones.quote_validity_days');
@endphp
<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Presupuesto {{ $order->code }} · {{ config('irsoluciones.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('brand/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;800&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 14mm; }
        @media print {
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .sheet { box-shadow: none !important; border: 0 !important; margin: 0 !important; padding: 0 !important; max-width: none !important; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="min-h-dvh bg-surface py-4 sm:py-8">
    <div class="no-print mx-auto mb-4 flex max-w-3xl flex-wrap items-center justify-between gap-3 px-4">
        <a href="{{ route('orders.show', $order->public_token) }}" class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-brand">
            <x-heroicon-o-arrow-left class="size-4" /> Volver al pedido
        </a>
        <button type="button" onclick="window.print()" class="btn-primary">
            <x-heroicon-o-arrow-down-tray class="size-5" /> Descargar PDF / imprimir
        </button>
    </div>

    <main class="sheet mx-4 max-w-3xl rounded-3xl border border-line bg-white p-6 shadow-sm sm:mx-auto sm:p-10">
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-line pb-6">
            <img src="{{ asset('brand/logo-sm.png') }}" alt="{{ config('irsoluciones.name') }}" width="83" height="56" class="h-14 w-auto">
            <div class="text-right">
                <p class="font-display text-2xl font-extrabold text-brand-deep">Presupuesto</p>
                <p class="font-semibold">{{ $order->code }}</p>
                <p class="text-sm text-muted">Fecha: {{ $issuedAt->format('d/m/Y') }}</p>
                @if ($validity)
                    <p class="text-sm text-muted">Válido hasta: {{ $issuedAt->copy()->addDays($validity)->format('d/m/Y') }}</p>
                @endif
            </div>
        </header>

        <section class="grid gap-4 py-6 sm:grid-cols-2">
            <div>
                <p class="text-xs font-semibold tracking-wider text-muted uppercase">Cliente</p>
                <p class="mt-1 font-semibold">{{ $order->contact_name }}</p>
                @if ($order->company_name)
                    <p>{{ $order->company_name }}</p>
                @endif
                <p class="text-sm text-muted">{{ $order->locality }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold tracking-wider text-muted uppercase">Trabajo solicitado</p>
                <p class="mt-1">{{ $order->summary() }}</p>
            </div>
        </section>

        <table class="w-full text-left text-sm">
            <thead>
                <tr class="bg-brand-deep text-white">
                    <th class="rounded-l-xl px-4 py-3 font-semibold">Concepto</th>
                    <th class="rounded-r-xl px-4 py-3 text-right font-semibold">Importe</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr class="border-b border-line">
                        <td class="px-4 py-3">{{ $item['concept'] }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ is_numeric($item['amount'] ?? null) ? $money($item['amount']) : '—' }}</td>
                    </tr>
                @empty
                    <tr class="border-b border-line">
                        <td class="px-4 py-3">{{ $order->summary() }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money($order->quoted_amount) }}</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td class="px-4 pt-4 text-right font-display text-base font-bold">Total</td>
                    <td class="px-4 pt-4 text-right font-display text-xl font-extrabold whitespace-nowrap text-brand-deep">{{ $money($order->quoted_amount) }}</td>
                </tr>
            </tfoot>
        </table>

        @if (filled($order->quote_notes))
            <section class="mt-8 rounded-2xl bg-surface p-4 text-sm">
                <p class="font-semibold">Observaciones</p>
                <p class="mt-1 whitespace-pre-line">{{ $order->quote_notes }}</p>
            </section>
        @endif

        <footer class="mt-10 border-t border-line pt-4 text-sm text-muted">
            <p class="font-semibold text-ink">{{ config('irsoluciones.name') }}</p>
            <p>
                {{ collect([
                    config('irsoluciones.whatsapp') ? 'WhatsApp: +'.config('irsoluciones.whatsapp') : null,
                    config('irsoluciones.email'),
                    config('irsoluciones.hours'),
                ])->filter()->join(' · ') }}
            </p>
            <p class="mt-2">Para aceptar el presupuesto respondé por WhatsApp o desde el seguimiento de tu pedido: <span class="break-all">{{ route('orders.show', $order->public_token) }}</span></p>
        </footer>
    </main>
</body>
</html>
