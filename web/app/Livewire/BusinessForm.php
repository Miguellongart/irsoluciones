<?php

namespace App\Livewire;

use App\Enums\BusinessNeed;
use App\Enums\PropertyType;
use App\Enums\Segment;
use App\Enums\Urgency;
use App\Livewire\Concerns\ProtectsAgainstSpam;
use App\Models\Category;
use App\Models\ServiceRequest;
use App\Notifications\ClientRequestReceived;
use App\Support\Phone;
use App\Support\ServiceRequestIntake;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Formulario de contacto para empresas e inmobiliarias.
 * Entra al mismo embudo de solicitudes, con el segmento correspondiente.
 */
class BusinessForm extends Component
{
    use ProtectsAgainstSpam;

    #[Locked]
    public string $segment = 'empresa';

    public string $companyName = '';

    public string $contactName = '';

    public string $contactRole = '';

    public string $phone = '';

    public string $email = '';

    public ?int $propertiesCount = null;

    public string $zones = '';

    public string $need = '';

    /** @var array<int, int|string> */
    public array $interests = [];

    public string $message = '';

    public bool $privacy = false;

    public function mount(string $segment): void
    {
        abort_unless(in_array($segment, [Segment::Empresa->value, Segment::Inmobiliaria->value], true), 404);

        $this->segment = $segment;
    }

    /**
     * Rubros sugeridos según el segmento (por slug del catálogo oficial).
     *
     * @return Collection<int, Category>
     */
    private function suggestedCategories(): Collection
    {
        $slugs = $this->segment === Segment::Inmobiliaria->value
            ? ['mantenimiento-integral', 'pintura-y-terminaciones', 'plomeria-y-sanitarios', 'electricidad', 'cerrajeria-y-accesos', 'limpieza-del-hogar-y-especializada', 'humedad-y-aislaciones', 'gas-y-artefactos-a-gas']
            : ['mantenimiento-integral', 'electricidad', 'aire-acondicionado-y-climatizacion', 'plomeria-y-sanitarios', 'pintura-y-terminaciones', 'limpieza-del-hogar-y-especializada', 'seguridad-tecnologia-y-domotica', 'control-de-plagas'];

        return Category::active()->whereIn('slug', $slugs)->get()->sortBy(fn (Category $category): int => array_search($category->slug, $slugs, true))->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'companyName' => ['required', 'string', 'min:2', 'max:150'],
            'contactName' => ['required', 'string', 'min:2', 'max:120'],
            'contactRole' => ['nullable', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, Closure $fail): void {
                if (Phone::normalize($value) === null) {
                    $fail('Revisá el teléfono: incluí el código de área. Ej.: 11 2345-6789.');
                }
            }],
            'email' => ['required', 'email', 'max:180'],
            'propertiesCount' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'zones' => ['required', 'string', 'min:3', 'max:200'],
            'need' => ['required', Rule::enum(BusinessNeed::class)],
            'interests' => ['array'],
            'interests.*' => ['integer', Rule::exists('categories', 'id')],
            'message' => ['nullable', 'string', 'max:2000'],
            'privacy' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'companyName.required' => $this->segment === 'inmobiliaria' ? 'Indicá el nombre de la inmobiliaria.' : 'Indicá el nombre de la empresa.',
            'contactName.required' => 'Indicá tu nombre.',
            'phone.required' => 'Necesitamos un teléfono para contactarte.',
            'email.required' => 'Necesitamos un correo para enviarte la propuesta.',
            'email.email' => 'Revisá el correo electrónico.',
            'zones.required' => 'Indicá en qué zonas están las propiedades o locales.',
            'need.required' => 'Elegí qué tipo de servicio buscan.',
            'propertiesCount.integer' => 'Ingresá un número.',
            'privacy.accepted' => 'Para enviar tenés que aceptar la política de privacidad.',
        ];
    }

    public function submit(): void
    {
        $this->validate();

        if ($this->isBot()) {
            $this->redirectRoute('home');

            return;
        }

        $this->ensureNotFlooding($this->phone);

        $need = BusinessNeed::from($this->need);

        $serviceRequest = DB::transaction(function () use ($need): ServiceRequest {
            $serviceRequest = ServiceRequest::create([
                'segment' => $this->segment,
                'property_type' => $this->segment === Segment::Empresa->value ? PropertyType::Local : PropertyType::Otro,
                'locality' => trim($this->zones),
                'urgency' => Urgency::Programable,
                'time_slot' => 'indistinto',
                'description' => trim($this->message) ?: 'Consulta comercial: '.$need->getLabel().'.',
                'contact_name' => trim($this->contactName),
                'company_name' => trim($this->companyName),
                'contact_role' => trim($this->contactRole) ?: null,
                'properties_count' => $this->propertiesCount,
                'business_need' => $need,
                'phone' => trim($this->phone),
                'email' => trim($this->email),
                'privacy_accepted_at' => now(),
                'source' => 'web',
                'ip_address' => request()->ip(),
            ]);

            $interests = collect($this->interests)->map(fn ($id): int => (int) $id);

            if ($interests->isEmpty()) {
                $interests = Category::where('slug', 'mantenimiento-integral')->pluck('id');
            }

            $serviceRequest->categories()->sync($interests);

            return $serviceRequest;
        });

        $serviceRequest->notifyClient(new ClientRequestReceived($serviceRequest), 'Confirmación de consulta comercial');

        ServiceRequestIntake::notifyTeam($serviceRequest);

        $this->redirectRoute('orders.show', ['token' => $serviceRequest->public_token, 'nueva' => 1]);
    }

    public function render(): View
    {
        return view('livewire.business-form', [
            'categories' => $this->suggestedCategories(),
            'isRealEstate' => $this->segment === Segment::Inmobiliaria->value,
        ]);
    }
}
