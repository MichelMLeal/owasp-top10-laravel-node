<?php

namespace Tests\Feature\Owasp;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class A07Test extends TestCase
{
    use RefreshDatabase;

    private function login(string $versao, string $email, string $senha = 'errada')
    {
        return $this->postJson("/{$versao}/a07/login", ['email' => $email, 'password' => $senha]);
    }

    public function test_a_versao_vulneravel_revela_contas_e_nao_limita(): void
    {
        $user = User::factory()->create();

        $this->login('vulneravel', 'ninguem@exemplo.test')->assertNotFound();

        for ($i = 0; $i < 8; $i++) {
            $this->login('vulneravel', $user->email)->assertUnauthorized();
        }
    }

    public function test_a_versao_segura_responde_igual_e_bloqueia(): void
    {
        $user = User::factory()->create();

        $semConta = $this->login('seguro', 'ninguem@exemplo.test')->assertUnauthorized();
        $senhaErrada = $this->login('seguro', $user->email)->assertUnauthorized();
        $this->assertSame($semConta->json(), $senhaErrada->json());

        for ($i = 0; $i < 4; $i++) {
            $this->login('seguro', $user->email)->assertUnauthorized();
        }

        $this->login('seguro', $user->email)->assertTooManyRequests();
    }
}
