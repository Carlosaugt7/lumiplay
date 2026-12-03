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
COPY apk-server/mime.types /etc/nginx/mime.types

# Ajustar permissões
RUN chmod -R 755 /usr/share/nginx/html

# Expor porta 80
EXPOSE 80

# Iniciar Nginx em foreground
CMD ["nginx", "-g", "daemon off;"]
