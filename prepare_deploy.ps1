# Script de Preparacao para Deploy - VORTEX TV
# Execute este script antes de fazer push para o GitHub

Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "   VORTEX TV - Preparacao Deploy    " -ForegroundColor Cyan
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host ""

# 1. Verificar se APK existe no diretorio raiz
Write-Host "1. Verificando APK no diretorio raiz..." -ForegroundColor Yellow
$apkSource = "..\Lumi-Play-2.3.36.apk"
if (Test-Path $apkSource) {
    $apkSize = (Get-Item $apkSource).Length / 1MB
    Write-Host "   [OK] APK encontrado ($([math]::Round($apkSize, 2)) MB)" -ForegroundColor Green
} else {
    Write-Host "   [ERRO] APK NAO encontrado em: $apkSource" -ForegroundColor Red
    Write-Host "   Coloque o arquivo Lumi-Play-2.3.36.apk no diretorio raiz!" -ForegroundColor Red
    exit 1
}

# 2. Criar diretorio apk-server se nao existir
Write-Host ""
Write-Host "2. Verificando diretorio apk-server..." -ForegroundColor Yellow
if (-not (Test-Path "apk-server")) {
    New-Item -ItemType Directory -Path "apk-server" | Out-Null
    Write-Host "   [OK] Diretorio apk-server criado" -ForegroundColor Green
} else {
    Write-Host "   [OK] Diretorio apk-server existe" -ForegroundColor Green
}

# 3. Copiar APK para apk-server
Write-Host ""
Write-Host "3. Copiando APK para apk-server..." -ForegroundColor Yellow
$apkDest = "apk-server\Lumi-Play-2.3.36.apk"
Copy-Item $apkSource $apkDest -Force
if (Test-Path $apkDest) {
    $apkDestSize = (Get-Item $apkDest).Length / 1MB
    Write-Host "   [OK] APK copiado com sucesso ($([math]::Round($apkDestSize, 2)) MB)" -ForegroundColor Green
} else {
    Write-Host "   [ERRO] Erro ao copiar APK" -ForegroundColor Red
    exit 1
}

# 4. Verificar arquivos essenciais
Write-Host ""
Write-Host "4. Verificando arquivos essenciais..." -ForegroundColor Yellow

$requiredFiles = @(
    "Dockerfile",
    "apk-server\Dockerfile",
    "apk-server\nginx.conf",
    "apk-server\index.html",
    ".gitignore",
    ".dockerignore",
    "README.md",
    "DEPLOY_EASYPANEL.md"
)

$allOk = $true
foreach ($file in $requiredFiles) {
    if (Test-Path $file) {
        Write-Host "   [OK] $file" -ForegroundColor Green
    } else {
        Write-Host "   [ERRO] $file FALTANDO!" -ForegroundColor Red
        $allOk = $false
    }
}

if (-not $allOk) {
    Write-Host ""
    Write-Host "Alguns arquivos estao faltando! Verifique antes de continuar." -ForegroundColor Red
    exit 1
}

# 5. Verificar se Git esta inicializado
Write-Host ""
Write-Host "5. Verificando Git..." -ForegroundColor Yellow
if (Test-Path ".git") {
    Write-Host "   [OK] Git ja inicializado" -ForegroundColor Green
    
    # Ver status
    $status = git status --porcelain
    if ($status) {
        Write-Host "   [AVISO] Ha mudancas nao commitadas:" -ForegroundColor Yellow
        git status -s
    } else {
        Write-Host "   [OK] Nenhuma mudanca pendente" -ForegroundColor Green
    }
} else {
    Write-Host "   [AVISO] Git nao inicializado" -ForegroundColor Yellow
    Write-Host "   Execute: git init" -ForegroundColor Cyan
}

# 6. Resumo
Write-Host ""
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "          RESUMO FINAL               " -ForegroundColor Cyan
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "[OK] APK preparado em apk-server/" -ForegroundColor Green
Write-Host "[OK] Todos arquivos essenciais OK" -ForegroundColor Green
Write-Host ""
Write-Host "PROXIMOS PASSOS:" -ForegroundColor Yellow
Write-Host ""
Write-Host "1. Inicializar Git (se necessario):" -ForegroundColor White
Write-Host "   git init" -ForegroundColor Cyan
Write-Host ""
Write-Host "2. Adicionar arquivos:" -ForegroundColor White
Write-Host "   git add ." -ForegroundColor Cyan
Write-Host ""
Write-Host "3. Commit:" -ForegroundColor White
Write-Host "   git commit -m `"Sistema VORTEX TV completo`"" -ForegroundColor Cyan
Write-Host ""
Write-Host "4. Adicionar remote (substitua SEU-USUARIO e REPO-NAME):" -ForegroundColor White
Write-Host "   git remote add origin https://github.com/SEU-USUARIO/REPO-NAME.git" -ForegroundColor Cyan
Write-Host ""
Write-Host "5. Push:" -ForegroundColor White
Write-Host "   git branch -M main" -ForegroundColor Cyan
Write-Host "   git push -u origin main" -ForegroundColor Cyan
Write-Host ""
Write-Host "6. Configure no Easypanel (veja DEPLOY_EASYPANEL.md)" -ForegroundColor White
Write-Host ""
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "Preparacao concluida com sucesso!" -ForegroundColor Green
Write-Host "=====================================" -ForegroundColor Cyan
