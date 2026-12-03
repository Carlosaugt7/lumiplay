# ✅ Checklist de Deploy - VORTEX TV

Use este checklist para garantir que nada foi esquecido no deploy.

## 📋 PRÉ-DEPLOY

### Preparação Local
- [ ] **Copiar APK** para `apk-server/Lumi-Play-2.3.36.apk`
- [ ] **Testar build local** (opcional):
  ```bash
  docker build -t test-panel .
  docker build -t test-apk ./apk-server
  ```
- [ ] **Verificar .gitignore** está configurado
- [ ] **Verificar .dockerignore** está configurado

### Git & GitHub
- [ ] **Inicializar Git**: `git init`
- [ ] **Adicionar arquivos**: `git add .`
- [ ] **Commit inicial**: `git commit -m "Sistema VORTEX TV completo"`
- [ ] **Criar repositório** no GitHub (público ou privado)
- [ ] **Push**: `git push -u origin main`

---

## 🌐 DEPLOY EASYPANEL

### Aplicação 1: Painel Principal

- [ ] **Criar serviço** no Easypanel
- [ ] **Configurar build**:
  - [ ] Repository: Seu repositório Git
  - [ ] Branch: `main`
  - [ ] Build Type: `Dockerfile`
  - [ ] Dockerfile Path: `./Dockerfile`
  - [ ] Port: `80`

- [ ] **Configurar volumes** (CRÍTICO!):
  - [ ] Volume 1: `/var/www/html/private`
  - [ ] Volume 2: `/var/www/html/uploads`

- [ ] **Configurar domínio**:
  - [ ] Domain: `lumiplay.loja-am.top`
  - [ ] HTTPS habilitado (Let's Encrypt)

- [ ] **Iniciar deploy**
- [ ] **Aguardar build** (3-5 min)
- [ ] **Verificar logs** (sem erros)

### Aplicação 2: Servidor APK

- [ ] **Criar serviço** no Easypanel
- [ ] **Configurar build**:
  - [ ] Repository: Mesmo repositório
  - [ ] Branch: `main`
  - [ ] Build Type: `Dockerfile`
  - [ ] Dockerfile Path: `./apk-server/Dockerfile`
  - [ ] Port: `80`

- [ ] **Configurar domínio**:
  - [ ] Domain: `apklumiplay.loja-am.top`
  - [ ] HTTPS habilitado

- [ ] **Iniciar deploy**
- [ ] **Aguardar build** (1-2 min)
- [ ] **Verificar logs** (sem erros)

---

## ⚙️ PÓS-DEPLOY

### Instalação do Sistema de Revenda

- [ ] **Acessar instalador**: `https://lumiplay.loja-am.top/install_reseller_system.php`
- [ ] **Verificar sucesso** (mensagem verde)
- [ ] **Verificar sistema**: `https://lumiplay.loja-am.top/check_reseller_system.php`
- [ ] **Anotar resultados** (print ou copiar texto)

### Segurança (IMPORTANTE!)

- [ ] **Remover instalador** (uma das opções):
  - [ ] Via Git: `git rm install_reseller_system.php check_reseller_system.php`
  - [ ] Via SSH: `rm /var/www/html/install_reseller_system.php`

### Testes Funcionais

#### Painel Admin
- [ ] **Login admin**: `https://lumiplay.loja-am.top/login.php`
- [ ] **Ver menu "Revendas"** (aparece?)
- [ ] **Abrir página Revendas** (carrega?)
- [ ] **Ver estatísticas globais** (números corretos?)

#### Painel Revenda
- [ ] **Criar Revenda Master** (plano Master Bronze)
- [ ] **Fazer login revenda**: `https://lumiplay.loja-am.top/reseller_login.php`
- [ ] **Ver painel revenda** (estatísticas zeradas?)
- [ ] **Criar sub-revenda** (revenda Master consegue?)
- [ ] **Criar usuário** (consome crédito?)
- [ ] **Ver estatísticas atualizadas** (números corretos?)

#### Servidor APK
- [ ] **Acessar**: `https://apklumiplay.loja-am.top`
- [ ] **Ver página de download** (design aparece?)
- [ ] **Clicar em "Baixar APK"** (download inicia?)
- [ ] **Verificar arquivo** (tamanho ~45MB, não corrompido?)

#### Aplicativo (Android)
- [ ] **Instalar APK** no dispositivo
- [ ] **Abrir app** (carrega?)
- [ ] **Fazer login** com usuário criado
- [ ] **Verificar funcionamento** (streams, canais, etc.)

---

## 🛡️ SEGURANÇA

### Checklist de Segurança

- [ ] **HTTPS ativo** em ambos domínios (cadeado verde)
- [ ] **Certificados válidos** (Let's Encrypt)
- [ ] **Instaladores removidos** (install_reseller_system.php)
- [ ] **Verificadores removidos** (check_reseller_system.php)
- [ ] **Senha admin forte** (mínimo 12 caracteres)
- [ ] **Volumes configurados** (dados persistem)

### Backup (Recomendado)

- [ ] **Baixar banco de dados**:
  ```bash
  docker cp vortex-panel:/var/www/html/private/panel.db ./backup/
  ```
- [ ] **Configurar backup automático** (Easypanel/VPS)
- [ ] **Testar restauração** (garantir que backup funciona)

---

## 📊 MONITORAMENTO

### Verificações Iniciais

- [ ] **Logs do painel** (sem erros críticos?)
- [ ] **Logs do APK server** (sem erros?)
- [ ] **Health checks** (ambos containers saudáveis?)
- [ ] **Uso de CPU/RAM** (dentro do esperado?)

### URLs para Monitorar

- [ ] **Painel Admin**: https://lumiplay.loja-am.top/login.php
- [ ] **Painel Revenda**: https://lumiplay.loja-am.top/reseller_login.php
- [ ] **APK Download**: https://apklumiplay.loja-am.top
- [ ] **API Account**: https://lumiplay.loja-am.top/api/account_server.php

---

## 🎉 LANÇAMENTO

### Checklist Final

- [ ] **Todos os testes passaram**
- [ ] **Nenhum erro crítico nos logs**
- [ ] **HTTPS funcionando perfeitamente**
- [ ] **Backup criado e testado**
- [ ] **Documentação revisada**
- [ ] **URLs compartilhadas com time/clientes**

### Comunicação

- [ ] **Enviar URL do painel** para administradores
- [ ] **Enviar URL do APK** para distribuidores
- [ ] **Criar tutorial de uso** (opcional)
- [ ] **Preparar suporte** para dúvidas iniciais

---

## 📈 PRÓXIMOS PASSOS

Após deploy bem-sucedido:

1. [ ] **Criar Revendas Master** (principais distribuidores)
2. [ ] **Configurar planos de crédito** (preços, limites)
3. [ ] **Treinar revendedores** (como usar o sistema)
4. [ ] **Monitorar primeiras ativações** (usuários online)
5. [ ] **Ajustar baseado em feedback** (melhorias)

---

## 🆘 TROUBLESHOOTING RÁPIDO

| Problema | Solução Rápida |
|----------|----------------|
| Painel não carrega | Ver logs, verificar volumes |
| Banco vazio após redeploy | Volumes não configurados, restaurar backup |
| APK 404 | APK não está no container, rebuild |
| Erro SQLite permission | `chmod 777 /var/www/html/private` |
| Login não funciona | Verificar se install foi executado |
| Stats não aparecem | Cache, aguardar 60s ou limpar |

---

## 📞 CONTATOS DE EMERGÊNCIA

- **Easypanel Support**: [docs.easypanel.io](https://easypanel.io/docs)
- **Docker Issues**: [docs.docker.com](https://docs.docker.com/)
- **SQLite Docs**: [sqlite.org/docs.html](https://www.sqlite.org/docs.html)

---

## ✅ STATUS FINAL

Data do Deploy: ___/___/______

### Resumo
- [ ] ✅ Painel no ar
- [ ] ✅ APK disponível
- [ ] ✅ Sistema de revenda funcionando
- [ ] ✅ Segurança implementada
- [ ] ✅ Backup configurado
- [ ] ✅ Time treinado

**Assinatura**: _____________________

---

**Parabéns! Seu sistema VORTEX TV está operacional! 🚀**

Tempo estimado total: **1-2 horas** (incluindo builds e testes)
