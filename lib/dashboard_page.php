<?php
/**
 * Dashboard Administrativo - Visão Geral Lumi Play
 */

$stats = dashboard_get_stats();

echo '<div class="dashboard-section">
    <h2 class="dashboard-section-title">Estatísticas Principais</h2>
    <div class="dashboard-grid">';

// Card: Total de Aparelhos / Usuários
echo dashboard_card(
    'Total de Usuários',
    (string)$stats['devices']['total'],
    $stats['devices']['online'] . ' online • ' . $stats['devices']['active'] . ' ativos (5 min)',
    'devices',
    'blue',
    '/?page=users'
);

// Card: Clientes de Revenda
echo dashboard_card(
    'Usuários da Revenda',
    (string)$stats['resellers']['devices'],
    $stats['resellers']['total'] > 0
        ? $stats['resellers']['total'] . ' revenda(s) cadastrada(s)'
        : 'Nenhuma revenda cadastrada',
    'resellers',
    'teal',
    '/?page=resellers'
);

// Card: Créditos do Administrador (SEMPRE Ilimitado exclusivamente no Painel Admin)
echo dashboard_card(
    'Créditos do Admin',
    'Ilimitado',
    $stats['credits']['total'] > 0
        ? 'Revendas: ' . $stats['credits']['available'] . ' disp. de ' . $stats['credits']['total']
        : 'Acesso administrativo sem limite de créditos',
    'credits',
    'gold'
);

// Card: Servidores e DNS
echo dashboard_card(
    'Servidores e DNS',
    (string)$stats['servers']['total'],
    $stats['servers']['active'] . ' servidor(es) ativo(s)',
    'servers',
    'green',
    '/?page=servers'
);

// Card: Usuários Bloqueados
echo dashboard_card(
    'Usuários Bloqueados',
    (string)$stats['devices']['blocked'],
    $stats['devices']['blocked'] > 0
        ? $stats['devices']['blocked'] . ' conta(s) bloqueada(s)'
        : 'Nenhum bloqueio ativo',
    'blocked',
    $stats['devices']['blocked'] > 0 ? 'red' : 'green',
    '/?page=users'
);

echo '</div></div>';

if ($stats['resellers']['total'] > 0 || $stats['activations']['total'] > 0 || $stats['trials']['total'] > 0) {
    echo '<div class="dashboard-section">
        <h2 class="dashboard-section-title">Revendas, Ativações e Testes</h2>
        <div class="dashboard-grid">';

    if ($stats['resellers']['total'] > 0) {
        echo dashboard_card(
            'Revendas',
            (string)$stats['resellers']['total'],
            $stats['resellers']['masters'] . ' Master • ' . $stats['resellers']['subs'] . ' Sub-revendas',
            'resellers',
            'purple',
            '/?page=resellers'
        );
    }

    if ($stats['activations']['total'] > 0) {
        echo dashboard_card(
            'Ativações M3U',
            (string)$stats['activations']['total'],
            $stats['activations']['active'] . ' ativa(s)',
            'check',
            'blue',
            '/?page=activations'
        );
    }

    if ($stats['trials']['total'] > 0) {
        echo dashboard_card(
            'Testes Automáticos',
            (string)$stats['trials']['total'],
            $stats['trials']['active'] . ' ativo(s) • ' . $stats['trials']['expired'] . ' expirado(s)',
            'check',
            'teal',
            '/?page=trials'
        );
    }

    echo '</div></div>';
}

echo '<section class="panel">
    <p class="eyebrow">RESUMO DO SISTEMA</p>
    <h2>Status Geral</h2>
    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
        <div>
            <p class="muted" style="margin-bottom: 0.25rem;">Total de Usuários</p>
            <p style="font-size: 1.5rem; font-weight: 600;">' . $stats['devices']['total'] . '</p>
        </div>
        <div>
            <p class="muted" style="margin-bottom: 0.25rem;">Usuários Online (2 min)</p>
            <p style="font-size: 1.5rem; font-weight: 600; color: #10b981;">' . $stats['devices']['online'] . '</p>
        </div>
        <div>
            <p class="muted" style="margin-bottom: 0.25rem;">Usuários Ativos (5 min)</p>
            <p style="font-size: 1.5rem; font-weight: 600; color: #3b82f6;">' . $stats['devices']['active'] . '</p>
        </div>
        <div>
            <p class="muted" style="margin-bottom: 0.25rem;">Usuários Offline</p>
            <p style="font-size: 1.5rem; font-weight: 600; color: #9ca3af;">' . $stats['devices']['offline'] . '</p>
        </div>';

if ($stats['resellers']['total'] > 0) {
    echo '<div>
            <p class="muted" style="margin-bottom: 0.25rem;">Revendas Ativas</p>
            <p style="font-size: 1.5rem; font-weight: 600; color: #10b981;">' . $stats['resellers']['active'] . ' / ' . $stats['resellers']['total'] . '</p>
        </div>
        <div>
            <p class="muted" style="margin-bottom: 0.25rem;">Créditos Distribuídos</p>
            <p style="font-size: 1.5rem; font-weight: 600;">' . $stats['credits']['used'] . ' / ' . $stats['credits']['total'] . ' (' . $stats['credits']['usage_percent'] . '%)</p>
        </div>';
}

echo '  <div>
            <p class="muted" style="margin-bottom: 0.25rem;">Servidores Ativos</p>
            <p style="font-size: 1.5rem; font-weight: 600; color: #10b981;">' . $stats['servers']['active'] . ' / ' . $stats['servers']['total'] . '</p>
        </div>
    </div>
</section>';

echo '<section class="panel">
    <p class="eyebrow">ACESSO RÁPIDO</p>
    <h2>Ações Comuns</h2>
    <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1rem;">
        <a href="' . h(panel_path('/?page=users')) . '" class="button">Gerenciar Usuários</a>
        <a href="' . h(panel_path('/?page=resellers')) . '" class="button">Gerenciar Revendas</a>
        <a href="' . h(panel_path('/?page=servers')) . '" class="button">Configurar Servidores</a>
        <a href="' . h(panel_path('/?page=appearance')) . '" class="button">Personalizar Aparência</a>
    </div>
</section>';
