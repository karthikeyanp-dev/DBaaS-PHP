# The developer computer's stand-in for the cPanel host: Apache with PHP and only the extensions the plan requires
# (BUILD-PLAN.md, "Hosting the site needs"). GD only, no Imagick, so pictures are tested on the weakest host.
# Composer is added for the developer; the real host never has it.
ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-apache

# mbstring, openssl, fileinfo, curl, ctype, tokenizer and xml are already compiled into the official image.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype-dev libwebp-dev \
        libicu-dev libzip-dev \
        mariadb-client unzip git; \
    docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip intl bcmath opcache; \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Apache: the document root of a cPanel account, .htaccess allowed, the modules the site needs.
RUN set -eux; \
    a2enmod rewrite headers expires; \
    mkdir -p /home/dbaas/public_html /home/dbaas/dbaas/releases /home/dbaas/dbaas/data; \
    sed -ri 's!/var/www/html!/home/dbaas/public_html!g' /etc/apache2/sites-available/000-default.conf; \
    printf '%s\n' \
        '<Directory /home/dbaas/public_html>' \
        '    Options FollowSymLinks' \
        '    AllowOverride All' \
        '    Require all granted' \
        '</Directory>' \
        'ServerTokens Prod' \
        'ServerSignature Off' \
        > /etc/apache2/conf-available/zz-dbaas.conf; \
    a2enconf zz-dbaas

COPY php.ini /usr/local/etc/php/conf.d/zz-dbaas.ini
COPY entrypoint.sh /usr/local/bin/dbaas-entrypoint
RUN chmod +x /usr/local/bin/dbaas-entrypoint

ENV COMPOSER_HOME=/tmp/composer \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /home/dbaas/dbaas/releases/dev
ENTRYPOINT ["dbaas-entrypoint"]
CMD ["apache2-foreground"]
