<?php
declare(strict_types=1);
// Season / weekend / one-way pricing, inspection photos and signatures, printable documents, KPIs.
function price_adjust(array $u,array $r,int $charge): int {
    $from=(int)row_for($u,'vehicles',(int)$r['vehicle_id'])['branch_id'];$start=strtotime($r['starts_at']);
    $days=max(1,(int)ceil((strtotime($r['ends_at'])-$start)/86400));$total=$charge;
    $rows=query("SELECT * FROM price_adjustments WHERE tenant_id=? AND status='active' AND (branch_id IS NULL OR branch_id=?) ORDER BY id",[$u['tenant_id'],$from])->fetchAll();
    foreach($rows as $a){
        if($a['kind']==='One-way')continue;$hit=0;
        for($i=0;$i<$days;$i++){$t=$start+$i*86400;$d=date('Y-m-d',$t);
            if($a['kind']==='Season'&&$d>=$a['date_from']&&$d<=$a['date_to'])$hit++;
            if($a['kind']==='Utilisation'&&utilisation_percent($u,$from,$r['starts_at'],$r['ends_at'])>=(int)$a['min_utilisation'])$hit++;
            if($a['kind']==='Weekend'&&in_array((int)date('N',$t),[5,6],true))$hit++; // Friday and Saturday
        }
        $total+=(int)round($charge*cents($a['percent']??'0')*$hit/(100000*$days));
    }
    $to=(int)($r['drop_branch_id']??0);
    if($to&&$to!==$from){
        $best=null;$score=-1;foreach($rows as $a){if($a['kind']!=='One-way'||($a['to_branch_id']&&(int)$a['to_branch_id']!==$to))continue;$x=($a['branch_id']?1:0)+($a['to_branch_id']?2:0);if($x>=$score){$best=$a;$score=$x;}}
        must($best!==null,'No one-way price is set up for this return branch.');$total+=cents($best['amount']??'0');
    }
    return $total;
}
function upload_dir(): string {return getenv('ARTIFY_UPLOAD_DIR')?:ROOT.'/storage/uploads';}
// Checks every file before anything is saved. Returns [kind, mime, bytes] rows.
function collect_uploads(array $files,string $signature,string $dir): array {
    $out=[];$tmp=$files['photos']['tmp_name']??[];
    foreach((array)$tmp as $i=>$path){
        $err=((array)($files['photos']['error']??[]))[$i]??UPLOAD_ERR_NO_FILE;if($err===UPLOAD_ERR_NO_FILE)continue;
        must($err===UPLOAD_ERR_OK&&is_uploaded_file($path),'A photo did not upload. It may be too large.');
        $out[]=image_row('photo_'.$dir,(string)file_get_contents($path));
    }
    must(count($out)<=8,'Attach at most 8 photos.');
    if($signature!==''){must(strncmp($signature,'data:image/png;base64,',22)===0,'Invalid signature.');$out[]=image_row('signature_'.$dir,(string)base64_decode(substr($signature,22),true));}
    return $out;
}
function image_row(string $kind,string $bytes): array {
    must($bytes!==''&&strlen($bytes)<=5*1024*1024,'Each image must be 5 MB or smaller.');
    $info=@getimagesizefromstring($bytes);$mime=$info['mime']??'';must(in_array($mime,['image/jpeg','image/png'],true),'Only JPG and PNG photos are accepted.');
    return [$kind,$mime,$bytes];
}
function save_attachments(array $u,int $contract,array $rows): void {
    row_for($u,'contracts',$contract);
    foreach($rows as [$kind,$mime,$bytes]){
        $dir=upload_dir().'/'.(int)$u['tenant_id'];must(is_dir($dir)||mkdir($dir,0750,true),'Photo folder cannot be created. Check storage permissions.');
        $name=bin2hex(random_bytes(16)).($mime==='image/png'?'.png':'.jpg');must(file_put_contents($dir.'/'.$name,$bytes)!==false,'Photo could not be saved.');
        query('INSERT INTO attachments(tenant_id,contract_id,kind,file_name,mime,created_by) VALUES(?,?,?,?,?,?)',[$u['tenant_id'],$contract,$kind,$name,$mime,$u['id']]);
    }
}
function attachments_for(array $u,int $contract): array {
    must(permit($u,'contracts'),'Permission denied.');
    return query('SELECT * FROM attachments WHERE tenant_id=? AND contract_id=? ORDER BY id',[$u['tenant_id'],$contract])->fetchAll();
}
function send_attachment(array $u,int $id): void {
    must(permit($u,'contracts'),'Permission denied.');$a=one('SELECT * FROM attachments WHERE tenant_id=? AND id=?',[$u['tenant_id'],$id]);must($a!==null,'File not found.');
    $path=upload_dir().'/'.(int)$u['tenant_id'].'/'.basename($a['file_name']);must(is_file($path),'File not found.');
    header('Content-Type: '.$a['mime']);header('Content-Length: '.filesize($path));readfile($path);exit;
}
function print_document(array $u,string $doc,int $id): string {
    $map=['agreement'=>['contracts','Agreement'],'invoice'=>['invoices','Invoice'],'quotation'=>['quotes','Quotation']];must(isset($map[$doc]),'Unknown document.');[$m,$type]=$map[$doc];must(permit($u,$m),'Permission denied.');
    $r=row_for($u,$m,$id);$company=one('SELECT name,currency FROM tenants WHERE id=?',[$u['tenant_id']]);$c=row_for($u,'customers',(int)$r['customer_id']);$tpl=template_for($u,$type);$cur=$company['currency'].' ';
    $line=function(string $k,$v){return '<tr><th>'.esc($k).'</th><td>'.esc($v===null||$v===''?'—':$v).'</td></tr>';};$body='';$sign='';
    if($doc==='agreement'){
        $v=row_for($u,'vehicles',(int)$r['vehicle_id']);$title='Rental agreement';
        foreach(['Customer'=>$c['name'],'Phone'=>$c['phone']??null,'Vehicle'=>$v['plate'].' '.$v['make'].' '.$v['model'],'Pickup'=>$r['starts_at'],'Return'=>$r['ends_at'],'Rental charge'=>$cur.$r['rate_total'],'Security deposit'=>$cur.$r['deposit_required'],'Included KM'=>$r['included_km'],'Extra KM rate'=>$r['excess_km_rate'],'Odometer out'=>$r['out_odometer'],'Odometer in'=>$r['in_odometer']??null,'Status'=>$r['status']] as $k=>$v2)$body.=$line($k,$v2);
        foreach(query("SELECT x.*,e.name FROM contract_extras x JOIN rental_extras e ON e.tenant_id=x.tenant_id AND e.id=x.extra_id WHERE x.tenant_id=? AND x.contract_id=? AND x.status='active'",[$u['tenant_id'],$id])->fetchAll() as $x)$body.=$line('Extra: '.$x['name'],$cur.money(extra_line($x,$r)).' ('.$x['quantity'].' x '.$x['amount'].', '.$x['basis'].')');
        foreach(attachments_for($u,$id) as $a)if(strncmp($a['kind'],'signature_',10)===0)$sign.='<figure><img class="sign" alt="signature" src="?page=file&amp;id='.(int)$a['id'].'"><figcaption>'.esc($tpl['signature_label']?:'Customer signature').' at '.($a['kind']==='signature_out'?'handover':'return').'</figcaption></figure>';
    } elseif($doc==='quotation'){
        $title='Quotation';$g=row_for($u,'vehicle_groups',(int)$r['group_id']);$rate=tax_for($u,$r['branch_id']);$total=invoice_total(['subtotal'=>$r['quoted_total'],'tax_percent'=>$rate]);
        foreach(['Customer'=>$c['name'],'Vehicle group'=>$g['name'],'Pickup'=>$r['starts_at'],'Return'=>$r['ends_at'],'Price'=>$cur.$r['quoted_total'],'Tax ('.$rate.'%)'=>$cur.money($total-cents($r['quoted_total'])),'Total'=>$cur.money($total),'Valid until'=>$r['valid_until'],'Notes'=>$r['notes']??null] as $k=>$v2)$body.=$line($k,$v2);
    } else {
        $title=$r['status']==='draft'?'Draft invoice':'Tax invoice';$total=invoice_total($r);
        foreach(['Customer'=>$c['name'],'Billing address'=>$c['billing_address']??null,'Issued'=>$r['issued_on'],'Due'=>$r['due_on'],'Description'=>$r['description'],'Subtotal'=>$cur.$r['subtotal'],'Tax ('.$r['tax_percent'].'%)'=>$cur.money($total-cents($r['subtotal'])),'Total'=>$cur.money($total),'Balance'=>$cur.money($r['status']==='posted'?invoice_balance($u,$r):($r['status']==='draft'?$total:0)),'Status'=>$r['status']] as $k=>$v2)$body.=$line($k,$v2);
    }
    if($tpl['title']&&!($doc==='invoice'&&$r['status']==='draft'))$title=$tpl['title'];$title.=' #'.$id;
    if($doc!=='agreement')$body.=currency_row($u,$c,$total,$doc==='invoice'?$r:[]);
    $arabic=arabic_block($tpl);if($arabic!=='')$body=arabic_labels($body);
    $para=function(?string $text,string $heading=''){return trim((string)$text)===''?'':($heading?'<h3>'.esc($heading).'</h3>':'').'<p class="pre">'.esc($text).'</p>';};
    if(!$sign&&$tpl['signature_label'])$sign='<p class="sign-line">'.esc($tpl['signature_label']).'</p>';
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>'.esc($title).'</title>'.head_assets().'</head><body class="print-doc style-'.esc(strtolower($tpl['style'])).' colour-'.esc(strtolower($tpl['colour'])).'">'.(logo_file($u)?'<img class="doc-logo" src="?page=logo" alt="logo">':'').'<h1>'.esc($tpl['company_name']?:$company['name']).'</h1>'.$para($tpl['company_details']).'<h2>'.esc($title).'</h2>'.$para($tpl['intro']).'<table>'.$body.'</table>'.$para($tpl['payment_details'],'Payment details').$para($tpl['terms'],'Terms and conditions').$arabic.$sign.'<p><button id="print">Print or save as PDF</button></p><script src="'.asset('signature.js').'"></script></body></html>';
}
function kpi_data(array $u): array {
    must(in_array($u['role'],['admin','finance','auditor'],true),'Permission denied.');$t=$u['tenant_id'];$from=time()-30*86400;$now=time();
    $fleet=(int)one("SELECT COUNT(*) n FROM vehicles WHERE tenant_id=? AND status<>'retired'",[$t])['n'];
    $onRent=(int)one("SELECT COUNT(*) n FROM vehicles WHERE tenant_id=? AND status='on_rent'",[$t])['n'];
    $used=0;$rented=0;$money=0;
    foreach(query("SELECT starts_at,ends_at,rate_total FROM contracts WHERE tenant_id=? AND status IN('active','returned','closed') AND ends_at>=?",[$t,date('Y-m-d H:i:s',$from)])->fetchAll() as $k){
        $s=strtotime($k['starts_at']);$e=strtotime($k['ends_at']);$used+=max(0,min($e,$now)-max($s,$from));$rented+=max(1,(int)ceil(($e-$s)/86400));$money+=cents($k['rate_total']);
    }
    $month=date('Y-m-01');$revenue=0;$top=[];
    foreach(query("SELECT i.subtotal,v.plate FROM invoices i LEFT JOIN contracts k ON k.tenant_id=i.tenant_id AND k.id=i.contract_id LEFT JOIN vehicles v ON v.tenant_id=k.tenant_id AND v.id=k.vehicle_id WHERE i.tenant_id=? AND i.status IN('posted','paid') AND i.issued_on>=?",[$t,$month])->fetchAll() as $i){$revenue+=cents($i['subtotal']);if($i['plate']!==null)$top[$i['plate']]=($top[$i['plate']]??0)+cents($i['subtotal']);}
    $due=0;foreach(query("SELECT * FROM invoices WHERE tenant_id=? AND status='posted'",[$t])->fetchAll() as $i)$due+=invoice_balance($u,$i);
    arsort($top);$rows=[];foreach(array_slice($top,0,5,true) as $plate=>$c)$rows[]=['vehicle'=>(string)$plate,'revenue'=>money($c)];
    return ['tiles'=>['Fleet'=>(string)$fleet,'On rent now'=>(string)$onRent,'Utilization, last 30 days'=>($fleet?number_format(100*$used/($fleet*30*86400),1):'0.0').'%','Revenue this month (before tax)'=>money($revenue),'Unpaid balance'=>money($due),'Average rental charge per day'=>money($rented?(int)round($money/$rented):0)],'top'=>$rows];
}
