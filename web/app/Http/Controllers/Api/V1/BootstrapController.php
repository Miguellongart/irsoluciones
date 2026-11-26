<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PropertyType;
use App\Enums\Segment;
use App\Enums\TimeSlot;
use App\Enums\Urgency;
use App\Http\Controllers\Controller;
use App\Support\Faq;
use Illuminate\Http\JsonResponse;

/**
 * Todo lo que la app necesita al abrir: datos del negocio, opciones del formulario, límites y preguntas frecuentes.
 * Los datos vacíos en .env llegan como null y la app oculta el botón correspondiente.
 */
class BootstrapController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $options = fn (string $enum): array => collect($enum::cases())
            ->map(fn ($case): array => ['value' => $case->value, 'label' => $case->getLabel()])
            ->all();

        return response()->json([
            'data' => [
                'business' => [
                    'name' => config('irsoluciones.name'),
                    'tagline' => config('irsoluciones.tagline'),
                    'whatsapp' => config('irsoluciones.whatsapp') ?: null,
                    'whatsapp_message' => config('irsoluciones.whatsapp_message') ?: null,
                    'socials' => (object) config('irsoluciones.socials', []),
                    'email' => config('irsoluciones.email') ?: null,
                    'coverage' => config('irsoluciones.coverage') ?: null,
                    'hours' => config('irsoluciones.hours') ?: null,
                    'legal_reviewed' => config('irsoluciones.legal_reviewed'),
                ],
                'links' => [
                    'web' => route('home'),
                    'privacy' => route('legal.privacy'),
                    'terms' => route('legal.terms'),
                    'companies' => route('business.companies'),
                    'real_estate' => route('business.real-estate'),
                ],
                'limits' => [
                    'max_photos' => config('irsoluciones.max_photos'),
                    'max_photo_kb' => config('irsoluciones.max_photo_kb'),
                ],
                'options' => [
                    'segments' => $options(Segment::class),
                    'property_types' => $options(PropertyType::class),
                    'urgencies' => $options(Urgency::class),
                    'time_slots' => $options(TimeSlot::class),
                ],
                'faqs' => collect(Faq::general())->map(fn (array $faq): array => ['question' => $faq[0], 'answer' => $faq[1]])->all(),
            ],
        ]);
    }
}
