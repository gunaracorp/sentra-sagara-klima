# SENTRA SAGARA KLIMA CMS — Docker dev environment (Roadmap #76)
# PHP 8.2 + Apache + mod_rewrite + ekstensi CMS (pdo_mysql, gd/webp, zip)
FROM php:8.2-apache

# Ekstensi PHP yang dipakai CMS
RUN apt-get update && apt-get install -y --no-install-recommends \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev \
        libzip-dev zip unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) gd pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

# mod_rewrite + AllowOverride (pretty URL /produk/... via .htaccess)
RUN a2enmod rewrite headers expires \
    && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Konfigurasi PHP (upload 5 MB + memory sesuai CMS)
COPY php.ini /usr/local/etc/php/conf.d/sagara.ini

# DocumentRoot → folder repo (di-mount via docker-compose)
ENV APACHE_DOCUMENTROOT=/var/www/html
WORKDIR /var/www/html
