<?php

namespace App\Models;

use App\Enums\BusinessNeed;
use App\Enums\EventType;
use App\Enums\PropertyType;
use App\Enums\RequestStatus;
use App\Enums\Segment;
use App\Enums\TimeSlot;
use App\Enums\Urgency;
use App\Notifications\ClientStatusChanged;
use App\Support\Phone;
use App\Support\WhatsApp;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;
use Throwable;

class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'client_id', 'status', 'segment', 'property_type', 'locality', 'address', 'urgency',
        'preferred_date', 'time_slot', 'description', 'contact_name', 'company_name', 'contact_role', 'properties_count', 'business_need', 'phone',
        'email', 'contact_preference', 'privacy_accepted_at', 'source', 'cancel_reason',
        'admin_notes', 'provider_id', 'quoted_amount', 'quote_items', 'quote_notes', 'final_amount', 'provider_cost',
        'quoted_at', 'confirmed_at', 'closed_at', 'ip_address',
    ];

    protected $hidden = ['ip_address'];

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'segment' => Segment::class,
            'property_type' => PropertyType::class,
            'urgency' => Urgency::class,
            'time_slot' => TimeSlot::class,
            'business_need' => BusinessNeed::class,
            'preferred_date' => 'date',
            'privacy_accepted_at' => 'datetime',
            'quoted_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'closed_at' => 'datetime',
            'quoted_amount' => 'decimal:2',
            'quote_items' => 'array',
            'final_amount' => 'decimal:2',
            'provider_cost' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ServiceRequest $serviceRequest): void {
            $serviceRequest->public_token ??= (string) Str::ulid();
            $serviceRequest->client_id ??= Client::fromRequest($serviceRequest)->id;
        });

        static::created(function (ServiceRequest $serviceRequest): void {
            $serviceRequest->code = sprintf('SOL-%s-%06d', $serviceRequest->created_at->format('Y'), $serviceRequest->id);
            $serviceRequest->saveQuietly();

            $serviceRequest->events()->create([
                'type' => EventType::Creada,
                'to_status' => $serviceRequest->status,
                'body' => 'Origen: '.$serviceRequest->source,
            ]);
        });

        static::updated(function (ServiceRequest $serviceRequest): void {
            if ($serviceRequest->wasChanged('status')) {
                $serviceRequest->events()->create([
                    'type' => EventType::Estado,
                    'from_status' => $serviceRequest->getOriginal('status'),
                    'to_status' => $serviceRequest->status,
                    'body' => $serviceRequest->status === RequestStatus::Cancelado ? $serviceRequest->cancel_reason : null,
                ]);
            }

            if ($serviceRequest->wasChanged('status') && in_array($serviceRequest->status, ClientStatusChanged::NOTIFIABLE, true)) {
                $serviceRequest->notifyClient(new ClientStatusChanged($serviceRequest), 'Aviso de estado: '.$serviceRequest->status->getLabel());
            }

            if ($serviceRequest->wasChanged('provider_id')) {
                $serviceRequest->events()->create([
                    'type' => EventType::Asignacion,
                    'body' => $serviceRequest->provider?->name ?? 'Sin prestador',
                ]);
            }
        });

        static::saving(function (ServiceRequest $serviceRequest): void {
            if ($serviceRequest->isDirty('quote_items') && filled($serviceRequest->quote_items)) {
                $serviceRequest->quoted_amount = $serviceRequest->quoteTotal();
            }

            if (! $serviceRequest->isDirty('status')) {
                return;
            }

            match ($serviceRequest->status) {
                RequestStatus::Cotizado => $serviceRequest->quoted_at ??= now(),
                RequestStatus::Confirmado => $serviceRequest->confirmed_at ??= now(),
                RequestStatus::Cerrado => $serviceRequest->closed_at ??= now(),
                default => null,
            };
        });
    }

    /**
     * Guarda el teléfono en formato internacional (+549…) cuando se puede interpretar.
     */
    protected function phone(): Attribute
    {
        return Attribute::make(set: fn (?string $value): ?string => Phone::normalize($value) ?? $value);
    }

    /**
     * Solicitudes que puede ver un usuario del panel: el técnico solo las asignadas a su prestador,
     * el cliente solo las propias, y el resto de los roles todas (según sus permisos).
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->isTechnician()) {
            $query->where('provider_id', $user->provider_id ?? 0);
        } elseif ($user->isClient()) {
            $query->where('client_id', $user->client_id ?? 0);
        }
    }

    public function isVisibleTo(User $user): bool
    {
        return match (true) {
            $user->isTechnician() => $user->provider_id !== null && $this->provider_id === $user->provider_id,
            $user->isClient() => $user->client_id !== null && $this->client_id === $user->client_id,
            default => true,
        };
    }

    /**
     * Suma del detalle del presupuesto. Si no hay detalle, usa el monto cargado a mano.
     */
    public function quoteTotal(): ?float
    {
        $items = collect($this->quote_items ?? [])->filter(fn (array $item): bool => is_numeric($item['amount'] ?? null));

        if ($items->isEmpty()) {
            return $this->quoted_amount !== null ? (float) $this->quoted_amount : null;
        }

        return (float) $items->sum(fn (array $item): float => (float) $item['amount']);
    }

    public function hasQuote(): bool
    {
        return $this->quoted_amount !== null
            && in_array($this->status, [RequestStatus::Cotizado, RequestStatus::Confirmado, RequestStatus::Cerrado], true);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_request_service');
    }

    /**
     * Consultas generales por rubro («otro trabajo de esta categoría»).
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_service_request');
    }

    /**
     * Resumen legible de lo pedido: servicios + consultas por rubro.
     */
    public function summary(): string
    {
        return $this->services->pluck('name')
            ->merge($this->categories->map(fn (Category $category): string => 'Consulta: '.$category->name))
            ->join(', ');
    }

    /**
     * Envía un correo al cliente (si dejó correo) y lo registra en el historial.
     * Las solicitudes de prueba nunca envían correos.
     */
    public function notifyClient(Notification $notification, string $description): void
    {
        if (blank($this->email) || $this->source === 'prueba') {
            return;
        }

        try {
            NotificationFacade::route('mail', $this->email)->notify($notification);

            $this->events()->create(['type' => EventType::Correo, 'body' => $description]);
        } catch (Throwable $exception) {
            report($exception);

            $this->events()->create(['type' => EventType::Incidencia, 'body' => 'No se pudo enviar el correo al cliente: '.$description]);
        }
    }

    public function events(): HasMany
    {
        return $this->hasMany(RequestEvent::class)->latest('id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(RequestPhoto::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /**
     * Margen bruto: lo cobrado al cliente menos lo pagado al prestador.
     */
    public function margin(): ?float
    {
        if ($this->final_amount === null || $this->provider_cost === null) {
            return null;
        }

        return (float) $this->final_amount - (float) $this->provider_cost;
    }

    /**
     * Busca una solicitud por número y teléfono (seguimiento público). Acepta «SOL-2026-000012» o solo «12».
     * Compara los últimos 8 dígitos del teléfono, así da igual si se escribe con 0, 15 o +54.
     */
    public static function findForTracking(string $code, string $phone): ?self
    {
        $code = strtoupper(trim($code));

        if (preg_match('/^\d+$/', $code)) {
            $code = sprintf('SOL-%s-%06d', now()->format('Y'), (int) $code);
        }

        $serviceRequest = static::where('code', $code)->first();

        $storedDigits = substr(preg_replace('/\D/', '', (string) $serviceRequest?->phone), -8);
        $givenDigits = substr(preg_replace('/\D/', '', $phone), -8);

        if (! $serviceRequest || strlen($givenDigits) !== 8 || ! hash_equals($storedDigits, $givenDigits)) {
            return null;
        }

        return $serviceRequest;
    }

    public function whatsappUrl(string $message = ''): ?string
    {
        return WhatsApp::link($this->phone, $message);
    }
}
