<?php
declare(strict_types=1);
require __DIR__.'/../app/domain.php';
if(PHP_SAPI!=='cli')exit(1);
$tenant=(int)($argv[1]??0);must($tenant>0,'Specify tenant ID.');
$count=0;foreach(query("SELECT id FROM outbox WHERE tenant_id=? AND status='pending' ORDER BY id LIMIT 500",[$tenant])->fetchAll() as $row){
 tx(function()use($tenant,$row,&$count){
  $e=one('SELECT * FROM outbox WHERE tenant_id=? AND id=? FOR UPDATE',[$tenant,$row['id']]);if(!$e||$e['status']!=='pending')return;
  query('INSERT IGNORE INTO notifications(tenant_id,outbox_id,event_type,aggregate_id) VALUES(?,?,?,?)',[$tenant,$e['id'],$e['event_type'],$e['aggregate_id']]);
  query("UPDATE outbox SET status='local_delivered' WHERE tenant_id=? AND id=?",[$tenant,$e['id']]);$count++;
 });
} echo "$count local notices created; no external delivery performed.\n";
