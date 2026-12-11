<?php

namespace Tests\Feature\Owasp;

use Tests\TestCase;

class A02Test extends TestCase
{
    public function test_a_versao_vulneravel_expoe_detalhes_internos(): void
    {
        $this->getJson('/vulneravel/a02/relatorio')
            ->assertStatus(500)
            ->assertSee('db-interno');
    }

    public function test_a_versao_segura_esconde_detalhes_e_envia_headers(): void
    {
        config(['app.debug' => false]);

        $this->getJson('/seguro/a02/relatorio')
            ->assertStatus(500)
            ->assertDontSee('db-interno')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
    }
}
