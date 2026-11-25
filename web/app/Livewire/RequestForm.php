<?php

namespace App\Livewire;

use App\Livewire\Concerns\ProtectsAgainstSpam;
use App\Support\ServiceRequestIntake;
use App\Support\ServiceSelection;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts::app')]
#[Title('Solicitar servicio')]
class RequestForm extends Component
{
    use ProtectsAgainstSpam, WithFileUploads;

    public string $segment = 'hogar';

    public string $propertyType = '';

    public string $locality = '';

    public string $address = '';

    public string $urgency = '';

    public ?string $preferredDate = null;

    public string $timeSlot = 'indistinto';

    public string $description = '';

    public string $contactName = '';

    public string $phone = '';

    public string $email = '';

    public bool $privacy = false;

    /** @var array<int, TemporaryUploadedFile> */
    public array $photos = [];

    /** @var array<int, TemporaryUploadedFile> */
    public array $newPhotos = [];

    public function updatedNewPhotos(): void
    {
        $max = config('irsoluciones.max_photos');

        $this->validate(
            ['newPhotos.*' => ServiceRequestIntake::photoRules()],
            ['newPhotos.*.mimes' => ServiceRequestIntake::messages()['photos.*.mimes'], 'newPhotos.*.max' => ServiceRequestIntake::messages()['photos.*.max']],
        );

        $this->photos = array_slice([...$this->photos, ...$this->newPhotos], 0, $max);
        $this->newPhotos = [];
    }

    public function removePhoto(int $index): void
    {
        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);
    }

    public function removeService(int $serviceId): void
    {
        ServiceSelection::remove($serviceId);
    }

    public function removeCategory(int $categoryId): void
    {
        ServiceSelection::removeCategory($categoryId);
    }

    /**
     * Mismas reglas que la API, con los nombres de las propiedades del componente (camelCase).
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return collect(ServiceRequestIntake::rules())->mapWithKeys(fn (array $rules, string $key): array => [Str::camel($key) => $rules])->all();
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return collect(ServiceRequestIntake::messages())->mapWithKeys(fn (string $message, string $key): array => [Str::camel($key) => $message])->all();
    }

    public function submit(): void
    {
        $services = ServiceSelection::services();
        $categories = ServiceSelection::categories();

        if ($services->isEmpty() && $categories->isEmpty()) {
            throw ValidationException::withMessages(['services' => 'Elegí al menos un servicio.']);
        }

        $this->validate();

        if ($this->isBot()) {
            $this->redirectRoute('home');

            return;
        }

        $this->ensureNotFlooding($this->phone);

        $serviceRequest = ServiceRequestIntake::create([
            'segment' => $this->segment,
            'property_type' => $this->propertyType,
            'locality' => $this->locality,
            'address' => $this->address,
            'urgency' => $this->urgency,
            'preferred_date' => $this->preferredDate,
            'time_slot' => $this->timeSlot,
            'description' => $this->description,
            'contact_name' => $this->contactName,
            'phone' => $this->phone,
            'email' => $this->email,
        ], $services, $categories, $this->photos, 'web', request()->ip());

        ServiceSelection::clear();

        $this->redirectRoute('orders.show', ['token' => $serviceRequest->public_token, 'nueva' => 1]);
    }

    public function render(): View
    {
        $services = ServiceSelection::services();
        $categories = ServiceSelection::categories();

        return view('livewire.request-form', [
            'services' => $services,
            'categories' => $categories,
            'isEmpty' => $services->isEmpty() && $categories->isEmpty(),
            'warnings' => $services->toBase()->map(fn ($service) => $service->risk_warning ?: $service->category->risk_warning)
                ->merge($categories->pluck('risk_warning'))
                ->filter()->unique()->values(),
            'hasInactive' => $services->contains(fn ($service) => ! $service->is_active),
        ])->layoutData(['noindex' => true]);
    }
}
