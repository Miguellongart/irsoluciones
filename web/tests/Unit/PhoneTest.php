<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: ?string}>
     */
    public static function phones(): array
    {
        return [
            'CABA simple' => ['11 2345-6789', '+5491123456789'],
            'CABA con 0 y 15' => ['011 15 2345-6789', '+5491123456789'],
            'CABA con 15 sin 0' => ['11 15 2345 6789', '+5491123456789'],
            'Internacional con 9' => ['+54 9 11 2345-6789', '+5491123456789'],
            'Internacional sin 9' => ['+54 11 2345 6789', '+5491123456789'],
            'Pegado con 549' => ['5491123456789', '+5491123456789'],
            'Córdoba con 0 y 15' => ['0351 15 555-1234', '+5493515551234'],
            'Interior área de 4' => ['02284 15 41-2345', '+5492284412345'],
            'Con paréntesis' => ['(011) 4567-8901', '+5491145678901'],
            'Sin código de área' => ['4567-8901', null],
            'Demasiado corto' => ['123', null],
            'Vacío' => ['', null],
        ];
    }

    #[DataProvider('phones')]
    public function test_it_normalizes_argentine_numbers(string $input, ?string $expected): void
    {
        $this->assertSame($expected, Phone::normalize($input));
    }

    public function test_it_formats_for_humans(): void
    {
        $this->assertSame('+54 9 11 2345-6789', Phone::format('011 15 2345-6789'));
        $this->assertSame('+54 9 351 555-1234', Phone::format('0351 15 555-1234'));
    }
}
