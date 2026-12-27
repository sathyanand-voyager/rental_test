<?php
declare(strict_types=1);
require __DIR__.'/../app/integrations.php';
if(PHP_SAPI!=='cli')exit(1);
$tenant=(int)($argv[1]??0);must($tenant>0,'Specify tenant ID.');
$r=integration_route_dispatch($tenant);echo "Queued $r routed events.\n";
$n=0;while($n<25&&integration_worker_once($tenant,'integration_transport'))$n++;
echo "Processed $n queued integration requests. Acknowledgment is not a financial posting.\n";
