<?php

namespace App\Support;

/**
 * Teléfonos argentinos en formato internacional para WhatsApp: +549 + 10 dígitos.
 *
 * Acepta cómo escribe la gente: "11 2345-6789", "011 15 2345-6789", "0351 15 555-1234",
 * "+54 9 11 2345 6789", "5491123456789". El número nacional siempre tiene 10 dígitos
 * (código de área sin 0 + número sin 15).
 */
class Phone
{
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $input);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '54') && strlen($digits) >= 12) {
            $digits = substr($digits, 2);

            if (str_starts_with($digits, '9') && strlen($digits) === 11) {
                $digits = substr($digits, 1);
            }
        }

        $digits = ltrim($digits, '0');

        if (strlen($digits) === 12) {
            $digits = static::removeMobilePrefix($digits) ?? $digits;
        }

        if (strlen($digits) !== 10) {
            return null;
        }

        return '+549'.$digits;
    }

    /**
     * Quita el "15" que va después del código de área (de 2, 3 o 4 dígitos).
     */
    private static function removeMobilePrefix(string $digits): ?string
    {
        foreach ([2, 3, 4] as $areaLength) {
            if (substr($digits, $areaLength, 2) === '15') {
                return substr($digits, 0, $areaLength).substr($digits, $areaLength + 2);
            }
        }

        return null;
    }

    /**
     * Versión legible: "+54 9 11 2345-6789".
     */
    public static function format(?string $phone): string
    {
        $normalized = static::normalize($phone);

        if ($normalized === null) {
            return (string) $phone;
        }

        $national = substr($normalized, 4);
        $areaLength = str_starts_with($national, '11') ? 2 : (in_array(substr($national, 0, 3), ['221', '223', '261', '291', '341', '342', '343', '351', '358', '362', '370', '376', '379', '381', '385', '387', '388'], true) ? 3 : 4);
        $area = substr($national, 0, $areaLength);
        $local = substr($national, $areaLength);

        return '+54 9 '.$area.' '.substr($local, 0, -4).'-'.substr($local, -4);
    }
}
