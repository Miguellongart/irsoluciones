<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Estado público de una solicitud: los mismos datos que la página /pedidos/{token}.
 * Nunca incluye teléfono, correo, dirección, montos internos ni notas.
 *
 * @mixin ServiceRequest
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $whatsapp = config('irsoluciones.whatsapp');

        return [
            'code' => $this->code,
            'token' => $this->public_token,
            'first_name' => str($this->contact_name)->before(' ')->toString(),
            'created_at' => $this->created_at->toIso8601String(),
            'summary' => $this->summary(),
            'locality' => $this->locality,
            'segment' => $this->segment->value,
            'urgency' => ['value' => $this->urgency->value, 'label' => $this->urgency->getLabel()],
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->getLabel(),
                'message' => $this->status->clientMessage(),
                'is_cancelled' => $this->status === RequestStatus::Cancelado,
            ],
            'steps' => collect([RequestStatus::Nuevo, RequestStatus::Cotizado, RequestStatus::Confirmado, RequestStatus::Cerrado])
                ->map(fn (RequestStatus $status): array => ['value' => $status->value, 'label' => $status->getLabel()])
                ->all(),
            'quote' => $this->hasQuote() ? [
                'amount' => (float) $this->quoted_amount,
                'url' => route('orders.quote', $this->public_token),
            ] : null,
            'web_url' => route('orders.show', $this->public_token),
            'whatsapp_url' => $whatsapp ? WhatsApp::link($whatsapp, 'Hola, consulto por mi solicitud '.$this->code.'.') : null,
        ];
    }
}
