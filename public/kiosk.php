<?php
declare(strict_types=1);
require_once __DIR__.'/../app/web.php';
session_name('ARTIFY_KIOSK');session_start_secure();
header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: same-origin');header('Cache-Control: no-store');header("Content-Security-Policy: default-src 'self'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
$code=is_string($_GET['c']??null)?$_GET['c']:'';$error='';
$w=web_company($code,'kiosk_enabled');$booking=null;$arrived=false;$ref='';$email='';
if($w&&$_SERVER['REQUEST_METHOD']==='POST')try{
    csrf_check($_POST['csrf']??null);$ref=is_string($_POST['ref']??null)?trim($_POST['ref']):'';$email=is_string($_POST['email']??null)?$_POST['email']:'';
    web_allow((int)$w['tenant_id'],'kiosk',10,10);$booking=kiosk_booking($w,$ref,$email);must($booking!==null,'No booking matches that number and email. Please ask at the counter.');
    if(($_POST['op']??'')==='arrive'){kiosk_arrive($w,$booking);$arrived=true;}
}catch(DomainException $e){$error=$e->getMessage();}catch(Throwable $e){error_log($e->getMessage());$error='Please ask at the counter.';}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Kiosk</title><?=head_assets()?><script src="<?=asset('theme.js')?>"></script></head><body><main class="public-page kiosk"><section class="card">
<?php if(!$w):?><h1>Not available</h1><p>This page is switched off or the link is wrong.</p><?php else:?><h1><?=esc($w['company'])?></h1>
<?php if($error):?><div class="error" role="alert"><?=esc($error)?></div><?php endif;?>
<?php if($arrived):?><div class="success">Thank you. The counter has been told you are here.</div><p><a href="kiosk.php?c=<?=esc($w['public_code'])?>">Done</a></p>
<?php elseif($booking):?><h2>Booking #<?=(int)$booking['id']?></h2><p><?=esc($booking['make'].' '.$booking['model'])?> · <?=esc($booking['branch'])?><br>Pickup <?=esc($booking['starts_at'])?><br>Return <?=esc($booking['ends_at'])?><br>Status: <?=esc(ucwords(str_replace('_',' ',$booking['status']==='draft'?'awaiting_confirmation':$booking['status'])))?></p>
<?php if(in_array($booking['status'],['draft','confirmed'],true)):?><form method="post"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>"><input type="hidden" name="op" value="arrive"><input type="hidden" name="ref" value="<?=esc($ref)?>"><input type="hidden" name="email" value="<?=esc($email)?>"><button>I have arrived</button></form><?php endif;?><p><a href="kiosk.php?c=<?=esc($w['public_code'])?>">Start again</a></p>
<?php else:?><h2>Find your booking</h2><form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>"><label>Booking number<input name="ref" inputmode="numeric" required></label><label>Email used for the booking<input type="email" name="email" required></label><button>Find booking</button></form><?php endif;endif;?></section></main></body></html>
