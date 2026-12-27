<?php
declare(strict_types=1);
// Buttons on record screens that hand work to an outside provider, and provider events that become records.

function connect_actions(): array {
    return [
      'invoices'=>['send'=>['Send to customer','messaging','send_invoice'],'paylink'=>['Send payment link','payments','payment_link'],'einvoice'=>['Submit e-invoice','einvoice','submit'],'export'=>['Export to accounting','accounting','invoice_export']],
      'contracts'=>['send'=>['Send agreement','messaging','send_agreement'],'esign'=>['Request e-signature','signature','envelope_create'],'hold'=>['Hold card deposit','payments','authorize_deposit'],'recurring'=>['Charge saved card','payments','charge_recurring']],
      'customers'=>['verify'=>['Verify identity','identity','account_verify'],'credit'=>['Run credit check','identity','credit_check']],
      'documents'=>['ocr'=>['Read scanned ID','document','ocr_request']],
      'vehicles'=>['gps'=>['Get GPS position','telematics','position'],'fines'=>['Check traffic fines','traffic','fine_lookup'],'reg'=>['Check registration','registration','verify'],'charge'=>['Get charging sessions','charging','sessions']],
      'insurance'=>['policy'=>['Check policy with insurer','insurance','policy_status']],
      'claims'=>['submit'=>['Send claim to insurer','insurance','claim_submit']],
      'incidents'=>['tow'=>['Request towing','roadside','assistance_request']],
      'inspections'=>['damage'=>['Photo damage check','damage','assessment_request']],
      'vehicle_groups'=>['price'=>['Suggest a price','analytics','price_suggestion']],
    ];
}
function connect_payload(array $u,string $m,int $id,string $operation): array {
    $r=row_for($u,$m,$id);$range=['from'=>date('Y-m-d',strtotime('-30 days')),'to'=>date('Y-m-d')];
    $key=['invoices'=>'invoice_id','contracts'=>'contract_id','customers'=>'customer_id','documents'=>'document_id','vehicles'=>'vehicle_id','claims'=>'claim_id','incidents'=>'incident_id','inspections'=>'inspection_id','vehicle_groups'=>'group_id'];
    if($operation==='policy_status')return ['vehicle_id'=>(int)$r['vehicle_id'],'policy_ref'=>preg_replace('/[^A-Za-z0-9_.:@-]+/','-',trim((string)$r['policy_no']))];
    $out=[$key[$m]=>$id];
    if($operation==='payment_link')$out+=['amount'=>money(max(0,invoice_balance($u,$r))),'currency'=>$u['currency']];
    if($operation==='authorize_deposit')$out+=['amount'=>money(cents($r['deposit_required'])),'currency'=>$u['currency']];
    if($operation==='charge_recurring')$out+=['amount'=>money(cents($r['rate_total'])),'currency'=>$u['currency']];
    if($operation==='envelope_create')$out+=['document_ref'=>'agreement-'.$id];
    if($operation==='fine_lookup'||$operation==='sessions')$out+=$range;
    return $out;
}
function connect_connection(array $u,string $kind): ?array {
    return one('SELECT id,label FROM integration_connections WHERE tenant_id=? AND kind=? AND enabled=1 ORDER BY id LIMIT 1',[$u['tenant_id'],$kind]);
}
function connect_run(array $u,string $m,int $id,string $key): int {
    $a=connect_actions()[$m][$key]??null;must($a!==null,'Unknown service.');
    $c=connect_connection($u,$a[1]);must($c!==null,'Set up and switch on a '.$a[1].' connection in the Integration hub first.');
    return integration_enqueue($u,(int)$c['id'],$a[2],connect_payload($u,$m,$id,$a[2]));
}
function connect_panel(array $u,string $m,int $id): void {
    if($u['role']!=='admin'||!isset(connect_actions()[$m]))return;
    echo '<section class="card"><h2>Connected services</h2><div class="connect-row">';$missing=[];
    foreach(connect_actions()[$m] as $key=>$a){
        if(!connect_connection($u,$a[1])){$missing[]=$a[0].' ('.$a[1].')';continue;}
        echo '<form method="post" action="?page=module&amp;module='.esc($m).'&amp;id='.$id.'">';csrf_input();
        echo '<input type="hidden" name="op" value="connect"><input type="hidden" name="service" value="'.esc($key).'"><button class="secondary">'.esc($a[0]).'</button></form>';
    }
    echo '</div>';if($missing)echo '<p>Waiting for a provider: '.esc(implode(', ',$missing)).'. <a href="integrations.php">Open the Integration hub</a></p>';
    echo '</section>';
}
function inbound_targets(): array {
    return ['telematics.position'=>['telematics','location_readings'],'traffic.fine'=>['traffic','fines'],'charging.session'=>['charging','charging_sessions'],'payments.received'=>['payments','payments']];
}
// Runs only after a person presses "Create record"; the new record stays in its first status.
function inbound_apply(array $u,string $type,array $p): int {
    $t=inbound_targets()[$type]??null;must($t!==null,'This event cannot create a record.');
    $need=function(string $k)use($p){must(isset($p[$k])&&is_scalar($p[$k])&&(string)$p[$k]!=='','Event is missing '.$k.'.');return (string)$p[$k];};
    $when=function(string $k)use($need){return str_replace('T',' ',$need($k));};
    if($t[1]==='location_readings')$f=['vehicle_id'=>$need('vehicle_id'),'latitude'=>$need('latitude'),'longitude'=>$need('longitude'),'recorded_at'=>$when('recorded_at'),'reference'=>$need('event_id')];
    elseif($t[1]==='fines')$f=['vehicle_id'=>$need('vehicle_id'),'external_ref'=>$need('external_ref'),'violation_at'=>$when('violation_at'),'amount'=>$need('amount'),'description'=>$need('description')];
    elseif($t[1]==='charging_sessions')$f=['vehicle_id'=>$need('vehicle_id'),'charged_at'=>$when('charged_at'),'location'=>$need('location'),'kwh'=>$need('kwh'),'cost'=>$need('cost')];
    else{must(($p['status']??'')==='completed','Only completed payments create a receipt.');$i=row_for($u,'invoices',(int)$need('invoice_id'));
        $f=['customer_id'=>$i['customer_id'],'invoice_id'=>$i['id'],'amount'=>$need('amount'),'method'=>'online','reference'=>$need('provider_reference'),'received_on'=>date('Y-m-d')];}
    return save_record($u,$t[1],$f);
}
