<?php
declare(strict_types=1);
require __DIR__.'/../app/integrations.php';
header('Content-Type: application/json');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
try{
    must($_SERVER['REQUEST_METHOD']==='POST','POST required.');must(getenv('APP_ALLOW_HTTP')==='1'||!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','HTTPS required.');
    $key=$_GET['connection']??'';must(is_string($key)&&preg_match('/^[a-f0-9]{32}$/D',$key)===1,'Invalid connection.');
    $c=one('SELECT * FROM integration_connections WHERE public_key=?',[$key]);must($c!==null,'Unknown connection.');
    $raw=file_get_contents('php://input',false,null,0,65537);must(is_string($raw),'Invalid body.');
    $handler=($_GET['action']??'')==='fetch'?'integration_fetch':'integration_webhook';
    $r=$handler($c,(string)($_SERVER['HTTP_X_ARTIFY_TIMESTAMP']??''),(string)($_SERVER['HTTP_X_ARTIFY_SIGNATURE']??''),$raw);
    http_response_code($handler==='integration_fetch'||!empty($r['duplicate'])?200:202);echo json_encode($r,JSON_THROW_ON_ERROR);
}catch(Throwable $e){http_response_code(400);echo '{"error":"Webhook rejected"}';}
