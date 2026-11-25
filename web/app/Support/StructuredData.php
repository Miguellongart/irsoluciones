<?php

namespace App\Support;

/**
 * Datos estructurados (schema.org) compartidos entre páginas.
 * Solo usa datos reales de config/irsoluciones.php: si un dato no está cargado, no se publica.
 */
class StructuredData
{
    public static function organizationId(): string
    {
        return rtrim(route('home'), '/').'/#organization';
    }

    public static function websiteId(): string
    {
        return rtrim(route('home'), '/').'/#website';
    }

    /**
     * @return array<string, mixed>
     */
    public static function organization(): array
    {
        $whatsapp = config('irsoluciones.whatsapp');

        return array_filter([
            '@type' => 'HomeAndConstructionBusiness',
            '@id' => self::organizationId(),
            'name' => config('irsoluciones.name'),
            'slogan' => config('irsoluciones.tagline'),
            'description' => 'Coordinamos servicios para el hogar, la empresa y la inmobiliaria con prestadores independientes verificados: plomería, electricidad, gas, pintura, techos y más.',
            'url' => route('home'),
            'logo' => asset('brand/logo-600.png'),
            'image' => asset('brand/og-image.jpg'),
            'telephone' => $whatsapp ? '+'.$whatsapp : null,
            'email' => config('irsoluciones.email'),
            'areaServed' => config('irsoluciones.coverage'),
            'sameAs' => config('irsoluciones.same_as') ?: null,
            'knowsLanguage' => 'es-AR',
        ]);
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $faqs
     * @return array<string, mixed>
     */
    public static function faqPage(array $faqs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq): array => [
                '@type' => 'Question',
                'name' => $faq[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]],
            ], $faqs),
        ];
    }
}
