FROM php:8.5-fpm

COPY --from=mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/

RUN install-php-extensions mbstring

WORKDIR /var/www/html
