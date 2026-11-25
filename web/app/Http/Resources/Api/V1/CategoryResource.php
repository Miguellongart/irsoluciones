<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'short_name' => str($this->name)->before(',')->toString(),
            'slug' => $this->slug,
            'icon' => $this->icon ?: 'wrench',
            'description' => $this->description,
            'risk_warning' => $this->risk_warning,
            'url' => route('services.category', $this->resource),
            'services' => ServiceResource::collection($this->whenLoaded('services')),
        ];
    }
}
