<?php
declare(strict_types=1);
// Currency print conversion, Arabic document text, agent and corporate rates, utilisation pricing, job variance.

function more_validate(array $u,string $m,array $r): void {
    foreach(['rate_discount'] as $k)if(($r[$k]??'')!=='')must(cents($r[$k])<=100000,'Discount must be 0 to 100%.');
    if($m==='currencies'){must((bool)preg_match('/^[A-Z]{3}$/D',(string)$r['code']),'Currency code must be 3 capital letters.');must((bool)preg_match('/^\d{1,6}(\.\d{1,6})?$/D',(string)$r['rate'])&&(float)$r['rate']>0,'Exchange rate must be above zero, up to 6 decimals.');}
    if($m==='customers'&&($r['currency_code']??'')!=='')must(one("SELECT id FROM currencies WHERE tenant_id=? AND code=? AND status='active'",[$u['tenant_id'],$r['currency_code']])!==null,'Add this currency under Finance > Currencies first.');
    if($m==='price_adjustments'&&($r['kind']??'')==='Utilisation')must((int)($r['min_utilisation']??0)>0&&(int)$r['min_utilisation']<=100,'Enter the utilisation level from 1 to 100%.');
}
function utilisation_percent(array $u,int $branch,string $from,string $to): int {
    $fleet=one("SELECT COUNT(*) n FROM vehicles WHERE tenant_id=? AND branch_id=? AND status<>'retired'",[$u['tenant_id'],$branch]);
    $used=one("SELECT COUNT(DISTINCT r.vehicle_id) n FROM reservations r JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE r.tenant_id=? AND v.branch_id=? AND r.status IN('confirmed','checked_out') AND r.starts_at<? AND r.ends_at>?",[$u['tenant_id'],$branch,$to,$from]);
    return (int)$fleet['n']>0?intdiv((int)$used['n']*100,(int)$fleet['n']):0;
}
// The larger of the agent and corporate discounts applies; they do not stack.
function contract_discount(array $u,array $r,int $total): int {
    $pct=0;foreach(['customers'=>'customer_id','brokers'=>'broker_id'] as $table=>$key)if(!empty($r[$key]))$pct=max($pct,cents(row_for($u,$table,(int)$r[$key])['rate_discount']??'0'));
    return $total-(int)round($total*$pct/100000);
}
function currency_row(array $u,array $customer,int $total,array $locked=[]): string {
    $code=(string)(($locked['currency_code']??'')?:($customer['currency_code']??''));if($code==='')return '';
    $c=!empty($locked['fx_rate'])?['rate'=>$locked['fx_rate']]:one("SELECT * FROM currencies WHERE tenant_id=? AND code=? AND status='active' ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$code]);if(!$c)return '';
    return '<tr><th>Total in '.esc($code).' (rate '.esc($c['rate']).')</th><td>'.esc($code.' '.number_format($total/1000*(float)$c['rate'],2)).'</td></tr>';
}
function arabic_labels(string $body): string {
    $ar=['Customer'=>'العميل','Phone'=>'الهاتف','Vehicle'=>'المركبة','Vehicle group'=>'فئة المركبة','Pickup'=>'الاستلام','Return'=>'الإرجاع','Rental charge'=>'قيمة الإيجار','Security deposit'=>'مبلغ التأمين','Included KM'=>'الكيلومترات المشمولة','Extra KM rate'=>'سعر الكيلومتر الإضافي','Odometer out'=>'العداد عند الاستلام','Odometer in'=>'العداد عند الإرجاع','Status'=>'الحالة','Price'=>'السعر','Total'=>'الإجمالي','Valid until'=>'صالح حتى','Notes'=>'ملاحظات','Billing address'=>'عنوان الفاتورة','Issued'=>'تاريخ الإصدار','Due'=>'تاريخ الاستحقاق','Description'=>'الوصف','Subtotal'=>'المجموع الفرعي','Balance'=>'الرصيد'];
    return preg_replace_callback('/<th>([^<]+)<\/th>/',function($x)use($ar){
        if(isset($ar[$x[1]]))return '<th>'.$x[1].' / <span lang="ar">'.$ar[$x[1]].'</span></th>';
        return strncmp($x[1],'Tax (',5)===0?'<th>'.$x[1].' / <span lang="ar">الضريبة</span></th>':$x[0];},$body);
}
function arabic_block(array $tpl): string {
    $o='';foreach(['title_ar'=>'h2','intro_ar'=>'p','terms_ar'=>'p'] as $k=>$tag)if(trim((string)($tpl[$k]??''))!=='')$o.='<'.$tag.' class="pre">'.esc($tpl[$k]).'</'.$tag.'>';
    return $o===''?'':'<div dir="rtl" lang="ar">'.$o.'</div>';
}
function job_variance_rows(array $u): array {
    must(in_array($u['role'],['admin','auditor','workshop','operations','finance'],true),'Permission denied.');$out=[];
    foreach(query("SELECT w.id,v.plate,w.kind,w.status,w.estimated_cost,w.actual_cost FROM work_orders w JOIN vehicles v ON v.tenant_id=w.tenant_id AND v.id=w.vehicle_id WHERE w.tenant_id=? AND w.status<>'cancelled' ORDER BY w.id DESC LIMIT 500",[$u['tenant_id']])->fetchAll() as $w){
        $d=$w['actual_cost']===null?null:cents($w['actual_cost'])-cents($w['estimated_cost']);
        $out[]=['job'=>$w['id'],'vehicle'=>$w['plate'],'kind'=>$w['kind'],'status'=>$w['status'],'estimate'=>$w['estimated_cost'],'actual'=>$w['actual_cost'],'difference'=>$d===null?'':($d<0?'-':'+').money(abs($d))];
    }
    return $out;
}
