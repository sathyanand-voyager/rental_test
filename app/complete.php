<?php
declare(strict_types=1);
// Branch tax, currency lock, cheques, tenders, forecasting, matching, schedules, call centre, fine import.

function tax_for(array $u,$branch): string {
    $b=$branch?one('SELECT tax_percent FROM branches WHERE tenant_id=? AND id=?',[$u['tenant_id'],(int)$branch]):null;
    return $b&&$b['tax_percent']!==null?(string)$b['tax_percent']:(string)$u['tax_percent'];
}
// The rate agreed on the day of posting stays on the invoice, so a reprint never changes.
function lock_currency(array $u,array $invoice): void {
    $c=row_for($u,'customers',(int)$invoice['customer_id']);if((string)($c['currency_code']??'')==='')return;
    $x=one("SELECT code,rate FROM currencies WHERE tenant_id=? AND code=? AND status='active' ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$c['currency_code']]);
    if($x)query('UPDATE invoices SET currency_code=?,fx_rate=? WHERE tenant_id=? AND id=?',[$x['code'],$x['rate'],$u['tenant_id'],$invoice['id']]);
}
function complete_validate(array $u,string $m,array $r): void {
    if($m==='payments'&&((string)($r['currency_code']??'')!==''||(string)($r['currency_amount']??'')!=='')){
        $i=row_for($u,'invoices',(int)$r['invoice_id']);
        must((string)($i['currency_code']??'')!==''&&$r['currency_code']===$i['currency_code'],'The currency must be the one locked on the invoice.');
        must(cents($r['currency_amount']??'0')>0,'Enter the amount received in that currency.');
    }
    if($m==='customers'&&!empty($r['parent_customer_id'])){$p=row_for($u,'customers',(int)$r['parent_customer_id']);must((int)$p['id']!==(int)($r['id']??0)&&empty($p['parent_customer_id']),'Choose a top-level company as parent.');}
    if($m==='cheques'){must(cents($r['amount'])>0,'Amount must be more than zero.');if(!empty($r['invoice_id']))must((int)row_for($u,'invoices',(int)$r['invoice_id'])['customer_id']===(int)$r['customer_id'],'That invoice belongs to another customer.');}
    if($m==='tender_bids'){must(row_for($u,'vehicle_tenders',(int)$r['tender_id'])['status']==='open','The tender is not open for bids.');must(cents($r['unit_price'])>0,'Price must be more than zero.');}
    if($m==='vehicle_tenders')must((int)$r['quantity']>0,'Quantity must be more than zero.');
}
function complete_action(array $u,string $m,array $r,string $a): void {
    if($m==='invoices'&&$a==='post')lock_currency($u,$r);
    if($m==='vehicle_tenders'&&$a==='award'){
        $best=null;foreach(query("SELECT * FROM tender_bids WHERE tenant_id=? AND tender_id=? AND status='submitted' ORDER BY id",[$u['tenant_id'],$r['id']])->fetchAll() as $b)if(!$best||cents($b['unit_price'])<cents($best['unit_price']))$best=$b;
        must($best!==null,'There are no bids to award.');
        foreach(query('SELECT id FROM tender_bids WHERE tenant_id=? AND tender_id=?',[$u['tenant_id'],$r['id']])->fetchAll() as $b)patch_internal($u,'tender_bids',(int)$b['id'],['status'=>(int)$b['id']===(int)$best['id']?'selected':'not_selected']);
    }
}
function complete_reports(): array {
    return ['demand_forecast'=>['Demand forecast (next 30 days)',['operations','sales']],'recommendations'=>['Suggested actions',['operations','finance','sales']],
      'bay_board'=>['Workshop bay plan (14 days)',['workshop','operations']],'three_way_match'=>['Order, receipt and bill matching',['finance','operations']],
      'lease_schedule'=>['Lease billing schedule',['finance']],'exchange_difference'=>['Currency gain and loss',['finance']]];
}
function complete_rows(array $u,string $report): ?array {
    $def=complete_reports()[$report]??null;if(!$def)return null;
    must(in_array($u['role'],array_merge(['admin','auditor'],$def[1]),true),'Permission denied.');$t=[$u['tenant_id']];$out=[];
    if($report==='demand_forecast'||$report==='recommendations'){
        $since=date('Y-m-d 00:00:00',strtotime('-90 days'));
        foreach(query("SELECT id,name FROM vehicle_groups WHERE tenant_id=? ORDER BY name",$t)->fetchAll() as $g){
            $fleet=(int)one("SELECT COUNT(*) n FROM vehicles WHERE tenant_id=? AND group_id=? AND status<>'retired'",[$u['tenant_id'],$g['id']])['n'];
            $days=0;foreach(query("SELECT r.starts_at,r.ends_at FROM reservations r JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE r.tenant_id=? AND v.group_id=? AND r.status NOT IN('draft','cancelled','no_show') AND r.ends_at>=? AND r.starts_at<=?",[$u['tenant_id'],$g['id'],$since,date('Y-m-d H:i:s')])->fetchAll() as $b)
                $days+=max(0,(int)ceil((min(time(),strtotime($b['ends_at']))-max(strtotime($since),strtotime($b['starts_at'])))/86400));
            $need=(int)ceil($days/90);$use=$fleet?min(100,(int)round($days*100/($fleet*90))):0;
            if($report==='demand_forecast')$out[]=['vehicle group'=>$g['name'],'fleet'=>$fleet,'rented days (last 90)'=>$days,'expected rental days (next 30)'=>(int)round($days/3),'average vehicles needed'=>$need,'spare (+) or short (-)'=>$fleet-$need,'utilisation %'=>$use];
            elseif($fleet&&$use>=80)$out[]=['area'=>$g['name'],'finding'=>'Utilisation '.$use.'% over 90 days','suggestion'=>'Consider a higher rate or more vehicles'];
            elseif($fleet&&$use<=30)$out[]=['area'=>$g['name'],'finding'=>'Utilisation '.$use.'% over 90 days','suggestion'=>'Consider a promotion or moving or selling vehicles'];
        }
        if($report==='recommendations'){$n=(int)one("SELECT COUNT(*) n FROM invoices WHERE tenant_id=? AND status='posted' AND due_on<?",[$u['tenant_id'],date('Y-m-d')])['n'];if($n)$out[]=['area'=>'Collections','finding'=>$n.' invoices past due','suggestion'=>'Follow up from Collection priorities'];}
    }
    if($report==='bay_board'){
        foreach(query("SELECT id,name FROM garage_bays WHERE tenant_id=? AND status='active' ORDER BY name",$t)->fetchAll() as $b){
            $slots=query("SELECT s.starts_at,s.ends_at,v.plate FROM garage_slots s JOIN work_orders w ON w.tenant_id=s.tenant_id AND w.id=s.work_order_id JOIN vehicles v ON v.tenant_id=w.tenant_id AND v.id=w.vehicle_id WHERE s.tenant_id=? AND s.bay_id=? AND s.status='confirmed'",[$u['tenant_id'],$b['id']])->fetchAll();
            $row=['bay'=>$b['name']];for($i=0;$i<14;$i++){$d=date('Y-m-d',strtotime("+$i days"));$hit=[];foreach($slots as $s)if(substr($s['starts_at'],0,10)<=$d&&substr($s['ends_at'],0,10)>=$d)$hit[]=$s['plate'];$row[date('d M',strtotime($d))]=$hit?implode(', ',$hit):'free';}
            $out[]=$row;
        }
    }
    if($report==='three_way_match'){
        foreach(query("SELECT o.*,n.name vendor FROM purchase_orders o JOIN vendors n ON n.tenant_id=o.tenant_id AND n.id=o.vendor_id WHERE o.tenant_id=? AND o.status NOT IN('draft','cancelled') ORDER BY o.id DESC LIMIT 500",$t)->fetchAll() as $o){
            $ordered=(int)$o['quantity']*cents($o['unit_cost']);$billed=0;foreach(query("SELECT subtotal FROM supplier_bills WHERE tenant_id=? AND purchase_order_id=? AND status IN('posted','paid')",[$u['tenant_id'],$o['id']])->fetchAll() as $b)$billed+=cents($b['subtotal']);
            $got=$o['status']==='received';$result=!$billed?'No bill yet':(!$got?'Billed before receipt':($billed===$ordered?'Matched':'Amount differs'));
            $out[]=['order'=>$o['id'],'supplier'=>$o['vendor'],'ordered'=>money($ordered),'received'=>$got?'yes':'no','billed'=>money($billed),'result'=>$result];
        }
    }
    if($report==='lease_schedule'){
        foreach(query("SELECT k.id,k.kind,k.starts_at,k.ends_at,k.rate_total,c.name customer FROM contracts k JOIN customers c ON c.tenant_id=k.tenant_id AND c.id=k.customer_id WHERE k.tenant_id=? AND k.status='active' AND k.kind IN('lease','subscription') ORDER BY k.id LIMIT 200",$t)->fetchAll() as $k){
            $billed=[];foreach(query("SELECT issued_on,subtotal FROM invoices WHERE tenant_id=? AND contract_id=? AND status<>'void'",[$u['tenant_id'],$k['id']])->fetchAll() as $i){$mm=substr($i['issued_on'],0,7);$billed[$mm]=($billed[$mm]??0)+cents($i['subtotal']);}
            $end=substr($k['ends_at'],0,7);$now=date('Y-m');
            for($n=0,$d=strtotime(substr($k['starts_at'],0,7).'-01');$n<60&&date('Y-m',$d)<=$end;$n++,$d=strtotime('+1 month',$d)){$mm=date('Y-m',$d);$out[]=['agreement'=>$k['id'],'customer'=>$k['customer'],'month'=>$mm,'agreed charge'=>$k['rate_total'],'invoiced'=>money($billed[$mm]??0),'status'=>isset($billed[$mm])?'invoiced':($mm<=$now?'NOT INVOICED':'upcoming')];}
        }
    }
    if($report==='exchange_difference'){
        foreach(query("SELECT p.id,p.amount,p.currency_amount,p.received_on,i.id invoice,i.currency_code,i.fx_rate FROM payments p JOIN invoices i ON i.tenant_id=p.tenant_id AND i.id=p.invoice_id WHERE p.tenant_id=? AND p.status='posted' AND p.currency_amount IS NOT NULL AND i.fx_rate IS NOT NULL ORDER BY p.id DESC LIMIT 500",$t)->fetchAll() as $p){
            $book=(int)round(cents($p['currency_amount'])/(float)$p['fx_rate']);$diff=cents($p['amount'])-$book;
            $out[]=['receipt'=>$p['id'],'invoice'=>$p['invoice'],'date'=>$p['received_on'],'currency'=>$p['currency_code'],'foreign amount'=>$p['currency_amount'],'at invoice rate'=>money($book),'actually received'=>$p['amount'],'gain (+) or loss (-)'=>($diff<0?'-':'+').money(abs($diff))];
        }
    }
    return $out;
}
function call_centre_screen(array $u): void {
    must(in_array($u['role'],['admin','operations','sales','auditor'],true),'Permission denied.');$q=trim(is_string($_GET['q']??null)?$_GET['q']:'');
    echo '<div class="heading"><h1>Call centre</h1></div><form method="get" class="card"><input type="hidden" name="page" value="callcentre"><label>Caller phone, name or plate<input name="q" value="'.esc($q).'" maxlength="60" required></label><button>Find</button></form>';
    if(strlen($q)<3)return;$like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
    $rows=query("SELECT DISTINCT c.id,c.name,c.phone,c.status FROM customers c LEFT JOIN contracts k ON k.tenant_id=c.tenant_id AND k.customer_id=c.id AND k.status='active' LEFT JOIN vehicles v ON v.tenant_id=k.tenant_id AND v.id=k.vehicle_id WHERE c.tenant_id=? AND (c.name LIKE ? ESCAPE '!' OR c.phone LIKE ? ESCAPE '!' OR v.plate LIKE ? ESCAPE '!') ORDER BY c.id DESC LIMIT 10",[$u['tenant_id'],$like,$like,$like])->fetchAll();
    if(!$rows){echo '<div class="empty">No customer found. <a href="?page=module&amp;module=leads&amp;new=1">Add a lead</a></div>';return;}
    foreach($rows as $c){
        echo '<section class="card"><h2>'.esc($c['name']).' · '.esc($c['phone']).'</h2><p>Status: '.esc($c['status']).'</p>';
        foreach(query("SELECT k.id,k.ends_at,v.plate FROM contracts k JOIN vehicles v ON v.tenant_id=k.tenant_id AND v.id=k.vehicle_id WHERE k.tenant_id=? AND k.customer_id=? AND k.status='active'",[$u['tenant_id'],$c['id']])->fetchAll() as $k)
            echo '<p>On rent: '.esc($k['plate']).', agreement <a href="?page=module&amp;module=contracts&amp;id='.(int)$k['id'].'">#'.(int)$k['id'].'</a>, due '.esc($k['ends_at']).'</p>';
        echo '<p><a class="btn" href="?page=module&amp;module=tickets&amp;new=1">New ticket</a> <a class="btn secondary" href="?page=module&amp;module=incidents&amp;new=1">Report incident</a> <a class="btn secondary" href="?page=module&amp;module=customers&amp;id='.(int)$c['id'].'">Open customer</a></p></section>';
    }
}
// Authority file: CSV columns plate,reference,violation_at,amount,description. All rows are saved, or none.
function import_fines(array $u,string $csv): array {
    must(permit($u,'fines',true),'Permission denied.');must($csv!==''&&strlen($csv)<=200000,'Choose a CSV file up to 200 KB.');
    $lines=preg_split('/\r\n|\n|\r/',trim($csv));$head=array_map('trim',str_getcsv(preg_replace('/^\xEF\xBB\xBF/','',(string)array_shift($lines)),',','"','\\'));
    must($head===['plate','reference','violation_at','amount','description'],'The first line must be: plate,reference,violation_at,amount,description');must(count($lines)<=500,'Import at most 500 fines at a time.');
    return tx(function()use($u,$lines){
        $added=0;$skipped=0;foreach($lines as $n=>$line){
            if(trim($line)==='')continue;$x=str_getcsv($line,',','"','\\');must(count($x)===5,'Line '.($n+2).' needs 5 values.');
            $v=one('SELECT id FROM vehicles WHERE tenant_id=? AND plate=?',[$u['tenant_id'],trim($x[0])]);must($v!==null,'Line '.($n+2).': unknown plate '.trim($x[0]));
            if(one('SELECT id FROM fines WHERE tenant_id=? AND external_ref=?',[$u['tenant_id'],trim($x[1])])){$skipped++;continue;}
            $when=str_replace('T',' ',trim($x[2]));$k=one("SELECT id,customer_id FROM contracts WHERE tenant_id=? AND vehicle_id=? AND starts_at<=? AND ends_at>=? ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$v['id'],$when,$when]);
            save_record($u,'fines',['vehicle_id'=>$v['id'],'contract_id'=>$k['id']??null,'customer_id'=>$k['customer_id']??null,'external_ref'=>trim($x[1]),'violation_at'=>$when,'amount'=>trim($x[3]),'description'=>trim($x[4])]);$added++;
        }
        return [$added,$skipped];
    });
}
function fine_import_screen(array $u): void {
    must(permit($u,'fines',true),'Permission denied.');
    echo '<div class="heading"><h1>Import traffic fines</h1></div><section class="card"><p>Upload a CSV file whose first line is <code>plate,reference,violation_at,amount,description</code>. A reference already on file is skipped.</p><form method="post" enctype="multipart/form-data" action="?page=fineimport">';csrf_input();
    echo '<input type="hidden" name="op" value="fineimport"><label>CSV file<input type="file" name="fines" accept=".csv,text/csv" required></label><button>Import</button></form></section>';
}
