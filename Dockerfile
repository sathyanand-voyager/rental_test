# LOCAL DEVELOPMENT ONLY: PHP 7.4 compatibility target, not a hardened production image.
FROM php:7.4-apache
# PHP 7.4's Debian base is archived. Point APT at the Debian archive so local
# development builds remain reproducible after the distribution's EOL.
RUN sed -i \
    -e 's|deb.debian.org/debian|archive.debian.org/debian|g' \
    -e 's|security.debian.org/debian-security|archive.debian.org/debian-security|g' \
    -e '/-updates/d' \
    /etc/apt/sources.list \
 && apt-get -o Acquire::Check-Valid-Until=false update \
 && apt-get install -y --no-install-recommends libonig-dev libcurl4-openssl-dev \
 && docker-php-ext-install pdo_mysql mbstring curl \
 && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY app ./app
COPY config ./config
COPY modules ./modules
COPY public ./public
COPY database ./database
COPY bin ./bin
COPY tests ./tests
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf
