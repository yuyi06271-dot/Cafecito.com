FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install curl mysqli pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

RUN printf '<Directory /var/www/html>\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
    > /etc/apache2/conf-available/cafecito.conf \
    && a2enconf cafecito \
    && a2enmod rewrite headers \
    && printf 'display_errors=Off\nlog_errors=On\n' > /usr/local/etc/php/conf.d/cafecito-production.ini

WORKDIR /var/www/html
COPY . /var/www/html/
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint-cafecito
RUN chmod +x /usr/local/bin/docker-entrypoint-cafecito \
    && chown -R www-data:www-data /var/www/html/uploads

ENV APP_ENV=production
EXPOSE 10000
ENTRYPOINT ["docker-entrypoint-cafecito"]
CMD ["apache2-foreground"]
