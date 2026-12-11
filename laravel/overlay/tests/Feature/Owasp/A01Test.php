<?php

namespace Tests\Feature\Owasp;

use App\Models\Pedido;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class A01Test extends TestCase
{
    use RefreshDatabase;

    public function test_na_versao_vulneravel_ana_le_o_pedido_do_bruno(): void
    {
        $ana = User::factory()->create();
        $bruno = User::factory()->create();
        $pedido = Pedido::create(['user_id' => $bruno->id, 'total' => 990]);

        $this->actingAs($ana)->getJson("/vulneravel/a01/pedidos/{$pedido->id}")->assertOk();
    }

    public function test_na_versao_segura_so_o_dono_le_o_pedido(): void
    {
        $ana = User::factory()->create();
        $bruno = User::factory()->create();
        $pedido = Pedido::create(['user_id' => $bruno->id, 'total' => 990]);

        $this->actingAs($ana)->getJson("/seguro/a01/pedidos/{$pedido->id}")->assertNotFound();
        $this->actingAs($bruno)->getJson("/seguro/a01/pedidos/{$pedido->id}")->assertOk();
    }
}
