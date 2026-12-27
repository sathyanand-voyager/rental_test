<?php
declare(strict_types=1);
require_once __DIR__.'/advanced_reports.php';
require_once __DIR__.'/enterprise_max_reports.php';
function plus_report_options(): array {return array_merge(max_report_options(),[
'management'=>['Management performance',['admin','finance','auditor']],
'operations'=>['Rental operations',['admin','operations','sales','auditor']],
'fleet'=>['Fleet operating contribution',['admin','operations','finance','auditor']],
'fuel'=>['Fuel consumption',['admin','operations','workshop','finance','auditor']],
'workshop'=>['Workshop performance',['admin','workshop','operations','auditor']],
'collections'=>['Collections and credit exposure',['admin','credit','finance','auditor']],
'budget'=>['Operating budget variance',['admin','finance','auditor']],
'supplier'=>['Supplier quote comparison',['admin','workshop','finance','auditor']],
'residual'=>['Residual and disposal estimates',['admin','operations','finance','auditor']],
'drivers'=>['Driver activity dashboard',['admin','operations','auditor']],
'sales'=>['Sales pipeline and renewals',['admin','sales','operations','auditor']],
'service'=>['Customer service status',['admin','operations','sales','workshop','auditor']],
'bank'=>['Unmatched bank receipts and suggestions',['admin','finance','auditor']],
'login'=>['Known-user sign-in activity',['admin','auditor']],
'advance'=>['Unallocated customer receipts',['admin','finance','credit','auditor']],
'cash'=>['Cash and bank journal movement',['admin','finance','auditor']]
]);}
function plus_signed(int $v): string{return ($v<0?'-':'').money(abs($v));}
function plus_count(array $u,string $table,string $status='',?string $dateField=null,string $from='',string $to=''): int {
    $s=spec($table);$q="SELECT COUNT(*) n FROM $table WHERE tenant_id=?";$a=[$u['tenant_id']];
    if($status!==''){must(in_array($status,$s['states'],true),'Invalid report status.');$q.=' AND status=?';$a[]=$status;}
    if($dateField!==null){must(isset($s['fields'][$dateField]),'Invalid date field.');$q.=" AND $dateField>=? AND $dateField<=?";$a[]=$from;$a[]=$to;}return (int)one($q,$a)['n'];
}
function plus_report(array $u,string $name,string $from,string $to): array {
    $o=plus_report_options()[$name]??null;must($o!==null&&in_array($u['role'],$o[1],true),'Report access denied.');
    $from=clean_value([],['type'=>'date','required'=>true,'label'=>'From'],$from);$to=clean_value([],['type'=>'date','required'=>true,'label'=>'To'],$to);must($from<=$to,'Invalid report range.');$t=$u['tenant_id'];$start=$from.' 00:00:00';$end=$to.' 23:59:59';$out=[];
    if(isset(max_report_options()[$name]))return max_report($u,$name,$from,$to);
    if($name==='management'||$name==='cash'){
       $rows=query("SELECT a.code,a.name,a.account_class,COALESCE(SUM(l.debit),0) debit,COALESCE(SUM(l.credit),0) credit FROM journal_lines l JOIN journal_headers h ON h.tenant_id=l.tenant_id AND h.id=l.journal_id JOIN ledger_accounts a ON a.tenant_id=l.tenant_id AND a.id=l.account_id WHERE l.tenant_id=? AND h.posted_on BETWEEN ? AND ? GROUP BY a.code,a.name,a.account_class",[$t,$from,$to])->fetchAll();$rev=0;$exp=0;
       foreach($rows as $r){$d=cents($r['debit']);$c=cents($r['credit']);if($name==='cash'&&in_array($r['code'],['1000','1010'],true))$out[]=['account'=>$r['name'],'inflow'=>money($d),'outflow'=>money($c),'net_movement'=>plus_signed($d-$c)];if($r['account_class']==='revenue')$rev+=$c-$d;if($r['account_class']==='expense')$exp+=$d-$c;}
       return $name==='cash'?$out:[['period_revenue'=>plus_signed($rev),'period_expense'=>plus_signed($exp),'ledger_operating_result'=>plus_signed($rev-$exp),'currency'=>$u['currency']]];
    }
    if($name==='operations'){
       foreach(['reservations','contracts','trips'] as $m)foreach(spec($m)['states'] as $s)$out[]=['workflow'=>$m,'state'=>$s,'scheduled_start_in_period'=>plus_count($u,$m,$s,'starts_at',$start,$end)];
       $out[]=['workflow'=>'contracts','state'=>'overdue now','scheduled_start_in_period'=>(int)one("SELECT COUNT(*) n FROM contracts WHERE tenant_id=? AND status='active' AND ends_at<?",[$t,date('Y-m-d H:i:s')])['n']];return $out;
    }
    if($name==='fleet'){
       foreach(query("SELECT id,plate,status,odometer FROM vehicles WHERE tenant_id=?",[$t])->fetchAll() as $v){
        $rev=one("SELECT COALESCE(SUM(i.subtotal),0) n FROM invoices i JOIN contracts c ON c.tenant_id=i.tenant_id AND c.id=i.contract_id WHERE i.tenant_id=? AND c.vehicle_id=? AND i.status IN('posted','paid','credited','written_off') AND i.issued_on BETWEEN ? AND ?",[$t,$v['id'],$from,$to]);
        $exp=one("SELECT COALESCE(SUM(amount),0) n FROM expenses WHERE tenant_id=? AND vehicle_id=? AND status='posted' AND expense_on BETWEEN ? AND ?",[$t,$v['id'],$from,$to]);
        $busy=one("SELECT COUNT(*) n FROM contracts WHERE tenant_id=? AND vehicle_id=? AND status IN('active','returned','closed') AND starts_at<=? AND ends_at>=?",[$t,$v['id'],$end,$start]);
        $out[]=['vehicle'=>$v['plate'],'state'=>$v['status'],'odometer'=>$v['odometer'],'agreements_intersecting_period'=>$busy['n'],'net_billed_before_credits'=>$rev['n'],'posted_direct_expense'=>$exp['n'],'gross_contribution_before_credit_depreciation'=>plus_signed(cents($rev['n'])-cents($exp['n']))];}return $out;
    }
    if($name==='fuel'){
       foreach(query("SELECT l.*,v.plate FROM fuel_logs l JOIN vehicles v ON v.tenant_id=l.tenant_id AND v.id=l.vehicle_id WHERE l.tenant_id=? AND l.status='posted' AND recorded_on BETWEEN ? AND ? ORDER BY l.vehicle_id,l.recorded_on,l.odometer,l.id",[$t,$from,$to])->fetchAll() as $r){$prev=one("SELECT odometer FROM fuel_logs WHERE tenant_id=? AND vehicle_id=? AND status='posted' AND odometer<? ORDER BY odometer DESC LIMIT 1",[$t,$r['vehicle_id'],$r['odometer']]);$km=$prev?max(0,(int)$r['odometer']-(int)$prev['odometer']):0;$out[]=['vehicle'=>$r['plate'],'date'=>$r['recorded_on'],'litres'=>$r['litres'],'cost'=>$r['total_cost'],'km_since_prior_lower_reading'=>$km,'indicated_litres_per_100km'=>$km?round((float)$r['litres']*100/$km,2):null];}return $out;
    }
    if($name==='workshop')return query("SELECT technician,COUNT(*) jobs,COALESCE(SUM(estimated_cost),0) estimate,COALESCE(SUM(actual_cost),0) actual FROM work_orders WHERE tenant_id=? AND status='completed' AND completed_on BETWEEN ? AND ? GROUP BY technician",[$t,$from,$to])->fetchAll();
    if($name==='collections'){
       foreach(query("SELECT id,name,credit_limit FROM customers WHERE tenant_id=? AND kind='corporate'",[$t])->fetchAll() as $c){$out[]=['customer'=>$c['name'],'base_limit'=>$c['credit_limit'],'effective_limit'=>money(plus_credit_limit($u,$c)),'current_exposure'=>money(credit_exposure($u,(int)$c['id']))];}return $out;
    }
    if($name==='budget'){
       foreach(query("SELECT b.*,br.name branch FROM branch_budgets b JOIN branches br ON br.tenant_id=b.tenant_id AND br.id=b.branch_id WHERE b.tenant_id=? AND b.status='approved' AND b.starts_on<=? AND b.ends_on>=?",[$t,$to,$from])->fetchAll() as $b){
        $x=one("SELECT COALESCE(SUM(amount),0) n FROM expenses WHERE tenant_id=? AND branch_id=? AND category=? AND status='posted' AND expense_on BETWEEN ? AND ?",[$t,$b['branch_id'],$b['category'],$b['starts_on'],$b['ends_on']]);$out[]=['branch'=>$b['branch'],'category'=>$b['category'],'budget_from'=>$b['starts_on'],'budget_to'=>$b['ends_on'],'budget'=>$b['amount'],'actual'=>$x['n'],'remaining'=>plus_signed(cents($b['amount'])-cents($x['n']))];}return $out;
    }
    if($name==='supplier')return query("SELECT p.sku,v.name supplier,q.reference,q.unit_cost,q.quantity,q.delivery_on,q.valid_until,q.status FROM supplier_quotes q JOIN parts p ON p.tenant_id=q.tenant_id AND p.id=q.part_id JOIN vendors v ON v.tenant_id=q.tenant_id AND v.id=q.vendor_id WHERE q.tenant_id=? AND q.valid_until>=? ORDER BY p.sku,q.unit_cost,q.delivery_on",[$t,$from])->fetchAll();
    if($name==='residual')return query("SELECT v.plate,v.purchase_cost,r.valued_on,r.market_value,r.source,r.status FROM residual_valuations r JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE r.tenant_id=? AND r.valued_on BETWEEN ? AND ? ORDER BY v.plate,r.valued_on DESC",[$t,$from,$to])->fetchAll();
    if($name==='drivers')return query("SELECT d.name,COUNT(*) trip_count,COALESCE(SUM(t.quoted_amount),0) quoted_revenue FROM trips t JOIN drivers d ON d.tenant_id=t.tenant_id AND d.id=t.driver_id WHERE t.tenant_id=? AND t.status='completed' AND t.ends_at BETWEEN ? AND ? GROUP BY d.name ORDER BY trip_count DESC",[$t,$start,$end])->fetchAll();
    if($name==='sales'){foreach(['leads','renewal_proposals','lease_offers','proforma_invoices'] as $m)foreach(spec($m)['states'] as $s)$out[]=['workflow'=>$m,'state'=>$s,'current_count'=>plus_count($u,$m,$s)];return $out;}
    if($name==='service'){foreach(['tickets','service_calls','incidents','warranty_claims'] as $m)foreach(spec($m)['states'] as $s)$out[]=['workflow'=>$m,'state'=>$s,'current_count'=>plus_count($u,$m,$s)];return $out;}
    if($name==='bank'){
       foreach(query("SELECT * FROM bank_lines WHERE tenant_id=? AND status='unmatched' AND received_on BETWEEN ? AND ?",[$t,$from,$to])->fetchAll() as $b){$c=query("SELECT p.id,p.reference FROM payments p WHERE p.tenant_id=? AND p.status='posted' AND p.method<>'cash' AND p.amount=? AND p.received_on=? AND NOT EXISTS(SELECT 1 FROM bank_lines x WHERE x.tenant_id=p.tenant_id AND x.payment_id=p.id AND x.status='matched') ORDER BY p.id",[$t,$b['amount'],$b['received_on']])->fetchAll();$out[]=['bank_line'=>$b['id'],'reference'=>$b['reference'],'amount'=>$b['amount'],'candidate_count'=>count($c),'candidate_payment_ids'=>implode(',',array_column($c,'id'))];}return $out;
    }
    if($name==='login')return query("SELECT u.display_name,l.outcome,l.logged_at FROM login_activity l JOIN users u ON u.id=l.user_id AND u.tenant_id=l.tenant_id WHERE l.tenant_id=? AND l.logged_at BETWEEN ? AND ? ORDER BY l.id DESC LIMIT 1000",[$t,$start,$end])->fetchAll();
    if($name==='advance'){foreach(query("SELECT * FROM advance_receipts WHERE tenant_id=? AND status='posted' ORDER BY received_on",[$t])->fetchAll() as $r)$out[]=['receipt'=>$r['reference'],'customer_id'=>$r['customer_id'],'received_on'=>$r['received_on'],'original'=>$r['amount'],'unallocated'=>money(plus_advance_remaining($u,$r))];return $out;}
    return [];
}
function plus_bank_import(array $u,string $csv): int {
    must(in_array($u['role'],['admin','finance'],true),'Finance access required.');must(strlen($csv)<=200000,'CSV too large.');$f=fopen('php://temp','r+');fwrite($f,$csv);rewind($f);
    $header=fgetcsv($f);must($header===['reference','received_on','amount'],'Expected exact CSV header: reference,received_on,amount.');$rows=[];
    while(($r=fgetcsv($f))!==false){if($r===[null])continue;must(count($r)===3&&count($rows)<1000,'Invalid CSV or too many rows.');$d=[];foreach(['reference','received_on','amount'] as $idx=>$k)$d[$k]=clean_value($u,spec('bank_lines')['fields'][$k],$r[$idx]);must(cents($d['amount'])>0,'Only positive bank receipt lines supported.');$rows[]=$d;}
    fclose($f);return tx(function()use($u,$rows){$n=0;one('SELECT id FROM tenants WHERE id=? FOR UPDATE',[$u['tenant_id']]);foreach($rows as $r){$prior=one('SELECT * FROM bank_lines WHERE tenant_id=? AND reference=?',[$u['tenant_id'],$r['reference']]);if($prior){must($prior['received_on']===$r['received_on']&&cents($prior['amount'])===cents($r['amount']),'Duplicate reference with different amount/date.');continue;}insert_internal($u,'bank_lines',$r);$n++;}return $n;});
}
