<?php
require __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/resellers.php';
reseller_schema();

start_session();

// Se já está autenticado, redirecionar
if (reseller_authenticated()) {
    header('Location: ' . panel_path('/reseller_panel.php'));
    exit;
}

// Processar login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf();
    
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    
    if ($username !== '' && $password !== '') {
        rate_limit('reseller_login', 5, 300);
        
        $reseller = reseller_authenticate($username, $password);
        
        if ($reseller) {
            session_regenerate_id(true);
            $_SESSION['reseller_id'] = $reseller['id'];
            $_SESSION['reseller_last_seen'] = time();
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            
            audit('reseller_login', $reseller['username']);
            header('Location: ' . panel_path('/reseller_panel.php'));
            exit;
        } else {
            $_SESSION['notice'] = 'Usuário ou senha incorretos.';
            audit('reseller_login_failed', $username);
        }
    } else {
        $_SESSION['notice'] = 'Preencha usuário e senha.';
    }
}

$s = settings();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Painel de Revenda · Lumi Play</title>
    <link rel="icon" type="image/png" href="<?= h(panel_path('/assets/lumi_symbol.png')) ?>">
    <link rel="stylesheet" href="<?= h(panel_path('/assets/activation.css?v=lumiplay-20261207')) ?>">
</head>
<body>
    <main>
        <section class="card">
            <img src="<?= h(panel_brand_logo()) ?>" alt="Lumi Play" class="logo">
            
            <h1>Painel de Revenda</h1>
            <p class="muted">Acesse sua área exclusiva de revendedor</p>
            
            <?php if (isset($_SESSION['notice'])): ?>
                <div class="notice"><?= h($_SESSION['notice']) ?></div>
                <?php unset($_SESSION['notice']); ?>
            <?php endif; ?>
            
            <form method="post">
                <?= csrf_field() ?>
                
                <label>
                    Usuário
                    <input type="text" name="username" autocomplete="username" required autofocus maxlength="50">
                </label>
                
                <label>
                    Senha
                    <input type="password" name="password" autocomplete="current-password" required maxlength="72">
                </label>
                
                <button type="submit">Entrar no Painel</button>
            </form>
            
            <p class="muted" style="margin-top: 24px;">
                <a href="<?= h(panel_path('/login.php')) ?>">Acesso administrativo</a>
            </p>
        </section>
    </main>
    
    <footer>
        <p>Lumi Play · Sistema de Revenda</p>
    </footer>
</body>
</html>
