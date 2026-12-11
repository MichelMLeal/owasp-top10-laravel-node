<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // A02: rede de proteção contra APP_DEBUG=true esquecido em produção
        if ($this->app->isProduction()) {
            config(['app.debug' => false]);
        }

        // A07: dois limites no login, contando apenas as falhas
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));
            $falhou = fn (Response $response) => $response->getStatusCode() === 401;

            return [
                Limit::perMinute(20)->by('ip:'.$request->ip())->after($falhou),
                Limit::perMinute(5)->by('conta:'.$email.'|'.$request->ip())->after($falhou),
            ];
        });

        $this->loadRoutesFrom(base_path('routes/owasp.php'));
    }
}
