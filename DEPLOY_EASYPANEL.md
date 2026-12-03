# 🚀 Guia de Deploy - VORTEX TV no Easypanel

Este guia mostra como fazer deploy completo do sistema VORTEX TV (Painel + APK Server) no Easypanel com Docker.

## 📋 Pré-requisitos

- ✅ VPS com Easypanel instalado
- ✅ Conta GitHub
- ✅ Domínios configurados:
  - `lumiplay.loja-am.top` → Painel
  - `apklumiplay.loja-am.top` → Servidor APK
- ✅ Arquivo APK: `Lumi-Play-2.3.36.apk`

## 📦 Preparação

### 1. Copiar o APK

**IMPORTANTE**: Copie o APK para o diretório `apk-server/` antes de fazer o commit:

```bash
# Windows (PowerShell)
Copy-Item "Lumi-Play-2.3.36.apk" "apk-server\"

# Linux/Mac
cp Lumi-Play-2.3.36.apk apk-server/
```

### 2. Criar Repositório Git

```bash
# Inicializar Git (se ainda não estiver)
git init

# Adicionar arquivos
git add .

# Commit inicial
git commit -m "Sistema VORTEX TV - Painel de Revenda + APK Server"

# Criar repositório no GitHub
# 1. Acesse: https://github.com/new
# 2. Nome: vortex-tv-panel (ou outro nome)
# 3. Privado: Recomendado
# 4. NÃO adicione README, .gitignore ou license (já temos)

# Adicionar remote e fazer push
git remote add origin https://github.com/SEU-USUARIO/vortex-tv-panel.git
git branch -M main
git push -u origin main
```

## 🌐 Deploy no Easypanel

### APLICAÇÃO 1: Painel Principal

#### 1.1. Criar Serviço

1. Acesse seu **Easypanel**
2. Clique em **"+ Create Service"** ou **"+ Criar Serviço"**
3. Selecione **"GitHub"**

#### 1.2. Configurar Build

- **Service Name**: `vortex-panel`
- **Repository**: Selecione seu repositório
- **Branch**: `main`
- **Build Type**: `Dockerfile`
- **Dockerfile Path**: `./Dockerfile`
- **Port**: `80`

#### 1.3. Configurar Volumes (IMPORTANTE!)

Na aba **"Volumes"** ou **"Mounts"**, adicione 2 volumes:

| Mount Path | Descrição |
|------------|-----------|
| `/var/www/html/private` | Banco de dados SQLite |
| `/var/www/html/uploads` | Imagens de perfil |

**Estes volumes são ESSENCIAIS** para:
- ✅ Persistir banco de dados entre deploys
- ✅ Manter uploads de imagens
- ✅ Não perder dados ao reiniciar

#### 1.4. Configurar Domínio

1. Vá para a aba **"Domains"**
2. Clique em **"+ Add Domain"**
3. Digite: `lumiplay.loja-am.top`
4. Habilite **"Enable HTTPS"** (Let's Encrypt)
5. Salve

#### 1.5. Variáveis de Ambiente (Opcional)

Você pode adicionar na aba **"Environment"**:

```
TZ=America/Sao_Paulo
PHP_MEMORY_LIMIT=256M
```

#### 1.6. Deploy

1. Clique em **"Deploy"**
2. Aguarde o build (3-5 minutos)
3. Acompanhe os logs em tempo real

---

### APLICAÇÃO 2: Servidor APK

#### 2.1. Criar Serviço

1. No Easypanel, clique em **"+ Create Service"** novamente
2. Selecione **"GitHub"**

#### 2.2. Configurar Build

- **Service Name**: `vortex-apk-server`
- **Repository**: Mesmo repositório anterior
- **Branch**: `main`
- **Build Type**: `Dockerfile`
- **Dockerfile Path**: `./apk-server/Dockerfile`
- **Port**: `80`

#### 2.3. Configurar Domínio

1. Vá para a aba **"Domains"**
2. Clique em **"+ Add Domain"**
3. Digite: `apklumiplay.loja-am.top`
4. Habilite **"Enable HTTPS"**
5. Salve

#### 2.4. Deploy

1. Clique em **"Deploy"**
2. Aguarde o build (1-2 minutos, mais rápido que o painel)

---

## ⚙️ Pós-Deploy

### 1. Instalar Sistema de Revenda

Após o deploy do **Painel** ser concluído:

1. Acesse: `https://lumiplay.loja-am.top/install_reseller_system.php`
2. A instalação será automática
3. Você verá uma mensagem de sucesso
4. **Anote o resultado** (criação de tabelas, índices, etc.)

### 2. Verificar Instalação

Acesse: `https://lumiplay.loja-am.top/check_reseller_system.php`

Deve mostrar:
- ✅ Tabela `resellers` existe
- ✅ Tabela `reseller_credits_log` existe
- ✅ Tabela `reseller_users` existe
- ✅ Índices criados
- ✅ Permissões corretas

### 3. Remover Arquivos de Instalação (SEGURANÇA!)

**IMPORTANTE**: Por segurança, remova os instaladores após uso.

Via Git:
```bash
# Remover arquivos
git rm install_reseller_system.php check_reseller_system.php
git commit -m "Remove installers for security"
git push

# Redeploy no Easypanel (automático se configurado)
```

Ou via SSH no servidor:
```bash
rm /var/www/html/install_reseller_system.php
rm /var/www/html/check_reseller_system.php
```

### 4. Fazer Login

1. Acesse: `https://lumiplay.loja-am.top/login.php`
2. Use as credenciais de admin já cadastradas no sistema
3. Vá em **"Revendas"** no menu
4. Comece a criar seus revendedores!

### 5. Testar Download do APK

1. Acesse: `https://apklumiplay.loja-am.top`
2. Clique em **"Baixar APK"**
3. Instale no Android e teste

---

## 🔄 Atualizações Futuras

### Atualizar Código

```bash
# Fazer mudanças no código
git add .
git commit -m "Descrição das mudanças"
git push

# O Easypanel fará redeploy automático (se configurado)
# Ou clique em "Redeploy" manualmente na interface
```

### Atualizar APK

```bash
# 1. Substituir o arquivo APK
cp nova-versao.apk apk-server/Lumi-Play-2.3.36.apk

# 2. Atualizar versão em apk-server/index.html
# Edite as linhas com "2.3.36" e "Dezembro 2026"

# 3. Commit e push
git add apk-server/
git commit -m "Atualizar APK para versão X.X.X"
git push
```

---

## 📊 Monitoramento

### Logs do Painel

No Easypanel, vá para o serviço `vortex-panel`:
1. Clique na aba **"Logs"**
2. Veja logs em tempo real do Apache/PHP

### Logs do APK Server

No serviço `vortex-apk-server`:
1. Aba **"Logs"**
2. Veja logs do Nginx

### Usar SSH

Se precisar acessar diretamente:

```bash
# Painel
docker exec -it vortex-panel bash

# Verificar banco de dados
sqlite3 /var/www/html/private/panel.db "SELECT COUNT(*) FROM resellers;"

# APK Server
docker exec -it vortex-apk-server sh
ls -lh /usr/share/nginx/html/downloads/
```

---

## 🛡️ Segurança

### ✅ Checklist Pós-Deploy

- [ ] Remover `install_reseller_system.php`
- [ ] Remover `check_reseller_system.php`
- [ ] HTTPS habilitado em ambos domínios
- [ ] Volumes configurados (banco persistente)
- [ ] Senha forte do admin
- [ ] Backup do banco de dados configurado

### Backup do Banco de Dados

```bash
# SSH no container
docker exec vortex-panel bash

# Backup
cp /var/www/html/private/panel.db /var/www/html/private/panel_backup_$(date +%Y%m%d).db

# Download via SFTP/SCP
# Ou configure backup automático do volume no Easypanel
```

---

## 🆘 Troubleshooting

### Painel não carrega

1. **Verifique logs**: Easypanel → Logs
2. **Teste health check**:
   ```bash
   curl https://lumiplay.loja-am.top
   ```
3. **Verifique volumes**: Devem estar montados
4. **Reconstrua**: Clique em "Rebuild" no Easypanel

### Banco de dados vazio após redeploy

❌ **Causa**: Volumes não configurados
✅ **Solução**: 
1. Configure os volumes `/var/www/html/private` e `/var/www/html/uploads`
2. Restaure backup do banco

### APK não baixa (404)

1. **Verifique se o APK existe**:
   ```bash
   docker exec vortex-apk-server ls -lh /usr/share/nginx/html/downloads/
   ```
2. **Reconstrua a imagem**: O APK deve estar no diretório antes do build
3. **Veja logs do Nginx**

### Erro de permissão SQLite

```bash
docker exec vortex-panel bash
chmod 777 /var/www/html/private
chmod 666 /var/www/html/private/panel.db
```

---

## 📞 URLs Finais

| Serviço | URL |
|---------|-----|
| **Painel Admin** | https://lumiplay.loja-am.top/login.php |
| **Painel Revenda** | https://lumiplay.loja-am.top/reseller_login.php |
| **Download APK** | https://apklumiplay.loja-am.top |
| **API Account** | https://lumiplay.loja-am.top/api/account_server.php |

---

## ✅ Checklist Final

Após seguir este guia, você deve ter:

- [x] Painel rodando em `https://lumiplay.loja-am.top`
- [x] APK disponível em `https://apklumiplay.loja-am.top`
- [x] Sistema de revenda instalado e funcional
- [x] HTTPS ativo em ambos domínios
- [x] Volumes persistentes configurados
- [x] Instaladores removidos (segurança)
- [x] Backup do banco configurado

---

## 🎉 Pronto!

Seu sistema VORTEX TV está no ar! 

**Próximos passos**:
1. Criar sua primeira Revenda Master
2. Configurar planos e créditos
3. Começar a adicionar usuários
4. Monitorar estatísticas em tempo real

---

**Desenvolvido com ❤️ para VORTEX TV**

📧 Dúvidas? Consulte a documentação completa em `/README.md` e `/REVENDA_README.md`
