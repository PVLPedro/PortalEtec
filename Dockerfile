FROM serversideup/php:8.5-fpm-nginx

USER root

COPY --chown=www-data:www-data . /var/www/html
RUN chmod +x /var/www/html/scripts/00-laravel-deploy.sh

ENV NGINX_HTTP_PORT=8080
ENV APP_ENV=production
ENV APP_DEBUG=false
ENV LOG_CHANNEL=stderr

USER www-data

# Instala as dependências durante o BUILD (evita estourar a RAM no deploy)
RUN composer install --no-dev --optimize-autoloader --no-interaction

CMD ["sh", "-c", "/var/www/html/scripts/00-laravel-deploy.sh && /init"]
