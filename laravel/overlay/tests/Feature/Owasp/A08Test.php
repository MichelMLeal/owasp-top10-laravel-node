<?php

namespace Tests\Feature\Owasp;

use App\Models\Pedido;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class A08Test extends TestCase
{
    use RefreshDatabase;

    private const SEGREDO = 'segredo-apenas-de-teste';

    private function pedido(): Pedido
    {
        return Pedido::create(['user_id' => User::factory()->create()->id, 'total' => 100]);
    }

    public function test_a_versao_vulneravel_aceita_um_pago_forjado(): void
    {
        $pedido = $this->pedido();

        $this->postJson('/vulneravel/a08/webhook', ['pedido_id' => $pedido->id, 'status' => 'pago'])
            ->assertOk();

        $this->assertSame('pago', $pedido->fresh()->status);
    }

    public function test_a_versao_segura_exige_assinatura_e_bloqueia_reenvio(): void
    {
        config(['owasp.webhook_secret' => self::SEGREDO]);
        $pedido = $this->pedido();
        $corpo = ['id' => 'evt-1', 'pedido_id' => $pedido->id, 'status' => 'pago'];
        $agora = time();
        $assinatura = hash_hmac('sha256', $agora.'.'.json_encode($corpo), self::SEGREDO);
        $enviar = fn (string $a) => $this->postJson('/seguro/a08/webhook', $corpo, [
            'X-Timestamp' => (string) $agora,
            'X-Assinatura' => $a,
        ]);

        $enviar('forjada')->assertUnauthorized();
        $this->assertSame('pendente', $pedido->fresh()->status);

        $enviar($assinatura)->assertOk();
        $this->assertSame('pago', $pedido->fresh()->status);

        $enviar($assinatura)->assertJson(['duplicado' => true]);
    }
}
