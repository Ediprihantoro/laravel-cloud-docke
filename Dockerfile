# syntax=docker/dockerfile:1
#
# Image aplikasi Laravel 12 (PHP 8.3 + Apache).
# Composer dan seluruh dependensi diinstal DI DALAM image ini,
# jadi tidak perlu menginstal PHP / Composer di komputer Anda.

FROM php:8.3-apache

# --- Paket sistem + ekstensi PHP -------------------------------------------
# pdo_mysql : koneksi Laravel ke MySQL
# git/unzip : dibutuhkan Composer untuk mengunduh dependensi
# curl      : dipakai oleh healthcheck
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip curl \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

# --- Apache: arahkan DocumentRoot ke folder public Laravel -----------------
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf \
    && printf '<Directory /var/www/html/public>\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' \
    > /etc/apache2/conf-available/laravel.conf \
    && printf 'ServerName localhost\n' > /etc/apache2/conf-available/servername.conf \
    && a2enmod rewrite \
    && a2enconf laravel servername

# --- Composer --------------------------------------------------------------
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# COMPOSER_MAX_PARALLEL_HTTP dikecilkan agar tidak timeout di koneksi internet lambat.
ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1 \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    COMPOSER_MAX_PARALLEL_HTTP=4

WORKDIR /var/www/html

# Salin composer.json lebih dulu agar layer dependensi bisa di-cache Docker.
# - Cache mount: paket yang sudah terunduh disimpan, jadi build ulang tidak mengunduh dari awal.
# - Loop retry: unduhan yang timeout diulang otomatis (maksimal 6 kali).
COPY composer.json ./
RUN --mount=type=cache,target=/tmp/composer-cache \
    for i in 1 2 3 4 5 6; do \
    composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress && exit 0; \
    echo "Unduhan Composer gagal (percobaan $i/6), mencoba lagi dalam 5 detik..."; \
    sleep 5; \
    done; \
    exit 1

# Salin seluruh kode aplikasi, lalu bangun autoloader.
COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views \
    storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

EXPOSE 80

# CMD bawaan image: apache2-foreground