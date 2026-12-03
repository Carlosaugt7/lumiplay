# Dockerfile para Painel VORTEX TV
# Otimizado para Easypanel

FROM php:8.1-apache

# Metadados
LABEL maintainer="VORTEX TV"
LABEL description="Painel de Gerenciamento VORTEX TV - Sistema de Revenda"

# Instalar extensões PHP necessárias
RUN apt-get update && apt-get install -y \
    sqlite3 \
    libsqlite3-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_sqlite zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Habilitar mod_rewrite do Apache
RUN a2enmod rewrite

# Configurar Apache para aceitar .htaccess
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# Criar diretórios necessários
RUN mkdir -p /var/www/html/private \
    && mkdir -p /var/www/html/uploads \
    && mkdir -p /var/www/html/private/sessions

# Configurar permissões
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 777 /var/www/html/private \
    && chmod -R 777 /var/www/html/uploads

# Copiar código do painel
COPY --chown=www-data:www-data . /var/www/html/

# Ajustar permissões específicas
RUN chmod 777 /var/www/html/private \
    && chmod 777 /var/www/html/uploads \
    && touch /var/www/html/private/.gitkeep \
    && touch /var/www/html/uploads/.gitkeep

# Configuração do PHP
RUN echo "upload_max_filesize = 100M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 100M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "memory_limit = 256M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "max_execution_time = 300" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "date.timezone = America/Sao_Paulo" >> /usr/local/etc/php/conf.d/timezone.ini

# Expor porta 80
EXPOSE 80

# Health check
HEALTHCHECK --interval=30s --timeout=3s --start-period=40s --retries=3 \
    CMD curl -f http://localhost/ || exit 1

# Iniciar Apache
CMD ["apache2-foreground"]
