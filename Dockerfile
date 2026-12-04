FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev libonig-dev git curl openssl \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install mysqli gd mbstring \
    && rm -rf /var/lib/apt/lists/*
COPY . /var/www/html/softwarekush/
RUN mkdir -p /var/www/html/softwarekush/config/photos \
    && chown -R www-data:www-data /var/www/html/softwarekush/config/photos \
    && printf '<Directory /var/www/html/softwarekush>\nAllowOverride All\nOptions -Indexes\n</Directory>\n' > /etc/apache2/conf-available/clinica.conf \
    && a2enconf clinica \
    && rm -f /var/www/html/index.html \
    && printf "<?php header('Location: /softwarekush/'); exit;\n" > /var/www/html/index.php
WORKDIR /var/www/html/softwarekush
