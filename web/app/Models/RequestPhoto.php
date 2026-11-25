<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class RequestPhoto extends Model
{
    protected $fillable = ['service_request_id', 'path', 'original_name', 'size'];

    protected static function booted(): void
    {
        static::deleted(function (RequestPhoto $photo): void {
            Storage::disk('local')->delete($photo->path);
        });
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }
}
