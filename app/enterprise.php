<?php
declare(strict_types=1);
/**
 * Accounting and operational extensions. Called inside the existing action transaction.
 * Journal source keys are unique per tenant. No posting is made unless all entries balance.
 */
function system_accounts(): array {
    return [
      '1000'=>['Cash','asset'],'1010'=>['Bank / clearing','asset'],'1100'=>['Accounts receivable','asset'],
      '1200'=>['Inventory','asset'],'1300'=>['Fixed assets','asset'],'1310'=>['Accumulated depreciation','asset'],
      '1400'=>['Input tax recoverable','asset'],'2000'=>['Accounts payable','liability'],
      '2100'=>['Customer deposits','liability'],'2110'=>['Unallocated advance receipts','liability'],'2200'=>['Output tax payable','liability'],
      '3000'=>['Opening equity','equity'],'4000'=>['Mobility revenue','revenue'],
      '4010'=>['Sales credits','revenue'],'4020'=>['Warranty recoveries','revenue'],'4030'=>['Asset sale gains','revenue'],'5000'=>['Operating expenses','expense'],'5100'=>['Depreciation expense','expense'],'5200'=>['Bad debt expense','expense'],'5300'=>['Asset sale losses','expense'],'5400'=>['Card dispute fees','expense']
    ];
}
function system_chart(array $u): void {
    // Tenant row lock serializes chart and journal changes.
    one('SELECT id FROM tenants WHERE id=? FOR UPDATE',[$u['tenant_id']]);
    foreach(system_accounts() as $code=>$a) {
        $r=one('SELECT id,account_class FROM ledger_accounts WHERE tenant_id=? AND code=?',[$u['tenant_id'],(string)$code]);
        if(!$r)insert_internal($u,'ledger_accounts',['code'=>(string)$code,'name'=>$a[0],'account_class'=>$a[1]],'active');
        else must($r['account_class']===$a[1],'System chart code is mapped to an incompatible account.');
    }
}
function accounting_period(array $u,string $date): void {
    $r=one('SELECT * FROM financial_periods WHERE tenant_id=? AND starts_on<=? AND ends_on>=? AND status=\'open\' FOR UPDATE',[$u['tenant_id'],$date,$date]);
    must($r!==null,'Open an accounting period covering the posting date.');
}
function cash_account(string $method): string {return $method==='cash'?'1000':'1010';}
function ledger_post(array $u,string $key,string $date,string $description,array $legs): int {
    must(count($legs)>=2,'Journal needs at least two lines.');
    system_chart($u);accounting_period($u,$date);
    $prior=one('SELECT id FROM journal_headers WHERE tenant_id=? AND source_key=?',[$u['tenant_id'],$key]);
    must(!$prior,'Source transaction already posted.');
    $d=0;$c=0;$resolved=[];
    foreach($legs as $leg){
        [$code,$debit,$credit]=$leg;must(is_int($debit)&&is_int($credit)&&$debit>=0&&$credit>=0&&(($debit>0)!==($credit>0)),'Invalid debit/credit line.');
        $a=one('SELECT id FROM ledger_accounts WHERE tenant_id=? AND code=? AND status=\'active\'',[$u['tenant_id'],(string)$code]);must($a!==null,'Account is not available.');
        $d+=$debit;$c+=$credit;$resolved[]=[$a['id'],$debit,$credit];
    }
    must($d===$c&&$d>0,'Unbalanced journal.');
    query('INSERT INTO journal_headers(tenant_id,source_key,posted_on,description,created_by) VALUES(?,?,?,?,?)',[$u['tenant_id'],$key,$date,$description,$u['id']]);
    $id=(int)db()->lastInsertId();
    foreach($resolved as $leg)query('INSERT INTO journal_lines(tenant_id,journal_id,account_id,debit,credit) VALUES(?,?,?,?,?)',[$u['tenant_id'],$id,$leg[0],money($leg[1]),money($leg[2])]);
    audit($u,'journal_headers',$id,'post',['source'=>$key]);return $id;
}
function posted_sum(array $u,string $table,string $fk,int $id): int {
    // Called only with fixed internal table/column pairs.
    $allowed=['payments'=>'invoice_id','credit_notes'=>'invoice_id','deposit_allocations'=>'invoice_id','advance_allocations'=>'invoice_id','bad_debts'=>'invoice_id','supplier_payments'=>'supplier_bill_id'];
    must(($allowed[$table]??'')===$fk,'Invalid aggregate.');
    $x=one("SELECT COALESCE(SUM(amount),0) total FROM $table WHERE tenant_id=? AND $fk=? AND status='posted'",[$u['tenant_id'],$id]);return cents($x['total']);
}
function deposit_remaining(array $u,int $id): int {
    $d=row_for($u,'deposits',$id,true);$x=one("SELECT COALESCE(SUM(amount),0) total FROM deposit_allocations WHERE tenant_id=? AND deposit_id=? AND status='posted'",[$u['tenant_id'],$id]);
    return max(0,cents($d['amount'])-cents($x['total']));
}
function bill_balance(array $u,array $bill): int{return max(0,invoice_total($bill)-posted_sum($u,'supplier_payments','supplier_bill_id',(int)$bill['id']));}
function settle_invoice_state(array $u,array $i,int $amount,string $state='paid'): void {
    $balance=invoice_balance($u,$i);must($amount>0&&$amount<=$balance,'Amount exceeds invoice outstanding.');
    if($amount===$balance)patch_internal($u,'invoices',(int)$i['id'],['status'=>$state]);
}
function enterprise_validation(array $u,string $m,array $r,?int $id): void {
    if($m==='financial_periods'){
        one('SELECT id FROM tenants WHERE id=? FOR UPDATE',[$u['tenant_id']]);
        must(!one('SELECT id FROM financial_periods WHERE tenant_id=? AND id<>? AND starts_on<=? AND ends_on>=? LIMIT 1',[$u['tenant_id'],$id??0,$r['ends_on'],$r['starts_on']]),'Accounting periods cannot overlap.');
    }
    if($m==='ledger_accounts'){
        must((bool)preg_match('/^[0-9A-Za-z_-]{1,20}$/D',$r['code']),'Account code invalid.');
        if(isset(system_accounts()[$r['code']]))must($r['account_class']===system_accounts()[$r['code']][1],'Reserved system account classification.');
    }
    if($m==='fixed_assets'){must(cents($r['cost'])>0&&cents($r['cost'])>=cents($r['residual'])&&(int)$r['useful_months']>0,'Invalid depreciation basis.');}
    if(in_array($m,['manual_journals','supplier_payments','credit_notes','deposit_allocations'],true))must(cents($r['amount'])>0,'Amount must be positive.');
    if($m==='depreciations')must(substr($r['period_on'],8,2)==='01','Use first day of depreciation month.');
    if($m==='manual_journals')must($r['debit_account_id']!=$r['credit_account_id'],'Debit and credit accounts must differ.');
    if($m==='supplier_bills'&&$r['purchase_order_id']){
        $po=row_for($u,'purchase_orders',(int)$r['purchase_order_id']);
        must($po['vendor_id']===$r['vendor_id']&&$po['branch_id']===$r['branch_id']&&$po['status']==='received','PO must be received and match vendor and branch.');
    }
}
function enterprise_action(array $u,string $m,array $r,string $a,string &$target): void {
    $id=(int)$r['id'];
    if($m==='financial_periods'&&$a==='close'){
        one('SELECT id FROM tenants WHERE id=? FOR UPDATE',[$u['tenant_id']]);
        must(date('Y-m-d')>$r['ends_on'],'Period has not ended.');
    }
    if($m==='invoices'&&$a==='post'){
        $subtotal=cents($r['subtotal']);$tax=invoice_total($r)-$subtotal;
        $legs=[['1100',$subtotal+$tax,0],['4000',0,$subtotal]];if($tax)$legs[]=['2200',0,$tax];
        ledger_post($u,'invoice-'.$id,$r['issued_on'],'Customer invoice #'.$id,$legs);
    }
    if($m==='payments'&&$a==='post'){
        $v=cents($r['amount']);ledger_post($u,'receipt-'.$id,$r['received_on'],'Customer receipt #'.$id,[[cash_account($r['method']),$v,0],['1100',0,$v]]);
    }
    if($m==='deposits'&&$a==='hold'){
        $v=cents($r['amount']);must($v>0,'Deposit must be positive.');
        ledger_post($u,'deposit-'.$id,$r['received_on'],'Held customer deposit #'.$id,[[cash_account($r['method']),$v,0],['2100',0,$v]]);
    }
    if($m==='deposits'&&$a==='refund'){
        $v=deposit_remaining($u,$id);must($v>0,'No refundable balance.');
        ledger_post($u,'deposit-refund-'.$id,date('Y-m-d'),'Deposit refund record #'.$id,[['2100',$v,0],[cash_account($r['method']),0,$v]]);
    }
    if($m==='deposit_allocations'&&$a==='post'){
        $dep=row_for($u,'deposits',(int)$r['deposit_id'],true);$i=row_for($u,'invoices',(int)$r['invoice_id'],true);$v=cents($r['amount']);
        must($dep['status']==='held'&&$i['status']==='posted'&&$dep['customer_id']===$i['customer_id']&&$dep['contract_id']===$i['contract_id'],'Deposit/invoice agreement mismatch.');
        $rem=deposit_remaining($u,(int)$dep['id']);must($v<=$rem,'Deposit allocation exceeds held funds.');
        settle_invoice_state($u,$i,$v);
        if($v===$rem)patch_internal($u,'deposits',(int)$dep['id'],['status'=>'allocated']);
        ledger_post($u,'deposit-allocation-'.$id,$r['allocated_on'],'Deposit applied #'.$id,[['2100',$v,0],['1100',0,$v]]);
    }
    if($m==='credit_notes'&&$a==='post'){
        $i=row_for($u,'invoices',(int)$r['invoice_id'],true);must($i['status']==='posted','Credit note requires an outstanding posted invoice.');
        // Gross credit with original invoice tax proportion; rounded to tenant's three-decimal base unit.
        $gross=cents($r['amount']);$total=invoice_total($i);$net=intdiv($gross*100000+intdiv(100000+cents($i['tax_percent']),2),100000+cents($i['tax_percent']));
        $tax=$gross-$net;settle_invoice_state($u,$i,$gross,'credited');
        $legs=[['4010',$net,0],['1100',0,$gross]];if($tax)$legs[]=['2200',$tax,0];if($net===0)array_shift($legs);
        ledger_post($u,'credit-note-'.$id,$r['issued_on'],'Customer credit note #'.$id,$legs);
    }
    if($m==='supplier_bills'&&$a==='post'){
        if($r['purchase_order_id']) {
            row_for($u,'purchase_orders',(int)$r['purchase_order_id'],true);
            must(!one("SELECT id FROM supplier_bills WHERE tenant_id=? AND purchase_order_id=? AND status IN('posted','paid') AND id<>?",[$u['tenant_id'],$r['purchase_order_id'],$id]),'PO already billed.');
        }
        $net=cents($r['subtotal']);must($net>0,'Bill needs positive subtotal.');$tax=invoice_total($r)-$net;
        $account='5000'; if($r['purchase_order_id']){$po=row_for($u,'purchase_orders',(int)$r['purchase_order_id']);if($po['part_id'])$account='1200';}
        $legs=[[$account,$net,0],['2000',0,$net+$tax]];if($tax)$legs[]=['1400',$tax,0];ledger_post($u,'supplier-bill-'.$id,$r['issued_on'],'Supplier bill #'.$id,$legs);
    }
    if($m==='supplier_payments'&&$a==='post'){
        $b=row_for($u,'supplier_bills',(int)$r['supplier_bill_id'],true);$v=cents($r['amount']);$bal=bill_balance($u,$b);
        must($b['status']==='posted'&&$v>0&&$v<=$bal,'Supplier payment exceeds amount due.');
        if($v===$bal)patch_internal($u,'supplier_bills',(int)$b['id'],['status'=>'paid']);
        ledger_post($u,'supplier-payment-'.$id,$r['paid_on'],'Supplier payment #'.$id,[['2000',$v,0],[cash_account($r['method']),0,$v]]);
    }
    if($m==='expenses'&&$a==='post'){
        $v=cents($r['amount']);ledger_post($u,'expense-'.$id,$r['expense_on'],'Cash/bank operating expense #'.$id,[['5000',$v,0],['1010',0,$v]]);
    }
    if($m==='manual_journals'&&$a==='post'){
        $d=row_for($u,'ledger_accounts',(int)$r['debit_account_id']);$c=row_for($u,'ledger_accounts',(int)$r['credit_account_id']);
        $protected=['1100','2000','2100','2110','2200','1400','1200','1300','1310'];
        must(!in_array($d['code'],$protected,true)&&!in_array($c['code'],$protected,true),'Control accounts require their dedicated transaction workflows.');
        $v=cents($r['amount']);ledger_post($u,'manual-'.$id,$r['posting_on'],$r['description'],[[$d['code'],$v,0],[$c['code'],0,$v]]);
    }
    if($m==='fixed_assets'&&$a==='activate'){
        $v=cents($r['cost']);ledger_post($u,'asset-'.$id,$r['acquired_on'],'Asset at acquisition / opening cost #'.$id,[['1300',$v,0],['3000',0,$v]]);
    }
    // Disposal GL remains deliberately blocked until a sale/asset derecognition workflow is configured.
    if($m==='fixed_assets'&&$a==='retire')throw new DomainException('Asset retirement requires approved disposal journal workflow.');
    if($m==='depreciations'&&$a==='post'){
        $f=row_for($u,'fixed_assets',(int)$r['asset_id'],true);must($f['status']==='active'&&$r['period_on']>=substr($f['acquired_on'],0,7).'-01','Asset not depreciable in this period.');
        $basis=cents($f['cost'])-cents($f['residual']);$per=intdiv($basis+(int)$f['useful_months']-1,(int)$f['useful_months']);
        $x=one("SELECT COALESCE(SUM(l.debit),0) total FROM journal_lines l JOIN journal_headers h ON h.tenant_id=l.tenant_id AND h.id=l.journal_id JOIN ledger_accounts a ON a.tenant_id=l.tenant_id AND a.id=l.account_id WHERE l.tenant_id=? AND h.source_key IN(SELECT CONCAT('dep-',id) FROM depreciations WHERE tenant_id=? AND asset_id=? AND status='posted') AND a.code='5100'",[$u['tenant_id'],$u['tenant_id'],$f['id']]);
        $v=min($per,max(0,$basis-cents($x['total'])));must($v>0,'Asset has reached residual value.');
        ledger_post($u,'dep-'.$id,$r['period_on'],'Depreciation #'.$id,[['5100',$v,0],['1310',0,$v]]);
    }
    if($m==='additional_drivers'&&$a==='activate'){
        $c=row_for($u,'contracts',(int)$r['contract_id'],true);$d=row_for($u,'drivers',(int)$r['driver_id']);
        must(in_array($c['status'],['draft','active'],true)&&$d['status']==='active'&&$d['customer_id']===$c['customer_id']&&$d['licence_expiry']>=substr($c['ends_at'],0,10),'Driver does not qualify for the agreement.');
        must(!one("SELECT id FROM additional_drivers WHERE tenant_id=? AND contract_id=? AND driver_id=? AND status='active'",[$u['tenant_id'],$c['id'],$d['id']]),'Driver already on agreement.');
        $v=cents($r['fee']);eligible($u,(int)$c['customer_id'],$v);patch_internal($u,'contracts',(int)$c['id'],['extra_charges'=>money(cents($c['extra_charges']??'0')+$v)]);
    }
    if($m==='additional_drivers'&&$a==='remove')$target='removed';
    if($m==='return_branches'&&$a==='complete'){
        $c=row_for($u,'contracts',(int)$r['contract_id'],true);must($c['status']==='active','Agreement not active.');
        must(!one("SELECT id FROM return_branches WHERE tenant_id=? AND contract_id=? AND status='completed'",[$u['tenant_id'],$c['id']]),'Return destination already agreed.');
        eligible($u,(int)$c['customer_id'],cents($r['fee']));patch_internal($u,'contracts',(int)$c['id'],['return_branch_id'=>$r['return_branch_id'],'extra_charges'=>money(cents($c['extra_charges']??'0')+cents($r['fee']))]);
    }
    if($m==='vehicle_exchanges'&&$a==='complete'){
        $c=row_for($u,'contracts',(int)$r['contract_id'],true);must($c['status']==='active'&&(int)$r['replacement_vehicle_id']!==(int)$c['vehicle_id'],'Agreement must be active and use different vehicle.');
        $old=row_for($u,'vehicles',(int)$c['vehicle_id'],true);
        $new=vehicle_available($u,array_merge($c,['vehicle_id'=>$r['replacement_vehicle_id'],'starts_at'=>date('Y-m-d H:i:s')]),'contracts',(int)$c['id']);
        must($new['status']==='available'&&$new['branch_id']===$c['branch_id']&&($new['group_id']===$old['group_id']||($r['upgrade_fee']??null)!==null),'Replacement must be available in the same branch. For another group, enter the upgrade fee (0 if free).');
        if($new['group_id']!==$old['group_id']&&cents($r['upgrade_fee'])>0){eligible($u,(int)$c['customer_id'],cents($r['upgrade_fee']));patch_internal($u,'contracts',(int)$c['id'],['extra_charges'=>money(cents($c['extra_charges']??'0')+cents($r['upgrade_fee']))]);}
        must((int)$r['old_odometer']>=(int)$c['out_odometer']&&(int)$r['new_odometer']>=(int)$new['odometer'],'Invalid replacement odometers.');
        vehicle_ready_gate($u,(int)$new['id']);
        patch_internal($u,'vehicles',(int)$old['id'],['odometer'=>$r['old_odometer'],'status'=>'available']);
        // The swapped-out car stays blocked until its repair job is closed and its readiness check passes.
        $job=insert_internal($u,'work_orders',['vehicle_id'=>$old['id'],'kind'=>'repair','description'=>'Exchanged out of agreement #'.$c['id'].': '.$r['reason'],'estimated_cost'=>'0.000','scheduled_on'=>date('Y-m-d')]);
        insert_internal($u,'vehicle_readiness',['vehicle_id'=>$old['id'],'contract_id'=>$c['id'],'cleaned'=>'no','fuel_ok'=>'no','safety_ok'=>'no','work_order_id'=>$job]);
        if($c['reservation_id'])patch_internal($u,'reservations',(int)$c['reservation_id'],['vehicle_id'=>$new['id']]);
        patch_internal($u,'vehicles',(int)$new['id'],['odometer'=>$r['new_odometer'],'status'=>'on_rent']);
        patch_internal($u,'contracts',(int)$c['id'],['vehicle_id'=>$new['id'],'out_odometer'=>$r['new_odometer'],'replacement_km'=>(int)($c['replacement_km']??0)+(int)$r['old_odometer']-(int)$c['out_odometer']]);
    }
    if($m==='booking_requests'&&$a==='approve'){
        must(!empty($r['vehicle_id']),'Select a vehicle before approval.');
        $v=vehicle_available($u,$r);must($v['group_id']===$r['group_id']&&$v['branch_id']===$r['branch_id'],'Vehicle group/branch mismatch.');
        eligible($u,(int)$r['customer_id'],0);
        insert_internal($u,'reservations',['customer_id'=>$r['customer_id'],'vehicle_id'=>$r['vehicle_id'],'branch_id'=>$r['branch_id'],'quote_id'=>null,'starts_at'=>$r['starts_at'],'ends_at'=>$r['ends_at'],'channel'=>'web','notes'=>'Portal request #'.$id],'confirmed');
    }
    if($m==='cash_sessions'&&$a==='open'){
        row_for($u,'branches',(int)$r['branch_id'],true);must(!one("SELECT id FROM cash_sessions WHERE tenant_id=? AND branch_id=? AND status='open'",[$u['tenant_id'],$r['branch_id']]),'Cash session already open.');$target='open';
    }
    if($m==='cash_sessions'&&$a==='close')must($r['closing_count']!==null&&$r['closed_on']!==null,'Enter actual cash count and close date.');
    if($m==='cash_sessions'&&$a==='close')close_cash($u,$r);
    if($m==='employees'&&$a==='deactivate')$target='inactive';
}
