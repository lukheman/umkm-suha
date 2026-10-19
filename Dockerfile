FROM php:7.4-cli

COPY --from=docker.io/library/composer:2.2 /usr/bin/composer /usr/bin/composer

RUN sed -i 's|deb.debian.org|archive.debian.org|g' /etc/apt/sources.list \
    && printf 'Acquire::Check-Valid-Until "false";\n' > /etc/apt/apt.conf.d/99no-check-valid \
    && apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev \
    && docker-php-ext-install pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-dev

COPY . .

EXPOSE 8000
CMD ["php", "-S", "0.0.0.0:8000", "-t", ".", "router.php"]
