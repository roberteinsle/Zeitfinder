# PHP-Version: immer der neueste stabile Branch (Stand November 2026: 8.5)
# Steht an drei Stellen, im selben Commit ändern: Dockerfile, composer.json, .devcontainer/devcontainer.json
ARG PHP_VERSION=8.5

# --- Stufe 1: Frontend-Assets (Vite) ---
FROM node:26-alpine AS assets
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

# --- Stufe 2: Composer (gleiche PHP-Version wie Runtime) ---
FROM serversideup/php:${PHP_VERSION}-cli-alpine AS vendor
# Same extensions as the runtime, so Composer checks the lock file against the real platform
USER root
RUN install-php-extensions intl gd zip bcmath exif pdo_pgsql
USER www-data
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
# --no-scripts: kein artisan beim Build (Dateien gehören root, der Build läuft als www-data);
# das Package-Manifest erzeugt Laravel beim Start bzw. AUTORUN optimize
RUN composer dump-autoload --optimize --no-dev --no-scripts
# Filament's CSS/JS/fonts are gitignored and normally published by "filament:upgrade" in the
# skipped composer scripts. Publish them explicitly (as root, the copied files belong to root),
# then drop the build-time package manifest again so the runtime builds its own.
USER root
RUN php artisan filament:assets --no-interaction \
    && test -f public/css/filament/filament/app.css \
    && rm -f bootstrap/cache/packages.php bootstrap/cache/services.php
USER www-data

# --- Stufe 3: Runtime ---
FROM serversideup/php:${PHP_VERSION}-fpm-nginx-alpine

# Kurzer Commit-Hash für die Versionsanzeige (wird von der GitHub Action gesetzt)
ARG GIT_SHA=unknown
# Öffentliches Repository für die „Selbst hosten“-Links (setzt die GitHub Action)
ARG SOURCE_URL=
ENV SOURCE_URL=${SOURCE_URL}

ENV AUTORUN_ENABLED=true \
    AUTORUN_LARAVEL_MIGRATION=true \
    PHP_OPCACHE_ENABLE=1 \
    PHP_UPLOAD_MAX_FILE_SIZE=25M \
    PHP_POST_MAX_SIZE=30M \
    PHP_MEMORY_LIMIT=256M \
    NGINX_CLIENT_MAX_BODY_SIZE=30M

USER root
# Pull Alpine security fixes the base image does not ship yet (Trivy fails the build on them)
RUN apk upgrade --no-cache
RUN install-php-extensions intl gd zip bcmath exif pdo_pgsql
# Legt fehlende storage-Ordner im Volume an, bevor AUTORUN läuft
# One source for security headers: nginx sends them (static files too) with the app's strict
# values and drops the copies from PHP. The greps fail the build if the base image changes.
RUN conf=/etc/nginx/server-opts.d/security.conf \
    && sed -i -E \
        -e 's/^(add_header X-Frame-Options +)"SAMEORIGIN"/\1"DENY"/' \
        -e 's/^(add_header Referrer-Policy +)"strict-origin-when-cross-origin"/\1"no-referrer"/' "$conf" \
    && grep -Eq '^add_header X-Frame-Options +"DENY" always;' "$conf" \
    && grep -Eq '^add_header Referrer-Policy +"no-referrer" always;' "$conf" \
    && grep -Eq '^add_header X-Content-Type-Options +"nosniff" always;' "$conf" \
    && grep -Eq '^add_header Strict-Transport-Security ' "$conf"
COPY docker/nginx/hide-app-headers.conf /etc/nginx/server-opts.d/hide-app-headers.conf
COPY --chmod=755 docker/entrypoint.d/40-storage.sh /etc/entrypoint.d/40-storage.sh
USER www-data

WORKDIR /var/www/html
COPY --chown=www-data:www-data --from=vendor /app /var/www/html
COPY --chown=www-data:www-data --from=assets /app/public/build /var/www/html/public/build
RUN echo "${GIT_SHA}" > /var/www/html/VERSION_HASH
