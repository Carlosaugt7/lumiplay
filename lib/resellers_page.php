<?php
// Página de gerenciamento de revendedores (Admin)
// Authenticated index.php owns CSRF and the layout.

$action_type = $_GET['action'] ?? 'list';

// Formulário de criação/edição
if ($action_type === 'create' || $action_type === 'edit') {
    $edit_id = $action_type === 'edit' ? (int)($_GET['id'] ?? 0) : 0;
    $reseller_data = null;
    $parent_reseller = null;
    
    if ($edit_id > 0) {
        try {
            $reseller_data = reseller_get($edit_id);
            if ($reseller_data['parent_id']) {
                $parent_reseller = reseller_get((int)$reseller_data['parent_id']);
            }
        } catch (InvalidArgumentException $e) {
            echo '<section class="panel"><p class="muted">Revendedor não encontrado.</p></section>';
            return;
        }
    }
    
    // Se está criando sub-revenda
    $parent_id = isset($_GET['parent']) ? (int)$_GET['parent'] : null;
    if ($parent_id && !$edit_id) {
        try {
            $parent_reseller = reseller_get($parent_id);
            if (!$parent_reseller['is_master']) {
                echo '<section class="panel"><p class="muted">Apenas Revendas Master podem ter sub-revendas.</p></section>';
                return;
            }
        } catch (InvalidArgumentException $e) {
            echo '<section class="panel"><p class="muted">Revenda Master não encontrada.</p></section>';
            return;
        }
    }
    
    $plans = reseller_plans();
    $is_subreseller = $parent_id !== null || ($reseller_data && $reseller_data['parent_id'] !== null);
    
    echo '<section class="panel">';
    echo '<h2>' . ($edit_id ? 'Editar Revendedor' : ($parent_reseller ? 'Criar Sub-Revenda para ' . h($parent_reseller['display_name']) : 'Criar Novo Revendedor')) . '</h2>';
    echo '<form method="post">' . csrf_field();
    echo '<input type="hidden" name="action" value="reseller_save">';
    echo '<input type="hidden" name="id" value="' . $edit_id . '">';
    if ($parent_id) echo '<input type="hidden" name="parent_id" value="' . $parent_id . '">';
    echo '<div class="grid">';
    
    field('Nome completo', 'display_name', $reseller_data['display_name'] ?? '');
    field('Usuário', 'username', $reseller_data['username'] ?? '');
    
    if (!$edit_id) {
        field('Senha', 'password', '', 'password');
    } else {
        echo '<label>Nova senha (deixe vazio para manter)<input type="password" name="password" autocomplete="new-password" maxlength="72"></label>';
    }
    
    field('E-mail (opcional)', 'email', $reseller_data['email'] ?? '', 'email');
    field('Telefone (opcional)', 'phone', $reseller_data['phone'] ?? '', 'tel');
    
    // Seleção de plano
    if (!$edit_id) {
        echo '<label>Plano<select name="plan" required>';
        echo '<option value="">Selecione o plano</option>';
        
        $grouped = ['master' => [], 'reseller' => []];
        foreach ($plans as $key => $plan) {
            if ($is_subreseller && $plan['type'] === 'master') continue;
            $grouped[$plan['type']][$key] = $plan;
        }
        foreach (['master' => 'Revenda Master', 'reseller' => 'Revenda Normal'] as $groupType => $groupLabel) {
            if (empty($grouped[$groupType])) continue;
            echo '<optgroup label="' . h($groupLabel) . '">';
            foreach ($grouped[$groupType] as $key => $plan) {
                echo '<option value="' . h($key) . '">' . h($plan['name']) . ' - ' . (int)$plan['credits'] . ' créditos</option>';
            }
            echo '</optgroup>';
        }
        echo '</select></label>';
    } else {
        $current_plan = $plans[$reseller_data['plan']] ?? ['name' => 'Desconhecido', 'credits' => 0];
        echo '<label>Plano<input type="text" value="' . h($current_plan['name']) . ' - ' . $current_plan['credits'] . ' créditos" disabled></label>';
    }
    
    if ($edit_id) {
        echo '<label><span style="display: flex; align-items: center; gap: 8px;"><input type="checkbox" name="blocked" ' . ($reseller_data['blocked'] ? 'checked' : '') . '> <strong style="color: ' . ($reseller_data['blocked'] ? '#ff6b6b' : '#4ade80') . ';">' . ($reseller_data['blocked'] ? '🔴 Bloquear acesso' : '🟢 Acesso liberado') . '</strong></span></label>';
        echo '<p class="muted">Revendedores bloqueados não podem fazer login e seus usuários não conseguem acessar o aplicativo.</p>';
    }
    
    echo '</div>';
    echo '<button>' . ($edit_id ? 'Salvar Alterações' : 'Criar Revendedor') . '</button>';
    echo '</form>';
    echo '</section>';
    
    if ($edit_id && $reseller_data) {
        // Seção de gestão de créditos
        echo '<section class="panel">';
        echo '<h2>Gerenciar Créditos</h2>';
        $available = reseller_available_credits($edit_id);
        echo '<p><strong>Créditos totais:</strong> ' . (int)$reseller_data['credits_total'] . '</p>';
        echo '<p><strong>Créditos usados:</strong> ' . (int)$reseller_data['credits_used'] . '</p>';
        echo '<p><strong>Créditos disponíveis:</strong> <span class="badge">' . $available . '</span></p>';
        
        echo '<div style="display: flex; gap: 12px; margin-top: 16px;">';
        echo '<form method="post" style="flex: 1;">' . csrf_field();
        echo '<input type="hidden" name="action" value="reseller_add_credits">';
        echo '<input type="hidden" name="id" value="' . $edit_id . '">';
        echo '<label>Adicionar créditos<input type="number" name="credits" min="1" max="10000" required></label>';
        echo '<button class="quiet">Adicionar</button>';
        echo '</form>';
        
        echo '<form method="post" style="flex: 1;">' . csrf_field();
        echo '<input type="hidden" name="action" value="reseller_remove_credits">';
        echo '<input type="hidden" name="id" value="' . $edit_id . '">';
        echo '<label>Remover créditos (disponível: ' . $available . ')<input type="number" name="credits" min="1" max="' . max(1, $available) . '" ' . ($available <= 0 ? 'disabled' : 'required') . '></label>';
        echo '<button class="danger" ' . ($available <= 0 ? 'disabled' : '') . '>Remover</button>';
        echo '</form>';
        echo '</div>';
        echo '</section>';
        
        // Histórico de créditos
        $logs = execute('SELECT * FROM reseller_credits_log WHERE reseller_id=? ORDER BY created_at DESC LIMIT 50', [$edit_id])->fetchAll();
        if ($logs) {
            echo '<section class="panel">';
            echo '<h2>Histórico de Créditos</h2>';
            echo '<div class="table-wrap"><table>';
            echo '<thead><tr><th>Data</th><th>Ação</th><th>Créditos</th><th>Saldo Anterior</th><th>Saldo Depois</th><th>Descrição</th></tr></thead>';
            echo '<tbody>';
            foreach ($logs as $log) {
                $action_names = [
                    'initial' => 'Créditos iniciais',
                    'add' => 'Adição',
                    'remove' => 'Remoção',
                    'consume' => 'Consumo',
                    'release' => 'Liberação',
                ];
                echo '<tr>';
                echo '<td>' . date('d/m/Y H:i', (int)$log['created_at']) . '</td>';
                echo '<td>' . h($action_names[$log['action']] ?? $log['action']) . '</td>';
                echo '<td>' . ($log['credits'] > 0 ? '+' : '') . (int)$log['credits'] . '</td>';
                echo '<td>' . (int)$log['balance_before'] . '</td>';
                echo '<td>' . (int)$log['balance_after'] . '</td>';
                echo '<td>' . h($log['description']) . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table></div>';
            echo '</section>';
        }
    }
    
    return;
}

// Visualização de detalhes
if ($action_type === 'view') {
    $reseller_id = (int)($_GET['id'] ?? 0);
    try {
        $reseller = reseller_get($reseller_id);
        $plans = reseller_plans();
        $plan = $plans[$reseller['plan']] ?? ['name' => 'Desconhecido', 'credits' => 0];
        $stats = reseller_stats($reseller_id);
        $available = reseller_available_credits($reseller_id);
        
        echo '<section class="panel">';
        echo '<div style="display: flex; justify-content: space-between; align-items: start;">';
        echo '<div>';
        echo '<h2>' . h($reseller['display_name']) . '</h2>';
        echo '<p class="muted">@' . h($reseller['username']) . '</p>';
        echo '</div>';
        echo '<div>';
        echo '<a class="button quiet" href="' . h(panel_path('/?page=resellers&action=edit&id=' . $reseller_id)) . '">Editar</a>';
        echo '</div>';
        echo '</div>';
        
        echo '<div class="grid" style="margin-top: 24px;">';
        echo '<div><p class="eyebrow">PLANO</p><p><strong>' . h($plan['name']) . '</strong></p></div>';
        echo '<div><p class="eyebrow">TIPO</p><p><strong>' . ($reseller['is_master'] ? 'Revenda Master' : 'Revenda') . '</strong></p></div>';
        echo '<div><p class="eyebrow">STATUS</p><p><strong>' . ($reseller['blocked'] ? '🔴 Bloqueado' : '🟢 Ativo') . '</strong></p></div>';
        echo '</div>';
        
        echo '<div class="grid" style="margin-top: 24px;">';
        echo '<div><p class="eyebrow">CRÉDITOS TOTAIS</p><p><strong>' . (int)$reseller['credits_total'] . '</strong></p></div>';
        echo '<div><p class="eyebrow">CRÉDITOS USADOS</p><p><strong>' . (int)$reseller['credits_used'] . '</strong></p></div>';
        echo '<div><p class="eyebrow">CRÉDITOS DISPONÍVEIS</p><p><strong class="badge">' . $available . '</strong></p></div>';
        echo '</div>';
        
        if ($reseller['email'] || $reseller['phone']) {
            echo '<div class="grid" style="margin-top: 24px;">';
            if ($reseller['email']) echo '<div><p class="eyebrow">E-MAIL</p><p>' . h($reseller['email']) . '</p></div>';
            if ($reseller['phone']) echo '<div><p class="eyebrow">TELEFONE</p><p>' . h($reseller['phone']) . '</p></div>';
            echo '</div>';
        }
        
        echo '<div class="grid" style="margin-top: 24px;">';
        echo '<div><p class="eyebrow">CADASTRADO EM</p><p>' . date('d/m/Y H:i', (int)$reseller['created_at']) . '</p></div>';
        if ($reseller['last_login']) {
            echo '<div><p class="eyebrow">ÚLTIMO ACESSO</p><p>' . date('d/m/Y H:i', (int)$reseller['last_login']) . '</p></div>';
        }
        echo '</div>';
        echo '</section>';
        
        // Estatísticas
        echo '<section class="grid dashboard-metrics">';
        echo '<article class="panel"><p>Usuários Totais</p><h2>' . $stats['users_total'] . '</h2></article>';
        echo '<article class="panel"><p>Usuários Online Agora</p><h2 style="color: #4ade80;">' . $stats['users_online'] . '</h2><p class="muted" style="margin-top: 4px; font-size: 11px;">Últimos 2 minutos</p></article>';
        echo '<article class="panel"><p>Usuários Ativos</p><h2 style="color: #60a5fa;">' . $stats['users_active'] . '</h2><p class="muted" style="margin-top: 4px; font-size: 11px;">Últimos 5 minutos</p></article>';
        echo '<article class="panel"><p>Usuários Bloqueados</p><h2 style="color: #ff6b6b;">' . $stats['users_blocked'] . '</h2></article>';
        if ($reseller['is_master']) {
            echo '<article class="panel"><p>Sub-Revendas</p><h2>' . $stats['subresellers'] . '</h2></article>';
        }
        echo '</section>';
        
        // Lista de usuários
        $users = reseller_list_users($reseller_id);
        if ($users) {
            echo '<section class="panel">';
            echo '<h2>Usuários (' . count($users) . ')</h2>';
            echo '<div class="table-wrap"><table>';
            echo '<thead><tr><th>Nome</th><th>Usuário</th><th>Status</th><th>Último Acesso</th><th>Vinculado Em</th></tr></thead>';
            echo '<tbody>';
            foreach ($users as $user) {
                echo '<tr>';
                echo '<td>' . h($user['display_name']) . '</td>';
                echo '<td>' . h($user['username']) . '</td>';
                echo '<td>' . ($user['blocked'] ? '🔴 Bloqueado' : '🟢 Ativo') . '</td>';
                echo '<td>' . date('d/m/Y H:i', (int)$user['last_seen']) . '</td>';
                echo '<td>' . date('d/m/Y H:i', (int)$user['linked_at']) . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table></div>';
            echo '</section>';
        }
        
        // Sub-revendas
        if ($reseller['is_master']) {
            $children = reseller_list_children($reseller_id);
            if ($children) {
                echo '<section class="panel">';
                echo '<h2>Sub-Revendas (' . count($children) . ')</h2>';
                echo '<div class="table-wrap"><table>';
                echo '<thead><tr><th>Nome</th><th>Usuário</th><th>Plano</th><th>Créditos</th><th>Usado</th><th>Disponível</th><th>Status</th><th>Ações</th></tr></thead>';
                echo '<tbody>';
                foreach ($children as $child) {
                    $child_plan = $plans[$child['plan']] ?? ['name' => 'Desconhecido'];
                    $child_available = reseller_available_credits((int)$child['id']);
                    echo '<tr>';
                    echo '<td>' . h($child['display_name']) . '</td>';
                    echo '<td>' . h($child['username']) . '</td>';
                    echo '<td>' . h($child_plan['name']) . '</td>';
                    echo '<td>' . (int)$child['credits_total'] . '</td>';
                    echo '<td>' . (int)$child['credits_used'] . '</td>';
                    echo '<td><span class="badge">' . $child_available . '</span></td>';
                    echo '<td>' . ($child['blocked'] ? '🔴 Bloqueado' : '🟢 Ativo') . '</td>';
                    echo '<td><a class="button quiet" href="' . h(panel_path('/?page=resellers&action=view&id=' . $child['id'])) . '">Ver</a></td>';
                    echo '</tr>';
                }
                echo '</tbody></table></div>';
                echo '</section>';
            } else {
                echo '<section class="panel">';
                echo '<h2>Sub-Revendas</h2>';
                echo '<p class="muted">Nenhuma sub-revenda criada.</p>';
                echo '<a class="button" href="' . h(panel_path('/?page=resellers&action=create&parent=' . $reseller_id)) . '">Criar Sub-Revenda</a>';
                echo '</section>';
            }
        }
        
    } catch (InvalidArgumentException $e) {
        echo '<section class="panel"><p class="muted">Revendedor não encontrado.</p></section>';
    }
    return;
}

// Confirmação de exclusão
if ($action_type === 'delete') {
    $reseller_id = (int)($_GET['id'] ?? 0);
    try {
        $reseller = reseller_get($reseller_id);
        echo '<section class="panel">';
        echo '<h2>Excluir Revendedor?</h2>';
        echo '<p>Tem certeza que deseja excluir o revendedor <strong>' . h($reseller['display_name']) . '</strong> (@' . h($reseller['username']) . ')?</p>';
        echo '<p class="muted">Esta ação não pode ser desfeita. O revendedor não pode ter usuários ou sub-revendas vinculadas.</p>';
        echo '<form method="post">' . csrf_field();
        echo '<input type="hidden" name="action" value="reseller_delete">';
        echo '<input type="hidden" name="id" value="' . $reseller_id . '">';
        echo '<button class="danger">Confirmar Exclusão</button>';
        echo ' <a class="button quiet" href="' . h(panel_path('/?page=resellers')) . '">Cancelar</a>';
        echo '</form>';
        echo '</section>';
    } catch (InvalidArgumentException $e) {
        echo '<section class="panel"><p class="muted">Revendedor não encontrado.</p></section>';
    }
    return;
}

// Lista de revendedores (padrão)
echo '<section class="panel">';
echo '<div style="display: flex; justify-content: space-between; align-items: center;">';
echo '<p class="muted">Gerencie revendedores Master e suas sub-revendas. Revendedores Master podem criar suas próprias sub-revendas.</p>';
echo '<a class="button" href="' . h(panel_path('/?page=resellers&action=create')) . '">Novo Revendedor</a>';
echo '</div>';
echo '</section>';

// Estatísticas gerais
$global_stats = reseller_global_stats();

echo '<section class="grid dashboard-metrics">';
echo '<article class="panel"><p>Revendedores Master</p><h2>' . $global_stats['total_resellers'] . '</h2></article>';
echo '<article class="panel"><p>Sub-Revendas</p><h2>' . $global_stats['total_subresellers'] . '</h2></article>';
echo '<article class="panel"><p>Créditos Distribuídos</p><h2>' . $global_stats['total_credits_distributed'] . '</h2></article>';
echo '<article class="panel"><p>Créditos Utilizados</p><h2>' . $global_stats['total_credits_used'] . '</h2></article>';
echo '</section>';

echo '<section class="grid dashboard-metrics">';
echo '<article class="panel"><p>Total de Usuários</p><h2>' . $global_stats['total_users_linked'] . '</h2></article>';
echo '<article class="panel"><p>Usuários Online Agora</p><h2 style="color: #4ade80;">' . $global_stats['users_online'] . '</h2><p class="muted" style="margin-top: 4px; font-size: 11px;">Últimos 2 minutos</p></article>';
echo '<article class="panel"><p>Usuários Ativos</p><h2 style="color: #60a5fa;">' . $global_stats['users_active'] . '</h2><p class="muted" style="margin-top: 4px; font-size: 11px;">Últimos 5 minutos</p></article>';
echo '<article class="panel"><p>Usuários Bloqueados</p><h2 style="color: #ff6b6b;">' . $global_stats['users_blocked'] . '</h2></article>';
echo '</section>';

if ($global_stats['total_blocked_resellers'] > 0) {
    echo '<section class="panel credit-warning">';
    echo '<strong>⚠️ Atenção:</strong> ' . $global_stats['total_blocked_resellers'] . ' revendedor(es) bloqueado(s) no sistema.';
    echo '</section>';
}

// Tabela de revendedores Master
$resellers = execute('SELECT * FROM resellers WHERE parent_id IS NULL ORDER BY created_at DESC')->fetchAll();
$plans = reseller_plans();

if ($resellers) {
    echo '<section class="panel">';
    echo '<h2>Revendedores Master e Normais</h2>';
    echo '<div class="table-wrap"><table>';
    echo '<thead><tr><th>Nome</th><th>Usuário</th><th>Tipo</th><th>Plano</th><th>Créditos</th><th>Usado</th><th>Disponível</th><th>Usuários</th><th>Online</th><th>Status</th><th>Ações</th></tr></thead>';
    echo '<tbody>';
    
    foreach ($resellers as $reseller) {
        $plan = $plans[$reseller['plan']] ?? ['name' => 'Desconhecido', 'credits' => 0];
        $available = reseller_available_credits((int)$reseller['id']);
        $stats = reseller_stats((int)$reseller['id']);
        
        $status_color = $reseller['blocked'] ? '#ff6b6b' : '#4ade80';
        $status_icon = $reseller['blocked'] ? '🔴' : '🟢';
        $status_text = $reseller['blocked'] ? 'Bloqueado' : 'Ativo';
        
        echo '<tr' . ($reseller['blocked'] ? ' style="opacity: 0.6;"' : '') . '>';
        echo '<td><strong>' . h($reseller['display_name']) . '</strong></td>';
        echo '<td>' . h($reseller['username']) . '</td>';
        echo '<td>' . ($reseller['is_master'] ? '👑 Master' : 'Revenda') . '</td>';
        echo '<td>' . h($plan['name']) . '</td>';
        echo '<td>' . (int)$reseller['credits_total'] . '</td>';
        echo '<td>' . (int)$reseller['credits_used'] . '</td>';
        echo '<td><span class="badge">' . $available . '</span></td>';
        echo '<td>' . $stats['users_total'] . '</td>';
        echo '<td><strong style="color: #4ade80;">' . $stats['users_online'] . '</strong> / <span style="color: #60a5fa;">' . $stats['users_active'] . '</span></td>';
        echo '<td><span style="color: ' . $status_color . ';">' . $status_icon . ' ' . $status_text . '</span></td>';
        echo '<td style="white-space: nowrap;">';
        echo '<a class="button quiet" href="' . h(panel_path('/?page=resellers&action=view&id=' . $reseller['id'])) . '">Ver</a> ';
        echo '<a class="button quiet" href="' . h(panel_path('/?page=resellers&action=edit&id=' . $reseller['id'])) . '">Editar</a> ';
        
        // Botão de bloqueio/desbloqueio rápido
        echo '<form method="post" style="display: inline;">' . csrf_field();
        echo '<input type="hidden" name="action" value="reseller_toggle_block">';
        echo '<input type="hidden" name="id" value="' . $reseller['id'] . '">';
        echo '<button class="' . ($reseller['blocked'] ? 'quiet' : 'danger') . '" style="padding: 6px 12px;" title="' . ($reseller['blocked'] ? 'Desbloquear' : 'Bloquear') . '">';
        echo $reseller['blocked'] ? '🔓 Desbloquear' : '🔒 Bloquear';
        echo '</button></form> ';
        
        if ($reseller['is_master']) {
            echo '<a class="button quiet" href="' . h(panel_path('/?page=resellers&action=create&parent=' . $reseller['id'])) . '">+ Sub</a> ';
        }
        echo '<a class="button danger" href="' . h(panel_path('/?page=resellers&action=delete&id=' . $reseller['id'])) . '">Excluir</a>';
        echo '</td>';
        echo '</tr>';
        
        // Mostrar sub-revendas
        if ($reseller['is_master']) {
            $children = reseller_list_children((int)$reseller['id']);
            foreach ($children as $child) {
                $child_plan = $plans[$child['plan']] ?? ['name' => 'Desconhecido'];
                $child_available = reseller_available_credits((int)$child['id']);
                $child_stats = reseller_stats((int)$child['id']);
                
                $child_status_color = $child['blocked'] ? '#ff6b6b' : '#4ade80';
                $child_status_icon = $child['blocked'] ? '🔴' : '🟢';
                $child_status_text = $child['blocked'] ? 'Bloqueado' : 'Ativo';
                
                echo '<tr style="background: rgba(255,255,255,0.02);' . ($child['blocked'] ? ' opacity: 0.6;' : '') . '">';
                echo '<td style="padding-left: 32px;">↳ ' . h($child['display_name']) . '</td>';
                echo '<td>' . h($child['username']) . '</td>';
                echo '<td>Sub-Revenda</td>';
                echo '<td>' . h($child_plan['name']) . '</td>';
                echo '<td>' . (int)$child['credits_total'] . '</td>';
                echo '<td>' . (int)$child['credits_used'] . '</td>';
                echo '<td><span class="badge">' . $child_available . '</span></td>';
                echo '<td>' . $child_stats['users_total'] . '</td>';
                echo '<td><strong style="color: #4ade80;">' . $child_stats['users_online'] . '</strong> / <span style="color: #60a5fa;">' . $child_stats['users_active'] . '</span></td>';
                echo '<td><span style="color: ' . $child_status_color . ';">' . $child_status_icon . ' ' . $child_status_text . '</span></td>';
                echo '<td style="white-space: nowrap;">';
                echo '<a class="button quiet" href="' . h(panel_path('/?page=resellers&action=view&id=' . $child['id'])) . '">Ver</a> ';
                echo '<a class="button quiet" href="' . h(panel_path('/?page=resellers&action=edit&id=' . $child['id'])) . '">Editar</a> ';
                
                // Botão de bloqueio/desbloqueio rápido
                echo '<form method="post" style="display: inline;">' . csrf_field();
                echo '<input type="hidden" name="action" value="reseller_toggle_block">';
                echo '<input type="hidden" name="id" value="' . $child['id'] . '">';
                echo '<button class="' . ($child['blocked'] ? 'quiet' : 'danger') . '" style="padding: 6px 12px;" title="' . ($child['blocked'] ? 'Desbloquear' : 'Bloquear') . '">';
                echo $child['blocked'] ? '🔓' : '🔒';
                echo '</button></form> ';
                
                echo '<a class="button danger" href="' . h(panel_path('/?page=resellers&action=delete&id=' . $child['id'])) . '">Excluir</a>';
                echo '</td>';
                echo '</tr>';
            }
        }
    }
    
    echo '</tbody></table></div>';
    echo '<p class="muted" style="margin-top: 12px;"><strong>Online:</strong> últimos 2 minutos | <strong>Ativos:</strong> últimos 5 minutos</p>';
    echo '</section>';
} else {
    echo '<div class="empty">Nenhum revendedor cadastrado ainda.</div>';
}
