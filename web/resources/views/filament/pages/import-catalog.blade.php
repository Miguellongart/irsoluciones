<x-filament-panels::page>
    <style>
        .irs-import-summary { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; font-size: .9rem; }
        .irs-import-summary strong { font-size: 1.25rem; }
        .irs-import-list { display: grid; gap: .75rem; }
        .irs-import-category { border: 1px solid rgba(127, 127, 127, .2); border-radius: .75rem; padding: .75rem 1rem; }
        .irs-import-category h3 { font-weight: 600; display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
        .irs-import-badge { font-size: .7rem; font-weight: 600; border-radius: 1rem; padding: .1rem .5rem; background: rgba(13, 110, 253, .12); color: rgb(10, 46, 138); }
        .dark .irs-import-badge { color: rgb(147, 197, 253); }
        .irs-import-badge.is-new { background: rgba(22, 163, 74, .14); color: rgb(21, 128, 61); }
        .dark .irs-import-badge.is-new { color: rgb(134, 239, 172); }
        .irs-import-services { margin-top: .4rem; font-size: .875rem; columns: 2 16rem; column-gap: 2rem; }
        .irs-import-services li { break-inside: avoid; padding: .1rem 0; }
        .irs-import-services .is-existing { opacity: .55; text-decoration: line-through; }
    </style>

    {{ $this->content }}

    @if ($preview)
        <x-filament::section heading="Vista previa" description="Revisá que las categorías y los servicios se hayan leído bien. Lo tachado ya existe y no se vuelve a cargar.">
            <div class="irs-import-summary">
                <p><strong>{{ $preview['new_categories'] }}</strong> categorías nuevas</p>
                <p><strong>{{ $preview['new_services'] }}</strong> servicios nuevos</p>
                <p><strong>{{ $preview['existing_services'] }}</strong> ya estaban cargados</p>
            </div>

            <div class="irs-import-list" style="margin-top: 1rem;">
                @foreach ($preview['categories'] as $category)
                    <div class="irs-import-category">
                        <h3>
                            {{ $category['name'] }}
                            <span @class(['irs-import-badge', 'is-new' => ! $category['exists']])>{{ $category['exists'] ? 'Categoría existente' : 'Categoría nueva' }}</span>
                        </h3>
                        @if ($category['new'] || $category['existing'])
                            <ul class="irs-import-services">
                                @foreach ($category['new'] as $service)
                                    <li>+ {{ $service }}</li>
                                @endforeach
                                @foreach ($category['existing'] as $service)
                                    <li class="is-existing">{{ $service }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p style="font-size: .875rem; opacity: .7; margin-top: .25rem;">Sin servicios: se crea la categoría vacía y se completa después.</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1.25rem;">
                @if ($preview['new_categories'] || $preview['new_services'])
                    <x-filament::button wire:click="import" wire:loading.attr="disabled" icon="heroicon-o-check">
                        Importar {{ $preview['new_services'] }} servicios
                    </x-filament::button>
                @else
                    <p style="font-size: .9rem;">Todo lo del listado ya está cargado.</p>
                @endif
                <x-filament::button color="gray" wire:click="resetPreview">Cancelar</x-filament::button>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
