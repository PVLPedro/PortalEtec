FROM richarvey/nginx-php-fpm:3.1.6

# Copia todos os arquivos do seu projeto para o container
COPY . .

# Garante permissão de execução ao script de deploy
RUN chmod +x scripts/00-laravel-deploy.sh

# Configurações da imagem para apontar o servidor para a pasta /public do Laravel
ENV SKIP_COMPOSER 1
ENV WEBROOT /var/www/html/public
ENV PHP_ERRORS_STDERR 1
ENV RUN_SCRIPTS 1
ENV REAL_IP_HEADER 1

# Configurações de ambiente do Laravel
ENV APP_ENV production
ENV APP_DEBUG false
ENV LOG_CHANNEL stderr

# Permite que o Composer execute sem restrições de usuário root
ENV COMPOSER_ALLOW_SUPERUSER 1

# Inicia o Nginx e o PHP-FPM
CMD ["/start.sh"]
