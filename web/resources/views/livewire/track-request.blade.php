<div class="mx-auto max-w-xl space-y-4"
     x-data="{
        orders: [],
        init() {
            try { this.orders = JSON.parse(localStorage.getItem('irs.orders') || '[]'); } catch (e) { this.orders = []; }
        },
        forget(token) {
            this.orders = this.orders.filter(o => o.token !== token);
            try { localStorage.setItem('irs.orders', JSON.stringify(this.orders)); } catch (e) {}
        },
     }">
    <div>
        <h1 class="page-title">Mis pedidos</h1>
        <p class="text-sm text-muted">Consultá en qué estado está tu solicitud.</p>
    </div>

    <section class="card p-4" x-show="orders.length" x-cloak>
        <h2 class="font-display text-base font-bold">Pedidos hechos desde este celular</h2>
        <ul class="mt-3 divide-y divide-line">
            <template x-for="order in orders" :key="order.token">
                <li class="flex items-center gap-3 py-2">
                    <a :href="'{{ url('pedidos') }}/' + order.token" class="flex min-h-12 min-w-0 flex-1 flex-col justify-center">
                        <span class="text-sm font-bold text-brand-deep" x-text="order.code"></span>
                        <span class="truncate text-xs text-muted" x-text="order.summary"></span>
                    </a>
                    <button type="button" @click="forget(order.token)" class="grid size-10 place-items-center rounded-xl text-muted hover:text-red-600" aria-label="Quitar de la lista">
                        <x-heroicon-o-x-mark class="size-5" />
                    </button>
                </li>
            </template>
        </ul>
    </section>

    <section class="card p-4">
        <h2 class="font-display text-base font-bold">Buscar una solicitud</h2>
        <form wire:submit="find" class="mt-3 space-y-4" novalidate>
            <div>
                <label for="code" class="field-label">Número de solicitud</label>
                <input id="code" type="text" wire:model="code" class="field uppercase" placeholder="SOL-{{ now()->format('Y') }}-000001" autocapitalize="characters">
                @error('code') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="track-phone" class="field-label">Teléfono que usaste</label>
                <input id="track-phone" type="tel" inputmode="tel" wire:model="phone" class="field" placeholder="11 2345-6789">
                @error('phone') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="find">Consultar estado</span>
                <span wire:loading wire:target="find">Buscando…</span>
            </button>
        </form>
    </section>

    <section class="card p-4 text-center" x-show="! orders.length">
        <x-heroicon-o-clipboard-document-list class="mx-auto size-10 text-muted/50" />
        <p class="mt-2 text-sm text-muted">Todavía no hiciste pedidos desde este celular.</p>
        <a href="{{ route('services') }}" wire:navigate class="btn-secondary mt-3">Pedir un servicio</a>
    </section>
</div>
