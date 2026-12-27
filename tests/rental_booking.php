<?php
declare(strict_types=1);
$mysql=getenv('ARTIFY_TEST_MYSQL')==='1';
if($mysql&&getenv('ARTIFY_CONFIRM_DISPOSABLE_DB')!=='YES')throw new RuntimeException('MySQL tests require explicit disposable database confirmation.');
if(!$mysql)define('ARTIFY_SQLITE_TEST',true);
require __DIR__.'/../app/reports.php';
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
// Rental booking -> handover -> return -> deposit settlement
$r=make($u,'reservations',$resFields+['rental_type'=>'Self Drive','travel_type'=>'Within City','advance_amount'=>'10.000','rental_charge'=>'1.000','total_amount'=>'1.000']);
$row=row_for($u,'reservations',$r);
expect(cents($row['rental_charge'])===40000&&cents($row['tax_amount'])===4000&&cents($row['total_amount'])===44000&&cents($row['deposit_amount'])===50000,'Booking priced on server, typed amounts ignored');
reject(function()use($u,$resFields){make($u,'reservations',$resFields+['advance_amount'=>'999.000']);},'Advance above total rejected');
query("UPDATE vehicle_groups SET daily_rate='90.000' WHERE id=?",[$group]);
step($u,'reservations',$r,'confirm');step($u,'reservations',$r,'checkout');
$c=one('SELECT * FROM contracts WHERE reservation_id=?',[$r]);$cid=(int)$c['id'];expect(cents($c['rate_total'])===40000,'Agreed booking price kept after rate change');
$bare=make($u,'vehicles',['branch_id'=>$branch,'group_id'=>$group,'vin'=>'VIN-B','plate'=>'B-1','make'=>'Demo','model'=>'Demo','model_year'=>2026,'odometer'=>5,'purchase_cost'=>'1.000','purchase_date'=>$today,'registration_expiry'=>$future,'insurance_expiry'=>$future]);
$rb=insert_internal($u,'reservations',['customer_id'=>$customer,'vehicle_id'=>$bare,'branch_id'=>$branch,'starts_at'=>$start,'ends_at'=>$end,'channel'=>'web']);step($u,'reservations',$rb,'confirm');
expect(row_for($u,'reservations',$rb)['total_amount']!==null&&row_for($u,'reservations',$rb)['status']==='confirmed','Online booking is priced when confirmed');
$base=['contract_id'=>$cid,'fuel_percent'=>100,'condition_notes'=>'Test'];
reject(function()use($u,$base){make($u,'inspections',$base+['direction'=>'out','odometer'=>1000,'damage_charge'=>'5.000']);},'Charges on handover rejected');
$out=make($u,'inspections',$base+['direction'=>'out','odometer'=>1000,'licence_no'=>'LIC-1','chk_tyres'=>'ok']);step($u,'inspections',$out,'complete');
$d=make($u,'deposits',['customer_id'=>$customer,'contract_id'=>$cid,'amount'=>'50.000','method'=>'cash','reference'=>'D1','received_on'=>$today]);step($u,'deposits',$d,'hold');step($u,'contracts',$cid,'activate');
$in=make($u,'inspections',$base+['direction'=>'in','odometer'=>1100,'damage_charge'=>'10.000','other_charge'=>'5.000','chk_tools'=>'missing']);step($u,'inspections',$in,'complete');
step($u,'contracts',$cid,'return');step($u,'contracts',$cid,'close');
$inv=one('SELECT * FROM invoices WHERE contract_id=?',[$cid]);expect(invoice_total($inv)===60500,'Invoice = rental 40 + damage 10 + other 5 + 10% tax');
$iid=(int)$inv['id'];step($u,'invoices',$iid,'post');
$al=make($u,'deposit_allocations',['deposit_id'=>$d,'invoice_id'=>$iid,'amount'=>'20.000','allocated_on'=>$today]);step($u,'deposit_allocations',$al,'post');
$s=report_rows($u,'deposit_settlement')[0];
expect($s['used']==='20.000'&&$s['balance_due']==='40.500'&&$s['deposit_left']==='30.000'&&$s['refunded']==='0.000','Settlement before refund');
step($u,'deposits',$d,'refund');$s=report_rows($u,'deposit_settlement')[0];expect($s['refunded']==='30.000'&&$s['deposit_left']==='0.000','Settlement after refund');
reject(function()use($ops){report_rows($ops,'deposit_settlement');},'Settlement report limited to finance roles');
echo "PASS: rental booking flow\n";
