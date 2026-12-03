FROM koromerzhin/php-apache:8.5.12-symfony

WORKDIR /var/www

# Install PHP dependencies first for better layer caching
COPY apps/composer.json apps/composer.lock apps/symfony.lock /var/www/
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader

# Copy only the runtime-relevant parts of apps/
COPY --chown=www-data:www-data apps/src/ /var/www/src/
COPY --chown=www-data:www-data apps/config/ /var/www/config/
COPY --chown=www-data:www-data apps/templates/ /var/www/templates/
COPY --chown=www-data:www-data apps/translations/ /var/www/translations/
COPY --chown=www-data:www-data apps/public/ /var/www/public/
COPY --chown=www-data:www-data apps/bin/ /var/www/bin/
COPY --chown=www-data:www-data apps/migrations/ /var/www/migrations/
COPY --chown=www-data:www-data apps/private/disable.txt /var/www/private/disable.txt
COPY --chown=www-data:www-data apps/private/forbidden.txt /var/www/private/forbidden.txt

RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --no-scripts

USER root
RUN mkdir -p /var/www/.config /var/www/var/cache /var/www/var/log /var/www/public/uploads \
    && chown -R www-data:www-data /var/www/.config /var/www/var /var/www/public/uploads /var/www/private \
    && chmod -R u+rwX,g+rwX,o+rX /var/www/.config /var/www/var /var/www/public/uploads /var/www/private

USER www-data

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
  CMD curl -fsS http://localhost/ || exit 1
