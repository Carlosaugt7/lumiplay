<?php
/**
 * Dashboard - Estatísticas Gerais do Sistema (Consultas Agregadas Otimizadas)
 */

function dashboard_get_stats(): array {
    $now = time();

    $u = execute(
        'SELECT 
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN blocked = 0 AND last_seen >= ? THEN 1 ELSE 0 END), 0) AS active,
            COALESCE(SUM(CASE WHEN blocked = 0 AND last_seen >= ? THEN 1 ELSE 0 END), 0) AS online,
            COALESCE(SUM(CASE WHEN blocked = 1 THEN 1 ELSE 0 END), 0) AS blocked
         FROM users',
        [$now - 300, $now - 120]
    )->fetch();

    $r = execute(
        'SELECT 
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN is_master = 1 THEN 1 ELSE 0 END), 0) AS masters,
            COALESCE(SUM(CASE WHEN is_master = 0 THEN 1 ELSE 0 END), 0) AS subs,
            COALESCE(SUM(CASE WHEN blocked = 1 THEN 1 ELSE 0 END), 0) AS blocked,
            COALESCE(SUM(credits_total), 0) AS credits_total,
            COALESCE(SUM(credits_used), 0) AS credits_used
         FROM resellers'
    )->fetch();

    $reseller_devices = (int)execute('SELECT COUNT(*) FROM reseller_users')->fetchColumn();

    $s = execute(
        'SELECT 
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END), 0) AS active
         FROM servers
         WHERE NOT EXISTS(SELECT 1 FROM server_visibility v WHERE v.server_id = servers.id AND (v.internal = 1 OR v.archived = 1))'
    )->fetch();

    $a = execute(
        'SELECT 
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END), 0) AS active
         FROM remote_activations'
    )->fetch();

    $t = execute(
        'SELECT 
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN expires_at > ? THEN 1 ELSE 0 END), 0) AS active
         FROM free_trials',
        [$now]
    )->fetch();

    $devices_total = (int)$u['total'];
    $devices_online = (int)$u['online'];
    $resellers_total = (int)$r['total'];
    $resellers_blocked = (int)$r['blocked'];
    $credits_total = (int)$r['credits_total'];
    $credits_used = (int)$r['credits_used'];
    $credits_available = max(0, $credits_total - $credits_used);
    $servers_total = (int)$s['total'];
    $servers_active = (int)$s['active'];
    $activations_total = (int)$a['total'];
    $activations_active = (int)$a['active'];
    $trials_total = (int)$t['total'];
    $trials_active = (int)$t['active'];

    return [
        'devices' => [
            'total' => $devices_total,
            'active' => (int)$u['active'],
            'online' => $devices_online,
            'blocked' => (int)$u['blocked'],
            'offline' => max(0, $devices_total - $devices_online),
        ],
        'resellers' => [
            'total' => $resellers_total,
            'masters' => (int)$r['masters'],
            'subs' => (int)$r['subs'],
            'blocked' => $resellers_blocked,
            'active' => max(0, $resellers_total - $resellers_blocked),
            'devices' => $reseller_devices,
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
            'inactive' => max(0, $servers_total - $servers_active),
        ],
        'activations' => [
            'total' => $activations_total,
            'active' => $activations_active,
            'inactive' => max(0, $activations_total - $activations_active),
        ],
        'trials' => [
            'total' => $trials_total,
            'active' => $trials_active,
            'expired' => max(0, $trials_total - $trials_active),
        ],
    ];
}

function dashboard_card(string $title, string $value, string $subtitle, string $icon, string $color = 'blue', string $link = ''): string {
    $href = $link !== '' ? 'href="' . h(panel_path($link)) . '"' : 'role="region"';
    $tag = $link !== '' ? 'a' : 'div';

    return '<' . $tag . ' ' . $href . ' class="dashboard-card" data-color="' . h($color) . '">
        <div class="card-icon">' . dashboard_icon($icon) . '</div>
        <div class="card-content">
            <div class="card-title">' . h($title) . '</div>
            <div class="card-value">' . h($value) . '</div>
            <div class="card-subtitle">' . h($subtitle) . '</div>
        </div>
    </' . $tag . '>';
}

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
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $path . '</svg>';
}
