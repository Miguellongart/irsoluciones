<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'keywords',
        'risk_warning', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Service $service): void {
            if (blank($service->slug)) {
                $service->slug = static::uniqueSlug($service->name);
            }

            $category = Category::find($service->category_id);

            $service->search_text = static::normalize(implode(' ', array_filter([
                $service->name,
                $service->keywords,
                $service->description,
                $category?->name,
                $category?->keywords,
            ])));
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function serviceRequests(): BelongsToMany
    {
        return $this->belongsToMany(ServiceRequest::class, 'service_request_service');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Busca por palabras, sin importar tildes ni mayúsculas: todas las palabras deben aparecer.
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $words = array_filter(explode(' ', static::normalize((string) $term)), fn (string $word): bool => mb_strlen($word) >= 2);

        foreach ($words as $word) {
            $query->where('search_text', 'like', '%'.static::stem($word).'%');
        }
    }

    /**
     * Minúsculas y sin tildes ("Plomería" → "plomeria"). Conserva la ñ.
     */
    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = strtr($text, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'à' => 'a', 'è' => 'e']);
        $text = preg_replace('/[^a-z0-9ñ\s]/u', ' ', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }

    /**
     * Quita plurales simples para que "canillas" encuentre "canilla".
     */
    public static function stem(string $word): string
    {
        if (mb_strlen($word) > 4 && str_ends_with($word, 'es')) {
            return mb_substr($word, 0, -2);
        }

        if (mb_strlen($word) > 3 && str_ends_with($word, 's')) {
            return mb_substr($word, 0, -1);
        }

        return $word;
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
