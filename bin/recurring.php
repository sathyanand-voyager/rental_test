<?php
declare(strict_types=1);
require __DIR__.'/../app/domain.php';
if(PHP_SAPI!=='cli')exit(1);
$tenant=(int)($argv[1]??0);$actor=(int)($argv[2]??0);
$u=one("SELECT u.id,u.tenant_id,u.role,t.tax_percent,t.currency FROM users u JOIN tenants t ON t.id=u.tenant_id WHERE u.id=? AND u.tenant_id=? AND u.active=1 AND u.role IN('admin','finance')",[$actor,$tenant]);
if(!$u){fwrite(STDERR,"Specify tenant ID and authorised finance service user ID.\n");exit(1);}
$count=0;$failed=0;
foreach(query("SELECT id FROM contracts WHERE tenant_id=? AND status='active' AND kind IN('lease','subscription') AND next_bill_date<=CURRENT_DATE",[$tenant])->fetchAll() as $x){
    try{$count+=generate_recurring($u,(int)$x['id'],date('Y-m-d'));}catch(Throwable $e){$failed++;error_log('Recurring failed contract '.$x['id']);}
}
echo "Generated/reconciled $count draft recurring invoices; errors: $failed. Finance must approve/post.\n";if($failed)exit(1);
