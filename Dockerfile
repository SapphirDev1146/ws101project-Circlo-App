# Circlo on Railway (or any Docker host): PHP 8.4 with Apache, so the
# .htaccess files that guard config/, includes/, database/ and logs/ still work.
FROM php:8.4-apache

RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers remoteip \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php.ini "$PHP_INI_DIR/conf.d/circlo.ini"
COPY docker/apache-circlo.conf /etc/apache2/conf-available/circlo.conf
COPY docker/start.sh /usr/local/bin/circlo-start
RUN a2enconf circlo \
 && sed -i 's/\r$//' /usr/local/bin/circlo-start \
 && chmod +x /usr/local/bin/circlo-start

COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads/items /var/www/html/uploads/incidents /var/www/html/uploads/donations /var/www/html/logs \
 && chown -R www-data:www-data /var/www/html/uploads /var/www/html/logs

CMD ["circlo-start"]
