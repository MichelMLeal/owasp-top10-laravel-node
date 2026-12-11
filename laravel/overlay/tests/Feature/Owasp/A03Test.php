<?php

namespace Tests\Feature\Owasp;

use App\Support\AuditorComposerLock;
use Tests\TestCase;

class A03Test extends TestCase
{
    public function test_aponta_branch_download_inseguro_e_plugin(): void
    {
        $lock = ['packages' => [[
            'name' => 'exemplo/suspeito',
            'version' => 'dev-main',
            'type' => 'composer-plugin',
            'dist' => ['url' => 'http://downloads.exemplo.test/pacote.zip'],
        ]]];

        $this->assertCount(3, (new AuditorComposerLock)->auditar($lock));
    }

    public function test_nao_alerta_sobre_uma_release_normal(): void
    {
        $lock = ['packages' => [[
            'name' => 'exemplo/normal',
            'version' => '1.0.0',
            'type' => 'library',
            'dist' => ['url' => 'https://api.github.com/repos/exemplo/normal/zipball/abc'],
        ]]];

        $this->assertSame([], (new AuditorComposerLock)->auditar($lock));
    }
}
