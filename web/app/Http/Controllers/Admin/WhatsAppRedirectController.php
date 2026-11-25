<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventType;
use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Support\WhatsAppTemplates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WhatsAppRedirectController extends Controller
{
    /**
     * Registra el mensaje en el historial y abre WhatsApp con el texto listo.
     * Solo administración y operadores: el enlace lleva el teléfono y los datos del cliente.
     */
    public function __invoke(Request $request, ServiceRequest $serviceRequest, string $template): RedirectResponse
    {
        abort_unless($request->user()?->isStaff(), 403);
        Gate::authorize('view', $serviceRequest);

        $templates = WhatsAppTemplates::for($serviceRequest);
        $url = WhatsAppTemplates::link($serviceRequest, $template);

        abort_if($url === null, 404);

        $serviceRequest->events()->create([
            'type' => EventType::WhatsApp,
            'body' => $templates[$template]['label'].' ('.$templates[$template]['to'].')',
        ]);

        return redirect()->away($url);
    }
}
