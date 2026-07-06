FROM dunglas/frankenphp:1-php8.4 AS app

ARG APP_ENV=prod

WORKDIR /app

RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libpq-dev \
        libicu-dev \
    && docker-php-ext-install pdo_pgsql intl opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.enable_cli=0'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.max_accelerated_files=20000'; \
    } > /usr/local/etc/php/conf.d/opcache-prod.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock symfony.lock ./
# --no-dev est désactivé exprès : DoctrineFixturesBundle et Faker (require-dev)
# doivent rester disponibles pour charger les fixtures de démo en prod pour la
# soutenance. À retirer (repasser en --no-dev) une fois la démo faite si tu
# veux une image de prod plus stricte.
RUN composer install --no-scripts --no-interaction --no-progress --optimize-autoloader

COPY . .

RUN composer dump-autoload --optimize \
    && composer run-script post-install-cmd \
    && php bin/console cache:clear --env=prod --no-debug

ENV SERVER_NAME=:80

EXPOSE 80
