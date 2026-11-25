<x-layouts::app title="Perfil" :noindex="true">
    <div class="mx-auto max-w-xl space-y-4"
         x-data="{
            profile: { name: '', phone: '', email: '', locality: '' },
            saved: false,
            init() {
                try { Object.assign(this.profile, JSON.parse(localStorage.getItem('irs.profile') || '{}')); } catch (e) {}
            },
            save() {
                try { localStorage.setItem('irs.profile', JSON.stringify(this.profile)); this.saved = true; setTimeout(() => this.saved = false, 2500); } catch (e) {}
            },
            forget() {
                try { localStorage.removeItem('irs.profile'); localStorage.removeItem('irs.orders'); } catch (e) {}
                this.profile = { name: '', phone: '', email: '', locality: '' };
            },
         }">
        <div>
            <h1 class="page-title">Perfil</h1>
            <p class="text-sm text-muted">Guardá tus datos para completar las solicitudes más rápido.</p>
        </div>

        <form @submit.prevent="save()" class="card space-y-4 p-4">
            <div>
                <label for="p-name" class="field-label">Nombre</label>
                <input id="p-name" type="text" x-model="profile.name" class="field" autocomplete="name">
            </div>
            <div>
                <label for="p-phone" class="field-label">Teléfono / WhatsApp</label>
                <input id="p-phone" type="tel" inputmode="tel" x-model="profile.phone" class="field" autocomplete="tel-national">
            </div>
            <div>
                <label for="p-email" class="field-label">Correo</label>
                <input id="p-email" type="email" x-model="profile.email" class="field" autocomplete="email">
            </div>
            <div>
                <label for="p-locality" class="field-label">Localidad o barrio</label>
                <input id="p-locality" type="text" x-model="profile.locality" class="field" autocomplete="address-level2">
            </div>
            <button type="submit" class="btn-primary w-full">
                <span x-show="! saved">Guardar</span>
                <span x-show="saved" x-cloak class="inline-flex items-center gap-2"><x-heroicon-s-check class="size-5" /> Guardado</span>
            </button>
            <p class="text-xs text-muted">Estos datos quedan guardados solo en este celular, no en nuestros servidores. Los enviamos únicamente cuando hacés una solicitud.</p>
        </form>

        <section class="card divide-y divide-line">
            <a href="{{ route('orders') }}" class="flex min-h-14 items-center justify-between px-4"><span>Mis pedidos</span><x-heroicon-o-chevron-right class="size-5 text-muted" /></a>
            <a href="{{ route('business.companies') }}" class="flex min-h-14 items-center justify-between px-4"><span>Servicios para empresas</span><x-heroicon-o-chevron-right class="size-5 text-muted" /></a>
            <a href="{{ route('business.real-estate') }}" class="flex min-h-14 items-center justify-between px-4"><span>Servicios para inmobiliarias</span><x-heroicon-o-chevron-right class="size-5 text-muted" /></a>
            <a href="{{ route('legal.privacy') }}" class="flex min-h-14 items-center justify-between px-4"><span>Política de privacidad</span><x-heroicon-o-chevron-right class="size-5 text-muted" /></a>
            <a href="{{ route('legal.terms') }}" class="flex min-h-14 items-center justify-between px-4"><span>Términos y condiciones</span><x-heroicon-o-chevron-right class="size-5 text-muted" /></a>
            <button type="button" @click="forget()" class="flex min-h-14 w-full items-center justify-between px-4 text-left text-red-600"><span>Borrar mis datos de este celular</span><x-heroicon-o-trash class="size-5" /></button>
        </section>
    </div>
</x-layouts::app>
