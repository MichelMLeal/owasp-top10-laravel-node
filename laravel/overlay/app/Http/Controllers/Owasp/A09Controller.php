<?php

namespace App\Http\Controllers\Owasp;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

// A09:2025 Security Logging and Alerting Failures
class A09Controller
{
    private const LIMITE_PARA_ALERTA = 5;

    public function vulneravel(Request $request): JsonResponse
    {
        if (! Auth::validate($request->only('email', 'password'))) {
            // FALHA: grava a senha, aceita quebra de linha e não alerta ninguém
            Log::info("Falha de login: {$request->input('email')} senha={$request->input('password')}");

            return response()->json(['message' => 'E-mail ou senha inválidos'], 401);
        }

        return response()->json(['ok' => true]);
    }

    public function seguro(Request $request): JsonResponse
    {
        if (! Auth::validate($request->only('email', 'password'))) {
            // Remove quebras de linha para impedir linhas forjadas no log
            $email = str_replace(["\r", "\n"], ' ', substr((string) $request->input('email'), 0, 254));
            $contexto = ['email' => $email, 'ip' => $request->ip()];

            Log::warning('login_falhou', $contexto); // sem a senha

            if (RateLimiter::hit('falhas:'.$email, 900) === self::LIMITE_PARA_ALERTA) {
                // Em produção, envie o nível critical para um canal que alguém acompanhe
                Log::critical('possivel_forca_bruta', $contexto);
            }

            return response()->json(['message' => 'E-mail ou senha inválidos'], 401);
        }

        return response()->json(['ok' => true]);
    }
}
