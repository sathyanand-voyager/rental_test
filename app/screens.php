<?php
declare(strict_types=1);
// Screens matched to the live Artify360 Automobile module spec.

function render_special(array $u,string $key,array $f,$value): bool {
    $req=$f['required']?' required':'';
    if($key==='fuel_percent'){
        echo '<label>'.esc($f['label']).' *<select name="fuel_percent" required><option value="">Select</option>';
        foreach([0=>'Empty',25=>'1/4',50=>'1/2',75=>'3/4',100=>'Full'] as $v=>$t)echo '<option value="'.$v.'"'.((string)$value===(string)$v?' selected':'').'>'.$t.'</option>';
        echo '</select></label>';return true;
    }
    if(in_array($key,['transaction_date','txn_date','settlement_date'],true)){echo '<label>'.esc($f['label']).' *<input type="date" name="'.$key.'" value="'.esc($value?:date('Y-m-d')).'" required></label>';return true;}
    if($key==='txn_time'){echo '<label>'.esc($f['label']).' *<input type="time" name="txn_time" value="'.esc($value?:date('H:i')).'" required></label>';return true;}
    if(!empty($f['pairs'])){
        $lines=array_values(array_filter(explode("\n",(string)$value),'strlen'));
        echo '<div class="wide"><table class="pairs"><tr><th>Attribute Name</th><th>Attribute Value</th></tr>';
        for($i=0;$i<max(3,count($lines)+1);$i++){$p=explode(': ',$lines[$i]??'',2);echo '<tr><td><input name="attr_name[]" aria-label="Attribute Name" value="'.esc($p[0]).'"></td><td><input name="attr_value[]" aria-label="Attribute Value" value="'.esc($p[1]??'').'"></td></tr>';}
        echo '</table></div>';return true;
    }
    return false;
}
function compose_pairs(array $data): array {
    if(!isset($data['attr_name'])||!is_array($data['attr_name']))return $data;
    $lines=[];foreach($data['attr_name'] as $i=>$n){$n=trim(str_replace(["\r","\n",':'],' ',(string)$n));$v=trim(str_replace(["\r","\n"],' ',(string)($data['attr_value'][$i]??'')));if($n!=='')$lines[]=$n.': '.$v;}
    $data['extra_attributes']=implode("\n",$lines);return $data;
}

// Attachments on bookings, price sheets, customers and deposit settlements.
const FILE_SCREENS=['reservations','price_lists','customers','deposits'];
function collect_files(array $files): array {
    $out=[];$names=(array)($files['name']??[]);
    foreach($names as $i=>$name){
        $error=((array)$files['error'])[$i];if($error===UPLOAD_ERR_NO_FILE)continue;
        must($error===UPLOAD_ERR_OK,'A file did not upload. Each file must be 5 MB or smaller.');must(count($out)<8,'Attach up to 8 files.');
        $bytes=(string)file_get_contents(((array)$files['tmp_name'])[$i]);must($bytes!==''&&strlen($bytes)<=5*1024*1024,'Each file must be 5 MB or smaller.');
        $mime=strncmp($bytes,'%PDF-',5)===0?'application/pdf':(string)(@getimagesizefromstring($bytes)['mime']??'');
        must(in_array($mime,['application/pdf','image/jpeg','image/png'],true),'Only PDF, JPG and PNG files are accepted.');
        $out[]=[mb_substr(basename((string)$name),0,120),$mime,$bytes];
    }
    return $out;
}
function save_record_files(array $u,string $m,int $id,array $rows): void {
    if(!$rows)return;must(in_array($m,FILE_SCREENS,true)&&permit($u,$m,true),'Permission denied.');row_for($u,$m,$id);
    foreach($rows as [$name,$mime,$bytes]){
        $dir=upload_dir().'/'.(int)$u['tenant_id'];must(is_dir($dir)||mkdir($dir,0750,true),'File folder cannot be created. Check storage permissions.');
        $file=bin2hex(random_bytes(16)).['application/pdf'=>'.pdf','image/jpeg'=>'.jpg','image/png'=>'.png'][$mime];
        must(file_put_contents($dir.'/'.$file,$bytes)!==false,'File could not be saved.');
        query('INSERT INTO record_files(tenant_id,module,record_id,file_name,original_name,mime,created_by) VALUES(?,?,?,?,?,?,?)',[$u['tenant_id'],$m,$id,$file,$name,$mime,$u['id']]);
    }
}
function record_files(array $u,string $m,int $id): array {return query('SELECT * FROM record_files WHERE tenant_id=? AND module=? AND record_id=? ORDER BY id',[$u['tenant_id'],$m,$id])->fetchAll();}
function send_record_file(array $u,int $id): void {
    $a=one('SELECT * FROM record_files WHERE tenant_id=? AND id=?',[$u['tenant_id'],$id]);must($a!==null&&permit($u,$a['module']),'File not found.');
    $path=upload_dir().'/'.(int)$u['tenant_id'].'/'.basename($a['file_name']);must(is_file($path),'File not found.');
    header('Content-Type: '.$a['mime']);header('X-Content-Type-Options: nosniff');header('Content-Length: '.filesize($path));
    if($a['mime']==='application/pdf')header('Content-Disposition: attachment; filename="document-'.(int)$a['id'].'.pdf"');
    readfile($path);exit;
}
function file_links(array $files): string {
    $o='';foreach($files as $a)$o.='<a href="?page=recfile&amp;id='.(int)$a['id'].'">'.esc($a['original_name']).'</a> ';return $o;
}

function scalar_of(string $sql,array $p): string {$r=one($sql,$p);return (string)($r?reset($r):'0');}
function count_cards(array $cards): void {echo '<div class="cards counts">';foreach($cards as $n=>$v)echo '<section class="card tile"><small>'.esc($n).'</small><strong>'.esc($v).'</strong></section>';echo '</div>';}
function rental_quick_links(): void {
    $links=['New Booking'=>url_module('reservations').'&new=1','Booking Report'=>'?page=report&report=booking_register','Handover'=>'?page=handover','Return'=>'?page=return','Deposit Settlement'=>'?page=settle','Rental Finance'=>'?page=collect','Pricing Report'=>'?page=report&report=pricing_register','Pricing Setup'=>url_module('price_lists')];
    echo '<p class="quick">';foreach($links as $n=>$h)echo '<a class="btn" href="'.esc($h).'">'.esc($n).'</a> ';echo '</p>';
}
function rental_cards(array $u,int $available): array {
    $t=$u['tenant_id'];$today=date('Y-m-d');
    $value=0;foreach(query("SELECT total_amount FROM reservations WHERE tenant_id=? AND status NOT IN('cancelled','draft','no_show') AND starts_at>=? AND starts_at<?",[$t,date('Y-m-01'),date('Y-m-01',strtotime('first day of next month'))])->fetchAll() as $r)$value+=cents($r['total_amount']??'0');
    $due=0;foreach(query("SELECT * FROM invoices WHERE tenant_id=? AND status='posted' AND contract_id IS NOT NULL",[$t])->fetchAll() as $i)$due+=invoice_balance($u,$i);
    return ['Fleet vehicles'=>scalar_of("SELECT COUNT(*) FROM vehicles WHERE tenant_id=? AND status<>'retired'",[$t]),'Available today'=>$available,
        'On rent today'=>scalar_of("SELECT COUNT(*) FROM contracts WHERE tenant_id=? AND status='active'",[$t]),
        'Upcoming pickups'=>scalar_of("SELECT COUNT(*) FROM reservations WHERE tenant_id=? AND status='confirmed' AND starts_at>=?",[$t,$today]),
        'Rental value this month'=>$u['currency'].' '.money($value),'Rental balance (uncollected)'=>$u['currency'].' '.money($due),
        'Completed rentals'=>scalar_of("SELECT COUNT(*) FROM contracts WHERE tenant_id=? AND status='closed'",[$t])];
}
function workshop_cards(array $u): array {
    $t=$u['tenant_id'];$cost=0;
    foreach(query("SELECT actual_cost FROM work_orders WHERE tenant_id=? AND status='completed' AND completed_on>=?",[$t,date('Y-m-01')])->fetchAll() as $r)$cost+=cents($r['actual_cost']??'0');
    $low=0;foreach(query("SELECT id,reorder_level FROM parts WHERE tenant_id=? AND status='active'",[$t])->fetchAll() as $p){if(stock_balance($u,(int)$p['id'])<=(int)$p['reorder_level'])$low++;}
    return ['Open Workshop Jobs'=>scalar_of("SELECT COUNT(*) FROM work_orders WHERE tenant_id=? AND status NOT IN('completed','cancelled')",[$t]),
        'Job cost this month'=>$u['currency'].' '.money($cost),
        'Open Complaints'=>scalar_of("SELECT COUNT(*) FROM customer_complaints WHERE tenant_id=? AND status<>'resolved'",[$t]),
        'Service Reminders Due'=>scalar_of("SELECT COUNT(*) FROM service_reminders WHERE tenant_id=? AND status IN('pending','contacted') AND due_date<=?",[$t,date('Y-m-d',strtotime('+7 days'))]),
        'Low Stock Parts'=>$low];
}

const RENTAL_REPORTS=['booking_register'=>'Rental Bookings Report','deposit_settlement'=>'Rental Deposit Settlement Report','handover_register'=>'Rental Handover Report','return_register'=>'Rental Return Report','pricing_register'=>'Rental Pricing Report'];
function attachment_links(array $u,int $contract,string $dir): string {
    $o='';$n=0;foreach(attachments_for($u,$contract) as $a)if(substr($a['kind'],-strlen($dir)-1)==='_'.$dir)$o.='<a href="?page=file&amp;id='.(int)$a['id'].'">'.(++$n).'</a> ';
    return $o?:'—';
}
function report_screen(array $u,string $key): void {
    $rows=report_rows($u,$key);$t=$u['tenant_id']; // report_rows enforces the role
    $from=(string)($_GET['from']??'');$to=(string)($_GET['to']??'');$status=(string)($_GET['status']??'');$find=mb_strtolower(trim((string)($_GET['q']??'')));
    echo '<div class="heading"><div><small>AUTOMOBILE RENTAL</small><h1>'.esc(RENTAL_REPORTS[$key]).'</h1></div><a class="btn" href="?page=report&amp;report='.esc($key).'&amp;csv=1">Export CSV</a></div>';
    rental_quick_links();$cards=[];$head=[];$body=[];$statuses=[];$dateLabel='';
    $pill=function($s){return '<span class="pill">'.esc($s).'</span>';};
    $within=function($d)use($from,$to){$d=substr((string)$d,0,10);return ($from===''||$d>=$from)&&($to===''||$d<=$to);};
    if($key==='booking_register'){
        $statuses=['Booked','Confirmed','Active','Completed','Cancelled'];$dateLabel='Pickup';
        $rows=array_values(array_filter($rows,function($r)use($within,$status){return $within($r['pickup'])&&($status===''||$r['status']===$status);}));
        $cards=['Bookings in view'=>count($rows)];foreach(['Booked','Confirmed','Active','Completed'] as $s)$cards[$s]=count(array_filter($rows,function($r)use($s){return $r['status']===$s;}));
        $head=['Booking','Customer','Vehicle','Rental type','Pickup','Return','Total','Status'];
        foreach($rows as $r)$body[]=['<a href="'.esc(url_module('reservations').'&id='.$r['booking']).'">#'.(int)$r['booking'].'</a>',esc($r['customer']),esc($r['vehicle']),esc($r['rental_type']),esc($r['pickup']),esc($r['due']),esc($r['total']),$pill($r['status'])];
    }elseif($key==='pricing_register'){
        $statuses=['Draft','Scheduled','Active','Expired','Cancelled'];$dateLabel='Effective';
        $all=$rows;$rows=array_values(array_filter($rows,function($r)use($within,$status,$find){return ($r['from']===null||$within($r['from']))&&($status===''||$r['status']===$status)&&($find===''||mb_strpos(mb_strtolower($r['scope'].' '.$r['vehicle'].' '.$r['billing']),$find)!==false);}));
        $n=function($s)use($all){return count(array_filter($all,function($r)use($s){return $r['status']===$s;}));};
        $cards=['Versions'=>count($all),'Active'=>$n('Active'),'Scheduled'=>$n('Scheduled'),'Drafts'=>$n('Draft')];
        $head=['Branch / group','Vehicle','Rent type','Travel type','Effective from','Effective to','Price','Deposit','Tax %','Status'];
        foreach($rows as $r)$body[]=[esc($r['scope']),esc($r['vehicle']),esc($r['billing']),esc($r['travel']),esc($r['from']),esc($r['to']),esc($r['rate']),esc($r['deposit']),esc($r['tax_percent']),$pill($r['status'])];
    }else{
        $dateLabel='Date';
        $sql="SELECT k.id agreement,k.reservation_id booking,k.status,c.name customer,v.plate vehicle,k.out_odometer,k.in_odometer FROM contracts k JOIN customers c ON c.tenant_id=k.tenant_id AND c.id=k.customer_id JOIN vehicles v ON v.tenant_id=k.tenant_id AND v.id=k.vehicle_id WHERE k.tenant_id=? ORDER BY k.id DESC LIMIT 500";
        foreach(query($sql,[$t])->fetchAll() as $k){
            $id=(int)$k['agreement'];$name=['<a href="'.esc(url_module('contracts').'&id='.$id).'">#'.(int)$k['booking'].' / #'.$id.'</a>',esc($k['customer']).'<br><small>'.esc($k['vehicle']).'</small>'];
            $deps=query("SELECT * FROM deposits WHERE tenant_id=? AND contract_id=? AND status<>'draft' ORDER BY id",[$t,$id])->fetchAll();$held=0;foreach($deps as $d)$held+=cents($d['amount']);
            if($key==='deposit_settlement'){
                foreach($deps as $d){
                    $date=$d['settlement_date']?:$d['received_on'];if(!$within($date))continue;
                    $used=0;foreach(query("SELECT amount FROM deposit_allocations WHERE tenant_id=? AND deposit_id=? AND status='posted'",[$t,$d['id']])->fetchAll() as $a)$used+=cents($a['amount']);
                    $result=$d['status']==='held'?'Held':($d['status']==='refunded'?'Refund '.money(cents($d['amount'])-$used):'Collected from deposit '.money($used));
                    $body[]=array_merge($name,[esc($date),esc($d['amount']),esc(money($used)),esc($result),esc(trim(($d['settlement_mode']?:$d['method']).' / '.($d['settlement_reference']?:$d['reference']))),file_links(record_files($u,'deposits',(int)$d['id']))?:'—']);
                }
                continue;
            }
            $dir=$key==='handover_register'?'out':'in';
            $i=one("SELECT * FROM inspections WHERE tenant_id=? AND contract_id=? AND direction=? AND status='completed' ORDER BY id DESC LIMIT 1",[$t,$id,$dir]);
            if(!$i)continue;$when=$i['txn_date']?trim($i['txn_date'].' '.$i['txn_time']):$i['created_at'];if(!$within($when))continue;
            if($dir==='out')$body[]=array_merge($name,[esc($when),esc($i['odometer']),esc(money($held)),$pill($k['status']),attachment_links($u,$id,'out'),$k['status']==='active'?'<a href="?page=return&amp;id='.$id.'">Return</a>':'—']);
            else{
                $charges=0;foreach(['extra_km_charge','late_charge','fuel_charge','damage_charge','other_charge'] as $c)$charges+=cents($i[$c]??'0');
                $settle=one("SELECT id FROM deposits WHERE tenant_id=? AND contract_id=? AND status='held'",[$t,$id]);
                $body[]=array_merge($name,[esc($when),esc($k['in_odometer']!==null?$k['in_odometer']-$k['out_odometer']:''),esc(money($charges)),$pill($k['status']),attachment_links($u,$id,'in'),$settle?'<a href="?page=settle&amp;id='.(int)$settle['id'].'">Settle deposit</a>':'—']);
            }
        }
        $head=['Booking / Transaction','Customer / Vehicle'];
        $head=array_merge($head,$key==='deposit_settlement'?['Date','Deposit','Charges','Refund / Collection','Mode / Reference','Files']:($key==='handover_register'?['Handover','Odometer','Deposit','Status','Files','Next']:['Return','KM Run','Charges','Status','Files','Next']));
    }
    if($cards)count_cards($cards);
    echo '<section class="card"><form method="get" class="filters"><input type="hidden" name="page" value="report"><input type="hidden" name="report" value="'.esc($key).'">';
    if($key==='pricing_register')echo '<label>Search<input type="search" name="q" value="'.esc($find).'"></label>';
    echo '<label>'.$dateLabel.' from<input type="date" name="from" value="'.esc($from).'"></label><label>'.$dateLabel.' to<input type="date" name="to" value="'.esc($to).'"></label>';
    if($statuses){echo '<label>Status<select name="status"><option value="">All</option>';foreach($statuses as $s)echo '<option'.($s===$status?' selected':'').'>'.esc($s).'</option>';echo '</select></label>';}
    echo '<button class="secondary">Filter</button></form>';
    if(!$body)echo '<div class="empty">No records found.</div>';
    else{echo '<div class="table-wrap"><table><thead><tr>';foreach($head as $h)echo '<th>'.esc($h).'</th>';echo '</tr></thead><tbody>';foreach($body as $row)echo '<tr><td>'.implode('</td><td>',$row).'</td></tr>';echo '</tbody></table></div>';}
    echo '</section>';
}
function journal_party(array $u,string $source): string {
    if(!preg_match('/^([a-z-]+)-(\d+)$/D',$source,$x))return '';
    $customer=['invoice'=>'invoices','receipt'=>'payments','deposit'=>'deposits','deposit-refund'=>'deposits','credit-note'=>'credit_notes'];
    $vendor=['supplier-bill'=>'supplier_bills'];
    if(isset($customer[$x[1]]))$sql="SELECT p.name FROM {$customer[$x[1]]} d JOIN customers p ON p.tenant_id=d.tenant_id AND p.id=d.customer_id";
    elseif($x[1]==='deposit-allocation')$sql="SELECT p.name FROM deposit_allocations a JOIN deposits d ON d.tenant_id=a.tenant_id AND d.id=a.deposit_id JOIN customers p ON p.tenant_id=d.tenant_id AND p.id=d.customer_id";
    elseif(isset($vendor[$x[1]]))$sql="SELECT p.name FROM {$vendor[$x[1]]} d JOIN vendors p ON p.tenant_id=d.tenant_id AND p.id=d.vendor_id";
    else return '';
    $alias=$x[1]==='deposit-allocation'?'a':'d';
    $r=one("$sql WHERE $alias.tenant_id=? AND $alias.id=?",[$u['tenant_id'],$x[2]]);
    return (string)($r['name']??'');
}
function price_line_rows(array $u,array $lines): array {
    $out=[];foreach($lines as $i=>$l){$v=row_for($u,'vehicles',(int)$l['vehicle_id']);$base=cents($l['price'])+cents($l['drive_charge']??'0');$total=invoice_total(['subtotal'=>money($base),'tax_percent'=>$u['tax_percent']]);
        $out[]=['SI No'=>$i+1,'Vehicle No'=>$v['plate'],'Type'=>row_for($u,'vehicle_groups',(int)$v['group_id'])['name'],'Brand'=>$v['make'],'Model'=>$v['model'],'Price'=>$l['price'],'Rent Type'=>$l['rate_type'],'Travel Type'=>$l['travel_type'],'Tax Type'=>'Exclusive '.$u['tax_percent'].'%','Tax Amount'=>money($total-$base),'Drive Type'=>$l['rental_type'],'Drive Type Charges'=>$l['drive_charge'],'Total Amount'=>money($total),'Min Distance'=>$l['min_km'],'Max Distance'=>$l['max_km'],'Min Time'=>$l['min_hours'],'Max Time'=>$l['max_hours'],'status'=>$l['status']];}
    return $out;
}
