<?php

namespace App\Notifications;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

class ClientStatusChanged extends Notification
{
    use Queueable;

    /**
     * Estados que generan un aviso al cliente.
     */
    public const NOTIFIABLE = [RequestStatus::Cotizado, RequestStatus::Confirmado, RequestStatus::Cerrado, RequestStatus::Cancelado];

    public function __construct(public ServiceRequest $serviceRequest) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $request = $this->serviceRequest;
        $status = $request->status;

        $mail = (new MailMessage)
            ->subject("Tu solicitud {$request->code}: {$status->getLabel()}")
            ->greeting('¡Hola '.Str::before($request->contact_name, ' ').'!')
            ->line($status->clientMessage());

        if ($status === RequestStatus::Cotizado && $request->quoted_amount !== null) {
            $mail->line('**Presupuesto:** '.Number::currency((float) $request->quoted_amount, 'ARS', 'es_AR', 0))
                ->line('[Ver y descargar el presupuesto]('.route('orders.quote', $request->public_token).')');
        }

        if ($status === RequestStatus::Cancelado && filled($request->cancel_reason)) {
            $mail->line("**Motivo:** {$request->cancel_reason}");
        }

        return $mail
            ->action('Ver mi pedido', route('orders.show', $request->public_token))
            ->salutation('Saludos, el equipo de '.config('irsoluciones.name'));
    }
}
