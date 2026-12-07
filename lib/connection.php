<?php
declare(strict_types=1);

define('LUMIPLAY_DEFAULT_CONNECTION_KEY', 'c98519190a41425e4cdceeceef64ea859105b6769779ae53ddbb84dca05ab0bd');

/** Separate table: connection keys must never be returned in public settings. */
function connection_schema(): void {
 static $ready = false;
 if ($ready) return;
 execute('CREATE TABLE IF NOT EXISTS app_connections(id INTEGER PRIMARY KEY AUTOINCREMENT, key_value TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1, created_at INTEGER NOT NULL)');
 $seed = trim((string)(getenv('LUMIPLAY_CONNECTION_KEY') ?: LUMIPLAY_DEFAULT_CONNECTION_KEY));
 if (preg_match('/^[a-f0-9]{64}$/D', $seed)) {
  $exists = execute('SELECT id FROM app_connections WHERE key_value=? LIMIT 1', [$seed])->fetchColumn();
  if (!$exists) {
   execute('INSERT INTO app_connections(key_value,active,created_at) VALUES(?,1,?)', [$seed, time()]);
  }
 }
 $ready = true;
}
function connection_token(): string {
 connection_schema();
 $row = execute('SELECT key_value FROM app_connections WHERE active=1 ORDER BY id DESC LIMIT 1')->fetch();
 if (!$row) {
  $key = LUMIPLAY_DEFAULT_CONNECTION_KEY;
  execute('INSERT INTO app_connections(key_value,active,created_at) VALUES(?,1,?)', [$key, time()]);
 } else {
  $key = $row['key_value'];
 }
 $base = rtrim(brand_asset_url('/'), '/');
 if (strpos($base, 'https://') !== 0) throw new RuntimeException('Configure HTTPS para gerar a conexão do app.');
 return 'sp1.'.rtrim(strtr(base64_encode(json_encode(['url' => $base, 'key' => $key], JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
}
function connection_validate(string $token): bool {
 if (strlen($token) > 8192 || strpos($token, 'sp1.') !== 0) return false;
 $raw = base64_decode(strtr(substr($token, 4), '-_', '+/'), true);
 $data = $raw === false ? null : json_decode($raw, true);
 if (!is_array($data) || !preg_match('/^[a-f0-9]{64}$/D', (string)($data['key'] ?? ''))) return false;
 $tokenUrl = rtrim((string)($data['url'] ?? ''), '/');
 $currentUrl = rtrim(brand_asset_url('/'), '/');
 $tokenHost = strtolower((string)parse_url($tokenUrl, PHP_URL_HOST));
 $currentHost = strtolower((string)parse_url($currentUrl, PHP_URL_HOST));
 $tokenPath = rtrim((string)parse_url($tokenUrl, PHP_URL_PATH), '/');
 $currentPath = rtrim((string)parse_url($currentUrl, PHP_URL_PATH), '/');
 if ($tokenHost === '' || $tokenHost !== $currentHost || $tokenPath !== $currentPath) return false;
 connection_schema();
 foreach (execute('SELECT key_value FROM app_connections WHERE active=1')->fetchAll() as $row) {
  if (hash_equals($row['key_value'], $data['key'])) return true;
 }
 return false;
}
