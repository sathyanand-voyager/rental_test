<?php
declare(strict_types=1);
require __DIR__.'/../app/domain.php';
if(PHP_SAPI!=='cli')exit(1);
$tenant=(int)($argv[1]??0);$id=(int)($argv[2]??0);$u=one("SELECT u.id,u.tenant_id,u.role,t.currency,t.tax_percent FROM users u JOIN tenants t ON t.id=u.tenant_id WHERE u.id=? AND u.tenant_id=? AND u.active=1 AND u.role IN('admin','operations')",[$id,$tenant]);must($u!==null,'Supply tenant and operations user ID.');
echo 'Created '.plus_renewal_sweep($u,date('Y-m-d'))." draft renewal proposals.\n";
