<?php

namespace Tests\Feature\Owasp;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class A04Test extends TestCase
{
    use RefreshDatabase;

    private const SENHA = 'senha-de-laboratorio';

    private function cadastrar(string $versao, string $email): void
    {
        $this->postJson("/{$versao}/a04/usuarios", [
            'name' => 'Teste',
            'email' => $email,
            'password' => self::SENHA,
        ])->assertCreated();
    }

    public function test_md5_repete_o_hash_de_senhas_iguais(): void
    {
        $this->cadastrar('vulneravel', 'um@exemplo.test');
        $this->cadastrar('vulneravel', 'dois@exemplo.test');

        $this->assertSame([md5(self::SENHA), md5(self::SENHA)], User::pluck('password')->all());
    }

    public function test_hash_do_laravel_usa_sal_e_confere_a_senha(): void
    {
        $this->cadastrar('seguro', 'um@exemplo.test');
        $this->cadastrar('seguro', 'dois@exemplo.test');

        [$um, $dois] = User::pluck('password')->all();

        $this->assertNotSame($um, $dois);
        $this->assertTrue(Hash::check(self::SENHA, $um));
    }
}
