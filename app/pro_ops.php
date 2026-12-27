<?php
declare(strict_types=1);
// Extras, damage approval, broker commission, waitlist, EV/tyre checks, vehicle finder, rental monitor, profitability.
function pro_prepare(array $u,string $m,array $r,array &$f): void {
    if($m==='dropdown_options')must(mb_strlen((string)$f['value'])<=60&&trim((string)$f['value'])!=='','Keep the value between 1 and 60 characters.');
    if($m==='rental_extras')must(cents($r['amount'])>=0,'Price cannot be negative.');
    if($m==='contract_extras'){
        $c=row_for($u,'contracts',(int)$r['contract_id']);must(in_array($c['status'],['draft','active'],true),'Extras can only be added before the car is returned.');
        must((int)$r['quantity']>0&&(int)$r['quantity']<=20,'Quantity must be 1 to 20.');
        $e=row_for($u,'rental_extras',(int)$r['extra_id']);must($e['status']==='active','This extra is not available.');
        $f['basis']=$e['basis'];$f['amount']=$e['amount']; // price is locked on the agreement
    }
    if($m==='damage_items'){
        $c=row_for($u,'contracts',(int)$r['contract_id']);must(!in_array($c['status'],['draft','cancelled'],true),'Damage needs a started agreement.');
        must(cents($r['estimate'])>=0&&cents($r['liability'])>=0,'Amounts cannot be negative.');
        must(cents($r['liability'])<=cents($r['estimate']),'Customer share cannot exceed the estimate.');
    }
    if($m==='tyre_battery_records')must(($r['cost']??null)===null||$r['cost']===''||cents($r['cost'])>=0,'Cost cannot be negative.');
    if($m==='charging_sessions'){
        must(in_array(row_for($u,'vehicles',(int)$r['vehicle_id'])['fuel_type']??'',['Electric','Hybrid'],true),'Set the vehicle fuel type to Electric or Hybrid first.');
        foreach(['battery_from','battery_to'] as $k)must(($r[$k]??null)===null||$r[$k]===''||((int)$r[$k]>=0&&(int)$r[$k]<=100),'Battery % must be 0 to 100.');
        must(cents($r['kwh'])>0&&cents($r['cost'])>=0,'Enter the energy and cost.');
    }
    if($m==='brokers')must(cents($r['commission_percent'])<=100000,'Commission % must be 0 to 100.');
    if($m==='waitlist')must($r['ends_at']>$r['starts_at'],'End must be after start.');
}
function extra_line(array $x,array $c): int {
    $days=$x['basis']==='Per day'?max(1,(int)ceil((strtotime($c['ends_at'])-strtotime($c['starts_at']))/86400)):1;
    return cents($x['amount'])*(int)$x['quantity']*$days;
}
function contract_extra_charges(array $u,array $c): int {
    $t=0;foreach(query("SELECT * FROM contract_extras WHERE tenant_id=? AND contract_id=? AND status='active'",[$u['tenant_id'],$c['id']])->fetchAll() as $x)$t+=extra_line($x,$c);return $t;
}
function pro_add_extras(array $u,int $contract,array $ids): void {
    foreach(array_unique(array_map('intval',$ids)) as $id)if($id>0)save_record($u,'contract_extras',['contract_id'=>$contract,'extra_id'=>$id,'quantity'=>1]);
}
function free_vehicles(array $u,string $start,string $end,int $branch=0,int $group=0): array {
    $out=[];$q="SELECT * FROM vehicles WHERE tenant_id=? AND status NOT IN('maintenance','retired')";$v=[$u['tenant_id']];
    if($branch){$q.=' AND branch_id=?';$v[]=$branch;}if($group){$q.=' AND group_id=?';$v[]=$group;}
    foreach(query($q.' ORDER BY group_id,plate LIMIT 300',$v)->fetchAll() as $car){
        try{vehicle_available($u,['vehicle_id'=>$car['id'],'starts_at'=>$start,'ends_at'=>$end]);vehicle_ready_gate($u,(int)$car['id']);}catch(DomainException $e){continue;}
        $out[]=$car;
    }
    return $out;
}
function find_rows(array $u,string $start,string $end,int $branch,int $group): array {
    must(permit($u,'reservations'),'Permission denied.');must($end>$start,'End must be after start.');$rows=[];
    foreach(free_vehicles($u,$start,$end,$branch,$group) as $car){
        $g=row_for($u,'vehicle_groups',(int)$car['group_id']);$days=max(1,(int)ceil((strtotime($end)-strtotime($start))/86400));
        $rows[]=['id'=>$car['id'],'plate'=>$car['plate'],'vehicle'=>$car['make'].' '.$car['model'],'group'=>$g['name'],'days'=>$days,'standard_day_rate'=>$g['daily_rate']];
    }
    return $rows;
}
function pro_transition(array $u,string $m,array $r,string $a): void {
    $id=(int)$r['id'];
    if($m==='damage_items'){
        if(in_array($a,['approve','waive'],true))must((int)$r['created_by']!==(int)$u['id'],'Maker and approver must differ.');
        if($a==='dispute')must(trim((string)($r['notes']??''))!=='','Record the dispute reason in Notes first.');
        if($a==='bill'){
            $c=row_for($u,'contracts',(int)$r['contract_id'],true);must($c['status']==='closed','Close the agreement before billing approved damage.');
            must(cents($r['liability'])>0,'Nothing to bill.');
            create_invoice($u,array_merge($c,['contract_id'=>$c['id']]),'damage-item-'.$id,'Damage on agreement #'.$c['id'],cents($r['liability']));
        }
    }
    if($m==='waitlist'&&$a==='offer')must(free_vehicles($u,$r['starts_at'],$r['ends_at'],(int)$r['branch_id'],(int)$r['group_id'])!==[],'No vehicle of this group is free for those dates yet.');
    if($m==='commissions'&&$a==='approve')must((int)$r['created_by']!==(int)$u['id'],'Maker and approver must differ.');
    if($m==='contracts'&&$a==='close'&&$r['reservation_id']){
        $b=row_for($u,'reservations',(int)$r['reservation_id']);
        if(!empty($b['broker_id'])){
            $rate=cents(row_for($u,'brokers',(int)$b['broker_id'])['commission_percent']);
            if($rate>0)insert_internal($u,'commissions',['broker_id'=>$b['broker_id'],'contract_id'=>$id,'base_amount'=>$r['rate_total'],'amount'=>money((int)round(cents($r['rate_total'])*$rate/100000))]);
        }
    }
}
function monitor_rows(array $u): array {
    must(permit($u,'contracts'),'Permission denied.');$t=$u['tenant_id'];$soon=date('Y-m-d',time()+30*86400);$out=['Registration, insurance or service due in 30 days'=>[],'Overdue'=>[],'Due in the next 24 hours'=>[],'Deposit short'=>[],'Unpaid invoices'=>[]];
    foreach(query("SELECT k.id,k.ends_at,k.deposit_required,c.name customer,c.phone,v.plate FROM contracts k JOIN customers c ON c.tenant_id=k.tenant_id AND c.id=k.customer_id JOIN vehicles v ON v.tenant_id=k.tenant_id AND v.id=k.vehicle_id WHERE k.tenant_id=? AND k.status='active' ORDER BY k.ends_at",[$t])->fetchAll() as $k){
        $row=['id'=>$k['id'],'customer'=>$k['customer'],'phone'=>$k['phone'],'plate'=>$k['plate'],'due'=>$k['ends_at']];
        if($k['ends_at']<date('Y-m-d H:i:s'))$out['Overdue'][]=$row;elseif($k['ends_at']<date('Y-m-d H:i:s',time()+86400))$out['Due in the next 24 hours'][]=$row;
        $held=0;foreach(query("SELECT amount FROM deposits WHERE tenant_id=? AND contract_id=? AND status='held'",[$t,$k['id']])->fetchAll() as $d)$held+=cents($d['amount']);
        if($held<cents($k['deposit_required']))$out['Deposit short'][]=$row+['short_by'=>money(cents($k['deposit_required'])-$held)];
    }
    foreach(query("SELECT id,plate,registration_expiry,insurance_expiry,service_due_date FROM vehicles WHERE tenant_id=? AND status<>'retired' AND (registration_expiry<=? OR insurance_expiry<=? OR service_due_date<=?) ORDER BY plate",[$t,$soon,$soon,$soon])->fetchAll() as $v)$out['Registration, insurance or service due in 30 days'][]=['id'=>$v['id'],'plate'=>$v['plate'],'registration'=>'Registration '.$v['registration_expiry'],'insurance'=>'Insurance '.$v['insurance_expiry'],'service'=>$v['service_due_date']?'Service '.$v['service_due_date']:''];
    foreach(query("SELECT i.*,c.name customer FROM invoices i JOIN customers c ON c.tenant_id=i.tenant_id AND c.id=i.customer_id WHERE i.tenant_id=? AND i.status='posted' ORDER BY i.due_on",[$t])->fetchAll() as $i)$out['Unpaid invoices'][]=['id'=>$i['id'],'customer'=>$i['customer'],'due'=>$i['due_on'],'balance'=>money(invoice_balance($u,$i))];
    return $out;
}
// Revenue is posted invoices before tax, credited to the agreement's current car.
function profitability_rows(array $u): array {
    must(in_array($u['role'],['admin','finance','auditor'],true),'Permission denied.');$t=$u['tenant_id'];$d=[];
    $add=function($vehicle,string $k,int $v)use(&$d){$d[$vehicle][$k]=($d[$vehicle][$k]??0)+$v;};
    foreach(query("SELECT k.vehicle_id,i.subtotal FROM invoices i JOIN contracts k ON k.tenant_id=i.tenant_id AND k.id=i.contract_id WHERE i.tenant_id=? AND i.status IN('posted','paid')",[$t])->fetchAll() as $x)$add($x['vehicle_id'],'revenue',cents($x['subtotal']));
    $cost=['maintenance'=>"SELECT vehicle_id,actual_cost v FROM work_orders WHERE tenant_id=? AND status='completed'",'fuel'=>"SELECT vehicle_id,total_cost v FROM fuel_logs WHERE tenant_id=? AND status='posted'",'tyre_battery'=>"SELECT vehicle_id,cost v FROM tyre_battery_records WHERE tenant_id=?",'charging'=>"SELECT vehicle_id,cost v FROM charging_sessions WHERE tenant_id=?",'commission'=>"SELECT k.vehicle_id,c.amount v FROM commissions c JOIN contracts k ON k.tenant_id=c.tenant_id AND k.id=c.contract_id WHERE c.tenant_id=?"];
    foreach($cost as $k=>$sql)foreach(query($sql,[$t])->fetchAll() as $x)$add($x['vehicle_id'],$k,cents($x['v']??'0'));
    $rows=[];foreach(query('SELECT id,plate FROM vehicles WHERE tenant_id=? ORDER BY plate',[$t])->fetchAll() as $car){
        $x=$d[$car['id']]??[];$spent=0;$row=['vehicle'=>$car['plate'],'revenue'=>money($x['revenue']??0)];
        foreach(array_keys($cost) as $k){$spent+=$x[$k]??0;$row[$k]=money($x[$k]??0);}
        $net=($x['revenue']??0)-$spent;$row['contribution']=($net<0?'-':'').money(abs($net));$rows[]=$row;
    }
    return $rows;
}
