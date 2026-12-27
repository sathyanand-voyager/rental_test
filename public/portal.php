<?php
declare(strict_types=1);
require_once __DIR__.'/../app/domain.php';
session_name('ARTIFY_PORTAL');session_start_secure();
header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: same-origin');header('Cache-Control: no-store');header("Content-Security-Policy: default-src 'self'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
$me=null;$message='';$error='';
function portal_login(string $email,string $password): bool {
 $p=one("SELECT p.*,c.portal_enabled,c.status customer_status FROM portal_users p JOIN customers c ON c.id=p.customer_id AND c.tenant_id=p.tenant_id WHERE p.email=?", [strtolower(trim($email))]);
 if(!$p||!$p['active']||$p['portal_enabled']!=='yes'||$p['customer_status']!=='active'||($p['locked_until']&&strtotime($p['locked_until'])>time()))return false;
 if(!password_verify($password,$p['password_hash'])){
  $n=(int)$p['failed_attempts']+1;query('UPDATE portal_users SET failed_attempts=?,locked_until=? WHERE id=?',[$n>=5?0:$n,$n>=5?date('Y-m-d H:i:s',time()+900):null,$p['id']]);return false;
 }
 query('UPDATE portal_users SET failed_attempts=0,locked_until=NULL WHERE id=?',[$p['id']]);
 session_regenerate_id(true);$_SESSION=['pid'=>$p['id'],'csrf'=>bin2hex(random_bytes(32)),'last_seen'=>time()];return true;
}
try{
 if(isset($_SESSION['pid'],$_SESSION['last_seen'])&&time()-$_SESSION['last_seen']<=1800){
  $_SESSION['last_seen']=time();
  $me=one("SELECT p.id,p.customer_id,p.tenant_id,c.name,t.currency,t.tax_percent,t.name company FROM portal_users p JOIN customers c ON c.id=p.customer_id AND c.tenant_id=p.tenant_id JOIN tenants t ON t.id=p.tenant_id WHERE p.id=? AND p.active=1 AND c.portal_enabled='yes' AND c.status='active'",[$_SESSION['pid']]);
 }
 if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check($_POST['csrf']??null);$op=$_POST['op']??'';
  if($op==='login'){must(portal_login((string)($_POST['email']??''),(string)($_POST['password']??'')),'Invalid sign-in.');header('Location: portal.php',true,303);exit;}
  must($me!==null,'Sign in required.');
  if($op==='logout'){$_SESSION=[];session_destroy();header('Location: portal.php',true,303);exit;}
  if($op==='accept_agreement'){must(($_POST['consent']??'')==='yes','Explicit consent required.');max_sign($me,(int)($_POST['acceptance_id']??0),(string)($_POST['snapshot_hash']??''));header('Location: portal.php?accepted=1',true,303);exit;}
  if($op==='request'){
   $actor=one('SELECT u.id,u.tenant_id,u.role,t.tax_percent FROM portal_actor_map m JOIN users u ON u.id=m.user_id AND u.tenant_id=m.tenant_id JOIN tenants t ON t.id=m.tenant_id WHERE m.tenant_id=? AND u.role=\'portal_service\' AND u.active=1',[$me['tenant_id']]);
   must($actor!==null,'Portal provisioning incomplete.');
   tx(function()use($me,$actor){
    $s=spec('booking_requests');$f=['customer_id'=>$me['customer_id'],'vehicle_id'=>null];
    foreach(['group_id','branch_id','starts_at','ends_at','notes'] as $key)$f[$key]=clean_value($actor,$s['fields'][$key],$_POST[$key]??null);
    must($f['starts_at']>=date('Y-m-d H:i:s'),'Booking date must be in the future.');business_validation($actor,'booking_requests',$f);
    $id=insert_internal($actor,'booking_requests',$f);event($actor,'portal.booking_request',$id,['portal_account_id'=>$me['id']]);
   });
   header('Location: portal.php?requested=1',true,303);exit;
  }
  throw new DomainException('Unknown action.');
 }
}catch(DomainException $e){$error=$e->getMessage();}catch(Throwable $e){error_log($e->getMessage());$error='Request could not be processed.';}
function ptoken(): void {echo '<input type="hidden" name="csrf" value="'.esc($_SESSION['csrf']).'">';}
function ptable(array $rows): void {
 if(!$rows){echo '<p>No records.</p>';return;}echo '<div class="table-wrap"><table><thead><tr>';foreach(array_keys($rows[0]) as $k)echo '<th>'.esc(ucwords(str_replace('_',' ',$k))).'</th>';echo '</tr></thead><tbody>';
 foreach($rows as $r){echo '<tr>';foreach($r as $v)echo '<td>'.esc($v).'</td>';echo '</tr>';}echo '</tbody></table></div>';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mobility customer portal</title><?=head_assets()?><script src="<?=asset('theme.js')?>"></script></head><body>
<?php if(!$me):?><main class="login"><section class="card"><h1>Customer portal</h1><p>Manage bookings, agreements and invoices.</p><?php if($error):?><div class="error"><?=esc($error)?></div><?php endif;?><form method="post"><?php ptoken();?><input type="hidden" name="op" value="login"><label>Email<input name="email" type="email" required></label><label>Password<input name="password" type="password" required></label><button>Sign in</button></form></section></main>
<?php else:?><header><div><strong><?=esc($me['company'])?></strong><small>Customer portal / <?=esc($me['name'])?></small></div><form method="post"><?php ptoken();?><input type="hidden" name="op" value="logout"><button class="secondary">Sign out</button></form></header><main>
<h1>My mobility account</h1><?php if($error):?><div class="error"><?=esc($error)?></div><?php endif;if(isset($_GET['requested'])):?><div class="success">Request received. Your booking is not confirmed until the rental office approves it.</div><?php endif;?>
<section class="card"><h2>Request a vehicle</h2><form method="post"><?php ptoken();?><input type="hidden" name="op" value="request"><div class="form-grid">
<label>Vehicle group<select name="group_id" required><?php foreach(query("SELECT id,name FROM vehicle_groups WHERE tenant_id=? AND status='active'",[$me['tenant_id']]) as $r):?><option value="<?=esc($r['id'])?>"><?=esc($r['name'])?></option><?php endforeach;?></select></label>
<label>Branch<select name="branch_id" required><?php foreach(query("SELECT id,name FROM branches WHERE tenant_id=? AND status='active'",[$me['tenant_id']]) as $r):?><option value="<?=esc($r['id'])?>"><?=esc($r['name'])?></option><?php endforeach;?></select></label>
<label>Start<input type="datetime-local" name="starts_at" required></label><label>End<input type="datetime-local" name="ends_at" required></label><label>Notes<textarea name="notes"></textarea></label></div><button>Submit booking request</button></form></section>
<?php $t=$me['tenant_id'];$c=$me['customer_id'];?><section class="card"><h2>Booking requests</h2><?php ptable(query('SELECT id,starts_at,ends_at,status FROM booking_requests WHERE tenant_id=? AND customer_id=? ORDER BY id DESC LIMIT 50',[$t,$c])->fetchAll());?></section>
<section class="card"><h2>Reservations</h2><?php ptable(query('SELECT id,starts_at,ends_at,status FROM reservations WHERE tenant_id=? AND customer_id=? ORDER BY id DESC LIMIT 50',[$t,$c])->fetchAll());?></section>
<?php if(isset($_GET['accepted'])):?><div class="success">Agreement acceptance recorded.</div><?php endif;?>
<section class="card"><h2>Agreements awaiting acceptance</h2>
<?php foreach(query("SELECT a.* FROM agreement_acceptances a JOIN contracts c ON c.tenant_id=a.tenant_id AND c.id=a.contract_id WHERE a.tenant_id=? AND c.customer_id=? AND c.status='draft' AND a.status='sent' ORDER BY a.id DESC",[$t,$c])->fetchAll() as $a):$agreement=row_for($me,'contracts',(int)$a['contract_id']);$snapshot=(string)$a['snapshot_payload'];if(!hash_equals((string)$a['snapshot_hash'],hash('sha256',$snapshot))||!hash_equals((string)$a['snapshot_hash'],hash('sha256',max_agreement_snapshot($agreement,$a['terms']))))continue;?>
<form method="post"><?php ptoken();?><input type="hidden" name="op" value="accept_agreement"><input type="hidden" name="acceptance_id" value="<?=esc($a['id'])?>"><input type="hidden" name="snapshot_hash" value="<?=esc($a['snapshot_hash'])?>">
<h3>Agreement #<?=esc($agreement['id'])?></h3><?php foreach(json_decode($snapshot,true) as $key=>$val):?><p><strong><?=esc(ucwords(str_replace('_',' ',$key)))?>:</strong> <?=esc($val)?></p><?php endforeach;?>
<label><input type="checkbox" name="consent" value="yes" required> I have read and accept the displayed agreement terms.</label><button>Accept agreement</button></form><?php endforeach;?></section>
<section class="card"><h2>Agreements</h2><?php ptable(query('SELECT id,starts_at,ends_at,kind,status FROM contracts WHERE tenant_id=? AND customer_id=? ORDER BY id DESC LIMIT 50',[$t,$c])->fetchAll());?></section>
<section class="card"><h2>Invoices (<?=esc($me['currency'])?>)</h2><?php $items=[];foreach(query("SELECT * FROM invoices WHERE tenant_id=? AND customer_id=? AND status IN('posted','paid','credited','written_off') ORDER BY id DESC LIMIT 50",[$t,$c]) as $i)$items[]=['invoice'=>$i['id'],'issued'=>$i['issued_on'],'due'=>$i['due_on'],'total'=>money(invoice_total($i)),'balance'=>money(invoice_balance($me,$i)),'status'=>$i['status']];ptable($items);?></section></main><?php endif;?></body></html>
