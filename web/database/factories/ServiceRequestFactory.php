<?php

namespace Database\Factories;

use App\Enums\PropertyType;
use App\Enums\RequestStatus;
use App\Enums\Segment;
use App\Enums\Urgency;
use App\Models\ServiceRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRequest>
 */
class ServiceRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'status' => RequestStatus::Nuevo,
            'segment' => Segment::Hogar,
            'property_type' => PropertyType::Casa,
            'locality' => fake()->city(),
            'urgency' => Urgency::Programable,
            'description' => fake()->sentence(12),
            'contact_name' => fake()->name(),
            'phone' => fake()->numerify('11########'),
            'email' => fake()->safeEmail(),
            'privacy_accepted_at' => now(),
        ];
    }
}
