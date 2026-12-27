<?php
declare(strict_types=1);
// Read-only front-desk views. Every query is tenant-scoped and gated by module permission.
function ops_dashboard(array $u): array {
    $t=$u['tenant_id'];$now=date('Y-m-d H:i:s');$today=date('Y-m-d');$next=date('Y-m-d',strtotime($today.' +1 day'));$soon=date('Y-m-d',strtotime($today.' +30 days'));$out=[];
    $add=function(string $title,string $module,string $sql,array $p)use($u,$t,&$out){if(permit($u,$module))$out[]=['title'=>$title,'module'=>$module,'rows'=>query($sql.' LIMIT 100',array_merge([$t],$p))->fetchAll()];};
    $booking='SELECT r.id,c.name customer,v.plate,r.starts_at,r.ends_at FROM reservations r JOIN customers c ON c.tenant_id=r.tenant_id AND c.id=r.customer_id JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE r.tenant_id=?';
    $agreement='SELECT k.id,c.name customer,v.plate,k.ends_at due_back FROM contracts k JOIN customers c ON c.tenant_id=k.tenant_id AND c.id=k.customer_id JOIN vehicles v ON v.tenant_id=k.tenant_id AND v.id=k.vehicle_id WHERE k.tenant_id=?';
    $add('Pickups today','reservations',"$booking AND r.status='confirmed' AND r.starts_at>=? AND r.starts_at<? ORDER BY r.starts_at",[$today,$next]);
    $add('Missed pickups','reservations',"$booking AND r.status='confirmed' AND r.starts_at<? ORDER BY r.starts_at",[$today]);
    $add('Overdue returns','contracts',"$agreement AND k.status='active' AND k.ends_at<? ORDER BY k.ends_at",[$now]);
    $add('Returns due today','contracts',"$agreement AND k.status='active' AND k.ends_at>=? AND k.ends_at<? ORDER BY k.ends_at",[$now,$next]);
    $add('Returned, waiting to close','contracts',"$agreement AND k.status='returned' ORDER BY k.ends_at",[]);
    $add('Vehicles waiting for readiness check','vehicle_readiness',"SELECT r.id,v.plate,r.created_at returned_at FROM vehicle_readiness r JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE r.tenant_id=? AND r.status='pending' ORDER BY r.id",[]);
    $add('Deliveries and collections due','vehicle_movements',"SELECT id,kind,address,scheduled_at FROM vehicle_movements WHERE tenant_id=? AND status IN('scheduled','on_the_way') AND scheduled_at<? ORDER BY scheduled_at",[$next]);
    $add('Registration or insurance expiring in 30 days','vehicles',"SELECT id,plate,registration_expiry,insurance_expiry FROM vehicles WHERE tenant_id=? AND status<>'retired' AND (registration_expiry<=? OR insurance_expiry<=?) ORDER BY id",[$soon,$soon]);
    $add('Customer documents expiring in 30 days','customers',"SELECT id,name,document_expiry FROM customers WHERE tenant_id=? AND status='active' AND document_expiry<=? ORDER BY document_expiry",[$soon]);
    if(permit($u,'invoices')){$rows=[];foreach(query("SELECT * FROM invoices WHERE tenant_id=? AND status='posted' ORDER BY due_on LIMIT 500",[$t])->fetchAll() as $i){$b=invoice_balance($u,$i);if($b>0)$rows[]=['id'=>$i['id'],'due_on'=>$i['due_on'],'balance'=>money($b)];}$out[]=['title'=>'Unpaid invoices','module'=>'invoices','rows'=>$rows];}
    return $out;
}
function ops_search(array $u,string $q): array {
    $q=trim($q);if(strlen($q)<2||strlen($q)>60)return [];$like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';$out=[];
    foreach(['vehicles'=>['plate','vin','make','model'],'customers'=>['name','email','phone'],'parts'=>['sku','name','barcode']] as $m=>$cols){if(!permit($u,$m))continue;
        $where=implode(' OR ',array_map(function($c){return "$c LIKE ? ESCAPE '!'";},$cols));
        $out[$m]=query("SELECT id,".implode(',',$cols).",status FROM $m WHERE tenant_id=? AND ($where) ORDER BY id DESC LIMIT 25",array_merge([$u['tenant_id']],array_fill(0,count($cols),$like)))->fetchAll();}
    if(ctype_digit($q))foreach(['reservations','contracts','invoices'] as $m)if(permit($u,$m))$out[$m]=query("SELECT id,status FROM $m WHERE tenant_id=? AND id=?",[$u['tenant_id'],(int)$q])->fetchAll();
    return array_filter($out);
}
function ops_calendar(array $u,int $days=14): array {
    must(permit($u,'vehicles')&&permit($u,'reservations'),'Permission denied.');$t=$u['tenant_id'];$first=date('Y-m-d');$busy=[];$now=date('Y-m-d H:i:s');
    foreach(["SELECT vehicle_id,starts_at,ends_at,'B' code FROM reservations r WHERE tenant_id=? AND status IN('confirmed','checked_out') AND NOT EXISTS(SELECT 1 FROM contracts k WHERE k.tenant_id=r.tenant_id AND k.reservation_id=r.id AND k.status IN('active','returned','closed','cancelled'))",
             "SELECT vehicle_id,starts_at,ends_at,'R' code FROM contracts WHERE tenant_id=? AND status='active'",
             "SELECT vehicle_id,starts_at,ends_at,'T' code FROM trips WHERE tenant_id=? AND status IN('assigned','in_progress')"] as $sql)
        foreach(query($sql,[$t])->fetchAll() as $b){if($b['code']==='R'&&$b['ends_at']<$now)$b['ends_at']=$now;$busy[$b['vehicle_id']][]=$b;}
    $dates=[];for($i=0;$i<$days;$i++)$dates[]=date('Y-m-d',strtotime("$first +$i day"));$rows=[];
    foreach(query("SELECT id,plate,status FROM vehicles WHERE tenant_id=? AND status<>'retired' ORDER BY plate LIMIT 200",[$t])->fetchAll() as $v){
        $cells=[];foreach($dates as $d){$code=$v['status']==='maintenance'&&$d===$first?'M':'';foreach($busy[$v['id']]??[] as $b)if($b['starts_at']<$d.' 23:59:59'&&$b['ends_at']>$d.' 00:00:00')$code=$b['code'];$cells[]=$code;}
        $rows[]=['plate'=>$v['plate'],'id'=>$v['id'],'cells'=>$cells];}
    return ['dates'=>$dates,'rows'=>$rows];
}
