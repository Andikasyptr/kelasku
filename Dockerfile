FROM node:22 AS aset
WORKDIR /app
COPY . .
RUN npm ci && npm run build

FROM php:8.4-apache
RUN apt-get update && apt-get install -y unzip libzip-dev libpng-dev libreoffice-writer libreoffice-impress libreoffice-calc \
 && docker-php-ext-install pdo_mysql zip gd bcmath \
 && a2enmod rewrite && (getent group 1000 || groupadd -g 1000 render) && usermod -a -G 1000 www-data
RUN sed -i 's#/var/www/html#/var/www/html/public#' /etc/apache2/sites-available/000-default.conf
RUN printf 'upload_max_filesize=50M\npost_max_size=55M\nmax_execution_time=300\n' > /usr/local/etc/php/conf.d/app.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=aset /app/public/build public/build
RUN composer install --no-dev --optimize-autoloader --no-interaction
RUN mkdir -p storage/app/private storage/framework/cache storage/framework/sessions storage/framework/views
CMD ["sh", "start.sh"]
