<?php
declare(strict_types=1);
require __DIR__.'/../app/api.php';
header('Content-Type: application/json');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
try{
    if(getenv('APP_ALLOW_HTTP')!=='1'&&(empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off')){http_response_code(403);exit('{"error":"HTTPS required."}');}
    $auth=(string)($_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'');
    $raw=(string)file_get_contents('php://input',false,null,0,262145);if(strlen($raw)>262144){http_response_code(413);exit('{"error":"Request too large."}');}
    [$code,$body]=api_handle(strncmp($auth,'Bearer ',7)===0?substr($auth,7):'',(string)$_SERVER['REQUEST_METHOD'],(string)($_GET['r']??''),$raw,(string)($_SERVER['HTTP_IDEMPOTENCY_KEY']??''));
    http_response_code($code);echo json_encode($body,JSON_THROW_ON_ERROR);
}catch(Throwable $e){error_log(get_class($e).' '.$e->getMessage());http_response_code(500);echo '{"error":"The request could not be completed."}';}
