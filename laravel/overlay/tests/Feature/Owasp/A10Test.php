<?php

namespace Tests\Feature\Owasp;

use App\Models\Conta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class A10Test extends TestCase
{
    use RefreshDatabase;

    public function test_na_versao_vulneravel_o_dinheiro_some(): void
    {
        $origem = Conta::create(['saldo' => 100]);

        $this->postJson('/vulneravel/a10/transferencias', ['de' => $origem->id, 'para' => 999, 'valor' => 40])
            ->assertNotFound();

        $this->assertSame(60, $origem->fresh()->saldo);
    }

    public function test_a_versao_segura_desfaz_tudo(): void
    {
        $origem = Conta::create(['saldo' => 100]);
        $destino = Conta::create(['saldo' => 50]);

        $this->postJson('/seguro/a10/transferencias', ['de' => $origem->id, 'para' => 999, 'valor' => 40])
            ->assertNotFound();
        $this->assertSame(100, $origem->fresh()->saldo);

        $this->postJson('/seguro/a10/transferencias', ['de' => $origem->id, 'para' => $destino->id, 'valor' => 40])
            ->assertCreated();
        $this->assertSame(60, $origem->fresh()->saldo);
        $this->assertSame(90, $destino->fresh()->saldo);
    }
}
