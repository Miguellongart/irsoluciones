<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreServiceRequestRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Support\ServiceRequestIntake;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ServiceRequestController extends Controller
{
    /**
     * Envía una solicitud desde la app (multipart si lleva fotos). Origen: «app».
     */
    public function store(StoreServiceRequestRequest $request): JsonResponse
    {
        $data = $request->validated();

        ServiceRequestIntake::ensureNotFlooding($data['phone'], $request->ip());

        $serviceRequest = ServiceRequestIntake::create(
            $data,
            Service::whereIn('id', $data['services'] ?? [])->whereHas('category', fn ($query) => $query->active())->get(),
            Category::active()->whereIn('id', $data['categories'] ?? [])->ordered()->get(),
            $request->file('photos', []),
            'app',
            $request->ip(),
        );

        return (new OrderResource($serviceRequest->refresh()->load(['services', 'categories'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Estado de una solicitud por su token (ULID imposible de adivinar).
     */
    public function show(string $token): OrderResource
    {
        return new OrderResource(
            ServiceRequest::with(['services', 'categories'])->where('public_token', $token)->firstOrFail(),
        );
    }

    /**
     * Busca una solicitud por número y teléfono, como «Pedidos» en la web.
     */
    public function lookup(Request $request): OrderResource
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:30'],
        ], [
            'code.required' => 'Ingresá el número de solicitud.',
            'phone.required' => 'Ingresá el teléfono que usaste en la solicitud.',
        ]);

        $rateKey = 'track-request:'.$request->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            throw ValidationException::withMessages(['code' => 'Demasiados intentos. Probá de nuevo en unos minutos.']);
        }

        RateLimiter::hit($rateKey, 600);

        $serviceRequest = ServiceRequest::findForTracking($validated['code'], $validated['phone'])
            ?? throw ValidationException::withMessages(['code' => 'No encontramos una solicitud con ese número y teléfono.']);

        return new OrderResource($serviceRequest->load(['services', 'categories']));
    }
}
