<?php

namespace App\Notifications;

use App\Models\ServiceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class ClientRequestReceived extends Notification
{
    use Queueable;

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
        $request = $this->serviceRequest->loadMissing(['services', 'categories']);

        return (new MailMessage)
            ->subject("Recibimos tu solicitud {$request->code}")
            ->greeting('¡Hola '.Str::before($request->contact_name, ' ').'!')
            ->line('Recibimos tu pedido y te vamos a contactar para coordinar.')
            ->line("**Número de solicitud:** {$request->code}")
            ->line("**Pedido:** {$request->summary()}")
            ->line("**Localidad:** {$request->locality}")
            ->action('Ver el estado de mi pedido', route('orders.show', $request->public_token))
            ->line('Guardá este correo: con el número de solicitud podés consultar el estado cuando quieras.')
            ->salutation('Saludos, el equipo de '.config('irsoluciones.name'));
    }
}
