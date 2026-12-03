# 🚀 Quick Start - VORTEX TV Deploy

Guia rápido para fazer deploy no Easypanel em **menos de 10 minutos**.

---

## ⚡ Resumo Ultra-Rápido

```bash
# 1. Preparar (Windows PowerShell)
.\prepare_deploy.ps1

# 2. Git
git init
git add .
git commit -m "Sistema VORTEX TV completo"
git remote add origin https://github.com/SEU-USUARIO/REPO-NAME.git
git push -u origin main

# 3. Easypanel
# - Criar 2 apps: painel (./Dockerfile) e APK (./apk-server/Dockerfile)
# - Domínios: lumiplay.loja-am.top e apklumiplay.loja-am.top
# - Volumes no painel: /var/www/html/private e /var/www/html/uploads

# 4. Instalar
# https://lumiplay.loja-am.top/install_reseller_system.php

# 5. Remover instalador (segurança)
git rm install_reseller_system.php check_reseller_system.php
git commit -m "Remove installers"
git push
```

---

## 📁 Arquivos Importantes

| Arquivo | Descrição |
|---------|-----------|
| **prepare_deploy.ps1** | Script automático de preparação (EXECUTE PRIMEIRO!) |
| **DEPLOY_EASYPANEL.md** | Guia COMPLETO passo-a-passo (25 páginas) |
| **CHECKLIST_DEPLOY.md** | Lista verificação para não esquecer nada |
| **COMANDOS_UTEIS.md** | Comandos prontos para copiar/colar |
| **Dockerfile** | Container do painel PHP |
| **apk-server/Dockerfile** | Container do servidor APK |

---

## ✅ Pré-requisitos

- [ ] VPS com Easypanel instalado
- [ ] Conta GitHub
- [ ] Domínios apontados:
  - `lumiplay.loja-am.top` → IP do VPS
  - `apklumiplay.loja-am.top` → IP do VPS
- [ ] APK `Lumi-Play-2.3.36.apk` no diretório raiz

---

## 🎯 Passos Detalhados

### 1️⃣ Preparação (2 minutos)

#### Windows:
```powershell
cd PainelMaxrebrands
.\prepare_deploy.ps1
```

#### Linux/Mac:
```bash
cd PainelMaxrebrands
chmod +x prepare_deploy.sh
./prepare_deploy.sh
```

**O script faz:**
- ✅ Copia APK para `apk-server/`
- ✅ Verifica todos os arquivos necessários
- ✅ Mostra status do Git

---

### 2️⃣ GitHub (3 minutos)

```bash
# Inicializar
git init

# Adicionar tudo
git add .

# Commit
git commit -m "Sistema VORTEX TV - Painel de Revenda + APK Server"

# Criar repositório no GitHub
# https://github.com/new
# Nome sugerido: vortex-tv-panel

# Conectar e push
git remote add origin https://github.com/SEU-USUARIO/vortex-tv-panel.git
git branch -M main
git push -u origin main
```

---

### 3️⃣ Easypanel - App 1: Painel (5 minutos)

1. **Criar serviço**
   - Easypanel → + Create Service → GitHub

2. **Configurar**
   - Service Name: `vortex-panel`
   - Repository: Seu repo
   - Branch: `main`
   - Build Type: `Dockerfile`
   - Dockerfile Path: `./Dockerfile`
   - Port: `80`

3. **Volumes** ⚠️ **IMPORTANTE!**
   - Volume 1: `/var/www/html/private`
   - Volume 2: `/var/www/html/uploads`

4. **Domínio**
   - Domain: `lumiplay.loja-am.top`
   - Enable HTTPS: ✅

5. **Deploy**
   - Clique em Deploy
   - Aguarde 3-5 minutos

---

### 4️⃣ Easypanel - App 2: APK Server (2 minutos)

1. **Criar serviço**
   - Easypanel → + Create Service → GitHub

2. **Configurar**
   - Service Name: `vortex-apk-server`
   - Repository: Mesmo repo
   - Branch: `main`
   - Build Type: `Dockerfile`
   - Dockerfile Path: `./apk-server/Dockerfile`
   - Port: `80`

3. **Domínio**
   - Domain: `apklumiplay.loja-am.top`
   - Enable HTTPS: ✅

4. **Deploy**
   - Clique em Deploy
   - Aguarde 1-2 minutos

---

### 5️⃣ Instalar Sistema de Revenda (1 minuto)

1. Acesse: `https://lumiplay.loja-am.top/install_reseller_system.php`
2. Veja mensagens verdes de sucesso
3. Verifique: `https://lumiplay.loja-am.top/check_reseller_system.php`

---

### 6️⃣ Segurança (1 minuto)

```bash
# Remover instaladores
git rm install_reseller_system.php check_reseller_system.php

# Commit
git commit -m "Remove installers for security"

# Push (Easypanel fará redeploy automático)
git push
```

---

## ✅ Verificação Final

Teste estas URLs:

| URL | Deve mostrar |
|-----|--------------|
| `https://lumiplay.loja-am.top` | Login do painel |
| `https://lumiplay.loja-am.top/reseller_login.php` | Login revenda |
| `https://apklumiplay.loja-am.top` | Página download APK |
| `https://apklumiplay.loja-am.top/downloads/Lumi-Play-2.3.36.apk` | Download do APK |

---

## 🎉 Pronto!

Seu sistema está no ar! 

**Próximos passos:**
1. Login admin: `https://lumiplay.loja-am.top/login.php`
2. Ir em **"Revendas"** no menu
3. Criar sua primeira Revenda Master
4. Começar a adicionar usuários!

---

## 📚 Documentação Completa

- **DEPLOY_EASYPANEL.md** - Guia detalhado com screenshots
- **CHECKLIST_DEPLOY.md** - Lista completa de verificação
- **COMANDOS_UTEIS.md** - Comandos prontos para manutenção
- **REVENDA_README.md** - Como usar o sistema de revenda

---

## 🆘 Problemas?

| Problema | Solução |
|----------|---------|
| Painel não carrega | Ver logs no Easypanel, verificar volumes |
| Banco vazio após redeploy | Volumes não configurados |
| APK retorna 404 | APK não está no container, rebuild necessário |
| Erro SQLite permission | `docker exec vortex-panel chmod 777 /var/www/html/private` |

Veja **COMANDOS_UTEIS.md** para mais troubleshooting.

---

## 📞 URLs Finais

- **Painel Admin**: https://lumiplay.loja-am.top/login.php
- **Painel Revenda**: https://lumiplay.loja-am.top/reseller_login.php
- **Download APK**: https://apklumiplay.loja-am.top

---

**Tempo total estimado: 10-15 minutos** ⏱️

**Desenvolvido para VORTEX TV** 🚀
