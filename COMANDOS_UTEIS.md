# 🔧 Comandos Úteis - VORTEX TV

Comandos prontos para copiar e colar durante deploy e manutenção.

---

## 📦 1. PREPARAÇÃO LOCAL

### Windows (PowerShell)

```powershell
# Copiar APK para diretório correto
Copy-Item "Lumi-Play-2.3.36.apk" "apk-server\"

# Verificar se copiou
Test-Path "apk-server\Lumi-Play-2.3.36.apk"

# Ver tamanho do APK
(Get-Item "apk-server\Lumi-Play-2.3.36.apk").Length / 1MB

# Testar build local (opcional)
docker build -t vortex-panel-test .
docker build -t vortex-apk-test .\apk-server

# Executar local para testar
docker run -d -p 8080:80 --name panel-test vortex-panel-test
docker run -d -p 8081:80 --name apk-test vortex-apk-test

# Abrir no navegador
Start-Process "http://localhost:8080"
Start-Process "http://localhost:8081"

# Parar e remover containers de teste
docker stop panel-test apk-test
docker rm panel-test apk-test
```

### Linux/Mac (Bash)

```bash
# Copiar APK para diretório correto
cp Lumi-Play-2.3.36.apk apk-server/

# Verificar se copiou
ls -lh apk-server/Lumi-Play-2.3.36.apk

# Testar build local (opcional)
docker build -t vortex-panel-test .
docker build -t vortex-apk-test ./apk-server

# Executar local para testar
docker run -d -p 8080:80 --name panel-test vortex-panel-test
docker run -d -p 8081:80 --name apk-test vortex-apk-test

# Abrir no navegador
open http://localhost:8080
open http://localhost:8081

# Parar e remover containers de teste
docker stop panel-test apk-test
docker rm panel-test apk-test
```

---

## 🌐 2. GIT & GITHUB

```bash
# Inicializar Git (primeira vez)
git init

# Verificar status
git status

# Adicionar todos os arquivos
git add .

# Commit inicial
git commit -m "Sistema VORTEX TV - Painel de Revenda + APK Server completo"

# Criar branch main (se necessário)
git branch -M main

# Adicionar repositório remoto (substitua SEU-USUARIO e REPO-NAME)
git remote add origin https://github.com/SEU-USUARIO/REPO-NAME.git

# Verificar remote
git remote -v

# Push inicial
git push -u origin main

# ===== ATUALIZAÇÕES FUTURAS =====

# Ver mudanças
git diff

# Adicionar arquivos modificados
git add .

# Commit com mensagem
git commit -m "Descrição da mudança"

# Push
git push

# ===== ATUALIZAR APK =====

# Copiar novo APK
cp nova-versao.apk apk-server/Lumi-Play-2.3.36.apk

# Commit e push
git add apk-server/
git commit -m "Atualizar APK para versão X.X.X"
git push
```

---

## 🐳 3. DOCKER LOCAL

### Builds

```bash
# Build do Painel
docker build -t vortex-panel .

# Build do APK Server
docker build -t vortex-apk-server ./apk-server

# Build sem cache (força rebuild completo)
docker build --no-cache -t vortex-panel .
docker build --no-cache -t vortex-apk-server ./apk-server

# Ver imagens criadas
docker images | grep vortex
```

### Executar Containers

```bash
# Painel (porta 8080)
docker run -d \
  --name vortex-panel \
  -p 8080:80 \
  -v $(pwd)/private:/var/www/html/private \
  -v $(pwd)/uploads:/var/www/html/uploads \
  vortex-panel

# APK Server (porta 8081)
docker run -d \
  --name vortex-apk-server \
  -p 8081:80 \
  vortex-apk-server

# Ver containers rodando
docker ps

# Ver logs
docker logs -f vortex-panel
docker logs -f vortex-apk-server

# Acessar shell do container
docker exec -it vortex-panel bash
docker exec -it vortex-apk-server sh
```

### Parar e Limpar

```bash
# Parar containers
docker stop vortex-panel vortex-apk-server

# Remover containers
docker rm vortex-panel vortex-apk-server

# Remover imagens
docker rmi vortex-panel vortex-apk-server

# Limpar tudo (cuidado!)
docker system prune -a --volumes
```

---

## 🔍 4. INSPEÇÃO E DEBUG

### Verificar Painel

```bash
# Entrar no container
docker exec -it vortex-panel bash

# Ver estrutura de diretórios
ls -la /var/www/html/

# Ver permissões
ls -la /var/www/html/private/
ls -la /var/www/html/uploads/

# Verificar se banco de dados existe
ls -lh /var/www/html/private/panel.db

# Query no banco (verificar revendas)
sqlite3 /var/www/html/private/panel.db "SELECT * FROM resellers;"

# Contar revendas
sqlite3 /var/www/html/private/panel.db "SELECT COUNT(*) FROM resellers;"

# Ver estrutura da tabela
sqlite3 /var/www/html/private/panel.db ".schema resellers"

# Ver logs do Apache
tail -f /var/log/apache2/error.log
tail -f /var/log/apache2/access.log

# Testar PHP
php -v
php -m | grep sqlite

# Verificar configuração Apache
apache2 -V
apache2ctl -M | grep rewrite
```

### Verificar APK Server

```bash
# Entrar no container
docker exec -it vortex-apk-server sh

# Ver arquivos
ls -lh /usr/share/nginx/html/
ls -lh /usr/share/nginx/html/downloads/

# Verificar se APK existe
ls -lh /usr/share/nginx/html/downloads/Lumi-Play-2.3.36.apk

# Ver configuração Nginx
cat /etc/nginx/conf.d/default.conf

# Ver logs
tail -f /var/log/nginx/access.log
tail -f /var/log/nginx/error.log

# Testar Nginx
nginx -t
```

---

## 🗄️ 5. BANCO DE DADOS

### Backup

```bash
# Backup do banco (dentro do container)
docker exec vortex-panel \
  cp /var/www/html/private/panel.db \
  /var/www/html/private/panel_backup_$(date +%Y%m%d_%H%M%S).db

# Copiar backup para host
docker cp vortex-panel:/var/www/html/private/panel.db ./backup_panel.db

# Backup com timestamp
docker cp vortex-panel:/var/www/html/private/panel.db ./backup_$(date +%Y%m%d_%H%M%S).db
```

### Restauração

```bash
# Restaurar backup (do host para container)
docker cp ./backup_panel.db vortex-panel:/var/www/html/private/panel.db

# Ajustar permissões
docker exec vortex-panel chmod 666 /var/www/html/private/panel.db
docker exec vortex-panel chown www-data:www-data /var/www/html/private/panel.db
```

### Queries Úteis

```bash
# Entrar no SQLite
docker exec -it vortex-panel sqlite3 /var/www/html/private/panel.db

# Dentro do SQLite:

# Ver todas as tabelas
.tables

# Ver revendas
SELECT id, username, is_master, credits_total, credits_used, blocked FROM resellers;

# Ver estatísticas
SELECT 
  COUNT(*) as total_revendas,
  SUM(CASE WHEN is_master = 1 THEN 1 ELSE 0 END) as masters,
  SUM(credits_total) as total_creditos,
  SUM(credits_used) as creditos_usados
FROM resellers;

# Ver log de créditos (últimos 10)
SELECT * FROM reseller_credits_log ORDER BY created_at DESC LIMIT 10;

# Ver usuários por revenda
SELECT r.username, COUNT(ru.user_id) as users_count
FROM resellers r
LEFT JOIN reseller_users ru ON r.id = ru.reseller_id
GROUP BY r.id, r.username;

# Sair do SQLite
.quit
```

---

## 🌐 6. TESTES DE CONECTIVIDADE

```bash
# Testar se painel responde
curl -I https://lumiplay.loja-am.top

# Testar se APK server responde
curl -I https://apklumiplay.loja-am.top

# Baixar APK via curl
curl -o teste.apk https://apklumiplay.loja-am.top/downloads/Lumi-Play-2.3.36.apk

# Ver tamanho do arquivo baixado
ls -lh teste.apk

# Testar SSL/HTTPS
openssl s_client -connect lumiplay.loja-am.top:443 -servername lumiplay.loja-am.top

# Verificar certificado
echo | openssl s_client -connect lumiplay.loja-am.top:443 2>/dev/null | openssl x509 -noout -dates

# Testar DNS
nslookup lumiplay.loja-am.top
nslookup apklumiplay.loja-am.top

# Ping
ping -c 4 lumiplay.loja-am.top
```

---

## 🔧 7. CORREÇÕES RÁPIDAS

### Corrigir Permissões (Painel)

```bash
# Executar dentro do container
docker exec vortex-panel bash -c "
  chmod -R 755 /var/www/html
  chmod -R 777 /var/www/html/private
  chmod -R 777 /var/www/html/uploads
  chown -R www-data:www-data /var/www/html
"

# Verificar
docker exec vortex-panel ls -la /var/www/html/private/
```

### Corrigir Banco de Dados

```bash
# Se banco estiver corrompido
docker exec vortex-panel bash -c "
  cd /var/www/html/private
  sqlite3 panel.db 'PRAGMA integrity_check;'
"

# Recriar banco (CUIDADO - apaga dados!)
docker exec vortex-panel rm -f /var/www/html/private/panel.db

# Reinstalar sistema (acesse pelo navegador)
# https://lumiplay.loja-am.top/install_reseller_system.php
```

### Reiniciar Serviços

```bash
# Reiniciar Painel
docker restart vortex-panel

# Reiniciar APK Server
docker restart vortex-apk-server

# Reiniciar ambos
docker restart vortex-panel vortex-apk-server

# Ver status
docker ps --filter name=vortex
```

---

## 📊 8. MONITORAMENTO

### Ver Uso de Recursos

```bash
# Uso de CPU/RAM/Rede
docker stats vortex-panel vortex-apk-server

# Ver apenas painel
docker stats vortex-panel

# Uma vez (não fica assistindo)
docker stats --no-stream vortex-panel vortex-apk-server
```

### Health Check

```bash
# Ver saúde do container
docker inspect --format='{{.State.Health.Status}}' vortex-panel
docker inspect --format='{{.State.Health.Status}}' vortex-apk-server

# Ver últimos health checks
docker inspect vortex-panel | jq '.[0].State.Health'
```

### Logs

```bash
# Últimas 100 linhas
docker logs --tail 100 vortex-panel
docker logs --tail 100 vortex-apk-server

# Tempo real (Ctrl+C para sair)
docker logs -f vortex-panel
docker logs -f vortex-apk-server

# Desde uma data específica
docker logs --since "2026-12-03T10:00:00" vortex-panel

# Últimas 1 hora
docker logs --since 1h vortex-panel
```

---

## 🔒 9. SEGURANÇA

### Remover Instaladores

```bash
# Via Git (recomendado)
git rm install_reseller_system.php check_reseller_system.php
git commit -m "Remove installers for security"
git push

# Direto no container (alternativa)
docker exec vortex-panel rm -f /var/www/html/install_reseller_system.php
docker exec vortex-panel rm -f /var/www/html/check_reseller_system.php
```

### Verificar Segurança

```bash
# Verificar se instaladores foram removidos
docker exec vortex-panel ls -la /var/www/html/install*.php
docker exec vortex-panel ls -la /var/www/html/check*.php

# Verificar permissões sensíveis
docker exec vortex-panel find /var/www/html -type f -perm 0777

# Ver arquivos .htaccess
docker exec vortex-panel cat /var/www/html/.htaccess
docker exec vortex-panel cat /var/www/html/api/.htaccess
```

---

## 📱 10. APK

### Atualizar APK

```bash
# 1. Copiar novo APK
cp nova-versao.apk apk-server/Lumi-Play-2.3.36.apk

# 2. Verificar tamanho
ls -lh apk-server/Lumi-Play-2.3.36.apk

# 3. Atualizar versão no HTML (edite o arquivo)
# apk-server/index.html - linha com "2.3.36"

# 4. Commit
git add apk-server/
git commit -m "Atualizar APK para versão X.X.X"

# 5. Push (Easypanel fará redeploy automático)
git push
```

### Verificar APK no Container

```bash
# Ver se APK está no container
docker exec vortex-apk-server ls -lh /usr/share/nginx/html/downloads/

# Ver tamanho em MB
docker exec vortex-apk-server sh -c "
  ls -lh /usr/share/nginx/html/downloads/Lumi-Play-2.3.36.apk | awk '{print \$5}'
"

# Testar download
curl -I https://apklumiplay.loja-am.top/downloads/Lumi-Play-2.3.36.apk
```

---

## 🆘 11. TROUBLESHOOTING

### Painel não carrega

```bash
# 1. Ver se container está rodando
docker ps | grep vortex-panel

# 2. Ver logs de erro
docker logs --tail 50 vortex-panel | grep -i error

# 3. Testar dentro do container
docker exec vortex-panel curl localhost

# 4. Verificar Apache
docker exec vortex-panel apache2ctl -t

# 5. Reiniciar
docker restart vortex-panel
```

### Banco não persiste após redeploy

```bash
# Verificar volumes no Easypanel
# DEVEM estar configurados:
# - /var/www/html/private
# - /var/www/html/uploads

# Verificar se banco existe
docker exec vortex-panel ls -lh /var/www/html/private/panel.db

# Se não existe, restaurar backup
docker cp backup_panel.db vortex-panel:/var/www/html/private/panel.db
```

### APK retorna 404

```bash
# 1. Verificar se APK existe
docker exec vortex-apk-server ls /usr/share/nginx/html/downloads/

# 2. Se não existe, rebuild é necessário
# O APK deve estar em apk-server/ ANTES do build

# 3. Ver logs do Nginx
docker logs vortex-apk-server | grep -i error

# 4. Testar Nginx config
docker exec vortex-apk-server nginx -t
```

---

## 📞 12. COMANDOS ÚTEIS EASYPANEL

### Via Interface Web

```
# Ver logs em tempo real
Easypanel → Services → vortex-panel → Logs

# Reiniciar serviço
Easypanel → Services → vortex-panel → Actions → Restart

# Rebuild (após mudanças no código)
Easypanel → Services → vortex-panel → Actions → Rebuild

# Ver variáveis de ambiente
Easypanel → Services → vortex-panel → Environment

# Configurar volumes
Easypanel → Services → vortex-panel → Mounts
```

### Via CLI (se disponível)

```bash
# Logs
easypanel logs vortex-panel

# Restart
easypanel restart vortex-panel

# Deploy
easypanel deploy vortex-panel

# Status
easypanel status
```

---

## ✅ COMANDO TUDO-EM-UM

### Deploy Completo (copie e cole)

```bash
# ==== PREPARAÇÃO ====
cp Lumi-Play-2.3.36.apk apk-server/
git init
git add .
git commit -m "Sistema VORTEX TV completo"

# ==== GITHUB (substitua SEU-USUARIO e REPO-NAME) ====
git remote add origin https://github.com/SEU-USUARIO/REPO-NAME.git
git branch -M main
git push -u origin main

# ==== APÓS DEPLOY NO EASYPANEL ====
# 1. Criar serviço painel (Dockerfile: ./Dockerfile)
# 2. Criar serviço APK (Dockerfile: ./apk-server/Dockerfile)
# 3. Configurar volumes: /var/www/html/private e /var/www/html/uploads
# 4. Configurar domínios e HTTPS
# 5. Acessar: https://lumiplay.loja-am.top/install_reseller_system.php
# 6. Remover instaladores (ver comandos acima)

echo "✅ Deploy iniciado! Aguarde builds terminarem."
```

---

**💡 Dica**: Salve este arquivo como favorito para consultar durante manutenção!
