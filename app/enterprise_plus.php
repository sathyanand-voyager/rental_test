<?php
declare(strict_types=1);
// Transaction hooks used exclusively by the central domain engine.
function plus_computed_fields(string $m): array {
    return array_merge(max_computed($m), ['vehicle_readiness'=>['work_order_id'],'workshop_enquiries'=>['work_order_id'],'contract_extras'=>['basis','amount'],'cash_sessions'=>['expected_cash','variance'],'reservations'=>['rental_charge','km_rate','deposit_amount','tax_rate','tax_amount','total_amount'],'debit_notes'=>['new_invoice_id'],'proforma_invoices'=>['invoice_id'],'fuel_logs'=>['expense_id'],'supplier_quotes'=>['purchase_order_id'],'renewal_proposals'=>['amendment_id'],'overtime_records'=>['overtime_minutes','overtime_amount']][$m]??[]);
}
function plus_prepare(array $u,string $m,array $r,array &$f): void {
    max_prepare($u,$m,$r,$f);
    foreach(plus_computed_fields($m) as $k)unset($f[$k]);
    $positive=['advance_receipts'=>'amount','advance_allocations'=>'amount','bad_debts'=>'amount','debit_notes'=>'net_amount','proforma_invoices'=>'subtotal','rental_charge_lines'=>'amount','credit_exceptions'=>'temporary_limit','fuel_logs'=>'total_cost','supplier_quotes'=>'unit_cost','warranty_claims'=>'claimed_amount','residual_valuations'=>'market_value','renewal_proposals'=>'monthly_rate','branch_budgets'=>'amount'];
    if(isset($positive[$m]))must(cents($r[$positive[$m]])>0,'Amount must be greater than zero.');
    if($m==='rental_fee_policies')must((int)$r['grace_minutes']<=1440&&cents($r['late_hourly'])<=1000000&&cents($r['fuel_percent_rate'])<=100000,'Rental fee policy exceeds supported cap.');
    if($m==='rental_charge_lines'){ $c=row_for($u,'contracts',(int)$r['contract_id'],true);must(in_array($c['status'],['draft','active','returned'],true),'Agreement not open for charges.');}
    if($m==='proforma_invoices'&&$r['contract_id']){$c=row_for($u,'contracts',(int)$r['contract_id']);must((int)$c['customer_id']===(int)$r['customer_id']&&(int)$c['branch_id']===(int)$r['branch_id'],'Contract/customer/branch mismatch.');}
    if($m==='credit_exceptions')must($r['valid_to']>=$r['valid_from']&&$r['valid_to']>=date('Y-m-d'),'Invalid temporary credit dates.');
    if($m==='fuel_logs')must(cents($r['litres'])>0&&cents($r['litres'])<=1000000&&$r['recorded_on']<=date('Y-m-d'),'Invalid fuel quantity or date.');
    if($m==='supplier_quotes')must((int)$r['quantity']>0&&$r['delivery_on']>=date('Y-m-d'),'Invalid order quantity or delivery date.');
    if($m==='warranty_claims')must(cents($r['approved_amount'])<=cents($r['claimed_amount']),'Approval exceeds claim.');
    if($m==='branch_budgets')must($r['starts_on']<=$r['ends_on'],'Invalid budget dates.');
    if($m==='renewal_proposals')must($r['proposed_end']>$r['current_end']&&substr($r['proposed_end'],8,2)==='01','Renewal must extend to a first-of-month boundary.');
    if($m==='overtime_records'){
       $a=row_for($u,'attendance',(int)$r['attendance_id']);must($a['status']==='approved','Approved attendance required.');
       must((int)$r['standard_minutes']<=1440&&cents($r['multiplier_percent'])>=100000&&cents($r['multiplier_percent'])<=400000,'Invalid overtime policy inputs.');
       $mins=max(0,(int)floor((strtotime($a['ends_at'])-strtotime($a['starts_at']))/60)-(int)$r['standard_minutes']);
       must($mins<=1440,'Split overtime exceeding one day.');$f['overtime_minutes']=$mins;$f['overtime_amount']=money((int)round($mins*cents($r['hourly_rate'])*cents($r['multiplier_percent'])/6000000));
    }
}
function plus_advance_remaining(array $u,array $r): int {
    $x=one("SELECT COALESCE(SUM(amount),0) n FROM advance_allocations WHERE tenant_id=? AND receipt_id=? AND status='posted'",[$u['tenant_id'],$r['id']]);
    return max(0,cents($r['amount'])-cents($x['n']));
}
function plus_credit_limit(array $u,array $c): int {
    $d=date('Y-m-d');$r=one("SELECT MAX(temporary_limit) n FROM credit_exceptions WHERE tenant_id=? AND customer_id=? AND status='approved' AND valid_from<=? AND valid_to>=?",[$u['tenant_id'],$c['id'],$d,$d]);
    return max(cents($c['credit_limit']),$r&&$r['n']!==null?cents($r['n']):0);
}
function plus_fee_snapshot(array $u,array $c,array $v): void {
    if($c['kind']!=='rental')return;
    $p=one("SELECT * FROM rental_fee_policies WHERE tenant_id=? AND branch_id=? AND group_id=? AND status='approved'",[$u['tenant_id'],$c['branch_id'],$v['group_id']]);
    if($p)query('INSERT INTO contract_fee_snapshots(tenant_id,contract_id,policy_id,grace_minutes,late_hourly,fuel_percent_rate) VALUES(?,?,?,?,?,?)',[$u['tenant_id'],$c['id'],$p['id'],$p['grace_minutes'],$p['late_hourly'],$p['fuel_percent_rate']]);
}
function plus_return_fees(array $u,array $c,array $in,string $returned): void {
    $p=one('SELECT * FROM contract_fee_snapshots WHERE tenant_id=? AND contract_id=? FOR UPDATE',[$u['tenant_id'],$c['id']]);if(!$p)return;
    $o=one("SELECT fuel_percent FROM inspections WHERE tenant_id=? AND contract_id=? AND direction='out' AND status='completed' ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$c['id']]);must($o!==null,'Outbound inspection required.');
    $late=max(0,strtotime($returned)-strtotime($c['ends_at'])-(int)$p['grace_minutes']*60);
    $l=(int)ceil($late/3600)*cents($p['late_hourly']);$f=(int)round(max(0,(float)$o['fuel_percent']-(float)$in['fuel_percent'])*cents($p['fuel_percent_rate']));
    query('UPDATE contract_fee_snapshots SET returned_at=?,late_total=?,fuel_total=? WHERE tenant_id=? AND contract_id=?',[$returned,money($l),money($f),$u['tenant_id'],$c['id']]);
}
function plus_final_fees(array $u,int $id): int {
    $p=one('SELECT late_total,fuel_total FROM contract_fee_snapshots WHERE tenant_id=? AND contract_id=?',[$u['tenant_id'],$id]);
    must(!one("SELECT id FROM rental_charge_lines WHERE tenant_id=? AND contract_id=? AND status IN('draft','submitted')",[$u['tenant_id'],$id]),'Approve or reject pending charge lines before closing.');
    $x=one("SELECT COALESCE(SUM(amount),0) n FROM rental_charge_lines WHERE tenant_id=? AND contract_id=? AND status='approved'",[$u['tenant_id'],$id]);
    return cents($x['n'])+($p?cents($p['late_total'])+cents($p['fuel_total']):0);
}
function plus_action(array $u,string $m,array $r,string $a): void {
    $id=(int)$r['id'];$t=$u['tenant_id'];
    $approval=['rental_fee_policies','rental_charge_lines','bad_debts','debit_notes','credit_exceptions','supplier_quotes','warranty_claims','residual_valuations','collection_cases','branch_budgets','overtime_records'];
    if($a==='approve'&&in_array($m,$approval,true))must((int)$r['created_by']!==(int)$u['id'],'Independent checker required.');
    if($m==='rental_fee_policies'&&$a==='approve'){row_for($u,'branches',(int)$r['branch_id'],true);must(!one("SELECT id FROM rental_fee_policies WHERE tenant_id=? AND branch_id=? AND group_id=? AND status='approved'",[$t,$r['branch_id'],$r['group_id']]),'Deactivate the previous approved fee policy.');}
    if($m==='rental_charge_lines'&&$a==='approve'){ $c=row_for($u,'contracts',(int)$r['contract_id'],true);must(in_array($c['status'],['draft','active','returned'],true),'Agreement is closed.');}
    if($m==='contracts'&&$a==='close'){foreach(query("SELECT id FROM rental_charge_lines WHERE tenant_id=? AND contract_id=? AND status='approved'",[$t,$id])->fetchAll() as $x)patch_internal($u,'rental_charge_lines',(int)$x['id'],['status'=>'billed']);}
    if($m==='advance_receipts'&&$a==='post'){row_for($u,'customers',(int)$r['customer_id'],true);$v=cents($r['amount']);ledger_post($u,'advance-'.$id,$r['received_on'],'Unallocated customer receipt #'.$id,[[cash_account($r['method']),$v,0],['2110',0,$v]]);}
    if($m==='advance_receipts'&&$a==='refund'){$v=plus_advance_remaining($u,$r);must($v>0,'No unallocated amount.');ledger_post($u,'advance-refund-'.$id,date('Y-m-d'),'Unallocated receipt refund #'.$id,[['2110',$v,0],[cash_account($r['method']),0,$v]]);}
    if($m==='advance_allocations'&&$a==='post'){
       $dep=row_for($u,'advance_receipts',(int)$r['receipt_id'],true);$i=row_for($u,'invoices',(int)$r['invoice_id'],true);$v=cents($r['amount']);
       must($dep['status']==='posted'&&$i['status']==='posted'&&(int)$dep['customer_id']===(int)$i['customer_id'],'Receipt or invoice not eligible.');$rem=plus_advance_remaining($u,$dep);must($v<=$rem,'Advance allocation exceeds remaining receipt.');
       settle_invoice_state($u,$i,$v);ledger_post($u,'advance-alloc-'.$id,$r['allocated_on'],'Advance applied #'.$id,[['2110',$v,0],['1100',0,$v]]);
       if($v===$rem)patch_internal($u,'advance_receipts',(int)$dep['id'],['status'=>'allocated']);
    }
    if($m==='bad_debts'&&$a==='post'){
       $i=row_for($u,'invoices',(int)$r['invoice_id'],true);must($i['status']==='posted','Outstanding posted invoice required.');$v=cents($r['amount']);settle_invoice_state($u,$i,$v,'written_off');
       ledger_post($u,'writeoff-'.$id,$r['posting_on'],'Bad debt write-off #'.$id,[['5200',$v,0],['1100',0,$v]]);
    }
    if($m==='debit_notes'&&$a==='post'){
       $i=row_for($u,'invoices',(int)$r['invoice_id'],true);must(in_array($i['status'],['posted','paid','credited','written_off'],true),'Posted original invoice required.');
       $customer=row_for($u,'customers',(int)$i['customer_id']);$n=insert_internal($u,'invoices',['customer_id'=>$i['customer_id'],'contract_id'=>$i['contract_id'],'branch_id'=>$i['branch_id'],'description'=>'Debit note #'.$id.': '.$r['reason'],'subtotal'=>$r['net_amount'],'tax_percent'=>$i['tax_percent'],'issued_on'=>$r['issued_on'],'due_on'=>date('Y-m-d',strtotime($r['issued_on'].' +'.(int)$customer['payment_days'].' days')),'source_key'=>'debit-note-'.$id]);
       $new=row_for($u,'invoices',$n,true);$target='posted';enterprise_action($u,'invoices',$new,'post',$target);patch_internal($u,'invoices',$n,['status'=>'posted']);lock_currency($u,$new);patch_internal($u,$m,$id,['new_invoice_id'=>$n]);event($u,'invoices.post',$n);
    }
    if($m==='proforma_invoices'&&$a==='accept'){
       must($r['valid_until']>=date('Y-m-d'),'Pro forma expired.');$c=row_for($u,'customers',(int)$r['customer_id'],true);$day=date('Y-m-d');
       $n=insert_internal($u,'invoices',['customer_id'=>$r['customer_id'],'contract_id'=>$r['contract_id'],'branch_id'=>$r['branch_id'],'description'=>'Accepted pro forma #'.$id.': '.$r['description'],'subtotal'=>$r['subtotal'],'tax_percent'=>$r['tax_percent'],'issued_on'=>$day,'due_on'=>date('Y-m-d',strtotime($day.' +'.(int)$c['payment_days'].' days')),'source_key'=>'proforma-'.$id]);patch_internal($u,$m,$id,['invoice_id'=>$n]);
    }
    if($m==='credit_exceptions'&&$a==='approve'){$c=row_for($u,'customers',(int)$r['customer_id'],true);must($c['kind']==='corporate'&&cents($r['temporary_limit'])>=cents($c['credit_limit'])&&$r['valid_to']>=date('Y-m-d'),'Invalid corporate exception.');}
    if($m==='fuel_logs'&&$a==='post'){
       $v=row_for($u,'vehicles',(int)$r['vehicle_id'],true);$n=insert_internal($u,'expenses',['branch_id'=>$v['branch_id'],'vehicle_id'=>$v['id'],'vendor_id'=>$r['vendor_id'],'category'=>'fuel','amount'=>$r['total_cost'],'expense_on'=>$r['recorded_on'],'reference'=>'FUEL-'.$id]);patch_internal($u,$m,$id,['expense_id'=>$n]);event($u,'fuel.logged',$id);
    }
    if($m==='supplier_quotes'&&$a==='complete'){
       must($r['valid_until']>=date('Y-m-d'),'Supplier quote expired.');$p=row_for($u,'parts',(int)$r['part_id'],true);
       $n=insert_internal($u,'purchase_orders',['vendor_id'=>$r['vendor_id'],'branch_id'=>$p['branch_id'],'part_id'=>$p['id'],'description'=>'Approved supplier quote #'.$id,'quantity'=>$r['quantity'],'unit_cost'=>$r['unit_cost'],'expected_on'=>$r['delivery_on']]);patch_internal($u,$m,$id,['purchase_order_id'=>$n]);
    }
    if($m==='warranty_claims'&&$a==='approve'){ $w=row_for($u,'work_orders',(int)$r['work_order_id']);must($w['status']==='completed'&&cents($r['approved_amount'])>0&&cents($r['approved_amount'])<=cents($r['claimed_amount']),'Complete repair and approve valid recovery amount.');}
    if($m==='warranty_claims'&&$a==='settle'){ $v=cents($r['approved_amount']);ledger_post($u,'warranty-'.$id,date('Y-m-d'),'Warranty recovery received in bank #'.$id,[['1010',$v,0],['4020',0,$v]]);}
    if($m==='renewal_proposals'&&$a==='accept'){
       $c=row_for($u,'contracts',(int)$r['contract_id'],true);must($c['status']==='active'&&in_array($c['kind'],['lease','subscription'],true)&&substr($c['ends_at'],0,10)===$r['current_end']&&$r['valid_until']>=date('Y-m-d'),'Renewal no longer eligible.');
       must($c['next_bill_date']&&$c['next_bill_date']>=date('Y-m-d'),'Generate due billing first.');
       $n=insert_internal($u,'lease_amendments',['contract_id'=>$c['id'],'reason'=>'renewal','effective_on'=>$c['next_bill_date'],'new_ends_on'=>$r['proposed_end'],'new_period_rate'=>$r['monthly_rate'],'notes'=>'Accepted renewal proposal #'.$id]);patch_internal($u,$m,$id,['amendment_id'=>$n]);
    }
    if($m==='collection_cases'&&$a==='approve'){ $c=row_for($u,'collections',(int)$r['collection_id'],true);$i=row_for($u,'invoices',(int)$c['invoice_id']);must($i['status']==='posted'&&invoice_balance($u,$i)>0,'No outstanding debt.');patch_internal($u,'collections',(int)$c['id'],['status'=>'escalated']);}
    if($m==='collection_cases'&&$a==='resolve')must(trim((string)$r['resolution'])!=='','Resolution required.');
    if($m==='branch_budgets'&&$a==='approve'){
       row_for($u,'branches',(int)$r['branch_id'],true);must(!one("SELECT id FROM branch_budgets WHERE tenant_id=? AND branch_id=? AND category=? AND status='approved' AND starts_on<=? AND ends_on>=?",[$t,$r['branch_id'],$r['category'],$r['ends_on'],$r['starts_on']]),'Approved budget periods cannot overlap.');
    }
}
function plus_renewal_sweep(array $u,string $today,int $days=30): int {
    must(in_array($u['role'],['admin','operations'],true),'Operations role required.');$cut=date('Y-m-d',strtotime($today.' +'.$days.' days'));$n=0;
    foreach(query("SELECT id FROM contracts WHERE tenant_id=? AND status='active' AND kind IN('lease','subscription') AND ends_at>=? AND ends_at<? ORDER BY id",[$u['tenant_id'],$today.' 00:00:00',$cut.' 00:00:00'])->fetchAll() as $x){
       $n+=tx(function()use($u,$x,$today){$c=row_for($u,'contracts',(int)$x['id'],true);if($c['status']!=='active'||!$c['period_rate'])return 0;$e=substr($c['ends_at'],0,10);
          if(one('SELECT id FROM renewal_proposals WHERE tenant_id=? AND contract_id=? AND current_end=?',[$u['tenant_id'],$c['id'],$e]))return 0;
          $end=(new DateTimeImmutable($e))->modify('+1 month')->format('Y-m-d');
          insert_internal($u,'renewal_proposals',['contract_id'=>$c['id'],'current_end'=>$e,'proposed_end'=>$end,'monthly_rate'=>$c['period_rate'],'valid_until'=>$e]);return 1;});
    }return $n;
}
function plus_approval_enforce(array $u,string $m,array $r,string $a): void {
    if($a!=='approve')return;
    $lim=one("SELECT maximum_amount FROM approval_limits WHERE tenant_id=? AND user_id=? AND module_name=? AND status='approved'",[$u['tenant_id'],$u['id'],$m]);if(!$lim)return;
    $v=0;foreach(['requested_limit','temporary_limit','amount','net_amount','total_quote','estimated_cost','purchase_cost','expected_value','approved_amount','overtime_amount','market_value'] as $k)if(isset($r[$k]))$v=max($v,cents($r[$k]));
    if(isset($r['quantity'],$r['unit_cost']))$v=max($v,(int)$r['quantity']*cents($r['unit_cost']));
    if($m==='asset_disposal_postings')$v=cents(row_for($u,'disposals',(int)$r['disposal_id'])['sale_value']??'0');
    must($v<=cents($lim['maximum_amount']),'Approval amount exceeds your configured limit.');
}
function plus_asset_and_approval_action(array $u,string $m,array $r,string $a): void {
    $t=$u['tenant_id'];$id=(int)$r['id'];
    if(in_array($m,['asset_disposal_postings','approval_limits'],true)&&$a==='approve')must((int)$r['created_by']!==(int)$u['id'],'Independent checker required.');
    if($m==='approval_limits'&&$a==='approve'){
       must(isset(specs()[$r['module_name']])&&$r['module_name']!=='approval_limits','Unknown or protected module.');must(one('SELECT id FROM users WHERE tenant_id=? AND id=? AND active=1 FOR UPDATE',[$t,$r['user_id']])!==null,'Active company user required.');must((int)$r['user_id']!==(int)$u['id'],'Do not approve your own approval limit.');
       must(!one("SELECT id FROM approval_limits WHERE tenant_id=? AND user_id=? AND module_name=? AND status='approved'",[$t,$r['user_id'],$r['module_name']]),'Deactivate existing limit first.');
    }
    if($m==='asset_disposal_postings'&&$a==='post'){
       $d=row_for($u,'disposals',(int)$r['disposal_id'],true);$f=row_for($u,'fixed_assets',(int)$r['asset_id'],true);must($d['status']==='sold'&&$f['status']==='active'&&(int)$d['vehicle_id']===(int)$f['vehicle_id'],'Sold vehicle and active matching asset required.');
       must($r['posting_on']>=$d['sale_date']&&$r['posting_on']<=date('Y-m-d'),'Invalid disposal posting date.');
       $depr=one("SELECT COALESCE(SUM(l.credit),0) n FROM journal_lines l JOIN journal_headers h ON h.tenant_id=l.tenant_id AND h.id=l.journal_id JOIN ledger_accounts a ON a.tenant_id=l.tenant_id AND a.id=l.account_id WHERE l.tenant_id=? AND a.code='1310' AND h.source_key IN(SELECT CONCAT('dep-',id) FROM depreciations WHERE tenant_id=? AND asset_id=? AND status='posted')",[$t,$t,$f['id']]);
       must(!one("SELECT id FROM depreciations WHERE tenant_id=? AND asset_id=? AND status='posted' AND period_on>?",[$t,$f['id'],$d['sale_date']]),'Depreciation after sale date must be corrected first.');
       $cost=cents($f['cost']);$acc=cents($depr['n']);$sale=cents($d['sale_value']);must($cost>0&&$acc<=$cost,'Invalid asset balance.');$gain=$sale-($cost-$acc);$legs=[['1300',0,$cost]];
       if($sale)$legs[]=['1010',$sale,0];if($acc)$legs[]=['1310',$acc,0];if($gain>0)$legs[]=['4030',0,$gain];if($gain<0)$legs[]=['5300',-$gain,0];
       ledger_post($u,'asset-sale-'.$id,$r['posting_on'],'Verified asset disposal #'.$id,$legs);patch_internal($u,'fixed_assets',(int)$f['id'],['status'=>'retired']);
    }
}
