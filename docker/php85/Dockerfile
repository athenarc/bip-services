FROM php:8.5.12-fpm

# Extensions matching host BIP usage (MySQL, Postgres, GD+FreeType for captcha, etc.)
RUN apt-get update && apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS \
        libfreetype6 \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo \
        libjpeg62-turbo-dev \
        libpng-dev \
        libpng16-16t64 \
        libpq-dev \
        libxml2-dev \
        libzip-dev \
        unzip \
        git \
        python3 \
        python3-venv \
        python3-pip \
        libmariadb-dev \
        pkg-config \
        build-essential \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd \
    && for ext in bcmath intl mysqli pdo_mysql pdo_pgsql pgsql zip; do \
         docker-php-ext-install "$ext"; \
       done \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev libicu-dev libpq-dev libxml2-dev libzip-dev \
    && apt-get install -y --no-install-recommends \
        libfreetype6 libjpeg62-turbo libpng16-16t64 libicu76 libpq5 libzip5 \
        python3 python3-venv libmariadb3 \
    && rm -rf /var/lib/apt/lists/*

# Listen defaults overridden at runtime by zz-listen.conf (127.0.0.1:9008)
RUN sed -i 's|^;clear_env = no|clear_env = no|' /usr/local/etc/php-fpm.d/www.conf \
    && sed -i 's|^user = .*|user = www-data|' /usr/local/etc/php-fpm.d/www.conf \
    && sed -i 's|^group = .*|group = www-data|' /usr/local/etc/php-fpm.d/www.conf

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /data/www/bip

COPY docker/php85/php.ini /usr/local/etc/php/conf.d/bip.ini
