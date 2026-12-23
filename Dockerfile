FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
    && { \
        echo 'upload_max_filesize = 4M'; \
        echo 'post_max_size = 6M'; \
        echo 'date.timezone = Asia/Bangkok'; \
        echo 'expose_php = Off'; \
    } > /usr/local/etc/php/conf.d/restaurant.ini

WORKDIR /var/www/html
COPY . .
COPY docker/entrypoint.sh /usr/local/bin/restaurant-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/restaurant-entrypoint && chmod +x /usr/local/bin/restaurant-entrypoint

ENTRYPOINT ["restaurant-entrypoint"]
CMD ["apache2-foreground"]
