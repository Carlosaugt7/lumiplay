<?php
/**
 * Dashboard - Página de Visão Geral
 */

$stats = dashboard_get_stats();

// CSS customizado para o dashboard
echo '<style>
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.dashboard-card {
    background: linear-gradient(135deg, var(--card-bg-start) 0%, var(--card-bg-end) 100%);
    border: 1px solid var(--card-border);
    border-radius: 12px;
    padding: 1.5rem;
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    transition: all 0.3s ease;
    color: white;
    position: relative;
    overflow: hidden;
}

.dashboard-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
}

.dashboard-card[data-color="blue"] {
    --card-bg-start: #1e3a8a;
    --card-bg-end: #1e40af;
    --card-border: #3b82f6;
}

.dashboard-card[data-color="green"] {
    --card-bg-start: #065f46;
    --card-bg-end: #047857;
    --card-border: #10b981;
}

.dashboard-card[data-color="yellow"] {
    --card-bg-start: #78350f;
    --card-bg-end: #92400e;
    --card-border: #f59e0b;
}

.dashboard-card[data-color="red"] {
    --card-bg-start: #7f1d1d;
    --card-bg-end: #991b1b;
    --card-border: #ef4444;
}

.dashboard-card[data-color="purple"] {
    --card-bg-start: #581c87;
    --card-bg-end: #6b21a8;
    --card-border: #a855f7;
}

.dashboard-card[data-color="teal"] {
    --card-bg-start: #134e4a;
    --card-bg-end: #115e59;
    --card-border: #14b8a6;
}

.card-icon {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    opacity: 0.9;
}

.card-icon svg {
    width: 100%;
    height: 100%;
}

.card-content {
    flex: 1;
}

.card-title {
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    opacity: 0.9;
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.card-value {
    font-size: 2.5rem;
    font-weight: 700;
    line-height: 1;
    margin-bottom: 0.25rem;
}

.card-subtitle {
    font-size: 0.875rem;
    opacity: 0.8;
}

.dashboard-section {
    margin-bottom: 3rem;
}

.dashboard-section-title {
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #6b7280;
    margin-bottom: 1rem;
    font-weight: 600;
}

@media (max-width: 768px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .card-value {
        font-size: 2rem;
    }
}
</style>';

echo '<div class="dashboard-section">
    <h2 class="dashboard-section-title">Estatísticas Principais</h2>
    <div class="dashboard-grid">';

// Card: Total de Aparelhos
echo dashboard_card(
    'Total de Aparelhos',
    (string)$stats['devices']['total'],
    $stats['devices']['online'] . ' online • ' . $stats['devices']['active'] . ' ativos',
    'devices',
    'blue',
    '/?page=users'
);

// Card: Aparelhos de Revenda
$reseller_devices = $stats['devices']['total'] > 0 ? $stats['devices']['total'] : 0;
echo dashboard_card(
    'Aparelhos da Revenda',
    (string)$reseller_devices,
    ($stats['resellers']['total'] > 0 ? $stats['resellers']['total'] . ' revendas' : '1 aparelhos em total'),
    'resellers',
    'teal',
    '/?page=resellers'
);

// Card: Saldo Disponível
$saldo_color = 'yellow';
if ($stats['credits']['available'] <= 0) {
    $saldo_color = 'red';
    $saldo_text = 'Nenhum crédito';
} elseif ($stats['credits']['usage_percent'] >= 90) {
    $saldo_text = 'Quase esgotado';
} elseif ($stats['credits']['usage_percent'] >= 70) {
    $saldo_text = $stats['credits']['used'] . ' de ' . $stats['credits']['total'];
} else {
    $saldo_color = 'green';
    $saldo_text = $stats['credits']['used'] . ' de ' . $stats['credits']['total'];
}

echo dashboard_card(
    'Saldo Disponível',
    $stats['credits']['available'] > 0 ? (string)$stats['credits']['available'] : 'ilimitado',
    $stats['credits']['total'] > 0 ? $saldo_text : '1 crédito = 30 dias de lista',
    'credits',
    $saldo_color
);

// Card: Servidores e DNS
echo dashboard_card(
    'Servidores e DNS',
    (string)$stats['servers']['total'],
    $stats['servers']['active'] . ' endpoints verificados',
    'servers',
    'green',
    '/?page=servers'
);

// Card: Aparelhos Bloqueados
echo dashboard_card(
    'Aparelhos Bloqueados',
    (string)$stats['devices']['blocked'],
    $stats['devices']['blocked'] > 0 ? 'Nenhum dispositivo' : 'Nenhum bloqueio',
    'blocked',
    $stats['devices']['blocked'] > 0 ? 'red' : 'green'
);

echo '</div></div>';

// Segunda seção - Outros dados
echo '<div class="dashboard-section">
    <h2 class="dashboard-section-title">Outros Dados</h2>
    <div class="dashboard-grid">';

// Card: Revendas
if ($stats['resellers']['total'] > 0) {
    echo dashboard_card(
        'Revendas',
        (string)$stats['resellers']['total'],
        $stats['resellers']['masters'] . ' Masters • ' . $stats['resellers']['subs'] . ' Subs',
        'resellers',
        'purple',
        '/?page=resellers'
    );
}

// Card: Ativações M3U
if ($stats['activations']['total'] > 0) {
    echo dashboard_card(
        'Ativações M3U',
        (string)$stats['activations']['total'],
        $stats['activations']['active'] . ' ativas',
        'check',
        'blue',
        '/?page=activations'
    );
}

// Card: Testes Automáticos
if ($stats['trials']['total'] > 0) {
    echo dashboard_card(
        'Testes Automáticos',
        (string)$stats['trials']['total'],
        $stats['trials']['active'] . ' ativos • ' . $stats['trials']['expired'] . ' expirados',
        'check',
        'teal',
        '/?page=trials'
    );
}

echo '</div></div>';

// Resumo rápido
echo '<section class="panel">
    <p class="eyebrow">RESUMO DO SISTEMA</p>
    <h2>Status Geral</h2>
    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">';

echo '<div>
    <p class="muted" style="margin-bottom: 0.25rem;">Total de Usuários</p>
    <p style="font-size: 1.5rem; font-weight: 600;">' . $stats['devices']['total'] . '</p>
</div>';

echo '<div>
    <p class="muted" style="margin-bottom: 0.25rem;">Usuários Online</p>
    <p style="font-size: 1.5rem; font-weight: 600; color: #10b981;">' . $stats['devices']['online'] . '</p>
</div>';

echo '<div>
    <p class="muted" style="margin-bottom: 0.25rem;">Usuários Ativos (5min)</p>
    <p style="font-size: 1.5rem; font-weight: 600; color: #3b82f6;">' . $stats['devices']['active'] . '</p>
</div>';

echo '<div>
    <p class="muted" style="margin-bottom: 0.25rem;">Usuários Offline</p>
    <p style="font-size: 1.5rem; font-weight: 600; color: #6b7280;">' . $stats['devices']['offline'] . '</p>
</div>';

if ($stats['resellers']['total'] > 0) {
    echo '<div>
        <p class="muted" style="margin-bottom: 0.25rem;">Total de Revendas</p>
        <p style="font-size: 1.5rem; font-weight: 600;">' . $stats['resellers']['total'] . '</p>
    </div>';
    
    echo '<div>
        <p class="muted" style="margin-bottom: 0.25rem;">Revendas Ativas</p>
        <p style="font-size: 1.5rem; font-weight: 600; color: #10b981;">' . $stats['resellers']['active'] . '</p>
    </div>';
    
    if ($stats['credits']['total'] > 0) {
        echo '<div>
            <p class="muted" style="margin-bottom: 0.25rem;">Créditos Usados</p>
            <p style="font-size: 1.5rem; font-weight: 600;">' . $stats['credits']['usage_percent'] . '%</p>
        </div>';
    }
}

echo '<div>
    <p class="muted" style="margin-bottom: 0.25rem;">Servidores Ativos</p>
    <p style="font-size: 1.5rem; font-weight: 600; color: #10b981;">' . $stats['servers']['active'] . ' / ' . $stats['servers']['total'] . '</p>
</div>';

echo '</div>
</section>';

// Links rápidos
echo '<section class="panel">
    <p class="eyebrow">ACESSO RÁPIDO</p>
    <h2>Ações Comuns</h2>
    <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1rem;">';

echo '<a href="/?page=users" class="button">Gerenciar Usuários</a>';
echo '<a href="/?page=resellers" class="button">Gerenciar Revendas</a>';
echo '<a href="/?page=servers" class="button">Configurar Servidores</a>';
echo '<a href="/?page=appearance" class="button">Personalizar Aparência</a>';

echo '</div>
</section>';
