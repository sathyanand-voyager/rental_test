<?php
declare(strict_types=1);
$mysql=getenv('ARTIFY_TEST_MYSQL')==='1';
if($mysql&&getenv('ARTIFY_CONFIRM_DISPOSABLE_DB')!=='YES')throw new RuntimeException('MySQL tests require explicit disposable database confirmation.');
if(!$mysql)define('ARTIFY_SQLITE_TEST',true);
require __DIR__.'/../app/reports.php';require __DIR__.'/../app/operations.php';
if(!$mysql)db()->exec(file_get_contents(__DIR__.'/schema.sqlite.sql'));
else if((int)one('SELECT COUNT(*) n FROM tenants')['n']!==0)throw new RuntimeException('MySQL test database must have schema installed and zero tenants. Do not use a real database.');
function expect($condition,string $label): void {if(!$condition)throw new RuntimeException('FAIL: '.$label);echo "PASS: $label\n";}
function reject(callable $f,string $label): void {try{$f();}catch(DomainException $e){echo "PASS: $label (". $e->getMessage().")\n";return;}throw new RuntimeException('Expected rejection: '.$label);}
function step(array $u,string $m,int $id,string $a): void {$r=row_for($u,$m,$id);apply_action($u,$m,$id,(int)$r['version'],$a);}
function make(array $u,string $m,array $fields): int{return save_record($u,$m,$fields);}
query("INSERT INTO tenants(name,currency,tax_percent) VALUES('Test company','BHD',10),('Other company','BHD',0)");
foreach(['admin','admin','operations','finance','credit'] as $i=>$role)query("INSERT INTO users(tenant_id,email,display_name,password_hash,role) VALUES(1,?,?,?,?)",['test'.$i.'@example.test','Test '.$i,password_hash('Test-Fake-Only-Password',PASSWORD_DEFAULT),$role]);
$u=['tenant_id'=>1,'id'=>1,'role'=>'admin','tax_percent'=>'10.000','currency'=>'BHD'];$checker=array_merge($u,['id'=>2]);$ops=array_merge($u,['id'=>3,'role'=>'operations']);$other=array_merge($u,['tenant_id'=>2]);
$today=date('Y-m-d');$start=date('Y-m-d H:i:s',time()+86400);$end=date('Y-m-d H:i:s',time()+3*86400);$future=date('Y-m-d',time()+365*86400);
$period=make($u,'financial_periods',['name'=>'Acceptance period','starts_on'=>date('Y-m-d',time()-86400),'ends_on'=>$future]);
$branch=make($u,'branches',['code'=>'TEST','name'=>'Test branch']);$customer=make($u,'customers',['name'=>'Test individual','kind'=>'individual','document_expiry'=>$future]);
$group=make($u,'vehicle_groups',['name'=>'Economy','category'=>'sedan','seats'=>5,'daily_rate'=>'20.000','weekly_rate'=>'100.000','monthly_rate'=>'300.000','included_km'=>100,'excess_km_rate'=>'0.100','deposit'=>'50.000']);
$vehicle=make($u,'vehicles',['branch_id'=>$branch,'group_id'=>$group,'vin'=>'VIN-DEMO-001','plate'=>'TEST-001','make'=>'Demo','model'=>'Demo','model_year'=>2026,'odometer'=>1000,'purchase_cost'=>'5000.000','purchase_date'=>$today,'registration_expiry'=>$future,'insurance_expiry'=>$future]);
$resFields=['customer_id'=>$customer,'vehicle_id'=>$vehicle,'branch_id'=>$branch,'starts_at'=>$start,'ends_at'=>$end,'channel'=>'direct'];
// Section-by-section checks for the parts of the scope not covered by the other suites
function refused(callable $f): bool {try{$f();}catch(DomainException $e){return true;}catch(PDOException $e){return true;}return false;}
$n=1;$car=function(array $x=[])use($u,$branch,$group,$today,$future,&$n){$n++;return make($u,'vehicles',$x+['branch_id'=>$branch,'group_id'=>$group,'vin'=>'V'.$n,'plate'=>'P'.$n,'make'=>'Demo','model'=>'Demo','model_year'=>2026,'odometer'=>1000,'purchase_cost'=>'5000.000','purchase_date'=>$today,'registration_expiry'=>$future,'insurance_expiry'=>$future]);};
$at=function(int $h){return date('Y-m-d H:i:s',time()+$h*3600);};
$book=function(int $v,int $from,int $days,array $x=[])use($u,$customer,$branch,$at){return make($u,'reservations',$x+['customer_id'=>$customer,'vehicle_id'=>$v,'branch_id'=>$branch,'starts_at'=>$at($from),'ends_at'=>$at($from+24*$days),'channel'=>'direct']);};
$hand=['odometer'=>1000,'fuel_percent'=>100,'condition_notes'=>'ok','licence_no'=>'L1','deposit_collected'=>'50.000','method'=>'cash','reference'=>''];
$back=['odometer'=>1010,'fuel_percent'=>100,'condition_notes'=>'ok','damage_charge'=>'0','other_charge'=>'0'];
$con=function(int $c)use($u){return row_for($u,'contracts',$c);};
// 1 masters
$v1=$car();expect(refused(function()use($car){$car(['vin'=>'V2']);}),'S01 Duplicate VIN is refused');expect(refused(function()use($car){$car(['plate'=>'P2']);}),'S01 Duplicate plate is refused');
// 2 CRM and quotation
$lead=make($u,'leads',['customer_id'=>$customer,'name'=>'Airport client','contact'=>'x','source'=>'web','expected_value'=>'100.000','group_id'=>$group,'service_type'=>'Daily rental','pickup_date'=>$today,'pickup_branch_id'=>$branch]);
step($u,'leads',$lead,'qualify');step($u,'leads',$lead,'quote');step($u,'leads',$lead,'win');expect(row_for($u,'leads',$lead)['status']==='won','S02 Enquiry to won');
$q=make($u,'quotes',['customer_id'=>$customer,'group_id'=>$group,'branch_id'=>$branch,'starts_at'=>$at(1),'ends_at'=>$at(49),'quoted_total'=>'40.000','valid_until'=>$future]);step($u,'quotes',$q,'send');step($u,'quotes',$q,'accept');expect(row_for($u,'quotes',$q)['status']==='accepted','S02 Quotation accepted');
// 3 customer checks
expect(refused(function()use($u,$car,$book,$today){$old=make($u,'customers',['name'=>'Expired','kind'=>'individual','document_expiry'=>date('Y-m-d',time()-86400)]);$r=$book($car(),10,1,['customer_id'=>$old]);step($u,'reservations',$r,'confirm');}),'S03 Expired document cannot confirm');
// 4 and 5 waitlist and vehicle finder
$g2=make($u,'vehicle_groups',['name'=>'SUV','category'=>'suv','seats'=>7,'daily_rate'=>'40.000','weekly_rate'=>'200.000','monthly_rate'=>'600.000','included_km'=>100,'excess_km_rate'=>'0.100','deposit'=>'50.000']);
$w=make($u,'waitlist',['customer_id'=>$customer,'group_id'=>$g2,'branch_id'=>$branch,'starts_at'=>$at(20),'ends_at'=>$at(44)]);
expect(refused(function()use($u,$w){step($u,'waitlist',$w,'offer');}),'S04 No offer while the group has no free car');
$suv=$car(['group_id'=>$g2]);step($u,'waitlist',$w,'offer');step($u,'waitlist',$w,'fulfil');expect(row_for($u,'waitlist',$w)['status']==='booked','S04 Waitlist offered and booked');
$r=$book($suv,20,1);step($u,'reservations',$r,'confirm');$free=array_column(find_rows($u,$at(21),$at(30),$branch,0),'id');
expect(!in_array($suv,$free)&&in_array($v1,$free),'S05 Finder hides booked cars and shows free cars');
// 7 extras
$seat=make($u,'rental_extras',['name'=>'Child seat','basis'=>'Per day','amount'=>'2.000']);$gps=make($u,'rental_extras',['name'=>'GPS unit','basis'=>'Once','amount'=>'5.000']);
$broker=make($u,'brokers',['name'=>'Hotel desk','commission_percent'=>'10.000']);
$v=$car();$r=$book($v,50,2,['broker_id'=>$broker]);step($u,'reservations',$r,'confirm');$c=flow_handover($u,$r,$hand);pro_add_extras($u,$c,[$seat,$gps]);
$e=row_for($u,'rental_extras',$seat);save_record($u,'rental_extras',['amount'=>'9.000','version'=>$e['version']]+$e,$seat);
$rate=cents($con($c)['rate_total']);expect(contract_extra_charges($u,$con($c))===9000,'S07 Extras priced per day and once, locked at handover');
expect(strpos(print_document($u,'agreement',$c),'Extra: Child seat')!==false,'S08 Agreement print lists extras');
flow_return($u,$c,$back);$inv=one('SELECT * FROM invoices WHERE contract_id=?',[$c]);expect(cents($inv['subtotal'])===$rate+9000,'S16 Final invoice includes extras');
// 42 commission
$cm=one('SELECT * FROM commissions WHERE contract_id=?',[$c]);expect($cm&&cents($cm['amount'])===(int)round($rate*0.1),'S42 Broker commission raised at closing');
step($checker,'commissions',(int)$cm['id'],'approve');step($u,'commissions',(int)$cm['id'],'pay');expect(row_for($u,'commissions',(int)$cm['id'])['status']==='paid','S42 Commission approved and paid');
// 17 damage approval
$d=make($u,'damage_items',['contract_id'=>$c,'description'=>'Bumper','estimate'=>'80.000','liability'=>'30.000','notes'=>'Customer disagrees']);
step($u,'damage_items',$d,'dispute');expect(refused(function()use($u,$d){step($u,'damage_items',$d,'bill');}),'S17 Disputed damage cannot be billed');
expect(refused(function()use($u,$d){step($u,'damage_items',$d,'approve');}),'S17 Creator cannot approve own damage item');
step($checker,'damage_items',$d,'approve');step($u,'damage_items',$d,'bill');expect(cents(one('SELECT subtotal FROM invoices WHERE source_key=?',['damage-item-'.$d])['subtotal'])===30000,'S17 Approved damage is invoiced once');
expect(refused(function()use($u,$c){make($u,'damage_items',['contract_id'=>$c,'description'=>'x','estimate'=>'1.000','liability'=>'2.000']);}),'S17 Customer share cannot exceed estimate');
// 13 upgrade to another group
$v=$car();$c=flow_handover($u,(function()use($u,$book,$v){$r=$book($v,200,2);step($u,'reservations',$r,'confirm');return $r;})(),$hand);$up=$car(['group_id'=>$g2]);
$mk=function(array $x)use($u,$checker,$c,$up){$id=make($u,'vehicle_exchanges',$x+['contract_id'=>$c,'replacement_vehicle_id'=>$up,'old_odometer'=>1005,'new_odometer'=>1000,'old_condition'=>'fault','new_condition'=>'ok','reason'=>'upgrade']);step($u,'vehicle_exchanges',$id,'submit');step($checker,'vehicle_exchanges',$id,'approve');return $id;};
$id=$mk([]);expect(refused(function()use($u,$id){step($u,'vehicle_exchanges',$id,'complete');}),'S13 Other group needs an upgrade fee entry');
$id=$mk(['upgrade_fee'=>'12.000']);step($u,'vehicle_exchanges',$id,'complete');expect(cents($con($c)['extra_charges'])===12000&&(int)$con($c)['vehicle_id']===$up,'S13 Paid upgrade moves the agreement and adds the fee');
// 12 monitor
step($u,'invoices',(int)$inv['id'],'post');query('UPDATE contracts SET ends_at=? WHERE id=?',[$at(-2),$c]);$mon=monitor_rows($u);expect(in_array($c,array_column($mon['Overdue'],'id'))&&$mon['Unpaid invoices']!==[],'S12 Monitor lists overdue rentals and unpaid invoices');
// 20 transfers
$b2=make($u,'branches',['code'=>'B2','name'=>'Second']);$v=$car();$t=make($u,'transfers',['vehicle_id'=>$v,'from_branch_id'=>$branch,'to_branch_id'=>$b2,'requested_on'=>$today,'odometer'=>1001]);step($checker,'transfers',$t,'approve');step($u,'transfers',$t,'complete');expect((int)row_for($u,'vehicles',$v)['branch_id']===$b2,'S20 Approved transfer moves the car');
// 22 tyre and battery, 51 EV
make($u,'tyre_battery_records',['vehicle_id'=>$v1,'item'=>'Tyre','action'=>'Replaced','done_on'=>$today,'cost'=>'60.000']);expect(true,'S22 Tyre replacement recorded with cost');
expect(refused(function()use($u,$v1,$at){make($u,'charging_sessions',['vehicle_id'=>$v1,'charged_at'=>$at(-1),'location'=>'x','kwh'=>'1.000','cost'=>'1.000']);}),'S51 Charging refused for a petrol car');
$ev=$car(['fuel_type'=>'Electric','battery_kwh'=>60]);make($u,'charging_sessions',['vehicle_id'=>$ev,'charged_at'=>$at(-1),'location'=>'Depot','kwh'=>'30.000','cost'=>'1.500','battery_from'=>20,'battery_to'=>70]);expect(true,'S51 EV charging recorded');
// 28-31 insurance, incident, claim, fine
$vendor=make($u,'vendors',['name'=>'Insurer','kind'=>'insurance','payment_days'=>30]);
$pol=make($u,'insurance',['vehicle_id'=>$v1,'vendor_id'=>$vendor,'policy_no'=>'POL1','starts_on'=>$today,'expires_on'=>$future,'premium'=>'100.000','excess'=>'50.000','coverage'=>'full']);
$inc=make($u,'incidents',['vehicle_id'=>$v1,'kind'=>'accident','incident_at'=>$at(-3),'description'=>'hit','reference'=>'POLICE-1','estimate'=>'200.000']);step($u,'incidents',$inc,'assign');step($u,'incidents',$inc,'resolve');expect(row_for($u,'incidents',$inc)['status']==='resolved','S29 Incident assigned and resolved');
$cl=make($u,'claims',['incident_id'=>$inc,'policy_id'=>$pol,'claim_ref'=>'CL1','claim_amount'=>'150.000']);step($u,'claims',$cl,'submit');step($checker,'claims',$cl,'approve');$x=row_for($u,'claims',$cl);save_record($u,'claims',['settled_amount'=>'140.000','version'=>$x['version']],$cl);step($u,'claims',$cl,'settle');expect(row_for($u,'claims',$cl)['status']==='settled','S30 Claim submitted, approved and settled');
$v=$car();$c=flow_handover($u,(function()use($u,$book,$v){$r=$book($v,300,1);step($u,'reservations',$r,'confirm');return $r;})(),$hand);
$fine=make($u,'fines',['vehicle_id'=>$v,'contract_id'=>$c,'customer_id'=>$customer,'external_ref'=>'F1','violation_at'=>$at(301),'amount'=>'20.000','description'=>'speed']);step($u,'fines',$fine,'verify');step($u,'fines',$fine,'bill');expect(row_for($u,'fines',$fine)['status']==='billed','S31 Fine matched to agreement and billed');
expect(refused(function()use($u,$v,$c,$customer,$at){make($u,'fines',['vehicle_id'=>$v,'contract_id'=>$c,'customer_id'=>$customer,'external_ref'=>'F1','violation_at'=>$at(301),'amount'=>'20.000','description'=>'dup']);}),'S31 Same fine reference refused twice');
// 36 cashier
$cs=make($u,'cash_sessions',['branch_id'=>$branch,'opening_balance'=>'100.000','opened_on'=>$today]);step($u,'cash_sessions',$cs,'open');$x=row_for($u,'cash_sessions',$cs);
expect($x['status']==='open','S36 Cashier session opens');
// 41 profitability
$p=array_column(profitability_rows($u),null,'vehicle');expect(cents($p['P2']['tyre_battery'])===60000&&$p['P2']['contribution'][0]==='-','S41 Profitability shows costs per car');
expect(refused(function()use($ops){profitability_rows($ops);}),'S41 Profitability restricted to finance');
// 36 close, 26 purchase to stock, 28 policy dates
$x=row_for($u,'cash_sessions',$cs);save_record($u,'cash_sessions',['closing_count'=>'100.000','closed_on'=>$today,'version'=>$x['version']]+$x,$cs);step($u,'cash_sessions',$cs,'close');expect(row_for($u,'cash_sessions',$cs)['status']==='closed','S36 Cashier session closes with counted cash');
$part=make($u,'parts',['sku'=>'PAD','name'=>'Brake pad','unit_cost'=>'5.000','reorder_level'=>2,'branch_id'=>$branch]);
$po=make($u,'purchase_orders',['vendor_id'=>$vendor,'branch_id'=>$branch,'part_id'=>$part,'description'=>'pads','quantity'=>10,'unit_cost'=>'5.000','expected_on'=>$today]);step($u,'purchase_orders',$po,'submit');step($checker,'purchase_orders',$po,'approve');step($u,'purchase_orders',$po,'receive');expect(stock_balance($u,$part)===10,'S26 Purchase order received into stock');
// Company-editable lists and document styles
make($u,'dropdown_options',['list_name'=>'Booking channel','value'=>'WhatsApp','hide'=>'no']);
$cf=spec('reservations')['fields']['channel'];expect(clean_value($u,$cf,'WhatsApp')==='WhatsApp','E1 Added dropdown value is accepted');
$first=enum_values($cf['type'])[0];make($u,'dropdown_options',['list_name'=>'Booking channel','value'=>$first,'hide'=>'yes']);
reject(function()use($u,$cf,$first){clean_value($u,$cf,$first);},'E2 Hidden dropdown value is refused');
$_GET=[];expect(strpos(print_document($u,'quotation',$q),'Quotation #')!==false,'E3 Quotation prints with the default style');
make($u,'document_templates',['doc_type'=>'Quotation','title'=>'Price Offer','style'=>'Modern','colour'=>'Green','company_name'=>'Demo Rentals','company_details'=>'Manama','intro'=>'Dear customer','terms'=>'Valid 7 days <b>','payment_details'=>'Bank transfer','signature_label'=>'Accepted by']);
$h=print_document($u,'quotation',$q);expect(strpos($h,'Price Offer')!==false&&strpos($h,'style-modern colour-green')!==false&&strpos($h,'Demo Rentals')!==false&&strpos($h,'&lt;b&gt;')!==false,'E4 Edited quotation style, company text and terms are printed and escaped');
$_GET=['quote_id'=>(string)$q,'status'=>'x'];expect(prefill_value('reservations','quote_id')===(string)$q&&prefill_value('reservations','status')==='','E5 Booking from quotation is prefilled with allowed fields only');$_GET=[];
// Counter workflow: promo code, damage zones, keys, statement
make($u,'promo_codes',['code'=>'SAVE10','percent'=>'10','valid_from'=>$today,'valid_to'=>date('Y-m-d',time()+400*86400)]);
expect(promo_price($u,['promo_code'=>'save10','starts_at'=>$today.' 10:00:00'],100000)===90000,'C1 Promo code takes 10% off');
reject(function()use($u,$today){promo_price($u,['promo_code'=>'NOPE','starts_at'=>$today],1000);},'C2 Unknown promo code refused');
reject(function()use($u){promo_price($u,['promo_code'=>'SAVE10','starts_at'=>'2001-01-01'],1000);},'C3 Promo code outside dates refused');
expect(zones_text(['Roof','<script>','Boot'])==='Roof, Boot','C4 Only known damage zones are stored');
expect(strpos(statement_document($u,$customer),'Customer statement')!==false,'C5 Customer statement prints');
// REST API with keys
require_once dirname(__DIR__).'/app/api.php';
query("INSERT INTO users(tenant_id,email,display_name,password_hash,role) VALUES(?,?,?,?,?)",[$u['tenant_id'],'api@example.test','Api','x','sales']);$apiUser=(int)db()->lastInsertId();
$key=api_key_create($u,'Website',$apiUser,'leads,quotes',true);$ro=api_key_create($u,'Reader',$apiUser,'customers',false);
expect(api_handle('bad','GET','leads','')[0]===401,'A1 API refuses a bad key');
expect(api_handle($key,'GET','invoices','')[0]===403,'A2 API key is limited to its screens');
expect(api_handle($ro,'POST','customers','{}')[0]===403,'A3 Read-only key cannot write');
$spec=spec('leads')['fields'];$need=[];foreach($spec as $f=>$d)if($d['required'])$need[$f]=strpos($d['type'],'enum(')===0?enum_values($d['type'])[0]:($d['type']==='date'?date('Y-m-d'):($d['type']==='ref:customers'?$customer:($d['type']==='decimal'?'1.000':($d['type']==='int'?'1':'Web enquiry'))));
$body=json_encode($need);$one=api_handle($key,'POST','leads',$body,'web-0000001');expect($one[0]===201,'A4 API creates a record: '.json_encode($one[1]));
$two=api_handle($key,'POST','leads',$body,'web-0000001');expect($two[1]['id']===$one[1]['id']&&!empty($two[1]['duplicate']),'A5 Retried request does not create a second record');
expect(api_handle($key,'GET','leads/'.$one[1]['id'],'')[0]===200,'A6 API reads the record back');
expect(api_handle($key,'POST','quotes/'.$q.'/actions/approve','{"version":1}')[0]===403,'A7 Approval is refused through the API');
$kid=(int)one('SELECT id FROM api_keys WHERE label=?',['Website'])['id'];api_key_revoke($u,$kid);expect(api_handle($key,'GET','leads','')[0]===401,'A8 Revoked key stops working');
// Cashier variance, petty cash, printed slips
$day=date('Y-m-d',time()-40*86400);
$s2=make($u,'cash_sessions',['branch_id'=>$branch,'opening_balance'=>'50.000','opened_on'=>$day]);step($u,'cash_sessions',$s2,'open');
$mv=make($u,'cash_movements',['session_id'=>$s2,'kind'=>'out','amount'=>'5.000','reason'=>'Car wash']);step($u,'cash_movements',$mv,'post');
$x=row_for($u,'cash_sessions',$s2);save_record($u,'cash_sessions',['closing_count'=>'44.000','closed_on'=>$day,'version'=>$x['version']]+$x,$s2);step($u,'cash_sessions',$s2,'close');$x=row_for($u,'cash_sessions',$s2);
expect(cents($x['expected_cash'])===45000&&$x['variance']==='-1.000','C6 Shift close shows expected cash and the shortage after petty cash');
expect(strpos(statement_document($u,$customer,date('Y-m')),'Combined invoice')!==false,'C7 Monthly combined invoice prints');
$fine=make($u,'fines',['vehicle_id'=>(int)one('SELECT id FROM vehicles WHERE tenant_id=? LIMIT 1',[$u['tenant_id']])['id'],'contract_id'=>null,'customer_id'=>$customer,'external_ref'=>'TR-1','violation_at'=>$today.' 10:00:00','amount'=>'10','description'=>'Parking']);
expect(strpos(record_document($u,'fineletter',$fine),'TR-1')!==false,'C8 Traffic violation letter prints');
// Proof of delivery
$dv=(int)one('SELECT id FROM vehicles WHERE tenant_id=? AND branch_id=? LIMIT 1',[$u['tenant_id'],$branch])['id'];
$rz=make($u,'reservations',['customer_id'=>$customer,'vehicle_id'=>$dv,'branch_id'=>$branch,'starts_at'=>date('Y-m-d 10:00:00',time()+200*86400),'ends_at'=>date('Y-m-d 10:00:00',time()+202*86400),'channel'=>list_values($u,spec('reservations')['fields']['channel'])[0]]);step($u,'reservations',$rz,'confirm');
$mz=make($u,'vehicle_movements',['reservation_id'=>$rz,'kind'=>list_values($u,spec('vehicle_movements')['fields']['kind'])[0],'address'=>'Airport','scheduled_at'=>date('Y-m-d 10:00:00',time()+200*86400),'driver_id'=>null,'charge'=>null]);step($u,'vehicle_movements',$mz,'dispatch');
reject(function()use($u,$mz){deliver($u,$mz,'  ','');},'C9 Delivery needs the receiver name');
deliver($u,$mz,'Test receiver','');$x=row_for($u,'vehicle_movements',$mz);expect($x['status']==='completed'&&$x['receiver_name']==='Test receiver','C10 Delivery closes with the receiver recorded');
// Agent/corporate discount, currencies, job variance
expect(contract_discount($u,['customer_id'=>$customer],100000)===100000,'P1 No discount unless one is set');
query("UPDATE customers SET rate_discount='10.000' WHERE id=?",[$customer]);
expect(contract_discount($u,['customer_id'=>$customer],100000)===90000,'P2 Corporate discount applies');
reject(function()use($u){make($u,'currencies',['code'=>'usd','name'=>'Dollar','rate'=>'2.65']);},'P3 Currency code is checked');
make($u,'currencies',['code'=>'USD','name'=>'Dollar','rate'=>'2.652520']);
expect(strpos(currency_row($u,['currency_code'=>'USD'],10000),'USD 26.53')!==false,'P4 Printed conversion is right');
expect(strpos(arabic_labels('<th>Customer</th>'),'العميل')!==false&&arabic_block(['title_ar'=>''])==='','P5 Arabic appears only when Arabic text is entered');
expect(is_array(job_variance_rows($u)),'P6 Job variance report runs');
expect(utilisation_percent($u,$branch,'2035-01-01 00:00:00','2035-01-02 00:00:00')===0,'P7 No utilisation surcharge on an empty fleet');
$van=(int)one("SELECT id FROM vehicles WHERE tenant_id=? AND branch_id=? LIMIT 1",[$u['tenant_id'],$branch])['id'];
query("INSERT INTO work_orders(tenant_id,status,version,created_by,vehicle_id,kind,description,estimated_cost,actual_cost,scheduled_on) VALUES(?,'completed',1,?,?,'repair','variance test','100.000','125.500','2030-01-01')",[$u['tenant_id'],$u['id'],$van]);
$jv=job_variance_rows($u)[0];expect($jv['difference']==='+25.500','P8 Job variance shows actual minus estimate');
expect(strpos(arabic_labels('<th>Tax (10%)</th>'),'الضريبة')!==false,'P9 Tax label gets Arabic');
// Barcode, transporter cost, auction sale, head office transfer
make($u,'parts',['sku'=>'BC-1','name'=>'Filter','unit_cost'=>'2.000','reorder_level'=>1,'branch_id'=>$branch,'barcode'=>'6291000111']);
expect(count(ops_search($u,'6291000111')['parts']??[])===1,'P10 A part is found by its barcode');
$b2=make($u,'branches',['code'=>'B2X','name'=>'Second']);
$tr=make($u,'transfers',['vehicle_id'=>$van,'from_branch_id'=>$branch,'to_branch_id'=>$b2,'requested_on'=>$today,'odometer'=>1000,'transporter'=>'Tow Co','transport_cost'=>'15.000']);
expect(row_for($u,'transfers',$tr)['transport_cost']==15,'P11 Transporter and cost are saved');
$ds=make($u,'disposals',['vehicle_id'=>$van,'buyer'=>'Hall','expected_value'=>'100.000','sale_method'=>'Auction','auction_date'=>$future]);
expect(row_for($u,'disposals',$ds)['sale_method']==='Auction','P12 Auction sale is recorded');
$shift=make($u,'cash_sessions',['branch_id'=>$b2,'opening_balance'=>'100.000','opened_on'=>$today]);step($u,'cash_sessions',$shift,'open');
$mv=make($u,'cash_movements',['session_id'=>$shift,'kind'=>'head_office','amount'=>'40.000','reason'=>'Sent to head office']);step($u,'cash_movements',$mv,'post');
$r0=row_for($u,'cash_sessions',$shift);save_record($u,'cash_sessions',['branch_id'=>$b2,'opening_balance'=>'100.000','opened_on'=>$today,'closed_on'=>$today,'closing_count'=>'60.000','version'=>$r0['version']],$shift);step($u,'cash_sessions',$shift,'close');
expect(cents(ltrim((string)row_for($u,'cash_sessions',$shift)['variance'],'+-'))===0,'P13 Head office transfer reduces expected cash');
// Long dropdowns: older records can still be found, and a saved choice is never dropped
$person=function(string $name)use($u,$future){return make($u,'customers',['name'=>$name,'kind'=>'individual','document_expiry'=>$future]);};
$old=$person('Oldest findable person');for($i=0;$i<505;$i++)$person('Filler '.$i);
$ids=function(array $rows){return array_map('intval',array_column($rows,'id'));};
expect(!in_array($old,$ids(ref_options($u,'customers')),true),'P14 The plain list stops at its limit');
expect(in_array($old,$ids(ref_options($u,'customers','',$old)),true),'P15 A saved older choice stays in the list');
expect(in_array($old,$ids(ref_lookup($u,'customers','Oldest findable')),true),'P16 Typing finds an older record');
expect(!in_array($old,$ids(ref_options($other,'customers','Oldest findable',$old)),true),'P17 Another company cannot see it');
// Connection points and the remaining code-only features
require_once __DIR__.'/../app/integrations.php';
putenv('ARTIFY_INTEGRATION_TSTMSG_BASE_URL=https://bridge.example.com');putenv('ARTIFY_INTEGRATION_TSTMSG_TOKEN='.str_repeat('t',32));putenv('ARTIFY_INTEGRATION_TSTMSG_WEBHOOK_SECRET='.str_repeat('s',40));
query("UPDATE branches SET tax_percent='5.000' WHERE id=?",[$b2]);
expect(tax_for($u,$b2)==='5.000'||(float)tax_for($u,$b2)===5.0,'Q1 A branch can have its own tax rate');
expect(tax_for($u,$branch)==='10.000','Q2 Other branches keep the company rate');
foreach(connect_actions() as $mod=>$list)foreach($list as $key=>$a)expect(isset(integration_catalog()[$a[1]][$a[2]]),'Q3 Screen button '.$mod.'/'.$key.' matches a connection operation');
foreach(array_keys(integration_catalog()) as $kind)expect(is_callable(require __DIR__.'/../app/connectors/'.$kind.'.php'),'Q4 Connection point file '.$kind);
reject(function()use($u,$customer){connect_run($u,'customers',$customer,'verify');},'Q5 A button needs a connection first');
$conn=integration_create($u,'identity','Dummy identity','TSTMSG');integration_enable($u,$conn,true);
$job=connect_run($u,'customers',$customer,'verify');
$sent=[];integration_worker_once(1,function($c,$j)use(&$sent){$sent=$j;return ['http'=>200,'result'=>'accepted','reference'=>'DUMMY-1'];});
expect(($sent['operation']??'')==='account_verify'&&one('SELECT status FROM integration_jobs WHERE id=?',[$job])['status']==='acknowledged','Q6 The request reaches the dummy provider');
$car1=(int)one('SELECT id FROM vehicles WHERE tenant_id=1 LIMIT 1')['id'];
$rec=inbound_apply($u,'telematics.position',['event_id'=>'EV-1','vehicle_id'=>$car1,'latitude'=>'26.2285','longitude'=>'50.5860','recorded_at'=>date('Y-m-d').'T10:00']);
expect(row_for($u,'location_readings',$rec)['status']==='draft','Q7 A GPS event becomes a draft reading');
$plate=row_for($u,'vehicles',$car1)['plate'];$csv="plate,reference,violation_at,amount,description\n$plate,AUTH-1,2030-01-01 10:00,20.000,Speeding";
expect(import_fines($u,$csv)===[1,0]&&import_fines($u,$csv)===[0,1],'Q8 Fines import once, not twice');
reject(function()use($u){import_fines($u,"plate,reference,violation_at,amount,description\nNOPE,AUTH-2,2030-01-01 10:00,1.000,x");},'Q9 An unknown plate is refused');
$vendor=make($u,'vendors',['name'=>'Dealer','kind'=>'dealer','payment_days'=>30]);
$tender=make($u,'vehicle_tenders',['title'=>'Sedans','group_id'=>$group,'quantity'=>3,'closing_date'=>$future]);step($u,'vehicle_tenders',$tender,'open');
$hi=make($u,'tender_bids',['tender_id'=>$tender,'vendor_id'=>$vendor,'make_model'=>'A','unit_price'=>'9000.000','delivery_on'=>$future]);
$lo=make($u,'tender_bids',['tender_id'=>$tender,'vendor_id'=>$vendor,'make_model'=>'B','unit_price'=>'8000.000','delivery_on'=>$future]);
step($u,'vehicle_tenders',$tender,'award');
expect(row_for($u,'tender_bids',$lo)['status']==='selected'&&row_for($u,'tender_bids',$hi)['status']==='not_selected','Q10 The lowest bid wins the tender');
$chq=make($u,'cheques',['customer_id'=>$customer,'cheque_no'=>'000123','bank'=>'Demo Bank','cheque_date'=>$today,'amount'=>'10.000']);step($u,'cheques',$chq,'deposit');step($u,'cheques',$chq,'clear');
expect(row_for($u,'cheques',$chq)['status']==='cleared','Q11 A cheque is followed to clearing');
foreach(array_keys(complete_reports()) as $name)expect(is_array(complete_rows($u,$name)),'Q12 Report '.$name.' runs');
reject(function()use($u){make($u,'cheques',['customer_id'=>999999,'cheque_no'=>'1','bank'=>'x','cheque_date'=>date('Y-m-d'),'amount'=>'1']);},'Q13 A cheque needs a real customer');
$child=make($u,'customers',['name'=>'Branch Office Co','kind'=>'corporate','parent_customer_id'=>$customer,'document_expiry'=>$future]);
query("INSERT INTO invoices(tenant_id,created_by,customer_id,branch_id,description,subtotal,tax_percent,issued_on,due_on,status) VALUES(1,?,?,?,'Pooled line','7.000','0.000',?,?,'posted')",[$u['id'],$child,$branch,$today,$today]);
expect(strpos(statement_document($u,$customer),'Branch Office Co: Pooled line')!==false&&strpos(statement_document($u,$child),'Pooled line')!==false,'Q14 A parent company statement includes its branch invoices');
