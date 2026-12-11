<?php

namespace App\Http\Controllers\Owasp;

use App\Models\Reserva;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// A06:2025 Insecure Design (regra de negócio ausente)
class A06Controller
{
    private const LIMITE_POR_USUARIO = 6;

    public function vulneravel(Request $request): JsonResponse
    {
        // FALHA: sem limite nem validação; aceita 100 ou -5
        Reserva::create([
            'user_id' => $request->user()->id,
            'quantidade' => $request->input('quantidade'),
        ]);

        return response()->json(status: 201);
    }

    public function seguro(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'quantidade' => ['required', 'integer', 'min:1', 'max:'.self::LIMITE_POR_USUARIO],
        ]);
        $userId = $request->user()->id;

        DB::transaction(function () use ($dados, $userId) {
            // Lock no usuário: duas requisições simultâneas não furam o limite
            User::whereKey($userId)->lockForUpdate()->first();

            $jaReservados = (int) Reserva::where('user_id', $userId)->sum('quantidade');

            abort_if(
                $jaReservados + $dados['quantidade'] > self::LIMITE_POR_USUARIO,
                422,
                'Limite de '.self::LIMITE_POR_USUARIO.' por pessoa',
            );

            Reserva::create(['user_id' => $userId, 'quantidade' => $dados['quantidade']]);
        });

        return response()->json(status: 201);
    }
}
