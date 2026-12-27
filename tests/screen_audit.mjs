import fs from 'node:fs';import path from 'node:path';import { PHP } from '@php-wasm/universal';import {loadNodeRuntime} from '@php-wasm/node';
const base=process.argv[2],out=process.argv[3];fs.mkdirSync(out,{recursive:true});const php=new PHP(await loadNodeRuntime('7.4',{emscriptenOptions:{processId:48}}));
let phps=[];
function copy(dir,rel=''){php.mkdirTree('/project/'+rel);for(const item of fs.readdirSync(dir,{withFileTypes:true})){const p=path.join(dir,item.name),rp=path.join(rel,item.name);if(item.isDirectory())copy(p,rp);else {let b=fs.readFileSync(p);if(rp==='app/bootstrap.php')b=b.toString().replace("sqlite::memory:","sqlite:/auditdb.sqlite");php.writeFile('/project/'+rp,b);if(rp.endsWith('.php'))phps.push('/project/'+rp);}}}
copy(base);
let r=await php.run({code:'<?php echo PHP_VERSION,"\\n";foreach(json_decode('+JSON.stringify(JSON.stringify(phps))+',true) as $f){token_get_all(file_get_contents($f),TOKEN_PARSE);}echo "Parsed ".count(json_decode('+JSON.stringify(JSON.stringify(phps))+',true))." PHP files";'});fs.writeFileSync(out+'/syntax.txt',r.text);if(r.exitCode!==0)process.exit(1);
r=await php.run({code:'<?php require "/project/tests/unit.php";'});fs.writeFileSync(out+'/unit.txt',r.text);if(r.exitCode!==0)process.exit(1);
r=await php.run({code:'<?php require "/project/tests/enterprise_max.php";'});fs.writeFileSync(out+'/integration.txt',r.text);if(r.exitCode!==0)process.exit(1);
const seed=String.raw`<?php define("ARTIFY_SQLITE_TEST",true);require "/project/app/domain.php";
$u=['tenant_id'=>1,'id'=>1,'role'=>'admin','tax_percent'=>'10.000','currency'=>'BHD'];
$day=date('Y-m-d');$end=date('Y-m-d',time()+30*86400);$startdt=date('Y-m-d H:i:s',time()+20*86400);$enddt=date('Y-m-d H:i:s',time()+22*86400);
save_record($u,'branches',['code'=>'DEMO-2','name'=>'Airport — synthetic']);
$result=[];
for($pass=0;$pass<3;$pass++)foreach(specs() as $m=>$s){
 if(one("SELECT id FROM $m WHERE tenant_id=1 LIMIT 1"))continue;
 $d=[];
 foreach($s['fields'] as $k=>$f){
  $t=$f['type'];$ref=ref_module($t);
  if($ref){ $v=one("SELECT id FROM $ref WHERE tenant_id=1 ORDER BY id LIMIT 1"); if(!$v&&!$f['required'])continue; $d[$k]=$v['id']??null; }
  elseif(!$f['required'])continue;
  elseif(strpos($t,'enum(')===0)$d[$k]=enum_values($t)[0];
  elseif($t==='date')$d[$k]=preg_match('/end|expiry|until|due|to|expected|expires/',$k)?$end:$day;
  elseif($t==='datetime')$d[$k]=preg_match('/end|return|new_end/',$k)?$enddt:$startdt;
  elseif($t==='decimal')$d[$k]=strpos($k,'percent')!==false?'10.000':'5.000';
  elseif($t==='int')$d[$k]=1;
  else $d[$k]='DEMO '.$m.' '.$k;
 }
 // Domain-specific fixture adjustments, never used as production data.
 if($m==='transfers'){$d['from_branch_id']=1;$d['to_branch_id']=2;}
 if($m==='manual_journals'){$d['debit_account_id']=1;$d['credit_account_id']=2;}
 if($m==='credit_notes')$d['invoice_id']=1;
 if($m==='collections'){$d['customer_id']=1;$d['invoice_id']=1;}
 if($m==='drivers'){$d['licence_expiry']=$end;$d['customer_id']=1;}
 if($m==='additional_drivers'){$d['contract_id']=1;}
 if($m==='quotes'){$d['branch_id']=1;}
 if($m==='return_branches')$d['return_branch_id']=2;
 if($m==='vehicle_exchanges'){$d['replacement_vehicle_id']=1;$d['old_odometer']=1250;$d['new_odometer']=1250;}
 try{$id=save_record($u,$m,$d);$result[$m]=['result'=>'created through save_record','id'=>$id];}catch(Throwable $e){$result[$m]=['result'=>'fixture creation not accepted','reason'=>$e->getMessage()];}
}
foreach(specs() as $m=>$s){$r=one("SELECT id FROM $m WHERE tenant_id=1 ORDER BY id LIMIT 1");if($r&&!isset($result[$m]))$result[$m]=['result'=>'existing integration fixture','id'=>$r['id']];}
query("UPDATE tenants SET name='Demo Mobility Company — synthetic audit' WHERE id=1");
query("UPDATE customers SET portal_enabled='yes' WHERE tenant_id=1 AND id=1");
query("INSERT INTO portal_users(tenant_id,customer_id,email,password_hash) VALUES(1,1,'portal@example.test',?)",[password_hash('Synthetic-not-a-real-account',PASSWORD_DEFAULT)]);
echo json_encode($result,JSON_THROW_ON_ERROR);
`;
r=await php.run({code:seed});if(r.exitCode!==0){console.log(r.text);process.exit(1);}const fixtures=JSON.parse(r.text);fs.writeFileSync(out+'/fixtures.json',JSON.stringify(fixtures,null,2));console.log('fixtures',Object.keys(fixtures).length);
const modules=JSON.parse(fs.readFileSync(base+'/config/modules.json','utf8'));
const reports=['fleet_forecast','cash_forecast','collection_priority','maintenance_priority','branch_revenue','availability','fleet','ageing','outstanding','credit','variances','stock','audit','trial_balance','journal','income_summary','balance_summary','payables','notifications','outbox'];
const sessionInit = '<?php define("ARTIFY_SQLITE_TEST",true);putenv("APP_ALLOW_HTTP=1");$_SERVER["REQUEST_METHOD"]="GET";session_id("artify-audit-session");ini_set("session.use_strict_mode","0");session_start();$_SESSION=["uid"=>1,"last_seen"=>time(),"csrf"=>str_repeat("d",64)];session_write_close();';
let check=[];
async function render(key,query,portal=false,logged=true,entry=null){
 let init=sessionInit;if(portal){init='<?php define("ARTIFY_SQLITE_TEST",true);putenv("APP_ALLOW_HTTP=1");$_SERVER["REQUEST_METHOD"]="GET";session_name("ARTIFY_PORTAL");session_id("artify-portal-session");ini_set("session.use_strict_mode","0");session_start();$_SESSION='+ (logged?'["pid"=>1,"last_seen"=>time(),"csrf"=>str_repeat("d",64)]':'[]')+';session_write_close();';}
 if(!logged&&!portal)init=sessionInit.replace('["uid"=>1,"last_seen"=>time(),"csrf"=>str_repeat("d",64)]','[]');
 try {
  const res=await php.run({code:init+'$_GET=json_decode('+JSON.stringify(JSON.stringify(query))+',true);require "/project/public/'+(entry||(portal?'portal.php':'index.php'))+'";'});
  const html=res.text;let err=html.match(/<div class="error">([^<]*)/);let warning=/Fatal error:|Parse error:|<b>Warning<\/b>|<b>Fatal error<\/b>/i.test(html);
  check.push({screen:key,exit:res.exitCode,status:res.exitCode===0&&!err&&!warning&&html.includes('<!doctype html>')?'PASS':'CHECK',error:err?.[1]??(warning?'PHP warning or error':'')});
  fs.writeFileSync(out+'/'+key+'.html',html);
 }catch(e){check.push({screen:key,status:'CHECK',error:String(e)});}
}
await render('dashboard',{});
await render('login',{},false,false);
for(const [k,s] of Object.entries(modules)){
 await render(k+'-list',{page:'module',module:k});
 await render(k+'-new',{page:'module',module:k,new:1});
 if(fixtures[k]?.id)await render(k+'-detail',{page:'module',module:k,id:Number(fixtures[k].id)});
 if(check.length%20===0)console.log('screens',check.length);
}
for(const k of reports)await render('report-'+k,{page:'report',report:k});
await render('tariff-calculator',{page:'quote',vehicle_id:1,customer_id:1,start:'2027-01-10T09:00',end:'2027-01-12T09:00'});
await render('portal-login',{},true,false);
await render('portal',{},true,true);
await render('integration-hub',{},false,true,'integrations.php');
await render('advanced-tools',{mode:'fleet'},false,true,'advanced.php');
await render('advanced-report-builder',{mode:'report',module:'vehicles',run:1,cols:['id','plate','status'],sort:'id'},false,true,'advanced.php');
await render('advanced-statement',{mode:'statement',customer:1,run:1},false,true,'advanced.php');
for(const k of ['management','operations','fleet','fuel','workshop','collections','budget','supplier','residual','drivers','sales','service','bank','login','advance','cash','credit_risk','maintenance_risk','maintenance_forecast','lease_forecast','collection_targets','labour','retention','sales_forecast','geofence_alerts','fraud_flags','chargebacks'])await render('enterprise-'+k,{report:k},false,true,'enterprise.php');
await render('advanced-loyalty',{mode:'loyalty',customer:1,run:1},false,true,'advanced.php');

fs.writeFileSync(out+'/screens.json',JSON.stringify(check,null,2));
console.log('finished',check.length,'checks',check.filter(x=>x.status!=='PASS'));process.exit(0);
