#!/usr/bin/env bash

# 1. Instala dependências de produção e otimiza o autoloader
composer install --no-dev --optimize-autoloader

# 2. Compila assets de front-end (caso utilize Vite/NPM no mesmo container)
# npm ci && npm run build

# 3. Gera caches de performance para produção
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 4. Cria o link simbólico do storage (se necessário)
php artisan storage:link

# 5. Executa as migrations no banco de dados sem pedir confirmação
php artisan migrate --force
