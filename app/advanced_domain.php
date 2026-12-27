<?php
declare(strict_types=1);
// Loaded by domain.php. All modifications are inside the existing tenant transaction.
function lease_calculation(array $r): array {
    $cost=cents($r['vehicle_cost']);$res=cents($r['residual_value']);$months=(int)$r['months'];
    must($cost>0&&$res<=$cost&&$months>=1&&$months<=84,'Invalid acquisition/residual value or term.');
    must(cents($r['annual_rate'])<=50000&&cents($r['markup_percent'])<=100000,'Rate or markup exceeds configured limits.');
    // Transparent straight-line operating lease estimate; not an APR/amortization schedule.
    $depreciation=($cost-$res)/$months;$finance=(($cost+$res)/2)*(cents($r['annual_rate'])/100000)/12;
    $monthly=(int)round(($depreciation+$finance+cents($r['monthly_service']))*(1+cents($r['markup_percent'])/100000));
    must($monthly>0&&$monthly*$months<=999999999999,'Invalid lease quotation.');
    return ['monthly_quote'=>money($monthly),'total_quote'=>money($monthly*$months)];
}
function advanced_prepare(array $u,string $m,array $r,array &$fields,?int $id): void {
    if($m==='vehicle_acquisitions'){
      unset($fields['vehicle_id'],$fields['asset_id']);must(cents($r['purchase_cost'])>0&&cents($r['residual'])<=cents($r['purchase_cost'])&&(int)$r['useful_months']>0,'Invalid acquisition cost or depreciation basis.');
      must($r['registration_expiry']>=$r['purchase_date']&&$r['insurance_expiry']>=$r['purchase_date'],'Vehicle registration or insurance expired at acquisition.');
    }
    if($m==='service_calls')unset($fields['work_order_id']);
    if($m==='lease_offers'){
      foreach(['monthly_quote','total_quote','contract_id'] as $k)unset($fields[$k]);
      must(substr($r['starts_on'],8,2)==='01'&&$r['starts_on']>=date('Y-m-d'),'Start must be the first of a future billing month.');
      must($r['valid_until']>=date('Y-m-d')&&$r['valid_until']<=$r['starts_on'],'Quote expiry must be today through start date.');
      $v=row_for($u,'vehicles',(int)$r['vehicle_id']);must((int)$v['branch_id']===(int)$r['branch_id'],'Vehicle belongs to another branch.');
      $fields=array_merge($fields,lease_calculation($r));
    }
    if($m==='yield_policies'){
      must((int)$r['low_threshold']<(int)$r['high_threshold']&&(int)$r['high_threshold']<=100,'Invalid occupancy thresholds.');
      must(cents($r['discount_percent'])<=50000&&cents($r['uplift_percent'])<=100000,'Discount capped at 50%; uplift capped at 100%.');
    }
    if($m==='lease_amendments'){
      must(substr($r['effective_on'],8,2)==='01'&&substr($r['new_ends_on'],8,2)==='01','Use first day of month.');
      must(cents($r['new_period_rate'])>0,'Monthly rate must be positive.');
    }
    if($m==='loyalty_entries'){
      must((int)$r['points']>0,'Points must be positive.');
      must(($r['kind']==='earn'&&!empty($r['invoice_id']))||($r['kind']==='redeem'&&empty($r['invoice_id'])),'An earn record needs a paid invoice; redemption must not reference an invoice.');
    }
}
function fleet_candidates(array $u,int $branch,int $group,string $start,string $end): array {
    row_for($u,'branches',$branch);row_for($u,'vehicle_groups',$group);
    must($start<$end,'Return must follow pickup.');
    $t=$u['tenant_id'];
    return query("SELECT v.id,v.plate,v.make,v.model,v.odometer,v.service_due_date FROM vehicles v WHERE v.tenant_id=? AND v.branch_id=? AND v.group_id=? AND v.status NOT IN('maintenance','retired') AND v.registration_expiry>=? AND v.insurance_expiry>=? AND (v.service_due_date IS NULL OR v.service_due_date>=?) AND (v.service_due_km IS NULL OR v.service_due_km>v.odometer) AND NOT EXISTS(SELECT 1 FROM reservations r WHERE r.tenant_id=v.tenant_id AND r.vehicle_id=v.id AND r.status IN('confirmed','checked_out') AND r.starts_at<? AND r.ends_at>?) AND NOT EXISTS(SELECT 1 FROM contracts c WHERE c.tenant_id=v.tenant_id AND c.vehicle_id=v.id AND c.status='active' AND c.starts_at<? AND c.ends_at>?) AND NOT EXISTS(SELECT 1 FROM trips t WHERE t.tenant_id=v.tenant_id AND t.vehicle_id=v.id AND t.status IN('assigned','in_progress') AND t.starts_at<? AND t.ends_at>?) ORDER BY v.odometer,v.id LIMIT 100",[$t,$branch,$group,substr($end,0,10),substr($end,0,10),substr($end,0,10),$end,$start,$end,$start,$end,$start])->fetchAll();
}
function fleet_occupancy(array $u,int $branch,int $group,string $start,string $end): array {
    $t=$u['tenant_id'];
    $r=one("SELECT COUNT(*) fleet,COALESCE(SUM(CASE WHEN EXISTS(SELECT 1 FROM reservations r WHERE r.tenant_id=v.tenant_id AND r.vehicle_id=v.id AND r.status IN('confirmed','checked_out') AND r.starts_at<? AND r.ends_at>?) OR EXISTS(SELECT 1 FROM contracts c WHERE c.tenant_id=v.tenant_id AND c.vehicle_id=v.id AND c.status='active' AND c.starts_at<? AND c.ends_at>?) OR EXISTS(SELECT 1 FROM trips t WHERE t.tenant_id=v.tenant_id AND t.vehicle_id=v.id AND t.status IN('assigned','in_progress') AND t.starts_at<? AND t.ends_at>?) THEN 1 ELSE 0 END),0) busy FROM vehicles v WHERE v.tenant_id=? AND v.branch_id=? AND v.group_id=? AND v.status NOT IN('maintenance','retired')",[$end,$start,$end,$start,$end,$start,$t,$branch,$group]);
    $fleet=(int)$r['fleet'];$busy=(int)$r['busy'];return ['fleet'=>$fleet,'busy'=>$busy,'occupancy_percent'=>$fleet?intdiv($busy*100,$fleet):0];
}
function yield_adjustment(array $u,array $v,array $r,string $start,string $end,int $base): array {
    // Preserve negotiated customer-specific rates; active policy is opt-in.
    if(!empty($r['customer_id']))return ['cost'=>$base,'percent'=>'0.000'];
    $p=one("SELECT * FROM yield_policies WHERE tenant_id=? AND group_id=? AND branch_id=? AND status='approved'",[$u['tenant_id'],$v['group_id'],$v['branch_id']]);
    if(!$p)return ['cost'=>$base,'percent'=>'0.000'];$o=fleet_occupancy($u,(int)$v['branch_id'],(int)$v['group_id'],$start,$end);
    $pc=$o['occupancy_percent']>=(int)$p['high_threshold']?cents($p['uplift_percent']):($o['occupancy_percent']<=(int)$p['low_threshold']?-cents($p['discount_percent']):0);
    return ['cost'=>(int)round($base*(1+$pc/100000)),'percent'=>($pc<0?'-':'').money(abs($pc))];
}
function advanced_action(array $u,string $m,array $r,string $a): void {
    $id=(int)$r['id'];$t=$u['tenant_id'];
    if($a==='approve'&&in_array($m,['yield_policies','lease_offers','lease_amendments','vehicle_acquisitions'],true))must((int)$r['created_by']!==(int)$u['id'],'Maker and approver must differ.');
    if($m==='vehicle_acquisitions'&&$a==='complete'){
       row_for($u,'branches',(int)$r['branch_id'],true);must($r['purchase_date']<=date('Y-m-d'),'Acquisition date cannot be in the future.');
       $v=[];foreach(['branch_id','group_id','vin','plate','make','model','model_year','odometer','purchase_cost','purchase_date','registration_expiry','insurance_expiry'] as $k)$v[$k]=$r[$k];
       $vid=insert_internal($u,'vehicles',$v);
       $asset=insert_internal($u,'fixed_assets',['vehicle_id'=>$vid,'name'=>$r['plate'].' '.$r['make'].' '.$r['model'],'acquired_on'=>$r['purchase_date'],'cost'=>$r['purchase_cost'],'residual'=>$r['residual'],'useful_months'=>$r['useful_months']]);
       patch_internal($u,$m,$id,['vehicle_id'=>$vid,'asset_id'=>$asset]);event($u,'fleet.acquired',$vid,['acquisition_id'=>$id,'asset_id'=>$asset]);
    }
    if($m==='service_calls'&&$a==='assign'){
       $incident=row_for($u,'incidents',(int)$r['incident_id'],true);must($incident['status']!=='resolved','Incident already resolved.');
       must(!one("SELECT id FROM service_calls WHERE tenant_id=? AND incident_id=? AND status='assigned' AND id<>?",[$t,$incident['id'],$id]),'Incident already has assigned service call.');
       if($r['treatment']==='repair'||$r['treatment']==='tow'){
          $w=insert_internal($u,'work_orders',['vehicle_id'=>$incident['vehicle_id'],'vendor_id'=>$r['vendor_id'],'kind'=>'repair','description'=>'Service call #'.$id.' — '.$incident['description'],'estimated_cost'=>$r['estimated_cost'],'scheduled_on'=>$r['scheduled_on'],'technician'=>$r['assigned_resource']]);
          patch_internal($u,$m,$id,['work_order_id'=>$w]);
       }
       if($incident['status']==='open')patch_internal($u,'incidents',(int)$incident['id'],['status'=>'assigned']);
       event($u,'service.assigned',$id,['incident_id'=>$incident['id']]);
    }
    if($m==='service_calls'&&$a==='resolve'){
       must(trim((string)$r['resolution'])!=='','Enter resolution before closing service call.');
       if($r['work_order_id'])must(row_for($u,'work_orders',(int)$r['work_order_id'])['status']==='completed','Complete linked repair first.');
       row_for($u,'incidents',(int)$r['incident_id'],true);patch_internal($u,'incidents',(int)$r['incident_id'],['status'=>'resolved']);
    }
    if($m==='yield_policies'&&$a==='approve'){
        row_for($u,'branches',(int)$r['branch_id'],true);
        must(!one("SELECT id FROM yield_policies WHERE tenant_id=? AND branch_id=? AND group_id=? AND status='approved' AND id<>?",[$t,$r['branch_id'],$r['group_id'],$id]),'Deactivate the previous approved policy first.');
    }
    if($m==='lease_offers'&&$a==='accept'){
       must($r['valid_until']>=date('Y-m-d')&&$r['starts_on']>=date('Y-m-d'),'Quotation expired.');
       $start=$r['starts_on'].' 00:00:00';$end=(new DateTimeImmutable($r['starts_on']))->modify('+'.(int)$r['months'].' months')->format('Y-m-d').' 00:00:00';
       $offer=['vehicle_id'=>$r['vehicle_id'],'starts_at'=>$start,'ends_at'=>$end];$v=vehicle_available($u,$offer);must((int)$v['branch_id']===(int)$r['branch_id'],'Vehicle changed branch.');
       $price=lease_calculation($r);eligible($u,(int)$r['customer_id'],cents($price['total_quote']));
       $cid=insert_internal($u,'contracts',['customer_id'=>$r['customer_id'],'vehicle_id'=>$r['vehicle_id'],'branch_id'=>$r['branch_id'],'kind'=>$r['kind'],'starts_at'=>$start,'ends_at'=>$end,'rate_total'=>$price['total_quote'],'deposit_required'=>$r['deposit_required'],'included_km'=>(int)$r['monthly_km']*(int)$r['months'],'excess_km_rate'=>$r['excess_km_rate'],'next_bill_date'=>$r['starts_on'],'period_rate'=>$price['monthly_quote'],'out_odometer'=>$v['odometer'],'notes'=>'Accepted lease offer #'.$id]);
       patch_internal($u,$m,$id,['contract_id'=>$cid]);event($u,'lease.offer_accepted',$cid,['offer_id'=>$id]);
    }
    if($m==='lease_amendments'&&$a==='complete'){
       $c=row_for($u,'contracts',(int)$r['contract_id'],true);must($c['status']==='active'&&in_array($c['kind'],['lease','subscription'],true),'Active recurring agreement required.');
       must($c['next_bill_date']===$r['effective_on']&&$r['effective_on']>=date('Y-m-d'),'Effective date must be the next unbilled cycle.');
       $end=$r['new_ends_on'].' 00:00:00';$original=$c['ends_at'];$effective=$r['effective_on'].' 00:00:00';
       must($end>=$effective&&$end>$c['starts_at'],'Invalid amendment end.');
       if($r['reason']==='early_termination')must($end===$effective&&$end<$original,'Early termination must end at next unbilled boundary.');
       else must($end>$effective,'At least one unbilled month required.');
       if($r['reason']==='renewal')must($end>$original,'Renewal must extend term.');
       if($r['reason']==='upgrade')must(cents($r['new_period_rate'])>cents($c['period_rate']),'Upgrade requires increased rate.');
       if($r['reason']==='downgrade')must(cents($r['new_period_rate'])<cents($c['period_rate']),'Downgrade requires decreased rate.');
       if($end>$original)vehicle_available($u,array_merge($c,['starts_at'=>$original,'ends_at'=>$end]),'contracts',(int)$c['id']);
       $diff=(new DateTimeImmutable($r['effective_on']))->diff(new DateTimeImmutable($r['new_ends_on']));$months=$diff->y*12+$diff->m;eligible($u,(int)$c['customer_id'],$months*cents($r['new_period_rate']));
       // Keep original contracted total for audit; future period pricing is explicit in amendment ledger.
       patch_internal($u,'contracts',(int)$c['id'],['ends_at'=>$end,'period_rate'=>$r['new_period_rate']]);event($u,'lease.amended',(int)$c['id'],['amendment_id'=>$id]);
    }
    if($m==='garage_slots'&&$a==='confirm'){
       $b=row_for($u,'garage_bays',(int)$r['bay_id'],true);$w=row_for($u,'work_orders',(int)$r['work_order_id'],true);$v=row_for($u,'vehicles',(int)$w['vehicle_id'],true);
       must($b['status']==='active'&&(int)$v['branch_id']===(int)$b['branch_id']&&$w['status']==='approved','Active branch bay and approved work order required.');
       must(!one("SELECT id FROM garage_slots WHERE tenant_id=? AND (bay_id=? OR work_order_id=?) AND status='confirmed' AND starts_at<? AND ends_at>? AND id<>? LIMIT 1",[$t,$b['id'],$w['id'],$r['ends_at'],$r['starts_at'],$id]),'Bay or work order already reserved.');
       must(!one("SELECT id FROM garage_slots WHERE tenant_id=? AND work_order_id=? AND status='confirmed' AND id<>? LIMIT 1",[$t,$w['id'],$id]),'Work order already has a slot.');
    }
    if($m==='garage_slots'&&$a==='complete'){must(row_for($u,'work_orders',(int)$r['work_order_id'])['status']==='completed','Complete maintenance job first.');}
    if($m==='loyalty_entries'&&$a==='post'){
       row_for($u,'customers',(int)$r['customer_id'],true);
       if($r['kind']==='earn'){$i=row_for($u,'invoices',(int)$r['invoice_id'],true);must((int)$i['customer_id']===(int)$r['customer_id']&&$i['status']==='paid','Paid own invoice required.');must((int)$r['points']<=intdiv(cents($i['subtotal']),1000),'Maximum one point per whole currency unit net of tax.');}
       else {$b=one("SELECT COALESCE(SUM(CASE WHEN kind='earn' THEN points ELSE -points END),0) balance FROM loyalty_entries WHERE tenant_id=? AND customer_id=? AND status='posted'",[$t,$r['customer_id']]);must((int)$b['balance']>=(int)$r['points'],'Insufficient loyalty balance.');}
    }
}
// Monthly billing uses first-of-month cycles and an exclusive contract end.
// Each period invoice has an idempotent source key. It is left draft for finance posting.
function generate_recurring(array $u,int $contract,string $asOf): int {
    must(in_array($u['role'],['admin','finance'],true),'Finance role required.');
    $asOf=clean_value([],['type'=>'date','required'=>true,'label'=>'As-of date'],$asOf);
    return tx(function()use($u,$contract,$asOf){
       $c=row_for($u,'contracts',$contract,true);
       if($c['status']!=='active'||!in_array($c['kind'],['lease','subscription'],true)||!$c['next_bill_date'])return 0;
       must(substr($c['next_bill_date'],8,2)==='01'&&cents($c['period_rate'])>0,'Recurring contract must be aligned to monthly cycles.');
       $n=0;
       while($c['next_bill_date']<=$asOf&&$c['next_bill_date']<substr($c['ends_at'],0,10)&&$n<24){
          $d=$c['next_bill_date'];$pause=$c['kind']==='subscription'?one("SELECT id FROM subscription_pauses WHERE tenant_id=? AND contract_id=? AND status='approved' AND starts_on<=? AND ends_on>?",[$u['tenant_id'],$contract,$d,$d]):null;if($pause)audit($u,'contracts',$contract,'subscription_cycle_waived',['period'=>$d,'pause_id'=>$pause['id']]);else create_invoice($u,array_merge($c,['contract_id'=>$contract]),'period-'.$contract.'-'.$d,'Recurring period '.$d.' agreement #'.$contract,cents($c['period_rate']));
          $c['next_bill_date']=(new DateTimeImmutable($d))->modify('+1 month')->format('Y-m-d');$n++;
       }
       if($n){patch_internal($u,'contracts',$contract,['next_bill_date'=>$c['next_bill_date']]);audit($u,'contracts',$contract,'recurring',['periods'=>$n]);}return $n;
    });
}
