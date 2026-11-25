<?php

use App\Http\Controllers\Api\V1\BootstrapController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\ServiceRequestController;
use Illuminate\Support\Facades\Route;

/*
 * API pública para la app móvil (Expo). Sin sesión: los pedidos se consultan por token o por número + teléfono.
 */
Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    Route::get('/bootstrap', BootstrapController::class)->name('bootstrap');
    Route::get('/categories', [CatalogController::class, 'index'])->name('categories.index');
    Route::get('/search', [CatalogController::class, 'search'])->name('search');
    Route::post('/requests', [ServiceRequestController::class, 'store'])->name('requests.store');
    Route::post('/requests/lookup', [ServiceRequestController::class, 'lookup'])->name('requests.lookup');
    Route::get('/requests/{token}', [ServiceRequestController::class, 'show'])->name('requests.show')->where('token', '[0-9A-HJKMNP-TV-Z]{26}');
});
