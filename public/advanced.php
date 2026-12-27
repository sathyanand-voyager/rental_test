<?php
declare(strict_types=1);
require __DIR__.'/../app/advanced_reports.php';
session_start_secure();header('Cache-Control: no-store');header('X-Frame-Options: DENY');header('X-Content-Type-Options: nosniff');header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
$u=current_user();if(!$u){http_response_code(403);exit('Sign in required.');}
$mode=(string)($_GET['mode']??'fleet');$rows=[];$error='';$cols=[];$catalog=advanced_report_catalog();$m=(string)($_GET['module']??'reservations');$roles=$u['role'];
try{
 if(isset($_GET['run'])){
    if($mode==='fleet'){must(in_array($roles,['admin','operations','sales','auditor'],true),'Fleet access required.');
      $start=clean_value([],['type'=>'datetime','required'=>true,'label'=>'Pickup'],$_GET['start']??null);$end=clean_value([],['type'=>'datetime','required'=>true,'label'=>'Return'],$_GET['end']??null);
      $rows=fleet_candidates($u,(int)$_GET['branch'],(int)$_GET['group'],$start,$end);
    }
    elseif($mode==='statement')$rows=advanced_customer_statement($u,(int)($_GET['customer']??0));
    elseif($mode==='loyalty')$rows=advanced_loyalty_balance($u,(int)($_GET['customer']??0));
    elseif($mode==='report'){$cols=$_GET['cols']??[];must(is_array($cols),'Invalid columns.');foreach($cols as $v)must(is_string($v),'Invalid column.');$rows=advanced_custom_report($u,$m,$cols,(string)($_GET['status']??''),(string)($_GET['sort']??'id'));}
    else throw new DomainException('Unknown tool.');
    if(isset($_GET['csv'])){csv_rows($rows);exit;}
 }
}catch(DomainException $e){$error=$e->getMessage();}catch(Throwable $e){$error='Unable to generate report. Check selections.';}
function opts(array $u,string $m): void {
    $label=$m==='vehicles'?'plate':'name';foreach(query("SELECT id,$label label FROM $m WHERE tenant_id=? ORDER BY id DESC LIMIT 500",[$u['tenant_id']]) as $r)echo '<option value="'.esc($r['id']).'">'.esc($r['label'].' #'.$r['id']).'</option>';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Advanced tools</title><?=head_assets()?><script src="<?=asset('theme.js')?>"></script></head><body><main><div class="heading"><h1>Advanced tools</h1><a class="btn secondary" href="index.php">Back to ERP</a></div>
<div class="toolbar"><?php foreach(['fleet'=>'Vehicle recommendations','report'=>'Custom report builder','statement'=>'Customer statements','loyalty'=>'Loyalty balance'] as $k=>$label):?><a class="btn secondary" href="?mode=<?=esc($k)?>"><?=esc($label)?></a><?php endforeach;?></div>
<?php if($error):?><div class="error"><?=esc($error)?></div><?php endif;?>
<?php if($mode==='fleet'&&in_array($roles,['admin','operations','sales','auditor'],true)):?><section class="card"><h2>Vehicle recommendations</h2><p>Ranks eligible vehicles by mileage; checks overlapping reservations, contracts, trips and preventive service. Recheck at confirmation.</p><form method="get"><input type="hidden" name="mode" value="fleet"><input type="hidden" name="run" value="1"><div class="form-grid"><label>Branch<select name="branch"><?php opts($u,'branches');?></select></label><label>Vehicle group<select name="group"><?php opts($u,'vehicle_groups');?></select></label><label>Pickup<input type="datetime-local" name="start" required></label><label>Return<input type="datetime-local" name="end" required></label></div><button>Find vehicles</button></form></section>
<?php elseif(($mode==='statement'&&in_array($roles,['admin','finance','credit','auditor'],true))||($mode==='loyalty'&&in_array($roles,['admin','sales','auditor'],true))):?><section class="card"><h2><?=$mode==='statement'?'Customer invoice statement':'Loyalty points balance'?></h2><form method="get"><input type="hidden" name="mode" value="<?=esc($mode)?>"><input type="hidden" name="run" value="1"><label>Customer<select name="customer"><?php opts($u,'customers');?></select></label><button>Generate</button></form></section>
<?php elseif($mode==='report'):?><section class="card"><h2>Custom report builder</h2><form method="get"><input type="hidden" name="mode" value="report"><label>Data source<select name="module"><?php foreach($catalog as $key=>$columns):if(permit($u,$key)):?><option value="<?=esc($key)?>" <?=$key===$m?'selected':''?>><?=esc(spec($key)['label'])?></option><?php endif;endforeach;?></select></label><button>Select data source</button></form>
<?php if(isset($catalog[$m])&&permit($u,$m)):?><form method="get"><input type="hidden" name="mode" value="report"><input type="hidden" name="module" value="<?=esc($m)?>"><input type="hidden" name="run" value="1"><div class="form-grid"><?php foreach($catalog[$m] as $col):?><label><input type="checkbox" name="cols[]" value="<?=esc($col)?>" <?=in_array($col,$cols?:$catalog[$m],true)?'checked':''?>> <?=esc(ucwords(str_replace('_',' ',$col)))?></label><?php endforeach;?></div><label>Status<select name="status"><option value="">All statuses</option><?php foreach(spec($m)['states'] as $st):?><option><?=esc($st)?></option><?php endforeach;?></select></label><label>Sort<select name="sort"><?php foreach($catalog[$m] as $col):?><option><?=esc($col)?></option><?php endforeach;?></select></label><button>Generate report</button></form><?php endif;?></section>
<?php else:?><p>Tool unavailable for this account.</p><?php endif;?>
<?php if(isset($_GET['run'])&&!$error):?><section class="card"><h2>Results</h2><a href="?<?=esc(http_build_query(array_merge($_GET,['csv'=>1])))?>" class="btn secondary">Export CSV</a><?php if(!$rows):?><p>No matching records.</p><?php else:?><div class="table-wrap"><table><thead><tr><?php foreach(array_keys($rows[0]) as $h):?><th><?=esc(ucwords(str_replace('_',' ',$h)))?></th><?php endforeach;?></tr></thead><tbody><?php foreach($rows as $r):?><tr><?php foreach($r as $v):?><td><?=esc($v)?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div><?php endif;?></section><?php endif;?></main></body></html>
