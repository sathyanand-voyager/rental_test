<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
if(PHP_SAPI!=='cli')exit(1);
// Credentials from stdin to avoid leaking passwords via process args.
$mode=$argv[1]??'';
try {
    if($mode==='tenant'){
        $name=$argv[2]??'';$currency=$argv[3]??'BHD';$tax=$argv[4]??'0';
        must($name!==''&&preg_match('/^[A-Z]{3}$/D',$currency)===1&&cents($tax)<=100000,'Usage: provision.php tenant "Company" BHD 0');
        query("INSERT INTO tenants(name,currency,tax_percent) VALUES(?,?,?)",[$name,$currency,money(cents($tax))]);echo 'Tenant ID: '.db()->lastInsertId().PHP_EOL;
    }elseif($mode==='user'){
        $id=(int)($argv[2]??0);$email=strtolower($argv[3]??'');$role=$argv[4]??'';$name=$argv[5]??'';
        must(filter_var($email,FILTER_VALIDATE_EMAIL)!==false&&in_array($role,['admin','operations','finance','credit','sales','workshop','auditor'],true)&&$name!==''&&$id>0,'Usage: provision.php user TENANT EMAIL ROLE "Name" (password via stdin)');
        $password=trim(stream_get_contents(STDIN));must(strlen($password)>=14&&strlen($password)<=72,'Password must contain 14–72 bytes.');query("INSERT INTO users(tenant_id,email,display_name,password_hash,role) VALUES(?,?,?,?,?)",[$id,$email,$name,password_hash($password,PASSWORD_DEFAULT),$role]);echo 'User created.'.PHP_EOL;
    }else throw new DomainException('Use tenant or user mode.');
}catch(Throwable $e){fwrite(STDERR,'Provisioning failed: '.$e->getMessage().PHP_EOL);exit(1);}
