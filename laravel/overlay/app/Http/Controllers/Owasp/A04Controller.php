<?php

namespace App\Http\Controllers\Owasp;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// A04:2025 Cryptographic Failures (armazenamento de senhas)
class A04Controller
{
    public function vulneravel(Request $request): JsonResponse
    {
        // FALHA: MD5 é rápido e sem sal (o query builder ignora o cast do model)
        DB::table('users')->insert([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => md5($request->input('password')),
        ]);

        return response()->json(status: 201);
    }

    public function seguro(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        User::create([
            'name' => $dados['name'],
            'email' => $dados['email'],
            'password' => Hash::make($dados['password']), // sal e custo inclusos
        ]);

        return response()->json(status: 201);
    }
}
