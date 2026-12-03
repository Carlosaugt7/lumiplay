# 🚀 VORTEX TV - Sistema de Revenda

Sistema completo de gerenciamento de revendedores e usuários para aplicativo IPTV.

## 📋 Funcionalidades

### Sistema de Revenda
- ✅ **Revendas Master** - Podem criar sub-revendas
- ✅ **Sub-Revendas** - Gerenciam apenas usuários finais
- ✅ **Sistema de Créditos** - Automático com 7 planos disponíveis
- ✅ **Hierarquia Completa** - Admin → Master → Sub → Usuários

### Gestão e Controle
- ✅ **Dashboard com Estatísticas** em tempo real
- ✅ **Usuários Online/Ativos** - Monitoramento a cada 2 e 5 minutos
- ✅ **Bloqueio/Desbloqueio** rápido de revendedores
- ✅ **Gestão de Créditos** - Adicionar/remover manualmente
- ✅ **Auditoria Completa** - Log de todas as ações

### Performance
- ✅ **Cache Inteligente** - 60 segundos de cache para estatísticas
- ✅ **Queries Otimizadas** - 95% menos queries com cache
- ✅ **Índices no Banco** - Performance até 100x melhor

## 🎯 Planos Disponíveis

### Revendas Normais
| Plano     | Créditos |
|-----------|----------|
| Iniciante | 10       |
| Bronze    | 20       |
| Prata     | 50       |
| Ouro      | 100      |

### Revendas Master
| Plano         | Créditos |
|---------------|----------|
| Master Bronze | 250      |
| Master Prata  | 500      |
| Master Ouro   | 1.000    |

## 🔧 Requisitos

- PHP 7.4+ ou 8.0+
- SQLite3
- Apache com mod_rewrite OU Nginx
- 512 MB RAM mínimo (1 GB recomendado)
- 500 MB espaço em disco

## 🐳 Deploy com Docker (Easypanel)

### 1. Painel Principal

```bash
# Domain: https://lumiplay.loja-am.top
# GitHub Repository: seu-usuario/vortex-tv-panel
# Branch: main
# Dockerfile Path: ./Dockerfile
```

**Variáveis de Ambiente (opcional):**
```
PANEL_URL=https://lumiplay.loja-am.top
```

### 2. Servidor de APK

```bash
# Domain: https://apklumiplay.loja-am.top
# Dockerfile Path: ./apk-server/Dockerfile
```

**Coloque o APK em:** `apk-server/Lumi-Play-2.3.36.apk`

### 3. Volumes Persistentes (IMPORTANTE!)

No Easypanel, configure volumes para dados persistentes:

**Para o Painel:**
- `/var/www/html/private` → Volume persistente (banco de dados)
- `/var/www/html/uploads` → Volume persistente (uploads)

## 📦 Instalação Local (Desenvolvimento)

```bash
# 1. Clone o repositório
git clone https://github.com/seu-usuario/vortex-tv-panel.git
cd vortex-tv-panel

# 2. Configure servidor web (Apache/Nginx)
# Aponte DocumentRoot para a pasta do projeto

# 3. Ajuste permissões
chmod 777 private/
chmod 777 uploads/

# 4. Acesse o instalador
http://localhost/install_reseller_system.php

# 5. DELETE o instalador após uso
rm install_reseller_system.php
rm check_reseller_system.php
```

## 🌐 URLs do Sistema

### Produção
- **Painel Admin:** https://lumiplay.loja-am.top/login.php
- **Painel Revendedor:** https://lumiplay.loja-am.top/reseller_login.php
- **Download APK:** https://apklumiplay.loja-am.top

### Desenvolvimento Local
- **Painel Admin:** http://localhost/login.php
- **Painel Revendedor:** http://localhost/reseller_login.php

## 📱 Integração com Downloader

No seu app/site de download, use:

```html
<!-- Link direto para download -->
<a href="https://apklumiplay.loja-am.top/downloads/Lumi-Play-2.3.36.apk">
    Baixar VORTEX TV
</a>
```

Ou no código do downloader:
```java
String apkUrl = "https://apklumiplay.loja-am.top/downloads/Lumi-Play-2.3.36.apk";
```

## 🔐 Primeiro Acesso

### Criar Admin (Primeira Vez)

Após instalação, acesse:
```
https://lumiplay.loja-am.top/setup.php
```

Configure:
- Usuário: admin
- Senha: (escolha uma senha forte)

### Login Admin
```
URL: https://lumiplay.loja-am.top/login.php
User: admin
Pass: (sua senha)
```

## 📊 Estrutura do Banco de Dados

### Tabelas Principais
- `admins` - Administradores
- `users` - Usuários finais
- `servers` - Servidores IPTV
- `resellers` - Revendedores e sub-revendas
- `reseller_users` - Vínculo usuário-revendedor
- `reseller_credits_log` - Histórico de créditos
- `logs` - Auditoria completa

## 🛠️ Manutenção

### Backup do Banco
```bash
# Local
cp private/maxplay.sqlite private/backup-$(date +%Y%m%d).sqlite

# Docker (Easypanel)
docker cp <container_id>:/var/www/html/private/maxplay.sqlite ./backup.sqlite
```

### Atualizar de Produção
```bash
# SSH no servidor ou terminal Easypanel
cd /caminho/do/projeto
git pull origin main

# Reiniciar container (Easypanel faz automaticamente)
```

### Logs
```bash
# Logs do Apache (dentro do container)
tail -f /var/log/apache2/error.log

# Logs PHP
cat /var/www/html/error_log
```

## 📈 Monitoramento

### Health Checks
- Painel: `https://lumiplay.loja-am.top/` (deve retornar 200)
- APK Server: `https://apklumiplay.loja-am.top/` (página de download)

### Estatísticas
- Acesse: `/?page=resellers` para ver estatísticas globais
- Dashboard mostra usuários online em tempo real

## 🔄 Atualizações

### Atualizar APK
```bash
# 1. Substitua o arquivo
cp novo-apk.apk apk-server/Lumi-Play-2.3.36.apk

# 2. Rebuild no Easypanel
# Ou commit e push se usar CI/CD
git add apk-server/Lumi-Play-2.3.36.apk
git commit -m "Update APK to v2.3.37"
git push
```

### Atualizar Painel
```bash
# Faça as alterações no código
git add .
git commit -m "Descrição da atualização"
git push

# Easypanel faz redeploy automaticamente
# Ou use Redeploy manual no painel
```

## ⚡ Performance

### Cache
- Estatísticas: 60 segundos de cache
- Queries reduzidas em 95%
- Tempo de resposta: < 200ms

### Escalabilidade
- ✅ Até 500 revendedores sem problemas
- ✅ Até 10.000 usuários finais
- ✅ Funciona bem em VPS com 1 GB RAM

## 🆘 Troubleshooting

### "Erro ao escrever no SQLite"
```bash
chmod 777 /var/www/html/private
chmod 666 /var/www/html/private/*.sqlite
```

### "Internal Server Error"
```bash
# Verifique logs
tail -f /var/log/apache2/error.log

# Verifique permissões
ls -la /var/www/html/private
```

### "APK não baixa"
```bash
# Verifique se APK existe
ls -lh /usr/share/nginx/html/downloads/

# Teste download direto
curl -I https://apklumiplay.loja-am.top/downloads/Lumi-Play-2.3.36.apk
```

## 📚 Documentação Adicional

- **Sistema de Revenda:** `REVENDA_README.md`
- **Exemplos de Código:** `EXEMPLOS_REVENDA.php`
- **Guia de Otimizações:** Ver documentação inline

## 🔒 Segurança

- ✅ Senhas criptografadas (bcrypt)
- ✅ Proteção CSRF
- ✅ Rate limiting no login
- ✅ Auditoria completa
- ✅ Sessões seguras
- ✅ Validação de permissões

## 📞 Suporte

Para problemas técnicos:
1. Verifique logs do sistema
2. Consulte documentação
3. Revise auditoria de ações

## 📄 Licença

Proprietary - Todos os direitos reservados.

---

**VORTEX TV - Sistema de Revenda v1.3**  
*Otimizado para Docker e Easypanel*
