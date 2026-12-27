<?php
declare(strict_types=1);
// Damage marking, staff signature, out/in comparison, delivery proof, promo codes and customer statement.
function damage_zone_list(): array {
    return ['Front bumper','Bonnet','Windscreen','Left front wing','Right front wing','Left front door','Roof','Right front door','Left rear door','Wheels','Right rear door','Left rear wing','Boot','Right rear wing','Rear bumper'];
}
function zones_text($zones): string {return implode(', ',array_values(array_intersect(damage_zone_list(),array_map('strval',(array)$zones))));}
function zones_input(array $marked): void {
    echo '<fieldset><legend>Mark damage on the car (front at top)</legend>';car_diagram();echo '<div class="car-map">';
    foreach(damage_zone_list() as $z)echo '<label class="check"><input type="checkbox" name="zones[]" value="'.esc($z).'"> '.esc($z).(in_array($z,$marked,true)?' <span class="pill">at handover</span>':'').'</label>';
    echo '</div></fieldset><script src="'.asset('diagram.js').'" defer></script>';
}
// Tap a part of the car to tick it. The tick boxes below stay as the record.
function car_diagram(): void {
    $zones=damage_zone_list();$n=count($zones);$rows=(int)ceil($n/3);
    echo '<svg class="car-diagram" viewBox="0 0 300 '.($rows*44+20).'" role="img" aria-label="Car seen from above"><rect class="body" x="4" y="4" width="292" height="'.($rows*44+12).'" rx="60"/>';
    foreach($zones as $k=>$z){$x=15+($k%3)*92;$y=12+intdiv($k,3)*44;echo '<g class="zone" data-zone="'.esc($z).'"><rect x="'.$x.'" y="'.$y.'" width="86" height="38" rx="8"/><text x="'.($x+43).'" y="'.($y+23).'">'.esc(mb_strimwidth($z,0,15,'…')).'</text></g>';}
    echo '</svg>';
}
function inspection_for(array $u,int $contract,string $direction): ?array {
    return one("SELECT * FROM inspections WHERE tenant_id=? AND contract_id=? AND direction=? AND status='completed' ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$contract,$direction]);
}
function marked_zones(?array $i): array {return $i&&(string)$i['damage_zones']!==''?array_map('trim',explode(',',$i['damage_zones'])):[];}
function staff_signature(string $data,string $direction): array {
    if($data==='')return [];
    must(strncmp($data,'data:image/png;base64,',22)===0,'Invalid signature.');
    return [image_row('staff_'.$direction,(string)base64_decode(substr($data,22),true))];
}
function comparison_html(array $u,int $contract): string {
    $out=inspection_for($u,$contract,'out');$in=inspection_for($u,$contract,'in');$files=attachments_for($u,$contract);
    if(!$out&&!$in&&!$files)return '';
    $col=function(string $title,?array $i,string $dir)use($files){
        $h='<div><h3>'.esc($title).'</h3>';
        if($i)$h.='<p>Odometer '.esc($i['odometer']).' · Fuel '.esc($i['fuel_percent']).'% · Keys '.esc($i['keys_count']??'—').'<br>Damage marked: '.esc($i['damage_zones']?:'none').'</p>';else $h.='<p>Not recorded yet.</p>';
        foreach($files as $a)if(in_array($a['kind'],['photo_'.$dir,'signature_'.$dir,'staff_'.$dir],true)){$label=['photo'=>'Photo','signature'=>'Customer signature','staff'=>'Staff signature'][strtok($a['kind'],'_')];$h.='<figure><img class="shot" alt="'.esc($label).'" src="?page=file&amp;id='.(int)$a['id'].'"><figcaption>'.esc($label).'</figcaption></figure>';}
        return $h.'</div>';
    };
    $new=$in?array_diff(marked_zones($in),marked_zones($out)):[];
    $warn=$new?'<p class="warn">New damage since handover: '.esc(implode(', ',$new)).'</p>':'';
    if($out&&$in&&$out['keys_count']!==null&&(int)$in['keys_count']<(int)$out['keys_count'])$warn.='<p class="warn">Keys missing: '.((int)$out['keys_count']-(int)$in['keys_count']).'</p>';
    return '<section class="card"><h2>Handover and return comparison</h2>'.$warn.'<div class="compare">'.$col('At handover',$out,'out').$col('At return',$in,'in').'</div></section>';
}
function promo_price(array $u,array $r,int $total): int {
    $code=strtoupper(trim((string)($r['promo_code']??'')));if($code==='')return $total;
    $p=one("SELECT * FROM promo_codes WHERE tenant_id=? AND UPPER(code)=? AND status='active'",[$u['tenant_id'],$code]);
    must($p!==null,'Promo code is not valid.');$day=substr((string)$r['starts_at'],0,10);
    must($day>=$p['valid_from']&&$day<=$p['valid_to'],'Promo code is not valid for this pickup date.');
    return $total-intdiv($total*cents($p['percent'])+50000,100000);
}
function deliver(array $u,int $movement,string $receiver,string $signature): void {
    must(permit($u,'vehicle_movements',true),'Permission denied.');$receiver=trim($receiver);
    must($receiver!==''&&mb_strlen($receiver)<=100,'Enter who received the car.');
    $rows=[];if($signature!==''){$rows=staff_signature($signature,'delivery');}
    tx(function()use($u,$movement,$receiver,$rows){
        $r=row_for($u,'vehicle_movements',$movement,true);patch_internal($u,'vehicle_movements',$movement,['receiver_name'=>$receiver]);
        $r=row_for($u,'vehicle_movements',$movement);apply_action($u,'vehicle_movements',$movement,(int)$r['version'],'arrive');
        $c=one("SELECT id FROM contracts WHERE tenant_id=? AND reservation_id=? ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$r['reservation_id']]);
        if($c&&$rows)save_attachments($u,(int)$c['id'],$rows);
    });
}
function counter_prepare(array $u,string $m,array $r): void {
    if($m!=='cash_movements')return;
    must(row_for($u,'cash_sessions',(int)$r['session_id'])['status']==='open','The cashier shift is not open.');must(cents($r['amount'])>0,'Amount must be more than zero.');
}
// One shift per branch per day: cash is matched by branch and date.
function close_cash(array $u,array $r): void {
    $t=$u['tenant_id'];$b=$r['branch_id'];$range=[$r['opened_on'],$r['closed_on']];$sum=cents($r['opening_balance']);
    foreach(query("SELECT p.amount FROM payments p JOIN invoices i ON i.tenant_id=p.tenant_id AND i.id=p.invoice_id WHERE p.tenant_id=? AND i.branch_id=? AND p.method='cash' AND p.status='posted' AND p.received_on BETWEEN ? AND ?",array_merge([$t,$b],$range))->fetchAll() as $x)$sum+=cents($x['amount']);
    foreach(query("SELECT d.amount FROM deposits d JOIN contracts k ON k.tenant_id=d.tenant_id AND k.id=d.contract_id WHERE d.tenant_id=? AND k.branch_id=? AND d.method='cash' AND d.status<>'draft' AND d.received_on BETWEEN ? AND ?",array_merge([$t,$b],$range))->fetchAll() as $x)$sum+=cents($x['amount']);
    foreach(query("SELECT kind,amount FROM cash_movements WHERE tenant_id=? AND session_id=? AND status='posted'",[$t,$r['id']])->fetchAll() as $x)$sum+=($x['kind']==='in'?1:-1)*cents($x['amount']);
    $diff=cents($r['closing_count'])-$sum;
    patch_internal($u,'cash_sessions',(int)$r['id'],['expected_cash'=>($sum<0?'-':'').money(abs($sum)),'variance'=>($diff<0?'-':($diff>0?'+':'')).money(abs($diff))]);
}
function record_document(array $u,string $doc,int $id): string {
    $map=['dutyslip'=>['trips','Chauffeur duty slip'],'fineletter'=>['fines','Traffic violation letter']];must(isset($map[$doc]),'Unknown document.');[$m,$title]=$map[$doc];must(permit($u,$m),'Permission denied.');
    $r=row_for($u,$m,$id);$company=one('SELECT name,currency FROM tenants WHERE id=?',[$u['tenant_id']]);$tpl=template_for($u,'Agreement');
    $line=function(string $k,$v){return '<tr><th>'.esc($k).'</th><td>'.esc($v===null||$v===''?'—':$v).'</td></tr>';};$body='';
    $plate=$r['vehicle_id']?row_for($u,'vehicles',(int)$r['vehicle_id'])['plate']:null;
    if($doc==='dutyslip'){
        foreach(['Customer'=>row_for($u,'customers',(int)$r['customer_id'])['name'],'Driver'=>$r['driver_id']?row_for($u,'drivers',(int)$r['driver_id'])['name']:null,'Vehicle'=>$plate,'Pickup'=>$r['pickup'],'Destination'=>$r['destination'],'Start'=>$r['starts_at'],'End'=>$r['ends_at'],'Notes'=>$r['notes'],'Opening KM'=>'','Closing KM'=>''] as $k=>$v)$body.=$line($k,$v);
        $sign='<p class="sign-line">Driver signature</p><p class="sign-line">Passenger signature</p>';
    } else {
        $c=$r['customer_id']?row_for($u,'customers',(int)$r['customer_id']):null;
        $body.='<tr><th colspan="2">To the traffic authority</th></tr>';
        foreach(['Violation reference'=>$r['external_ref'],'Violation time'=>$r['violation_at'],'Vehicle plate'=>$plate,'Amount'=>$company['currency'].' '.$r['amount'],'Details'=>$r['description'],'Hirer at that time'=>$c['name']??null,'Rental agreement'=>$r['contract_id']?'#'.$r['contract_id']:null] as $k=>$v)$body.=$line($k,$v);
        $sign='<p>The vehicle was on hire as shown above. Please transfer the violation to the hirer where your rules allow it.</p><p class="sign-line">Authorised signature</p>';
    }
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>'.esc($title).'</title>'.head_assets().'</head><body class="print-doc style-'.esc(strtolower($tpl['style'])).' colour-'.esc(strtolower($tpl['colour'])).'">'.(logo_file($u)?'<img class="doc-logo" src="?page=logo" alt="logo">':'').'<h1>'.esc($tpl['company_name']?:$company['name']).'</h1><h2>'.esc($title.' #'.$id).'</h2><table>'.$body.'</table>'.$sign.'<p><button id="print">Print or save as PDF</button></p><script src="'.asset('signature.js').'"></script></body></html>';
}
function statement_document(array $u,int $customer,string $month=''): string {
    must($month===''||preg_match('/^\d{4}-\d{2}$/D',$month)===1,'Choose a month.');
    must(permit($u,'invoices'),'Permission denied.');$c=row_for($u,'customers',$customer);$company=one('SELECT name,currency FROM tenants WHERE id=?',[$u['tenant_id']]);$tpl=template_for($u,'Invoice');
    $rows='';$billed=0;$open=0;
    $heading=$month===''?'Customer statement':'Combined invoice '.$month;
    foreach(query("SELECT * FROM invoices WHERE tenant_id=? AND customer_id IN(SELECT id FROM customers WHERE tenant_id=? AND (id=? OR parent_customer_id=?)) AND status='posted' AND issued_on LIKE ? ORDER BY issued_on,id",[$u['tenant_id'],$u['tenant_id'],$customer,$customer,$month.'%'])->fetchAll() as $i){
        $total=invoice_total($i);$balance=invoice_balance($u,$i);$billed+=$total;$open+=$balance;
        $rows.='<tr><td>#'.(int)$i['id'].'</td><td>'.esc($i['issued_on']).'</td><td>'.esc($i['due_on']).'</td><td>'.((int)$i['customer_id']===$customer?'':esc(row_for($u,'customers',(int)$i['customer_id'])['name']).': ').esc($i['description']).'</td><td>'.money($total).'</td><td>'.money($total-$balance).'</td><td>'.money($balance).'</td></tr>';
    }
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>'.esc($heading).'</title>'.head_assets().'</head><body class="print-doc style-'.esc(strtolower($tpl['style'])).' colour-'.esc(strtolower($tpl['colour'])).'">'.(logo_file($u)?'<img class="doc-logo" src="?page=logo" alt="logo">':'').'<h1>'.esc($tpl['company_name']?:$company['name']).'</h1><h2>'.esc($heading).'</h2><p>'.esc($c['name']).' · '.date('Y-m-d').' · '.esc($company['currency']).'</p><table><tr><th>Invoice</th><th>Date</th><th>Due</th><th>Description</th><th>Total</th><th>Settled</th><th>Balance</th></tr>'.$rows.'</table><h3>Billed '.money($billed).' · Balance due '.money($open).'</h3><p><button id="print">Print or save as PDF</button></p><script src="'.asset('signature.js').'"></script></body></html>';
}
