#!/bin/sh
# Roda só na primeira criação do volume. Cria o usuário de login da aplicação:
# sem superusuário e sem BYPASSRLS, para o isolamento entre clientes valer sempre.
# As permissões (papel movy_app) são dadas pela migration.
set -e
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" \
  -v app_user="$DB_APP_USERNAME" -v app_pass="$DB_APP_PASSWORD" <<'SQL'
SELECT format('CREATE ROLE %I LOGIN NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE PASSWORD %L', :'app_user', :'app_pass') \gexec
SQL
