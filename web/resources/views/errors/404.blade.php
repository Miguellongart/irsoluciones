<x-layouts::app title="Página no encontrada" :noindex="true">
    <div class="mx-auto max-w-xl space-y-4 py-6 text-center">
        <x-heroicon-o-map class="mx-auto size-12 text-brand/60" />
        <h1 class="page-title">No encontramos esta página</h1>
        <p class="text-muted">Puede que el enlace esté mal escrito o que el servicio ya no esté publicado. Buscá lo que necesitás:</p>

        <form action="{{ route('services') }}" method="get" role="search" class="relative text-left">
            <label for="buscar-404" class="sr-only">Buscar un servicio</label>
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted" />
            <input id="buscar-404" name="q" type="search" enterkeyhint="search" placeholder="Ej.: canilla, gotera" class="field min-h-14 pl-12">
        </form>

        <div class="grid gap-2 sm:grid-cols-2">
            <a href="{{ route('services') }}" class="btn-primary">Ver todos los servicios</a>
            <a href="{{ route('home') }}" class="btn-secondary">Ir al inicio</a>
        </div>
    </div>
</x-layouts::app>
