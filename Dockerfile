FROM php:8.3-cli

ENV COMPOSER_ALLOW_SUPERUSER=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libcurl4-openssl-dev \
    && docker-php-ext-install -j"$(nproc)" curl zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

COPY composer.json phpunit.xml.dist README.md ./
COPY config ./config
COPY docs ./docs
COPY src ./src
COPY tests ./tests

RUN composer update --prefer-dist --no-interaction

CMD ["composer", "test"]
