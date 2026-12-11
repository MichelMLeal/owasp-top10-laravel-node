<?php

namespace App\Support;

// A03: procura sinais de risco no composer.lock. Complementa o `composer audit`.
class AuditorComposerLock
{
    /** @return list<array{pacote: string, motivo: string}> */
    public function auditar(array $lock, array $pluginsPermitidos = []): array
    {
        $alertas = [];
        $pacotes = array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []);

        foreach ($pacotes as $pacote) {
            $nome = $pacote['name'];
            $alertar = function (string $motivo) use (&$alertas, $nome) {
                $alertas[] = ['pacote' => $nome, 'motivo' => $motivo];
            };

            if (str_starts_with($pacote['version'], 'dev-')) {
                $alertar('aponta para uma branch, não para uma release');
            }
            if (! str_starts_with($pacote['dist']['url'] ?? '', 'https://')) {
                $alertar('sem download por HTTPS');
            }
            if (($pacote['type'] ?? '') === 'composer-plugin' && ! in_array($nome, $pluginsPermitidos, true)) {
                $alertar('plugin não autorizado');
            }
        }

        return $alertas;
    }
}
