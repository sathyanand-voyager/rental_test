<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/enterprise.php';
require_once __DIR__.'/advanced_domain.php';
require_once __DIR__.'/enterprise_plus.php';
require_once __DIR__.'/enterprise_max.php';
require_once __DIR__.'/rental_flow.php';
require_once __DIR__.'/workflow_links.php';
require_once __DIR__.'/rental_pricing.php';
require_once __DIR__.'/pro_features.php';
require_once __DIR__.'/pro_ops.php';
require_once __DIR__.'/customise.php';
require_once __DIR__.'/counter.php';
require_once __DIR__.'/screens.php';
require_once __DIR__.'/pro_more.php';
require_once __DIR__.'/lookup.php';
require_once __DIR__.'/complete.php';
require_once __DIR__.'/integrations.php';
require_once __DIR__.'/icons.php';
function invoice_balance(array $u,array $i): int {
    $r=one("SELECT COALESCE(SUM(amount),0) total FROM payments WHERE tenant_id=? AND invoice_id=? AND status='posted'",[$u['tenant_id'],$i['id']]);
    return max(0,invoice_total($i)+max_reversed($u,(int)$i['id'])-cents($r['total'])-posted_sum($u,'credit_notes','invoice_id',(int)$i['id'])-posted_sum($u,'deposit_allocations','invoice_id',(int)$i['id'])-posted_sum($u,'advance_allocations','invoice_id',(int)$i['id'])-posted_sum($u,'bad_debts','invoice_id',(int)$i['id']));
}
function credit_exposure(array $u,int $cust): int {
    $total=0;foreach(query("SELECT * FROM invoices WHERE tenant_id=? AND customer_id=? AND status='posted'",[$u['tenant_id'],$cust]) as $i)$total+=invoice_balance($u,$i);
    foreach(query("SELECT * FROM contracts WHERE tenant_id=? AND customer_id=? AND status='active' AND kind='rental' AND NOT EXISTS(SELECT 1 FROM invoices i WHERE i.tenant_id=contracts.tenant_id AND i.contract_id=contracts.id AND i.status IN('posted','paid'))",[$u['tenant_id'],$cust]) as $c)$total+=cents($c['rate_total']);
    return $total;
}
function eligible(array $u,int $customer,int $extra): array {
    $c=row_for($u,'customers',$customer,true);must($c['status']==='active','Customer on hold or inactive.');
    if($c['document_expiry'])must($c['document_expiry']>=date('Y-m-d'),'Customer document expired.');
    if($c['kind']==='corporate')must(credit_exposure($u,$customer)+$extra<=plus_credit_limit($u,$c),'Corporate credit limit exceeded.');
    return $c;
}
function vehicle_available(array $u,array $r,string $exclude='',int $id=0): array {
    $vehicle=row_for($u,'vehicles',(int)$r['vehicle_id'],true);
    must(!in_array($vehicle['status'],['maintenance','retired'],true),'Vehicle unavailable.');
    must($vehicle['registration_expiry']>=substr($r['ends_at'],0,10)&&$vehicle['insurance_expiry']>=substr($r['ends_at'],0,10),'Registration or insurance expired before planned return.');
    foreach(['reservations'=>"'confirmed','checked_out'",'contracts'=>"'active'",'trips'=>"'assigned','in_progress'"] as $m=>$states){
       $q="SELECT id FROM $m WHERE tenant_id=? AND vehicle_id=? AND status IN($states) AND starts_at<? AND ends_at>?";$v=[$u['tenant_id'],$r['vehicle_id'],$r['ends_at'],$r['starts_at']];
       if($m==='reservations')$q.=" AND NOT EXISTS(SELECT 1 FROM contracts k WHERE k.tenant_id=reservations.tenant_id AND k.reservation_id=reservations.id AND k.status IN('returned','closed','cancelled'))";
       if($exclude===$m){$q.=" AND id<>?";$v[]=$id;}
       if($m==='reservations'&&!empty($r['reservation_id'])){$q.=" AND id<>?";$v[]=$r['reservation_id'];}
       must(!one($q." LIMIT 1",$v),'Vehicle has a conflicting booking, agreement or trip.');
    }
    return $vehicle;
}
function pricing(array $u,int $vehicle,int $customer,string $start,string $end,?string $travel=null): array {
    $v=row_for($u,'vehicles',$vehicle);$g=row_for($u,'vehicle_groups',(int)$v['group_id']);
    $rule=one("SELECT * FROM rates WHERE tenant_id=? AND status='active' AND group_id=? AND (branch_id IS NULL OR branch_id=?) AND (customer_id IS NULL OR customer_id=?) AND (vehicle_id IS NULL OR vehicle_id=?) AND (travel_type IS NULL OR travel_type=?) AND valid_from<=? AND valid_to>=? ORDER BY (customer_id IS NOT NULL) DESC,(vehicle_id IS NOT NULL) DESC,(travel_type IS NOT NULL) DESC,(branch_id IS NOT NULL) DESC,priority DESC,id DESC LIMIT 1",[$u['tenant_id'],$v['group_id'],$v['branch_id'],$customer,$vehicle,$travel,substr($start,0,10),substr($end,0,10)]);
    $r=$rule?:$g;$days=max(1,(int)ceil((strtotime($end)-strtotime($start))/86400));must($days<=3660,'Quote period too long.');
    // Dynamic program: cheapest mix of 1-, 7-, and 30-day blocks; no hidden rate assumptions.
    $cost=[0];for($i=1;$i<=$days;$i++){$cost[$i]=$cost[$i-1]+cents($r['daily_rate']);if(cents($r['weekly_rate'])>0)$cost[$i]=min($cost[$i],$cost[max(0,$i-7)]+cents($r['weekly_rate']));if(cents($r['monthly_rate'])>0)$cost[$i]=min($cost[$i],$cost[max(0,$i-30)]+cents($r['monthly_rate']));}
    $yield=yield_adjustment($u,$v,$r,$start,$end,$cost[$days]);
    return ['days'=>$days,'yield_percent'=>$yield['percent'],'rate_total'=>money($yield['cost']),'deposit_required'=>$r['deposit'],'included_km'=>(int)$r['included_km']*$days,'excess_km_rate'=>$r['excess_km_rate'],'rate_id'=>$rule['id']??null];
}
function create_invoice(array $u,array $r,string $key,string $desc,int $amount): int {
    $existing=one("SELECT id FROM invoices WHERE tenant_id=? AND source_key=?",[$u['tenant_id'],$key]);if($existing)return (int)$existing['id'];
    $customer=row_for($u,'customers',(int)$r['customer_id']);$date=date('Y-m-d');
    return insert_internal($u,'invoices',['customer_id'=>$r['customer_id'],'contract_id'=>$r['contract_id']??null,'branch_id'=>$r['branch_id'],'description'=>$desc,'subtotal'=>money($amount),'tax_percent'=>tax_for($u,$r['branch_id']),'issued_on'=>$date,'due_on'=>date('Y-m-d',strtotime($date.' +'.(int)$customer['payment_days'].' days')),'source_key'=>$key]);
}
function stock_balance(array $u,int $part): int {
    $a=one("SELECT COALESCE(SUM(CASE WHEN move_kind IN('receipt','adjust_in') THEN quantity ELSE -quantity END),0) qty FROM stock_moves WHERE tenant_id=? AND part_id=? AND status='posted'",[$u['tenant_id'],$part]);return (int)$a['qty'];
}
function action_target(string $a): string {
    return ['deposit'=>'deposited','clear'=>'cleared','bounce'=>'bounced','open'=>'open','award'=>'awarded','qualify'=>'qualified','quote'=>'quoted','win'=>'won','lose'=>'lost','hold'=>'hold','release'=>'active','retire'=>'retired','send'=>'sent','accept'=>'accepted','reject'=>'rejected','confirm'=>'confirmed','cancel'=>'cancelled','no_show'=>'no_show','checkout'=>'checked_out','activate'=>'active','return'=>'returned','close'=>'closed','complete'=>'completed','approve'=>'approved','refund'=>'refunded','post'=>'posted','void'=>'void','submit'=>'submitted','promise'=>'promised','escalate'=>'escalated','resolve'=>'resolved','review'=>'review','receive'=>'received','start'=>'in_progress','assign'=>'assigned','settle'=>'settled','verify'=>'verified','bill'=>'billed','match'=>'matched','sell'=>'sold','remove'=>'removed','open'=>'open','deactivate'=>'inactive','ready'=>'ready','dispatch'=>'on_the_way','arrive'=>'completed','issue'=>'issued','convert'=>'converted','contact'=>'contacted','book'=>'appointment_booked','done'=>'done','ignore'=>'ignored','waive'=>'waived','dispute'=>'disputed','pay'=>'paid','offer'=>'offered','fulfil'=>'booked'][$a]??'';
}
function return_inspection_charges(array $u,int $contract): int {
    $i=one("SELECT damage_charge,other_charge,extra_km_charge,late_charge,fuel_charge FROM inspections WHERE tenant_id=? AND contract_id=? AND direction='in' AND status='completed' ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$contract]);
    $sum=0;foreach($i?:[] as $v)$sum+=cents($v??'0');return $sum;
}
function apply_action(array $u,string $m,int $id,int $version,string $a): void {
    must(permit($u,$m,true),'Permission denied.');
    tx(function()use($u,$m,$id,$version,$a){
        $r=row_for($u,$m,$id,true);must((int)$r['version']===$version,'Record changed; reload.');
        must(in_array($r['status'],spec($m)['transitions'][$a]??[],true),'Transition not permitted.');
        plus_approval_enforce($u,$m,$r,$a);
        $target=($m==='tickets'&&$a==='assign')?'in_progress':action_target($a);must($target!=='','Unknown transition.');
        if(in_array($a,['approve','reject'],true)&&in_array($m,['credit_reviews','purchase_orders','transfers','work_orders','disposals','extensions','manual_journals','credit_notes','return_branches','vehicle_exchanges','additional_drivers','attendance'],true))must((int)$r['created_by']!==(int)$u['id'],'Maker and approver must differ.');
        if($m==='customers')must(in_array($u['role'],['admin','credit'],true),'Credit administrator approval required.');
        complete_action($u,$m,$r,$a);
        if($m==='reservations'){
            if($a==='confirm'){eligible($u,(int)$r['customer_id'],0);vehicle_available($u,$r,'reservations',$id);if(($r['rental_charge']??null)===null){$priced=[];rental_prepare($u,$m,$r,$priced);patch_internal($u,$m,$id,$priced);}}
            if($a==='checkout'){
                $v=vehicle_available($u,$r,'reservations',$id);$price=pricing($u,(int)$r['vehicle_id'],(int)$r['customer_id'],$r['starts_at'],$r['ends_at']);if(($r['rental_charge']??null)!==null){$price['rate_total']=$r['rental_charge'];$price['deposit_required']=$r['deposit_amount'];}if(($r['km_rate']??null)!==null){$price['included_km']=(int)$r['distance_km'];$price['excess_km_rate']=$r['km_rate'];}eligible($u,(int)$r['customer_id'],cents($price['rate_total']));
                $cid=insert_internal($u,'contracts',['customer_id'=>$r['customer_id'],'vehicle_id'=>$r['vehicle_id'],'branch_id'=>$r['branch_id'],'reservation_id'=>$id,'kind'=>'rental','starts_at'=>$r['starts_at'],'ends_at'=>$r['ends_at'],'rate_total'=>$price['rate_total'],'deposit_required'=>$price['deposit_required'],'included_km'=>$price['included_km'],'excess_km_rate'=>$price['excess_km_rate'],'out_odometer'=>$v['odometer']]);
                if(!empty($r['drop_branch_id']))patch_internal($u,'contracts',$cid,['return_branch_id'=>$r['drop_branch_id']]);
                event($u,'contract.draft_created',$cid,['reservation_id'=>$id]);
            }
        }
        if($m==='workshop_enquiries'&&$a==='convert'){
            $job=insert_internal($u,'work_orders',['vehicle_id'=>$r['vehicle_id'],'kind'=>$r['service_type']==='Periodic'?'preventive':'repair','description'=>$r['complaint'],'estimated_cost'=>'0.000','scheduled_on'=>substr($r['appointment_at']??$r['enquiry_date'],0,10)]);
            patch_internal($u,$m,$id,['work_order_id'=>$job]);
        }
        flow_links($u,$m,$r,$a);
        pro_transition($u,$m,$r,$a);
        if($m==='contracts'){
            if($a==='cancel'&&$r['reservation_id']){row_for($u,'reservations',(int)$r['reservation_id'],true);patch_internal($u,'reservations',(int)$r['reservation_id'],['status'=>'cancelled']);}
            if($a==='activate'){
                max_acceptance_gate($u,$r);
                $v=vehicle_available($u,$r,'contracts',$id);if($r['reservation_id']){$res=row_for($u,'reservations',(int)$r['reservation_id']);must($res['status']==='checked_out'&&$res['vehicle_id']==$r['vehicle_id']&&$res['customer_id']==$r['customer_id']&&$res['starts_at']===$r['starts_at']&&$res['ends_at']===$r['ends_at'],'Agreement differs from reservation.');}must($v['status']==='available','Vehicle must be available at handover.');
                eligible($u,(int)$r['customer_id'],cents($r['rate_total']));
                $insp=one("SELECT * FROM inspections WHERE tenant_id=? AND contract_id=? AND direction='out' AND status='completed' ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$id]);must($insp!==null,'Complete a check-out inspection.');
                must((int)$insp['odometer']>=(int)$v['odometer'],'Odometer cannot decrease.');
                $dep=one("SELECT COALESCE(SUM(amount),0) total FROM deposits WHERE tenant_id=? AND contract_id=? AND status='held'",[$u['tenant_id'],$id]);must(cents($dep['total'])>=cents($r['deposit_required']),'Required deposit not held.');
                if($r['kind']!=='rental'){must($r['next_bill_date']&&$r['period_rate']&&cents($r['period_rate'])>0,'Set recurring billing date and period rate.');must(substr($r['starts_at'],8)==='01 00:00:00'&&substr($r['ends_at'],8)==='01 00:00:00'&&$r['next_bill_date']===substr($r['starts_at'],0,10),'Recurring agreements must begin and end at first-of-month midnight; use approved amendment for changes.');}
                plus_fee_snapshot($u,$r,$v);patch_internal($u,'vehicles',(int)$r['vehicle_id'],['status'=>'on_rent','odometer'=>$insp['odometer']]);patch_internal($u,$m,$id,['out_odometer'=>$insp['odometer']]);
            }
            if($a==='return'){
                if($r['kind']!=='rental'){must($r['ends_at']<=date('Y-m-d H:i:s'),'Use approved early termination before returning recurring contract.');must($r['next_bill_date']>=substr($r['ends_at'],0,10),'Generate all due recurring invoices before return.');}
                $insp=one("SELECT * FROM inspections WHERE tenant_id=? AND contract_id=? AND direction='in' AND status='completed' ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$id]);must($insp!==null,'Complete a check-in inspection.');
                must((int)$insp['odometer']>=(int)$r['out_odometer'],'Odometer cannot decrease.');
                plus_return_fees($u,$r,$insp,date('Y-m-d H:i:s'));patch_internal($u,$m,$id,['in_odometer'=>$insp['odometer']]);patch_internal($u,'vehicles',(int)$r['vehicle_id'],['status'=>'available','odometer'=>$insp['odometer'],'branch_id'=>$r['return_branch_id']??$r['branch_id']]);
            }
            if($a==='close'){
                $extra=max(0,(int)$r['in_odometer']-(int)$r['out_odometer']+(int)($r['replacement_km']??0)-(int)$r['included_km'])*cents($r['excess_km_rate'])+cents($r['extra_charges']??'0')+plus_final_fees($u,$id)+return_inspection_charges($u,$id)+movement_charges($u,$r)+contract_extra_charges($u,$r);
                $base=$r['kind']==='rental'?cents($r['rate_total']):0;
                if($base+$extra>0)create_invoice($u,array_merge($r,['contract_id'=>$id]),'contract-close-'.$id,'Agreement final charges #'.$id,$base+$extra);
            }
        }
        if($m==='extensions'&&$a==='complete'){
            $c=row_for($u,'contracts',(int)$r['contract_id'],true);
            must($c['status']==='active'&&$c['kind']==='rental','Only active rental agreements may be extended.');
            must($r['new_end']>$c['ends_at'],'New end must be later than current end.');
            $period=array_merge($c,['starts_at'=>$c['ends_at'],'ends_at'=>$r['new_end']]);
            vehicle_available($u,$period,'contracts',(int)$c['id']);
            $pr=pricing($u,(int)$c['vehicle_id'],(int)$c['customer_id'],$c['ends_at'],$r['new_end'],one('SELECT travel_type FROM reservations WHERE tenant_id=? AND id=?',[$u['tenant_id'],(int)($c['reservation_id']??0)])['travel_type']??null);
            $booked=$c['reservation_id']?row_for($u,'reservations',(int)$c['reservation_id']):null;
            if($booked&&!empty($booked['rate_type'])){ // keep the agreed price: same average per day as the agreement
                $base=cents($c['rate_total'])-(!empty($booked['drop_branch_id'])?price_adjust($u,$booked,0):0);
                $pr['rate_total']=money((int)round($base*(strtotime($r['new_end'])-strtotime($c['ends_at']))/max(1,strtotime($c['ends_at'])-strtotime($c['starts_at']))));
            }
            eligible($u,(int)$c['customer_id'],cents($pr['rate_total']));
            patch_internal($u,'contracts',(int)$c['id'],['ends_at'=>$r['new_end'],'rate_total'=>money(cents($c['rate_total'])+cents($pr['rate_total'])),'included_km'=>(int)$c['included_km']+(int)$pr['included_km']]);
            event($u,'contract.extended',(int)$c['id'],['extension_id'=>$id]);
        }
        if($m==='deposits'){ $target=$a==='hold'?'held':'refunded';if($a==='refund'){ $c=row_for($u,'contracts',(int)$r['contract_id'],true);must(in_array($c['status'],['closed','cancelled'],true),'Contract must be closed or cancelled before refund.');}}
        if($m==='invoices'&&$a==='post'){row_for($u,'customers',(int)$r['customer_id'],true);must(invoice_total($r)>0,'Invoice total must be positive.');}
        if($m==='payments'&&$a==='post'){
            $i=row_for($u,'invoices',(int)$r['invoice_id'],true);must($i['status']==='posted','Invoice must be posted and unpaid.');must($i['customer_id']==$r['customer_id'],'Customer mismatch.');
            $b=invoice_balance($u,$i);must(cents($r['amount'])<=$b,'Payment exceeds outstanding balance.');
            if(cents($r['amount'])===$b)patch_internal($u,'invoices',(int)$i['id'],['status'=>'paid']);
        }
        if($m==='credit_reviews'&&$a==='approve'){row_for($u,'customers',(int)$r['customer_id'],true);patch_internal($u,'customers',(int)$r['customer_id'],['credit_limit'=>$r['requested_limit'],'payment_days'=>$r['payment_days']]);}
        if($m==='collections'&&$a==='promise')must($r['promise_date']&&$r['promise_amount']&&cents($r['promise_amount'])>0,'Enter promise date and amount.');
        if($m==='disputes'&&$a==='resolve')must(!empty($r['resolution']),'Record dispute resolution.');
        if($m==='transfers'&&$a==='complete'){
            $v=row_for($u,'vehicles',(int)$r['vehicle_id'],true);must($v['branch_id']==$r['from_branch_id']&&$v['status']==='available','Vehicle not available at origin.');
            must(!one("SELECT id FROM reservations WHERE tenant_id=? AND vehicle_id=? AND status='confirmed' AND ends_at>NOW() LIMIT 1",[$u['tenant_id'],$v['id']]),'Vehicle has forward reservations.');
            must((int)$r['odometer']>=(int)$v['odometer'],'Odometer cannot decrease.');
            patch_internal($u,'vehicles',(int)$v['id'],['branch_id'=>$r['to_branch_id'],'odometer'=>$r['odometer']]);
        }
        if($m==='work_orders'){
            if($a==='start'){ $v=row_for($u,'vehicles',(int)$r['vehicle_id'],true);must(in_array($v['status'],['available','maintenance'],true)&&!one("SELECT id FROM work_orders WHERE tenant_id=? AND vehicle_id=? AND status='in_progress'",[$u['tenant_id'],$v['id']]),'Vehicle not available for work.');patch_internal($u,'vehicles',(int)$v['id'],['status'=>'maintenance']);}
            if($a==='complete'){must($r['actual_cost']!==null&&$r['completed_on'],'Enter actual cost and completion date.');$v=row_for($u,'vehicles',(int)$r['vehicle_id'],true);must($v['status']==='maintenance','Vehicle not in maintenance.');patch_internal($u,'vehicles',(int)$v['id'],['status'=>'available','service_due_date'=>$r['next_service_date'],'service_due_km'=>$r['next_service_km']]);if(cents($r['actual_cost'])>cents($r['estimated_cost']))event($u,'work_order.cost_variance',$id);}
        }
        if($m==='stock_moves'&&$a==='post'){row_for($u,'parts',(int)$r['part_id'],true);if(in_array($r['move_kind'],['issue','adjust_out'],true))must(stock_balance($u,(int)$r['part_id'])>=(int)$r['quantity'],'Insufficient stock.');}
        if($m==='purchase_orders'&&$a==='receive'&&$r['part_id']){ $part=row_for($u,'parts',(int)$r['part_id'],true);must($part['branch_id']==$r['branch_id'],'Part branch mismatch.');insert_internal($u,'stock_moves',['part_id'=>$r['part_id'],'move_kind'=>'receipt','quantity'=>$r['quantity'],'reference'=>'PO-'.$id,'job_id'=>null,'move_date'=>date('Y-m-d')],'posted');}
        if($m==='fines'&&$a==='bill'){must($r['customer_id']&&$r['contract_id'],'Allocate fine to a contract and customer.');$c=row_for($u,'contracts',(int)$r['contract_id']);must($c['customer_id']==$r['customer_id']&&$c['vehicle_id']==$r['vehicle_id'],'Fine contract mismatch.');create_invoice($u,array_merge($c,['contract_id'=>$c['id']]),'fine-'.$id,'Traffic fine '.$r['external_ref'],cents($r['amount']));}
        if($m==='trips'){
            if($a==='assign'||$a==='start'){ $v=vehicle_available($u,$r,'trips',$id);$driver=row_for($u,'drivers',(int)$r['driver_id'],true);must($driver['licence_expiry']>=substr($r['ends_at'],0,10)&&$driver['status']==='active','Driver unavailable or licence expired.');must(!one("SELECT id FROM trips WHERE tenant_id=? AND driver_id=? AND id<>? AND status IN('assigned','in_progress') AND starts_at<? AND ends_at>? LIMIT 1",[$u['tenant_id'],$r['driver_id'],$id,$r['ends_at'],$r['starts_at']]),'Driver has conflicting trips.');
            if($a==='start'){must($v['status']==='available','Vehicle not ready.');patch_internal($u,'vehicles',(int)$v['id'],['status'=>'on_rent']);}}
            if($a==='complete'){row_for($u,'vehicles',(int)$r['vehicle_id'],true);patch_internal($u,'vehicles',(int)$r['vehicle_id'],['status'=>'available']);if(cents($r['quoted_amount'])>0)create_invoice($u,$r,'trip-'.$id,'Chauffeur trip #'.$id,cents($r['quoted_amount']));}
        }
        if($m==='bank_lines'&&$a==='match'){must(!empty($r['payment_id']),'Select receipt.');$pay=row_for($u,'payments',(int)$r['payment_id'],true);must($pay['status']==='posted'&&$pay['method']!=='cash'&&cents($pay['amount'])===cents($r['amount']),'Receipt amount mismatch.');must(!one("SELECT id FROM bank_lines WHERE tenant_id=? AND payment_id=? AND status='matched' LIMIT 1",[$u['tenant_id'],$pay['id']]),'Receipt already matched.');}
        if($m==='claims'&&$a==='settle')must($r['settled_amount']!==null&&cents($r['settled_amount'])<=cents($r['claim_amount']),'Invalid settled amount.');
        if($m==='disposals'&&$a==='sell'){must($r['sale_date']&&$r['sale_value']!==null,'Enter sale details.');$v=row_for($u,'vehicles',(int)$r['vehicle_id'],true);must($v['status']==='available','Vehicle must be free.');must(!one("SELECT id FROM reservations WHERE tenant_id=? AND vehicle_id=? AND status='confirmed' AND ends_at>NOW()",[$u['tenant_id'],$v['id']]),'Vehicle has reservations.');patch_internal($u,'vehicles',(int)$v['id'],['status'=>'retired']);}
        enterprise_action($u,$m,$r,$a,$target);
        advanced_action($u,$m,$r,$a);
        plus_action($u,$m,$r,$a);
        plus_asset_and_approval_action($u,$m,$r,$a);
        max_action($u,$m,$r,$a);
        patch_internal($u,$m,$id,['status'=>$target]);audit($u,$m,$id,$a,['from'=>$r['status'],'to'=>$target]);event($u,$m.'.'.$a,$id);
    });
}
