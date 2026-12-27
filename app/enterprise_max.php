<?php
declare(strict_types=1);
function max_computed(string $m): array {return ['driver_allocations'=>['selected_driver_id'],'agreement_acceptances'=>['snapshot_hash','snapshot_payload']][$m]??[];}
function max_coordinates(array $r): array {
    foreach(['latitude'=>90,'longitude'=>180] as $k=>$limit)must((bool)preg_match('/^-?\d{1,3}(\.\d{1,8})?$/D',(string)$r[$k])&&abs((float)$r[$k])<=$limit,'Invalid '.$k);
    return [(float)$r['latitude'],(float)$r['longitude']];
}
function max_distance(array $a,array $b): int {
    [$lat1,$lng1]=max_coordinates($a);[$lat2,$lng2]=max_coordinates($b);$dlat=deg2rad($lat2-$lat1);$dlng=deg2rad($lng2-$lng1);
    $h=sin($dlat/2)**2+cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dlng/2)**2;
    return (int)round(6371000*2*asin(sqrt(min(1,max(0,$h)))));
}
function max_prepare(array $u,string $m,array $r,array &$f): void {
    foreach(max_computed($m) as $k)unset($f[$k]);
    if(in_array($m,['chargebacks','collection_targets'],true))must(cents($r['amount'])>0,'Positive amount required.');
    if($m==='chargebacks')must($r['posting_on']<=date('Y-m-d'),'Bank debit cannot be in the future.');
    if($m==='subscription_pauses'){must(substr($r['starts_on'],8,2)==='01'&&substr($r['ends_on'],8,2)==='01'&&$r['starts_on']<$r['ends_on'],'Use separate first-of-month start and resume dates.');}
    if($m==='technician_logs')must(strtotime($r['ends_at'])-strtotime($r['starts_at'])<=86400,'Split labour into maximum 24-hour entries.');
    if(in_array($m,['geofences','location_readings'],true))max_coordinates($r);
    if($m==='geofences')must((int)$r['radius_m']>=25&&(int)$r['radius_m']<=100000,'Zone radius must be 25–100000 metres.');
    if($m==='location_readings')must(strtotime($r['recorded_at'])<=time()+300,'Position timestamp is in the future.');
}
function max_reversed(array $u,int $invoice): int {
    return cents(one("SELECT COALESCE(SUM(c.amount),0) n FROM chargebacks c JOIN payments p ON p.tenant_id=c.tenant_id AND p.id=c.payment_id WHERE c.tenant_id=? AND p.invoice_id=? AND c.status='posted'",[$u['tenant_id'],$invoice])['n']);
}
function max_agreement_snapshot(array $c,string $terms): string {
    $out=[];foreach(['id','customer_id','vehicle_id','branch_id','kind','starts_at','ends_at','rate_total','period_rate','deposit_required','included_km','excess_km_rate'] as $key)$out[$key]=(string)($c[$key]??'');
    $out['terms']=$terms;return json_encode($out,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
}
function max_acceptance_gate(array $u,array $c): void {
    $r=one("SELECT * FROM agreement_acceptances WHERE tenant_id=? AND contract_id=? AND status IN('sent','accepted') ORDER BY id DESC LIMIT 1 FOR UPDATE",[$u['tenant_id'],$c['id']]);
    if($r)must($r['status']==='accepted'&&hash_equals($r['snapshot_hash'],hash('sha256',max_agreement_snapshot($c,$r['terms']))),'Latest paperless agreement is not accepted or terms have changed.');
}
function max_sign(array $me,int $id,string $hash): void {
    tx(function()use($me,$id,$hash){
        $t=$me['tenant_id'];$p=one("SELECT p.id,p.customer_id FROM portal_users p JOIN customers c ON c.tenant_id=p.tenant_id AND c.id=p.customer_id WHERE p.tenant_id=? AND p.id=? AND p.active=1 AND c.status='active' AND c.portal_enabled='yes'",[$t,$me['id']]);must($p!==null,'Portal sign-in required.');
        // Contract is locked first, consistent with activation.
        $r=one('SELECT * FROM agreement_acceptances WHERE tenant_id=? AND id=?',[$t,$id]);must($r!==null,'Agreement not found.');
        $c=row_for($me,'contracts',(int)$r['contract_id'],true);$r=row_for($me,'agreement_acceptances',$id,true);
        must((int)$c['customer_id']===(int)$p['customer_id']&&$c['status']==='draft'&&$r['status']==='sent','Agreement not available for acceptance.');
        must(hash_equals((string)$r['snapshot_hash'],$hash)&&hash_equals($hash,hash('sha256',(string)$r['snapshot_payload']))&&hash_equals($hash,hash('sha256',max_agreement_snapshot($c,$r['terms']))),'Displayed terms changed; request a new agreement.');
        query('INSERT INTO agreement_signatures(tenant_id,acceptance_id,portal_user_id,snapshot_hash) VALUES(?,?,?,?)',[$t,$id,$p['id'],$hash]);patch_internal($me,'agreement_acceptances',$id,['status'=>'accepted']);
    });
}
function max_action(array $u,string $m,array $r,string $a): void {
    $id=(int)$r['id'];$t=$u['tenant_id'];
    if($a==='approve'&&in_array($m,['chargebacks','subscription_pauses','technician_logs','collection_targets','geofences'],true))must((int)$r['created_by']!==(int)$u['id'],'Independent checker required.');
    if($m==='chargebacks'&&$a==='post'){
        $p=row_for($u,'payments',(int)$r['payment_id'],true);$i=row_for($u,'invoices',(int)$p['invoice_id'],true);
        must($p['status']==='posted'&&$p['method']==='card'&&$r['posting_on']>=$p['received_on'],'Posted card receipt and valid debit date required.');
        $prev=cents(one("SELECT COALESCE(SUM(amount),0) n FROM chargebacks WHERE tenant_id=? AND payment_id=? AND status='posted'",[$t,$p['id']])['n']);$v=cents($r['amount']);$fee=cents($r['fee']);must($prev+$v<=cents($p['amount']),'Chargeback exceeds original receipt.');
        $legs=[['1100',$v,0],['1010',0,$v+$fee]];if($fee)$legs[]=['5400',$fee,0];
        ledger_post($u,'chargeback-'.$id,$r['posting_on'],'Confirmed card dispute debit #'.$id,$legs);patch_internal($u,'invoices',(int)$i['id'],['status'=>'posted']);lock_currency($u,$i);
    }
    if($m==='subscription_pauses'&&$a==='approve'){
        $c=row_for($u,'contracts',(int)$r['contract_id'],true);must($c['status']==='active'&&$c['kind']==='subscription'&&$c['next_bill_date']&&$r['starts_on']>=$c['next_bill_date']&&$r['ends_on']<=substr($c['ends_at'],0,10),'Active subscription and future unbilled complete cycles required.');
        must(!one("SELECT id FROM subscription_pauses WHERE tenant_id=? AND contract_id=? AND status='approved' AND starts_on<? AND ends_on>?",[$t,$c['id'],$r['ends_on'],$r['starts_on']]),'Suspension overlaps existing pause.');
    }
    if($m==='technician_logs'&&$a==='approve'){
        $e=row_for($u,'employees',(int)$r['employee_id'],true);$w=row_for($u,'work_orders',(int)$r['work_order_id']);$v=row_for($u,'vehicles',(int)$w['vehicle_id']);must($e['status']==='active'&&(int)$e['branch_id']===(int)$v['branch_id']&&in_array($w['status'],['in_progress','completed'],true),'Active same-branch employee and started job required.');
        must(strtotime($r['ends_at'])<=time(),'Cannot approve future labour.');must(!one("SELECT id FROM technician_logs WHERE tenant_id=? AND employee_id=? AND status='approved' AND starts_at<? AND ends_at>?",[$t,$e['id'],$r['ends_at'],$r['starts_at']]),'Employee has overlapping approved labour.');
    }
    if($m==='collection_targets'&&$a==='approve'){
        row_for($u,'branches',(int)$r['branch_id'],true);must(!one("SELECT id FROM collection_targets WHERE tenant_id=? AND branch_id=? AND status='approved' AND starts_on<=? AND ends_on>=?",[$t,$r['branch_id'],$r['ends_on'],$r['starts_on']]),'Collection target overlaps existing period.');
    }
    if($m==='driver_allocations'&&$a==='complete'){
        $trip=row_for($u,'trips',(int)$r['trip_id'],true);must($trip['status']==='draft','Only draft trips can be allocated.');$v=vehicle_available($u,$trip,'trips',(int)$trip['id']);must((int)$v['branch_id']===(int)$trip['branch_id'],'Vehicle branch mismatch.');eligible($u,(int)$trip['customer_id'],cents($trip['quoted_amount']));
        $drivers=query("SELECT DISTINCT d.id FROM drivers d JOIN shifts s ON s.tenant_id=d.tenant_id AND s.driver_id=d.id WHERE d.tenant_id=? AND d.status='active' AND d.customer_id IS NULL AND s.status='planned' AND s.branch_id=? AND s.starts_at<=? AND s.ends_at>=? AND d.licence_expiry>=? ORDER BY d.id",[$t,$trip['branch_id'],$trip['starts_at'],$trip['ends_at'],substr($trip['ends_at'],0,10)])->fetchAll();
        // Rank by assigned/completed workload for the trip day, then stable driver ID.
        $rank=[];foreach($drivers as $d){$n=one("SELECT COUNT(*) n FROM trips WHERE tenant_id=? AND driver_id=? AND status IN('assigned','in_progress','completed') AND starts_at>=? AND starts_at<?",[$t,$d['id'],substr($trip['starts_at'],0,10).' 00:00:00',date('Y-m-d',strtotime($trip['starts_at'].' +1 day')).' 00:00:00']);$rank[]=[(int)$n['n'],(int)$d['id']];}sort($rank);
        $chosen=0;foreach($rank as $candidate){$d=row_for($u,'drivers',$candidate[1],true);if($d['status']!=='active'||$d['licence_expiry']<substr($trip['ends_at'],0,10))continue;if(!one("SELECT id FROM trips WHERE tenant_id=? AND driver_id=? AND status IN('assigned','in_progress') AND starts_at<? AND ends_at>?",[$t,$d['id'],$trip['ends_at'],$trip['starts_at']])){$chosen=(int)$d['id'];break;}}
        must($chosen>0,'No licensed driver with an eligible shift is available.');patch_internal($u,'trips',(int)$trip['id'],['driver_id'=>$chosen,'status'=>'assigned']);audit($u,'trips',(int)$trip['id'],'automatic_assign',['driver_id'=>$chosen]);event($u,'trips.assign',(int)$trip['id']);patch_internal($u,$m,$id,['selected_driver_id'=>$chosen]);
    }
    if($m==='location_readings'&&$a==='post'){
        row_for($u,'vehicles',(int)$r['vehicle_id'],true);foreach(query("SELECT * FROM geofences WHERE tenant_id=? AND vehicle_id=? AND status='approved'",[$t,$r['vehicle_id']])->fetchAll() as $zone){$dist=max_distance($r,$zone);if($dist>(int)$zone['radius_m']){query('INSERT INTO geofence_alerts(tenant_id,reading_id,geofence_id,distance_m) VALUES(?,?,?,?)',[$t,$id,$zone['id'],$dist]);event($u,'geofence.outside',$id,['geofence_id'=>$zone['id'],'distance_m'=>$dist]);}}
    }
    if($m==='agreement_acceptances'&&$a==='send'){
        $c=row_for($u,'contracts',(int)$r['contract_id'],true);must($c['status']==='draft','Draft agreement required.');
        must(!one("SELECT id FROM agreement_acceptances WHERE tenant_id=? AND contract_id=? AND status='sent'",[$t,$c['id']]),'Cancel outstanding acceptance before sending another.');
        $snapshot=max_agreement_snapshot($c,$r['terms']);patch_internal($u,$m,$id,['snapshot_hash'=>hash('sha256',$snapshot),'snapshot_payload'=>$snapshot]);
    }
}
