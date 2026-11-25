<?php

namespace App\Livewire;

use App\Models\ServiceRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Mis pedidos')]
class TrackRequest extends Component
{
    public string $code = '';

    public string $phone = '';

    public function find(): void
    {
        $this->validate([
            'code' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:30'],
        ], [
            'code.required' => 'Ingresá el número de solicitud.',
            'phone.required' => 'Ingresá el teléfono que usaste en la solicitud.',
        ]);

        $rateKey = 'track-request:'.request()->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $this->addError('code', 'Demasiados intentos. Probá de nuevo en unos minutos.');

            return;
        }

        RateLimiter::hit($rateKey, 600);

        $serviceRequest = ServiceRequest::findForTracking($this->code, $this->phone);

        if (! $serviceRequest) {
            $this->addError('code', 'No encontramos una solicitud con ese número y teléfono.');

            return;
        }

        $this->redirectRoute('orders.show', ['token' => $serviceRequest->public_token]);
    }

    public function render(): View
    {
        return view('livewire.track-request')->layoutData(['noindex' => true]);
    }
}
