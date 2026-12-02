FROM serversideup/php:8.5-fpm-nginx

# Muda para root para instalar dependências e ajustar permissões
USER root

# Copia os arquivos do projeto para o servidor web
COPY --chown=www-data:www-data . /var/www/html

# Garante permissão de execução ao seu script de deploy
RUN chmod +x /var/www/html/scripts/00-laravel-deploy.sh

# Configura a Render para se comunicar na porta 8080 (padrão da imagem)
ENV NGINX_HTTP_PORT=8080
ENV APP_ENV=production
ENV APP_DEBUG=false
ENV LOG_CHANNEL=stderr

# Volta para o usuário seguro padrão da imagem
USER www-data

# Executa o seu script de deploy e inicia o Nginx + PHP-FPM
CMD ["sh", "-c", "/var/www/html/scripts/00-laravel-deploy.sh && /init"]
