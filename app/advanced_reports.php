<?php
declare(strict_types=1);
require_once __DIR__.'/reports.php';
function advanced_report_catalog(): array {
    // PII, document references, financial secrets and arbitrary SQL are excluded.
    return [
      'reservations'=>['id','branch_id','vehicle_id','customer_id','starts_at','ends_at','status','channel'],
      'contracts'=>['id','branch_id','vehicle_id','customer_id','kind','starts_at','ends_at','status','rate_total','period_rate'],
      'vehicles'=>['id','branch_id','group_id','plate','make','model','model_year','odometer','status','service_due_date'],
      'invoices'=>['id','branch_id','customer_id','contract_id','issued_on','due_on','subtotal','tax_percent','status'],
      'work_orders'=>['id','vehicle_id','kind','scheduled_on','completed_on','estimated_cost','actual_cost','status'],
      'trips'=>['id','branch_id','vehicle_id','driver_id','starts_at','ends_at','quoted_amount','status'],
      'purchase_orders'=>['id','vendor_id','branch_id','quantity','unit_cost','expected_on','status'],
      'collections'=>['id','customer_id','invoice_id','status','next_follow_up','promise_date','promise_amount'],
      'garage_slots'=>['id','bay_id','work_order_id','starts_at','ends_at','status'],
      'lease_offers'=>['id','customer_id','vehicle_id','kind','starts_on','months','monthly_quote','total_quote','status'],
      'loyalty_entries'=>['id','customer_id','invoice_id','kind','points','status']
    ];
}
function advanced_custom_report(array $u,string $module,array $columns,string $status,string $sort,int $limit=500): array {
    $catalog=advanced_report_catalog();must(isset($catalog[$module])&&permit($u,$module),'Report unavailable.');
    must(count($columns)>0&&count($columns)<=20&&count(array_unique($columns))===count($columns)&&!array_diff($columns,$catalog[$module]),'Select permitted columns only.');
    must(in_array($sort,$catalog[$module],true),'Invalid sort column.');
    $args=[$u['tenant_id']];$q='SELECT '.implode(',',$columns).' FROM '.$module.' WHERE tenant_id=?';if($status!==''){must(in_array($status,spec($module)['states'],true),'Invalid status.');$q.=' AND status=?';$args[]=$status;}
    $limit=max(1,min(1000,$limit));return query($q.' ORDER BY '.$sort.' DESC,id DESC LIMIT '.$limit,$args)->fetchAll();
}
function advanced_customer_statement(array $u,int $customer): array {
    must(in_array($u['role'],['admin','finance','credit','auditor'],true),'Financial report access required.');row_for($u,'customers',$customer);
    $out=[];foreach(query("SELECT * FROM invoices WHERE tenant_id=? AND customer_id=? AND status IN('posted','paid','credited','written_off') ORDER BY issued_on,id LIMIT 1000",[$u['tenant_id'],$customer]) as $i){
      $out[]=['invoice'=>$i['id'],'issued_on'=>$i['issued_on'],'due_on'=>$i['due_on'],'gross'=>money(invoice_total($i)),'receipts'=>money(posted_sum($u,'payments','invoice_id',(int)$i['id'])),'chargebacks'=>money(max_reversed($u,(int)$i['id'])),'credits'=>money(posted_sum($u,'credit_notes','invoice_id',(int)$i['id'])),'deposits'=>money(posted_sum($u,'deposit_allocations','invoice_id',(int)$i['id'])),'advances'=>money(posted_sum($u,'advance_allocations','invoice_id',(int)$i['id'])),'writeoffs'=>money(posted_sum($u,'bad_debts','invoice_id',(int)$i['id'])),'outstanding'=>money(invoice_balance($u,$i))];
    }return $out;
}
function advanced_loyalty_balance(array $u,int $customer): array {
    must(in_array($u['role'],['admin','sales','auditor'],true),'Loyalty report access required.');row_for($u,'customers',$customer);
    $r=one("SELECT COALESCE(SUM(CASE WHEN kind='earn' THEN points ELSE -points END),0) balance FROM loyalty_entries WHERE tenant_id=? AND customer_id=? AND status='posted'",[$u['tenant_id'],$customer]);return [['customer_id'=>$customer,'points_balance'=>(int)$r['balance']]];
}
