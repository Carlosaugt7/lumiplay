<?php
/**
 * EXEMPLOS DE USO - Sistema de Revenda VORTEX TV
 * 
 * Este arquivo contém exemplos práticos de como usar
 * as funções do sistema de revenda.
 * 
 * NÃO EXECUTE este arquivo diretamente!
 * Use os exemplos como referência para desenvolvimento.
 */

// ==================================================
// EXEMPLO 1: Criar um Revendedor Master
// ==================================================

require __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/resellers.php';

// Dados do novo revendedor
$dados_master = [
    'username' => 'joaomaster',
    'password' => 'SenhaSegura123',
    'display_name' => 'João Silva Revendas',
    'email' => 'joao@exemplo.com',
    'phone' => '5511999887766',
    'plan' => 'master_bronze', // 250 créditos
    // parent_id não informado = Revenda Master de primeiro nível
];

try {
    $reseller_id = reseller_create($dados_master);
    echo "✅ Revendedor Master criado com ID: {$reseller_id}\n";
} catch (InvalidArgumentException $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}


// ==================================================
// EXEMPLO 2: Criar uma Sub-Revenda
// ==================================================

$dados_sub = [
    'username' => 'mariasub',
    'password' => 'OutraSenha123',
    'display_name' => 'Maria Santos',
    'email' => 'maria@exemplo.com',
    'phone' => '5511988776655',
    'plan' => 'prata', // 50 créditos (plano normal)
    'parent_id' => 1, // ID do Master João
];

try {
    $sub_id = reseller_create($dados_sub);
    echo "✅ Sub-revenda criada com ID: {$sub_id}\n";
} catch (InvalidArgumentException $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}


// ==================================================
// EXEMPLO 3: Adicionar Créditos a um Revendedor
// ==================================================

$reseller_id = 1;
$quantidade_creditos = 100;
$admin_id = 1; // ID do admin que está adicionando

try {
    reseller_add_credits(
        $reseller_id,
        $quantidade_creditos,
        'Bônus promocional de Natal',
        $admin_id
    );
    echo "✅ {$quantidade_creditos} créditos adicionados!\n";
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}


// ==================================================
// EXEMPLO 4: Remover Créditos de um Revendedor
// ==================================================

try {
    reseller_remove_credits(
        $reseller_id,
        50,
        'Ajuste de saldo',
        $admin_id
    );
    echo "✅ 50 créditos removidos!\n";
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}


// ==================================================
// EXEMPLO 5: Verificar Créditos Disponíveis
// ==================================================

$disponivel = reseller_available_credits($reseller_id);
echo "💰 Créditos disponíveis: {$disponivel}\n";


// ==================================================
// EXEMPLO 6: Criar Usuário e Consumir Crédito
// ==================================================

// 1. Verificar se tem créditos
if (reseller_available_credits($reseller_id) > 0) {
    
    // 2. Criar o usuário no sistema
    $username = 'cliente01';
    $password = 'senha123';
    $display_name = 'Cliente Teste 01';
    $server_id = 1;
    
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $now = time();
    
    execute(
        'INSERT INTO users(username, password_hash, display_name, server_id, status, blocked, created_at, updated_at, last_seen) VALUES(?,?,?,?,?,0,?,?,?)',
        [$username, $password_hash, $display_name, $server_id, 'active', $now, $now, $now]
    );
    
    $user_id = (int)db()->lastInsertId();
    
    // 3. Consumir crédito
    if (reseller_consume_credit($reseller_id)) {
        echo "✅ Usuário criado e crédito consumido!\n";
        
        // 4. Vincular usuário ao revendedor
        reseller_link_user($reseller_id, $user_id);
        echo "✅ Usuário vinculado ao revendedor!\n";
    }
} else {
    echo "❌ Sem créditos disponíveis!\n";
}


// ==================================================
// EXEMPLO 7: Excluir Usuário e Liberar Crédito
// ==================================================

$user_id = 10; // ID do usuário a ser excluído

// 1. Verificar se pertence ao revendedor
$user = execute(
    'SELECT u.* FROM users u 
    JOIN reseller_users ru ON ru.user_id=u.id 
    WHERE u.id=? AND ru.reseller_id=?',
    [$user_id, $reseller_id]
)->fetch();

if ($user) {
    // 2. Desvincular
    reseller_unlink_user($user_id);
    
    // 3. Excluir
    execute('DELETE FROM users WHERE id=?', [$user_id]);
    
    // 4. Liberar crédito
    reseller_release_credit($reseller_id);
    
    echo "✅ Usuário excluído e crédito liberado!\n";
} else {
    echo "❌ Usuário não encontrado!\n";
}


// ==================================================
// EXEMPLO 8: Listar Todos os Usuários de um Revendedor
// ==================================================

$usuarios = reseller_list_users($reseller_id);

echo "\n📋 Usuários do revendedor:\n";
foreach ($usuarios as $user) {
    echo "- {$user['display_name']} (@{$user['username']}) - ";
    echo $user['blocked'] ? "🔴 Bloqueado" : "🟢 Ativo";
    echo "\n";
}


// ==================================================
// EXEMPLO 9: Listar Sub-Revendas de um Master
// ==================================================

$master_id = 1;
$sub_revendas = reseller_list_children($master_id);

echo "\n📋 Sub-revendas:\n";
foreach ($sub_revendas as $sub) {
    $disponivel = reseller_available_credits((int)$sub['id']);
    echo "- {$sub['display_name']} (@{$sub['username']}) - ";
    echo "{$disponivel} créditos disponíveis\n";
}


// ==================================================
// EXEMPLO 10: Obter Estatísticas de um Revendedor
// ==================================================

$stats = reseller_stats($reseller_id);

echo "\n📊 Estatísticas:\n";
echo "Total de usuários: {$stats['users_total']}\n";
echo "Usuários ativos: {$stats['users_active']}\n";
echo "Sub-revendas: {$stats['subresellers']}\n";


// ==================================================
// EXEMPLO 11: Autenticar Revendedor
// ==================================================

$username = 'joaomaster';
$password = 'SenhaSegura123';

$reseller = reseller_authenticate($username, $password);

if ($reseller) {
    echo "✅ Login bem-sucedido!\n";
    echo "Nome: {$reseller['display_name']}\n";
    echo "Tipo: " . ($reseller['is_master'] ? 'Master' : 'Normal') . "\n";
    
    // Criar sessão
    session_start();
    $_SESSION['reseller_id'] = $reseller['id'];
    $_SESSION['reseller_last_seen'] = time();
} else {
    echo "❌ Usuário ou senha incorretos!\n";
}


// ==================================================
// EXEMPLO 12: Verificar se Revendedor está Autenticado
// ==================================================

session_start();
$reseller_autenticado = reseller_authenticated();

if ($reseller_autenticado) {
    echo "✅ Revendedor logado: {$reseller_autenticado['display_name']}\n";
} else {
    echo "❌ Nenhum revendedor logado!\n";
    // Redirecionar para login
    // header('Location: /reseller_login.php');
}


// ==================================================
// EXEMPLO 13: Obter Histórico de Créditos
// ==================================================

$logs = execute(
    'SELECT * FROM reseller_credits_log 
    WHERE reseller_id=? 
    ORDER BY created_at DESC 
    LIMIT 20',
    [$reseller_id]
)->fetchAll();

echo "\n📜 Histórico de créditos:\n";
foreach ($logs as $log) {
    $data = date('d/m/Y H:i', (int)$log['created_at']);
    $creditos = $log['credits'] > 0 ? "+{$log['credits']}" : $log['credits'];
    echo "{$data} - {$log['action']}: {$creditos} créditos\n";
    echo "  Saldo: {$log['balance_before']} → {$log['balance_after']}\n";
    if ($log['description']) {
        echo "  Desc: {$log['description']}\n";
    }
}


// ==================================================
// EXEMPLO 14: Atualizar Dados de um Revendedor
// ==================================================

$reseller_id = 1;
$novos_dados = [
    'display_name' => 'João Silva - Revenda Premium',
    'email' => 'joao.novo@exemplo.com',
    'phone' => '5511988887777',
    'blocked' => 0, // Desbloquear
    // 'password' => 'NovaSenha123', // Opcional
];

try {
    reseller_update($reseller_id, $novos_dados);
    echo "✅ Revendedor atualizado!\n";
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}


// ==================================================
// EXEMPLO 15: Excluir um Revendedor
// ==================================================

$reseller_id = 5;

try {
    reseller_delete($reseller_id);
    echo "✅ Revendedor excluído!\n";
} catch (InvalidArgumentException $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    // Possíveis erros:
    // - Revendedor possui usuários vinculados
    // - Revendedor possui sub-revendas (se Master)
}


// ==================================================
// EXEMPLO 16: Verificar se Username está Disponível
// ==================================================

$username_desejado = 'novorevendedor';

if (reseller_username_available($username_desejado)) {
    echo "✅ Username '{$username_desejado}' está disponível!\n";
} else {
    echo "❌ Username '{$username_desejado}' já está em uso!\n";
}


// ==================================================
// EXEMPLO 17: Obter Planos Disponíveis
// ==================================================

$planos = reseller_plans();

echo "\n📦 Planos disponíveis:\n";
foreach ($planos as $key => $plano) {
    echo "{$plano['name']}: {$plano['credits']} créditos ";
    echo "(" . ($plano['type'] === 'master' ? 'Master' : 'Normal') . ")\n";
}


// ==================================================
// EXEMPLO 18: Buscar Revendedor de um Usuário
// ==================================================

$user_id = 5;
$reseller = reseller_get_by_user($user_id);

if ($reseller) {
    echo "✅ Usuário #{$user_id} pertence ao revendedor: {$reseller['display_name']}\n";
} else {
    echo "❌ Usuário #{$user_id} não está vinculado a nenhum revendedor\n";
}


// ==================================================
// EXEMPLO 19: Workflow Completo - Admin Cria Master
// ==================================================

function criar_estrutura_completa() {
    // 1. Admin cria Revenda Master
    $master_id = reseller_create([
        'username' => 'master01',
        'password' => 'Master@2024',
        'display_name' => 'Revenda Master Principal',
        'email' => 'master@empresa.com',
        'plan' => 'master_ouro', // 1000 créditos
    ]);
    
    echo "✅ Master criado: ID {$master_id}\n";
    
    // 2. Master cria 3 usuários
    for ($i = 1; $i <= 3; $i++) {
        // Criar usuário
        $password_hash = password_hash("senha{$i}23", PASSWORD_DEFAULT);
        $now = time();
        
        execute(
            'INSERT INTO users(username, password_hash, display_name, server_id, status, blocked, created_at, updated_at, last_seen) VALUES(?,?,?,1,?,0,?,?,?)',
            ["user{$i}", $password_hash, "Usuário {$i}", 'active', $now, $now, $now]
        );
        
        $user_id = (int)db()->lastInsertId();
        
        // Consumir crédito e vincular
        reseller_consume_credit($master_id);
        reseller_link_user($master_id, $user_id);
        
        echo "✅ Usuário {$i} criado e vinculado\n";
    }
    
    // 3. Master cria 2 sub-revendas
    for ($i = 1; $i <= 2; $i++) {
        $sub_id = reseller_create([
            'username' => "sub{$i}",
            'password' => "Sub{$i}@2024",
            'display_name' => "Sub-Revenda {$i}",
            'email' => "sub{$i}@empresa.com",
            'plan' => 'prata', // 50 créditos
            'parent_id' => $master_id,
        ]);
        
        echo "✅ Sub-revenda {$i} criada: ID {$sub_id}\n";
    }
    
    // 4. Mostrar resumo
    $stats = reseller_stats($master_id);
    $disponivel = reseller_available_credits($master_id);
    
    echo "\n📊 Resumo Final:\n";
    echo "Créditos disponíveis: {$disponivel}/1000\n";
    echo "Usuários criados: {$stats['users_total']}\n";
    echo "Sub-revendas criadas: {$stats['subresellers']}\n";
}


// ==================================================
// EXEMPLO 20: Verificação de Segurança
// ==================================================

function verificar_permissoes($reseller_id, $user_id) {
    // Verificar se o revendedor pode editar este usuário
    $user = execute(
        'SELECT u.* FROM users u 
        JOIN reseller_users ru ON ru.user_id=u.id 
        WHERE u.id=? AND ru.reseller_id=?',
        [$user_id, $reseller_id]
    )->fetch();
    
    if (!$user) {
        throw new InvalidArgumentException('Você não tem permissão para editar este usuário!');
    }
    
    return $user;
}

// Uso:
try {
    $user = verificar_permissoes($reseller_id, $user_id);
    echo "✅ Permissão concedida!\n";
    // ... executar ação
} catch (InvalidArgumentException $e) {
    echo "❌ " . $e->getMessage() . "\n";
}


// ==================================================
// EXEMPLO 21: Dashboard do Revendedor
// ==================================================

function mostrar_dashboard($reseller_id) {
    $reseller = reseller_get($reseller_id);
    $stats = reseller_stats($reseller_id);
    $disponivel = reseller_available_credits($reseller_id);
    $planos = reseller_plans();
    $plano = $planos[$reseller['plan']];
    
    echo "\n╔════════════════════════════════════════╗\n";
    echo "║   DASHBOARD - {$reseller['display_name']}\n";
    echo "╠════════════════════════════════════════╣\n";
    echo "║ Plano: {$plano['name']}\n";
    echo "║ Tipo: " . ($reseller['is_master'] ? 'Master' : 'Normal') . "\n";
    echo "║\n";
    echo "║ 💰 Créditos:\n";
    echo "║   Total: {$reseller['credits_total']}\n";
    echo "║   Usados: {$reseller['credits_used']}\n";
    echo "║   Disponíveis: {$disponivel}\n";
    echo "║\n";
    echo "║ 👥 Estatísticas:\n";
    echo "║   Usuários: {$stats['users_total']}\n";
    echo "║   Ativos: {$stats['users_active']}\n";
    if ($reseller['is_master']) {
        echo "║   Sub-revendas: {$stats['subresellers']}\n";
    }
    echo "╚════════════════════════════════════════╝\n";
}


// ==================================================
// FIM DOS EXEMPLOS
// ==================================================

echo "\n\n";
echo "═══════════════════════════════════════════════\n";
echo "  EXEMPLOS DE USO - Sistema de Revenda\n";
echo "  VORTEX TV © 2024\n";
echo "═══════════════════════════════════════════════\n";
echo "\n";
echo "✅ 21 exemplos práticos demonstrados\n";
echo "📚 Consulte REVENDA_README.md para mais informações\n";
echo "🚀 Execute install_reseller_system.php para instalar\n";
echo "\n";
