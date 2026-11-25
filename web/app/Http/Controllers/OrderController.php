<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Estado público de una solicitud. El token es un ULID imposible de adivinar,
     * y la página muestra solo datos mínimos (sin teléfono, correo ni dirección).
     */
    public function show(Request $request, string $token): View
    {
        $serviceRequest = ServiceRequest::with(['services.category', 'categories'])
            ->where('public_token', $token)
            ->firstOrFail();

        return view('pages.order', [
            'order' => $serviceRequest,
            'isNew' => $request->boolean('nueva'),
        ]);
    }

    /**
     * Presupuesto imprimible (se guarda como PDF desde el navegador).
     * Muestra el nombre y la localidad, nunca teléfono, correo ni dirección.
     */
    public function quote(string $token): View
    {
        $serviceRequest = ServiceRequest::with(['services', 'categories'])
            ->where('public_token', $token)
            ->firstOrFail();

        abort_unless($serviceRequest->hasQuote(), 404);

        return view('pages.quote', ['order' => $serviceRequest]);
    }
}
