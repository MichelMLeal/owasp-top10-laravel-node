<?php

namespace App\Http\Controllers\Owasp;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

// A07:2025 Authentication Failures (força bruta e enumeração)
class A07Controller
{
    public function vulneravel(Request $request): JsonResponse
    {
        // FALHA: tentativas ilimitadas e mensagens que revelam quem tem conta
        $user = User::where('email', $request->input('email'))->first();

        if (! $user) {
            return response()->json(['message' => 'Usuário não existe'], 404);
        }
        if (! Hash::check($request->input('password'), $user->password)) {
            return response()->json(['message' => 'Senha incorreta'], 401);
        }

        return response()->json(['ok' => true]);
    }

    // Seguro: a rota usa o middleware throttle:login (ver AppServiceProvider)
    public function seguro(Request $request): JsonResponse
    {
        $credenciais = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Mesma resposta para conta inexistente e senha errada
        if (! Auth::validate($credenciais)) {
            return response()->json(['message' => 'E-mail ou senha inválidos'], 401);
        }

        return response()->json(['ok' => true]);
    }
}
