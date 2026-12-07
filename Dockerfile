FROM php:8.3-cli

ARG UID=1000
ARG GID=1000

# System packages + PHP extensions (pdo_mysql, gd, zip, bcmath)
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip curl ca-certificates \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev \
        libzip-dev libonig-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip bcmath mbstring intl exif \
    && rm -rf /var/lib/apt/lists/*

# Node 22 (Tailwind / Vite build)
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Upload limit for product images
RUN printf "upload_max_filesize=10M\npost_max_size=12M\nmemory_limit=512M\n" > /usr/local/etc/php/conf.d/app.ini

# Same UID/GID as host user so bind-mounted files are not root-owned
RUN groupadd -g ${GID} app && useradd -m -u ${UID} -g app -s /bin/bash app

WORKDIR /var/www/html
USER app

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
