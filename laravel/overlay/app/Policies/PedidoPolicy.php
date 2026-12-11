<?php

namespace App\Policies;

use App\Models\Pedido;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PedidoPolicy
{
    public function view(User $user, Pedido $pedido): Response
    {
        // 404 em vez de 403: não revela que o pedido de outra pessoa existe
        return $user->id === $pedido->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
