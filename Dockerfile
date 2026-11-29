# for render (free web service, docker)
FROM php:8.2-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

# so .htaccess works
RUN sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

# render uses $PORT (10000 by default) instead of 80
ENV PORT=10000
RUN sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && echo "upload_max_filesize=4M\npost_max_size=8M\ndate.timezone=Asia/Manila" > "$PHP_INI_DIR/conf.d/app.ini"

COPY . /var/www/html/
RUN rm -f /var/www/html/config.local.php && chown -R www-data:www-data /var/www/html
