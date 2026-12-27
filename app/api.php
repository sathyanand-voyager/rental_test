<?php
declare(strict_types=1);
require_once __DIR__.'/domain.php';
require_once __DIR__.'/ModuleController.php';
// One REST API for every screen. A key acts as one staff user, limited to the listed screens.
function api_key_create(array $u,string $label,int $userId,string $modules,bool $write): string {
    must($u['role']==='admin','Administrator required.');$label=trim($label);must($label!==''&&strlen($label)<=100,'Enter a name for this key.');
    $user=one('SELECT id,role FROM users WHERE id=? AND tenant_id=? AND active=1',[$userId,$u['tenant_id']]);
    must($user!==null&&$user['role']!=='admin','Choose an active staff user that is not an administrator.');
    $list=array_values(array_filter(array_map('trim',explode(',',$modules))));must(count($list)>0,'List at least one screen, or * for all.');
    foreach($list as $m)if($m!=='*')spec($m);
    $key='a360_'.bin2hex(random_bytes(24));
    query('INSERT INTO api_keys(tenant_id,user_id,label,key_hash,modules,can_write) VALUES(?,?,?,?,?,?)',[$u['tenant_id'],$userId,$label,hash('sha256',$key),implode(',',$list),$write?1:0]);
    audit($u,'api_keys',(int)db()->lastInsertId(),'create');return $key;
}
function api_key_revoke(array $u,int $id): void {
    must($u['role']==='admin','Administrator required.');query('UPDATE api_keys SET active=0 WHERE id=? AND tenant_id=?',[$id,$u['tenant_id']]);audit($u,'api_keys',$id,'revoke');
}
// Returns [HTTP status, body].
function api_handle(string $bearer,string $method,string $path,string $raw,string $once=''): array {
    $k=preg_match('/^a360_[a-f0-9]{48}$/D',$bearer)?one('SELECT * FROM api_keys WHERE key_hash=? AND active=1',[hash('sha256',$bearer)]):null;
    if(!$k)return [401,['error'=>'Missing or invalid API key.']];
    $u=one('SELECT u.id,u.role,u.tenant_id,t.currency,t.tax_percent FROM users u JOIN tenants t ON t.id=u.tenant_id WHERE u.id=? AND u.tenant_id=? AND u.active=1',[$k['user_id'],$k['tenant_id']]);
    if(!$u||$u['role']==='admin')return [401,['error'=>'The user behind this key is not available.']];
    query('UPDATE api_keys SET last_used_at=? WHERE id=?',[date('Y-m-d H:i:s'),$k['id']]);
    $parts=array_values(array_filter(explode('/',trim($path,'/')),'strlen'));$scope=explode(',',$k['modules']);
    try{
        if(!$parts)return [200,['modules'=>array_values(array_filter(array_keys(specs()),function($m)use($u,$scope){return permit($u,$m)&&(in_array('*',$scope,true)||in_array($m,$scope,true));}))]];
        $module=$parts[0];if(!isset(specs()[$module]))return [404,['error'=>'Unknown screen.']];
        if(!(in_array('*',$scope,true)||in_array($module,$scope,true))||!permit($u,$module))return [403,['error'=>'This key may not use this screen.']];
        $id=isset($parts[1])&&ctype_digit($parts[1])?(int)$parts[1]:0;
        if(isset($parts[1])&&!$id)return [404,['error'=>'Unknown address.']];
        if($method==='GET'){
            if(count($parts)>2)return [404,['error'=>'Unknown address.']];
            return [200,$id?module_controller($module)->show($u,$id):module_controller($module)->index($u,max(1,(int)($_GET['p']??1)),(string)($_GET['status']??''))];
        }
        if($method!=='POST')return [405,['error'=>'Use GET or POST.']];
        if(!$k['can_write']||!permit($u,$module,true))return [403,['error'=>'This key is read only for this screen.']];
        $data=$raw===''?[]:json_decode($raw,true);if(!is_array($data))return [400,['error'=>'Send a JSON object.']];
        if($once!==''&&!preg_match('/^[A-Za-z0-9_.:-]{8,100}$/D',$once))return [400,['error'=>'Idempotency-Key must be 8 to 100 safe characters.']];
        $sha=hash('sha256',$path."\n".$raw);
        return tx(function()use($u,$k,$module,$id,$parts,$data,$once,$sha){
            if($once!==''){
                $old=one('SELECT body_sha,response FROM api_requests WHERE key_id=? AND request_key=?',[$k['id'],$once]);
                if($old){if($old['body_sha']!==$sha)return [409,['error'=>'Idempotency-Key was used for a different request.']];return [200,json_decode($old['response'],true)+['duplicate'=>true]];}
            }
            if(count($parts)===4&&$parts[2]==='actions'&&$id){
                // Approvals stay with a person signed in to the screens.
                if(in_array($parts[3],['approve','reject','waive'],true))return [403,['error'=>'Approvals must be done by a signed-in person.']];
                module_controller($module)->transition($u,$id,(int)($data['version']??0),(string)$parts[3]);$out=['id'=>$id,'status'=>row_for($u,$module,$id)['status']];$code=200;
            }elseif(count($parts)<=2){
                $new=module_controller($module)->save($u,$data,$id?:null);$out=['id'=>$new,'version'=>(int)row_for($u,$module,$new)['version']];$code=$id?200:201;
            }else return [404,['error'=>'Unknown address.']];
            if($once!=='')query('INSERT INTO api_requests(tenant_id,key_id,request_key,body_sha,response) VALUES(?,?,?,?,?)',[$u['tenant_id'],$k['id'],$once,$sha,json_encode($out)]);
            return [$code,$out];
        });
    }catch(DomainException $e){return [400,['error'=>$e->getMessage()]];}
}
