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
// Artify360 workflow screens
make($u,'rates',['group_id'=>$group,'vehicle_id'=>$vehicle,'travel_type'=>'Inter-City','name'=>'City to city','valid_from'=>$today,'valid_to'=>$future,'daily_rate'=>'30.000','weekly_rate'=>'0.000','monthly_rate'=>'0.000','included_km'=>100,'excess_km_rate'=>'0.100','deposit'=>'50.000','priority'=>1]);
$r=make($u,'reservations',$resFields+['travel_type'=>'Inter-City']);expect(cents(row_for($u,'reservations',$r)['rental_charge'])===60000,'Per-vehicle travel-type price applied');
expect(booking_label($u,row_for($u,'reservations',$r))==='Booked','Status shows Booked');step($u,'reservations',$r,'confirm');
$count=function(){return (int)one('SELECT COUNT(*) n FROM inspections')['n'];};
$hand=['odometer'=>1000,'fuel_percent'=>100,'condition_notes'=>'ok','licence_no'=>'L1','deposit_collected'=>'10.000','method'=>'cash','reference'=>'H1'];
reject(function()use($u,$r,$hand){flow_handover($u,$r,$hand);},'Short deposit blocks handover');
expect($count()===0&&row_for($u,'reservations',$r)['status']==='confirmed','Failed handover saves nothing');
$cid=flow_handover($u,$r,['deposit_collected'=>'50.000']+$hand);expect(booking_label($u,row_for($u,'reservations',$r))==='Active','One-screen handover makes booking Active');
reject(function()use($u,$r,$hand){flow_handover($u,$r,$hand);},'Second handover rejected');
reject(function()use($u,$cid){flow_return($u,$cid,['odometer'=>1,'fuel_percent'=>100,'condition_notes'=>'x']);},'Lower odometer rejected');
flow_return($u,$cid,['odometer'=>1100,'fuel_percent'=>100,'condition_notes'=>'ok','damage_charge'=>'10.000']);
expect(booking_label($u,row_for($u,'reservations',$r))==='Completed'&&row_for($u,'contracts',$cid)['status']==='closed','One-screen return completes booking');
$d=(int)settlement_list($u)[0]['id'];reject(function()use($ops,$d,$today){flow_settle($ops,$d,$today);},'Only finance can settle');
$x=flow_settle($u,$d,$today);expect($x===['refund'=>'0.000','balance_due'=>'27.000'],'Charges above deposit leave balance due (60+10+tax-50)');expect(settlement_list($u)===[]||row_for($u,'deposits',$d)['status']!=='held','Used deposit leaves the queue');
$e=make($u,'workshop_enquiries',['enquiry_date'=>$today,'customer_id'=>$customer,'vehicle_id'=>$vehicle,'service_type'=>'Repair','complaint'=>'Noise']);step($u,'workshop_enquiries',$e,'convert');expect(row_for($u,'work_orders',(int)row_for($u,'workshop_enquiries',$e)['work_order_id'])['status']==='draft','Enquiry becomes job card');
$s=make($u,'service_reminders',['customer_id'=>$customer,'vehicle_id'=>$vehicle,'reminder_type'=>'Insurance','due_date'=>$future]);foreach(['contact','book','done'] as $a)step($u,'service_reminders',$s,$a);expect(row_for($u,'service_reminders',$s)['status']==='done','Reminder follow-up flow');
echo "PASS: workflow screens\n";
// Linked steps: delivery charge, return -> readiness + damage job -> spare issue -> release, balance collection
$future2=['starts_at'=>date('Y-m-d H:i:s',time()+10*86400),'ends_at'=>date('Y-m-d H:i:s',time()+12*86400)];
foreach(query("SELECT id FROM vehicle_readiness WHERE status='pending'")->fetchAll() as $p){save_record($u,'vehicle_readiness',['vehicle_id'=>$vehicle,'contract_id'=>(int)row_for($u,'vehicle_readiness',(int)$p['id'])['contract_id'],'cleaned'=>'yes','fuel_ok'=>'yes','safety_ok'=>'yes','version'=>(int)row_for($u,'vehicle_readiness',(int)$p['id'])['version']],(int)$p['id']);$job=(int)row_for($u,'vehicle_readiness',(int)$p['id'])['work_order_id'];if($job)step($u,'work_orders',$job,'cancel');step($u,'vehicle_readiness',(int)$p['id'],'ready');}
$r=make($u,'reservations',array_merge($resFields,$future2));step($u,'reservations',$r,'confirm');
$mv=make($u,'vehicle_movements',['reservation_id'=>$r,'kind'=>'Delivery','address'=>'Hotel','scheduled_at'=>$future2['starts_at'],'charge'=>'5.000']);step($u,'vehicle_movements',$mv,'dispatch');step($u,'vehicle_movements',$mv,'arrive');
$hand=['odometer'=>1100,'fuel_percent'=>100,'condition_notes'=>'ok','licence_no'=>'L1','deposit_collected'=>'50.000','method'=>'cash','reference'=>''];
$cid=flow_handover($u,$r,$hand);flow_return($u,$cid,['odometer'=>1150,'fuel_percent'=>50,'condition_notes'=>'broken lamp','chk_lights'=>'damaged']);
$rd=one("SELECT * FROM vehicle_readiness WHERE contract_id=?",[$cid]);expect($rd&&$rd['status']==='pending'&&$rd['work_order_id']>0,'Damaged return opens readiness check and job card');
$inv=one('SELECT * FROM invoices WHERE contract_id=?',[$cid]);expect(cents($inv['subtotal'])===cents(row_for($u,'contracts',$cid)['rate_total'])+5000,'Delivery charge is on the closing invoice');
$r2=make($u,'reservations',array_merge($resFields,['starts_at'=>date('Y-m-d H:i:s',time()+20*86400),'ends_at'=>date('Y-m-d H:i:s',time()+22*86400)]));step($u,'reservations',$r2,'confirm');
reject(function()use($u,$r2,$hand){flow_handover($u,$r2,['odometer'=>1150]+$hand);},'Unready vehicle cannot be handed over');
$job=(int)$rd['work_order_id'];step($checker,'work_orders',$job,'approve');step($u,'work_orders',$job,'start');
$part=make($u,'parts',['sku'=>'LAMP','name'=>'Lamp','unit_cost'=>'2.000','reorder_level'=>1,'branch_id'=>$branch]);
$req=make($u,'spare_requisitions',['request_date'=>$today,'branch_id'=>$branch,'part_id'=>$part,'quantity'=>1,'job_id'=>$job]);step($u,'spare_requisitions',$req,'approve');
reject(function()use($u,$req){step($u,'spare_requisitions',$req,'issue');},'No stock blocks issue');expect(row_for($u,'spare_requisitions',$req)['status']==='approved','Failed issue changes nothing');
$in=make($u,'stock_moves',['part_id'=>$part,'move_kind'=>'receipt','quantity'=>3,'reference'=>'GRN1','move_date'=>$today]);step($u,'stock_moves',$in,'post');step($u,'spare_requisitions',$req,'issue');expect(stock_balance($u,$part)===2,'Issue to job card reduces stock');
$set=function(array $extra)use($u,$rd,$vehicle,$cid){$x=row_for($u,'vehicle_readiness',(int)$rd['id']);save_record($u,'vehicle_readiness',['vehicle_id'=>$vehicle,'contract_id'=>$cid,'cleaned'=>'yes','fuel_ok'=>'yes','safety_ok'=>'yes','version'=>$x['version']]+$extra,(int)$x['id']);};$set([]);
expect((int)row_for($u,'vehicle_readiness',(int)$rd['id'])['work_order_id']===$job,'Editing keeps the job card link');
reject(function()use($u,$rd){step($u,'vehicle_readiness',(int)$rd['id'],'ready');},'Open job card blocks readiness');
$w=row_for($u,'work_orders',$job);patch_internal($u,'work_orders',$job,['actual_cost'=>'2.000','completed_on'=>$today]);step($u,'work_orders',$job,'complete');step($u,'vehicle_readiness',(int)$rd['id'],'ready');
$due=collect_list($u);expect(count($due)>0,'Unpaid balance is listed');$first=$due[0];reject(function()use($u,$first){flow_collect($u,(int)$first['id'],['amount'=>'9999','method'=>'cash']);},'Overpayment rejected');
flow_collect($u,(int)$first['id'],['amount'=>$first['balance'],'method'=>'cash']);expect(row_for($u,'invoices',(int)$first['id'])['status']==='paid','Balance collected and invoice paid');
flow_handover($u,$r2,['odometer'=>1150]+$hand);expect(true,'Ready vehicle goes out again');
echo "PASS: linked workflows\n";
foreach(['booking_register','handover_register','return_register','pricing_register','finance_postings'] as $name){$rows=report_rows($u,$name);expect($name==='finance_postings'?is_array($rows):count($rows)>0,"Report $name");}
reject(function()use($ops){report_rows($ops,'finance_postings');},'Operations cannot see finance postings');
$g=make($u,'general_masters',['list_type'=>'Priority','code'=>'H','name'=>'High']);make($u,'geographic_areas',['country'=>'Bahrain','city'=>'Manama']);make($u,'attributes',['name'=>'Colour','attribute_values'=>'White, Black']);step($u,'general_masters',$g,'deactivate');expect(row_for($u,'general_masters',$g)['status']==='inactive','Masters save and deactivate');
// Rental Pricing, standard charges and legacy pricing
$at=function(int $days,int $hours){$s=time()+$days*86400;return ['starts_at'=>date('Y-m-d H:i:s',$s),'ends_at'=>date('Y-m-d H:i:s',$s+$hours*3600)];};
$b=function(array $x)use($u,$resFields){return make($u,'reservations',array_merge($resFields,$x));};
reject(function()use($b,$at){$b(['rate_type'=>'Per Hour']+$at(40,3));},'Hourly booking without a price is refused');
$pl=make($u,'price_lists',['name'=>'2027','branch_id'=>(int)row_for($u,'vehicles',$vehicle)['branch_id'],'effective_date'=>$today]);
$item=['price_list_id'=>$pl,'vehicle_id'=>$vehicle,'deposit_amount'=>'50.000'];
make($u,'price_list_items',$item+['rate_type'=>'Per Hour','price'=>'3.000','min_hours'=>4,'max_hours'=>48]);
make($u,'price_list_items',$item+['rate_type'=>'Per KM','price'=>'0.200','min_km'=>100]);
make($u,'price_list_charges',['price_list_id'=>$pl,'charge_type'=>'Insurance','basis'=>'Per Day','amount'=>'2.000']);
reject(function()use($b,$at){$b(['rate_type'=>'Per Hour']+$at(40,3));},'Draft price list is not used');
step($u,'price_lists',$pl,'activate');
$h=$b(['rate_type'=>'Per Hour']+$at(40,3));expect(cents(row_for($u,'reservations',$h)['rental_charge'])===14000,'Hourly: 4 hour minimum x 3 + daily insurance 2');
reject(function()use($b,$at){$b(['rate_type'=>'Per Hour']+$at(50,60));},'Maximum hours enforced');
$k=$b(['rate_type'=>'Per KM','distance_km'=>40]+$at(45,5));$kr=row_for($u,'reservations',$k);expect(cents($kr['rental_charge'])===22000&&(int)$kr['distance_km']===100,'Per KM: 100 km minimum x 0.2 + insurance');
step($u,'reservations',$k,'confirm');step($u,'reservations',$k,'checkout');$kc=one('SELECT * FROM contracts WHERE reservation_id=?',[$k]);expect((int)$kc['included_km']===100&&cents($kc['excess_km_rate'])===200&&cents($kc['rate_total'])===22000,'Agreement keeps the per-KM terms');
make($u,'legacy_rates',['vehicle_id'=>$vehicle,'rate_type'=>'Fixed','rate'=>'75.000','deposit_amount'=>'20.000','tax_percent'=>'10.000']);
$x=$b(['rate_type'=>'Fixed']+$at(60,30));expect(cents(row_for($u,'reservations',$x)['total_amount'])===82500,'Legacy fixed price with company tax');
make($u,'legacy_rates',['vehicle_id'=>$vehicle,'rate_type'=>'Per Month','rate'=>'200.000','deposit_amount'=>'0.000','tax_percent'=>'5.000']);
reject(function()use($b,$at){$b(['rate_type'=>'Per Month']+$at(70,24));},'Different tax % is refused');
$dash=rental_dashboard($u);expect(count($dash['open'])>0&&isset($dash['open'][0]['next'][1]),'Dashboard lists open rentals with next step');
$pr=report_rows($u,'pricing_register');expect(in_array('Legacy',array_column($pr,'scope'),true)&&in_array('Per Hour',array_column($pr,'billing'),true),'Pricing report shows all price sources');
// Pro features
$base=function(int $d)use($at){return $at($d,48);};
$plain=$b(['rate_type'=>'Per Day']+$base(100));$p0=cents(row_for($u,'reservations',$plain)['rental_charge']);
$s0=strtotime(row_for($u,'reservations',$plain)['starts_at']);
$season=make($u,'price_adjustments',['name'=>'Peak','kind'=>'Season','percent'=>'50.000','date_from'=>date('Y-m-d',$s0+110*86400-100*86400),'date_to'=>date('Y-m-d',$s0+11*86400)]);
$x=$b(['rate_type'=>'Per Day']+$base(110));$got=cents(row_for($u,'reservations',$x)['rental_charge']);expect($got===(int)round($p0*1.5),'Season surcharge applied');step($u,'price_adjustments',$season,'deactivate');
$other2=make($u,'branches',['code'=>'B2','name'=>'Airport']);
reject(function()use($b,$base,$other2){$b(['rate_type'=>'Per Day','drop_branch_id'=>$other2]+$base(120));},'One-way without a price is refused');
make($u,'price_adjustments',['name'=>'Airport drop','kind'=>'One-way','amount'=>'7.000','to_branch_id'=>$other2]);
$x=$b(['rate_type'=>'Per Day','drop_branch_id'=>$other2]+$base(130));expect(cents(row_for($u,'reservations',$x)['rental_charge'])===$p0+7000,'One-way fee added');
reject(function()use($u){make($u,'price_adjustments',['name'=>'bad','kind'=>'Season','percent'=>'1.000']);},'Season needs dates');
putenv('ARTIFY_UPLOAD_DIR='.sys_get_temp_dir().'/a360-up-'.getmypid());
$png='iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
$rows=collect_uploads([],'data:image/png;base64,'.$png,'out');$anyC=(int)one('SELECT id FROM contracts ORDER BY id LIMIT 1')['id'];save_attachments($u,$anyC,$rows);expect(count(attachments_for($u,$anyC))===1,'Signature stored against agreement');
reject(function(){image_row('photo_out','<?php echo 1;');},'Non-image upload refused');
reject(function()use($other,$anyC){save_attachments($other,$anyC,[]);},'Other company cannot attach');
$html=print_document($u,'agreement',$anyC);expect(strpos($html,'Rental agreement #')!==false&&strpos($html,'Customer signature')!==false,'Agreement prints with signature');
$inv=(int)one('SELECT id FROM invoices ORDER BY id LIMIT 1')['id'];expect(strpos(print_document($u,'invoice',$inv),'Total')!==false,'Invoice prints');
$k=kpi_data($u);expect((int)$k['tiles']['Fleet']===1&&cents($k['tiles']['Revenue this month (before tax)'])>0,'Management KPIs calculate');
reject(function()use($ops){kpi_data($ops);},'KPIs are restricted');
