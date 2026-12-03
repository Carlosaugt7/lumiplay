<?php
/**
 * Dashboard - Estatísticas Gerais do Sistema
 * Visão geral de revendas, usuários, servidores e saldo
 */

/**
 * Obter estatísticas gerais do dashboard
 */
function dashboard_get_stats(): array {
    // Estatísticas de Aparelhos (Usuários)
    $devices_total = (int)execute('SELECT COUNT(*) as count FROM users')->fetch()['count'];
    $devices_active = (int)execute('SELECT COUNT(*) as count FROM users WHERE last_seen >= ?', [time() - 300])->fetch()['count'];
    $devices_online = (int)execute('SELECT COUNT(*) as count FROM users WHERE last_seen >= ?', [time() - 120])->fetch()['count'];
    $devices_blocked = (int)execute('SELECT COUNT(*) as count FROM users WHERE blocked = 1')->fetch()['count'];
    
    // Estatísticas de Revendas
    $resellers_total = (int)execute('SELECT COUNT(*) as count FROM resellers')->fetch()['count'];
    $resellers_masters = (int)execute('SELECT COUNT(*) as count FROM resellers WHERE is_master = 1')->fetch()['count'];
    $resellers_subs = (int)execute('SELECT COUNT(*) as count FROM resellers WHERE is_master = 0')->fetch()['count'];
    $resellers_blocked = (int)execute('SELECT COUNT(*) as count FROM resellers WHERE blocked = 1')->fetch()['count'];
    
    // Saldo Disponível (créditos não utilizados)
    $credits_result = execute('SELECT SUM(credits_total) as total, SUM(credits_used) as used FROM resellers')->fetch();
    $credits_total = (int)($credits_result['total'] ?? 0);
    $credits_used = (int)($credits_result['used'] ?? 0);
    $credits_available = $credits_total - $credits_used;
    
    // Servidores e DNS
    $servers_total = (int)execute('SELECT COUNT(*) as count FROM servers')->fetch()['count'];
    $servers_active = (int)execute('SELECT COUNT(*) as count FROM servers WHERE active = 1')->fetch()['count'];
    $servers_inactive = $servers_total - $servers_active;
    
    // Ativações M3U
    $activations_total = (int)execute('SELECT COUNT(*) as count FROM remote_activations')->fetch()['count'];
    $activations_active = (int)execute('SELECT COUNT(*) as count FROM remote_activations WHERE active = 1')->fetch()['count'];
    
    // Testes Automáticos
    $trials_total = (int)execute('SELECT COUNT(*) as count FROM free_trials')->fetch()['count'];
    $trials_active = (int)execute('SELECT COUNT(*) as count FROM free_trials WHERE expires_at > ?', [time()])->fetch()['count'];
    
    return [
        'devices' => [
            'total' => $devices_total,
            'active' => $devices_active,
            'online' => $devices_online,
            'blocked' => $devices_blocked,
            'offline' => $devices_total - $devices_online,
        ],
        'resellers' => [
            'total' => $resellers_total,
            'masters' => $resellers_masters,
            'subs' => $resellers_subs,
            'blocked' => $resellers_blocked,
            'active' => $resellers_total - $resellers_blocked,
        ],
        'credits' => [
            'total' => $credits_total,
            'used' => $credits_used,
            'available' => $credits_available,
            'usage_percent' => $credits_total > 0 ? round(($credits_used / $credits_total) * 100, 1) : 0,
        ],
        'servers' => [
            'total' => $servers_total,
            'active' => $servers_active,
            'inactive' => $servers_inactive,
        ],
        'activations' => [
            'total' => $activations_total,
            'active' => $activations_active,
            'inactive' => $activations_total - $activations_active,
        ],
        'trials' => [
            'total' => $trials_total,
            'active' => $trials_active,
            'expired' => $trials_total - $trials_active,
        ],
    ];
}

/**
 * Renderizar card do dashboard
 */
function dashboard_card(string $title, string $value, string $subtitle, string $icon, string $color = 'blue', string $link = ''): string {
    $colors = [
        'blue' => ['bg' => '#1e3a8a', 'border' => '#3b82f6', 'icon' => '#60a5fa'],
        'green' => ['bg' => '#065f46', 'border' => '#10b981', 'icon' => '#34d399'],
        'yellow' => ['bg' => '#78350f', 'border' => '#f59e0b', 'icon' => '#fbbf24'],
        'red' => ['bg' => '#7f1d1d', 'border' => '#ef4444', 'icon' => '#f87171'],
        'purple' => ['bg' => '#581c87', 'border' => '#a855f7', 'icon' => '#c084fc'],
        'teal' => ['bg' => '#134e4a', 'border' => '#14b8a6', 'icon' => '#2dd4bf'],
    ];
    
    $c = $colors[$color] ?? $colors['blue'];
    $link_attr = $link ? 'href="'.h($link).'" style="text-decoration:none"' : 'style="cursor:default"';
    
    return '<a '.$link_attr.' class="dashboard-card" data-color="'.$color.'">
        <div class="card-icon">'.dashboard_icon($icon).'</div>
        <div class="card-content">
            <div class="card-title">'.h($title).'</div>
            <div class="card-value">'.h($value).'</div>
            <div class="card-subtitle">'.h($subtitle).'</div>
        </div>
    </a>';
}

/**
 * Ícones SVG para o dashboard
 */
function dashboard_icon(string $name): string {
    $icons = [
        'devices' => '<path d="M2 3h20v14H2V3Zm0 0 10 7 10-7M8 21h8M12 17v4"/>',
        'resellers' => '<path d="M17 21v-4a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v4M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM23 21v-4a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'credits' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'servers' => '<rect x="3" y="3" width="18" height="7" rx="2"/><rect x="3" y="14" width="18" height="7" rx="2"/><path d="M7 6h.01M7 17h.01M12 6h5M12 17h5"/>',
        'blocked' => '<circle cx="12" cy="12" r="10"/><path d="m4.93 4.93 14.14 14.14"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
    ];
    
    $path = $icons[$name] ?? $icons['devices'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$path.'</svg>';
}
