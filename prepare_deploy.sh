#!/bin/bash
# Script de Preparação para Deploy - VORTEX TV
# Execute: chmod +x prepare_deploy.sh && ./prepare_deploy.sh

set -e

# Cores
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

echo -e "${CYAN}=====================================${NC}"
echo -e "${CYAN}   VORTEX TV - Preparação Deploy    ${NC}"
echo -e "${CYAN}=====================================${NC}"
echo ""

# 1. Verificar se APK existe no diretório raiz
echo -e "${YELLOW}1. Verificando APK no diretório raiz...${NC}"
APK_SOURCE="../Lumi-Play-2.3.36.apk"
if [ -f "$APK_SOURCE" ]; then
    APK_SIZE=$(du -h "$APK_SOURCE" | cut -f1)
    echo -e "   ${GREEN}✓ APK encontrado ($APK_SIZE)${NC}"
else
    echo -e "   ${RED}✗ APK NÃO encontrado em: $APK_SOURCE${NC}"
    echo -e "   ${RED}Coloque o arquivo Lumi-Play-2.3.36.apk no diretório raiz!${NC}"
    exit 1
fi

# 2. Criar diretório apk-server se não existir
echo ""
echo -e "${YELLOW}2. Verificando diretório apk-server...${NC}"
if [ ! -d "apk-server" ]; then
    mkdir -p apk-server
    echo -e "   ${GREEN}✓ Diretório apk-server criado${NC}"
else
    echo -e "   ${GREEN}✓ Diretório apk-server existe${NC}"
fi

# 3. Copiar APK para apk-server
echo ""
echo -e "${YELLOW}3. Copiando APK para apk-server...${NC}"
APK_DEST="apk-server/Lumi-Play-2.3.36.apk"
cp "$APK_SOURCE" "$APK_DEST"
if [ -f "$APK_DEST" ]; then
    APK_DEST_SIZE=$(du -h "$APK_DEST" | cut -f1)
    echo -e "   ${GREEN}✓ APK copiado com sucesso ($APK_DEST_SIZE)${NC}"
else
    echo -e "   ${RED}✗ Erro ao copiar APK${NC}"
    exit 1
fi

# 4. Verificar arquivos essenciais
echo ""
echo -e "${YELLOW}4. Verificando arquivos essenciais...${NC}"

REQUIRED_FILES=(
    "Dockerfile"
    "apk-server/Dockerfile"
    "apk-server/nginx.conf"
    "apk-server/index.html"
    ".gitignore"
    ".dockerignore"
    "README.md"
    "DEPLOY_EASYPANEL.md"
)

ALL_OK=true
for file in "${REQUIRED_FILES[@]}"; do
    if [ -f "$file" ]; then
        echo -e "   ${GREEN}✓ $file${NC}"
    else
        echo -e "   ${RED}✗ $file FALTANDO!${NC}"
        ALL_OK=false
    fi
done

if [ "$ALL_OK" = false ]; then
    echo ""
    echo -e "${RED}Alguns arquivos estão faltando! Verifique antes de continuar.${NC}"
    exit 1
fi

# 5. Verificar se Git está inicializado
echo ""
echo -e "${YELLOW}5. Verificando Git...${NC}"
if [ -d ".git" ]; then
    echo -e "   ${GREEN}✓ Git já inicializado${NC}"
    
    # Ver status
    if [ -n "$(git status --porcelain)" ]; then
        echo -e "   ${YELLOW}⚠ Há mudanças não commitadas:${NC}"
        git status -s
    else
        echo -e "   ${GREEN}✓ Nenhuma mudança pendente${NC}"
    fi
else
    echo -e "   ${YELLOW}⚠ Git não inicializado${NC}"
    echo -e "   ${CYAN}Execute: git init${NC}"
fi

# 6. Resumo
echo ""
echo -e "${CYAN}=====================================${NC}"
echo -e "${CYAN}          RESUMO FINAL               ${NC}"
echo -e "${CYAN}=====================================${NC}"
echo ""
echo -e "${GREEN}✓ APK preparado em apk-server/${NC}"
echo -e "${GREEN}✓ Todos arquivos essenciais OK${NC}"
echo ""
echo -e "${YELLOW}PRÓXIMOS PASSOS:${NC}"
echo ""
echo -e "${NC}1. Inicializar Git (se necessário):${NC}"
echo -e "   ${CYAN}git init${NC}"
echo ""
echo -e "${NC}2. Adicionar arquivos:${NC}"
echo -e "   ${CYAN}git add .${NC}"
echo ""
echo -e "${NC}3. Commit:${NC}"
echo -e "   ${CYAN}git commit -m \"Sistema VORTEX TV completo\"${NC}"
echo ""
echo -e "${NC}4. Adicionar remote (substitua SEU-USUARIO e REPO-NAME):${NC}"
echo -e "   ${CYAN}git remote add origin https://github.com/SEU-USUARIO/REPO-NAME.git${NC}"
echo ""
echo -e "${NC}5. Push:${NC}"
echo -e "   ${CYAN}git branch -M main${NC}"
echo -e "   ${CYAN}git push -u origin main${NC}"
echo ""
echo -e "${NC}6. Configure no Easypanel (veja DEPLOY_EASYPANEL.md)${NC}"
echo ""
echo -e "${CYAN}=====================================${NC}"
echo -e "${GREEN}Preparação concluída com sucesso! 🚀${NC}"
echo -e "${CYAN}=====================================${NC}"
