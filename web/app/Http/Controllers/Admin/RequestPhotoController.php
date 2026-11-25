<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RequestPhoto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RequestPhotoController extends Controller
{
    /**
     * Las fotos viven en el disco privado. Solo las ve quien puede ver la solicitud en el panel:
     * administración y operadores todas, el técnico las de sus trabajos y el cliente las de sus pedidos.
     */
    public function show(RequestPhoto $photo): StreamedResponse
    {
        Gate::authorize('view', $photo->serviceRequest);

        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->response($photo->path, headers: [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
