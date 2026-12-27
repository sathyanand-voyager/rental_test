<?php
declare(strict_types=1);
$mysql=getenv('ARTIFY_TEST_MYSQL')==='1';
if($mysql&&getenv('ARTIFY_CONFIRM_DISPOSABLE_DB')!=='YES')throw new RuntimeException('MySQL tests require explicit disposable database confirmation.');
if(!$mysql)define('ARTIFY_SQLITE_TEST',true);
require __DIR__.'/../app/reports.php';require __DIR__.'/../app/operations.php';require __DIR__.'/../app/web.php';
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

// Settings
web_settings_save($u,['booking_enabled'=>'1','kiosk_enabled'=>'1']);$code=one('SELECT public_code FROM web_settings WHERE tenant_id=1')['public_code'];
$w=web_company($code,'booking_enabled');expect($w&&$w['company']==='Test company','W1 booking page opens with the company link');
expect(web_company('000000000000','booking_enabled')===null&&web_company("x' OR 1=1",'kiosk_enabled')===null,'W2 a wrong or hostile link shows nothing');
reject(function()use($ops){web_settings_save($ops,[]);},'W3 only an administrator changes the settings');
reject(function()use($u){web_settings_save($u,['tpl_pickup'=>'<script>']);},'W4 unsafe template names are refused');
// Online booking
$from=date('Y-m-d H:i:s',time()+5*86400);$to=date('Y-m-d H:i:s',time()+7*86400);
$offers=web_offers($w,$branch,$from,$to);expect(count($offers)===1&&$offers[0]['estimate']==='44.000','W5 free group offered with estimate: 2 days x 20 plus 10% tax');
$req=['name'=>'Web Person','email'=>'web@example.test','phone'=>'+973 3333 4444','password'=>'a-long-passphrase','consent'=>'yes','starts_at'=>$from,'ends_at'=>$to,'branch_id'=>$branch,'group_id'=>$group,'notes'=>''];
reject(function()use($w,$req){web_register_and_request($w,['password'=>'short']+$req);},'W6 short password refused');
reject(function()use($w,$req){web_register_and_request($w,['consent'=>'']+$req);},'W7 consent required');
reject(function()use($w,$req){web_register_and_request($w,['group_id'=>999]+$req);},'W8 a group that is not offered is refused');
reject(function()use($w,$req){web_register_and_request($w,['starts_at'=>'2020-01-01 10:00']+$req);},'W9 past pickup refused');
$rid=web_register_and_request($w,$req);$br=one('SELECT * FROM booking_requests WHERE id=?',[$rid]);$nc=one('SELECT * FROM customers WHERE id=?',[$br['customer_id']]);
expect($br['status']==='new'&&$br['tenant_id']==1&&$nc['email']==='web@example.test'&&(float)$nc['credit_limit']==0.0,'W10 sign-up creates a customer with no credit and a new request');
$pu=one('SELECT * FROM portal_users WHERE customer_id=?',[$nc['id']]);expect($pu&&password_verify('a-long-passphrase',$pu['password_hash']),'W11 portal sign-in works with the chosen password');
reject(function()use($w,$req){web_register_and_request($w,$req);},'W12 the same email cannot sign up twice');
make($u,'customers',['name'=>'Old client','kind'=>'individual','email'=>'old@example.test']);
$rid2=web_register_and_request($w,['email'=>'old@example.test']+$req);$br2=one('SELECT * FROM booking_requests WHERE id=?',[$rid2]);
expect(strpos($br2['notes'],'possible duplicate')!==false&&$br2['customer_id']!=one("SELECT id FROM customers WHERE email='old@example.test' ORDER BY id LIMIT 1")['id'],'W13 an existing customer is never taken over, only flagged');
reject(function()use($u,$rid){step($u,'booking_requests',$rid,'approve');},'W13b approval needs a vehicle first');
$v1=$car();save_record($u,'booking_requests',array_intersect_key($br,array_flip(['customer_id','group_id','branch_id','starts_at','ends_at','notes']))+['vehicle_id'=>$v1,'version'=>$br['version']],$rid);step($u,'booking_requests',$rid,'approve');expect(one('SELECT status FROM booking_requests WHERE id=?',[$rid])['status']!=='new','W14 staff approve the online request through the normal workflow');
for($i=0;$i<3;$i++)web_allow(1,'test',3,10);reject(function(){web_allow(1,'test',3,10);},'W15 repeated attempts are limited');
// Kiosk
$v2=$car();$bk=make($u,'reservations',['customer_id'=>$nc['id'],'vehicle_id'=>$v2,'branch_id'=>$branch,'starts_at'=>date('Y-m-d H:i:s',time()+3600),'ends_at'=>date('Y-m-d H:i:s',time()+86400),'channel'=>'web']);step($u,'reservations',$bk,'confirm');
$k=web_company($code,'kiosk_enabled');expect(kiosk_booking($k,(string)$bk,'wrong@example.test')===null&&kiosk_booking($k,'abc','web@example.test')===null,'W16 kiosk shows nothing without the matching email');
$found=kiosk_booking($k,(string)$bk,'WEB@example.test');expect($found&&!isset($found['plate'])&&!isset($found['name']),'W17 kiosk shows the booking without plate or name');
kiosk_arrive($k,$found);kiosk_arrive($k,$found);expect(count(kiosk_arrivals($u))===1,'W18 arrival reaches the counter once');
expect(kiosk_arrivals($other)===[],'W19 another company sees nothing');
// Currency price lists
make($u,'currencies',['code'=>'USD','name'=>'US dollar','rate'=>'2.5']);
reject(function()use($u,$branch,$today){make($u,'price_lists',['name'=>'Bad','branch_id'=>$branch,'effective_date'=>$today,'currency_code'=>'XXX']);},'W20 unknown currency refused');
$v3=$car();$pl=make($u,'price_lists',['name'=>'USD list','branch_id'=>$branch,'effective_date'=>$today,'currency_code'=>'USD']);
make($u,'price_list_items',['price_list_id'=>$pl,'vehicle_id'=>$v3,'rate_type'=>'Per Day','price'=>'50.000','deposit_amount'=>'100.000']);step($u,'price_lists',$pl,'activate');
$q=rental_price($u,['vehicle_id'=>$v3,'rate_type'=>'Per Day','starts_at'=>$from,'ends_at'=>$to]);
expect($q&&$q['rate_total']==='40.000'&&$q['deposit_required']==='40.000','W21 USD 50 a day for 2 days at 2.5 = BHD 40.000, deposit 40.000');
// Automation
$v4=$car(['insurance_expiry'=>date('Y-m-d',time()+5*86400)]);
query("UPDATE booking_requests SET status='new',starts_at=? WHERE id=?",[date('Y-m-d H:i:s',time()-3600),$rid2]);
$r=automation_run(1);expect($r['errors']===0,'W22 the scheduled job runs without errors');
expect($r['done']['Old booking requests closed']===1&&one('SELECT status FROM booking_requests WHERE id=?',[$rid2])['status']==='rejected','W23 a request whose pickup passed is closed');
expect($r['done']['Reminders raised']>=2&&$r['done']['Notices created']>=1,'W24 pickup and insurance reminders raised and shown as notices');
$r2=automation_run(1);expect($r2['errors']===0&&$r2['done']['Reminders raised']===0&&$r2['done']['Old booking requests closed']===0,'W25 running again does not repeat anything');
expect((int)one('SELECT COUNT(*) n FROM automation_runs WHERE tenant_id=1')['n']===2,'W26 every run is recorded');
// Customer messages queue only when a provider and template are set
query("INSERT INTO integration_connections(tenant_id,public_key,kind,label,env_alias,enabled,created_by) VALUES(1,?,'messaging','Test messages','MSG_TEST',1,1)",[str_repeat('a',32)]);$conn=(int)db()->lastInsertId();
web_settings_save($u,['booking_enabled'=>'1','kiosk_enabled'=>'1','message_connection_id'=>$conn,'tpl_pickup'=>'pickup_v1']);
$v5=$car();$bk2=make($u,'reservations',['customer_id'=>$nc['id'],'vehicle_id'=>$v5,'branch_id'=>$branch,'starts_at'=>date('Y-m-d H:i:s',time()+7200),'ends_at'=>date('Y-m-d H:i:s',time()+90000),'channel'=>'web']);step($u,'reservations',$bk2,'confirm');
$r3=automation_run(1);expect($r3['done']['Customer messages queued']===1&&(int)one("SELECT COUNT(*) n FROM integration_jobs WHERE tenant_id=1 AND operation='send_template'")['n']===1,'W27 pickup message queued to the provider');
echo "Online booking, kiosk, automation and currency checks passed.\n";
$_SESSION=['csrf'=>'x'];ob_start();web_settings_screen($u);$html=ob_get_clean();expect(strpos($html,'Test messages')!==false&&strpos($html,'Run now')!==false,'W28 settings page draws with a provider and past runs');
