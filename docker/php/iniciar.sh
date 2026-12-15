#!/bin/sh
# Instala dependências, aplica as migrations com o usuário dono do banco e sobe a API.
# As variáveis vêm do .env da raiz (docker compose env_file).
set -e
composer install --no-interaction --prefer-dist
if [ -z "$APP_KEY" ]; then
  echo "APP_KEY vazia no .env da raiz. Gere uma com:"
  echo "  docker compose run --rm --no-deps backend php artisan key:generate --show"
  echo "e cole o valor em APP_KEY no .env. Guarde também no gerenciador de senhas."
  exit 1
fi
php artisan migrate --database=migrador --force
exec php artisan serve --host=0.0.0.0 --port=8000
