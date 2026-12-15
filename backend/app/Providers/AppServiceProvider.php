<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Limite por IP nas rotas de login (proteção contra força bruta, junto com o bloqueio por usuário).
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(config('movy.limite_login'))
            ->by($request->ip())
            ->response(fn () => response()->json(['erro' => 'Muitas tentativas. Aguarde um minuto.'], 429)));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(300)->by($request->ip()));
    }
}
