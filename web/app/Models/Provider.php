<?php

namespace App\Models;

use App\Enums\ProviderCheck;
use App\Support\Phone;
use Database\Factories\ProviderFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Provider extends Model
{
    /** @use HasFactory<ProviderFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'business_name', 'cuit', 'phone', 'email',
        'coverage_zones', 'verification_checks', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'verification_checks' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Guarda el teléfono en formato internacional (+549…) cuando se puede interpretar.
     */
    protected function phone(): Attribute
    {
        return Attribute::make(set: fn (?string $value): ?string => Phone::normalize($value) ?? $value);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    public function verificationProgress(): string
    {
        return count($this->verification_checks ?? []).'/'.count(ProviderCheck::cases());
    }

    public function isFullyVerified(): bool
    {
        return count($this->verification_checks ?? []) === count(ProviderCheck::cases());
    }
}
