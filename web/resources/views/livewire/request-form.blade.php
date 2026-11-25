@php
    $segments = \App\Enums\Segment::cases();
    $propertyTypes = \App\Enums\PropertyType::cases();
    $timeSlots = \App\Enums\TimeSlot::cases();
@endphp
<div class="mx-auto max-w-xl space-y-4"
     x-data="{
        remember: true,
        init() {
            try {
                const profile = JSON.parse(localStorage.getItem('irs.profile') || 'null');
                if (! profile) return;
                if (! $wire.contactName && profile.name) $wire.contactName = profile.name;
                if (! $wire.phone && profile.phone) $wire.phone = profile.phone;
                if (! $wire.email && profile.email) $wire.email = profile.email;
                if (! $wire.locality && profile.locality) $wire.locality = profile.locality;
            } catch (e) {}
        },
        saveProfile() {
            if (! this.remember) return;
            try {
                localStorage.setItem('irs.profile', JSON.stringify({ name: $wire.contactName, phone: $wire.phone, email: $wire.email, locality: $wire.locality }));
            } catch (e) {}
        },
     }">
    <div>
        <a href="{{ route('services') }}" wire:navigate class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-brand">
            <x-heroicon-o-arrow-left class="size-4" /> Volver a servicios
        </a>
        <h1 class="page-title mt-1">Solicitar servicio</h1>
        <p class="text-sm text-muted">Completá los datos y te contactamos para coordinar. No tiene costo pedir un presupuesto.</p>
    </div>

    {{-- Servicios elegidos --}}
    <section class="card p-4">
        <h2 class="font-display text-base font-bold">Servicios</h2>
        @if ($isEmpty)
            <p class="mt-2 text-sm text-muted">Todavía no elegiste ningún servicio.</p>
            <a href="{{ route('services') }}" wire:navigate class="btn-primary mt-3 w-full">Elegir servicios</a>
        @else
            <ul class="mt-3 space-y-2">
                @foreach ($services as $service)
                    <li wire:key="sel-{{ $service->id }}" class="flex items-center gap-3 rounded-2xl bg-surface px-3 py-2">
                        <x-dynamic-component :component="'heroicon-o-'.($service->category->icon ?: 'wrench')" class="size-5 shrink-0 text-brand" />
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium">{{ $service->name }}</span>
                            <span class="block text-xs text-muted">{{ $service->category->name }}</span>
                        </span>
                        <button type="button" wire:click="removeService({{ $service->id }})" class="grid size-10 shrink-0 place-items-center rounded-xl text-muted hover:bg-white hover:text-red-600" aria-label="Quitar {{ $service->name }}">
                            <x-heroicon-o-x-mark class="size-5" />
                        </button>
                    </li>
                @endforeach
                @foreach ($categories as $category)
                    <li wire:key="selcat-{{ $category->id }}" class="flex items-center gap-3 rounded-2xl bg-surface px-3 py-2">
                        <x-dynamic-component :component="'heroicon-o-'.($category->icon ?: 'wrench')" class="size-5 shrink-0 text-brand-violet" />
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium">Consulta general</span>
                            <span class="block text-xs text-muted">{{ $category->name }}</span>
                        </span>
                        <button type="button" wire:click="removeCategory({{ $category->id }})" class="grid size-10 shrink-0 place-items-center rounded-xl text-muted hover:bg-white hover:text-red-600" aria-label="Quitar consulta de {{ $category->name }}">
                            <x-heroicon-o-x-mark class="size-5" />
                        </button>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('services') }}" wire:navigate class="mt-3 inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-brand">
                <x-heroicon-o-plus class="size-4" /> Agregar otro servicio
            </a>
        @endif
        @error('services') <p class="field-error">{{ $message }}</p> @enderror

        @if ($hasInactive)
            <p class="mt-3 rounded-2xl bg-slate-100 p-3 text-sm text-slate-700">Algunos servicios están <strong>sujetos a disponibilidad</strong>. Te confirmamos si podemos realizarlos antes de coordinar.</p>
        @endif

        @foreach ($warnings as $warning)
            <div class="mt-3 flex gap-3 rounded-2xl bg-amber-50 p-3 text-sm text-amber-900" role="alert">
                <x-heroicon-o-exclamation-triangle class="size-5 shrink-0" />
                <p>{{ $warning }}</p>
            </div>
        @endforeach
    </section>

    @unless ($isEmpty)
        <form wire:submit="submit" @submit="saveProfile()" class="space-y-4" novalidate>
            <div class="hidden" aria-hidden="true">
                <label for="website">No completar este campo</label>
                <input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>
            <section class="card space-y-5 p-4">
                <h2 class="font-display text-base font-bold">El lugar</h2>

                <fieldset>
                    <legend class="field-label">¿Para quién es?</legend>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($segments as $option)
                            <label class="chip"><input type="radio" wire:model="segment" value="{{ $option->value }}" class="sr-only">{{ $option->getLabel() }}</label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="field-label">Tipo de propiedad</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($propertyTypes as $option)
                            <label class="chip"><input type="radio" wire:model="propertyType" value="{{ $option->value }}" class="sr-only">{{ $option->getLabel() }}</label>
                        @endforeach
                    </div>
                    @error('propertyType') <p class="field-error">{{ $message }}</p> @enderror
                </fieldset>

                <div>
                    <label for="locality" class="field-label">Localidad o barrio</label>
                    <input id="locality" type="text" wire:model.blur="locality" class="field" placeholder="Ej.: Palermo, CABA" autocomplete="address-level2">
                    @error('locality') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="address" class="field-label">Dirección <span class="font-normal text-muted">(opcional)</span></label>
                    <input id="address" type="text" wire:model.blur="address" class="field" placeholder="Calle y altura" autocomplete="street-address">
                    <p class="mt-1 text-xs text-muted">Solo la usamos para coordinar la visita. No se comparte públicamente.</p>
                    @error('address') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </section>

            <section class="card space-y-5 p-4">
                <h2 class="font-display text-base font-bold">Qué y cuándo</h2>

                <fieldset>
                    <legend class="field-label">¿Cuándo necesitás el servicio?</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (\App\Enums\Urgency::cases() as $option)
                            <label class="chip"><input type="radio" wire:model.live="urgency" value="{{ $option->value }}" class="sr-only">{{ $option->getLabel() }}</label>
                        @endforeach
                    </div>
                    @error('urgency') <p class="field-error">{{ $message }}</p> @enderror
                </fieldset>

                @if ($urgency === 'programable')
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="preferredDate" class="field-label">Fecha preferida <span class="font-normal text-muted">(opcional)</span></label>
                            <input id="preferredDate" type="date" wire:model.blur="preferredDate" min="{{ now()->toDateString() }}" class="field">
                            @error('preferredDate') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="timeSlot" class="field-label">Franja horaria</label>
                            <select id="timeSlot" wire:model="timeSlot" class="field">
                                @foreach ($timeSlots as $option)
                                    <option value="{{ $option->value }}">{{ $option->getLabel() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @elseif ($urgency === 'urgente')
                    <p class="rounded-2xl bg-brand/5 p-3 text-sm text-brand-deep">Marcamos tu pedido como prioritario. La disponibilidad depende de los prestadores de tu zona: te confirmamos el horario cuando te contactemos.</p>
                @endif

                <div>
                    <label for="description" class="field-label">Contanos qué necesitás</label>
                    <textarea id="description" wire:model.blur="description" rows="4" class="field py-3" placeholder="Ej.: pierde agua la canilla de la cocina desde ayer, gotea aunque esté cerrada."></textarea>
                    @error('description') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                {{-- Fotos --}}
                <div>
                    <p class="field-label">Fotos <span class="font-normal text-muted">(opcional, hasta {{ config('irsoluciones.max_photos') }})</span></p>
                    <p class="mb-2 text-xs text-muted">Ayudan a cotizar más rápido y con más precisión.</p>

                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                        @foreach ($photos as $index => $photo)
                            <div wire:key="photo-{{ $index }}-{{ $photo->getFilename() }}" class="relative aspect-square overflow-hidden rounded-2xl bg-surface">
                                @if ($photo->isPreviewable())
                                    <img src="{{ $photo->temporaryUrl() }}" alt="Foto {{ $index + 1 }}" class="size-full object-cover">
                                @else
                                    <div class="grid size-full place-items-center text-xs text-muted">{{ $photo->getClientOriginalName() }}</div>
                                @endif
                                <button type="button" wire:click="removePhoto({{ $index }})" class="absolute top-1 right-1 grid size-9 place-items-center rounded-full bg-ink/80 text-white" aria-label="Eliminar foto {{ $index + 1 }}">
                                    <x-heroicon-o-trash class="size-4" />
                                </button>
                            </div>
                        @endforeach

                        @if (count($photos) < config('irsoluciones.max_photos'))
                            <label x-data="{
                                        processing: false,
                                        async pick(event) {
                                            const files = Array.from(event.target.files || []).slice(0, {{ config('irsoluciones.max_photos') - count($photos) }});
                                            event.target.value = '';
                                            if (! files.length) return;
                                            this.processing = true;
                                            const ready = await Promise.all(files.map(file => window.irsCompressImage(file)));
                                            $wire.uploadMultiple('newPhotos', ready, () => this.processing = false, () => this.processing = false);
                                        },
                                   }"
                                   class="relative grid aspect-square cursor-pointer place-items-center rounded-2xl border-2 border-dashed border-line bg-white text-center text-xs font-medium text-muted hover:border-brand hover:text-brand">
                                <input type="file" accept="image/*,.heic,.heif" multiple class="sr-only" @change="pick($event)" :disabled="processing">
                                <span x-show="! processing" class="flex flex-col items-center gap-1">
                                    <x-heroicon-o-camera class="size-7" /> Agregar
                                </span>
                                <span x-show="processing" x-cloak class="flex flex-col items-center gap-1">
                                    <span class="block size-6 animate-spin rounded-full border-2 border-brand/30 border-t-brand"></span> Subiendo…
                                </span>
                            </label>
                        @endif
                    </div>
                    @error('newPhotos.*') <p class="field-error">{{ $message }}</p> @enderror
                    @error('photos') <p class="field-error">{{ $message }}</p> @enderror
                    @error('photos.*') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </section>

            <section class="card space-y-5 p-4">
                <h2 class="font-display text-base font-bold">Tus datos de contacto</h2>

                <div>
                    <label for="contactName" class="field-label">Nombre</label>
                    <input id="contactName" type="text" wire:model.blur="contactName" class="field" autocomplete="name">
                    @error('contactName') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone" class="field-label">Teléfono / WhatsApp</label>
                    <input id="phone" type="tel" inputmode="tel" wire:model.blur="phone" class="field" placeholder="11 2345-6789" autocomplete="tel-national">
                    @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="field-label">Correo <span class="font-normal text-muted">(opcional)</span></label>
                    <input id="email" type="email" inputmode="email" wire:model.blur="email" class="field" autocomplete="email">
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <label class="flex min-h-11 cursor-pointer items-start gap-3 text-sm">
                    <input type="checkbox" x-model="remember" class="mt-0.5 size-5 rounded-md accent-brand">
                    <span>Recordar mis datos en este celular para la próxima vez.</span>
                </label>

                <label class="flex min-h-11 cursor-pointer items-start gap-3 text-sm">
                    <input type="checkbox" wire:model="privacy" class="mt-0.5 size-5 rounded-md accent-brand">
                    <span>Acepto la <a href="{{ route('legal.privacy') }}" target="_blank" class="font-semibold text-brand underline">política de privacidad</a> y que me contacten por esta solicitud.</span>
                </label>
                @error('privacy') <p class="field-error -mt-3">{{ $message }}</p> @enderror
            </section>

            @if ($errors->any())
                <div class="rounded-2xl bg-red-50 p-4 text-sm text-red-800" role="alert">
                    @error('form') <p class="font-semibold">{{ $message }}</p> @else <p class="font-semibold">Revisá los campos marcados en rojo.</p> @enderror
                </div>
            @endif

            <button type="submit" class="btn-primary w-full text-base" wire:loading.attr="disabled" wire:target="submit,newPhotos">
                <span wire:loading.remove wire:target="submit">Enviar solicitud</span>
                <span wire:loading wire:target="submit" class="inline-flex items-center gap-2">
                    <span class="block size-5 animate-spin rounded-full border-2 border-white/40 border-t-white"></span> Enviando…
                </span>
            </button>
            <p class="text-center text-xs text-muted">Te vamos a contactar para confirmar el presupuesto antes de realizar cualquier trabajo.</p>
        </form>
    @endunless
</div>
