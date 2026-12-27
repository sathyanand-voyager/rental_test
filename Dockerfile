# LOCAL DEVELOPMENT ONLY: PHP 7.4 compatibility target, not a hardened production image.
FROM php:7.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev libcurl4-openssl-dev && docker-php-ext-install pdo_mysql mbstring curl && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY app ./app
COPY config ./config
COPY modules ./modules
COPY public ./public
COPY database ./database
COPY bin ./bin
COPY tests ./tests
RUN mkdir -p storage/uploads && chown -R www-data:www-data storage && printf 'upload_max_filesize=6M\npost_max_size=50M\nmax_file_uploads=10\n' > /usr/local/etc/php/conf.d/uploads.ini
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf
