# Dockerfile para Servidor APK - Lumi Play
FROM nginx:alpine

LABEL maintainer="Lumi Play"
LABEL description="Servidor de Download APK Lumi Play"

RUN mkdir -p /usr/share/nginx/html/downloads

COPY apk-server/Lumi-Play-2.3.36.apk /usr/share/nginx/html/downloads/
COPY apk-server/index.html /usr/share/nginx/html/
COPY apk-server/version.json /usr/share/nginx/html/
COPY apk-server/favicon.ico /usr/share/nginx/html/
COPY assets/lumi_logo_full.png /usr/share/nginx/html/lumi-logo.png
COPY apk-server/nginx.conf /etc/nginx/conf.d/default.conf
COPY apk-server/mime.types /etc/nginx/mime.types

RUN chmod -R 755 /usr/share/nginx/html

EXPOSE 80

CMD ["nginx", "-g", "daemon off;"]
