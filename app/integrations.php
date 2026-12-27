<?php
declare(strict_types=1);
require_once __DIR__.'/domain.php';
require_once __DIR__.'/connect.php';
function integration_catalog(): array {
    static $catalog; if (!$catalog) $catalog=json_decode(file_get_contents(ROOT.'/config/integrations.json'),true,512,JSON_THROW_ON_ERROR); return $catalog;
}
function integration_admin(array $u): void {must($u['role']==='admin','Integration administrator required.');}
function integration_connection(array $u,int $id,bool $lock=false): array {
    $c=one('SELECT * FROM integration_connections WHERE tenant_id=? AND id=?'.($lock?' FOR UPDATE':''),[$u['tenant_id'],$id]);must($c!==null,'Connection not found.');return $c;
}
function integration_create(array $u,string $kind,string $label,string $alias): int {
    integration_admin($u);must(isset(integration_catalog()[$kind]),'Unknown integration family.');
    must((bool)preg_match('/^[A-Z][A-Z0-9_]{2,39}$/D',$alias),'Use a unique uppercase runtime alias.');
    $label=trim($label);must($label!==''&&strlen($label)<=100,'Enter a connection label.');
    return tx(function()use($u,$kind,$label,$alias){
       query('INSERT INTO integration_connections(tenant_id,public_key,kind,label,env_alias,created_by) VALUES(?,?,?,?,?,?)',[$u['tenant_id'],bin2hex(random_bytes(16)),$kind,$label,$alias,$u['id']]);
       $id=(int)db()->lastInsertId();audit($u,'integration_connections',$id,'create');return $id;
    });
}
function integration_env(array $c,string $suffix): string {return (string)(getenv('ARTIFY_INTEGRATION_'.$c['env_alias'].'_'.$suffix)?:'');}
function integration_settings(array $c): array {
    $url=integration_env($c,'BASE_URL');$token=integration_env($c,'TOKEN');$secret=integration_env($c,'WEBHOOK_SECRET');
    $parts=parse_url($url);
    must(is_array($parts)&&($parts['scheme']??'')==='https'&&!empty($parts['host'])&&empty($parts['user'])&&empty($parts['pass'])&&!isset($parts['query'],$parts['fragment'])&&!isset($parts['fragment'])&&!isset($parts['query'])&&(!isset($parts['port'])||$parts['port']===443),'Configure an HTTPS bridge URL, without credentials, query or fragment.');
    must((bool)preg_match('/^[a-z0-9.-]+$/iD',$parts['host'])&&strpos($parts['host'],'.')!==false&&!filter_var($parts['host'],FILTER_VALIDATE_IP),'Use a public DNS bridge hostname.');
    must(strlen($token)>=24&&strlen($token)<=512&&!preg_match('/[\x00-\x20\x7f]/',$token)&&strlen($secret)>=32,'Configure runtime token and webhook secret.');
    return ['base'=>rtrim($url,'/'),'host'=>$parts['host'],'token'=>$token,'secret'=>$secret];
}
function integration_enable(array $u,int $id,bool $enabled): void {
    integration_admin($u);tx(function()use($u,$id,$enabled){$c=integration_connection($u,$id,true);if($enabled)integration_settings($c);query('UPDATE integration_connections SET enabled=? WHERE tenant_id=? AND id=?',[$enabled?1:0,$u['tenant_id'],$id]);audit($u,'integration_connections',$id,$enabled?'enable':'disable');});
}
function integration_scalar(string $type,$v) {
    if($type==='id'){must((is_string($v)||is_int($v))&&preg_match('/^[1-9][0-9]{0,8}$/D',(string)$v)===1,'Invalid record ID.');return (int)$v;}
    must(is_string($v),'Text value required.');
    if($type==='money'){must(cents($v)>0,'Amount must be positive.');return money(cents($v));}
    if($type==='currency'){must(preg_match('/^[A-Z]{3}$/D',$v)===1,'Invalid currency.');return $v;}
    if($type==='date')return clean_value([],['label'=>'Date','type'=>'date','required'=>true],$v);
    must(preg_match('/^[A-Za-z0-9][A-Za-z0-9_.:@-]{0,189}$/D',$v)===1,'Use an opaque reference, not raw payment card or identity data.');
    return $v;
}
function integration_payload(array $u,array $c,string $operation,array $payload): array {
    $schema=integration_catalog()[$c['kind']][$operation]??null;must(is_array($schema),'Unsupported operation for connection.');
    must(count($payload)===count($schema)&&!array_diff_key($payload,$schema),'Payload fields must match the operation schema.');
    $out=[];$refs=['invoice_id'=>'invoices','contract_id'=>'contracts','customer_id'=>'customers','supplier_bill_id'=>'supplier_bills','vehicle_id'=>'vehicles','claim_id'=>'claims','reservation_id'=>'reservations','branch_id'=>'branches','group_id'=>'vehicle_groups','rate_id'=>'rates','document_id'=>'documents','inspection_id'=>'inspections','incident_id'=>'incidents','employee_id'=>'employees'];
    foreach($schema as $k=>$type){must(array_key_exists($k,$payload),'Missing '.$k);$out[$k]=integration_scalar($type,$payload[$k]);if(isset($refs[$k]))row_for($u,$refs[$k],$out[$k]);}
    if(isset($out['journal_id']))must(one('SELECT id FROM journal_headers WHERE tenant_id=? AND id=?',[$u['tenant_id'],$out['journal_id']])!==null,'Journal not found.');
    if(isset($out['from'],$out['to']))must($out['to']>=$out['from'],'Invalid date range.');
    if(isset($out['currency']))must($out['currency']===$u['currency'],'Use company currency.');
    if($c['kind']==='payments'&&isset($out['invoice_id'])){$i=row_for($u,'invoices',$out['invoice_id']);must($i['status']==='posted'&&cents($out['amount'])<=invoice_balance($u,$i),'Payment request exceeds posted outstanding invoice.');}
    if($c['kind']==='payments'&&$operation==='charge_recurring'){$r=row_for($u,'contracts',$out['contract_id']);must($r['status']==='active'&&cents($out['amount'])<=cents($r['rate_total']),'Invalid recurring charge.');}
    if($c['kind']==='payments'&&$operation==='authorize_deposit'){$r=row_for($u,'contracts',$out['contract_id']);must(in_array($r['status'],['draft','active'],true)&&cents($out['amount'])<=cents($r['deposit_required']),'Invalid deposit request.');}
    return $out;
}
function integration_enqueue(array $u,int $cid,string $op,array $payload): int {
    integration_admin($u);return tx(function()use($u,$cid,$op,$payload){
       $c=integration_connection($u,$cid,true);must((bool)$c['enabled'],'Enable the configured connection first.');$p=integration_payload($u,$c,$op,$payload);
       query('INSERT INTO integration_jobs(tenant_id,connection_id,operation,request_key,payload,available_at,created_by) VALUES(?,?,?,?,?,?,?)',[$u['tenant_id'],$cid,$op,bin2hex(random_bytes(16)),json_encode($p,JSON_THROW_ON_ERROR),date('Y-m-d H:i:s'),$u['id']]);
       $id=(int)db()->lastInsertId();audit($u,'integration_jobs',$id,'enqueue',['operation'=>$op]);return $id;
    });
}
function integration_transport(array $c,array $j): array {
    $s=integration_settings($c);
    // A provider-specific file in app/connectors may take over from the standard bridge.
    $file=ROOT.'/app/connectors/'.$c['kind'].'.php';
    if(isset(integration_catalog()[$c['kind']])&&is_file($file)){$own=(require $file)($c,$j,json_decode($j['payload'],true,512,JSON_THROW_ON_ERROR));if($own!==null)return $own;}must(function_exists('curl_init'),'Install PHP cURL extension.');
    $ips=gethostbynamel($s['host'])?:[];must(count($ips)>0,'Could not resolve bridge.');
    foreach($ips as $ip)must(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)!==false,'Bridge must resolve to public IPv4.');
    $url=$s['base'].'/v1/'.rawurlencode($c['kind']).'/'.rawurlencode($j['operation']);
    $wire=json_encode(['request_id'=>$j['request_key'],'connection'=>$c['public_key'],'operation'=>$j['operation'],'data'=>json_decode($j['payload'],true,512,JSON_THROW_ON_ERROR)],JSON_THROW_ON_ERROR);
    $body='';$ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$wire,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','Authorization: Bearer '.$s['token'],'Idempotency-Key: '.$j['request_key']],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROXY=>'',CURLOPT_RESOLVE=>[$s['host'].':443:'.$ips[0]],CURLOPT_WRITEFUNCTION=>function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>65536)return 0;$body.=$chunk;return strlen($chunk);}]);
    try{$ok=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);if($ok===false)return ['http'=>$code,'result'=>'transport_uncertain'];}
    finally{curl_close($ch);}
    if($code<200||$code>=300)return ['http'=>$code,'result'=>($code===429||$code>=500?'retryable':'rejected')];
    $r=json_decode($body,true);if(!is_array($r)||($r['request_id']??null)!==$j['request_key']||!in_array($r['status']??'', ['accepted','completed','rejected'],true))return ['http'=>$code,'result'=>'unverified_response'];
    $ref=$r['provider_reference']??null;if($ref!==null){try{$ref=integration_scalar('ref',$ref);}catch(Throwable $e){return ['http'=>$code,'result'=>'unverified_response'];}}
    return ['http'=>$code,'result'=>$r['status'],'reference'=>$ref];
}
// Worker claims under row lock. Ambiguous transmission is never automatically repeated;
// the operator must reconcile with provider first (same idempotency key retained).
function integration_worker_once(int $tenant,callable $transport): bool {
    $job=tx(function()use($tenant){
       $j=one("SELECT j.* FROM integration_jobs j JOIN integration_connections c ON c.tenant_id=j.tenant_id AND c.id=j.connection_id WHERE j.tenant_id=? AND c.enabled=1 AND j.status='queued' AND j.available_at<=? ORDER BY j.id LIMIT 1 FOR UPDATE",[$tenant,date('Y-m-d H:i:s')]);
       if(!$j)return null;query("UPDATE integration_jobs SET status='sending',attempts=attempts+1,started_at=? WHERE tenant_id=? AND id=?",[date('Y-m-d H:i:s'),$tenant,$j['id']]);return $j;
    });
    if(!$job)return false;
    $c=integration_connection(['tenant_id'=>$tenant],(int)$job['connection_id']);
    try{$r=$transport($c,$job);}catch(Throwable $e){$r=['http'=>0,'result'=>'transport_uncertain'];}
    $result=$r['result']??'transport_uncertain';$status=in_array($result,['accepted','completed'],true)?'acknowledged':($result==='rejected'?'rejected':'review');
    // Retries are explicit: not even 429/5xx is assumed to be unsent.
    query("UPDATE integration_jobs SET status=?,http_code=?,provider_reference=?,result_code=? WHERE tenant_id=? AND id=? AND status='sending'",[$status,(int)($r['http']??0),$r['reference']??null,$result,$tenant,$job['id']]);return true;
}
function integration_job_action(array $u,int $id,string $action): void {
    integration_admin($u);tx(function()use($u,$id,$action){$j=one('SELECT * FROM integration_jobs WHERE tenant_id=? AND id=? FOR UPDATE',[$u['tenant_id'],$id]);must($j!==null,'Job not found.');
    if($action==='retry'){must($j['status']==='review'&&(int)$j['attempts']<5,'Retry requires provider reconciliation and fewer than five attempts.');$s='queued';}
    elseif($action==='cancel'){must(in_array($j['status'],['queued','review'],true),'Cannot cancel sent job.');$s='cancelled';}
    elseif($action==='recover'){must($j['status']==='sending'&&strtotime($j['started_at'])<time()-120,'In-flight request must be older than two minutes.');$s='review';}
    else throw new DomainException('Unknown job action.');
    query('UPDATE integration_jobs SET status=?,available_at=? WHERE tenant_id=? AND id=?',[$s,date('Y-m-d H:i:s'),$u['tenant_id'],$id]);audit($u,'integration_jobs',$id,$action);});
}
function integration_signature(string $secret,string $timestamp,string $raw): string {return hash_hmac('sha256',$timestamp.'.'.$raw,$secret);}
function integration_webhook(array $c,string $ts,string $signature,string $raw): array {
    must((bool)$c['enabled'],'Connection disabled.');
    must(strlen($raw)<=65536&&preg_match('/^\d{10}$/D',$ts)===1&&abs(time()-(int)$ts)<=300,'Webhook outside freshness window.');
    $secret=integration_env($c,'WEBHOOK_SECRET');must(strlen($secret)>=32&&preg_match('/^[a-f0-9]{64}$/D',$signature)===1&&hash_equals(integration_signature($secret,$ts,$raw),$signature),'Invalid webhook signature.');
    $p=json_decode($raw,true,64,JSON_THROW_ON_ERROR);must(is_array($p)&&!array_diff_key($p,array_flip(['event_id','event_type','provider_reference','request_id','status','amount','currency','customer_id','branch_id','group_id','starts_at','ends_at','vehicle_id','invoice_id','latitude','longitude','recorded_at','external_ref','violation_at','description','location','charged_at','kwh','cost'])),'Invalid event fields.');
    $event=integration_scalar('ref',$p['event_id']??null);must(strlen($event)<=128,'Event ID too long.');$type=$p['event_type']??'';
    must(is_string($type)&&($type==='booking.request'&&$c['kind']==='booking'||$type===$c['kind'].'.status'||isset(inbound_targets()[$type])&&inbound_targets()[$type][0]===$c['kind']),'Unsupported event type.');
    if(isset($p['request_id'])){must(is_string($p['request_id'])&&preg_match('/^[a-f0-9]{32}$/D',$p['request_id'])===1,'Invalid request ID.');must(one('SELECT id FROM integration_jobs WHERE tenant_id=? AND connection_id=? AND request_key=?',[$c['tenant_id'],$c['id'],$p['request_id']])!==null,'Unknown request.');}
    if(isset($p['provider_reference']))integration_scalar('ref',$p['provider_reference']);
    if(isset($p['status']))must(is_string($p['status'])&&in_array($p['status'],['accepted','completed','rejected','pending','failed','cancelled','settled'],true),'Invalid event status.');
    if(isset($p['amount']))integration_scalar('money',$p['amount']);if(isset($p['currency']))integration_scalar('currency',$p['currency']);
    foreach(['customer_id','branch_id','group_id'] as $k)if(isset($p[$k]))integration_scalar('id',$p[$k]);
    foreach(['starts_at','ends_at'] as $k)if(isset($p[$k]))clean_value([],['label'=>$k,'type'=>'datetime','required'=>true],$p[$k]);
    $hash=hash('sha256',$raw);
    return tx(function()use($c,$event,$type,$p,$hash){
       integration_connection(['tenant_id'=>$c['tenant_id']],(int)$c['id'],true); // serialize event-key check
       $existing=one('SELECT id,body_sha FROM integration_inbox WHERE connection_id=? AND event_key=?',[$c['id'],$event]);
       if($existing){must(hash_equals($existing['body_sha'],$hash),'Event ID conflicts with previous body.');return ['id'=>(int)$existing['id'],'duplicate'=>true];}
       query('INSERT INTO integration_inbox(tenant_id,connection_id,event_key,event_type,payload,body_sha) VALUES(?,?,?,?,?,?)',[$c['tenant_id'],$c['id'],$event,$type,json_encode($p,JSON_THROW_ON_ERROR),$hash]);
       return ['id'=>(int)db()->lastInsertId(),'duplicate'=>false];
    });
}
function integration_review(array $u,int $id,string $action,string $note): void {
    integration_admin($u);must(in_array($action,['acknowledge','import_booking','apply','reject'],true),'Invalid review action.');$note=trim($note);must($note!==''&&strlen($note)<=255,'Enter review note.');
    tx(function()use($u,$id,$action,$note){
      $r=one('SELECT * FROM integration_inbox WHERE tenant_id=? AND id=? FOR UPDATE',[$u['tenant_id'],$id]);must($r&&$r['status']==='received','Event already reviewed.');
      if($action==='import_booking'){
       must($r['event_type']==='booking.request','Only booking events may create booking requests.');$p=json_decode($r['payload'],true,64,JSON_THROW_ON_ERROR);
       $f=['vehicle_id'=>null,'notes'=>'Partner event #'.$id];foreach(['customer_id','branch_id','group_id','starts_at','ends_at'] as $k)$f[$k]=clean_value($u,spec('booking_requests')['fields'][$k],$p[$k]??null);
       business_validation($u,'booking_requests',$f);must($f['starts_at']>=date('Y-m-d H:i:s'),'Booking must be in future.');
       $b=insert_internal($u,'booking_requests',$f);event($u,'partner.booking_request',$b,['inbox_id'=>$id]);
      }
      if($action==='apply')inbound_apply($u,$r['event_type'],json_decode($r['payload'],true,64,JSON_THROW_ON_ERROR));
      query('UPDATE integration_inbox SET status=?,review_note=?,reviewed_by=?,reviewed_at=? WHERE tenant_id=? AND id=?',[$action==='reject'?'rejected':'reviewed',$note,$u['id'],date('Y-m-d H:i:s'),$u['tenant_id'],$id]);audit($u,'integration_inbox',$id,$action);
    });
}
// Mapping is code-owned: only safe, informational export operations may run automatically.
function integration_routes_catalog(): array {
    return [
       'accounting'=>['invoices.post'=>['invoice_export','invoice_id'],'supplier_bills.post'=>['supplier_bill_export','supplier_bill_id']],
       'booking'=>['reservations.confirm'=>['reservation_status','reservation_id'],'reservations.cancel'=>['reservation_status','reservation_id'],'reservations.no_show'=>['reservation_status','reservation_id']],
       'document'=>[],
       'messaging'=>['invoice.reminder'=>['send_invoice','invoice_id'],'invoices.post'=>['send_invoice','invoice_id'],'contract.expiry'=>['send_agreement','contract_id']],
       'einvoice'=>['invoices.post'=>['submit','invoice_id']],
    ];
}
function integration_route_create(array $u,int $cid,string $event): int {
    integration_admin($u);return tx(function()use($u,$cid,$event){
      $c=integration_connection($u,$cid,true);must((bool)$c['enabled'],'Enable connection first.');
      $map=integration_routes_catalog()[$c['kind']][$event]??null;must(is_array($map),'This event cannot be routed for the provider.');
      $last=one('SELECT COALESCE(MAX(id),0) n FROM outbox WHERE tenant_id=?',[$u['tenant_id']]);
      query('INSERT INTO integration_routes(tenant_id,connection_id,event_type,operation,last_outbox_id,created_by) VALUES(?,?,?,?,?,?)',[$u['tenant_id'],$cid,$event,$map[0],$last['n'],$u['id']]);$id=(int)db()->lastInsertId();audit($u,'integration_routes',$id,'create');return $id;
    });
}
function integration_route_disable(array $u,int $id): void {
   integration_admin($u);tx(function()use($u,$id){$r=one('SELECT * FROM integration_routes WHERE tenant_id=? AND id=? FOR UPDATE',[$u['tenant_id'],$id]);must($r!==null,'Route not found.');query('UPDATE integration_routes SET enabled=0 WHERE tenant_id=? AND id=?',[$u['tenant_id'],$id]);audit($u,'integration_routes',$id,'disable');});
}
function integration_route_dispatch(int $tenant): int {
    $count=0;foreach(query("SELECT id FROM integration_routes WHERE tenant_id=? AND enabled=1 ORDER BY id LIMIT 500",[$tenant])->fetchAll() as $x){
       $count+=tx(function()use($tenant,$x){
          $r=one('SELECT * FROM integration_routes WHERE tenant_id=? AND id=? FOR UPDATE',[$tenant,$x['id']]);if(!$r||!$r['enabled'])return 0;
          $c=integration_connection(['tenant_id'=>$tenant],(int)$r['connection_id']);if(!$c['enabled'])return 0;
          $u=one('SELECT u.id,u.role,u.tenant_id,t.currency,t.tax_percent FROM users u JOIN tenants t ON t.id=u.tenant_id WHERE u.id=? AND u.tenant_id=? AND u.active=1 AND u.role=?',[$r['created_by'],$tenant,'admin']);if(!$u)return 0;
          $map=integration_routes_catalog()[$c['kind']][$r['event_type']]??null;if(!$map||$map[0]!==$r['operation'])return 0;
          $n=0;foreach(query('SELECT id,aggregate_id FROM outbox WHERE tenant_id=? AND event_type=? AND id>? ORDER BY id LIMIT 50',[$tenant,$r['event_type'],$r['last_outbox_id']])->fetchAll() as $e){
             $p=integration_payload($u,$c,$map[0],[$map[1]=>(int)$e['aggregate_id']]);
             query('INSERT INTO integration_jobs(tenant_id,connection_id,operation,request_key,payload,available_at,created_by) VALUES(?,?,?,?,?,?,?)',[$tenant,$c['id'],$map[0],bin2hex(random_bytes(16)),json_encode($p,JSON_THROW_ON_ERROR),date('Y-m-d H:i:s'),$u['id']]);
             query('UPDATE integration_routes SET last_outbox_id=? WHERE tenant_id=? AND id=?',[$e['id'],$tenant,$r['id']]);$n++;
          }return $n;
       });
    }return $count;
}
// Signed, request-scoped record fetch: no general tenant browsing or arbitrary table selection.
function integration_fetch(array $c,string $ts,string $sig,string $raw): array {
    must((bool)$c['enabled'],'Connection disabled.');must(strlen($raw)<=2048&&preg_match('/^\d{10}$/D',$ts)===1&&abs(time()-(int)$ts)<=300,'Invalid fetch request.');
    $secret=integration_env($c,'WEBHOOK_SECRET');must(strlen($secret)>=32&&preg_match('/^[a-f0-9]{64}$/D',$sig)===1&&hash_equals(integration_signature($secret,$ts,$raw),$sig),'Signature rejected.');
    $p=json_decode($raw,true,16,JSON_THROW_ON_ERROR);must(is_array($p)&&count($p)===2&&is_string($p['request_id']??null)&&is_string($p['entity']??null),'Request ID and entity required.');
    must(preg_match('/^[a-f0-9]{32}$/D',$p['request_id'])===1,'Invalid request ID.');
    $j=one("SELECT operation,payload FROM integration_jobs WHERE tenant_id=? AND connection_id=? AND request_key=? AND status IN('sending','acknowledged','review')",[$c['tenant_id'],$c['id'],$p['request_id']]);must($j!==null,'Request not found.');
    $payload=json_decode($j['payload'],true,32,JSON_THROW_ON_ERROR);
    $catalog=[
      'invoice_id'=>['invoices',['id','customer_id','branch_id','contract_id','description','subtotal','tax_percent','issued_on','due_on','status']],
      'contract_id'=>['contracts',['id','customer_id','vehicle_id','branch_id','kind','starts_at','ends_at','rate_total','deposit_required','status']],
      'customer_id'=>['customers',['id','kind','name','email','phone','status']],
      'vehicle_id'=>['vehicles',['id','plate','vin','make','model','model_year','odometer','branch_id','group_id','status']],
      'branch_id'=>['branches',['id','code','name','status']],
      'group_id'=>['vehicle_groups',['id','name','category','daily_rate','weekly_rate','monthly_rate','status']],
      'rate_id'=>['rates',['id','name','group_id','branch_id','customer_id','valid_from','valid_to','daily_rate','weekly_rate','monthly_rate','status']],
      'reservation_id'=>['reservations',['id','branch_id','vehicle_id','starts_at','ends_at','status']],
      'supplier_bill_id'=>['supplier_bills',['id','vendor_id','branch_id','supplier_reference','subtotal','tax_percent','issued_on','due_on','status']],
      'claim_id'=>['claims',['id','status']],
      'inspection_id'=>['inspections',['id','contract_id','direction','odometer','fuel_percent','status']],
      'incident_id'=>['incidents',['id','vehicle_id','kind','incident_at','status']],
      'employee_id'=>['employees',['id','status']],
      'document_id'=>['documents',['id','status']]
    ];
    $entity=$p['entity'];
    // A message about an invoice or agreement needs that record's customer contact.
    if($entity==='customer_id'&&!isset($payload['customer_id']))foreach(['invoice_id'=>'invoices','contract_id'=>'contracts'] as $k=>$t)if(isset($payload[$k])){$o=one("SELECT customer_id FROM $t WHERE tenant_id=? AND id=?",[$c['tenant_id'],$payload[$k]]);if($o)$payload['customer_id']=(int)$o['customer_id'];}
    must(isset($catalog[$entity],$payload[$entity]),'Entity not authorized for this request.');
    [$table,$fields]=$catalog[$entity];$r=one('SELECT '.implode(',',$fields).' FROM '.$table.' WHERE tenant_id=? AND id=?',[$c['tenant_id'],$payload[$entity]]);must($r!==null,'Record unavailable.');return ['request_id'=>$p['request_id'],'entity'=>$entity,'record'=>$r];
}
