<?php

namespace App\Http\Controllers\Owasp;

use RuntimeException;

// A02:2025 Security Misconfiguration
class A02Controller
{
    public function vulneravel(): never
    {
        // FALHA: simula um .env de produção com APP_DEBUG=true
        config(['app.debug' => true]);

        $this->falhar();
    }

    // Seguro: APP_DEBUG=false + headers aplicados pelo middleware na rota
    public function seguro(): never
    {
        $this->falhar();
    }

    private function falhar(): never
    {
        throw new RuntimeException('Falha ao conectar em db-interno:5432');
    }
}
