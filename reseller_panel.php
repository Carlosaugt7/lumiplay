<?php
require __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/customization.php';
require_once __DIR__ . '/lib/resellers.php';
require_once __DIR__ . '/lib/manual_users.php';
require_once __DIR__ . '/lib/server_profiles.php';
reseller_schema();
manual_schema();
profiles_schema();

start_session();
$reseller = reseller_require_auth();

$page = (string)($_GET['page'] ?? 'dashboard');
$pages = [
    'dashboard' => 'Painel',
    'users' => 'Meus Usuários',
    'create_user' => 'Criar Usuário',
    'subresellers' => 'Minhas Sub-Revendas',
    'profile' => 'Meu Perfil',
];

if ($reseller['is_master']) {
    $pages['create_subreseller'] = 'Criar Sub-Revenda';
}

if (!isset($pages[$page])) {
    http_response_code(404);
    exit('Página não encontrada.');
}

// Processar ações POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    
    try {
        // Criar usuário
        if ($action === 'reseller_create_user') {
            // Verificar créditos disponíveis
            $available = reseller_available_credits($reseller['id']);
            if ($available <= 0) {
                throw new InvalidArgumentException('Sem créditos disponíveis. Entre em contato com o administrador.');
            }
            
            $display_name = trim((string)($_POST['display_name'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $server_id = (int)($_POST['server_id'] ?? 0);
            
            // Validações
            if ($display_name === '' || mb_strlen($display_name) > 120) {
                throw new InvalidArgumentException('Nome do cliente deve ter até 120 caracteres.');
            }
            
            if (!preg_match('/^[A-Za-z0-9_.@-]{3,100}$/', $username)) {
                throw new InvalidArgumentException('Usuário deve ter de 3 a 100 caracteres: letras, números, ponto, @, hífen ou sublinhado.');
            }
            
            // Verificar se usuário já existe neste servidor
            $exists = execute('SELECT u.id, COALESCE(m.removed, 0) AS removed FROM users u LEFT JOIN manual_access m ON m.user_id=u.id WHERE u.username=? AND u.server_id=?', [$username, $server_id])->fetch();
            if ($exists && !(int)$exists['removed']) {
                throw new InvalidArgumentException('Este usuário já existe neste servidor.');
            }
            
            if (strlen($password) < 4 || strlen($password) > 72) {
                throw new InvalidArgumentException('A senha deve ter de 4 a 72 caracteres.');
            }
            
            $server = execute('SELECT * FROM servers WHERE id=? AND active=1', [$server_id])->fetch();
            if (!$server) {
                throw new InvalidArgumentException('Selecione um servidor válido.');
            }
            
            // Consumir crédito (apenas Admin possui créditos ilimitados)
            if (!reseller_consume_credit((int)$reseller['id'])) {
                throw new InvalidArgumentException('Não foi possível consumir o crédito.');
            }
            
            try {
                $now = time();
                db()->beginTransaction();
                if ($exists) {
                    $user_id = (int)$exists['id'];
                    execute(
                        'UPDATE users SET display_name=?, status=?, expiration=?, last_seen=?, blocked=0 WHERE id=?',
                        [$display_name, 'active', '', $now, $user_id]
                    );
                } else {
                    execute(
                        'INSERT INTO users(username, server_id, display_name, status, expiration, first_seen, last_seen, blocked) VALUES(?,?,?,?,?,?,?,0)',
                        [$username, $server_id, $display_name, 'active', '', $now, $now]
                    );
                    $user_id = (int)db()->lastInsertId();
                }

                $sealed = trial_seal(['password' => $password], 'manual:' . $user_id);
                execute('DELETE FROM manual_revoked WHERE username=? AND server_id=?', [$username, $server_id]);
                execute(
                    'INSERT INTO manual_access(user_id, removed, password_payload) VALUES(?, 0, ?) ON CONFLICT(user_id) DO UPDATE SET removed=0, password_payload=excluded.password_payload',
                    [$user_id, $sealed]
                );
                profile_store($user_id, $server_id, $username, $password);

                // Vincular ao revendedor
                execute('DELETE FROM reseller_users WHERE user_id=?', [$user_id]);
                reseller_link_user((int)$reseller['id'], $user_id);
                
                audit('reseller_user_created', $reseller['username'] . ':' . $username);
                db()->commit();
                $_SESSION['notice'] = 'Usuário criado com sucesso!';
                
            } catch (Throwable $e) {
                if (db()->inTransaction()) db()->rollBack();
                // Reverter consumo do crédito em caso de erro
                reseller_release_credit((int)$reseller['id']);
                throw $e;
            }
        }
        
        // Editar usuário
        elseif ($action === 'reseller_edit_user') {
            // Verificar se o usuário pertence ao revendedor
            $user = execute('SELECT u.* FROM users u JOIN reseller_users ru ON ru.user_id=u.id WHERE u.id=? AND ru.reseller_id=?', [$id, $reseller['id']])->fetch();
            if (!$user) {
                throw new InvalidArgumentException('Usuário não encontrado.');
            }
            
            $display_name = trim((string)($_POST['display_name'] ?? ''));
            $server_id = (int)($_POST['server_id'] ?? 0);
            $blocked = isset($_POST['blocked']) ? 1 : 0;
            $new_password = (string)($_POST['password'] ?? '');
            
            if ($display_name === '' || mb_strlen($display_name) > 120) {
                throw new InvalidArgumentException('Nome do cliente deve ter até 120 caracteres.');
            }
            
            $server = execute('SELECT * FROM servers WHERE id=? AND active=1', [$server_id])->fetch();
            if (!$server) {
                throw new InvalidArgumentException('Selecione um servidor válido.');
            }
            if ($new_password !== '' && (strlen($new_password) < 4 || strlen($new_password) > 72)) {
                throw new InvalidArgumentException('A senha deve ter de 4 a 72 caracteres.');
            }

            $stored_password = $new_password;
            if ($stored_password === '' && $server_id !== (int)$user['server_id']) {
                $payload = (string)(execute('SELECT password_payload FROM manual_access WHERE user_id=?', [$id])->fetchColumn() ?: '');
                if ($payload !== '') {
                    try { $stored_password = (string)(trial_open($payload, 'manual:' . $id)['password'] ?? ''); } catch (Throwable $e) { $stored_password = ''; }
                }
                if ($stored_password === '') {
                    throw new InvalidArgumentException('Informe a senha da conta ao trocar de servidor.');
                }
            }

            db()->beginTransaction();
            try {
                if ($server_id !== (int)$user['server_id']) {
                    execute('INSERT OR IGNORE INTO manual_revoked(username, server_id) VALUES(?,?)', [$user['username'], (int)$user['server_id']]);
                    execute('DELETE FROM user_servers WHERE user_id=? AND server_id=?', [$id, (int)$user['server_id']]);
                }
                execute('UPDATE users SET display_name=?, server_id=?, blocked=? WHERE id=?', [$display_name, $server_id, $blocked, $id]);
                execute('DELETE FROM manual_revoked WHERE username=? AND server_id=?', [$user['username'], $server_id]);
                execute('INSERT OR IGNORE INTO manual_access(user_id, removed) VALUES(?, 0)', [$id]);
                if ($stored_password !== '') {
                    $sealed = trial_seal(['password' => $stored_password], 'manual:' . $id);
                    execute('UPDATE manual_access SET removed=0, password_payload=? WHERE user_id=?', [$sealed, $id]);
                    profile_store($id, $server_id, (string)$user['username'], $stored_password);
                }
                audit('reseller_user_updated', $reseller['username'] . ':' . $user['username']);
                db()->commit();
            } catch (Throwable $e) {
                if (db()->inTransaction()) db()->rollBack();
                throw $e;
            }
            $_SESSION['notice'] = 'Usuário atualizado com sucesso!';
        }
        
        // Excluir usuário
        elseif ($action === 'reseller_delete_user') {
            // Verificar se o usuário pertence ao revendedor
            $user = execute('SELECT u.* FROM users u JOIN reseller_users ru ON ru.user_id=u.id WHERE u.id=? AND ru.reseller_id=?', [$id, $reseller['id']])->fetch();
            if (!$user) {
                throw new InvalidArgumentException('Usuário não encontrado.');
            }
            
            db()->beginTransaction();
            try {
                reseller_unlink_user($id);
                execute("UPDATE devices SET user_id=NULL, token_hash='', pin_hash='' WHERE user_id=?", [$id]);
                execute('DELETE FROM user_servers WHERE user_id=?', [$id]);
                execute('DELETE FROM manual_access WHERE user_id=?', [$id]);
                if ($user['server_id'] !== null) {
                    execute('INSERT OR IGNORE INTO manual_revoked(username, server_id) VALUES(?,?)', [$user['username'], (int)$user['server_id']]);
                }
                execute('DELETE FROM users WHERE id=?', [$id]);
                reseller_release_credit((int)$reseller['id']);
                audit('reseller_user_deleted', $reseller['username'] . ':' . $user['username']);
                db()->commit();
            } catch (Throwable $e) {
                if (db()->inTransaction()) db()->rollBack();
                throw $e;
            }
            $_SESSION['notice'] = 'Usuário excluído e crédito liberado!';
        }
        
        // Criar sub-revenda (apenas Master, descontando créditos da conta Master)
        elseif ($action === 'reseller_create_subreseller') {
            if (!$reseller['is_master']) {
                throw new InvalidArgumentException('Apenas Revendas Master podem criar sub-revendas.');
            }
            
            $_POST['parent_id'] = $reseller['id'];
            $subreseller_id = reseller_create($_POST, true);
            
            $_SESSION['notice'] = 'Sub-revenda criada com sucesso!';
        }
        
        // Bloquear/Desbloquear sub-revenda (apenas Master)
        elseif ($action === 'reseller_toggle_subreseller_block') {
            if (!$reseller['is_master']) {
                throw new InvalidArgumentException('Apenas Revendas Master podem gerenciar sub-revendas.');
            }
            
            // Verificar se a sub-revenda pertence a este Master
            $subreseller = execute('SELECT * FROM resellers WHERE id=? AND parent_id=?', [$id, $reseller['id']])->fetch();
            if (!$subreseller) {
                throw new InvalidArgumentException('Sub-revenda não encontrada ou não pertence a você.');
            }
            
            $new_blocked = $subreseller['blocked'] ? 0 : 1;
            execute('UPDATE resellers SET blocked=?, updated_at=? WHERE id=?', [$new_blocked, time(), $id]);
            
            audit('reseller_subreseller_blocked_toggled', $reseller['username'] . ':' . $subreseller['username'] . ':' . ($new_blocked ? 'bloqueado' : 'desbloqueado'));
            $_SESSION['notice'] = 'Sub-revenda ' . ($new_blocked ? 'bloqueada' : 'desbloqueada') . ' com sucesso!';
        }
        
        // Atualizar perfil
        elseif ($action === 'reseller_update_profile') {
            $display_name = trim((string)($_POST['display_name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            
            if ($display_name === '' || mb_strlen($display_name) > 120) {
                throw new InvalidArgumentException('Nome deve ter até 120 caracteres.');
            }
            
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('E-mail inválido.');
            }
            
            execute('UPDATE resellers SET display_name=?, email=?, phone=?, updated_at=? WHERE id=?', [$display_name, $email, $phone, time(), $reseller['id']]);
            
            // Atualizar senha se fornecida
            if (isset($_POST['password']) && $_POST['password'] !== '') {
                $password = (string)$_POST['password'];
                if (strlen($password) < 6 || strlen($password) > 72) {
                    throw new InvalidArgumentException('A senha deve ter de 6 a 72 caracteres.');
                }
                if (!hash_equals($password, (string)($_POST['confirm_password'] ?? ''))) {
                    throw new InvalidArgumentException('A confirmação da senha não confere.');
                }
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                execute('UPDATE resellers SET password_hash=? WHERE id=?', [$password_hash, $reseller['id']]);
            }
            
            audit('reseller_profile_updated', $reseller['username']);
            $_SESSION['notice'] = 'Perfil atualizado com sucesso!';
            
            // Recarregar dados
            $reseller = reseller_get($reseller['id']);
        }
        
    } catch (InvalidArgumentException $e) {
        $_SESSION['notice'] = $e->getMessage();
    } catch (PDOException $e) {
        $_SESSION['notice'] = 'Não foi possível salvar. Tente novamente.';
    }
    
    header('Location: ' . panel_path('/reseller_panel.php?page=' . rawurlencode($page)));
    exit;
}

// Iniciar página
$plans = reseller_plans();
$plan = $plans[$reseller['plan']] ?? ['name' => 'Desconhecido', 'credits' => 0];
$available_credits = reseller_available_credits($reseller['id']);
$stats = reseller_stats($reseller['id']);

function reseller_page_start(string $title, array $reseller): void {
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . h($title) . ' · Lumi Play Revenda</title><link rel="icon" type="image/png" href="' . h(panel_path('/assets/lumi_symbol.png')) . '"><link rel="stylesheet" href="' . h(panel_path('/assets/admin.css?v=lumiplay-20261207')) . '"></head><body>';
    
    echo '<aside>';
    echo '<a class="brand" href="' . h(panel_path('/reseller_panel.php')) . '"><img src="' . h(panel_brand_logo()) . '" alt="Lumi Play"></a>';
    echo '<p class="eyebrow">PAINEL DE REVENDA</p>';
    echo '<div style="background: rgba(255,255,255,0.05); padding: 12px; border-radius: 8px; margin-bottom: 20px;">';
    echo '<p style="font-size: 13px; font-weight: 600; margin: 0;">' . h($reseller['display_name']) . '</p>';
    echo '<p style="font-size: 12px; color: var(--muted); margin: 4px 0 0;">@' . h($reseller['username']) . '</p>';
    echo '</div>';
    
    echo '<nav>';
    $nav = [
        'dashboard' => ['Painel', 'dashboard'],
        'users' => ['Meus Usuários', 'users'],
        'create_user' => ['Criar Usuário', 'create_user'],
    ];
    
    if ($reseller['is_master']) {
        $nav['subresellers'] = ['Sub-Revendas', 'subresellers'];
        $nav['create_subreseller'] = ['Criar Sub-Revenda', 'create_subreseller'];
    }
    
    $nav['profile'] = ['Meu Perfil', 'profile'];
    
    foreach ($nav as $key => $item) {
        $active = ($_GET['page'] ?? 'dashboard') === $key ? 'active' : '';
        echo '<a class="' . $active . '" href="' . h(panel_path('/reseller_panel.php?page=' . $key)) . '">';
        echo nav_icon($item[1]);
        echo '<span>' . h($item[0]) . '</span></a>';
    }
    echo '</nav>';
    
    echo '<form action="' . h(panel_path('/reseller_logout.php')) . '" method="post" style="margin-top: auto;">' . csrf_field() . '<button class="quiet">Sair</button></form>';
    echo '<p class="muted">Lumi Play · Revenda</p>';
    echo '</aside>';
    
    echo '<main><header><div><p class="eyebrow">PAINEL DE REVENDA</p><h1>' . h($title) . '</h1></div></header>';
    
    if (isset($_SESSION['notice'])) {
        echo '<div class="notice">' . h($_SESSION['notice']) . '</div>';
        unset($_SESSION['notice']);
    }
}

function reseller_page_end(): void {
    echo '<footer>SISTEMA DE <strong>REVENDA</strong></footer></main><script src="' . h(panel_path('/assets/admin.js')) . '" defer></script></body></html>';
}

reseller_page_start($pages[$page], $reseller);

// DASHBOARD
if ($page === 'dashboard') {
    echo '<section class="panel">';
    echo '<h2>Bem-vindo, ' . h($reseller['display_name']) . '!</h2>';
    echo '<p class="muted">Gerencie seus usuários e acompanhe suas estatísticas.</p>';
    echo '</section>';
    
    // Info do plano
    echo '<section class="panel">';
    echo '<h2>Seu Plano</h2>';
    echo '<div class="grid">';
    echo '<div><p class="eyebrow">PLANO ATUAL</p><p><strong>' . h($plan['name']) . '</strong></p></div>';
    echo '<div><p class="eyebrow">TIPO</p><p><strong>' . ($reseller['is_master'] ? '👑 Revenda Master' : 'Revenda') . '</strong></p></div>';
    echo '<div><p class="eyebrow">CRÉDITOS TOTAIS</p><p><strong>' . (int)$reseller['credits_total'] . '</strong></p></div>';
    echo '<div><p class="eyebrow">CRÉDITOS USADOS</p><p><strong>' . (int)$reseller['credits_used'] . '</strong></p></div>';
    echo '<div><p class="eyebrow">CRÉDITOS DISPONÍVEIS</p><p><strong class="badge" style="font-size: 20px;">' . $available_credits . '</strong></p></div>';
    echo '</div>';
    if ($available_credits <= 5) {
        echo '<p style="color: #ff6b6b; margin-top: 16px;">⚠️ Seus créditos estão acabando. Entre em contato com o administrador para adicionar mais créditos.</p>';
    }
    echo '</section>';
    
    // Estatísticas
    echo '<section class="grid dashboard-metrics">';
    echo '<article class="panel"><p>Total de Usuários</p><h2>' . $stats['users_total'] . '</h2></article>';
    echo '<article class="panel"><p>Usuários Online Agora</p><h2 style="color: #4ade80;">' . $stats['users_online'] . '</h2><p class="muted" style="margin-top: 4px; font-size: 11px;">Últimos 2 minutos</p></article>';
    echo '<article class="panel"><p>Usuários Ativos</p><h2 style="color: #60a5fa;">' . $stats['users_active'] . '</h2><p class="muted" style="margin-top: 4px; font-size: 11px;">Últimos 5 minutos</p></article>';
    if ($reseller['is_master']) {
        $subresellers_data = execute('SELECT COUNT(*) as total, SUM(blocked) as blocked FROM resellers WHERE parent_id=?', [$reseller['id']])->fetch();
        $subresellers_blocked = (int)$subresellers_data['blocked'];
        echo '<article class="panel"><p>Sub-Revendas</p><h2>' . $stats['subresellers'] . '</h2>';
        if ($subresellers_blocked > 0) {
            echo '<p class="muted" style="margin-top: 4px; font-size: 11px; color: #ff6b6b;">⚠️ ' . $subresellers_blocked . ' bloqueada(s)</p>';
        }
        echo '</article>';
    }
    echo '<article class="panel"><p>Usuários Bloqueados</p><h2 style="color: #ff6b6b;">' . $stats['users_blocked'] . '</h2></article>';
    echo '<article class="panel"><p>Taxa de Uso</p><h2>' . ($reseller['credits_total'] > 0 ? round(($reseller['credits_used'] / $reseller['credits_total']) * 100) : 0) . '%</h2></article>';
    echo '</section>';
    
    // Usuários recentes
    $recent_users = execute(
        'SELECT u.* FROM users u 
        JOIN reseller_users ru ON ru.user_id=u.id 
        WHERE ru.reseller_id=? 
        ORDER BY u.last_seen DESC 
        LIMIT 10',
        [$reseller['id']]
    )->fetchAll();
    
    if ($recent_users) {
        echo '<section class="panel">';
        echo '<h2>Usuários Recentes</h2>';
        echo '<div class="table-wrap"><table>';
        echo '<thead><tr><th>Nome</th><th>Usuário</th><th>Status</th><th>Atividade</th><th>Último Acesso</th></tr></thead>';
        echo '<tbody>';
        foreach ($recent_users as $user) {
            $is_online = ($user['last_seen'] >= time() - 120);
            $is_active = ($user['last_seen'] >= time() - 300);
            
            $activity_status = '';
            $activity_color = '';
            if ($user['blocked']) {
                $activity_status = 'Bloqueado';
                $activity_color = '#ff6b6b';
            } elseif ($is_online) {
                $activity_status = '🟢 Online';
                $activity_color = '#4ade80';
            } elseif ($is_active) {
                $activity_status = '🟡 Ativo';
                $activity_color = '#fbbf24';
            } else {
                $activity_status = '⚪ Offline';
                $activity_color = '#9ca3af';
            }
            
            echo '<tr>';
            echo '<td>' . h($user['display_name']) . '</td>';
            echo '<td>' . h($user['username']) . '</td>';
            echo '<td>' . ($user['blocked'] ? '🔴 Bloqueado' : '🟢 Ativo') . '</td>';
            echo '<td><strong style="color: ' . $activity_color . ';">' . $activity_status . '</strong></td>';
            echo '<td>' . date('d/m/Y H:i', (int)$user['last_seen']) . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
        echo '<p class="muted" style="margin-top: 12px;"><strong>Online:</strong> últimos 2 minutos | <strong>Ativo:</strong> últimos 5 minutos</p>';
        echo '</section>';
    }
}

// MEUS USUÁRIOS
elseif ($page === 'users') {
    // Editar usuário
    if (isset($_GET['edit'])) {
        $user_id = (int)$_GET['edit'];
        $user = execute('SELECT u.* FROM users u JOIN reseller_users ru ON ru.user_id=u.id WHERE u.id=? AND ru.reseller_id=?', [$user_id, $reseller['id']])->fetch();
        
        if ($user) {
            echo '<section class="panel">';
            echo '<h2>Editar Usuário</h2>';
            echo '<form method="post">' . csrf_field();
            echo '<input type="hidden" name="action" value="reseller_edit_user">';
            echo '<input type="hidden" name="id" value="' . $user_id . '">';
            echo '<div class="grid">';
            field('Nome do cliente', 'display_name', $user['display_name']);
            echo '<label>Usuário<input type="text" value="' . h($user['username']) . '" disabled></label>';
            echo '<label>Nova senha (deixe vazio para manter)<input type="password" name="password" autocomplete="new-password" maxlength="72"></label>';
            echo '<label>Servidor<select name="server_id" required>';
            foreach (execute('SELECT id,name FROM servers WHERE active=1 ORDER BY name')->fetchAll() as $server) {
                echo '<option value="' . (int)$server['id'] . '" ' . ($server['id'] == $user['server_id'] ? 'selected' : '') . '>' . h($server['name']) . '</option>';
            }
            echo '</select></label>';
            echo '</div>';
            echo '<label><input type="checkbox" name="blocked" ' . ($user['blocked'] ? 'checked' : '') . '> Bloquear acesso no aplicativo</label>';
            echo '<button>Salvar Alterações</button>';
            echo ' <a class="button quiet" href="' . h(panel_path('/reseller_panel.php?page=users')) . '">Cancelar</a>';
            echo '</form>';
            echo '</section>';
        }
    }
    
    // Confirmar exclusão
    if (isset($_GET['delete'])) {
        $user_id = (int)$_GET['delete'];
        $user = execute('SELECT u.* FROM users u JOIN reseller_users ru ON ru.user_id=u.id WHERE u.id=? AND ru.reseller_id=?', [$user_id, $reseller['id']])->fetch();
        
        if ($user) {
            echo '<section class="panel">';
            echo '<h2>Excluir Usuário?</h2>';
            echo '<p>Tem certeza que deseja excluir o usuário <strong>' . h($user['display_name']) . '</strong> (@' . h($user['username']) . ')?</p>';
            echo '<p class="muted">O acesso será revogado e você receberá 1 crédito de volta.</p>';
            echo '<form method="post">' . csrf_field();
            echo '<input type="hidden" name="action" value="reseller_delete_user">';
            echo '<input type="hidden" name="id" value="' . $user_id . '">';
            echo '<button class="danger">Confirmar Exclusão</button>';
            echo ' <a class="button quiet" href="' . h(panel_path('/reseller_panel.php?page=users')) . '">Cancelar</a>';
            echo '</form>';
            echo '</section>';
        }
    }
    
    // Lista de usuários
    $users = reseller_list_users($reseller['id']);
    
    echo '<section class="panel">';
    echo '<div style="display: flex; justify-content: space-between; align-items: center;">';
    echo '<p class="muted">Gerencie todos os usuários criados por você.</p>';
    echo '<a class="button" href="' . h(panel_path('/reseller_panel.php?page=create_user')) . '">Criar Novo Usuário</a>';
    echo '</div>';
    echo '</section>';
    
    if ($users) {
        echo '<div class="table-wrap"><table>';
        echo '<thead><tr><th>Nome</th><th>Usuário</th><th>Servidor</th><th>Status</th><th>Atividade</th><th>Último Acesso</th><th>Criado Em</th><th>Ações</th></tr></thead>';
        echo '<tbody>';
        foreach ($users as $user) {
            $is_online = ($user['last_seen'] >= time() - 120);
            $is_active = ($user['last_seen'] >= time() - 300);
            
            $activity_status = '';
            $activity_color = '';
            if ($user['blocked']) {
                $activity_status = 'Bloqueado';
                $activity_color = '#ff6b6b';
            } elseif ($is_online) {
                $activity_status = '🟢 Online';
                $activity_color = '#4ade80';
            } elseif ($is_active) {
                $activity_status = '🟡 Ativo';
                $activity_color = '#fbbf24';
            } else {
                $activity_status = '⚪ Offline';
                $activity_color = '#9ca3af';
            }
            
            echo '<tr>';
            echo '<td>' . h($user['display_name']) . '</td>';
            echo '<td>' . h($user['username']) . '</td>';
            echo '<td>' . h($user['server_name'] ?? 'N/A') . '</td>';
            echo '<td>' . ($user['blocked'] ? '🔴 Bloqueado' : '🟢 Ativo') . '</td>';
            echo '<td><strong style="color: ' . $activity_color . ';">' . $activity_status . '</strong></td>';
            echo '<td>' . date('d/m/Y H:i', (int)$user['last_seen']) . '</td>';
            echo '<td>' . date('d/m/Y', (int)$user['linked_at']) . '</td>';
            echo '<td style="white-space: nowrap;">';
            echo '<a class="button quiet" href="' . h(panel_path('/reseller_panel.php?page=users&edit=' . $user['id'])) . '">Editar</a> ';
            echo '<a class="button danger" href="' . h(panel_path('/reseller_panel.php?page=users&delete=' . $user['id'])) . '">Excluir</a>';
            echo '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
        echo '<p class="muted" style="margin-top: 12px;"><strong>Online:</strong> últimos 2 minutos | <strong>Ativo:</strong> últimos 5 minutos</p>';
    } else {
        echo '<div class="empty">Nenhum usuário criado ainda.</div>';
    }
}

// CRIAR USUÁRIO
elseif ($page === 'create_user') {
    if ($available_credits <= 0) {
        echo '<section class="panel">';
        echo '<h2>Sem Créditos Disponíveis</h2>';
        echo '<p>Você não possui créditos disponíveis para criar novos usuários.</p>';
        echo '<p class="muted">Entre em contato com o administrador para adicionar mais créditos à sua conta.</p>';
        echo '<a class="button" href="' . h(panel_path('/reseller_panel.php')) . '">Voltar ao Painel</a>';
        echo '</section>';
    } else {
        echo '<section class="panel">';
        echo '<h2>Criar Novo Usuário</h2>';
        echo '<p class="muted">Créditos disponíveis: <strong>' . $available_credits . '</strong></p>';
        echo '<form method="post">' . csrf_field();
        echo '<input type="hidden" name="action" value="reseller_create_user">';
        echo '<div class="grid">';
        field('Nome do cliente', 'display_name', '');
        field('Usuário', 'username', '');
        field('Senha', 'password', '', 'password');
        echo '<label>Servidor<select name="server_id" required>';
        echo '<option value="">Selecione o servidor</option>';
        foreach (execute('SELECT id,name FROM servers WHERE active=1 ORDER BY name')->fetchAll() as $server) {
            echo '<option value="' . (int)$server['id'] . '">' . h($server['name']) . '</option>';
        }
        echo '</select></label>';
        echo '</div>';
        echo '<p class="muted">O usuário e senha devem existir no provedor selecionado. Esta criação consumirá 1 crédito.</p>';
        echo '<button>Criar Usuário</button>';
        echo ' <a class="button quiet" href="' . h(panel_path('/reseller_panel.php')) . '">Cancelar</a>';
        echo '</form>';
        echo '</section>';
    }
}

// SUB-REVENDAS (apenas Master)
elseif ($page === 'subresellers' && $reseller['is_master']) {
    $children = reseller_list_children($reseller['id']);
    
    // Contar sub-revendas bloqueadas
    $blocked_count = 0;
    foreach ($children as $child) {
        if ($child['blocked']) $blocked_count++;
    }
    
    echo '<section class="panel">';
    echo '<div style="display: flex; justify-content: space-between; align-items: center;">';
    echo '<p class="muted">Gerencie suas sub-revendas criadas.</p>';
    echo '<a class="button" href="' . h(panel_path('/reseller_panel.php?page=create_subreseller')) . '">Criar Sub-Revenda</a>';
    echo '</div>';
    echo '</section>';
    
    // Alerta se houver bloqueadas
    if ($blocked_count > 0) {
        echo '<section class="panel credit-warning">';
        echo '<strong>⚠️ Atenção:</strong> Você possui ' . $blocked_count . ' sub-revenda(s) bloqueada(s). ';
        echo 'Sub-revendas bloqueadas não podem fazer login e seus usuários não conseguem acessar o aplicativo.';
        echo '</section>';
    }
    
    if ($children) {
        echo '<div class="table-wrap"><table>';
        echo '<thead><tr><th>Nome</th><th>Usuário</th><th>Plano</th><th>Créditos Total</th><th>Usado</th><th>Disponível</th><th>Usuários</th><th>Online</th><th>Status</th><th>Ações</th></tr></thead>';
        echo '<tbody>';
        foreach ($children as $child) {
            $child_plan = $plans[$child['plan']] ?? ['name' => 'Desconhecido'];
            $child_available = reseller_available_credits((int)$child['id']);
            $child_stats = reseller_stats((int)$child['id']);
            
            $status_color = $child['blocked'] ? '#ff6b6b' : '#4ade80';
            $status_icon = $child['blocked'] ? '🔴' : '🟢';
            $status_text = $child['blocked'] ? 'Bloqueado' : 'Ativo';
            
            echo '<tr' . ($child['blocked'] ? ' style="opacity: 0.6;"' : '') . '>';
            echo '<td><strong>' . h($child['display_name']) . '</strong></td>';
            echo '<td>' . h($child['username']) . '</td>';
            echo '<td>' . h($child_plan['name']) . '</td>';
            echo '<td>' . (int)$child['credits_total'] . '</td>';
            echo '<td>' . (int)$child['credits_used'] . '</td>';
            echo '<td><span class="badge">' . $child_available . '</span></td>';
            echo '<td>' . $child_stats['users_total'] . '</td>';
            echo '<td><strong style="color: #4ade80;">' . $child_stats['users_online'] . '</strong> / <span style="color: #60a5fa;">' . $child_stats['users_active'] . '</span></td>';
            echo '<td><span style="color: ' . $status_color . ';">' . $status_icon . ' ' . $status_text . '</span></td>';
            echo '<td style="white-space: nowrap;">';
            
            // Botão de bloqueio/desbloqueio
            echo '<form method="post" style="display: inline;">' . csrf_field();
            echo '<input type="hidden" name="action" value="reseller_toggle_subreseller_block">';
            echo '<input type="hidden" name="id" value="' . $child['id'] . '">';
            echo '<button class="' . ($child['blocked'] ? 'quiet' : 'danger') . '" style="padding: 6px 12px;" title="' . ($child['blocked'] ? 'Desbloquear' : 'Bloquear') . '">';
            echo $child['blocked'] ? '🔓 Desbloquear' : '🔒 Bloquear';
            echo '</button></form>';
            
            echo '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
        echo '<p class="muted" style="margin-top: 12px;"><strong>Online:</strong> últimos 2 minutos | <strong>Ativos:</strong> últimos 5 minutos</p>';
        echo '<p class="muted">Você pode bloquear/desbloquear suas sub-revendas. Quando bloqueada, ela não poderá fazer login e seus usuários não terão acesso.</p>';
    } else {
        echo '<div class="empty">Nenhuma sub-revenda criada ainda.</div>';
    }
}

// CRIAR SUB-REVENDA (apenas Master)
elseif ($page === 'create_subreseller' && $reseller['is_master']) {
    echo '<section class="panel">';
    echo '<h2>Criar Sub-Revenda</h2>';
    echo '<p class="muted">Crie uma sub-revenda vinculada à sua conta Master. Créditos disponíveis para transferência: <strong>' . $available_credits . '</strong></p>';
    echo '<form method="post">' . csrf_field();
    echo '<input type="hidden" name="action" value="reseller_create_subreseller">';
    echo '<div class="grid">';
    field('Nome completo', 'display_name', '');
    field('Usuário', 'username', '');
    field('Senha', 'password', '', 'password');
    field('E-mail (opcional)', 'email', '', 'email');
    field('Telefone (opcional)', 'phone', '', 'tel');
    echo '<label>Plano<select name="plan" required>';
    echo '<option value="">Selecione o plano</option>';
    foreach ($plans as $key => $plan_info) {
        // Apenas planos não-master para sub-revendas, respeitando o saldo da Master
        if ($plan_info['type'] !== 'master') {
            $insufficient = $available_credits < (int)$plan_info['credits'];
            echo '<option value="' . h($key) . '" ' . ($insufficient ? 'disabled' : '') . '>' . h($plan_info['name']) . ' - ' . (int)$plan_info['credits'] . ' créditos' . ($insufficient ? ' (saldo insuficiente)' : '') . '</option>';
        }
    }
    echo '</select></label>';
    echo '</div>';
    echo '<button ' . ($available_credits < 10 ? 'disabled' : '') . '>Criar Sub-Revenda</button>';
    echo ' <a class="button quiet" href="' . h(panel_path('/reseller_panel.php?page=subresellers')) . '">Cancelar</a>';
    echo '</form>';
    echo '</section>';
}

// MEU PERFIL
elseif ($page === 'profile') {
    echo '<section class="panel">';
    echo '<h2>Meu Perfil</h2>';
    echo '<form method="post">' . csrf_field();
    echo '<input type="hidden" name="action" value="reseller_update_profile">';
    echo '<div class="grid">';
    echo '<label>Usuário<input type="text" value="' . h($reseller['username']) . '" disabled></label>';
    field('Nome completo', 'display_name', $reseller['display_name']);
    field('E-mail', 'email', $reseller['email'] ?? '', 'email');
    field('Telefone', 'phone', $reseller['phone'] ?? '', 'tel');
    echo '<label>Nova senha (deixe vazio para manter)<input type="password" name="password" autocomplete="new-password" maxlength="72"></label>';
    echo '<label>Confirmar nova senha<input type="password" name="confirm_password" autocomplete="new-password" maxlength="72"></label>';
    echo '</div>';
    echo '<button>Salvar Perfil</button>';
    echo '</form>';
    echo '</section>';
    
    // Informações da conta
    echo '<section class="panel">';
    echo '<h2>Informações da Conta</h2>';
    echo '<div class="grid">';
    echo '<div><p class="eyebrow">PLANO</p><p>' . h($plan['name']) . '</p></div>';
    echo '<div><p class="eyebrow">TIPO</p><p>' . ($reseller['is_master'] ? '👑 Revenda Master' : 'Revenda') . '</p></div>';
    echo '<div><p class="eyebrow">CADASTRADO EM</p><p>' . date('d/m/Y H:i', (int)$reseller['created_at']) . '</p></div>';
    if ($reseller['last_login']) {
        echo '<div><p class="eyebrow">ÚLTIMO ACESSO</p><p>' . date('d/m/Y H:i', (int)$reseller['last_login']) . '</p></div>';
    }
    echo '</div>';
    echo '</section>';
}

reseller_page_end();
