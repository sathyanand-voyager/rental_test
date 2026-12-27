<?php
declare(strict_types=1);
require __DIR__.'/../app/domain.php';
if(PHP_SAPI!=='cli')exit(1);
$tenant=(int)($argv[1]??0);$actor=(int)($argv[2]??0);
$u=one("SELECT u.id,u.tenant_id,u.role,t.tax_percent,t.currency FROM users u JOIN tenants t ON t.id=u.tenant_id WHERE u.id=? AND u.tenant_id=? AND u.active=1 AND u.role='admin'",[$actor,$tenant]);
if(!$u){fwrite(STDERR,"Specify tenant ID and authorised admin service user ID.\n");exit(1);}
function enqueue_once(array $u,string $event,int $id,string $key,array $data): void{
  tx(function()use($u,$event,$id,$key,$data){
    $stmt=query("INSERT IGNORE INTO reminder_log(tenant_id,reminder_key) VALUES(?,?)",[$u['tenant_id'],$key]);
    if($stmt->rowCount())event($u,$event,$id,$data);
  });
}
foreach(query("SELECT id,due_on,customer_id FROM invoices WHERE tenant_id=? AND status='posted' AND due_on<=CURRENT_DATE+INTERVAL 3 DAY",[$tenant])->fetchAll() as $r){
  $days=(int)floor((strtotime(date('Y-m-d'))-strtotime($r['due_on']))/86400);
  $kind=$days<0?'before_due':($days===0?'due':'overdue');
  enqueue_once($u,'invoice.reminder',(int)$r['id'],'invoice-'.$r['id'].'-'.$kind.'-'.($days>0?date('Y-m-d'):$r['due_on']),['kind'=>$kind,'customer_id'=>$r['customer_id']]);
}
foreach(query("SELECT id,ends_at FROM contracts WHERE tenant_id=? AND status='active' AND ends_at<=NOW()+INTERVAL 3 DAY",[$tenant])->fetchAll() as $r)
  enqueue_once($u,'contract.expiry',(int)$r['id'],'contract-'.$r['id'].'-'.substr($r['ends_at'],0,10),['ends_at'=>$r['ends_at']]);
echo "Reminder events queued; no SMS/email sent until a delivery adapter is installed.\n";
