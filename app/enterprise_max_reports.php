<?php
declare(strict_types=1);
function max_report_options(): array {return [
 'credit_risk'=>['Credit payment behaviour and risk flags',['admin','finance','credit','auditor']],
 'maintenance_risk'=>['Vehicle maintenance risk alerts',['admin','operations','workshop','auditor']],
 'maintenance_forecast'=>['Historical maintenance spending baseline',['admin','operations','workshop','finance','auditor']],
 'lease_forecast'=>['Contracted recurring revenue projection',['admin','operations','finance','auditor']],
 'collection_targets'=>['Collections target attainment',['admin','finance','credit','auditor']],
 'labour'=>['Approved technician labour and cost',['admin','workshop','finance','auditor']],
 'retention'=>['Repeat customer activity',['admin','sales','operations','auditor']],
 'sales_forecast'=>['Booking volume baseline',['admin','sales','operations','auditor']],
 'geofence_alerts'=>['Geofence exceptions',['admin','operations','auditor']],
 'fraud_flags'=>['Transactions requiring review',['admin','finance','credit','auditor']],
 'chargebacks'=>['Card dispute register',['admin','finance','credit','auditor']]
];}
function max_report(array $u,string $name,string $from,string $to): array {
    $t=$u['tenant_id'];$out=[];$start=$from.' 00:00:00';$end=$to.' 23:59:59';
    if($name==='credit_risk'){
        foreach(query("SELECT id,name,credit_limit FROM customers WHERE tenant_id=? AND kind='corporate'",[$t])->fetchAll() as $c){
            $outstanding=0;$overdue=0;$late=0;$paid=0;
            foreach(query("SELECT * FROM invoices WHERE tenant_id=? AND customer_id=? AND status IN('posted','paid','credited','written_off') AND issued_on<=?",[$t,$c['id'],$to])->fetchAll() as $i){$balance=invoice_balance($u,$i);$outstanding+=$balance;if($i['due_on']<$to)$overdue+=$balance;
                foreach(query("SELECT received_on FROM payments WHERE tenant_id=? AND invoice_id=? AND status='posted' AND received_on BETWEEN ? AND ?",[$t,$i['id'],$from,$to])->fetchAll() as $p){$paid++;if($p['received_on']>$i['due_on'])$late++;}
            }
            $ratio=$outstanding?round(100*$overdue/$outstanding,1):0;$lr=$paid?round(100*$late/$paid,1):null;
            $out[]=['customer'=>$c['name'],'current_balance'=>money($outstanding),'overdue_balance'=>money($overdue),'overdue_percent'=>$ratio,'receipt_count'=>$paid,'late_receipt_percent'=>$lr,'review_flag'=>$ratio>=50||($lr!==null&&$lr>=50)?'High':($ratio>0||($lr!==null&&$lr>0)?'Review':($paid?'Low observed':'Insufficient payment history'))];
        }return $out;
    }
    if($name==='maintenance_risk'){
        foreach(query("SELECT * FROM vehicles WHERE tenant_id=? AND status<>'retired'",[$t])->fetchAll() as $v){$reasons=[];$date=$v['service_due_date']??null;$km=$v['service_due_km']??null;if($date&&$date<=date('Y-m-d',strtotime($to.' +30 days')))$reasons[]='Service date approaching/overdue';if($km!==null&&(int)$km-(int)$v['odometer']<=500)$reasons[]='Service mileage approaching/overdue';
            $n=(int)one("SELECT COUNT(*) n FROM work_orders WHERE tenant_id=? AND vehicle_id=? AND kind='repair' AND scheduled_on BETWEEN ? AND ?",[$t,$v['id'],$from,$to])['n'];if($n>=2)$reasons[]='Repeated repair jobs';if($reasons)$out[]=['vehicle'=>$v['plate'],'repair_count'=>$n,'service_date'=>$date,'service_km'=>$km,'review_reason'=>implode('; ',$reasons)];
        }return $out;
    }
    if($name==='maintenance_forecast'){
        $days=max(1,(int)((strtotime($to)-strtotime($from))/86400)+1);
        foreach(query("SELECT vehicle_id,COUNT(*) jobs,COALESCE(SUM(actual_cost),0) cost FROM work_orders WHERE tenant_id=? AND status='completed' AND completed_on BETWEEN ? AND ? GROUP BY vehicle_id",[$t,$from,$to])->fetchAll() as $r)$out[]=['vehicle_id'=>$r['vehicle_id'],'jobs'=>$r['jobs'],'historical_cost'=>$r['cost'],'simple_30_day_baseline'=>money((int)round(cents($r['cost'])*30/$days))];return $out;
    }
    if($name==='lease_forecast'){
        foreach(query("SELECT * FROM contracts WHERE tenant_id=? AND status='active' AND kind IN('lease','subscription')",[$t])->fetchAll() as $c){$d=$c['next_bill_date'];$n=0;$months=0;
            while($d&&$d<= $to&&$d<substr($c['ends_at'],0,10)&&$months++<120){if($d>=$from&&!one("SELECT id FROM subscription_pauses WHERE tenant_id=? AND contract_id=? AND status='approved' AND starts_on<=? AND ends_on>?",[$t,$c['id'],$d,$d]))$n++;$d=(new DateTimeImmutable($d))->modify('+1 month')->format('Y-m-d');}
            $out[]=['contract'=>$c['id'],'kind'=>$c['kind'],'forecast_billable_months'=>$n,'current_monthly_rate'=>$c['period_rate'],'projected_net_revenue'=>money($n*cents($c['period_rate']))];}return $out;
    }
    if($name==='collection_targets'){
        foreach(query("SELECT * FROM collection_targets WHERE tenant_id=? AND status='approved' AND starts_on<=? AND ends_on>=?",[$t,$to,$from])->fetchAll() as $r){
            $actual=cents(one("SELECT COALESCE(SUM(p.amount),0) n FROM payments p JOIN invoices i ON i.tenant_id=p.tenant_id AND i.id=p.invoice_id WHERE p.tenant_id=? AND i.branch_id=? AND p.status='posted' AND p.received_on BETWEEN ? AND ?",[$t,$r['branch_id'],$r['starts_on'],$r['ends_on']])['n']);
            $rev=cents(one("SELECT COALESCE(SUM(c.amount),0) n FROM chargebacks c JOIN payments p ON p.tenant_id=c.tenant_id AND p.id=c.payment_id JOIN invoices i ON i.tenant_id=p.tenant_id AND i.id=p.invoice_id WHERE c.tenant_id=? AND i.branch_id=? AND c.status='posted' AND c.posting_on BETWEEN ? AND ?",[$t,$r['branch_id'],$r['starts_on'],$r['ends_on']])['n']);$actual-=$rev;
            $out[]=['branch_id'=>$r['branch_id'],'target_from'=>$r['starts_on'],'target_to'=>$r['ends_on'],'target'=>$r['amount'],'net_direct_receipts'=>plus_signed($actual),'attainment_percent'=>round(100*$actual/cents($r['amount']),1)];}return $out;
    }
    if($name==='labour'){
        foreach(query("SELECT l.*,e.name FROM technician_logs l JOIN employees e ON e.tenant_id=l.tenant_id AND e.id=l.employee_id WHERE l.tenant_id=? AND l.status='approved' AND l.starts_at>=? AND l.ends_at<=?",[$t,$start,$end])->fetchAll() as $l){$hours=(strtotime($l['ends_at'])-strtotime($l['starts_at']))/3600;$out[]=['employee'=>$l['name'],'job'=>$l['work_order_id'],'hours'=>round($hours,2),'labour_cost'=>money((int)round($hours*cents($l['hourly_rate'])))];}return $out;
    }
    if($name==='retention')return query("SELECT c.name,COUNT(a.id) agreement_count,CASE WHEN COUNT(a.id)>1 THEN 'Repeat' ELSE 'Single' END segment FROM contracts a JOIN customers c ON c.tenant_id=a.tenant_id AND c.id=a.customer_id WHERE a.tenant_id=? AND a.status IN('active','returned','closed') AND a.starts_at BETWEEN ? AND ? GROUP BY c.id,c.name",[$t,$start,$end])->fetchAll();
    if($name==='sales_forecast'){
        $days=max(1,(int)((strtotime($to)-strtotime($from))/86400)+1);foreach(query("SELECT branch_id,COUNT(*) n FROM reservations WHERE tenant_id=? AND status IN('confirmed','checked_out') AND starts_at BETWEEN ? AND ? GROUP BY branch_id",[$t,$start,$end])->fetchAll() as $r)$out[]=['branch_id'=>$r['branch_id'],'observed_bookings'=>$r['n'],'observed_days'=>$days,'simple_next_30_day_volume'=>round($r['n']*30/$days,1)];return $out;
    }
    if($name==='geofence_alerts')return query("SELECT a.reading_id,g.name,v.plate,r.recorded_at,a.distance_m,g.radius_m FROM geofence_alerts a JOIN geofences g ON g.tenant_id=a.tenant_id AND g.id=a.geofence_id JOIN location_readings r ON r.tenant_id=a.tenant_id AND r.id=a.reading_id JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE a.tenant_id=? AND r.recorded_at BETWEEN ? AND ? ORDER BY r.recorded_at DESC",[$t,$start,$end])->fetchAll();
    if($name==='fraud_flags'){
        foreach(query("SELECT reference,COUNT(*) n FROM payments WHERE tenant_id=? AND status='posted' AND received_on BETWEEN ? AND ? GROUP BY reference HAVING COUNT(*)>1",[$t,$from,$to])->fetchAll() as $r)$out[]=['reason'=>'Repeated receipt reference (review; not proof of fraud)','reference'=>$r['reference'],'count'=>$r['n']];
        foreach(query("SELECT p.reference,COUNT(*) n FROM chargebacks c JOIN payments p ON p.tenant_id=c.tenant_id AND p.id=c.payment_id WHERE c.tenant_id=? AND c.posting_on BETWEEN ? AND ? AND c.status='posted' GROUP BY p.reference",[$t,$from,$to])->fetchAll() as $r)$out[]=['reason'=>'Card chargeback (review)','reference'=>$r['reference'],'count'=>$r['n']];return $out;
    }
    if($name==='chargebacks')return query("SELECT c.reference,p.reference payment_reference,c.amount,c.fee,c.posting_on,c.status FROM chargebacks c JOIN payments p ON p.tenant_id=c.tenant_id AND p.id=c.payment_id WHERE c.tenant_id=? AND c.posting_on BETWEEN ? AND ?",[$t,$from,$to])->fetchAll();
    return [];
}
