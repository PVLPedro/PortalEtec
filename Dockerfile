FROM serversideup/php:8.5-fpm-nginx

USER root

# Copia os arquivos do projeto para o servidor web
COPY --chown=www-data:www-data . /var/www/html

# Coloca o seu script de deploy na pasta oficial de inicialização da imagem
COPY --chown=root:root scripts/00-laravel-deploy.sh /etc/entrypoint.d/99-laravel-deploy.sh
RUN chmod +x /etc/entrypoint.d/99-laravel-deploy.sh

# Configura a porta da Render e o ambiente de produção
ENV NGINX_HTTP_PORT=8080
ENV APP_ENV=production
ENV APP_DEBUG=false
ENV LOG_CHANNEL=stderr

# Instala as dependências do Composer durante o build como www-data
USER www-data
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Volta para root para que o /init (s6-overlay) consiga iniciar como PID 1
USER root
