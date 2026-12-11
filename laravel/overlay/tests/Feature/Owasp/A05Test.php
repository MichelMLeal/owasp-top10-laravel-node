<?php

namespace Tests\Feature\Owasp;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class A05Test extends TestCase
{
    use RefreshDatabase;

    private const INJECAO = "' OR '1'='1";

    public function test_a_injecao_retorna_todos_na_versao_vulneravel(): void
    {
        User::factory()->count(2)->create();

        $this->getJson('/vulneravel/a05/usuarios?email='.urlencode(self::INJECAO))
            ->assertOk()
            ->assertJsonCount(2);
    }

    public function test_a_versao_segura_trata_a_injecao_como_texto(): void
    {
        User::factory()->count(2)->create();

        $this->getJson('/seguro/a05/usuarios?email='.urlencode(self::INJECAO))
            ->assertOk()
            ->assertJsonCount(0);
    }
}
