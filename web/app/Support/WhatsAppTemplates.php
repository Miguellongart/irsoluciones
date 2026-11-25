<?php

namespace App\Support;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Mensajes de WhatsApp listos para cada momento del pedido.
 * Se pueden editar acá; el panel los muestra según el estado de la solicitud.
 */
class WhatsAppTemplates
{
    /**
     * @return array<string, array{label: string, icon: string, to: 'cliente'|'prestador', message: string}>
     */
    public static function for(ServiceRequest $request): array
    {
        $request->loadMissing(['services', 'categories', 'provider']);

        $name = Str::before($request->contact_name, ' ');
        $summary = $request->summary();
        $tracking = 'Podés seguir tu pedido acá: '.route('orders.show', $request->public_token);
        $greeting = "Hola {$name}, te escribimos de ".config('irsoluciones.name')." por tu solicitud {$request->code}";

        $templates = [
            'contacto' => [
                'label' => 'Primer contacto',
                'icon' => 'heroicon-o-hand-raised',
                'to' => 'cliente',
                'message' => "{$greeting} ({$summary}). ¿Podemos hablar unos minutos para coordinar los detalles?",
            ],
            'mas_datos' => [
                'label' => 'Pedir fotos o más datos',
                'icon' => 'heroicon-o-camera',
                'to' => 'cliente',
                'message' => "{$greeting}. Para pasarte un presupuesto preciso, ¿nos podrías mandar fotos y algún detalle más del trabajo?",
            ],
        ];

        if ($request->quoted_amount !== null) {
            $amount = Number::currency((float) $request->quoted_amount, 'ARS', 'es_AR', 0);
            $templates['presupuesto'] = [
                'label' => 'Enviar presupuesto',
                'icon' => 'heroicon-o-document-currency-dollar',
                'to' => 'cliente',
                'message' => "{$greeting}. El presupuesto para {$summary} es de {$amount}. ¿Te parece bien para que coordinemos la visita?\n\n"
                    .($request->hasQuote() ? 'Podés ver y descargar el presupuesto acá: '.route('orders.quote', $request->public_token) : $tracking),
            ];
        }

        if (in_array($request->status, [RequestStatus::Confirmado, RequestStatus::Cotizado], true) || $request->provider) {
            $when = collect([
                $request->preferred_date?->format('d/m'),
                $request->time_slot?->getLabel(),
            ])->filter()->join(', ');

            $templates['visita'] = [
                'label' => 'Confirmar visita',
                'icon' => 'heroicon-o-calendar-days',
                'to' => 'cliente',
                'message' => "{$greeting}. ¡Confirmamos el trabajo!"
                    .($when ? " La visita queda para: {$when}." : '')
                    .($request->provider ? " Te va a atender {$request->provider->name}." : '')
                    ." Cualquier cambio avisanos por acá.\n\n{$tracking}",
            ];
        }

        if ($request->status === RequestStatus::Cerrado) {
            $templates['seguimiento'] = [
                'label' => 'Seguimiento post trabajo',
                'icon' => 'heroicon-o-face-smile',
                'to' => 'cliente',
                'message' => "{$greeting}. ¿Cómo salió el trabajo? Si quedó algo por resolver, avisanos por acá y lo vemos. ¡Gracias por elegirnos!",
            ];
        }

        if ($request->provider) {
            $templates['prestador'] = [
                'label' => 'Enviar trabajo al prestador',
                'icon' => 'heroicon-o-wrench-screwdriver',
                'to' => 'prestador',
                'message' => "Hola {$request->provider->name}, tenemos un trabajo de ".config('irsoluciones.name').":\n"
                    ."• Pedido: {$request->code}\n"
                    ."• Trabajo: {$summary}\n"
                    ."• Zona: {$request->locality}\n"
                    .'• Urgencia: '.$request->urgency->getLabel()."\n"
                    ."• Detalle: {$request->description}\n\n"
                    .'¿Lo podés tomar? Si confirmás, te pasamos los datos de contacto.',
            ];
        }

        return $templates;
    }

    public static function link(ServiceRequest $request, string $key): ?string
    {
        $template = static::for($request)[$key] ?? null;

        if (! $template) {
            return null;
        }

        $phone = $template['to'] === 'prestador' ? $request->provider?->phone : $request->phone;

        return WhatsApp::link($phone, $template['message']);
    }
}
