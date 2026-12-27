<?php
declare(strict_types=1);
// Public online booking, kiosk, and the one scheduled job that runs everything automatic.
require_once __DIR__.'/domain.php';
require_once __DIR__.'/integrations.php';

function web_company(string $code,string $flag): ?array {
    if(!preg_match('/^[a-f0-9]{12}$/D',$code))return null;
    return one("SELECT w.*,t.name company,t.currency,t.tax_percent FROM web_settings w JOIN tenants t ON t.id=w.tenant_id WHERE w.public_code=? AND w.$flag=1",[$code]);
}
// Simple per-address limit for public forms. Counts the attempt and refuses once the limit is reached.
function web_allow(int $tenant,string $bucket,int $max,int $minutes): void {
    $ip=hash('sha256',$tenant.'|'.($_SERVER['REMOTE_ADDR']??'cli'));$since=date('Y-m-d H:i:s',time()-$minutes*60);
    query('DELETE FROM web_attempts WHERE tenant_id=? AND created_at<?',[$tenant,date('Y-m-d H:i:s',time()-86400)]);
    must((int)one('SELECT COUNT(*) n FROM web_attempts WHERE tenant_id=? AND bucket=? AND ip_hash=? AND created_at>=?',[$tenant,$bucket,$ip,$since])['n']<$max,'Too many attempts. Please try again later.');
    query('INSERT INTO web_attempts(tenant_id,bucket,ip_hash,created_at) VALUES(?,?,?,?)',[$tenant,$bucket,$ip,date('Y-m-d H:i:s')]);
}
function web_actor(int $tenant): array {
    $find=function()use($tenant){return one("SELECT u.id,u.tenant_id,u.role,t.tax_percent,t.currency FROM portal_actor_map m JOIN users u ON u.id=m.user_id AND u.tenant_id=m.tenant_id JOIN tenants t ON t.id=m.tenant_id WHERE m.tenant_id=? AND u.role='portal_service' AND u.active=1",[$tenant]);};
    if($a=$find())return $a;
    tx(function()use($tenant){
        query('INSERT INTO users(tenant_id,email,display_name,password_hash,role) VALUES(?,?,?,?,?)',[$tenant,'portal-service-'.$tenant.'@invalid.invalid','Portal service',password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),'portal_service']);
        query('INSERT INTO portal_actor_map(tenant_id,user_id) VALUES(?,?)',[$tenant,(int)db()->lastInsertId()]);
    });
    return $find();
}
function web_datetime(string $v): string {
    $v=str_replace('T',' ',trim($v));$t=strtotime($v);must($v!==''&&$t!==false,'Choose the pickup and return date and time.');return date('Y-m-d H:i:s',$t);
}
// Vehicle groups with at least one free vehicle at the branch, with an estimate from the group daily rate.
function web_offers(array $w,int $branch,string $from,string $to): array {
    must($from>date('Y-m-d H:i:s'),'Pickup must be in the future.');must($to>$from,'Return must be after pickup.');
    $b=one("SELECT id,tax_percent FROM branches WHERE tenant_id=? AND id=? AND status='active'",[$w['tenant_id'],$branch]);must($b!==null,'Choose a branch.');
    $days=(int)ceil((strtotime($to)-strtotime($from))/86400);must($days<=366,'For periods over a year please contact the office.');
    $tax=(float)($b['tax_percent']??$w['tax_percent']);$out=[];
    foreach(query("SELECT g.id,g.name,g.seats,g.daily_rate,g.deposit,COUNT(v.id) free FROM vehicle_groups g JOIN vehicles v ON v.tenant_id=g.tenant_id AND v.group_id=g.id AND v.branch_id=? AND v.status='available' WHERE g.tenant_id=? AND g.status='active' AND NOT EXISTS(SELECT 1 FROM reservations r WHERE r.tenant_id=v.tenant_id AND r.vehicle_id=v.id AND r.status IN('confirmed','checked_out') AND r.starts_at<? AND r.ends_at>?) GROUP BY g.id,g.name,g.seats,g.daily_rate,g.deposit ORDER BY g.daily_rate",[$branch,$w['tenant_id'],$to,$from])->fetchAll() as $g){
        $net=cents($g['daily_rate'])*$days;$g['days']=$days;$g['estimate']=money($net+(int)round($net*$tax/100));$out[]=$g;
    }
    return $out;
}
// New customer, portal sign-in and booking request in one step. Never attaches to an existing customer record.
function web_register_and_request(array $w,array $in): int {
    $t=(int)$w['tenant_id'];$name=trim((string)($in['name']??''));$email=strtolower(trim((string)($in['email']??'')));$phone=trim((string)($in['phone']??''));$pass=(string)($in['password']??'');
    must($name!==''&&strlen($name)<=190,'Enter your full name.');must(filter_var($email,FILTER_VALIDATE_EMAIL)!==false&&strlen($email)<=190,'Enter a valid email.');
    must((bool)preg_match('/^\+?[0-9 ()-]{7,20}$/D',$phone),'Enter a valid phone number.');must(strlen($pass)>=12&&strlen($pass)<=72,'Choose a password of at least 12 characters.');
    must(($in['consent']??'')==='yes','Please agree to be contacted about this booking.');
    $from=web_datetime((string)($in['starts_at']??''));$to=web_datetime((string)($in['ends_at']??''));$branch=(int)($in['branch_id']??0);$group=(int)($in['group_id']??0);
    must(in_array($group,array_map('intval',array_column(web_offers($w,$branch,$from,$to),'id')),true),'That vehicle group is not free for those dates.');
    must(!one('SELECT id FROM portal_users WHERE email=?',[$email]),'We could not create an account with these details. If you have booked before, sign in to the customer portal.');
    $actor=web_actor($t);
    return tx(function()use($actor,$t,$name,$email,$phone,$pass,$from,$to,$branch,$group,$in){
        $same=one('SELECT id FROM customers WHERE tenant_id=? AND (LOWER(email)=? OR phone=?) ORDER BY id LIMIT 1',[$t,$email,$phone]);
        $cid=insert_internal($actor,'customers',['name'=>$name,'kind'=>'individual','email'=>$email,'phone'=>$phone,'credit_limit'=>'0.000','payment_days'=>0,'portal_enabled'=>'yes']);
        query('INSERT INTO portal_users(tenant_id,customer_id,email,password_hash) VALUES(?,?,?,?)',[$t,$cid,$email,password_hash($pass,PASSWORD_DEFAULT)]);
        $notes='Online booking.'.($same?' Check: possible duplicate of customer #'.$same['id'].'.':'').' '.substr(trim((string)($in['notes']??'')),0,500);
        $f=['customer_id'=>$cid,'group_id'=>$group,'branch_id'=>$branch,'starts_at'=>$from,'ends_at'=>$to,'notes'=>trim($notes),'vehicle_id'=>null];
        business_validation($actor,'booking_requests',$f);$id=insert_internal($actor,'booking_requests',$f);
        event($actor,'web.booking_request',$id,['customer_id'=>$cid]);return $id;
    });
}
function kiosk_booking(array $w,string $ref,string $email): ?array {
    if(!ctype_digit($ref))return null;
    return one("SELECT r.id,r.status,r.starts_at,r.ends_at,b.name branch,v.make,v.model FROM reservations r JOIN customers c ON c.tenant_id=r.tenant_id AND c.id=r.customer_id JOIN branches b ON b.tenant_id=r.tenant_id AND b.id=r.branch_id JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE r.tenant_id=? AND r.id=? AND LOWER(c.email)=?",[$w['tenant_id'],(int)$ref,strtolower(trim($email))]);
}
function once_key(int $tenant,string $key): bool {return query('INSERT IGNORE INTO reminder_log(tenant_id,reminder_key) VALUES(?,?)',[$tenant,$key])->rowCount()>0;}
function kiosk_arrive(array $w,array $booking): void {
    must(in_array($booking['status'],['confirmed','draft'],true),'This booking is not waiting for pickup.');
    tx(function()use($w,$booking){if(once_key((int)$w['tenant_id'],'arrival-'.$booking['id'].'-'.date('Y-m-d')))event(['tenant_id'=>$w['tenant_id']],'kiosk.arrival',(int)$booking['id'],['at'=>date('Y-m-d H:i:s')]);});
}
function kiosk_arrivals(array $u): array {
    return query("SELECT r.id booking,c.name customer,v.plate,o.created_at FROM outbox o JOIN reservations r ON r.tenant_id=o.tenant_id AND r.id=o.aggregate_id JOIN customers c ON c.tenant_id=r.tenant_id AND c.id=r.customer_id JOIN vehicles v ON v.tenant_id=r.tenant_id AND v.id=r.vehicle_id WHERE o.tenant_id=? AND o.event_type='kiosk.arrival' AND r.status IN('draft','confirmed') ORDER BY o.id DESC LIMIT 20",[$u['tenant_id']])->fetchAll();
}
// Everything that should happen without anyone pressing a button. Safe to run repeatedly.
function automation_run(int $tenant): array {
    $u=one("SELECT u.id,u.tenant_id,u.role,t.tax_percent,t.currency FROM users u JOIN tenants t ON t.id=u.tenant_id WHERE u.tenant_id=? AND u.role='admin' AND u.active=1 ORDER BY u.id LIMIT 1",[$tenant]);
    must($u!==null,'This company has no active administrator.');
    $w=one('SELECT * FROM web_settings WHERE tenant_id=?',[$tenant])?:[];
    $done=['Recurring invoices drafted'=>0,'Renewal proposals'=>0,'Old booking requests closed'=>0,'Reminders raised'=>0,'Customer messages queued'=>0,'Notices created'=>0,'Provider requests sent'=>0];$errors=0;
    $step=function(string $name,callable $fn)use(&$errors){try{$fn();}catch(Throwable $e){$errors++;error_log("Automation $name: ".$e->getMessage());}};
    $today=date('Y-m-d');$now=date('Y-m-d H:i:s');
    foreach(query("SELECT id FROM contracts WHERE tenant_id=? AND status='active' AND kind IN('lease','subscription') AND next_bill_date<=?",[$tenant,$today])->fetchAll() as $x)
        $step('billing '.$x['id'],function()use($u,$x,$today,&$done){$done['Recurring invoices drafted']+=generate_recurring($u,(int)$x['id'],$today);});
    $step('renewals',function()use($u,$today,&$done){$done['Renewal proposals']+=plus_renewal_sweep($u,$today);});
    foreach(query("SELECT id FROM booking_requests WHERE tenant_id=? AND status='new' AND starts_at<?",[$tenant,$now])->fetchAll() as $x)
        $step('request '.$x['id'],function()use($u,$x,&$done){tx(function()use($u,$x,&$done){
            if(query("UPDATE booking_requests SET status='rejected',version=version+1 WHERE tenant_id=? AND id=? AND status='new'",[$u['tenant_id'],$x['id']])->rowCount()){audit($u,'booking_requests',(int)$x['id'],'auto_reject',['reason'=>'Pickup time passed']);$done['Old booking requests closed']++;}});});
    // One reminder per record and date. A customer message is queued only when a message provider and template are set.
    $remind=function(string $event,int $id,string $key,array $data,?int $customer=null,string $tpl='')use($u,$w,&$done,$step){
        $step($event.' '.$id,function()use($u,$w,&$done,$event,$id,$key,$data,$customer,$tpl){tx(function()use($u,$w,&$done,$event,$id,$key,$data,$customer,$tpl){
            if(!once_key((int)$u['tenant_id'],$key))return;event($u,$event,$id,$data);$done['Reminders raised']++;
            if($customer!==null&&!empty($w['message_connection_id'])&&!empty($w[$tpl])){integration_enqueue($u,(int)$w['message_connection_id'],'send_template',['customer_id'=>$customer,'template_ref'=>$w[$tpl],'reference'=>$key]);$done['Customer messages queued']++;}
        });});
    };
    $day=function(int $n){return date('Y-m-d',strtotime("+$n day"));};
    foreach(query("SELECT id,due_on,customer_id FROM invoices WHERE tenant_id=? AND status='posted' AND due_on<=?",[$tenant,$day(3)])->fetchAll() as $r){
        $late=$r['due_on']<$today;$remind('invoice.reminder',(int)$r['id'],'invoice-'.$r['id'].'-'.($late?'overdue-'.date('o-W'):($r['due_on']===$today?'due':'soon')),['due_on'=>$r['due_on']],(int)$r['customer_id'],'tpl_invoice');
    }
    foreach(query("SELECT id,ends_at,customer_id FROM contracts WHERE tenant_id=? AND status='active' AND ends_at<=?",[$tenant,$day(1).' 23:59:59'])->fetchAll() as $r)
        $remind('contract.expiry',(int)$r['id'],'contract-'.$r['id'].'-'.substr($r['ends_at'],0,10),['ends_at'=>$r['ends_at']],(int)$r['customer_id'],'tpl_return');
    foreach(query("SELECT id,starts_at,customer_id FROM reservations WHERE tenant_id=? AND status='confirmed' AND starts_at>=? AND starts_at<=?",[$tenant,$now,$day(1).' 23:59:59'])->fetchAll() as $r)
        $remind('pickup.reminder',(int)$r['id'],'pickup-'.$r['id'].'-'.substr($r['starts_at'],0,10),['starts_at'=>$r['starts_at']],(int)$r['customer_id'],'tpl_pickup');
    foreach(query("SELECT id,registration_expiry,insurance_expiry,service_due_date FROM vehicles WHERE tenant_id=? AND status<>'retired'",[$tenant])->fetchAll() as $v)
        foreach(['registration_expiry'=>'registration','insurance_expiry'=>'insurance','service_due_date'=>'service'] as $col=>$kind)
            if(!empty($v[$col])&&$v[$col]<=$day(14))$remind("vehicle.$kind",(int)$v['id'],"vehicle-{$v['id']}-$kind-{$v[$col]}",['due_on'=>$v[$col]]);
    foreach(query("SELECT id,due_date FROM service_reminders WHERE tenant_id=? AND status='pending' AND due_date<=?",[$tenant,$day(7)])->fetchAll() as $r)
        $remind('service.followup',(int)$r['id'],'service-'.$r['id'].'-'.$r['due_date'],['due_on'=>$r['due_date']]);
    $step('notices',function()use($tenant,&$done){
        foreach(query("SELECT id FROM outbox WHERE tenant_id=? AND status='pending' ORDER BY id LIMIT 500",[$tenant])->fetchAll() as $row)tx(function()use($tenant,$row,&$done){
            $e=one('SELECT * FROM outbox WHERE tenant_id=? AND id=? FOR UPDATE',[$tenant,$row['id']]);if(!$e||$e['status']!=='pending')return;
            query('INSERT IGNORE INTO notifications(tenant_id,outbox_id,event_type,aggregate_id) VALUES(?,?,?,?)',[$tenant,$e['id'],$e['event_type'],$e['aggregate_id']]);
            query("UPDATE outbox SET status='local_delivered' WHERE tenant_id=? AND id=?",[$tenant,$e['id']]);$done['Notices created']++;});
    });
    $step('providers',function()use($tenant,&$done){
        integration_route_dispatch($tenant);for($n=0;$n<25&&integration_worker_once($tenant,'integration_transport');$n++);$done['Provider requests sent']+=$n??0;
    });
    query('INSERT INTO automation_runs(tenant_id,ran_at,summary,errors) VALUES(?,?,?,?)',[$tenant,date('Y-m-d H:i:s'),json_encode($done),$errors]);
    return ['done'=>$done,'errors'=>$errors];
}
function web_settings_save(array $u,array $in): void {
    must($u['role']==='admin','Permission denied.');$t=$u['tenant_id'];
    $conn=(int)($in['message_connection_id']??0);must(!$conn||one("SELECT id FROM integration_connections WHERE tenant_id=? AND id=? AND kind='messaging'",[$t,$conn]),'Choose a message connection.');
    $vals=[empty($in['booking_enabled'])?0:1,empty($in['kiosk_enabled'])?0:1,$conn?:null];
    foreach(['tpl_pickup','tpl_return','tpl_invoice'] as $k){$v=trim((string)($in[$k]??''));must($v===''||preg_match('/^[A-Za-z0-9._:-]{1,120}$/D',$v),'Template names may use letters, numbers, dot, dash, underscore and colon.');$vals[]=$v===''?null:$v;}
    tx(function()use($t,$vals,$u){
        if(!one('SELECT tenant_id FROM web_settings WHERE tenant_id=?',[$t]))query('INSERT INTO web_settings(tenant_id,public_code) VALUES(?,?)',[$t,bin2hex(random_bytes(6))]);
        query('UPDATE web_settings SET booking_enabled=?,kiosk_enabled=?,message_connection_id=?,tpl_pickup=?,tpl_return=?,tpl_invoice=? WHERE tenant_id=?',array_merge($vals,[$t]));
        audit($u,'web_settings',(int)$t,'update',['booking'=>$vals[0],'kiosk'=>$vals[1]]);
    });
}
function web_settings_screen(array $u): void {
    must($u['role']==='admin','Permission denied.');$t=$u['tenant_id'];$w=one('SELECT * FROM web_settings WHERE tenant_id=?',[$t])?:[];
    echo '<div class="heading"><div><h1>Online booking and automation</h1><p>Public booking page, kiosk screen and the scheduled job.</p></div></div><section class="card"><h2>Settings</h2><form method="post">';
    echo '<input type="hidden" name="csrf" value="'.esc($_SESSION['csrf']).'"><input type="hidden" name="op" value="websettings">';
    echo '<label><input type="checkbox" name="booking_enabled" value="1"'.(!empty($w['booking_enabled'])?' checked':'').'> Online booking page is open</label><label><input type="checkbox" name="kiosk_enabled" value="1"'.(!empty($w['kiosk_enabled'])?' checked':'').'> Kiosk screen is open</label>';
    echo '<div class="form-grid"><label>Message provider<select name="message_connection_id"><option value="">None: reminders stay inside the system</option>';
    foreach(query("SELECT id,label FROM integration_connections WHERE tenant_id=? AND kind='messaging' ORDER BY id",[$t]) as $c)echo '<option value="'.(int)$c['id'].'"'.((int)($w['message_connection_id']??0)===(int)$c['id']?' selected':'').'>'.esc($c['label']).'</option>';
    echo '</select></label>';
    foreach(['tpl_pickup'=>'Pickup reminder template','tpl_return'=>'Return reminder template','tpl_invoice'=>'Payment reminder template'] as $k=>$l)echo '<label>'.$l.'<input name="'.$k.'" value="'.esc($w[$k]??'').'" maxlength="120"></label>';
    echo '</div><button>Save settings</button></form>';
    if(!empty($w['public_code']))echo '<p>Booking page: <a href="book.php?c='.esc($w['public_code']).'">book.php?c='.esc($w['public_code']).'</a><br>Kiosk screen: <a href="kiosk.php?c='.esc($w['public_code']).'">kiosk.php?c='.esc($w['public_code']).'</a></p>';
    echo '</section><section class="card"><h2>Automation</h2><p>Set your server to run <code>php bin/scheduler.php</code> every 15 minutes. You can also run it now.</p><form method="post"><input type="hidden" name="csrf" value="'.esc($_SESSION['csrf']).'"><input type="hidden" name="op" value="runjobs"><button>Run now</button></form>';
    $rows=query('SELECT ran_at,summary,errors FROM automation_runs WHERE tenant_id=? ORDER BY id DESC LIMIT 10',[$t])->fetchAll();
    if(!$rows)echo '<p>Not run yet.</p>';else{echo '<div class="table-wrap"><table><thead><tr><th>Run at</th><th>Result</th><th>Errors</th></tr></thead><tbody>';
        foreach($rows as $r){$parts=[];foreach((array)json_decode($r['summary'],true) as $k=>$n)if($n)$parts[]="$k: $n";echo '<tr><td>'.esc($r['ran_at']).'</td><td>'.esc($parts?implode(', ',$parts):'Nothing due').'</td><td>'.(int)$r['errors'].'</td></tr>';}echo '</tbody></table></div>';}
    echo '</section>';
}
