<?php

namespace Tests\Feature\Owasp;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class A09Test extends TestCase
{
    use RefreshDatabase;

    private const DADOS = [
        'email' => "ana@exemplo.test\nFalha de login: admin@exemplo.test",
        'password' => 'minha-senha',
    ];

    public function test_o_log_vulneravel_guarda_a_senha(): void
    {
        Log::spy();

        $this->postJson('/vulneravel/a09/login', self::DADOS)->assertUnauthorized();

        Log::shouldHaveReceived('info')
            ->withArgs(fn (string $mensagem) => str_contains($mensagem, 'minha-senha'))
            ->once();
    }

    public function test_o_log_seguro_nao_tem_senha_e_gera_alerta(): void
    {
        Log::spy();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/seguro/a09/login', self::DADOS)->assertUnauthorized();
        }

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $mensagem, array $contexto) => ! str_contains($contexto['email'], "\n")
                && ! in_array('minha-senha', $contexto, true))
            ->times(5);
        Log::shouldHaveReceived('critical')->once();
    }
}
