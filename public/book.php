<?php
declare(strict_types=1);
require_once __DIR__.'/../app/web.php';
session_name('ARTIFY_BOOK');session_start_secure();
header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: same-origin');header('Cache-Control: no-store');header("Content-Security-Policy: default-src 'self'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
$code=is_string($_GET['c']??null)?$_GET['c']:'';$error='';
$w=web_company($code,'booking_enabled');$offers=null;$done=false;
$in=$_SERVER['REQUEST_METHOD']==='POST'?$_POST:$_GET;$val=function(string $k)use($in){return is_string($in[$k]??null)?$in[$k]:'';};
if($w)try{
    if($_SERVER['REQUEST_METHOD']==='POST'){
        csrf_check($_POST['csrf']??null);must(($val('website'))==='','Request could not be processed.');web_allow((int)$w['tenant_id'],'book',5,60);
        web_register_and_request($w,$_POST);header('Location: book.php?c='.$w['public_code'].'&sent=1',true,303);exit;
    }
    if(isset($_GET['sent']))$done=true;
    if($val('starts_at')!==''){web_allow((int)$w['tenant_id'],'search',60,10);$offers=web_offers($w,(int)$val('branch_id'),web_datetime($val('starts_at')),web_datetime($val('ends_at')));}
}catch(DomainException $e){$error=$e->getMessage();if($val('starts_at')!=='')try{$offers=web_offers($w,(int)$val('branch_id'),web_datetime($val('starts_at')),web_datetime($val('ends_at')));}catch(Throwable $x){}}
catch(Throwable $e){error_log($e->getMessage());$error='Request could not be processed.';}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Book a vehicle</title><?=head_assets()?><script src="<?=asset('theme.js')?>"></script></head><body><main class="public-page"><section class="card">
<?php if(!$w):?><h1>Not available</h1><p>This page is switched off or the link is wrong.</p><?php else:?><h1><?=esc($w['company'])?></h1>
<?php if($error):?><div class="error" role="alert"><?=esc($error)?></div><?php endif;?>
<?php if($done):?><div class="success">Request received. It is not confirmed until the rental office approves it. You can follow it in the <a href="portal.php">customer portal</a>.</div>
<?php else:?><h2>Find a vehicle</h2><form method="get"><input type="hidden" name="c" value="<?=esc($w['public_code'])?>"><div class="form-grid">
<label>Branch<select name="branch_id" required><?php foreach(query("SELECT id,name FROM branches WHERE tenant_id=? AND status='active' ORDER BY name",[$w['tenant_id']]) as $b):?><option value="<?=(int)$b['id']?>"<?=$val('branch_id')===(string)$b['id']?' selected':''?>><?=esc($b['name'])?></option><?php endforeach;?></select></label>
<label>Pickup<input type="datetime-local" name="starts_at" value="<?=esc($val('starts_at'))?>" required></label><label>Return<input type="datetime-local" name="ends_at" value="<?=esc($val('ends_at'))?>" required></label></div><button>Show vehicles</button></form>
<?php if($offers!==null&&!$offers):?><p>No vehicle is free for those dates. Try other dates or another branch.</p><?php elseif($offers):?>
<h2>Your details</h2><form method="post" action="book.php?c=<?=esc($w['public_code'])?>"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>"><?php foreach(['branch_id','starts_at','ends_at'] as $k):?><input type="hidden" name="<?=$k?>" value="<?=esc($val($k))?>"><?php endforeach;?>
<label>Vehicle group<select name="group_id" required><?php foreach($offers as $o):?><option value="<?=(int)$o['id']?>"<?=$val('group_id')===(string)$o['id']?' selected':''?>><?=esc($o['name'].' · '.$o['seats'].' seats · about '.$w['currency'].' '.$o['estimate'].' for '.$o['days'].' day(s) · deposit '.$o['deposit'])?></option><?php endforeach;?></select></label>
<div class="form-grid"><label>Full name<input name="name" value="<?=esc($val('name'))?>" maxlength="190" autocomplete="name" required></label><label>Email<input type="email" name="email" value="<?=esc($val('email'))?>" autocomplete="email" required></label><label>Phone<input type="tel" name="phone" value="<?=esc($val('phone'))?>" autocomplete="tel" required></label><label>Create a password (12+ characters)<input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required></label><label>Notes<textarea name="notes" maxlength="500"></textarea></label></div>
<label class="hp" aria-hidden="true">Leave empty<input name="website" tabindex="-1" autocomplete="off"></label>
<label><input type="checkbox" name="consent" value="yes" required> I agree to be contacted about this booking.</label><button>Send booking request</button><p>The price shown is an estimate. The office confirms the final price. No payment is taken here.</p></form><?php endif;endif;endif;?></section></main></body></html>
