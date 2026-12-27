FROM php:8.4-cli-alpine

RUN apk add --no-cache postgresql-dev \
    && docker-php-ext-install pdo_pgsql pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.* ./
RUN composer install --no-interaction --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --no-scripts

EXPOSE 8000

# A development server, which is enough for a local demo.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
