# Dockerfile para Painel Lumi Play
# Otimizado para Easypanel com PHP 8.2 + OPcache

FROM php:8.2-apache

LABEL maintainer="Lumi Play"
LABEL description="Painel Gestor Lumi Play - Administração, Revenda e API"

# Instalar extensões PHP necessárias e OPcache para alto desempenho
RUN apt-get update && apt-get install -y --no-install-recommends \
    sqlite3 \
    libsqlite3-dev \
    libzip-dev \
    zip \
    unzip \
    curl \
    && docker-php-ext-install pdo pdo_sqlite zip opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Habilitar mod_rewrite e mod_headers do Apache
RUN a2enmod rewrite headers expires

# Configurar Apache para aceitar .htaccess
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# Criar diretórios necessários
RUN mkdir -p /var/www/html/private/sessions \
    && mkdir -p /var/www/html/uploads

# Copiar código do painel (filtrado via .dockerignore) e remover pasta do servidor APK
COPY --chown=www-data:www-data . /var/www/html/
RUN rm -rf /var/www/html/apk-server

# Ajustar permissões seguras para volumes persistentes do Easypanel
RUN mkdir -p /var/www/html/private/sessions /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/private /var/www/html/uploads \
    && touch /var/www/html/private/.gitkeep /var/www/html/uploads/.gitkeep

# Configuração do PHP e OPcache
RUN { \
    echo "upload_max_filesize = 32M"; \
    echo "post_max_size = 36M"; \
    echo "memory_limit = 256M"; \
    echo "max_execution_time = 120"; \
    echo "date.timezone = America/Sao_Paulo"; \
    } > /usr/local/etc/php/conf.d/uploads.ini \
    && { \
    echo "opcache.enable=1"; \
    echo "opcache.memory_consumption=128"; \
    echo "opcache.interned_strings_buffer=16"; \
    echo "opcache.max_accelerated_files=4000"; \
    echo "opcache.revalidate_freq=2"; \
    echo "opcache.fast_shutdown=1"; \
    } > /usr/local/etc/php/conf.d/opcache-recommended.ini

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=3s --start-period=30s --retries=3 \
    CMD curl -fsS http://localhost/check.php >/dev/null || curl -fsS http://localhost/login.php >/dev/null || exit 1

CMD ["sh", "-c", "mkdir -p /var/www/html/private/sessions /var/www/html/uploads && chown -R www-data:www-data /var/www/html/private /var/www/html/uploads && exec apache2-foreground"]
