# 📱 Servidor APK - VORTEX TV

Servidor simples com Nginx para hospedar e distribuir o APK do VORTEX TV.

## 📋 Pré-requisitos

Antes de fazer o deploy, você DEVE:

1. **Copiar o arquivo APK** para este diretório:
   ```
   apk-server/Lumi-Play-2.3.36.apk
   ```

## 🚀 Deploy no Easypanel

### 1. Preparar o APK

```bash
# Copie o APK para o diretório apk-server
cp ../Lumi-Play-2.3.36.apk apk-server/
```

### 2. Criar Aplicação no Easypanel

1. Acesse seu Easypanel
2. Clique em **"+ Criar Serviço"**
3. Selecione **"GitHub"**
4. Configure:
   - **Nome**: `vortex-apk-server`
   - **Repositório**: Seu repositório Git
   - **Branch**: `main` (ou master)
   - **Build Type**: `Dockerfile`
   - **Dockerfile Path**: `./apk-server/Dockerfile`
   - **Port**: `80`

### 3. Configurar Domínio

1. Na aba **"Domains"**
2. Adicione: `apklumiplay.loja-am.top`
3. Habilite **HTTPS** (Let's Encrypt)

### 4. Deploy

Clique em **"Deploy"** e aguarde o build.

## 🌐 Acesso

Após o deploy:
- **URL**: https://apklumiplay.loja-am.top
- **Download direto**: https://apklumiplay.loja-am.top/downloads/Lumi-Play-2.3.36.apk

## 📁 Estrutura

```
apk-server/
├── Dockerfile              # Container Nginx
├── nginx.conf              # Configuração do servidor
├── index.html              # Página de download
├── Lumi-Play-2.3.36.apk   # APK (você deve adicionar)
└── README.md               # Esta documentação
```

## ⚙️ Configuração

### nginx.conf
- Desabilita listagem de diretórios
- Headers de segurança
- Cache de 7 dias para APKs
- MIME type correto para `.apk`

### index.html
- Página responsiva e moderna
- Instruções de instalação
- Informações da versão
- Design profissional

## 🔧 Desenvolvimento Local

```bash
# Build da imagem
docker build -t vortex-apk-server .

# Executar container
docker run -d -p 8080:80 --name apk-server vortex-apk-server

# Acessar
open http://localhost:8080
```

## 📦 Atualizar APK

1. Substitua o arquivo `Lumi-Play-2.3.36.apk`
2. Atualize a versão em `index.html` (se mudou)
3. Faça commit e push:
   ```bash
   git add apk-server/
   git commit -m "Atualizar APK para versão X.X.X"
   git push
   ```
4. O Easypanel fará redeploy automático

## 🛡️ Segurança

- ✅ Bloqueia acesso a arquivos ocultos
- ✅ Desabilita listagem de diretórios
- ✅ Headers de segurança
- ✅ HTTPS obrigatório (via Easypanel)
- ✅ Cache controlado

## ⚠️ Importante

**NÃO** commite o APK no Git se ele for muito grande (>50MB)! Opções:

### Opção 1: Git LFS
```bash
git lfs install
git lfs track "*.apk"
git add .gitattributes
```

### Opção 2: Upload Manual
1. Faça SSH no servidor após deploy
2. Faça upload do APK manualmente:
   ```bash
   scp Lumi-Play-2.3.36.apk user@server:/path/to/container/downloads/
   ```

### Opção 3: Volume Persistente
Configure um volume no Easypanel:
- Path no container: `/usr/share/nginx/html/downloads`
- Faça upload do APK via interface do Easypanel

## 📊 Logs

```bash
# Ver logs do container
docker logs -f apk-server

# Logs do Nginx
docker exec apk-server tail -f /var/log/nginx/access.log
docker exec apk-server tail -f /var/log/nginx/error.log
```

## 🆘 Troubleshooting

### APK não baixa
- Verifique se o arquivo existe: `docker exec apk-server ls -lh /usr/share/nginx/html/downloads/`
- Veja os logs: `docker logs apk-server`

### Erro 404
- Confirme o nome do arquivo no Dockerfile
- Reconstrua a imagem: `docker build --no-cache -t vortex-apk-server .`

### Permissões
- Execute: `docker exec apk-server chmod -R 755 /usr/share/nginx/html`

## 📞 Suporte

Em caso de problemas com o deploy, verifique:
1. ✅ APK está no diretório correto
2. ✅ Dockerfile aponta para o arquivo correto
3. ✅ Build do Docker completou sem erros
4. ✅ Domínio está apontando corretamente
5. ✅ HTTPS está ativo

---

**Desenvolvido para VORTEX TV** 🚀
