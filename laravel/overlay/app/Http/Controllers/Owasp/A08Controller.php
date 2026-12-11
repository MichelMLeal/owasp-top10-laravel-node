<?php

namespace App\Http\Controllers\Owasp;

use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

// A08:2025 Software or Data Integrity Failures (webhook sem assinatura)
class A08Controller
{
    private const TOLERANCIA_SEGUNDOS = 300;

    public function vulneravel(Request $request): JsonResponse
    {
        // FALHA: qualquer pessoa consegue marcar um pedido como pago
        Pedido::findOrFail($request->input('pedido_id'))
            ->update(['status' => $request->input('status')]);

        return response()->json(['ok' => true]);
    }

    public function seguro(Request $request): JsonResponse
    {
        $segredo = config('owasp.webhook_secret');
        abort_if(blank($segredo), 500); // sem segredo, não aceita nada

        $timestamp = (int) $request->header('X-Timestamp');
        abort_if(abs(time() - $timestamp) > self::TOLERANCIA_SEGUNDOS, 401);

        // A assinatura é calculada sobre o corpo original
        $esperada = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $segredo);
        abort_unless(hash_equals($esperada, (string) $request->header('X-Assinatura')), 401);

        $dados = $request->validate([
            'id' => ['required', 'string'],
            'pedido_id' => ['required', 'integer'],
            'status' => ['required', 'in:pago,cancelado'],
        ]);

        // Cache::add só grava se a chave não existir: bloqueia reenvio
        if (! Cache::add('webhook:'.$dados['id'], true, now()->addDay())) {
            return response()->json(['duplicado' => true]);
        }

        Pedido::findOrFail($dados['pedido_id'])->update(['status' => $dados['status']]);

        return response()->json(['ok' => true]);
    }
}
