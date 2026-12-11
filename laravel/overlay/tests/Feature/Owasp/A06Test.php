<?php

namespace Tests\Feature\Owasp;

use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class A06Test extends TestCase
{
    use RefreshDatabase;

    public function test_a_versao_vulneravel_deixa_uma_pessoa_levar_tudo(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/vulneravel/a06/reservas', ['quantidade' => 100])
            ->assertCreated();

        $this->assertEquals(100, Reserva::sum('quantidade'));
    }

    public function test_a_versao_segura_aplica_o_limite_somado(): void
    {
        $this->actingAs(User::factory()->create());
        $reservar = fn (int $q) => $this->postJson('/seguro/a06/reservas', ['quantidade' => $q]);

        $reservar(4)->assertCreated();
        $reservar(3)->assertStatus(422);
        $reservar(-5)->assertStatus(422);
        $reservar(2)->assertCreated();

        $this->assertEquals(6, Reserva::sum('quantidade'));
    }
}
