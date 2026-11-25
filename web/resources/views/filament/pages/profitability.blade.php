@php
    use Illuminate\Support\Number;
    $money = fn (float $value): string => Number::currency($value, 'ARS', 'es_AR', 0);
    $pct = fn (?float $value): string => $value === null ? '—' : Number::format($value, 1, locale: 'es_AR').'%';
    $tables = [
        'Por rubro' => ['rows' => $report['by_category'], 'first' => 'Rubro', 'help' => 'Si un trabajo tiene varios rubros, se reparte en partes iguales.'],
        'Por prestador' => ['rows' => $report['by_provider'], 'first' => 'Prestador', 'help' => null],
    ];
@endphp
<x-filament-panels::page>
    <style>
        .irs-report-filters { display: flex; flex-wrap: wrap; gap: .5rem; }
        .irs-report-kpis { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); }
        .irs-report-kpi p:first-child { font-size: .8rem; opacity: .7; }
        .irs-report-kpi p:last-child { font-size: 1.4rem; font-weight: 700; }
        .irs-report-scroll { overflow-x: auto; }
        .irs-report-table { width: 100%; border-collapse: collapse; font-size: .875rem; min-width: 34rem; }
        .irs-report-table th { text-align: left; font-weight: 600; padding: .6rem .75rem; border-bottom: 1px solid rgba(127, 127, 127, .25); white-space: nowrap; }
        .irs-report-table td { padding: .6rem .75rem; border-bottom: 1px solid rgba(127, 127, 127, .12); }
        .irs-report-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .irs-report-table .neg { color: rgb(220, 38, 38); }
        .irs-report-bar { height: .35rem; border-radius: 1rem; background: rgb(13, 110, 253); margin-top: .3rem; }
    </style>

    <div class="irs-report-filters">
        @foreach ($periods as $key => $label)
            <x-filament::button
                size="sm"
                :color="$period === $key ? 'primary' : 'gray'"
                :outlined="$period !== $key"
                wire:click="$set('period', '{{ $key }}')"
            >{{ $label }}</x-filament::button>
        @endforeach
    </div>

    @if ($report['totals']['jobs'] === 0)
        <x-filament::section>
            <p>No hay trabajos cerrados en este período. Cuando cierres solicitudes con lo cobrado y lo pagado al prestador, la rentabilidad aparece acá.</p>
        </x-filament::section>
    @else
        <x-filament::section>
            <div class="irs-report-kpis">
                <div class="irs-report-kpi"><p>Trabajos cerrados</p><p>{{ $report['totals']['jobs'] }}</p></div>
                <div class="irs-report-kpi"><p>Facturado</p><p>{{ $money($report['totals']['revenue']) }}</p></div>
                <div class="irs-report-kpi"><p>Pagado a prestadores</p><p>{{ $money($report['totals']['cost']) }}</p></div>
                <div class="irs-report-kpi"><p>Margen</p><p>{{ $money($report['totals']['margin']) }} <small style="font-size: .9rem; opacity: .7">{{ $pct($report['totals']['margin_pct']) }}</small></p></div>
            </div>
            @if ($report['missing_amounts'] > 0)
                <p style="margin-top: 1rem; font-size: .85rem; color: rgb(217, 119, 6)">
                    {{ $report['missing_amounts'] }} trabajo(s) cerrado(s) sin «cobrado al cliente» o «pagado al prestador». Completalos para que el margen sea exacto.
                </p>
            @endif
        </x-filament::section>

        @foreach ($tables as $heading => $table)
            @php($maxMargin = max(1, collect($table['rows'])->max('margin')))
            <x-filament::section :heading="$heading" :description="$table['help']">
                <div class="irs-report-scroll">
                    <table class="irs-report-table">
                        <thead>
                            <tr>
                                <th>{{ $table['first'] }}</th>
                                <th class="num">Trabajos</th>
                                <th class="num">Facturado</th>
                                <th class="num">Costo</th>
                                <th class="num">Margen</th>
                                <th class="num">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($table['rows'] as $row)
                                <tr>
                                    <td>
                                        {{ $row['name'] }}
                                        @if ($row['margin'] > 0)
                                            <div class="irs-report-bar" style="width: {{ round($row['margin'] / $maxMargin * 100) }}%"></div>
                                        @endif
                                    </td>
                                    <td class="num">{{ $row['jobs'] }}</td>
                                    <td class="num">{{ $money($row['revenue']) }}</td>
                                    <td class="num">{{ $money($row['cost']) }}</td>
                                    <td @class(['num', 'neg' => $row['margin'] < 0])>{{ $money($row['margin']) }}</td>
                                    <td @class(['num', 'neg' => $row['margin'] < 0])>{{ $pct($row['margin_pct']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endforeach
    @endif
</x-filament-panels::page>
