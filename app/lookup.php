<?php
declare(strict_types=1);
// Dropdowns of related records: newest first, the saved choice always kept, the rest found by typing.
const REF_LIMIT=500;

function ref_options(array $u,string $target,string $q='',int $keep=0): array {
    $fields=spec($target)['fields'];$label='id';foreach(['name','plate','sku','reference','external_ref','subject','description'] as $f)if(isset($fields[$f])){$label=$f;break;}
    $where='tenant_id=?';$args=[$u['tenant_id']];
    if($q!==''){$where.=" AND ($label LIKE ? ESCAPE '!' OR id=?)";$args[]='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';$args[]=ctype_digit($q)?(int)$q:0;}
    $rows=query("SELECT id,$label label FROM $target WHERE $where ORDER BY id DESC LIMIT ".REF_LIMIT,$args)->fetchAll();
    if($keep>0&&!in_array($keep,array_map('intval',array_column($rows,'id')),true)){$old=one("SELECT id,$label label FROM $target WHERE tenant_id=? AND id=?",[$u['tenant_id'],$keep]);if($old)$rows[]=$old;}
    return $rows;
}
// Only people who can fill in a form that points at this kind of record may search it.
function ref_lookup(array $u,string $target,string $q): array {
    $allowed=false;foreach(specs() as $m=>$s){if(!permit($u,$m,true))continue;foreach($s['fields'] as $f)if(ref_module($f['type'])===$target){$allowed=true;break 2;}}
    must($allowed,'Permission denied.');$q=trim($q);must(strlen($q)<=60,'Search text is too long.');
    return array_map(function($r){return ['id'=>(int)$r['id'],'label'=>'#'.$r['id'].' '.mb_strimwidth((string)$r['label'],0,75,'…')];},ref_options($u,$target,$q));
}
// What the record view shows for a linked record: its number and name instead of a bare number.
function ref_text(array $u,array $field,$value): ?string {
    $target=ref_module($field['type']);if(!$target||$value===null||$value==='')return $value===null?null:(string)$value;
    $fields=spec($target)['fields'];$label='id';foreach(['name','plate','sku','reference','external_ref','subject','description'] as $f)if(isset($fields[$f])){$label=$f;break;}
    $r=one("SELECT id,$label label FROM $target WHERE tenant_id=? AND id=?",[$u['tenant_id'],(int)$value]);if(!$r)return (string)$value;
    return '#'.$r['id'].($label==='id'?'':' '.$r['label']);
}
