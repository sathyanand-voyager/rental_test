<?php
declare(strict_types=1);
// One-screen Handover, Return and Deposit settlement, matching the captured Artify360 sequence.
// Each runs the existing record actions inside one transaction, so a failed check changes nothing.
function booking_label(array $u,array $r): string {
    $map=['draft'=>'Booked','confirmed'=>'Confirmed','cancelled'=>'Cancelled','no_show'=>'No show'];
    if(isset($map[$r['status']]))return $map[$r['status']];
    $c=one('SELECT status FROM contracts WHERE tenant_id=? AND reservation_id=? ORDER BY id DESC LIMIT 1',[$u['tenant_id'],$r['id']]);
    return ['draft'=>'Confirmed','active'=>'Active','returned'=>'Completed','closed'=>'Completed','cancelled'=>'Cancelled'][$c['status']??'draft']??'Active';
}
function flow_step(array $u,string $m,int $id,string $action): void {$r=row_for($u,$m,$id);apply_action($u,$m,$id,(int)$r['version'],$action);}
function handover_list(array $u): array {
    return query("SELECT r.id,c.name customer,v.plate,r.starts_at,r.ends_at FROM reservations r JOIN customers c ON c.tenant_id=r.tenant_id AND c.id=r.customer_id JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE r.tenant_id=? AND (r.status='confirmed' OR (r.status='checked_out' AND EXISTS(SELECT 1 FROM contracts k WHERE k.tenant_id=r.tenant_id AND k.reservation_id=r.id AND k.status='draft'))) ORDER BY r.starts_at LIMIT 100",[$u['tenant_id']])->fetchAll();
}
function return_list(array $u): array {
    return query("SELECT k.id,c.name customer,v.plate,k.ends_at,k.out_odometer FROM contracts k JOIN customers c ON c.tenant_id=k.tenant_id AND c.id=k.customer_id JOIN vehicles v ON v.tenant_id=k.tenant_id AND v.id=k.vehicle_id WHERE k.tenant_id=? AND k.status='active' AND k.kind='rental' ORDER BY k.ends_at LIMIT 100",[$u['tenant_id']])->fetchAll();
}
function settlement_list(array $u): array {
    return query("SELECT d.id,c.name customer,d.contract_id agreement,d.amount deposit FROM deposits d JOIN contracts k ON k.tenant_id=d.tenant_id AND k.id=d.contract_id JOIN customers c ON c.tenant_id=d.tenant_id AND c.id=d.customer_id WHERE d.tenant_id=? AND d.status='held' AND k.status IN('closed','cancelled') ORDER BY d.id LIMIT 100",[$u['tenant_id']])->fetchAll();
}
function flow_handover(array $u,int $reservation,array $data): int {
    must(permit($u,'contracts',true)&&permit($u,'inspections',true),'Permission denied.');
    return tx(function()use($u,$reservation,$data){
        $r=row_for($u,'reservations',$reservation,true);
        if($r['status']==='confirmed')flow_step($u,'reservations',$reservation,'checkout');
        $c=one("SELECT * FROM contracts WHERE tenant_id=? AND reservation_id=? AND status='draft'",[$u['tenant_id'],$reservation]);must($c!==null,'This booking is not waiting for handover.');$cid=(int)$c['id'];
        $i=save_record($u,'inspections',['contract_id'=>$cid,'direction'=>'out','damage_charge'=>null,'other_charge'=>null,'extra_km_charge'=>null,'late_charge'=>null,'fuel_charge'=>null]+$data);flow_step($u,'inspections',$i,'complete');
        if(($data['deposit_collected']??'')!==''&&cents($data['deposit_collected'])>0){
            $d=save_record($u,'deposits',['customer_id'=>$c['customer_id'],'contract_id'=>$cid,'amount'=>$data['deposit_collected'],'method'=>$data['method']??'','reference'=>($data['reference']??'')!==''?$data['reference']:'Handover '.$cid,'received_on'=>date('Y-m-d')]);flow_step($u,'deposits',$d,'hold');
        }
        flow_step($u,'contracts',$cid,'activate');return $cid;
    });
}
function flow_return(array $u,int $contract,array $data): void {
    must(permit($u,'contracts',true)&&permit($u,'inspections',true),'Permission denied.');
    tx(function()use($u,$contract,$data){
        $c=row_for($u,'contracts',$contract,true);must($c['status']==='active'&&$c['kind']==='rental','This agreement is not out on rent.');
        $i=save_record($u,'inspections',['contract_id'=>$contract,'direction'=>'in']+$data);flow_step($u,'inspections',$i,'complete');
        flow_step($u,'contracts',$contract,'return');flow_step($u,'contracts',$contract,'close');
    });
}
// Posts the agreement's invoices, uses the deposit against them and records the rest as refunded.
function flow_settle(array $u,int $deposit,string $date): array {
    must(permit($u,'deposits',true)&&permit($u,'invoices',true)&&permit($u,'deposit_allocations',true),'Permission denied.');
    return tx(function()use($u,$deposit,$date){
        $d=row_for($u,'deposits',$deposit,true);must($d['status']==='held','Deposit is not being held.');
        $left=deposit_remaining($u,$deposit);$due=0;
        foreach(query("SELECT id FROM invoices WHERE tenant_id=? AND contract_id=? AND status<>'void' ORDER BY id",[$u['tenant_id'],$d['contract_id']])->fetchAll() as $x){
            $id=(int)$x['id'];if(row_for($u,'invoices',$id)['status']==='draft')flow_step($u,'invoices',$id,'post');
            $use=min($left,invoice_balance($u,row_for($u,'invoices',$id)));
            if($use>0){$a=save_record($u,'deposit_allocations',['deposit_id'=>$deposit,'invoice_id'=>$id,'amount'=>money($use),'allocated_on'=>$date]);flow_step($u,'deposit_allocations',$a,'post');$left-=$use;}
            $due+=invoice_balance($u,row_for($u,'invoices',$id));
        }
        if($left>0)flow_step($u,'deposits',$deposit,'refund');
        return ['refund'=>money($left),'balance_due'=>money($due)];
    });
}
function collect_list(array $u): array {
    $out=[];foreach(query("SELECT i.id,c.name customer,i.description,i.due_on FROM invoices i JOIN customers c ON c.tenant_id=i.tenant_id AND c.id=i.customer_id WHERE i.tenant_id=? AND i.status='posted' ORDER BY i.due_on,i.id LIMIT 200",[$u['tenant_id']])->fetchAll() as $x){
        $b=invoice_balance($u,row_for($u,'invoices',(int)$x['id']));if($b>0)$out[]=['id'=>$x['id'],'customer'=>$x['customer'],'invoice'=>$x['description'],'balance'=>money($b),'due_on'=>$x['due_on']];
    }
    return $out;
}
function flow_collect(array $u,int $invoice,array $data): void {
    must(permit($u,'payments',true),'Permission denied.');
    tx(function()use($u,$invoice,$data){
        $i=row_for($u,'invoices',$invoice,true);
        $p=save_record($u,'payments',['customer_id'=>$i['customer_id'],'invoice_id'=>$invoice,'amount'=>$data['amount']??'','method'=>$data['method']??'','reference'=>($data['reference']??'')!==''?$data['reference']:'Counter '.$invoice,'received_on'=>date('Y-m-d')]);flow_step($u,'payments',$p,'post');
    });
}
