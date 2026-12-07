<?php
declare(strict_types=1);

/**
 * VORTEX TV - Sistema de Revenda
 * Gerenciamento de revendedores Master e Sub-revendas
 */

// Planos de crédito disponíveis
function reseller_plans(): array {
    return [
        'iniciante' => ['name' => 'Iniciante', 'credits' => 10, 'type' => 'reseller'],
        'bronze' => ['name' => 'Bronze', 'credits' => 20, 'type' => 'reseller'],
        'prata' => ['name' => 'Prata', 'credits' => 50, 'type' => 'reseller'],
        'ouro' => ['name' => 'Ouro', 'credits' => 100, 'type' => 'reseller'],
        'master_bronze' => ['name' => 'Master Bronze', 'credits' => 250, 'type' => 'master'],
        'master_prata' => ['name' => 'Master Prata', 'credits' => 500, 'type' => 'master'],
        'master_ouro' => ['name' => 'Master Ouro', 'credits' => 1000, 'type' => 'master'],
    ];
}

// Criar tabelas do sistema de revenda
function reseller_schema(): void {
    // Tabela de revendedores
    execute('CREATE TABLE IF NOT EXISTS resellers(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        parent_id INTEGER DEFAULT NULL,
        username TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        display_name TEXT NOT NULL,
        email TEXT DEFAULT NULL,
        phone TEXT DEFAULT NULL,
        plan TEXT NOT NULL,
        is_master INTEGER NOT NULL DEFAULT 0,
        credits_total INTEGER NOT NULL DEFAULT 0,
        credits_used INTEGER NOT NULL DEFAULT 0,
        blocked INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL,
        updated_at INTEGER NOT NULL,
        last_login INTEGER DEFAULT NULL,
        FOREIGN KEY(parent_id) REFERENCES resellers(id) ON DELETE CASCADE
    )');
    
    // Tabela de histórico de créditos
    execute('CREATE TABLE IF NOT EXISTS reseller_credits_log(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        reseller_id INTEGER NOT NULL,
        action TEXT NOT NULL,
        credits INTEGER NOT NULL,
        balance_before INTEGER NOT NULL,
        balance_after INTEGER NOT NULL,
        description TEXT DEFAULT NULL,
        admin_id INTEGER DEFAULT NULL,
        created_at INTEGER NOT NULL,
        FOREIGN KEY(reseller_id) REFERENCES resellers(id) ON DELETE CASCADE,
        FOREIGN KEY(admin_id) REFERENCES admins(id) ON DELETE SET NULL
    )');
    
    // Tabela de vínculos de usuários com revendedores
    execute('CREATE TABLE IF NOT EXISTS reseller_users(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        reseller_id INTEGER NOT NULL,
        user_id INTEGER NOT NULL,
        created_at INTEGER NOT NULL,
        FOREIGN KEY(reseller_id) REFERENCES resellers(id) ON DELETE CASCADE,
        FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE(user_id)
    )');
    
    // Índices para performance
    execute('CREATE INDEX IF NOT EXISTS idx_resellers_parent ON resellers(parent_id)');
    execute('CREATE INDEX IF NOT EXISTS idx_resellers_blocked ON resellers(blocked)');
    execute('CREATE INDEX IF NOT EXISTS idx_reseller_credits_log_reseller ON reseller_credits_log(reseller_id)');
    execute('CREATE INDEX IF NOT EXISTS idx_reseller_users_reseller ON reseller_users(reseller_id)');
    execute('CREATE INDEX IF NOT EXISTS idx_reseller_users_user ON reseller_users(user_id)');
    
    // Índices adicionais para otimização de queries de atividade
    execute('CREATE INDEX IF NOT EXISTS idx_users_last_seen ON users(last_seen)');
    execute('CREATE INDEX IF NOT EXISTS idx_users_blocked ON users(blocked)');
    execute('CREATE INDEX IF NOT EXISTS idx_users_blocked_last_seen ON users(blocked, last_seen)');
}

// Obter revendedor por ID
function reseller_get(int $id): array {
    $reseller = execute('SELECT * FROM resellers WHERE id=?', [$id])->fetch();
    if (!$reseller) {
        throw new InvalidArgumentException('Revendedor não encontrado.');
    }
    return $reseller;
}

// Obter revendedor por username
function reseller_get_by_username(string $username): ?array {
    $reseller = execute('SELECT * FROM resellers WHERE username=?', [$username])->fetch();
    return $reseller ?: null;
}

// Validar se username está disponível
function reseller_username_available(string $username, int $exclude_id = 0): bool {
    $result = execute('SELECT COUNT(*) FROM resellers WHERE username=? AND id!=?', [$username, $exclude_id])->fetchColumn();
    return $result == 0;
}

// Criar novo revendedor
function reseller_create(array $data, bool $deduct_from_parent = false): int {
    $username = trim((string)($data['username'] ?? ''));
    $password = (string)($data['password'] ?? '');
    $display_name = trim((string)($data['display_name'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $phone = trim((string)($data['phone'] ?? ''));
    $plan = (string)($data['plan'] ?? '');
    $parent_id = isset($data['parent_id']) && $data['parent_id'] !== '' ? (int)$data['parent_id'] : null;
    
    // Validações
    if (!preg_match('/^[A-Za-z0-9_.@-]{3,50}$/', $username)) {
        throw new InvalidArgumentException('Usuário deve ter de 3 a 50 caracteres: letras, números, ponto, @, hífen ou sublinhado.');
    }
    
    if (!reseller_username_available($username)) {
        throw new InvalidArgumentException('Este usuário já está em uso.');
    }
    
    if (strlen($password) < 6 || strlen($password) > 72) {
        throw new InvalidArgumentException('A senha deve ter de 6 a 72 caracteres.');
    }
    
    if ($display_name === '' || mb_strlen($display_name) > 120) {
        throw new InvalidArgumentException('Nome deve ter até 120 caracteres.');
    }
    
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('E-mail inválido.');
    }
    
    $plans = reseller_plans();
    if (!isset($plans[$plan])) {
        throw new InvalidArgumentException('Plano inválido.');
    }
    
    $plan_info = $plans[$plan];
    $is_master = $plan_info['type'] === 'master' ? 1 : 0;
    $plan_credits = (int)$plan_info['credits'];
    
    // Se tem parent_id, validar hierarquia e saldo da Master (apenas Admin possui créditos ilimitados)
    if ($parent_id !== null) {
        $parent = reseller_get($parent_id);
        if (!$parent['is_master']) {
            throw new InvalidArgumentException('Apenas Revendas Master podem criar sub-revendas.');
        }
        if ($is_master) {
            throw new InvalidArgumentException('Sub-revendas não podem ser Master.');
        }
        if ($deduct_from_parent) {
            $parent_available = reseller_available_credits($parent_id);
            if ($parent_available < $plan_credits) {
                throw new InvalidArgumentException('Saldo insuficiente para criar esta sub-revenda. Créditos disponíveis: ' . $parent_available . '.');
            }
        }
    }
    
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $now = time();
    
    db()->beginTransaction();
    try {
        if ($parent_id !== null && $deduct_from_parent) {
            $parent = reseller_get($parent_id);
            $parent_available = max(0, (int)$parent['credits_total'] - (int)$parent['credits_used']);
            if ($parent_available < $plan_credits) {
                throw new InvalidArgumentException('Saldo insuficiente na conta Master.');
            }
            $new_parent_used = (int)$parent['credits_used'] + $plan_credits;
            execute('UPDATE resellers SET credits_used=?, updated_at=? WHERE id=?', [$new_parent_used, $now, $parent_id]);
            reseller_log_credits(
                $parent_id,
                'consume',
                -$plan_credits,
                $parent_available,
                $parent_available - $plan_credits,
                'Transferência para nova sub-revenda @' . $username . ' (' . $plan_info['name'] . ')'
            );
        }

        execute(
            'INSERT INTO resellers(parent_id, username, password_hash, display_name, email, phone, plan, is_master, credits_total, credits_used, created_at, updated_at) VALUES(?,?,?,?,?,?,?,?,?,0,?,?)',
            [$parent_id, $username, $password_hash, $display_name, $email, $phone, $plan, $is_master, $plan_credits, $now, $now]
        );
        
        $reseller_id = (int)db()->lastInsertId();
        
        // Log de créditos iniciais
        reseller_log_credits($reseller_id, 'initial', $plan_credits, 0, $plan_credits, 'Créditos iniciais do plano ' . $plan_info['name']);
        
        audit('reseller_created', $username);
        db()->commit();
        return $reseller_id;
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
}

// Atualizar revendedor
function reseller_update(int $id, array $data): void {
    $reseller = reseller_get($id);
    
    $username = trim((string)($data['username'] ?? $reseller['username']));
    $display_name = trim((string)($data['display_name'] ?? $reseller['display_name']));
    $email = trim((string)($data['email'] ?? ''));
    $phone = trim((string)($data['phone'] ?? ''));
    $blocked = isset($data['blocked']) ? 1 : 0;
    
    // Validações
    if (!preg_match('/^[A-Za-z0-9_.@-]{3,50}$/', $username)) {
        throw new InvalidArgumentException('Usuário deve ter de 3 a 50 caracteres.');
    }
    
    if (!reseller_username_available($username, $id)) {
        throw new InvalidArgumentException('Este usuário já está em uso.');
    }
    
    if ($display_name === '' || mb_strlen($display_name) > 120) {
        throw new InvalidArgumentException('Nome deve ter até 120 caracteres.');
    }
    
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('E-mail inválido.');
    }
    
    $now = time();
    
    execute(
        'UPDATE resellers SET username=?, display_name=?, email=?, phone=?, blocked=?, updated_at=? WHERE id=?',
        [$username, $display_name, $email, $phone, $blocked, $now, $id]
    );
    
    // Atualizar senha se fornecida
    if (isset($data['password']) && $data['password'] !== '') {
        $password = (string)$data['password'];
        if (strlen($password) < 6 || strlen($password) > 72) {
            throw new InvalidArgumentException('A senha deve ter de 6 a 72 caracteres.');
        }
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        execute('UPDATE resellers SET password_hash=? WHERE id=?', [$password_hash, $id]);
    }
    
    audit('reseller_updated', $username);
}

// Adicionar créditos a um revendedor
function reseller_add_credits(int $reseller_id, int $credits, string $description = '', ?int $admin_id = null): void {
    if ($credits <= 0) {
        throw new InvalidArgumentException('Quantidade de créditos deve ser maior que zero.');
    }
    
    $reseller = reseller_get($reseller_id);
    $old_total = (int)$reseller['credits_total'];
    $new_total = $old_total + $credits;
    
    execute('UPDATE resellers SET credits_total=?, updated_at=? WHERE id=?', [$new_total, time(), $reseller_id]);
    
    reseller_log_credits($reseller_id, 'add', $credits, $old_total, $new_total, $description, $admin_id);
    audit('reseller_credits_added', $reseller['username'] . ' +' . $credits);
}

// Remover créditos de um revendedor
function reseller_remove_credits(int $reseller_id, int $credits, string $description = '', ?int $admin_id = null): void {
    if ($credits <= 0) {
        throw new InvalidArgumentException('Quantidade de créditos deve ser maior que zero.');
    }
    
    $reseller = reseller_get($reseller_id);
    $old_total = (int)$reseller['credits_total'];
    $used = (int)$reseller['credits_used'];
    $available = max(0, $old_total - $used);
    if ($credits > $available) {
        throw new InvalidArgumentException('Só é possível remover créditos disponíveis não utilizados (disponível: ' . $available . ').');
    }
    $new_total = $old_total - $credits;
    
    execute('UPDATE resellers SET credits_total=?, updated_at=? WHERE id=?', [$new_total, time(), $reseller_id]);
    
    reseller_log_credits($reseller_id, 'remove', -$credits, $old_total, $new_total, $description, $admin_id);
    audit('reseller_credits_removed', $reseller['username'] . ' -' . $credits);
}

// Consumir crédito (ao criar usuário)
function reseller_consume_credit(int $reseller_id): bool {
    $reseller = reseller_get($reseller_id);
    $available = (int)$reseller['credits_total'] - (int)$reseller['credits_used'];
    
    if ($available <= 0) {
        return false;
    }
    
    $new_used = (int)$reseller['credits_used'] + 1;
    execute('UPDATE resellers SET credits_used=?, updated_at=? WHERE id=?', [$new_used, time(), $reseller_id]);
    
    reseller_log_credits(
        $reseller_id,
        'consume',
        -1,
        $available,
        $available - 1,
        'Crédito consumido ao criar usuário'
    );
    
    return true;
}

// Liberar crédito (ao excluir usuário)
function reseller_release_credit(int $reseller_id): void {
    $reseller = reseller_get($reseller_id);
    $old_used = (int)$reseller['credits_used'];
    $new_used = max(0, $old_used - 1);
    $before_available = max(0, (int)$reseller['credits_total'] - $old_used);
    $after_available = max(0, (int)$reseller['credits_total'] - $new_used);
    
    execute('UPDATE resellers SET credits_used=?, updated_at=? WHERE id=?', [$new_used, time(), $reseller_id]);
    
    reseller_log_credits(
        $reseller_id,
        'release',
        1,
        $before_available,
        $after_available,
        'Crédito liberado ao excluir usuário'
    );
}

// Registrar log de créditos
function reseller_log_credits(int $reseller_id, string $action, int $credits, int $before, int $after, string $description = '', ?int $admin_id = null): void {
    execute(
        'INSERT INTO reseller_credits_log(reseller_id, action, credits, balance_before, balance_after, description, admin_id, created_at) VALUES(?,?,?,?,?,?,?,?)',
        [$reseller_id, $action, $credits, $before, $after, $description, $admin_id, time()]
    );
}

// Obter créditos disponíveis
function reseller_available_credits(int $reseller_id): int {
    $reseller = reseller_get($reseller_id);
    return max(0, (int)$reseller['credits_total'] - (int)$reseller['credits_used']);
}

// Listar sub-revendas de um master
function reseller_list_children(int $parent_id): array {
    return execute('SELECT * FROM resellers WHERE parent_id=? ORDER BY created_at DESC', [$parent_id])->fetchAll();
}

// Vincular usuário a revendedor
function reseller_link_user(int $reseller_id, int $user_id): void {
    // Verificar se usuário já não está vinculado
    $exists = execute('SELECT id FROM reseller_users WHERE user_id=?', [$user_id])->fetch();
    if ($exists) {
        throw new InvalidArgumentException('Este usuário já está vinculado a outro revendedor.');
    }
    
    execute('INSERT INTO reseller_users(reseller_id, user_id, created_at) VALUES(?,?,?)', [$reseller_id, $user_id, time()]);
}

// Desvincular usuário de revendedor
function reseller_unlink_user(int $user_id): void {
    execute('DELETE FROM reseller_users WHERE user_id=?', [$user_id]);
}

// Obter revendedor de um usuário
function reseller_get_by_user(int $user_id): ?array {
    $link = execute('SELECT reseller_id FROM reseller_users WHERE user_id=?', [$user_id])->fetch();
    if (!$link) {
        return null;
    }
    return reseller_get((int)$link['reseller_id']);
}

// Listar usuários de um revendedor
function reseller_list_users(int $reseller_id): array {
    return execute(
        'SELECT u.*, ru.created_at AS linked_at, COALESCE(s.name, \'N/A\') AS server_name FROM users u 
        JOIN reseller_users ru ON ru.user_id=u.id 
        LEFT JOIN servers s ON s.id=u.server_id
        WHERE ru.reseller_id=? 
        ORDER BY u.last_seen DESC',
        [$reseller_id]
    )->fetchAll();
}

// Verificar se o usuário pertence a um revendedor (ou Master pai) bloqueado
function reseller_is_user_blocked(int $user_id): bool {
    if ($user_id <= 0) return false;
    static $tableReady = null;
    if ($tableReady === null) {
        $tableReady = (bool)execute("SELECT 1 FROM sqlite_master WHERE type='table' AND name='reseller_users'")->fetchColumn();
    }
    if (!$tableReady) return false;
    return (bool)execute(
        'SELECT 1 FROM reseller_users ru
         JOIN resellers r ON r.id = ru.reseller_id
         LEFT JOIN resellers p ON p.id = r.parent_id
         WHERE ru.user_id = ? AND (r.blocked = 1 OR COALESCE(p.blocked, 0) = 1)
         LIMIT 1',
        [$user_id]
    )->fetchColumn();
}

// Estatísticas do revendedor (versão otimizada com cache de 1 minuto)
function reseller_stats(int $reseller_id, bool $use_cache = true): array {
    static $cache = [];
    $cache_key = "stats_{$reseller_id}";
    
    // Verificar cache (válido por 60 segundos)
    if ($use_cache && isset($cache[$cache_key])) {
        $cached_data = $cache[$cache_key];
        if (time() - $cached_data['cached_at'] < 60) {
            return $cached_data['data'];
        }
    }
    
    // Query única otimizada com subconsultas
    $now = time();
    $result = execute(
        'SELECT 
            (SELECT COUNT(*) FROM reseller_users WHERE reseller_id=?) as users_total,
            (SELECT COUNT(*) FROM users u JOIN reseller_users ru ON ru.user_id=u.id WHERE ru.reseller_id=? AND u.blocked=0 AND u.last_seen>=?) as users_active,
            (SELECT COUNT(*) FROM users u JOIN reseller_users ru ON ru.user_id=u.id WHERE ru.reseller_id=? AND u.blocked=0 AND u.last_seen>=?) as users_online,
            (SELECT COUNT(*) FROM users u JOIN reseller_users ru ON ru.user_id=u.id WHERE ru.reseller_id=? AND u.blocked=1) as users_blocked,
            (SELECT COUNT(*) FROM resellers WHERE parent_id=?) as subresellers',
        [$reseller_id, $reseller_id, $now - 300, $reseller_id, $now - 120, $reseller_id, $reseller_id]
    )->fetch();
    
    $stats = [
        'users_total' => (int)$result['users_total'],
        'users_active' => (int)$result['users_active'],
        'users_online' => (int)$result['users_online'],
        'users_blocked' => (int)$result['users_blocked'],
        'subresellers' => (int)$result['subresellers'],
    ];
    
    // Armazenar no cache
    if ($use_cache) {
        $cache[$cache_key] = [
            'data' => $stats,
            'cached_at' => time()
        ];
    }
    
    return $stats;
}

// Estatísticas globais do sistema de revenda (versão otimizada com cache)
function reseller_global_stats(bool $use_cache = true): array {
    static $cache = null;
    static $cached_at = 0;
    
    // Cache válido por 60 segundos
    if ($use_cache && $cache !== null && (time() - $cached_at) < 60) {
        return $cache;
    }
    
    $now = time();
    
    // Query única otimizada com todas as estatísticas
    $result = execute(
        'SELECT 
            (SELECT COUNT(*) FROM resellers WHERE parent_id IS NULL) as total_resellers,
            (SELECT COUNT(*) FROM resellers WHERE parent_id IS NOT NULL) as total_subresellers,
            (SELECT COUNT(*) FROM resellers WHERE blocked=1) as total_blocked_resellers,
            (SELECT COALESCE(SUM(credits_total), 0) FROM resellers) as total_credits_distributed,
            (SELECT COALESCE(SUM(credits_used), 0) FROM resellers) as total_credits_used,
            (SELECT COUNT(*) FROM reseller_users) as total_users_linked,
            (SELECT COUNT(DISTINCT u.id) FROM users u JOIN reseller_users ru ON ru.user_id=u.id WHERE u.blocked=0 AND u.last_seen>=?) as users_active,
            (SELECT COUNT(DISTINCT u.id) FROM users u JOIN reseller_users ru ON ru.user_id=u.id WHERE u.blocked=0 AND u.last_seen>=?) as users_online,
            (SELECT COUNT(DISTINCT u.id) FROM users u JOIN reseller_users ru ON ru.user_id=u.id WHERE u.blocked=1) as users_blocked',
        [$now - 300, $now - 120]
    )->fetch();
    
    $stats = [
        'total_resellers' => (int)$result['total_resellers'],
        'total_subresellers' => (int)$result['total_subresellers'],
        'total_blocked_resellers' => (int)$result['total_blocked_resellers'],
        'total_credits_distributed' => (int)$result['total_credits_distributed'],
        'total_credits_used' => (int)$result['total_credits_used'],
        'total_credits_available' => (int)$result['total_credits_distributed'] - (int)$result['total_credits_used'],
        'total_users_linked' => (int)$result['total_users_linked'],
        'users_active' => (int)$result['users_active'],
        'users_online' => (int)$result['users_online'],
        'users_blocked' => (int)$result['users_blocked'],
    ];
    
    // Armazenar no cache
    if ($use_cache) {
        $cache = $stats;
        $cached_at = time();
    }
    
    return $stats;
}

// Excluir revendedor
function reseller_delete(int $id): void {
    $reseller = reseller_get($id);
    
    // Verificar se tem usuários vinculados
    $users_count = execute('SELECT COUNT(*) FROM reseller_users WHERE reseller_id=?', [$id])->fetchColumn();
    if ($users_count > 0) {
        throw new InvalidArgumentException('Não é possível excluir. Este revendedor possui ' . $users_count . ' usuário(s) vinculado(s).');
    }
    
    // Verificar se tem sub-revendas
    $children_count = execute('SELECT COUNT(*) FROM resellers WHERE parent_id=?', [$id])->fetchColumn();
    if ($children_count > 0) {
        throw new InvalidArgumentException('Não é possível excluir. Este revendedor possui ' . $children_count . ' sub-revenda(s).');
    }
    
    execute('DELETE FROM resellers WHERE id=?', [$id]);
    audit('reseller_deleted', $reseller['username']);
}

// Autenticar revendedor
function reseller_authenticate(string $username, string $password): ?array {
    $reseller = reseller_get_by_username($username);
    
    if (!$reseller || !password_verify($password, $reseller['password_hash'])) {
        return null;
    }
    
    if ($reseller['blocked']) {
        return null;
    }
    if (!empty($reseller['parent_id'])) {
        $parent = execute('SELECT blocked FROM resellers WHERE id=?', [(int)$reseller['parent_id']])->fetch();
        if ($parent && $parent['blocked']) {
            return null;
        }
    }
    
    // Atualizar último login
    execute('UPDATE resellers SET last_login=? WHERE id=?', [time(), $reseller['id']]);
    
    return $reseller;
}

// Verificar se revendedor está autenticado
function reseller_authenticated(): ?array {
    if (empty($_SESSION['reseller_id'])) {
        return null;
    }
    
    try {
        $reseller = reseller_get((int)$_SESSION['reseller_id']);
        
        if ($reseller['blocked']) {
            unset($_SESSION['reseller_id']);
            return null;
        }
        if (!empty($reseller['parent_id'])) {
            $parent = execute('SELECT blocked FROM resellers WHERE id=?', [(int)$reseller['parent_id']])->fetch();
            if ($parent && $parent['blocked']) {
                unset($_SESSION['reseller_id']);
                return null;
            }
        }
        
        // Verificar timestamp de autenticação
        if (time() - ($_SESSION['reseller_last_seen'] ?? 0) > 3600) {
            unset($_SESSION['reseller_id'], $_SESSION['reseller_last_seen']);
            return null;
        }
        
        $_SESSION['reseller_last_seen'] = time();
        return $reseller;
        
    } catch (InvalidArgumentException $e) {
        unset($_SESSION['reseller_id']);
        return null;
    }
}

// Exigir autenticação de revendedor
function reseller_require_auth(): array {
    $reseller = reseller_authenticated();
    if (!$reseller) {
        header('Location: ' . panel_path('/reseller_login.php'));
        exit;
    }
    return $reseller;
}


/**
 * Trocar senha de revendedor (Admin ou próprio revendedor)
 */
function reseller_change_password(int $reseller_id, string $new_password, ?string $current_password = null): void {
    if (strlen($new_password) < 6 || strlen($new_password) > 72) {
        throw new InvalidArgumentException('A nova senha deve ter de 6 a 72 caracteres.');
    }
    
    $reseller = reseller_get($reseller_id);
    
    // Se forneceu senha atual, validar (revendedor trocando própria senha)
    if ($current_password !== null) {
        if (!password_verify($current_password, $reseller['password_hash'])) {
            throw new InvalidArgumentException('Senha atual incorreta.');
        }
    }
    
    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    execute('UPDATE resellers SET password_hash=?, updated_at=? WHERE id=?', [$password_hash, time(), $reseller_id]);
    
    audit('reseller_password_changed', $reseller['username']);
}
