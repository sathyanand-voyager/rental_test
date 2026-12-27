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
// Acceptance scenarios from page 16 of the functional scope
$bad=[];function check(bool $c,string $l): void {global $bad;echo ($c?'PASS: ':'GAP: ').$l."\n";if(!$c)$bad[]=$l;}
function refused(callable $f): bool {try{$f();}catch(DomainException $e){return true;}return false;}
function run(string $l,callable $f): void {try{$f();}catch(Throwable $e){check(false,$l.' crashed: '.$e->getMessage());}}
$n=1;$car=function(array $x=[])use($u,$branch,$group,$today,$future,&$n){$n++;return make($u,'vehicles',$x+['branch_id'=>$branch,'group_id'=>$group,'vin'=>'V'.$n,'plate'=>'P'.$n,'make'=>'Demo','model'=>'Demo','model_year'=>2026,'odometer'=>1000,'purchase_cost'=>'5000.000','purchase_date'=>$today,'registration_expiry'=>$future,'insurance_expiry'=>$future]);};
$book=function(int $v,int $from,int $days,array $x=[])use($u,$customer,$branch){return make($u,'reservations',$x+['customer_id'=>$customer,'vehicle_id'=>$v,'branch_id'=>$branch,'starts_at'=>date('Y-m-d H:i:s',time()+$from*3600),'ends_at'=>date('Y-m-d H:i:s',time()+($from+24*$days)*3600),'channel'=>'direct']);};
$hand=['odometer'=>1000,'fuel_percent'=>100,'condition_notes'=>'ok','licence_no'=>'L1','deposit_collected'=>'50.000','method'=>'cash','reference'=>''];
$out=function(int $r)use($u,$hand){step($u,'reservations',$r,'confirm');return flow_handover($u,$r,$hand);};
$veh=function(int $v)use($u){return row_for($u,'vehicles',$v);};$con=function(int $c)use($u){return row_for($u,'contracts',$c);};
$v1=$car();$r=$book($v1,1,2);step($u,'reservations',$r,'confirm');
check(refused(function()use($book,$v1,$u){$x=$book($v1,2,1);step($u,'reservations',$x,'confirm');}),'Duplicate booking of the same car is refused');
step($u,'reservations',$r,'no_show');check(!refused(function()use($book,$v1,$u){$x=$book($v1,3,1);step($u,'reservations',$x,'confirm');step($u,'reservations',$x,'cancel');}),'No-show and cancellation release the car');
$held=make($u,'customers',['name'=>'Held','kind'=>'individual','document_expiry'=>$future]);step($u,'customers',$held,'hold');
check(refused(function()use($book,$v1,$u,$held){$x=$book($v1,400,1,['customer_id'=>$held]);step($u,'reservations',$x,'confirm');}),'Rejected (on hold) customer cannot confirm');
$v2=$car();$r=$book($v2,4,2);$c=$out($r);$agreed=cents($con($c)['rate_total']);
$g=row_for($u,'vehicle_groups',$group);save_record($u,'vehicle_groups',['daily_rate'=>'99.000','version'=>$g['version']]+$g,$group);
check(cents($con($c)['rate_total'])===$agreed,'Agreed price stays locked after a price change');
save_record($u,'vehicle_groups',['daily_rate'=>'20.000','version'=>row_for($u,'vehicle_groups',$group)['version']]+$g,$group);
run('Extension',function()use($u,$checker,$c,$con){$old=$con($c);$e=make($u,'extensions',['contract_id'=>$c,'new_end'=>date('Y-m-d H:i:s',strtotime($old['ends_at'])+86400),'reason'=>'more days']);step($u,'extensions',$e,'submit');step($checker,'extensions',$e,'approve');step($u,'extensions',$e,'complete');$new=$con($c);check($new['ends_at']>$old['ends_at']&&cents($new['rate_total'])>cents($old['rate_total']),'Extension moves the end date and adds the charge');});
run('Exchange',function()use($u,$checker,$c,$con,$veh,$car,$book,$v2){$v3=$car();$e=make($u,'vehicle_exchanges',['contract_id'=>$c,'replacement_vehicle_id'=>$v3,'old_odometer'=>1010,'new_odometer'=>1000,'old_condition'=>'fault','new_condition'=>'ok','reason'=>'breakdown']);step($u,'vehicle_exchanges',$e,'submit');step($checker,'vehicle_exchanges',$e,'approve');step($u,'vehicle_exchanges',$e,'complete');
 check((int)$con($c)['vehicle_id']===$v3&&$veh($v3)['status']==='on_rent','Exchange keeps the same agreement on the new car');
 check((int)row_for($u,'reservations',(int)$con($c)['reservation_id'])['vehicle_id']===$v3,'Booking follows the exchanged car');
 check(one("SELECT id FROM vehicle_readiness WHERE vehicle_id=? AND status='pending'",[$v2])!==null,'Exchanged-out car gets a readiness check so it can return to the fleet');});
run('Return after exchange',function()use($u,$c,$con){flow_return($u,$c,['odometer'=>1040,'fuel_percent'=>100,'condition_notes'=>'ok','damage_charge'=>'0','other_charge'=>'0']);check($con($c)['status']==='closed','Exchanged rental returns and closes');});
run('Damage',function()use($u,$car,$book,$out,$con,$veh){$v=$car();$c=$out($book($v,6,1));flow_return($u,$c,['odometer'=>1010,'fuel_percent'=>100,'condition_notes'=>'dent','damage_charge'=>'25.000','other_charge'=>'0']);$i=one('SELECT * FROM invoices WHERE contract_id=?',[$c]);check($i!==null&&cents($i['subtotal'])>=45000,'Damage charge reaches the final invoice');
 check(refused(function()use($book,$v,$u,$out){$out($book($v,8,1));}),'Damaged car cannot go out before readiness');});
run('Extension keeps price-list price',function()use($u,$checker,$car,$branch,$book,$out,$con,$today){$v=$car();$l=make($u,'price_lists',['branch_id'=>$branch,'name'=>'L','effective_date'=>$today]);make($u,'price_list_items',['price_list_id'=>$l,'vehicle_id'=>$v,'rate_type'=>'Per Day','price'=>'40.000','deposit_amount'=>'50.000']);step($u,'price_lists',$l,'activate');$c=$out($book($v,500,2,['rate_type'=>'Per Day']));$old=$con($c);$e=make($u,'extensions',['contract_id'=>$c,'new_end'=>date('Y-m-d H:i:s',strtotime($old['ends_at'])+86400),'reason'=>'x']);step($u,'extensions',$e,'submit');step($checker,'extensions',$e,'approve');step($u,'extensions',$e,'complete');check(cents($con($c)['rate_total'])-cents($old['rate_total'])===40000,'Extension uses the booked price, not the rate card');});
run('Maintenance',function()use($u,$checker,$car,$book,$out){$v=$car();$j=make($u,'work_orders',['vehicle_id'=>$v,'kind'=>'repair','description'=>'brakes','estimated_cost'=>'10.000','scheduled_on'=>date('Y-m-d')]);step($checker,'work_orders',$j,'approve');
 check(refused(function()use($book,$v,$out){$out($book($v,9,1));}),'Approved open repair blocks handover');});
run('Cross-branch',function()use($u,$car,$book,$out,$veh){$b2=make($u,'branches',['code'=>'AIR','name'=>'Airport']);make($u,'price_adjustments',['name'=>'drop','kind'=>'One-way','amount'=>'5.000']);$v=$car();$c=$out($book($v,10,1,['drop_branch_id'=>$b2]));flow_return($u,$c,['odometer'=>1010,'fuel_percent'=>100,'condition_notes'=>'ok','damage_charge'=>'0','other_charge'=>'0']);check((int)$veh($v)['branch_id']===$b2,'Cross-branch return moves the car to the other branch');});
run('Late return',function()use($u,$checker,$car,$branch,$group,$book,$out,$con){$p=make($u,'rental_fee_policies',['branch_id'=>$branch,'group_id'=>$group,'name'=>'late','grace_minutes'=>30,'late_hourly'=>'2.000','fuel_percent_rate'=>'0.100']);step($checker,'rental_fee_policies',$p,'approve');$v=$car();$c=$out($book($v,11,1));
 query('UPDATE contracts SET starts_at=?,ends_at=? WHERE id=?',[date('Y-m-d H:i:s',time()-30*3600),date('Y-m-d H:i:s',time()-6*3600),$c]);flow_return($u,$c,['odometer'=>1010,'fuel_percent'=>50,'condition_notes'=>'ok','damage_charge'=>'0','other_charge'=>'0']);$f=one('SELECT * FROM contract_fee_snapshots WHERE contract_id=?',[$c]);check($f&&cents($f['late_total'])>=10000&&cents($f['fuel_total'])===5000,'Late hours and missing fuel are charged');});
run('Permissions',function()use($other,$v1){check(refused(function()use($other,$v1){row_for($other,'vehicles',$v1);}),'Another company cannot read the car');});
echo count($bad)." gap(s)\n";if($bad)exit(1);
