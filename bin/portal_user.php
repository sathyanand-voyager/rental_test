<?php
declare(strict_types=1);
require __DIR__.'/../app/domain.php';
if(PHP_SAPI!=='cli')exit(1);
try{
 $tenant=(int)($argv[1]??0);$customer=(int)($argv[2]??0);$email=strtolower($argv[3]??'');$pass=trim(stream_get_contents(STDIN));
 must($tenant>0&&$customer>0&&filter_var($email,FILTER_VALIDATE_EMAIL)!==false&&strlen($pass)>=14&&strlen($pass)<=72,'Usage: portal_user.php TENANT CUSTOMER EMAIL; password on stdin');
 tx(function()use($tenant,$customer,$email,$pass){
  $t=one('SELECT id FROM tenants WHERE id=? FOR UPDATE',[$tenant]);must($t!==null,'Company not found.');
  $c=one('SELECT id FROM customers WHERE tenant_id=? AND id=?',[$tenant,$customer]);must($c!==null,'Customer mismatch.');
  if(!one('SELECT user_id FROM portal_actor_map WHERE tenant_id=?',[$tenant])){
   query('INSERT INTO users(tenant_id,email,display_name,password_hash,role) VALUES(?,?,?,?,?)',[$tenant,'portal-service-'.$tenant.'@invalid.invalid','Portal service',password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),'portal_service']);
   query('INSERT INTO portal_actor_map(tenant_id,user_id) VALUES(?,?)',[$tenant,(int)db()->lastInsertId()]);
  }
  query('INSERT INTO portal_users(tenant_id,customer_id,email,password_hash) VALUES(?,?,?,?)',[$tenant,$customer,$email,password_hash($pass,PASSWORD_DEFAULT)]);
  query("UPDATE customers SET portal_enabled='yes',version=version+1 WHERE tenant_id=? AND id=?",[$tenant,$customer]);
 });echo "Portal account provisioned.\n";
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
