<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Service;
use App\Support\ServiceSelection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ServicePageController extends Controller
{
    /**
     * Página indexable de un servicio: /servicios/{categoria}/{servicio}.
     */
    public function show(Category $category, Service $service): View
    {
        abort_unless($category->is_active, 404);

        return view('pages.service', [
            'category' => $category,
            'service' => $service,
            'related' => $category->services()->whereKeyNot($service->id)->limit(8)->get(),
            'isSelected' => in_array($service->id, ServiceSelection::ids(), true),
        ]);
    }

    /**
     * Agrega el servicio a la selección y sigue al formulario o vuelve a la categoría.
     */
    public function select(Request $request, Service $service): RedirectResponse
    {
        ServiceSelection::add($service->id);

        if ($request->input('then') === 'browse') {
            return redirect()->route('services.category', $service->category)
                ->with('status', '«'.$service->name.'» quedó agregado a tu pedido.');
        }

        return redirect()->route('request.create');
    }
}
