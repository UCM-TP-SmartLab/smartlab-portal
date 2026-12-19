# Lokálne prostredie, ktoré napodobňuje hosting WebSupport:
# Apache + PHP 8.4, koreň webu public/, API pod /api, app/ a .env mimo webu.
# Použitie: docker compose up --build (pozri README, časť Docker).

# 1) Build frontendu a zostavenie balíka pre hosting, rovnako ako v CI.
FROM node:24-bookworm-slim AS build
WORKDIR /src
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build \
 && bash scripts/package-hosting.sh dist/smartlab/browser /out

# 2) Apache + PHP 8.4.
FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite
ENV APACHE_DOCUMENT_ROOT=/var/www/smartlab/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && printf '<Directory /var/www/smartlab/public>\n    AllowOverride All\n</Directory>\n' \
      > /etc/apache2/conf-enabled/smartlab.conf
COPY --from=build /out /var/www/smartlab
