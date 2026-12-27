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
reject(function()use($other,$branch){row_for($other,'branches',$branch);},'Tenant-scoped reads');
reject(function()use($ops,$today){make($ops,'financial_periods',['name'=>'Not allowed','starts_on'=>$today,'ends_on'=>$today]);},'Finance role required');
$resFields=['customer_id'=>$customer,'vehicle_id'=>$vehicle,'branch_id'=>$branch,'starts_at'=>$start,'ends_at'=>$end,'channel'=>'direct'];
$r=make($u,'reservations',$resFields);$r2=make($u,'reservations',$resFields);step($u,'reservations',$r,'confirm');reject(function()use($u,$r2){step($u,'reservations',$r2,'confirm');},'Overlapping vehicle reservation blocked');
step($u,'reservations',$r,'checkout');$c=one('SELECT * FROM contracts WHERE tenant_id=1 AND reservation_id=?',[$r]);expect($c!==null,'Reservation checkout generates agreement');
$cid=(int)$c['id'];
$i=make($u,'inspections',['contract_id'=>$cid,'direction'=>'out','odometer'=>1000,'fuel_percent'=>100,'condition_notes'=>'Test']);
step($u,'inspections',$i,'complete');
reject(function()use($u,$cid){step($u,'contracts',$cid,'activate');},'Deposit hold gate');
$d=make($u,'deposits',['customer_id'=>$customer,'contract_id'=>$cid,'amount'=>'50.000','method'=>'cash','reference'=>'DEP-TEST','received_on'=>$today]);
step($u,'deposits',$d,'hold');step($u,'contracts',$cid,'activate');expect(row_for($u,'vehicles',$vehicle)['status']==='on_rent','Activation changes fleet status');
$i2=make($u,'inspections',['contract_id'=>$cid,'direction'=>'in','odometer'=>1250,'fuel_percent'=>100,'condition_notes'=>'Test return']);
step($u,'inspections',$i2,'complete');step($u,'contracts',$cid,'return');step($u,'contracts',$cid,'close');
$invoice=one('SELECT * FROM invoices WHERE tenant_id=1 AND contract_id=?',[$cid]);expect(invoice_total($invoice)===49500,'Final invoice includes rental, excess kilometres and configured tax');
$iid=(int)$invoice['id'];step($u,'invoices',$iid,'post');
$credit=make($u,'credit_notes',['invoice_id'=>$iid,'amount'=>'4.500','reason'=>'Test approved credit','issued_on'=>$today]);
step($u,'credit_notes',$credit,'submit');reject(function()use($u,$credit){step($u,'credit_notes',$credit,'approve');},'Maker-checker approval');
step($checker,'credit_notes',$credit,'approve');step($checker,'credit_notes',$credit,'post');
$alloc=make($u,'deposit_allocations',['deposit_id'=>$d,'invoice_id'=>$iid,'amount'=>'20.000','allocated_on'=>$today]);step($u,'deposit_allocations',$alloc,'post');
$p=make($u,'payments',['customer_id'=>$customer,'invoice_id'=>$iid,'amount'=>'25.000','method'=>'cash','reference'=>'TESTPAY','received_on'=>$today]);step($u,'payments',$p,'post');
expect(row_for($u,'invoices',$iid)['status']==='paid','Credit + deposit + receipt settle invoice');
expect(invoice_balance($u,row_for($u,'invoices',$iid))===0,'Invoice balance zero');
step($u,'deposits',$d,'refund');expect(row_for($u,'deposits',$d)['status']==='refunded','Remainder deposit refund recorded');
$vendor=make($u,'vendors',['name'=>'Test supplier','kind'=>'parts','payment_days'=>30]);
$b=make($u,'supplier_bills',['vendor_id'=>$vendor,'branch_id'=>$branch,'supplier_reference'=>'TEST-AP','subtotal'=>'100.000','tax_percent'=>'10.000','issued_on'=>$today,'due_on'=>$future,'description'=>'Test']);
step($u,'supplier_bills',$b,'post');$sp=make($u,'supplier_payments',['supplier_bill_id'=>$b,'amount'=>'110.000','method'=>'bank','reference'=>'AP-TESTPAY','paid_on'=>$today]);step($u,'supplier_payments',$sp,'post');
expect(row_for($u,'supplier_bills',$b)['status']==='paid','Supplier bill and payment reconcile');
$sum=one('SELECT SUM(debit) d,SUM(credit) c FROM journal_lines WHERE tenant_id=1');expect(abs((float)$sum['d']-(float)$sum['c'])<0.00001,'All journal postings balance');
expect(count(report_rows($u,'trial_balance'))>=10,'Ledger report reads actual accounts');
reject(function()use($u,$iid){step($u,'invoices',$iid,'post');},'Repeat posting rejected');

$prior=count(query('SELECT id FROM journal_headers')->fetchAll());
reject(function()use($u,$today,$future){make($u,'financial_periods',['name'=>'Overlap','starts_on'=>$today,'ends_on'=>$future]);},'Overlapping financial periods blocked');
expect(count(query('SELECT id FROM journal_headers')->fetchAll())===$prior,'Rejected actions leave journal count unchanged');
$customer2=make($u,'customers',['name'=>'Second customer','kind'=>'corporate','document_expiry'=>$future]);
$draft=make($u,'credit_reviews',['customer_id'=>$customer2,'requested_limit'=>'1000.000','payment_days'=>30,'risk'=>'medium','reason'=>'Test approval','review_date'=>$today]);
step($u,'credit_reviews',$draft,'submit');step($checker,'credit_reviews',$draft,'approve');expect(cents(row_for($u,'customers',$customer2)['credit_limit'])===1000000,'Credit approval changes customer limit');
$start2=date('Y-m-d H:i:s',time()+10*86400);$end2=date('Y-m-d H:i:s',time()+12*86400);
$req=make($u,'booking_requests',['customer_id'=>$customer2,'group_id'=>$group,'branch_id'=>$branch,'vehicle_id'=>$vehicle,'starts_at'=>$start2,'ends_at'=>$end2,'notes'=>'Online test']);
step($u,'booking_requests',$req,'approve');
expect(one("SELECT id FROM reservations WHERE tenant_id=1 AND customer_id=? AND starts_at=? AND status='confirmed'",[$customer2,$start2])!==null,'Customer booking request becomes confirmed reservation');
$asset=make($u,'fixed_assets',['vehicle_id'=>$vehicle,'name'=>'Demo asset','acquired_on'=>$today,'cost'=>'5000.000','residual'=>'1000.000','useful_months'=>48]);step($u,'fixed_assets',$asset,'activate');
$depdate=date('Y-m-01',strtotime('+1 month'));
$dep=make($u,'depreciations',['asset_id'=>$asset,'period_on'=>$depdate]);step($u,'depreciations',$dep,'post');
expect(one('SELECT id FROM journal_headers WHERE source_key=?',['dep-'.$dep])!==null,'Depreciation posts a balanced journal');
$sum=one('SELECT SUM(debit) d,SUM(credit) c FROM journal_lines WHERE tenant_id=1');expect(abs((float)$sum['d']-(float)$sum['c'])<0.00001,'All expanded journal postings balance');

expect(count(report_rows($u,'fleet_forecast'))===14,'14-day fleet plan');
expect(count(report_rows($u,'cash_forecast'))===4,'Receivables schedule buckets');
echo "PASS: PHP domain integration (".($mysql?"MySQL, single process":"SQLite, single process; not MySQL/concurrency").").\n";
