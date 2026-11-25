<?php

namespace App\Support;

use App\Enums\PropertyType;
use App\Enums\Segment;
use App\Enums\TimeSlot;
use App\Enums\Urgency;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\ClientRequestReceived;
use App\Notifications\NewServiceRequest;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Recepción de una solicitud de servicio. La usan el formulario web (Livewire) y la API de la app,
 * así las reglas, el anti-spam y los avisos son siempre los mismos.
 */
class ServiceRequestIntake
{
    /**
     * Reglas con nombres en snake_case (los de la API). El formulario web las pasa a camelCase.
     *
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'segment' => ['required', Rule::enum(Segment::class)],
            'property_type' => ['required', Rule::enum(PropertyType::class)],
            'locality' => ['required', 'string', 'min:3', 'max:120'],
            'address' => ['nullable', 'string', 'max:180'],
            'urgency' => ['required', Rule::enum(Urgency::class)],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today', 'before:+6 months'],
            'time_slot' => ['required', Rule::enum(TimeSlot::class)],
            'description' => ['required', 'string', 'min:15', 'max:2000'],
            'contact_name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, Closure $fail): void {
                if (Phone::normalize((string) $value) === null) {
                    $fail('Revisá el teléfono: incluí el código de área. Ej.: 11 2345-6789 o 0351 15 555-1234.');
                }
            }],
            'email' => ['nullable', 'email', 'max:180'],
            'privacy' => ['accepted'],
            'photos' => ['array', 'max:'.config('irsoluciones.max_photos')],
            'photos.*' => self::photoRules(),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function photoRules(): array
    {
        return ['file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:'.config('irsoluciones.max_photo_kb')];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'property_type.required' => 'Elegí el tipo de propiedad.',
            'locality.required' => 'Indicá la localidad o el barrio.',
            'urgency.required' => 'Contanos cuándo lo necesitás.',
            'preferred_date.after_or_equal' => 'La fecha no puede ser anterior a hoy.',
            'description.required' => 'Contanos qué necesitás.',
            'description.min' => 'Contanos un poco más (al menos 15 caracteres) para poder cotizar.',
            'contact_name.required' => 'Indicá tu nombre.',
            'phone.required' => 'Necesitamos un teléfono para contactarte.',
            'email.email' => 'Revisá el correo electrónico.',
            'privacy.accepted' => 'Para enviar la solicitud tenés que aceptar la política de privacidad.',
            'photos.max' => 'Podés adjuntar hasta '.config('irsoluciones.max_photos').' fotos.',
            'photos.*.mimes' => 'Solo se aceptan fotos (JPG, PNG, WEBP o HEIC).',
            'photos.*.max' => 'Cada foto puede pesar hasta 8 MB.',
        ];
    }

    /**
     * Límite por teléfono (fuerte) y por IP (laxo: en Argentina muchos celulares comparten IP).
     *
     * @throws ValidationException
     */
    public static function ensureNotFlooding(string $phone, ?string $ip): void
    {
        $phoneKey = 'service-request:phone:'.substr(preg_replace('/\D/', '', $phone), -8);
        $ipKey = 'service-request:ip:'.$ip;

        if (RateLimiter::tooManyAttempts($phoneKey, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            throw ValidationException::withMessages([
                'form' => 'Ya recibimos varias solicitudes con estos datos. Te vamos a contactar; si es urgente, escribinos por WhatsApp.',
            ]);
        }

        RateLimiter::hit($phoneKey, 3600);
        RateLimiter::hit($ipKey, 3600);
    }

    /**
     * Crea la solicitud con sus servicios, consultas por rubro y fotos, y avisa al cliente y al equipo.
     *
     * @param  array<string, mixed>  $data  Datos validados (snake_case).
     * @param  Collection<int, Service>  $services
     * @param  Collection<int, Category>  $categories
     * @param  array<int, UploadedFile>  $photos
     */
    public static function create(array $data, Collection $services, Collection $categories, array $photos, string $source, ?string $ip): ServiceRequest
    {
        $serviceRequest = DB::transaction(function () use ($data, $services, $categories, $photos, $source, $ip): ServiceRequest {
            $serviceRequest = ServiceRequest::create([
                'segment' => $data['segment'],
                'property_type' => $data['property_type'],
                'locality' => trim($data['locality']),
                'address' => trim((string) ($data['address'] ?? '')) ?: null,
                'urgency' => $data['urgency'],
                'preferred_date' => $data['urgency'] === Urgency::Programable->value ? ($data['preferred_date'] ?? null) : null,
                'time_slot' => $data['time_slot'],
                'description' => trim($data['description']),
                'contact_name' => trim($data['contact_name']),
                'phone' => trim($data['phone']),
                'email' => trim((string) ($data['email'] ?? '')) ?: null,
                'privacy_accepted_at' => now(),
                'source' => $source,
                'ip_address' => $ip,
            ]);

            $serviceRequest->services()->sync($services->pluck('id'));
            $serviceRequest->categories()->sync($categories->pluck('id'));

            foreach ($photos as $photo) {
                $serviceRequest->photos()->create([
                    'path' => $photo->store('request-photos/'.$serviceRequest->id, 'local'),
                    'original_name' => mb_substr($photo->getClientOriginalName(), 0, 180),
                    'size' => $photo->getSize(),
                ]);
            }

            return $serviceRequest;
        });

        $serviceRequest->notifyClient(new ClientRequestReceived($serviceRequest), 'Confirmación de solicitud recibida');

        self::notifyTeam($serviceRequest);

        return $serviceRequest;
    }

    /**
     * Aviso de solicitud nueva solo al equipo interno (Administración y Operadores), nunca a técnicos ni clientes.
     */
    public static function notifyTeam(ServiceRequest $serviceRequest): void
    {
        $team = User::whereHas('roles', fn (Builder $query) => $query->whereIn('name', [UserRole::Admin->value, UserRole::Operador->value]))->get();

        Notification::send($team, new NewServiceRequest($serviceRequest));

        if (filled(config('irsoluciones.notify_email'))) {
            Notification::route('mail', config('irsoluciones.notify_email'))->notify(new NewServiceRequest($serviceRequest));
        }
    }
}
