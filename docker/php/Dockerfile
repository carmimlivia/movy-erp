# Ambiente de desenvolvimento do backend (Laravel). Não é a imagem de produção.
FROM php:8.3-cli-bookworm

RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libicu-dev postgresql-client \
 && docker-php-ext-install pdo_pgsql pgsql zip intl \
 && pecl install redis && docker-php-ext-enable redis \
 && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY iniciar.sh /usr/local/bin/movy-iniciar

WORKDIR /var/www/html
EXPOSE 8000
CMD ["sh", "/usr/local/bin/movy-iniciar"]
