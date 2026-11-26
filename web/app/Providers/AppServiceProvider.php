<?php

namespace App\Providers;

use App\Support\BusinessInfo;
use App\Support\LoginProtection;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // API de la app: límite generoso por IP (en Argentina muchos celulares comparten IP).
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));

        // Web, panel y Livewire: frena bots y consultas masivas sin molestar a una persona navegando.
        // Con sesión iniciada cuenta por usuario, así varios operadores en la misma oficina no se bloquean entre sí.
        RateLimiter::for('web', fn (Request $request): Limit => Limit::perMinute(300)->by($request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip()));

        // WhatsApp, contacto y redes editados desde el panel pisan a los del .env.
        BusinessInfo::apply();

        Event::listen(Failed::class, [LoginProtection::class, 'recordFailure']);
        Event::listen(Login::class, [LoginProtection::class, 'recordLogin']);
    }
}
