FROM php:8.4-apache@sha256:c6527b06c772a2c3cae648ce58c23a2a12ed2fed41cdfb0619ea64be008cc601
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/*
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/airport.ini
WORKDIR /var/www/airport
COPY . .
RUN mkdir -p storage/logs storage/documents storage/public-content storage/public-post-files storage/sessions && chown -R www-data:www-data storage
COPY docker/entrypoint.sh /usr/local/bin/airport-entrypoint
RUN chmod +x /usr/local/bin/airport-entrypoint
ENTRYPOINT ["airport-entrypoint"]
CMD ["apache2-foreground"]
