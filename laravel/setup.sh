#!/usr/bin/env bash
# Cria um app Laravel em ./projeto, aplica os exemplos e roda os testes.
set -euo pipefail
cd "$(dirname "$0")"

if [ ! -d projeto ]; then
  composer create-project "laravel/laravel:^13.0" projeto --no-interaction
fi

cp -R overlay/. projeto/
cd projeto
php artisan test
composer audit
