<?php

namespace App\Notifications;

use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\ServiceRequest;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewServiceRequest extends Notification
{
    use Queueable;

    public function __construct(public ServiceRequest $serviceRequest) {}

    /**
     * Usuarios del panel: campanita de Filament. Correo de aviso (IRS_NOTIFY_EMAIL): mail.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? ['mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $request = $this->serviceRequest->loadMissing(['services', 'categories']);

        return (new MailMessage)
            ->subject("Nueva solicitud {$request->code}".($request->urgency->value === 'urgente' ? ' · URGENTE' : ''))
            ->greeting('Nueva solicitud recibida')
            ->line('Pedido: '.$request->summary())
            ->line("Localidad: {$request->locality}")
            ->line('Urgencia: '.$request->urgency->getLabel())
            ->action('Ver en el panel', ServiceRequestResource::getUrl('edit', ['record' => $request]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $request = $this->serviceRequest->loadMissing(['services', 'categories']);

        return FilamentNotification::make()
            ->title("Nueva solicitud {$request->code}")
            ->body($request->summary().' · '.$request->locality)
            ->icon('heroicon-o-inbox-arrow-down')
            ->iconColor($request->urgency->value === 'urgente' ? 'danger' : 'info')
            ->actions([
                Action::make('ver')
                    ->label('Ver solicitud')
                    ->url(ServiceRequestResource::getUrl('edit', ['record' => $request]))
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }
}
