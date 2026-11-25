@php
    use App\Enums\RequestStatus;
    use App\Enums\Urgency;
    use Illuminate\Support\Number;
    use Illuminate\Support\Str;
    $accent = [
        'nuevo' => '#22d3ee',
        'cotizado' => '#f59e0b',
        'confirmado' => '#0d6efd',
        'cerrado' => '#16a34a',
        'cancelado' => '#94a3b8',
    ];
@endphp
<x-filament-panels::page>
    <style>
        .irs-board { display: grid; grid-auto-flow: column; grid-auto-columns: minmax(16rem, 1fr); gap: .75rem; overflow-x: auto; padding-bottom: .5rem; scroll-snap-type: x mandatory; }
        .irs-board-col { scroll-snap-align: start; display: flex; flex-direction: column; gap: .5rem; min-height: 12rem; padding: .6rem; border-radius: .9rem; background: rgba(127, 127, 127, .08); border-top: 4px solid var(--accent); transition: background .15s; }
        .irs-board-col.is-over { background: rgba(13, 110, 253, .12); }
        .irs-board-col header { display: flex; justify-content: space-between; align-items: center; font-weight: 600; padding: .15rem .25rem .35rem; }
        .irs-board-count { font-size: .75rem; padding: .05rem .5rem; border-radius: 1rem; background: rgba(127, 127, 127, .18); }
        .irs-card { position: relative; display: block; padding: .7rem .75rem; border-radius: .7rem; background: var(--irs-card-bg, #fff); border: 1px solid rgba(127, 127, 127, .2); box-shadow: 0 1px 2px rgba(0, 0, 0, .05); cursor: grab; font-size: .85rem; }
        .dark .irs-card { --irs-card-bg: rgba(255, 255, 255, .05); }
        .irs-card.is-dragging { opacity: .4; }
        .irs-card a.irs-card-link::after { content: ''; position: absolute; inset: 0; }
        .irs-card-top { display: flex; justify-content: space-between; gap: .5rem; font-size: .75rem; opacity: .75; }
        .irs-card-name { font-weight: 600; margin-top: .2rem; }
        .irs-card-summary { margin-top: .15rem; opacity: .8; }
        .irs-card-meta { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .5rem; font-size: .72rem; }
        .irs-chip { padding: .05rem .45rem; border-radius: 1rem; background: rgba(127, 127, 127, .15); }
        .irs-chip.urgent { background: rgba(220, 38, 38, .15); color: rgb(220, 38, 38); font-weight: 600; }
        .irs-card select { position: relative; z-index: 1; margin-top: .55rem; width: 100%; font-size: .75rem; padding: .3rem .4rem; border-radius: .5rem; border: 1px solid rgba(127, 127, 127, .3); background: transparent; color: inherit; }
        .irs-board-empty { font-size: .8rem; opacity: .55; text-align: center; padding: 1rem 0; }
    </style>

    <div class="irs-board"
         wire:poll.30s
         x-data="{ dragging: null, over: null }">
        @foreach ($columns as $column)
            @php($status = $column['status'])
            <section class="irs-board-col"
                     style="--accent: {{ $accent[$status->value] }}"
                     :class="{ 'is-over': over === '{{ $status->value }}' }"
                     x-on:dragover.prevent="over = '{{ $status->value }}'"
                     x-on:dragleave="over = null"
                     x-on:drop.prevent="over = null; if (dragging) { $wire.moveTo(dragging, '{{ $status->value }}') } dragging = null">
                <header>
                    <span>{{ $status->getLabel() }}</span>
                    <span class="irs-board-count">{{ $column['requests']->count() }}</span>
                </header>

                @forelse ($column['requests'] as $request)
                    <article class="irs-card"
                             wire:key="card-{{ $request->id }}"
                             draggable="true"
                             :class="{ 'is-dragging': dragging === {{ $request->id }} }"
                             x-on:dragstart="dragging = {{ $request->id }}; $event.dataTransfer.effectAllowed = 'move'"
                             x-on:dragend="dragging = null; over = null">
                        <div class="irs-card-top">
                            <a class="irs-card-link" href="{{ $editUrl($request) }}">{{ $request->code }}</a>
                            <span>{{ $request->created_at->diffForHumans(short: true) }}</span>
                        </div>
                        <p class="irs-card-name">{{ $request->contact_name }}</p>
                        <p class="irs-card-summary">{{ Str::limit($request->summary(), 70) }}</p>
                        <div class="irs-card-meta">
                            <span class="irs-chip">{{ $request->locality }}</span>
                            @if ($request->urgency === Urgency::Urgente)
                                <span class="irs-chip urgent">Urgente</span>
                            @endif
                            @if ($request->provider)
                                <span class="irs-chip">{{ $request->provider->name }}</span>
                            @endif
                            @if ($request->quoted_amount !== null)
                                <span class="irs-chip">{{ Number::currency((float) ($request->final_amount ?? $request->quoted_amount), 'ARS', 'es_AR', 0) }}</span>
                            @endif
                        </div>
                        <select aria-label="Mover {{ $request->code }} a otro estado"
                                x-on:change="$wire.moveTo({{ $request->id }}, $event.target.value); $event.target.value = ''">
                            <option value="">Mover a…</option>
                            @foreach (RequestStatus::cases() as $option)
                                @continue($option === $status)
                                <option value="{{ $option->value }}">{{ $option->getLabel() }}</option>
                            @endforeach
                        </select>
                    </article>
                @empty
                    <p class="irs-board-empty">Sin solicitudes</p>
                @endforelse
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
