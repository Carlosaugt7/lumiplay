# 🔧 Variáveis de Ambiente - VORTEX TV

Guia completo de variáveis de ambiente para o deploy no Easypanel.

---

## ✅ Resposta Rápida

**NÃO é obrigatório** configurar variáveis de ambiente. O sistema funciona sem nenhuma configuração adicional.

Mas existem algumas **opcionais recomendadas** para melhorar performance e logs.

---

## 📋 Variáveis de Ambiente Opcionais

### Para o PAINEL (vortex-panel)

No Easypanel, vá em **Services → vortex-panel → Environment** e adicione:

```env
# Timezone (Recomendado)
TZ=America/Sao_Paulo

# Limites PHP (Opcional - já configurado no Dockerfile)
PHP_MEMORY_LIMIT=256M
PHP_UPLOAD_MAX_FILESIZE=100M
PHP_POST_MAX_SIZE=100M
PHP_MAX_EXECUTION_TIME=300

# Modo de erro PHP (Desenvolvimento vs Produção)
# Em PRODUÇÃO use: production
# Em DESENVOLVIMENTO use: development
PHP_ERROR_REPORTING=production

# SQLite (Opcional - para debug)
SQLITE_DEBUG=false
```

---

## 🌐 Para o APK SERVER (vortex-apk-server)

No Easypanel, vá em **Services → vortex-apk-server → Environment**:

```env
# Timezone
TZ=America/Sao_Paulo

# Logs do Nginx (Opcional)
NGINX_ACCESS_LOG=/var/log/nginx/access.log
NGINX_ERROR_LOG=/var/log/nginx/error.log
```

---

## 🎯 Configuração Recomendada Mínima

### PAINEL
```env
TZ=America/Sao_Paulo
```

### APK SERVER
```env
TZ=America/Sao_Paulo
```

**Apenas isso já é suficiente!** O resto está configurado no Dockerfile.

---

## 🔐 Variáveis de Ambiente NÃO Necessárias

Você **NÃO precisa** configurar:

- ❌ `DATABASE_URL` - SQLite é arquivo local
- ❌ `DB_HOST`, `DB_USER`, `DB_PASSWORD` - Não usamos MySQL/PostgreSQL
- ❌ `SECRET_KEY` - Sistema gerencia internamente
- ❌ `API_KEY` - Não necessário
- ❌ `ADMIN_PASSWORD` - Configurado no banco de dados

---

## 📊 Comparação: Com vs Sem Variáveis

| Aspecto | Sem Variáveis | Com Variáveis |
|---------|---------------|---------------|
| **Funciona?** | ✅ Sim | ✅ Sim |
| **Performance** | ⚡ Boa | ⚡ Boa |
| **Timezone** | ⚠️ UTC | ✅ São Paulo |
| **Logs** | ✅ Funcionam | ✅ Funcionam melhor |
| **Debug** | ⚠️ Mais difícil | ✅ Mais fácil |

---

## 🛠️ Como Configurar no Easypanel

### Passo a Passo:

1. **Acesse seu Easypanel**
2. Vá em **Services**
3. Clique no serviço (**vortex-panel** ou **vortex-apk-server**)
4. Clique na aba **"Environment"**
5. Clique em **"+ Add Variable"**
6. Adicione as variáveis:
   - **Key**: `TZ`
   - **Value**: `America/Sao_Paulo`
7. Clique em **"Save"**
8. Clique em **"Restart"** (se já estiver rodando)

---

## 🌍 Timezones Disponíveis

Escolha baseado na sua localização:

```env
# Brasil
TZ=America/Sao_Paulo       # SP, RJ, MG, PR, SC, RS, ES, GO, DF, etc.
TZ=America/Manaus          # AM, RR, RO, AC (horário do Amazonas)
TZ=America/Fortaleza       # CE, MA, PI, RN, PB, PE, AL, SE, BA (Nordeste)
TZ=America/Belem           # PA, AP (Norte)
TZ=America/Campo_Grande    # MS, MT (Centro-Oeste com horário de verão)
TZ=America/Cuiaba          # MT (sem horário de verão)

# Portugal
TZ=Europe/Lisbon           # Lisboa, Porto, etc.

# Outros países lusófonos
TZ=Africa/Luanda           # Angola
TZ=Africa/Maputo           # Moçambique
TZ=Atlantic/Cape_Verde     # Cabo Verde
```

---

## 📝 Exemplo Completo de Configuração

### PAINEL (Configuração Completa Opcional)

```env
# === BÁSICO ===
TZ=America/Sao_Paulo

# === PHP (já configurado no Dockerfile, mas pode sobrescrever) ===
PHP_MEMORY_LIMIT=256M
PHP_UPLOAD_MAX_FILESIZE=100M
PHP_POST_MAX_SIZE=100M
PHP_MAX_EXECUTION_TIME=300

# === MODO ===
# production = esconde erros do usuário (recomendado)
# development = mostra todos os erros (apenas para debug)
PHP_ERROR_REPORTING=production

# === LOGS ===
# Nível de log do Apache
# error, warn, info, debug
APACHE_LOG_LEVEL=warn

# === SQLITE (opcional) ===
SQLITE_DEBUG=false
SQLITE_SYNCHRONOUS=NORMAL
SQLITE_JOURNAL_MODE=WAL
```

### APK SERVER (Configuração Completa Opcional)

```env
# === BÁSICO ===
TZ=America/Sao_Paulo

# === NGINX ===
NGINX_WORKER_PROCESSES=auto
NGINX_WORKER_CONNECTIONS=1024

# === LOGS ===
NGINX_ACCESS_LOG=/var/log/nginx/access.log
NGINX_ERROR_LOG=/var/log/nginx/error.log
```

---

## 🔍 Como Verificar se Está Funcionando

### Verificar Timezone

Após configurar, acesse o container:

```bash
# No Easypanel, vá em Services → vortex-panel → Terminal
# Ou use SSH

# Verificar timezone
date

# Deve mostrar algo como:
# Thu Dec  3 14:30:00 -03 2026
#                      ^^^ (horário de Brasília)
```

### Verificar Variáveis PHP

Crie um arquivo temporário `info.php`:

```php
<?php
phpinfo();
```

Acesse: `https://lumiplay.loja-am.top/info.php`

Procure por:
- `date.timezone` → Deve estar `America/Sao_Paulo`
- `memory_limit` → Deve estar `256M`
- `upload_max_filesize` → Deve estar `100M`

**⚠️ IMPORTANTE**: Remova o arquivo `info.php` após verificar (segurança)!

---

## 🚫 Variáveis que NÃO Devem Ser Usadas

Evite adicionar estas variáveis (conflitam com o sistema):

```env
# ❌ NÃO USE
DOCUMENT_ROOT=/var/www/html  # Já definido
APACHE_RUN_USER=www-data     # Já definido
APACHE_RUN_GROUP=www-data    # Já definido
DB_CONNECTION=sqlite         # Já é SQLite
```

---

## 🎯 Minha Recomendação

Para **99% dos casos**, use apenas:

### PAINEL
```env
TZ=America/Sao_Paulo
```

### APK SERVER
```env
TZ=America/Sao_Paulo
```

**Pronto!** Não precisa de mais nada. O Dockerfile já configurou todo o resto.

---

## 🔄 Quando Adicionar Mais Variáveis

Adicione variáveis PHP adicionais **SOMENTE SE**:

1. ❌ Erros de memória (`PHP_MEMORY_LIMIT`)
2. ❌ Uploads falhando (`PHP_UPLOAD_MAX_FILESIZE`)
3. ❌ Timeouts (`PHP_MAX_EXECUTION_TIME`)
4. 🐛 Precisa debugar (`PHP_ERROR_REPORTING=development`)

Caso contrário, **deixe como está** (configuração do Dockerfile).

---

## 📞 Configuração por Ambiente

### Desenvolvimento (Teste)
```env
TZ=America/Sao_Paulo
PHP_ERROR_REPORTING=development
SQLITE_DEBUG=true
```

### Produção (Real)
```env
TZ=America/Sao_Paulo
PHP_ERROR_REPORTING=production
```

---

## ✅ Checklist Final

Antes de fazer deploy:

- [ ] Timezone configurado (`TZ`)
- [ ] PHP_ERROR_REPORTING em `production`
- [ ] Nenhuma senha ou token exposto nas variáveis
- [ ] Variáveis desnecessárias removidas

---

## 🎉 Conclusão

**Resumo ultra-rápido**:

1. ✅ Configure apenas `TZ=America/Sao_Paulo`
2. ✅ Deixe o resto como está (Dockerfile configurou tudo)
3. ✅ Adicione mais variáveis **apenas se necessário**

**O sistema funcionará perfeitamente sem variáveis de ambiente!**

---

## 📚 Referências

- Timezones PHP: https://www.php.net/manual/en/timezones.php
- Configuração PHP: https://www.php.net/manual/en/ini.core.php
- Nginx Environment: https://nginx.org/en/docs/

---

**Dúvidas?** O sistema já está pré-configurado no Dockerfile para funcionar out-of-the-box! 🚀
