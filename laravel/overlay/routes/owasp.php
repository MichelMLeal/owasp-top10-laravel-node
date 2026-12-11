<?php

use App\Http\Controllers\Owasp;
use App\Http\Middleware\CabecalhosDeSeguranca;
use Illuminate\Support\Facades\Route;

// As rotas /vulneravel existem só para estudo: fora de local/testing, nada é registrado.
if (! app()->environment(['local', 'testing'])) {
    return;
}

Route::middleware('api')->group(function () {
    Route::middleware('auth')->group(function () {
        Route::get('/vulneravel/a01/pedidos/{pedido}', [Owasp\A01Controller::class, 'vulneravel']);
        Route::get('/seguro/a01/pedidos/{pedido}', [Owasp\A01Controller::class, 'seguro']);

        Route::post('/vulneravel/a06/reservas', [Owasp\A06Controller::class, 'vulneravel']);
        Route::post('/seguro/a06/reservas', [Owasp\A06Controller::class, 'seguro']);
    });

    Route::get('/vulneravel/a02/relatorio', [Owasp\A02Controller::class, 'vulneravel']);
    Route::get('/seguro/a02/relatorio', [Owasp\A02Controller::class, 'seguro'])
        ->middleware(CabecalhosDeSeguranca::class);

    Route::post('/vulneravel/a04/usuarios', [Owasp\A04Controller::class, 'vulneravel']);
    Route::post('/seguro/a04/usuarios', [Owasp\A04Controller::class, 'seguro']);

    Route::get('/vulneravel/a05/usuarios', [Owasp\A05Controller::class, 'vulneravel']);
    Route::get('/seguro/a05/usuarios', [Owasp\A05Controller::class, 'seguro']);

    Route::post('/vulneravel/a07/login', [Owasp\A07Controller::class, 'vulneravel']);
    Route::post('/seguro/a07/login', [Owasp\A07Controller::class, 'seguro'])
        ->middleware('throttle:login');

    Route::post('/vulneravel/a08/webhook', [Owasp\A08Controller::class, 'vulneravel']);
    Route::post('/seguro/a08/webhook', [Owasp\A08Controller::class, 'seguro']);

    Route::post('/vulneravel/a09/login', [Owasp\A09Controller::class, 'vulneravel']);
    Route::post('/seguro/a09/login', [Owasp\A09Controller::class, 'seguro']);

    Route::post('/vulneravel/a10/transferencias', [Owasp\A10Controller::class, 'vulneravel']);
    Route::post('/seguro/a10/transferencias', [Owasp\A10Controller::class, 'seguro']);
});
