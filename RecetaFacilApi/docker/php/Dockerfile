# PHP-FPM con lo que usa el backend: MySQL (PDO) y la extensión redis
FROM php:8.4-fpm
RUN apt-get update && apt-get install -y --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql \
    && pecl install redis && docker-php-ext-enable redis
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# Los avisos van al log y no al cuerpo: dañarían el JSON
RUN { echo 'display_errors=Off'; echo 'log_errors=On'; echo 'error_log=/dev/stderr'; } > /usr/local/etc/php/conf.d/local.ini
WORKDIR /var/www/html
