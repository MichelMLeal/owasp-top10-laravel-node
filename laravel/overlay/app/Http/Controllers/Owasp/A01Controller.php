<?php

namespace App\Http\Controllers\Owasp;

use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

// A01:2025 Broken Access Control (IDOR)
class A01Controller
{
    public function vulneravel(Pedido $pedido): JsonResponse
    {
        // FALHA: exige login, mas não confere se o pedido é de quem pediu
        return response()->json($pedido);
    }

    public function seguro(Pedido $pedido): JsonResponse
    {
        Gate::authorize('view', $pedido); // regra centralizada na PedidoPolicy

        return response()->json($pedido);
    }
}
