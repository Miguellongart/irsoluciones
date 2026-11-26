<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use PDOException;

/**
 * Datos de contacto y redes del negocio que se editan desde el panel («Configuración → Datos del negocio»).
 *
 * Lo guardado en el panel pisa a los valores del .env. Se vuelca sobre config('irsoluciones.*') al arrancar,
 * así la web, el presupuesto, el JSON-LD, /llms.txt y la API de la app leen siempre lo mismo.
 */
class BusinessInfo
{
    public const SOCIAL_NETWORKS = [
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'tiktok' => 'TikTok',
        'youtube' => 'YouTube',
        'linkedin' => 'LinkedIn',
        'x' => 'X',
    ];

    private const TEXT_FIELDS = ['whatsapp', 'whatsapp_message', 'email', 'hours', 'coverage'];

    public static function apply(): void
    {
        try {
            $stored = Setting::allValues();
        } catch (QueryException|PDOException) {
            // Instalación nueva sin migrar o base caída: quedan los valores del .env.
            return;
        }

        foreach (self::TEXT_FIELDS as $field) {
            if (array_key_exists($field, $stored)) {
                config(['irsoluciones.'.$field => self::clean($stored[$field])]);
            }
        }

        if (array_key_exists('whatsapp_button', $stored)) {
            config(['irsoluciones.whatsapp_button' => $stored['whatsapp_button'] === '1']);
        }

        $socials = [];

        foreach (array_keys(self::SOCIAL_NETWORKS) as $network) {
            if ($url = self::clean($stored['social_'.$network] ?? null)) {
                $socials[$network] = $url;
            }
        }

        config([
            'irsoluciones.socials' => $socials,
            'irsoluciones.same_as' => array_values(array_unique([...config('irsoluciones.same_as', []), ...array_values($socials)])),
        ]);
    }

    /**
     * Valores actuales para el formulario del panel (incluye los que vienen del .env).
     *
     * @return array<string, mixed>
     */
    public static function current(): array
    {
        $values = [
            'whatsapp_button' => (bool) config('irsoluciones.whatsapp_button'),
        ];

        foreach (self::TEXT_FIELDS as $field) {
            $values[$field] = config('irsoluciones.'.$field);
        }

        foreach (array_keys(self::SOCIAL_NETWORKS) as $network) {
            $values['social_'.$network] = config('irsoluciones.socials.'.$network);
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function save(array $data): void
    {
        $values = ['whatsapp_button' => ! empty($data['whatsapp_button']) ? '1' : '0'];

        foreach (self::TEXT_FIELDS as $field) {
            $values[$field] = self::clean($data[$field] ?? null);
        }

        // Se guarda solo con dígitos (5491123456789), como lo espera wa.me.
        if ($values['whatsapp'] !== null) {
            $values['whatsapp'] = ltrim(Phone::normalize($values['whatsapp']) ?? $values['whatsapp'], '+');
        }

        foreach (array_keys(self::SOCIAL_NETWORKS) as $network) {
            $values['social_'.$network] = self::clean($data['social_'.$network] ?? null);
        }

        Setting::putMany($values);
        self::apply();
    }

    private static function clean(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
