# ---------- Étape 1 : dépendances PHP (sans les outils de dev) ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --no-scripts

# ---------- Étape 2 : image de production (PHP-FPM + Nginx) ----------
FROM serversideup/php:8.4-fpm-nginx-alpine

# Production : OPcache actif, migrations et caches Laravel lancés au démarrage du conteneur.
ENV PHP_OPCACHE_ENABLE=1 \
    PHP_EXPOSE_PHP=Off \
    AUTORUN_ENABLED=true \
    AUTORUN_LARAVEL_MIGRATION=true \
    AUTORUN_LARAVEL_STORAGE_LINK=true \
    LOG_CHANNEL=stderr

COPY --chown=www-data:www-data --from=vendor /app /var/www/html
USER root
COPY docker/entrypoint.d/60-seed-admin.sh /etc/entrypoint.d/60-seed-admin.sh
RUN chmod 755 /etc/entrypoint.d/60-seed-admin.sh

USER www-data
EXPOSE 8080
