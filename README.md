# OWASP Top 10:2025 em Laravel e Node.js

Para cada categoria: o código vulnerável, o código seguro e um teste que mostra a diferença.

> **Atenção:** as versões vulneráveis existem somente para estudo. Rode apenas na sua máquina, nunca publique estas aplicações e nunca teste ataques em sistemas de terceiros.

| Categoria | Node.js | Laravel |
| --- | --- | --- |
| [A01 Broken Access Control](https://top10.owasp.org/2025/A01_2025-Broken_Access_Control/) | [código](node/src/a01-controle-de-acesso.js) | [código](laravel/overlay/app/Http/Controllers/Owasp/A01Controller.php) |
| [A02 Security Misconfiguration](https://top10.owasp.org/2025/A02_2025-Security_Misconfiguration/) | [código](node/src/a02-configuracao-insegura.js) | [código](laravel/overlay/app/Http/Controllers/Owasp/A02Controller.php) |
| [A03 Software Supply Chain Failures](https://top10.owasp.org/2025/A03_2025-Software_Supply_Chain_Failures/) | [código](node/src/a03-cadeia-de-suprimentos.js) | [código](laravel/overlay/app/Support/AuditorComposerLock.php) |
| [A04 Cryptographic Failures](https://top10.owasp.org/2025/A04_2025-Cryptographic_Failures/) | [código](node/src/a04-falhas-criptograficas.js) | [código](laravel/overlay/app/Http/Controllers/Owasp/A04Controller.php) |
| [A05 Injection](https://top10.owasp.org/2025/A05_2025-Injection/) | [código](node/src/a05-injecao.js) | [código](laravel/overlay/app/Http/Controllers/Owasp/A05Controller.php) |
| [A06 Insecure Design](https://top10.owasp.org/2025/A06_2025-Insecure_Design/) | [código](node/src/a06-design-inseguro.js) | [código](laravel/overlay/app/Http/Controllers/Owasp/A06Controller.php) |
| [A07 Authentication Failures](https://top10.owasp.org/2025/A07_2025-Authentication_Failures/) | [código](node/src/a07-falhas-de-autenticacao.js) | [código](laravel/overlay/app/Http/Controllers/Owasp/A07Controller.php) |
| [A08 Software or Data Integrity Failures](https://top10.owasp.org/2025/A08_2025-Software_or_Data_Integrity_Failures/) | [código](node/src/a08-integridade-de-dados.js) | [código](laravel/overlay/app/Http/Controllers/Owasp/A08Controller.php) |
| [A09 Security Logging and Alerting Failures](https://top10.owasp.org/2025/A09_2025-Security_Logging_and_Alerting_Failures/) | [código](node/src/a09-logs-e-alertas.js) | [código](laravel/overlay/app/Http/Controllers/Owasp/A09Controller.php) |
| [A10 Mishandling of Exceptional Conditions](https://top10.owasp.org/2025/A10_2025-Mishandling_of_Exceptional_Conditions/) | [código](node/src/a10-condicoes-excepcionais.js) | [código](laravel/overlay/app/Http/Controllers/Owasp/A10Controller.php) |

## Como rodar

**Node.js** (22.13 ou superior):

```bash
cd node
npm ci
npm test
```

**Laravel** (PHP 8.3 ou superior e Composer):

```bash
./laravel/setup.sh
```

O script cria um projeto Laravel 13 em `laravel/projeto`, copia os exemplos de `laravel/overlay` e roda os testes. Rotas, models, policy e testes ficam em `laravel/overlay`.

## Observação

São exemplos didáticos e curtos: cada um isola uma falha. Uma aplicação real precisa de mais camadas de proteção.
