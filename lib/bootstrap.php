<?php
declare(strict_types=1);
ini_set('display_errors','0');
date_default_timezone_set('America/Sao_Paulo');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; img-src 'self' https: data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
define('ROOT',dirname(__DIR__));
define('LUMIPLAY_SCHEMA_VERSION','lumiplay-20261207-v1');
define('LUMIPLAY_SEED_ADMIN_USER','admin@lumiplay.com');
define('LUMIPLAY_SEED_ADMIN_HASH','$2y$10$YlKI7cGGlw9pf2jftpXyS.H7edr6ULk95Nm.DIDoYkQv2NV3mvj3e');
require_once __DIR__.'/environment.php';
panel_require_environment();
panel_check_post_size();
set_exception_handler(function(Throwable $e):void {
    error_log('Lumi Play panel: '.get_class($e).' - '.$e->getMessage());
    http_response_code($e instanceof PanelStorageException?503:500);
    if($e instanceof PanelStorageException){header('Content-Type: text/plain; charset=utf-8');echo $e->getMessage();return;}
    if(strpos($_SERVER['SCRIPT_NAME']??'','/api/')!==false){header('Content-Type: application/json');echo json_encode(['success'=>false,'error'=>'Serviço indisponível. Tente novamente.']);}
    else echo 'Não foi possível concluir a operação. Verifique a configuração do painel.';
});
function db():PDO {
 static $pdo;
 if($pdo)return $pdo;
 panel_private_dir();
 $config=is_file(ROOT.'/private/database.php')?require ROOT.'/private/database.php':[];
 $dsn=$config['dsn']??'sqlite:'.ROOT.'/private/maxplay.sqlite';
 if(strpos($dsn,'sqlite:')!==0)throw new RuntimeException('Este painel requer SQLite; habilite pdo_sqlite.');
 $pdo=new PDO($dsn,$config['user']??null,$config['password']??null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'){
  $pdo->exec('PRAGMA busy_timeout=5000');
  $pdo->exec('PRAGMA journal_mode=WAL');
  $pdo->exec('PRAGMA synchronous=NORMAL');
  $pdo->exec('PRAGMA temp_store=MEMORY');
  $pdo->exec('PRAGMA foreign_keys=ON');
 }
 return $pdo;
}
function execute(string $sql,array $params=[]):PDOStatement{$s=db()->prepare($sql);$s->execute($params);return $s;}
function h($s):string{return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function json_response($data,bool $success=true,int $status=200):void{http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($success?['success'=>true,'data'=>$data]:['success'=>false,'error'=>$data],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
require_once __DIR__.'/branding.php';
require_once __DIR__.'/sports.php';
require_once __DIR__.'/connection.php';
require_once __DIR__.'/server_visibility.php';

function panel_ensure_initialized():void {
 static $checked=false;
 if($checked)return;
 $checked=true;
 $pdo=db();
 $hasSettings=(bool)execute("SELECT 1 FROM sqlite_master WHERE type='table' AND name='settings'")->fetchColumn();
 if($hasSettings){
  $ver=execute("SELECT value FROM settings WHERE name='schema_version'")->fetchColumn();
  if($ver===LUMIPLAY_SCHEMA_VERSION){
   if(!is_file(ROOT.'/private/installed.lock'))@file_put_contents(ROOT.'/private/installed.lock',date(DATE_ATOM),LOCK_EX);
   return;
  }
 }
 $schema=@file_get_contents(ROOT.'/schema.sql');
 if($schema!==false)$pdo->exec($schema);
 require_once __DIR__.'/customization.php';
 require_once __DIR__.'/device_alias.php';
 require_once __DIR__.'/remote_activation.php';
 require_once __DIR__.'/trials.php';
 require_once __DIR__.'/manual_users.php';
 require_once __DIR__.'/server_profiles.php';
 require_once __DIR__.'/resellers.php';
 server_visibility_schema();
 device_alias_schema();
 remote_activation_schema();
 trial_schema();
 manual_schema();
 profiles_schema();
 reseller_schema();
 connection_schema();

 $defaults=[
  'app_name'=>'Lumi Play','theme'=>'Lumi Play','multiserver_enabled'=>'1',
  'primary_color'=>'#f59e0b','secondary_color'=>'#0e1324','focus_color'=>'#fbbf24',
  'footer'=>'SEU CONTEÚDO, SUA EXPERIÊNCIA','weather_city'=>'',
  'logo'=>'/assets/lumi_logo_full.png','background'=>'/assets/lumi-background.png',
  'support_name'=>'Suporte Lumi Play','support_whatsapp'=>'','support_telegram'=>'',
  'support_text'=>'','support_link'=>'','support_qr'=>'','youtube_api_key'=>'',
  'youtube_home_query'=>'Lumi Play','refresh_hours'=>'12','maintenance'=>'0',
  'intro_enabled'=>'1','intro_mode'=>'native','live_enabled'=>'1','music_enabled'=>'1'
 ];
 foreach($defaults as $k=>$v){
  execute('INSERT OR IGNORE INTO settings(name,value) VALUES(?,?)',[$k,$v]);
 }
 execute("DELETE FROM settings WHERE name IN ('intro_video','intro_video_horizontal')");
 setting_put('intro_mode','native');

 $adminSeeded=execute("SELECT value FROM settings WHERE name='admin_lumiplay_v1'")->fetchColumn();
 if($adminSeeded!=='1'){
  $firstAdmin=execute('SELECT id FROM admins ORDER BY id ASC LIMIT 1')->fetch();
  if($firstAdmin){
   execute('UPDATE admins SET username=?, password_hash=? WHERE id=?',[LUMIPLAY_SEED_ADMIN_USER,LUMIPLAY_SEED_ADMIN_HASH,(int)$firstAdmin['id']]);
  }else{
   execute('INSERT INTO admins(username,password_hash,created_at) VALUES(?,?,?)',[LUMIPLAY_SEED_ADMIN_USER,LUMIPLAY_SEED_ADMIN_HASH,time()]);
  }
  setting_put('admin_lumiplay_v1','1');
 }

 customization_defaults();
 setting_put('schema_version',LUMIPLAY_SCHEMA_VERSION);
 if(!is_file(ROOT.'/private/installed.lock'))@file_put_contents(ROOT.'/private/installed.lock',date(DATE_ATOM),LOCK_EX);
 if(is_file(ROOT.'/private/install.php'))@unlink(ROOT.'/private/install.php');
}

if(basename($_SERVER['SCRIPT_NAME']??'')!=='check.php'){
 panel_ensure_initialized();
}

if(strpos($_SERVER['SCRIPT_NAME']??'', '/api/')!==false && isset($_SERVER['HTTP_X_APP_CONNECTION']) && !connection_validate((string)$_SERVER['HTTP_X_APP_CONNECTION']))json_response('Token de conexão inválido. Baixe connection.json no painel.',false,403);
function settings():array{
 static $cached=null;
 if($cached!==null)return $cached;
 $result=[];foreach(execute('SELECT name,value FROM settings')->fetchAll() as $r)$result[$r['name']]=$r['value'];
 $cached=sports_config(fusion_brand_settings($result));
 return $cached;
}
function settings_clear_cache():void {
 // Reset static cache via reload when settings change during POST before redirect
}
function audit(string $event,string $subject=''):void{execute('INSERT INTO logs(event,subject,created_at) VALUES(?,?,?)',[$event,mb_substr($subject,0,120),time()]);}
function rate_limit(string $kind,int $max,int $window):void {
 $key=hash('sha256',$kind.'|'.($_SERVER['REMOTE_ADDR']??'local'));$now=time();
 $pdo=db();$pdo->exec('BEGIN IMMEDIATE');$transaction=true;
 try{$row=execute('SELECT hits,expires FROM rate_limits WHERE rate_key=?',[$key])->fetch();if(!$row||$row['expires']<$now){execute('DELETE FROM rate_limits WHERE rate_key=?',[$key]);execute('INSERT INTO rate_limits(rate_key,hits,expires) VALUES(?,1,?)',[$key,$now+$window]);}else{if($row['hits']>=$max){$pdo->exec('COMMIT');$transaction=false;header('Retry-After: '.$window);json_response('Muitas tentativas. Aguarde para tentar novamente.',false,429);}execute('UPDATE rate_limits SET hits=hits+1 WHERE rate_key=?',[$key]);}if(mt_rand(1,20)===1)execute('DELETE FROM rate_limits WHERE expires<?',[$now-86400]);$pdo->exec('COMMIT');$transaction=false;}catch(Throwable $e){if($transaction)$pdo->exec('ROLLBACK');throw $e;}
}
function start_session():void{
 if(session_status()===PHP_SESSION_NONE){
  session_name('lumi_admin_'.substr(hash('sha256',ROOT.'|'.panel_base_path()),0,12));
  $sessionDir=panel_sessions_dir();
  if(@session_save_path($sessionDir)===false||session_save_path()!==$sessionDir)throw new RuntimeException('Não foi possível configurar as sessões locais. Verifique a permissão de private/sessions.');
  ini_set('session.use_strict_mode','1');
  ini_set('session.gc_maxlifetime','7200');
  ini_set('session.gc_probability','1');
  ini_set('session.gc_divisor','50');
  session_set_cookie_params(['httponly'=>true,'secure'=>panel_https(),'samesite'=>'Strict','path'=>panel_path('/')]);
  if(!session_start())throw new RuntimeException('Não foi possível iniciar a sessão. Verifique a permissão de private/sessions.');
 }
 if(!isset($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
}
function csrf_field():string{return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';}
function csrf():void{if(!hash_equals($_SESSION['csrf']??'',(string)($_POST['csrf']??''))){http_response_code(403);exit('Sessão inválida. Recarregue a página.');}}
function admin():void{start_session();if(empty($_SESSION['admin_id'])||time()-($_SESSION['last_seen']??0)>7200){unset($_SESSION['admin_id'],$_SESSION['auth_stamp'],$_SESSION['last_seen']);header('Location: '.panel_path('/login.php'));exit;}$row=execute('SELECT password_hash FROM admins WHERE id=?',[(int)$_SESSION['admin_id']])->fetch();if(!$row||(isset($_SESSION['auth_stamp'])&&!hash_equals($_SESSION['auth_stamp'],hash('sha256',$row['password_hash'])))){unset($_SESSION['admin_id'],$_SESSION['auth_stamp'],$_SESSION['last_seen']);header('Location: '.panel_path('/login.php'));exit;}$_SESSION['auth_stamp']=hash('sha256',$row['password_hash']);$_SESSION['last_seen']=time();}
function post_json():array{if($_SERVER['REQUEST_METHOD']!=='POST')json_response('Método não permitido.',false,405);if((int)($_SERVER['CONTENT_LENGTH']??0)>16384)json_response('Requisição muito grande.',false,413);$data=json_decode(file_get_contents('php://input',false,null,0,16385),true);if(!is_array($data))json_response('JSON inválido.',false,400);return $data;}
function normalize_server(string $url):string{$p=parse_url(trim($url));if(!$p||!in_array(strtolower($p['scheme']??''),['http','https'],true)||empty($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['query'])||isset($p['fragment']))throw new InvalidArgumentException('URL inválida. Use http://dominio:porta ou https://dominio.');$scheme=strtolower($p['scheme']);$port=$p['port']??null;if(($scheme==='http'&&$port===80)||($scheme==='https'&&$port===443))$port=null;return $scheme.'://'.strtolower($p['host']).($port?':'.$port:'').rtrim($p['path']??'','/');}
function device_auth():array{$auth=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';if(!preg_match('/^Bearer ([a-f0-9]{64})$/',$auth,$m))json_response('Autorização necessária.',false,401);$r=execute('SELECT * FROM devices WHERE token_hash=?',[hash('sha256',$m[1])])->fetch();if(!$r||$r['blocked'])json_response('Dispositivo não autorizado.',false,403);return $r;}
function field(string $label,string $name,$value='',string $type='text'):void{echo '<label>'.h($label).'<input type="'.h($type).'" name="'.h($name).'" value="'.h($value).'" '.($type==='password'?'autocomplete="new-password"':'').' maxlength="2000"></label>';}
function page_start(string $title):void {
 require_once ROOT.'/lib/customization.php';
 $nav=['dashboard'=>'Dashboard','users'=>'Usuários','servers'=>'Servidores / DNS','resellers'=>'Revenda','activations'=>'Ativações M3U','trials'=>'Teste automático','appearance'=>'Aparência','sports'=>'Futebol','music'=>'Música','support'=>'Suporte','connection'=>'Conexão do app'];
 echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($title).' · Lumi Play</title><link rel="icon" type="image/png" href="'.h(panel_path('/assets/lumi_symbol.png?v=lumiplay-20261207')).'"><link rel="stylesheet" href="'.h(panel_path('/assets/admin.css?v=lumiplay-20261207')).'"></head><body><aside><a class="brand" href="'.h(panel_path('/')).'"><img src="'.h(panel_brand_logo()).'" alt="Lumi Play"></a><p class="eyebrow">SEU APLICATIVO</p><nav>';
 foreach($nav as $key=>$name)echo '<a class="'.(($_GET['page']??'dashboard')===$key?'active':'').'" href="'.h(panel_path('/?page='.$key)).'">'.nav_icon($key).'<span>'.h($name).'</span>'.'</a>';
 echo '</nav><form action="'.h(panel_path('/logout.php')).'" method="post">'.csrf_field().'<button class="quiet">Sair com segurança</button></form><p class="muted">Lumi Play · Canais, filmes e séries</p></aside><main><header><div><p class="eyebrow">LUMI PLAY / ADMINISTRAÇÃO</p><h1>'.h($title).'</h1></div><a class="button quiet" href="'.h(panel_path('/?page=profile')).'">Minha conta</a></header>';
 if(isset($_SESSION['notice'])){echo '<div class="notice">'.h($_SESSION['notice']).'</div>';unset($_SESSION['notice']);}
}
function page_end():void{echo '<footer>SEU CONTEÚDO, <strong>SUA EXPERIÊNCIA</strong></footer></main><script src="'.h(panel_path('/assets/admin.js?v=lumiplay-20261207')).'" defer></script></body></html>';}
