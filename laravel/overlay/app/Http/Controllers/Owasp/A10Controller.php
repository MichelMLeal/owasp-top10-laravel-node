<?php

namespace App\Http\Controllers\Owasp;

use App\Models\Conta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// A10:2025 Mishandling of Exceptional Conditions (transferência pela metade)
class A10Controller
{
    public function vulneravel(Request $request): JsonResponse
    {
        $valor = (int) $request->input('valor');

        Conta::whereKey($request->input('de'))->decrement('saldo', $valor);

        // FALHA: se o destino não existir, o débito já foi gravado
        $destino = Conta::find($request->input('para')) ?? abort(404, 'Conta não encontrada');
        $destino->increment('saldo', $valor);

        return response()->json(status: 201);
    }

    public function seguro(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'de' => ['required', 'integer'],
            'para' => ['required', 'integer', 'different:de'],
            'valor' => ['required', 'integer', 'min:1'],
        ]);

        // Tudo ou nada: qualquer exceção aqui dentro desfaz o que já foi feito
        DB::transaction(function () use ($dados) {
            $origem = Conta::lockForUpdate()->find($dados['de']) ?? abort(404, 'Conta não encontrada');
            abort_if($origem->saldo < $dados['valor'], 422, 'Saldo insuficiente');
            $origem->decrement('saldo', $dados['valor']);

            $destino = Conta::lockForUpdate()->find($dados['para']) ?? abort(404, 'Conta não encontrada');
            $destino->increment('saldo', $dados['valor']);
        }, attempts: 3);

        return response()->json(status: 201);
    }
}
