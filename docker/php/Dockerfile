# ---------------------------------------------------------------------------
# PHP 8.3 (Apache) runtime for the personal site
# ---------------------------------------------------------------------------
FROM php:8.3-apache

ARG DEBIAN_FRONTEND=noninteractive

# --- System libraries required to build the PHP extensions ------------------
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libwebp-dev \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        curl \
    && rm -rf /var/lib/apt/lists/*

# --- PHP extensions ---------------------------------------------------------
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mysqli \
        gd \
        mbstring \
        zip \
        intl \
        opcache

# --- Apache modules ---------------------------------------------------------
RUN a2enmod rewrite headers

# --- Hardened PHP + Apache configuration ------------------------------------
COPY security.ini /usr/local/etc/php/conf.d/zz-security.ini
COPY apache-security.conf /etc/apache2/conf-available/zz-security.conf
RUN a2enconf zz-security

WORKDIR /var/www/html