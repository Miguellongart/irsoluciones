<?php

namespace App\Livewire\Concerns;

use App\Support\ServiceRequestIntake;

/**
 * Campo trampa + límites por teléfono e IP para formularios públicos.
 * En Argentina muchos celulares comparten IP (CGNAT): el límite fuerte es por teléfono.
 */
trait ProtectsAgainstSpam
{
    /**
     * Campo invisible: las personas no lo ven, los bots lo completan.
     */
    public string $website = '';

    protected function isBot(): bool
    {
        return $this->website !== '';
    }

    protected function ensureNotFlooding(string $phone): void
    {
        ServiceRequestIntake::ensureNotFlooding($phone, request()->ip());
    }
}
