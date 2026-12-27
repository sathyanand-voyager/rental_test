<?php
declare(strict_types=1);
// Company-editable dropdown lists, document styles, logo and prefilled "create from" links.
function list_values(array $u,array $f): array {
    $values=enum_values($f['type']);if(empty($f['list']))return $values;
    foreach(query("SELECT value,hide FROM dropdown_options WHERE tenant_id=? AND list_name=? AND status='active' ORDER BY id",[$u['tenant_id'],$f['list']])->fetchAll() as $o){
        if($o['hide']==='yes')$values=array_values(array_diff($values,[$o['value']]));elseif(!in_array($o['value'],$values,true))$values[]=$o['value'];
    }
    return $values;
}
function template_for(array $u,string $type): array {
    $t=one("SELECT * FROM document_templates WHERE tenant_id=? AND doc_type=? AND status='active' ORDER BY id DESC LIMIT 1",[$u['tenant_id'],$type]);
    return $t??['title'=>null,'style'=>'Classic','colour'=>'Blue','company_name'=>null,'company_details'=>null,'intro'=>null,'terms'=>null,'payment_details'=>null,'signature_label'=>null];
}
function logo_file(array $u): ?array {
    foreach(['png'=>'image/png','jpg'=>'image/jpeg'] as $ext=>$mime){$p=upload_dir().'/'.(int)$u['tenant_id'].'/logo.'.$ext;if(is_file($p))return [$p,$mime];}
    return null;
}
function save_logo(array $u,array $file): void {
    must($u['role']==='admin','Only the administrator can change the logo.');
    must(($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_OK&&is_uploaded_file($file['tmp_name']),'Choose a JPG or PNG logo.');
    [,$mime,$bytes]=image_row('logo',(string)file_get_contents($file['tmp_name']));
    $dir=upload_dir().'/'.(int)$u['tenant_id'];must(is_dir($dir)||mkdir($dir,0750,true),'Logo folder cannot be created.');
    foreach(['png','jpg'] as $ext)if(is_file("$dir/logo.$ext"))unlink("$dir/logo.$ext");
    must(file_put_contents($dir.'/logo.'.($mime==='image/png'?'png':'jpg'),$bytes)!==false,'Logo could not be saved.');
}
function send_logo(array $u): void {
    $l=logo_file($u);must($l!==null,'No logo.');header('Content-Type: '.$l[1]);readfile($l[0]);exit;
}
// Field values that may arrive in the address when a record is created from another one.
function prefill_value(string $module,string $key): string {
    $allow=['price_list_items'=>['price_list_id'],'price_list_charges'=>['price_list_id'],'reservations'=>['quote_id','customer_id','branch_id','starts_at','ends_at','vehicle_id','channel','notes'],'contract_extras'=>['contract_id'],'damage_items'=>['contract_id'],'customer_addresses'=>['customer_id']];
    $v=$_GET[$key]??'';return in_array($key,$allow[$module]??[],true)&&is_string($v)?mb_substr($v,0,500):'';
}
