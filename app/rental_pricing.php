<?php
declare(strict_types=1);
// Booking price from Rental Pricing (price lists), then Legacy Rental Pricing. Null means use the rate card.
function rental_price(array $u,array $r): ?array {
    $type=$r['rate_type']??'';if($type===''||$type===null)return null;
    $v=row_for($u,'vehicles',(int)$r['vehicle_id']);$date=substr($r['starts_at'],0,10);$travel=$r['travel_type']??null;$drive=$r['rental_type']??null;
    $p=one("SELECT i.* FROM price_list_items i JOIN price_lists l ON l.tenant_id=i.tenant_id AND l.id=i.price_list_id WHERE i.tenant_id=? AND l.status='active' AND i.status='active' AND i.vehicle_id=? AND i.rate_type=? AND l.branch_id=? AND l.effective_date<=? AND (i.travel_type IS NULL OR i.travel_type=?) AND (i.rental_type IS NULL OR i.rental_type=?) ORDER BY l.effective_date DESC,(i.travel_type IS NOT NULL) DESC,(i.rental_type IS NOT NULL) DESC,i.id DESC LIMIT 1",[$u['tenant_id'],$v['id'],$type,$v['branch_id'],$date,$travel,$drive]);
    $unit=$p['price']??null;
    if($p===null){
        $p=one("SELECT * FROM legacy_rates WHERE tenant_id=? AND status='active' AND vehicle_id=? AND rate_type=? AND (rental_type IS NULL OR rental_type=?) AND (duration_type IS NULL OR duration_type=?) ORDER BY (rental_type IS NOT NULL) DESC,(duration_type IS NOT NULL) DESC,id DESC LIMIT 1",[$u['tenant_id'],$v['id'],$type,$drive,$r['duration_type']??null]);
        if($p===null){must(!in_array($type,['Per Hour','Per KM'],true),"No $type price is set up for this vehicle. Add it under Rental Pricing.");return null;}
        $unit=$p['rate'];
        must(($p['tax_percent']??null)===null||cents($p['tax_percent'])===cents($u['tax_percent']),'The price tax % differs from the company tax rate. Correct the price first.');
    }
    if(isset($p['price_list_id']))$p=price_list_in_company_currency($u,$p);
    if(isset($p['price_list_id']))$unit=$p['price'];
    $seconds=strtotime($r['ends_at'])-strtotime($r['starts_at']);must($seconds>0,'Return must be after pickup.');
    $hours=(int)ceil($seconds/3600);$days=(int)ceil($hours/24);$km=(int)($r['distance_km']??0);
    must(empty($p['max_hours'])||$hours<=(int)$p['max_hours'],'Booking is longer than the maximum hours for this price.');
    must(empty($p['max_km'])||$km<=(int)$p['max_km'],'Distance is above the maximum KM for this price.');
    $billKm=max($km,(int)($p['min_km']??0));must($type!=='Per KM'||$billKm>0,'Enter the distance in KM.');
    $qty=['Fixed'=>1,'Per Hour'=>max($hours,(int)($p['min_hours']??0)),'Per KM'=>$billKm,'Per Day'=>$days,'Per Month'=>(int)ceil($days/30)][$type]??0;must($qty>0,'Unknown rate type.');
    $total=cents($unit)*$qty+cents($p['drive_charge']??'0');
    if(isset($p['price_list_id']))foreach(query("SELECT basis,amount FROM price_list_charges WHERE tenant_id=? AND price_list_id=? AND status='active'",[$u['tenant_id'],$p['price_list_id']])->fetchAll() as $c)$total+=(int)round(cents($c['amount'])/($p['fx']??1))*(['Per Day'=>$days,'Per Hour'=>$hours,'Per Month'=>(int)ceil($days/30),'Per KM'=>$billKm][$c['basis']]??1);
    return ['rate_total'=>money($total),'deposit_required'=>$p['deposit_amount'],'km_rate'=>$type==='Per KM'?$unit:null,'billed_km'=>$type==='Per KM'?$billKm:null];
}
// Units of the foreign currency for one unit of the company currency, or 1 for the company currency.
function company_rate(array $u,string $code): float {
    $code=strtoupper(trim($code));if($code===''||$code===(string)one('SELECT currency FROM tenants WHERE id=?',[$u['tenant_id']])['currency'])return 1.0;
    $c=one("SELECT rate FROM currencies WHERE tenant_id=? AND code=? AND status='active' ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$code]);
    must($c!==null&&(float)$c['rate']>0,"Add an active exchange rate for $code under Currencies first.");return (float)$c['rate'];
}
function to_company(?string $amount,float $rate): ?string {return $amount===null||$amount===''?$amount:money((int)round(cents($amount)/$rate));}
function price_list_in_company_currency(array $u,array $p): array {
    $l=one('SELECT currency_code FROM price_lists WHERE tenant_id=? AND id=?',[$u['tenant_id'],$p['price_list_id']]);$rate=company_rate($u,(string)($l['currency_code']??''));
    foreach(['price','drive_charge','deposit_amount'] as $k)if(array_key_exists($k,$p))$p[$k]=to_company($p[$k]===null?null:(string)$p[$k],$rate);
    $p['fx']=$rate;return $p;
}
function rental_dashboard(array $u): array {
    must(permit($u,'reservations'),'Permission denied.');$t=$u['tenant_id'];$open=[];
    foreach(query("SELECT r.id,r.status,c.name customer,v.plate,r.starts_at,r.ends_at FROM reservations r JOIN customers c ON c.tenant_id=r.tenant_id AND c.id=r.customer_id JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE r.tenant_id=? AND r.status IN('draft','confirmed','checked_out') ORDER BY r.starts_at LIMIT 200",[$t])->fetchAll() as $r){
        $label=booking_label($u,$r);if($label==='Completed'||$label==='Cancelled')continue;
        $next=['Booked'=>['Confirm booking',url_next('reservations',(int)$r['id'])],'Confirmed'=>['Handover','?page=handover&id='.$r['id']]];
        if($label==='Active'){$k=one("SELECT id FROM contracts WHERE tenant_id=? AND reservation_id=? AND status='active'",[$t,$r['id']]);$next['Active']=['Return','?page=return&id='.($k['id']??0)];}
        $open[]=['id'=>$r['id'],'customer'=>$r['customer'],'plate'=>$r['plate'],'pickup'=>$r['starts_at'],'due'=>$r['ends_at'],'status'=>$label,'next'=>$next[$label]];
    }
    $from=date('Y-m-d 00:00:00');$to=date('Y-m-d 23:59:59');
    $free=query("SELECT v.id,v.plate,v.make,v.model FROM vehicles v WHERE v.tenant_id=? AND v.status='available' AND NOT EXISTS(SELECT 1 FROM vehicle_readiness x WHERE x.tenant_id=v.tenant_id AND x.vehicle_id=v.id AND x.status='pending') AND NOT EXISTS(SELECT 1 FROM reservations r WHERE r.tenant_id=v.tenant_id AND r.vehicle_id=v.id AND r.status IN('confirmed','checked_out') AND r.starts_at<=? AND r.ends_at>=? AND NOT EXISTS(SELECT 1 FROM contracts k WHERE k.tenant_id=r.tenant_id AND k.reservation_id=r.id AND k.status IN('returned','closed','cancelled'))) ORDER BY v.plate LIMIT 200",[$t,$to,$from])->fetchAll();
    return ['open'=>$open,'available'=>$free];
}
function url_next(string $m,int $id): string {return '?page=module&module='.$m.'&id='.$id;}
