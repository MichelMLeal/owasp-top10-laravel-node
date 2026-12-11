<?php

namespace App\Http\Controllers\Owasp;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// A05:2025 Injection (SQL Injection)
class A05Controller
{
    public function vulneravel(Request $request): JsonResponse
    {
        // FALHA: o framework não protege SQL concatenado
        $email = $request->query('email');

        return response()->json(
            DB::select("SELECT name, email FROM users WHERE email = '{$email}'")
        );
    }

    public function seguro(Request $request): JsonResponse
    {
        $dados = $request->validate(['email' => ['required', 'string', 'max:254']]);

        // O Eloquent envia o valor como parâmetro, separado do SQL
        return response()->json(
            User::where('email', $dados['email'])->get(['name', 'email'])
        );
    }
}
