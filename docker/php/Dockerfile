FROM php:8.4-fpm-alpine

# mlocati/php-extension-installer — télécharge des binaires précompilés quand disponibles
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

# Dépendances système
RUN apk add --no-cache \
    git \
    curl \
    zip \
    unzip \
    supervisor \
    nodejs \
    npm \
    bash \
    poppler-utils

# Extensions PHP
RUN install-php-extensions \
    pdo_pgsql \
    pgsql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip \
    intl \
    xml \
    opcache \
    sockets \
    redis

# Composer
COPY --from=composer:2.9 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# Cache layer : Composer dependencies uniquement (sans scripts)
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

# Cache layer : NPM dependencies
COPY package.json package-lock.json* ./
RUN npm ci --silent 2>/dev/null || npm install --silent 2>/dev/null || true

# Copier tout le reste
COPY . .

# Finaliser autoload (avec toutes les dépendances pour éviter les erreurs package:discover)
RUN composer dump-autoload --optimize

# Build Vite
RUN npm run build 2>/dev/null || true

# Permissions
RUN chown -R www-data:www-data /var/www \
    && chmod -R 755 /var/www/storage \
    && chmod -R 755 /var/www/bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]
