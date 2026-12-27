<?php
declare(strict_types=1);
require_once __DIR__.'/domain.php';
function list_rows(array $u,string $m,int $page=1,string $status=''): array {
    must(permit($u,$m),'Permission denied.');$s=spec($m);$params=[$u['tenant_id']];$sql="SELECT * FROM $m WHERE tenant_id=?";
    if($status!==''){must(in_array($status,$s['states'],true),'Unknown status.');$sql.=" AND status=?";$params[]=$status;}
    $offset=(max(1,min(10000,$page))-1)*50;return query($sql." ORDER BY id DESC LIMIT 50 OFFSET $offset",$params)->fetchAll();
}
function report_rows(array $u,string $report): array {
    $t=$u['tenant_id'];
    $rental=rental_report($u,$report);if($rental!==null)return $rental;
    if($report==='job_variance')return job_variance_rows($u);
    if(($done=complete_rows($u,$report))!==null)return $done;
    if($report==='profitability')return profitability_rows($u);
    if($report==='deposit_settlement'){
        must(in_array($u['role'],['admin','finance','credit','auditor'],true),'Permission denied.');$out=[];
        foreach(query("SELECT d.id,d.contract_id,d.amount,d.status,d.method,d.reference,c.name customer,k.status agreement FROM deposits d JOIN contracts k ON k.tenant_id=d.tenant_id AND k.id=d.contract_id JOIN customers c ON c.tenant_id=d.tenant_id AND c.id=d.customer_id WHERE d.tenant_id=? AND d.status<>'draft' ORDER BY d.id DESC LIMIT 200",[$t])->fetchAll() as $d){
            $used=0;foreach(query("SELECT amount FROM deposit_allocations WHERE tenant_id=? AND deposit_id=? AND status='posted'",[$t,$d['id']])->fetchAll() as $a)$used+=cents($a['amount']);
            $charges=0;$due=0;foreach(query("SELECT * FROM invoices WHERE tenant_id=? AND contract_id=? AND status<>'void'",[$t,$d['contract_id']])->fetchAll() as $i){$charges+=invoice_total($i);$due+=invoice_balance($u,$i);}
            $left=cents($d['amount'])-$used;
            $out[]=['agreement_id'=>$d['contract_id'],'customer'=>$d['customer'],'agreement_status'=>$d['agreement'],'deposit'=>money(cents($d['amount'])),'used'=>money($used),'charges_with_tax'=>money($charges),'balance_due'=>money(max(0,$due)),'deposit_left'=>money($d['status']==='held'?$left:0),'refunded'=>money($d['status']==='refunded'?$left:0),'mode'=>$d['method'],'reference'=>$d['reference']];
        }
        return $out;
    }
    if(in_array($report,['fleet_forecast','cash_forecast','collection_priority','maintenance_priority','branch_revenue'],true)){
        if(in_array($report,['cash_forecast','collection_priority','branch_revenue'],true))must(in_array($u['role'],['admin','finance','credit','auditor'],true),'Permission denied.');
        else must(in_array($u['role'],['admin','operations','workshop','auditor'],true),'Permission denied.');
        if($report==='fleet_forecast'){
            $out=[];for($i=0;$i<14;$i++){
                $day=date('Y-m-d',strtotime("+$i day"));$from=$day.' 00:00:00';$to=date('Y-m-d',strtotime($day.' +1 day')).' 00:00:00';
                $all=one("SELECT COUNT(*) n FROM vehicles WHERE tenant_id=? AND status<>'retired'",[$t]);
                $busy=one("SELECT COUNT(DISTINCT v.id) n FROM vehicles v WHERE v.tenant_id=? AND v.status<>'retired' AND (v.status='maintenance' OR EXISTS(SELECT 1 FROM reservations r WHERE r.tenant_id=v.tenant_id AND r.vehicle_id=v.id AND r.status='confirmed' AND r.starts_at<? AND r.ends_at>?) OR EXISTS(SELECT 1 FROM contracts c WHERE c.tenant_id=v.tenant_id AND c.vehicle_id=v.id AND c.status='active' AND c.starts_at<? AND c.ends_at>?) OR EXISTS(SELECT 1 FROM trips tr WHERE tr.tenant_id=v.tenant_id AND tr.vehicle_id=v.id AND tr.status IN('assigned','in_progress') AND tr.starts_at<? AND tr.ends_at>?))",[$t,$to,$from,$to,$from,$to,$from]);
                $out[]=['date'=>$day,'fleet'=>$all['n'],'planned_unavailable'=>$busy['n'],'planned_available'=>max(0,(int)$all['n']-(int)$busy['n'])];
            }return $out;
        }
        if($report==='maintenance_priority'){
            $out=[];foreach(query("SELECT id,plate,odometer,service_due_date,service_due_km,registration_expiry,insurance_expiry FROM vehicles WHERE tenant_id=? AND status<>'retired'",[$t]) as $v){
                $days=$v['service_due_date']?(int)floor((strtotime($v['service_due_date'])-strtotime(date('Y-m-d')))/86400):null;$km=$v['service_due_km']!==null?(int)$v['service_due_km']-(int)$v['odometer']:null;
                $priority=($days!==null&&$days<=0)||($km!==null&&$km<=0)?'Overdue':((($days!==null&&$days<=7)||($km!==null&&$km<=500))?'Due soon':'Monitor');
                $out[]=['plate'=>$v['plate'],'days_to_service'=>$days,'km_to_service'=>$km,'rule_priority'=>$priority];
            }return $out;
        }
        if($report==='branch_revenue')return query("SELECT b.name branch,ROUND(COALESCE(SUM(i.subtotal),0),3) posted_invoice_net FROM branches b LEFT JOIN invoices i ON i.tenant_id=b.tenant_id AND i.branch_id=b.id AND i.status IN('posted','paid','credited') WHERE b.tenant_id=? GROUP BY b.id,b.name",[$t])->fetchAll();
        $out=[];$buckets=['overdue'=>0,'next_7_days'=>0,'next_30_days'=>0,'later'=>0];
        foreach(query("SELECT * FROM invoices WHERE tenant_id=? AND status='posted' ORDER BY due_on",[$t]) as $i){
            $bal=invoice_balance($u,$i);$days=(int)floor((strtotime($i['due_on'])-strtotime(date('Y-m-d')))/86400);
            if($report==='collection_priority'){$out[]=['invoice'=>$i['id'],'customer'=>$i['customer_id'],'days_overdue'=>max(0,-$days),'amount'=>money($bal),'rule_priority'=>$days<=-30?'high':($days<0?'medium':'routine')];}
            else $buckets[$days<0?'overdue':($days<=7?'next_7_days':($days<=30?'next_30_days':'later'))]+=$bal;
        }
        if($report==='collection_priority')return $out;
        foreach($buckets as $bucket=>$v)$out[]=['due_bucket'=>$bucket,'contractual_receivable'=>money($v)];return $out;
    }
    if($report==='availability'){
        must(in_array($u['role'],['admin','operations','sales','auditor'],true),'Permission denied.');
        $out=[];foreach(query("SELECT v.id,v.plate,v.status,b.name branch,g.name vehicle_group FROM vehicles v JOIN branches b ON b.tenant_id=v.tenant_id AND b.id=v.branch_id JOIN vehicle_groups g ON g.tenant_id=v.tenant_id AND g.id=v.group_id WHERE v.tenant_id=? ORDER BY b.name,v.id",[$t]) as $r){
            $next=one("SELECT MIN(starts_at) next_booking FROM reservations WHERE tenant_id=? AND vehicle_id=? AND status='confirmed' AND starts_at>=NOW()",[$t,$r['id']]);$r['next_booking']=$next['next_booking'];$out[]=$r;
        }return $out;
    }
    if($report==='fleet'){
        must(in_array($u['role'],['admin','operations','workshop','auditor'],true),'Permission denied.');
        return query("SELECT b.name branch,v.status,COUNT(*) vehicles FROM vehicles v JOIN branches b ON b.id=v.branch_id AND b.tenant_id=v.tenant_id WHERE v.tenant_id=? GROUP BY b.name,v.status ORDER BY b.name,v.status",[$t])->fetchAll();
    }
    if($report==='ageing'||$report==='outstanding'){
        must(in_array($u['role'],['admin','finance','credit','auditor'],true),'Permission denied.');
        $items=[];$buckets=['Current'=>0,'1–30'=>0,'31–60'=>0,'61–90'=>0,'90+'=>0];
        foreach(query("SELECT i.*,c.name customer FROM invoices i JOIN customers c ON c.id=i.customer_id AND c.tenant_id=i.tenant_id WHERE i.tenant_id=? AND i.status='posted' ORDER BY i.due_on",[$t]) as $i){
            $b=invoice_balance($u,$i);$days=(int)floor((strtotime(date('Y-m-d'))-strtotime($i['due_on']))/86400);
            $bucket=$days<=0?'Current':($days<=30?'1–30':($days<=60?'31–60':($days<=90?'61–90':'90+')));$buckets[$bucket]+=$b;
            $items[]=['invoice'=>$i['id'],'customer'=>$i['customer'],'due_on'=>$i['due_on'],'days_overdue'=>max(0,$days),'outstanding'=>money($b)];
        }
        if($report==='outstanding')return $items;
        $out=[];foreach($buckets as $bucket=>$value)$out[]=['ageing_bucket'=>$bucket,'outstanding'=>money($value)];return $out;
    }
    if($report==='credit'){
        must(in_array($u['role'],['admin','finance','credit','auditor'],true),'Permission denied.');$out=[];
        foreach(query("SELECT * FROM customers WHERE tenant_id=? AND kind='corporate' ORDER BY name",[$t]) as $c){$e=credit_exposure($u,(int)$c['id']);$out[]=['customer'=>$c['name'],'status'=>$c['status'],'limit'=>$c['credit_limit'],'exposure'=>money($e),'available'=>money(max(0,cents($c['credit_limit'])-$e))];}return $out;
    }
    if($report==='variances'){
        $rows=[];
        if(in_array($u['role'],['admin','operations','workshop','auditor'],true)){
            foreach(query("SELECT id,plate,registration_expiry,insurance_expiry,service_due_date,service_due_km,odometer FROM vehicles WHERE tenant_id=? AND status<>'retired' AND (registration_expiry<=? OR insurance_expiry<=? OR service_due_date<=? OR service_due_km<=odometer) ORDER BY id",[$t,date('Y-m-d',strtotime('+30 days')),date('Y-m-d',strtotime('+30 days')),date('Y-m-d',strtotime('+7 days'))]) as $r)$rows[]=['type'=>'Vehicle renewal/service','ref'=>$r['id'],'detail'=>$r['plate'].' — reg '.$r['registration_expiry'].' / insurance '.$r['insurance_expiry'].' / service '.$r['service_due_date']];
            foreach(query("SELECT id,ends_at FROM contracts WHERE tenant_id=? AND status='active' AND ends_at<NOW()",[$t]) as $r)$rows[]=['type'=>'Overdue return','ref'=>$r['id'],'detail'=>$r['ends_at']];
            foreach(query("SELECT id,estimated_cost,actual_cost FROM work_orders WHERE tenant_id=? AND actual_cost>estimated_cost",[$t]) as $r)$rows[]=['type'=>'Workshop cost variance','ref'=>$r['id'],'detail'=>$r['estimated_cost'].' / '.$r['actual_cost']];
        }
        if(in_array($u['role'],['admin','finance','credit','auditor'],true)){
            foreach(query("SELECT id,due_on FROM invoices WHERE tenant_id=? AND status='posted' AND due_on<CURRENT_DATE",[$t]) as $r)$rows[]=['type'=>'Overdue invoice','ref'=>$r['id'],'detail'=>$r['due_on']];
            foreach(query("SELECT id,promise_date FROM collections WHERE tenant_id=? AND status='promised' AND promise_date<CURRENT_DATE",[$t]) as $r)$rows[]=['type'=>'Follow-up promised payment','ref'=>$r['id'],'detail'=>$r['promise_date']];
        }
        return $rows;
    }
    if($report==='stock'){
        must(in_array($u['role'],['admin','workshop','auditor'],true),'Permission denied.');$out=[];foreach(query("SELECT * FROM parts WHERE tenant_id=?",[$t]) as $r){$qty=stock_balance($u,(int)$r['id']);$out[]=['sku'=>$r['sku'],'name'=>$r['name'],'balance'=>$qty,'reorder_level'=>$r['reorder_level'],'reorder'=>$qty<=$r['reorder_level']?'yes':'no'];}return $out;
    }
    if(in_array($report,['trial_balance','income_summary','balance_summary','journal','payables','notifications'],true)){
        must(in_array($u['role'],['admin','finance','auditor'],true),'Permission denied.');
        if($report==='payables'){$out=[];foreach(query("SELECT * FROM supplier_bills WHERE tenant_id=? AND status='posted'",[$t]) as $b)$out[]=['bill'=>$b['id'],'vendor'=>$b['vendor_id'],'due'=>$b['due_on'],'balance'=>money(bill_balance($u,$b))];return $out;}
        if($report==='notifications')return query('SELECT created_at,event_type,aggregate_id FROM notifications WHERE tenant_id=? ORDER BY id DESC LIMIT 500',[$t])->fetchAll();
        if($report==='journal')return query('SELECT h.posted_on,h.source_key,h.description,a.code,a.name,l.debit,l.credit FROM journal_headers h JOIN journal_lines l ON l.tenant_id=h.tenant_id AND l.journal_id=h.id JOIN ledger_accounts a ON a.tenant_id=l.tenant_id AND a.id=l.account_id WHERE h.tenant_id=? ORDER BY h.id DESC,l.id LIMIT 1000',[$t])->fetchAll();
        $rows=query('SELECT a.code,a.name,a.account_class,COALESCE(SUM(l.debit),0) debit,COALESCE(SUM(l.credit),0) credit FROM ledger_accounts a LEFT JOIN journal_lines l ON l.tenant_id=a.tenant_id AND l.account_id=a.id WHERE a.tenant_id=? GROUP BY a.id,a.code,a.name,a.account_class ORDER BY a.code',[$t])->fetchAll();
        if($report==='trial_balance')return $rows;
        $classes=$report==='income_summary'?['revenue','expense']:['asset','liability','equity'];return array_values(array_filter($rows,function($r)use($classes){return in_array($r['account_class'],$classes,true);}));
    }
    if($report==='audit'){must(in_array($u['role'],['admin','auditor'],true),'Permission denied.');return query("SELECT created_at,actor_id,module,record_id,action,details FROM audit_log WHERE tenant_id=? ORDER BY id DESC LIMIT 500",[$t])->fetchAll();}
    if($report==='outbox'){must($u['role']==='admin','Permission denied.');return query("SELECT id,event_type,aggregate_id,status,created_at FROM outbox WHERE tenant_id=? ORDER BY id DESC LIMIT 500",[$t])->fetchAll();}
    throw new DomainException('Unknown report.');
}
function csv_rows(array $rows): void {header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="artify-report.csv"');$out=fopen('php://output','w');if($rows){fputcsv($out,array_keys($rows[0]));foreach($rows as $r){$safe=[];foreach($r as $v){$v=(string)$v;$safe[]=preg_match('/^[\x00-\x20]*[=+\-@]/',$v)?"'".$v:$v;}fputcsv($out,$safe);}}fclose($out);}
function rental_report(array $u,string $report): ?array {
    $roles=['booking_register'=>['operations','sales'],'handover_register'=>['operations'],'return_register'=>['operations'],'pricing_register'=>['operations','sales'],'finance_postings'=>['finance']];
    if(!isset($roles[$report]))return null;
    must(in_array($u['role'],array_merge(['admin','auditor'],$roles[$report]),true),'Permission denied.');$t=[$u['tenant_id']];
    $party="JOIN customers c ON c.tenant_id=k.tenant_id AND c.id=k.customer_id JOIN vehicles v ON v.tenant_id=k.tenant_id AND v.id=k.vehicle_id";
    if($report==='booking_register'){$rows=query("SELECT k.id booking,c.name customer,v.plate vehicle,k.rental_type,k.starts_at pickup,k.ends_at due,k.rental_charge,k.tax_amount,k.total_amount total,k.deposit_amount deposit,k.advance_amount advance,k.status FROM reservations k $party WHERE k.tenant_id=? ORDER BY k.id DESC LIMIT 500",$t)->fetchAll();foreach($rows as &$r)$r['status']=booking_label($u,['id'=>$r['booking'],'status'=>$r['status']]);unset($r);return $rows;}
    if($report==='handover_register'||$report==='return_register'){
        $dir=$report==='handover_register'?'out':'in';$extra=$dir==='out'?'':',k.in_odometer-k.out_odometer km_run,i.damage_charge,i.other_charge';
        return query("SELECT k.reservation_id booking,c.name customer,v.plate vehicle,i.created_at recorded_at,i.odometer,i.fuel_percent$extra,k.status agreement FROM inspections i JOIN contracts k ON k.tenant_id=i.tenant_id AND k.id=i.contract_id $party WHERE i.tenant_id=? AND i.direction='$dir' AND i.status='completed' ORDER BY i.id DESC LIMIT 500",$t)->fetchAll();
    }
    if($report==='pricing_register'){
        $today=date('Y-m-d');$out=[];
        foreach(query("SELECT b.name scope,i.rate_type,i.travel_type,l.effective_date valid_from,NULL valid_to,l.status list_status,i.status,v.plate vehicle,i.price rate,i.deposit_amount deposit FROM price_list_items i JOIN price_lists l ON l.tenant_id=i.tenant_id AND l.id=i.price_list_id JOIN branches b ON b.tenant_id=l.tenant_id AND b.id=l.branch_id JOIN vehicles v ON v.tenant_id=i.tenant_id AND v.id=i.vehicle_id WHERE i.tenant_id=? ORDER BY i.id DESC LIMIT 300",$t)->fetchAll() as $x){$x['status']=$x['list_status']==='draft'?'Draft':($x['list_status']!=='active'||$x['status']!=='active'?'Cancelled':($x['valid_from']>$today?'Scheduled':'Active'));$out[]=$x;}
        foreach(query("SELECT 'Legacy' scope,r.rate_type,NULL travel_type,NULL valid_from,NULL valid_to,r.status,v.plate vehicle,r.rate,r.deposit_amount deposit FROM legacy_rates r JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE r.tenant_id=? ORDER BY r.id DESC LIMIT 300",$t)->fetchAll() as $x){$x['status']=$x['status']==='active'?'Active':'Cancelled';$out[]=$x;}
        foreach(query("SELECT g.name scope,'Per Day' rate_type,r.travel_type,r.valid_from,r.valid_to,r.status,v.plate vehicle,r.daily_rate rate,r.deposit FROM rates r JOIN vehicle_groups g ON g.tenant_id=r.tenant_id AND g.id=r.group_id LEFT JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE r.tenant_id=? ORDER BY r.id DESC LIMIT 300",$t)->fetchAll() as $x){$x['status']=$x['status']!=='active'?'Cancelled':($x['valid_from']>$today?'Scheduled':($x['valid_to']<$today?'Expired':'Active'));$out[]=$x;}
        return array_map(function($x)use($u){return ['scope'=>$x['scope'],'billing'=>$x['rate_type'],'travel'=>$x['travel_type'],'from'=>$x['valid_from'],'to'=>$x['valid_to'],'status'=>$x['status'],'vehicle'=>$x['vehicle'],'rate'=>$x['rate'],'deposit'=>$x['deposit'],'tax_percent'=>$u['tax_percent']];},$out);
    }
    $journal=query("SELECT h.posted_on date,h.source_key source,h.id reference,a.code,a.name account,'' party,l.debit,l.credit,h.description narration FROM journal_lines l JOIN journal_headers h ON h.tenant_id=l.tenant_id AND h.id=l.journal_id JOIN ledger_accounts a ON a.tenant_id=l.tenant_id AND a.id=l.account_id WHERE l.tenant_id=? ORDER BY h.id DESC LIMIT 1000",$t)->fetchAll();
    foreach($journal as &$j)$j['party']=journal_party($u,(string)$j['source']);unset($j);return $journal;
}
