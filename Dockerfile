FROM php:8.3-apache

# Ekstensi yang dipakai Makaronimu: pdo_mysql (database), gd (perkecil foto),
# exif (putar foto sesuai arah asli), mbstring (teks pada invoice PDF)
RUN apt-get update && apt-get install -y --no-install-recommends \
        libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev libonig-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" gd pdo_mysql exif mbstring \
    && a2enmod rewrite headers remoteip expires \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-makaronimu.ini
COPY docker/apache.conf /etc/apache2/conf-available/makaronimu.conf
RUN a2enconf makaronimu

COPY . /var/www/html/

# folder konfigurasi tidak perlu ada di folder web; dua folder di bawah harus bisa ditulis PHP
RUN rm -rf /var/www/html/docker \
    && mkdir -p /var/www/html/uploads /var/www/html/assets/img/unit \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/assets/img/unit \
    && chmod 0750 /var/www/html/uploads

EXPOSE 80
