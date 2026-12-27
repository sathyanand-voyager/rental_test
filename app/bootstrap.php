<?php
declare(strict_types=1);
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Bahrain');
const ROOT = __DIR__ . '/..';
function db(): PDO {
    static $db;
    if (!$db) {
        // Explicit opt-in used ONLY by the isolated CLI integration harness.
        if(defined('ARTIFY_SQLITE_TEST')&&ARTIFY_SQLITE_TEST===true){
            $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
            $db->exec('PRAGMA foreign_keys=ON');$db->sqliteCreateFunction('NOW',function(){return date('Y-m-d H:i:s');});$db->sqliteCreateFunction('CONCAT',function(...$v){return implode('',$v);});
            return $db;
        }
        $dsn=getenv('ARTIFY_DB_DSN'); $user=getenv('ARTIFY_DB_USER'); $pass=getenv('ARTIFY_DB_PASS');
        if (!$dsn || !$user || $pass===false) throw new RuntimeException('Database environment not configured.');
        $db=new PDO($dsn,$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
        $db->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
    }
    return $db;
}
function query(string $sql,array $params=[]): PDOStatement {if(defined('ARTIFY_SQLITE_TEST')&&ARTIFY_SQLITE_TEST===true){$sql=preg_replace('/\s+FOR UPDATE\b/i','',$sql);$sql=str_replace('INSERT IGNORE','INSERT OR IGNORE',$sql);}$s=db()->prepare($sql);$s->execute($params);return $s;}
function one(string $sql,array $params=[]): ?array {$r=query($sql,$params)->fetch();return $r?:null;}
// Versioned address, so browsers can keep the file for a year and still get every update.
function asset(string $file): string {static $v=[];if(!isset($v[$file]))$v[$file]=substr((string)md5_file(__DIR__.'/../public/assets/'.$file),0,8);return 'assets/'.$file.'?v='.$v[$file];}
// Fonts are fetched with the stylesheet, so text does not move after the page appears.
function head_assets(): string {$o='';foreach([400,500,600,700] as $w)$o.='<link rel="preload" href="assets/fonts/poppins-latin-'.$w.'-normal.woff2" as="font" type="font/woff2" crossorigin>';return $o.'<link rel="manifest" href="manifest.json"><link rel="apple-touch-icon" href="assets/icon-192.png"><meta name="theme-color" content="#1173d4"><link rel="stylesheet" href="'.asset('app.css').'">';}
function esc($s): string {return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function specs(): array {static $m; if (!$m) $m=json_decode(file_get_contents(ROOT.'/config/modules.json'),true,512,JSON_THROW_ON_ERROR);return $m;}
function spec(string $m): array {if (!isset(specs()[$m])) throw new DomainException('Unknown module.');return specs()[$m];}
function session_start_secure(): void {
    ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>getenv('APP_ALLOW_HTTP')!=='1','httponly'=>true,'samesite'=>'Lax']);session_start();
    if (!isset($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
}
function csrf_check($token): void {if (!is_string($token)||!hash_equals($_SESSION['csrf']??'', $token)) throw new DomainException('Invalid security token. Refresh and try again.');}
function current_user(): ?array {
    if (!isset($_SESSION['uid'],$_SESSION['last_seen'])) return null;
    if (time()-$_SESSION['last_seen']>1800) {unset($_SESSION['uid'],$_SESSION['last_seen']);return null;}
    $_SESSION['last_seen']=time();
    return one("SELECT u.id,u.tenant_id,u.display_name,u.role,t.name tenant_name,t.currency,t.tax_percent FROM users u JOIN tenants t ON t.id=u.tenant_id WHERE u.id=? AND u.active=1",[$_SESSION['uid']]);
}
function login(string $email,string $password): bool {
    $u=one("SELECT * FROM users WHERE email=?",[strtolower(trim($email))]);
    if (!$u||!$u['active']||$u['role']==='portal_service'||($u['locked_until']&&strtotime($u['locked_until'])>time())) return false;
    if (!password_verify($password,$u['password_hash'])) {
        query('INSERT INTO login_activity(tenant_id,user_id,outcome) VALUES(?,?,?)',[$u['tenant_id'],$u['id'],'failed']);
        $n=(int)$u['failed_attempts']+1;
        query("UPDATE users SET failed_attempts=?,locked_until=? WHERE id=?",[$n>=5?0:$n,$n>=5?date('Y-m-d H:i:s',time()+900):null,$u['id']]);return false;
    }
    query("UPDATE users SET failed_attempts=0,locked_until=NULL WHERE id=?",[$u['id']]);
    query('INSERT INTO login_activity(tenant_id,user_id,outcome) VALUES(?,?,?)',[$u['tenant_id'],$u['id'],'success']);session_regenerate_id(true);$_SESSION['uid']=$u['id'];$_SESSION['last_seen']=time();$_SESSION['csrf']=bin2hex(random_bytes(32));return true;
}
function permit(array $u,string $m,bool $write=false): bool {return $u['role']==='admin'||in_array($u['role'],spec($m)['roles'],true)||(!$write&&$u['role']==='auditor');}
function must(bool $ok,string $message): void {if (!$ok) throw new DomainException($message);}
function cents($v): int {
    $s=(string)$v;must((bool)preg_match('/^\d{1,9}(\.\d{1,3})?$/D',$s),'Invalid monetary amount (maximum 3 decimals).');
    $p=explode('.',$s);return (int)$p[0]*1000+(int)str_pad($p[1]??'',3,'0');
}
function money(int $m): string {return sprintf('%d.%03d',intdiv($m,1000),$m%1000);}
function invoice_total(array $r): int {return cents($r['subtotal'])+intdiv(cents($r['subtotal'])*cents($r['tax_percent'])+50000,100000);}
function enum_values(string $t): array {return explode(',',substr($t,5,-1));}
function ref_module(string $t): ?string {return strpos($t,'ref(')===0?substr($t,4,-1):null;}
function row_for(array $u,string $m,int $id,bool $lock=false): array {
    spec($m);$r=one("SELECT * FROM $m WHERE tenant_id=? AND id=?".($lock?' FOR UPDATE':''),[$u['tenant_id'],$id]);
    must($r!==null,'Record not found in this company.');return $r;
}
function audit(array $u,string $m,int $id,string $action,array $detail=[]): void {
    // Store field names/event identifiers, not customer identity or payment secrets.
    query("INSERT INTO audit_log(tenant_id,actor_id,module,record_id,action,details) VALUES(?,?,?,?,?,?)",[$u['tenant_id'],$u['id'],$m,$id,$action,json_encode($detail,JSON_THROW_ON_ERROR)]);
}
function event(array $u,string $type,int $id,array $data=[]): void {
    query("INSERT INTO outbox(tenant_id,event_type,aggregate_id,payload) VALUES(?,?,?,?)",[$u['tenant_id'],$type,$id,json_encode($data,JSON_THROW_ON_ERROR)]);
}
function tx(callable $fn) {if(db()->inTransaction())return $fn();db()->beginTransaction();try{$x=$fn();db()->commit();return $x;}catch(Throwable $e){db()->rollBack();throw $e;}}
function clean_value(array $u,array $f,$v) {
    if ($v===null||$v==='') {must(!$f['required'],$f['label'].' is required.');return null;}
    must(is_scalar($v),'Invalid field.');$v=trim((string)$v);$t=$f['type'];$ref=ref_module($t);
    if ($ref) {must(ctype_digit($v)&&(int)$v>0,'Invalid reference.');row_for($u,$ref,(int)$v);return (int)$v;}
    if(strpos($t,'enum(')===0){must(in_array($v,list_values($u,$f),true),'Invalid choice.');return $v;}
    if($t==='decimal')return money(cents($v));
    if($t==='int'){must((bool)preg_match('/^\d{1,9}$/D',$v),'Invalid number.');return (int)$v;}
    if($t==='date'||$t==='datetime'){
        $v=str_replace('T',' ',$v);if($t==='datetime'&&strlen($v)===16)$v.=':00';
        $fmt=$t==='date'?'Y-m-d':'Y-m-d H:i:s';$d=DateTimeImmutable::createFromFormat('!'.$fmt,$v);
        must($d!==false&&$d->format($fmt)===$v,'Invalid date/time.');return $v;
    }
    must(strlen($v)<=($t==='long'?20000:255),'Text too long.');return $v;
}
function insert_internal(array $u,string $m,array $fields,?string $state=null): int {
    $s=spec($m);$a=['tenant_id'=>$u['tenant_id'],'created_by'=>$u['id'],'status'=>$state??$s['initial']];
    foreach($fields as $k=>$v){must(isset($s['fields'][$k]),'Unknown field.');$a[$k]=$v;}
    $cols=implode(',',array_keys($a));$marks=implode(',',array_fill(0,count($a),'?'));query("INSERT INTO $m($cols) VALUES($marks)",array_values($a));
    $id=(int)db()->lastInsertId();audit($u,$m,$id,'create');return $id;
}
function patch_internal(array $u,string $m,int $id,array $fields): void {
    spec($m);$set=[];$v=[];foreach($fields as $k=>$value){must($k==='status'||isset(spec($m)['fields'][$k]),'Unknown field.');$set[]="$k=?";$v[]=$value;}
    if(!$set)return;$v[]=$u['tenant_id'];$v[]=$id;query("UPDATE $m SET ".implode(',',$set).",version=version+1 WHERE tenant_id=? AND id=?",$v);
}
function editable_fields(string $m,array $r,array $u): array {
    $initial=spec($m)['initial'];$master=['branches','customers','drivers','vehicle_groups','rates','vendors','parts','documents','insurance'];
    if($r['status']===$initial||in_array($m,$master,true))$fields=array_keys(spec($m)['fields']);
    elseif($m==='contracts'&&$r['status']==='active')$fields=['in_odometer','extra_charges','notes'];
    elseif($m==='work_orders'&&$r['status']==='in_progress')$fields=['actual_cost','completed_on','next_service_date','next_service_km','technician'];
    elseif($m==='collections'&&$r['status']!=='resolved')$fields=['owner','next_follow_up','promise_date','promise_amount','notes'];
    elseif($m==='disputes'&&$r['status']==='review')$fields=['resolution'];
    elseif($m==='claims'&&$r['status']==='approved')$fields=['settled_amount','notes'];
    elseif($m==='disposals'&&$r['status']==='approved')$fields=['sale_value','sale_date','notes'];
    elseif($m==='fines'&&$r['status']==='verified')$fields=['contract_id','customer_id'];
    elseif($m==='spare_requisitions'&&$r['status']==='approved')$fields=['job_id','notes'];
    elseif($m==='damage_items'&&$r['status']==='approved')$fields=['notes'];
    else $fields=[];
    if($m==='customers')$fields=array_diff($fields,['credit_limit','payment_days']);
    if($m==='vehicles')$fields=array_diff($fields,['branch_id','odometer','vin','purchase_cost']);
    if($m==='contracts')$fields=array_diff($fields,['reservation_id','replacement_km','return_branch_id']);
    if($m==='ledger_accounts'||$m==='financial_periods')$fields=[];
    if($m==='customers'&&!in_array($u['role'],['admin','credit'],true))$fields=array_diff($fields,['portal_enabled']);
    if($m==='cash_sessions'&&$r['status']==='open')$fields=['closing_count','closed_on'];
    if($m==='invoices')$fields=array_diff($fields,['source_key']);
    if($m==='lease_offers')$fields=array_diff($fields,['monthly_quote','total_quote','contract_id']);
    if($m==='vehicle_acquisitions')$fields=array_diff($fields,['vehicle_id','asset_id']);
    if($m==='service_calls')$fields=$r['status']==='assigned'?['resolution','estimated_arrival']:array_diff($fields,['work_order_id']);
    if(function_exists('plus_computed_fields'))$fields=array_diff($fields,plus_computed_fields($m));
    if($m==='collection_cases'&&$r['status']==='approved')$fields=['resolution','next_review_on'];
    return array_values($fields);
}
function business_validation(array $u,string $m,array $r): void {
    foreach([['starts_at','ends_at'],['valid_from','valid_to'],['starts_on','expires_on'],['issued_on','due_on'],['starts_on','ends_on']] as $pair)
        if(isset($r[$pair[0]],$r[$pair[1]])) must($r[$pair[1]] >= $r[$pair[0]],'End date cannot precede start date.');
    if(isset($r['starts_at'],$r['ends_at']))must($r['ends_at']>$r['starts_at'],'End must be later than start.');
    foreach(['tax_percent','discount_percent','fuel_percent'] as $f)if(isset($r[$f]))must((float)$r[$f]<=100,'Percentage must be 0–100.');
    if(isset($r['quantity']))must((int)$r['quantity']>0,'Quantity must be positive.');
    if(isset($r['amount'])&&in_array($m,['payments','deposits','fines','expenses','bank_lines'],true))must(cents($r['amount'])>0,'Amount must be positive.');
    if($m==='payments'||$m==='collections'){ $i=row_for($u,'invoices',(int)$r['invoice_id']);must($i['customer_id']==$r['customer_id'],'Invoice customer mismatch.');}
    if($m==='deposits'){ $c=row_for($u,'contracts',(int)$r['contract_id']);must($c['customer_id']==$r['customer_id'],'Contract customer mismatch.');}
    if($m==='reservations'||$m==='contracts'||$m==='trips'){ $v=row_for($u,'vehicles',(int)$r['vehicle_id']);must($v['branch_id']==$r['branch_id'],'Vehicle belongs to another branch.');}
    if($m==='transfers')must($r['from_branch_id']!=$r['to_branch_id'],'Transfer branches must differ.');
}
function rental_prepare(array $u,string $m,array $r,array &$f): void {
    pro_prepare($u,$m,$r,$f);more_validate($u,$m,$r);complete_validate($u,$m,$r);counter_prepare($u,$m,$r);
    if($m==='promo_codes'){must(cents($r['percent'])>0&&cents($r['percent'])<=100000,'Discount must be between 0 and 100%.');must($r['valid_to']>=$r['valid_from'],'End date is before start date.');}
    if($m==='vehicle_movements'){
        $b=row_for($u,'reservations',(int)$r['reservation_id']);must(!in_array($b['status'],['cancelled','no_show'],true),'This booking is not active.');
        must(!one("SELECT id FROM contracts WHERE tenant_id=? AND reservation_id=? AND status IN('closed','cancelled')",[$u['tenant_id'],$b['id']]),'The agreement is already closed.');
        must(($r['charge']??null)===null||$r['charge']===''||cents($r['charge'])>=0,'Charge cannot be negative.');
    }
    if($m==='price_lists'&&($r['currency_code']??'')!=='')company_rate($u,(string)$r['currency_code']);
    if($m==='price_list_items'){$l=row_for($u,'price_lists',(int)$r['price_list_id']);must(row_for($u,'vehicles',(int)$r['vehicle_id'])['branch_id']==$l['branch_id'],'Vehicle belongs to another branch.');}
    if(in_array($m,['price_list_items','price_list_charges','legacy_rates'],true))foreach(['price','amount','rate','deposit_amount','drive_charge','tax_percent'] as $k)must(($r[$k]??null)===null||$r[$k]===''||cents($r[$k])>=0,'Amounts cannot be negative.');
    if($m==='price_adjustments'){
        must($r['kind']!=='Season'||(!empty($r['date_from'])&&!empty($r['date_to'])&&$r['date_to']>=$r['date_from']),'Enter the season dates.');
        must($r['kind']==='One-way'?($r['amount']??'')!=='':($r['percent']??'')!=='','Enter the surcharge % or the one-way fee.');
        must(cents($r['percent']??'0')>=0&&cents($r['amount']??'0')>=0,'Amounts cannot be negative.');
    }
    if($m==='rates'&&!empty($r['vehicle_id']))must(row_for($u,'vehicles',(int)$r['vehicle_id'])['group_id']==$r['group_id'],'Vehicle is not in this vehicle group.');
    if($m==='inspections'&&$r['direction']==='out')must(cents($r['damage_charge']??'0')+cents($r['other_charge']??'0')+cents($r['extra_km_charge']??'0')+cents($r['late_charge']??'0')+cents($r['fuel_charge']??'0')===0,'Charges can only be entered on a return inspection.');
    if($m!=='reservations')return;
    // Rental Pricing, then Legacy Rental Pricing, then the daily/weekly/monthly rate card.
    $p=rental_price($u,$r)??pricing($u,(int)$r['vehicle_id'],(int)$r['customer_id'],$r['starts_at'],$r['ends_at'],$r['travel_type']??null);
    $p['rate_total']=money(promo_price($u,$r,contract_discount($u,$r,price_adjust($u,$r,cents($p['rate_total'])))));
    $f['rental_charge']=$p['rate_total'];$f['km_rate']=$p['km_rate']??null;if(!empty($p['billed_km']))$f['distance_km']=$p['billed_km'];$f['deposit_amount']=money(cents($p['deposit_required']));
    $f['tax_rate']=money(cents(tax_for($u,$r['branch_id']??null)));
    $total=invoice_total(['subtotal'=>$p['rate_total'],'tax_percent'=>$f['tax_rate']]);
    $f['tax_amount']=money($total-cents($p['rate_total']));$f['total_amount']=money($total);
    must(cents($r['advance_amount']??'0')<=$total,'Advance cannot exceed the total.');
}
function save_record(array $u,string $m,array $data,?int $id=null): int {
    must(permit($u,$m,true),'Permission denied.');$s=spec($m);
    return tx(function()use($u,$m,$data,$id,$s){
        $old=$id?row_for($u,$m,$id,true):null;
        if($old)must((int)($data['version']??0)===(int)$old['version'],'This record was changed. Reload.');
        $allowed=$old?editable_fields($m,$old,$u):array_keys($s['fields']);if(function_exists('plus_computed_fields'))$allowed=array_diff($allowed,plus_computed_fields($m));must(count($allowed)>0,'Record is locked.');
        $fields=[];foreach($allowed as $key){if(!$old&&$m==='customers'&&in_array($key,['credit_limit','payment_days'],true))continue;if(!$old&&$m==='invoices'&&$key==='source_key')continue;if(!$old&&$m==='contracts'&&in_array($key,['replacement_km','return_branch_id'],true))continue;if(!$old||array_key_exists($key,$data))$fields[$key]=clean_value($u,$s['fields'][$key],$data[$key]??null);}
        if(!$old&&$m==='invoices')$fields['source_key']=null;
        if(!$old&&$m==='customers'){ $fields['credit_limit']='0.000';$fields['payment_days']=0; }
        $r=array_merge($old??[],$fields);
        if(function_exists('plus_prepare')){plus_prepare($u,$m,$r,$fields);$r=array_merge($old??[],$fields);}
        if(function_exists('advanced_prepare')){advanced_prepare($u,$m,$r,$fields,$id);$r=array_merge($old??[],$fields);}
        business_validation($u,$m,$r);
        rental_prepare($u,$m,$r,$fields);
        if(function_exists('enterprise_validation'))enterprise_validation($u,$m,$r,$id);
        if(!$old)return insert_internal($u,$m,$fields);
        patch_internal($u,$m,$id,$fields);audit($u,$m,$id,'update',['fields'=>array_keys($fields)]);return $id;
    });
}
