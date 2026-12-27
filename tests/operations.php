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
// Operations views and early-return release
$r=make($u,'reservations',$resFields);step($u,'reservations',$r,'confirm');step($u,'reservations',$r,'checkout');
$cid=(int)one('SELECT id FROM contracts WHERE reservation_id=?',[$r])['id'];
$o=make($u,'inspections',['contract_id'=>$cid,'direction'=>'out','odometer'=>1000,'fuel_percent'=>100,'condition_notes'=>'x']);step($u,'inspections',$o,'complete');
$d=make($u,'deposits',['customer_id'=>$customer,'contract_id'=>$cid,'amount'=>'50.000','method'=>'cash','reference'=>'D','received_on'=>$today]);step($u,'deposits',$d,'hold');step($u,'contracts',$cid,'activate');
$cal=ops_calendar($u);expect($cal['rows'][0]['cells'][1]==='R'&&$cal['rows'][0]['cells'][10]==='','Calendar shows rented and free days');
$i=make($u,'inspections',['contract_id'=>$cid,'direction'=>'in','odometer'=>1010,'fuel_percent'=>100,'condition_notes'=>'x']);step($u,'inspections',$i,'complete');step($u,'contracts',$cid,'return');
$again=make($u,'reservations',$resFields);step($u,'reservations',$again,'confirm');expect(row_for($u,'reservations',$again)['status']==='confirmed','Early return frees the vehicle for new booking');
$box=array_column(ops_dashboard($u),'rows','title');expect(count($box['Returned, waiting to close'])===1,'Returned agreement appears in work list');
expect(isset(ops_search($u,'TEST-001')['vehicles'])&&ops_search($other,'TEST-001')===[]&&ops_search($u,'%%')===[],'Search finds plate, stays inside company, treats % as text');
reject(function()use($u){ops_calendar(array_merge($u,['role'=>'finance']));},'Calendar permission enforced');
echo "PASS: operations views\n";
