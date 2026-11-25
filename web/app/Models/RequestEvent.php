<?php

namespace App\Models;

use App\Enums\EventType;
use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestEvent extends Model
{
    protected $fillable = ['service_request_id', 'user_id', 'type', 'from_status', 'to_status', 'body'];

    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'from_status' => RequestStatus::class,
            'to_status' => RequestStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (RequestEvent $event): void {
            $event->user_id ??= auth()->id();
        });
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
