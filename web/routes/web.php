<?php

use App\Http\Controllers\Admin\RequestPhotoController;
use App\Http\Controllers\Admin\WhatsAppRedirectController;
use App\Http\Controllers\LlmsController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ServicePageController;
use App\Http\Controllers\SitemapController;
use App\Livewire\Catalog;
use App\Livewire\RequestForm;
use App\Livewire\TrackRequest;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/servicios', Catalog::class)->name('services');
Route::get('/servicios/{category:slug}', Catalog::class)->name('services.category');
Route::get('/servicios/{category:slug}/{service:slug}', [ServicePageController::class, 'show'])->name('services.show')->scopeBindings();
Route::post('/servicios/elegir/{service}', [ServicePageController::class, 'select'])->name('services.select');
Route::get('/solicitar', RequestForm::class)->name('request.create');
Route::get('/pedidos', TrackRequest::class)->name('orders');
Route::get('/pedidos/{token}', [OrderController::class, 'show'])->name('orders.show')->where('token', '[0-9A-HJKMNP-TV-Z]{26}');
Route::get('/pedidos/{token}/presupuesto', [OrderController::class, 'quote'])->name('orders.quote')->where('token', '[0-9A-HJKMNP-TV-Z]{26}');
Route::get('/empresas', [PageController::class, 'companies'])->name('business.companies');
Route::get('/inmobiliarias', [PageController::class, 'realEstate'])->name('business.real-estate');
Route::get('/ayuda', [PageController::class, 'help'])->name('help');
Route::get('/perfil', [PageController::class, 'profile'])->name('profile');
Route::get('/privacidad', [PageController::class, 'privacy'])->name('legal.privacy');
Route::get('/terminos', [PageController::class, 'terms'])->name('legal.terms');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/llms.txt', LlmsController::class)->name('llms');

Route::middleware('auth')->group(function () {
    Route::get('/admin/fotos/{photo}', [RequestPhotoController::class, 'show'])->name('admin.photos.show');
    Route::get('/admin/whatsapp/{serviceRequest}/{template}', WhatsAppRedirectController::class)->name('admin.whatsapp');
});
