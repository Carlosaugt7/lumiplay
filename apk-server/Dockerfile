# Dockerfile para Servidor APK - VORTEX TV
# Servidor Nginx simples para download do APK

FROM nginx:alpine

# Metadados
LABEL maintainer="VORTEX TV"
LABEL description="Servidor de Download APK VORTEX TV"

# Criar diretório de downloads
RUN mkdir -p /usr/share/nginx/html/downloads

# Copiar APK (você deve colocar o arquivo aqui antes do build)
COPY apk-server/Lumi-Play-2.3.36.apk /usr/share/nginx/html/downloads/

# Copiar página de download
COPY apk-server/index.html /usr/share/nginx/html/

# Configuração customizada do Nginx
COPY apk-server/nginx.conf /etc/nginx/conf.d/default.conf

# Ajustar permissões
RUN chmod -R 755 /usr/share/nginx/html

# Expor porta 80
EXPOSE 80

# Health check
HEALTHCHECK --interval=30s --timeout=3s --start-period=10s --retries=3 \
    CMD wget --quiet --tries=1 --spider http://localhost/ || exit 1

# Iniciar Nginx
CMD ["nginx", "-g", "daemon off;"]
