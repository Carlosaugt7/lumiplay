<?php
declare(strict_types=1);

/** Path where this panel was deployed: '' for domain root, '/folder' for subdirectory. */
function panel_base_path(): string {
    $public = panel_public_url();
    if ($public !== '') return rtrim((string)parse_url($public, PHP_URL_PATH), '/');
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $pathInfo = (string)($_SERVER['PATH_INFO'] ?? '');
    if ($pathInfo !== '' && substr($script, -strlen($pathInfo)) === $pathInfo) $script = substr($script, 0, -strlen($pathInfo));
    $directory = str_replace('\\', '/', dirname($script));
    // API requests are one level below the panel root, unlike login.php/index.php.
    if (preg_match('~/(?:api)/(?:[^/]+)\.php$~i', $script)) {
        $directory = str_replace('\\', '/', dirname($directory));
    }
    return $directory === '/' || $directory === '.' ? '' : '/'.trim($directory, '/');
}

/** Explicit public address for hosts/proxies with a different internal script path. */
function panel_public_url(): string {
    $configured = trim((string)(getenv('EPPI_PANEL_URL') ?: getenv('EPPI_CINEMA_PANEL_URL') ?: getenv('LUMIPLAY_PANEL_URL') ?: getenv('NETFLIX_PANEL_URL') ?: getenv('STREAMPLAY_PUBLIC_URL') ?: getenv('MAXPRO_PUBLIC_URL')));
    if ($configured === '' && is_file(ROOT.'/private/deployment.php')) {
        $deployment = require ROOT.'/private/deployment.php';
        $configured = trim((string)($deployment['public_url'] ?? ''));
    }
    $configured = rtrim($configured, '/');
    if ($configured === '') return '';
    $parts = parse_url($configured);
    if (!$parts || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http','https'], true)
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
        || isset($parts['query']) || isset($parts['fragment'])) throw new RuntimeException('URL pública de instalação inválida.');
    return $configured;
}

/** Browser URL that works both at the root of a domain and inside a subdirectory. */
function panel_path(string $path = '/'): string {
    if ($path === '' || $path[0] !== '/') $path = '/'.$path;
    return panel_base_path().$path;
}

/** Full public URL for app configuration and QR codes (including installation folder). */
function brand_asset_url(string $path): string {
    if ($path === '' || $path[0] !== '/') $path = '/'.$path;

    // Optional deployment override for reverse proxies. May include a subdirectory.
    $configured = panel_public_url();
    if ($configured !== '') {
        $parts = parse_url($configured);
        if ($parts && in_array(strtolower((string)($parts['scheme'] ?? '')), ['http','https'], true)
            && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass'])
            && !isset($parts['query']) && !isset($parts['fragment'])) return $configured.$path;
    }

    $host = (string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost');
    if (!preg_match('/^[a-zA-Z0-9.-]+(?::[0-9]{1,5})?$/D', $host)) {
        throw new RuntimeException('Endereço do painel inválido.');
    }
    return (panel_https() ? 'https://' : 'http://').$host.panel_path($path);
}

/**
 * Resolve legacy addresses that were stored with an absolute fixed domain.
 * The relative values in SQLite are kept portable even if the domain changes again.
 * Arbitrary external image URLs remain untouched.
 */
function panel_local_asset_url(string $url): string {
    $url = trim($url);
    if ($url === '') return '';
    $parts = parse_url($url);
    if ($parts === false) return $url;
    $path = (string)($parts['path'] ?? '');
    if (!preg_match('~(?:^|/)(assets|uploads)/([a-zA-Z0-9_.-]+)$~D', $path, $match)) return $url;
    $relative = '/'.$match[1].'/'.$match[2];
    if (!is_file(ROOT.$relative)) return $url;

    $sourceHost = strtolower((string)($parts['host'] ?? ''));
    $currentHost = strtolower(preg_replace('/:[0-9]{1,5}$/', '', (string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')));
    $isLocalUpload = $match[1] === 'uploads' && (bool)preg_match('/^[a-f0-9]{32}\.(?:png|jpe?g|webp)$/D', $match[2]);
    $bundled = $match[1] === 'assets' && in_array($match[2], ['lumi_logo_full.png','lumi_symbol.png','lumi_wordmark.png','lumi-background.png','vortex-logo.png','disney-background.svg','streaming-background.png','flash-logo.png','flash-city.jpg'], true);
    $trustedLocal = $sourceHost === '' || $sourceHost === $currentHost || $isLocalUpload || $bundled;
    if (!$trustedLocal) return $url;

    $query = (string)($parts['query'] ?? '');
    $suffix = preg_match('/^v=[a-zA-Z0-9_.-]{1,120}$/D', $query) ? '?'.$query : '';
    return brand_asset_url($relative.$suffix);
}

/** Normalize only the previous product defaults; preserve custom artwork and contact data. */
function fusion_brand_settings(array $values): array {
    $defaults = [
        'live_enabled' => '1', 'home_notice' => '', 'app_name' => 'Lumi Play', 'theme' => 'Lumi Play',
        'primary_color' => '#f59e0b', 'secondary_color' => '#0e1324',
        'focus_color' => '#fbbf24', 'support_name' => 'Suporte Lumi Play',
        'youtube_api_key' => '', 'youtube_home_query' => 'Lumi Play',
    ];
    $legacy = [
        'app_name' => ['vortex tv', 'vortextv', 'disney+', 'max flash', 'eppi cinema', 'netflix', 'turbo flix', 'turboflix', 'max pro', 'cinepulse', 'maxfusion', 'maxplay', 'maxplay ultra', 'streamplay'],
        'theme' => ['vortex tv', 'vortextv', 'disney+', 'max flash', 'eppi cinema', 'netflix', 'turbo flix', 'turboflix', 'max pro', 'cinepulse', 'maxfusion neon', 'ultra classic'],
        'primary_color' => ['#0878f9', '#ff56cd', '#ff6bdd', '#72c798', '#e50914', '#c624ff', '#0078ff', '#00d8ff', '#17c98d', '#54e5ac', '#55e6ac'],
        'secondary_color' => ['#182233', '#140c29', '#24193e', '#650322', '#080808', '#a66a12', '#08010f', '#8f08db', '#020e1c', '#240609', '#7854ff', '#d9ac52', '#e9bf70'],
        'focus_color' => ['#66dfff', '#0878f9', '#a4e1ba', '#e50914', '#c624ff', '#0078ff', '#00d8ff', '#ffca69', '#e9bf70'],
        'support_name' => ['suporte vortex tv', 'suporte disney+', 'suporte max flash', 'suporte eppi cinema', 'suporte netflix', 'suporte turbo flix', 'suporte cinepulse', 'suporte maxfusion', 'suporte maxplay ultra', 'suporte maxplay'],
    ];
    foreach ($defaults as $key => $default) {
        $current = strtolower(trim((string)($values[$key] ?? '')));
        if ($current === '' || in_array($current, $legacy[$key] ?? [], true)) $values[$key] = $default;
    }
    foreach (['logo' => 'lumi_logo_full.png', 'background' => 'lumi-background.png'] as $key => $asset) {
        $url = (string)($values[$key] ?? '');
        $customEnabled = ($values['custom_'.$key.'_enabled'] ?? '0') === '1';
        $path = (string)parse_url($url, PHP_URL_PATH);
        $bundled = ($key === 'logo'
            ? (bool)preg_match('~(?:^|/)assets/(?:vortex-logo|disney-logo|flash-logo|eppi-logo|lumi_wordmark|lumi_logo_full|netflix-logo|app-logo|cine-logo|maxpro-logo|streamplay-logo)\.(?:png|svg)$~D', $path)
            : (bool)preg_match('~(?:^|/)assets/(?:streaming-background\.png|disney-background\.svg|flash-city\.jpg|eppi-background\.svg|lumi-background\.png|netflix-background\.png|app-background\.png|cine-background\.jpg|streamplay-background\.png)$~D', $path));
        if (!$customEnabled || $url === '' || $bundled) {
            $values[$key] = brand_asset_url('/assets/'.$asset.'?v=lumiplay-20261207');
        } else {
            $values[$key] = panel_local_asset_url($url);
        }
    }
    unset($values['intro_video'], $values['intro_video_horizontal']);
    $values['intro_mode'] = 'native';
    $phone = (string)($values['support_phone'] ?? '');
    if (preg_match('/^[1-9][0-9]{9,14}$/D', $phone)) {
        $values['support_qr'] = brand_asset_url('/api/support_qr.php?v='.hash('crc32b', $phone));
    } elseif (isset($values['support_qr'])) {
        $values['support_qr'] = panel_local_asset_url((string)$values['support_qr']);
    }
    $values['multiserver_enabled'] = '1';
    return $values;
}

function panel_brand_logo(): string {
    return brand_asset_url('/assets/lumi_logo_full.png');
}

/** Detect HTTPS both directly and behind reverse proxies such as Easypanel/Traefik. */
function panel_https(): bool {
    $public = panel_public_url();
    if ($public !== '') return strtolower((string)parse_url($public, PHP_URL_SCHEME)) === 'https';
    $https = strtolower((string)($_SERVER['HTTPS'] ?? ''));
    if (($https !== '' && $https !== 'off' && $https !== '0') || (string)($_SERVER['SERVER_PORT'] ?? '') === '443') return true;
    $proto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    $ssl = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')));
    return $proto === 'https' || $ssl === 'on';
}
