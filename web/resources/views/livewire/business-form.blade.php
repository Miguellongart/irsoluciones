<form wire:submit="submit" class="card space-y-5 p-5" novalidate>
    <div class="hidden" aria-hidden="true">
        <label for="b-website">No completar este campo</label>
        <input id="b-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
    </div>

    <div>
        <h2 class="text-xl font-extrabold">Pedí una propuesta</h2>
        <p class="text-sm text-muted">Te contactamos para entender qué necesitan y armar una propuesta a medida.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="b-company" class="field-label">{{ $isRealEstate ? 'Inmobiliaria' : 'Empresa' }}</label>
            <input id="b-company" type="text" wire:model.blur="companyName" class="field" autocomplete="organization">
            @error('companyName') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="b-name" class="field-label">Tu nombre</label>
            <input id="b-name" type="text" wire:model.blur="contactName" class="field" autocomplete="name">
            @error('contactName') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="b-role" class="field-label">Cargo <span class="font-normal text-muted">(opcional)</span></label>
            <input id="b-role" type="text" wire:model.blur="contactRole" class="field" placeholder="{{ $isRealEstate ? 'Ej.: administración de alquileres' : 'Ej.: compras, mantenimiento' }}" autocomplete="organization-title">
        </div>
        <div>
            <label for="b-phone" class="field-label">Teléfono / WhatsApp</label>
            <input id="b-phone" type="tel" inputmode="tel" wire:model.blur="phone" class="field" placeholder="11 2345-6789" autocomplete="tel-national">
            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="b-email" class="field-label">Correo</label>
            <input id="b-email" type="email" inputmode="email" wire:model.blur="email" class="field" autocomplete="email">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="b-count" class="field-label">{{ $isRealEstate ? 'Propiedades que administran' : 'Locales u oficinas' }} <span class="font-normal text-muted">(aprox.)</span></label>
            <input id="b-count" type="number" inputmode="numeric" min="1" wire:model.blur="propertiesCount" class="field">
            @error('propertiesCount') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="b-zones" class="field-label">Zonas</label>
            <input id="b-zones" type="text" wire:model.blur="zones" class="field" placeholder="Ej.: CABA y Zona Norte">
            @error('zones') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <fieldset>
        <legend class="field-label">¿Qué buscan?</legend>
        <div class="grid gap-2 sm:grid-cols-3">
            @foreach (\App\Enums\BusinessNeed::cases() as $option)
                <label class="chip"><input type="radio" wire:model="need" value="{{ $option->value }}" class="sr-only">{{ $option->getLabel() }}</label>
            @endforeach
        </div>
        @error('need') <p class="field-error">{{ $message }}</p> @enderror
    </fieldset>

    @if ($categories->isNotEmpty())
        <fieldset>
            <legend class="field-label">Rubros que les interesan <span class="font-normal text-muted">(opcional)</span></legend>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($categories as $category)
                    <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-2xl border border-line px-3 text-sm has-[:checked]:border-brand has-[:checked]:bg-brand/5">
                        <input type="checkbox" value="{{ $category->id }}" wire:model="interests" class="size-5 rounded-md accent-brand">
                        <x-dynamic-component :component="'heroicon-o-'.($category->icon ?: 'wrench')" class="size-5 shrink-0 text-brand" />
                        {{ $category->name }}
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endif

    <div>
        <label for="b-message" class="field-label">Contanos más <span class="font-normal text-muted">(opcional)</span></label>
        <textarea id="b-message" wire:model.blur="message" rows="3" class="field py-3" placeholder="{{ $isRealEstate ? 'Ej.: necesitamos poner a punto departamentos entre un inquilino y otro.' : 'Ej.: mantenimiento mensual de 3 sucursales.' }}"></textarea>
    </div>

    <label class="flex min-h-11 cursor-pointer items-start gap-3 text-sm">
        <input type="checkbox" wire:model="privacy" class="mt-0.5 size-5 rounded-md accent-brand">
        <span>Acepto la <a href="{{ route('legal.privacy') }}" target="_blank" class="font-semibold text-brand underline">política de privacidad</a> y que me contacten por esta consulta.</span>
    </label>
    @error('privacy') <p class="field-error -mt-3">{{ $message }}</p> @enderror

    @error('form') <div class="rounded-2xl bg-red-50 p-4 text-sm font-semibold text-red-800" role="alert">{{ $message }}</div> @enderror

    <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled" wire:target="submit">
        <span wire:loading.remove wire:target="submit">Pedir propuesta</span>
        <span wire:loading wire:target="submit">Enviando…</span>
    </button>
</form>
