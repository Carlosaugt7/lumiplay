# 📤 Push Manual para GitHub

Caso o script `push_to_github.ps1` não funcione, execute estes comandos manualmente.

---

## 🔧 Comandos para Executar

Abra o **PowerShell** ou **Git Bash** no diretório `PainelMaxrebrands` e execute:

### 1. Verificar status

```bash
git status
```

**Esperado**: Deve mostrar que está na branch `master` ou `main` sem mudanças pendentes.

---

### 2. Renomear branch para main (se necessário)

```bash
git branch -M main
```

---

### 3. Verificar remote

```bash
git remote -v
```

**Esperado**:
```
origin  https://github.com/Carlosaugt7/lumiplay.git (fetch)
origin  https://github.com/Carlosaugt7/lumiplay.git (push)
```

Se não estiver configurado:
```bash
git remote add origin https://github.com/Carlosaugt7/lumiplay.git
```

---

### 4. Push para GitHub

```bash
git push -u origin main
```

**Nota**: Este comando irá:
- Enviar todos os arquivos (incluindo o APK de 17MB)
- Pode demorar alguns minutos dependendo da sua conexão
- Solicitar autenticação GitHub (use Personal Access Token se solicitado)

---

## 🔑 Autenticação GitHub

Se pedir senha, use um **Personal Access Token**:

### Criar Token:

1. Acesse: https://github.com/settings/tokens
2. Clique em **"Generate new token"** → **"Generate new token (classic)"**
3. Configurações:
   - **Note**: `VORTEX TV Deploy`
   - **Expiration**: `90 days` (ou mais)
   - **Scopes**: Marque `repo` (todos os subitens)
4. Clique em **"Generate token"**
5. **COPIE O TOKEN** (você não verá novamente!)
6. Use este token como senha quando o Git pedir

---

## ✅ Verificar se deu certo

Acesse: **https://github.com/Carlosaugt7/lumiplay**

Você deve ver:
- ✅ Todos os arquivos do projeto
- ✅ Pasta `apk-server/` com Dockerfile
- ✅ Arquivos de documentação (README, DEPLOY_EASYPANEL.md, etc.)
- ✅ Dockerfile na raiz

---

## ⚠️ Problemas Comuns

### "Repository not found"

O repositório ainda não existe no GitHub. Crie:

1. Acesse: https://github.com/new
2. **Repository name**: `lumiplay`
3. **Visibility**: Private (recomendado) ou Public
4. **NÃO** marque "Initialize with README"
5. Clique em **"Create repository"**
6. Execute novamente: `git push -u origin main`

---

### "Authentication failed"

**Solução 1**: Configure credential helper
```bash
git config --global credential.helper wincred
```

**Solução 2**: Use HTTPS com token
```bash
git remote set-url origin https://SEU_TOKEN@github.com/Carlosaugt7/lumiplay.git
```
Substitua `SEU_TOKEN` pelo token criado.

**Solução 3**: Use SSH
```bash
git remote set-url origin git@github.com:Carlosaugt7/lumiplay.git
git push -u origin main
```
(Requer chave SSH configurada)

---

### "Failed to push some refs"

Alguém fez mudanças no repositório remoto.

```bash
# Baixar mudanças
git pull origin main --rebase

# Push novamente
git push -u origin main
```

---

### Push muito lento

O APK tem 17MB, pode demorar. Se quiser excluir o APK:

```bash
# Remover APK do Git (mas manter no disco)
git rm --cached apk-server/Lumi-Play-2.3.36.apk

# Adicionar ao .gitignore (se já não estiver)
echo "apk-server/*.apk" >> apk-server/.gitignore

# Commit
git commit -m "Remove APK do Git (muito grande)"

# Push
git push -u origin main
```

**Nota**: Se fizer isso, você precisará fazer upload manual do APK no Easypanel depois.

---

## 📊 Status Esperado

Após push bem-sucedido:

```
Enumerating objects: 1023, done.
Counting objects: 100% (1023/1023), done.
Delta compression using up to 8 threads
Compressing objects: 100% (1016/1016), done.
Writing objects: 100% (1023/1023), 17.84 MiB | 2.00 MiB/s, done.
Total 1023 (delta 123), reused 0 (delta 0), pack-reused 0
remote: Resolving deltas: 100% (123/123), done.
To https://github.com/Carlosaugt7/lumiplay.git
 * [new branch]      main -> main
Branch 'main' set up to track remote branch 'main' from 'origin'.
```

---

## 🚀 Próximos Passos

Após push bem-sucedido:

1. ✅ Código no GitHub
2. ⏭️ Configurar Easypanel (veja `DEPLOY_EASYPANEL.md`)
3. ⏭️ Deploy do Painel
4. ⏭️ Deploy do APK Server
5. ⏭️ Instalar sistema de revenda
6. ⏭️ Remover instaladores

---

## 📞 Verificação Final

```bash
# Ver commits
git log --oneline

# Ver arquivos commitados
git ls-files | wc -l

# Ver tamanho do repositório
git count-objects -vH
```

---

**Dúvidas?** Consulte a documentação Git: https://git-scm.com/docs
