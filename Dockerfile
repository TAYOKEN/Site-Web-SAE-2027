FROM php:8.2-apache

ENV LANG C.UTF-8

RUN apt-get update && apt-get install -y libpq-dev unzip git libcurl4-openssl-dev \
    && docker-php-ext-install pdo pdo_pgsql curl \
    && curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html
COPY . .

RUN composer config --global audit.block-insecure false && composer install --no-dev --optimize-autoloader
RUN chown -R www-data:www-data /var/www/html